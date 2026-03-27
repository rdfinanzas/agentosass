# Lógica Completa: Simulador y AI Agent

**Fecha**: 2026-01-16
**Versión**: 1.0
**Autor**: Claude Code

---

## Tabla de Contenidos

1. [Arquitectura General](#1-arquitectura-general)
2. [Flujo del Simulador](#2-flujo-del-simulador)
3. [Flujo del AI Agent](#3-flujo-del-ai-agent)
4. [Componentes Principales](#4-componentes-principales)
5. [Integración Meta Webhook](#5-integración-meta-webhook)
6. [Estados y Transiciones](#6-estados-y-transiciones)
7. [Function Calling](#7-function-calling)
8. [Manejo de Errores](#8-manejo-de-errores)

---

## 1. Arquitectura General

```
┌─────────────────────────────────────────────────────────────────┐
│                         SISTEMA WHATSJET                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌──────────────┐      ┌──────────────┐      ┌──────────────┐ │
│  │   SIMULADOR  │      │ META WEBHOOK │      │   VENDOR     │ │
│  │              │      │              │      │   CHAT UI    │ │
│  │  (Testing)   │      │  (Producción)│      │              │ │
│  └──────┬───────┘      └──────┬───────┘      └──────┬───────┘ │
│         │                     │                      │         │
│         ▼                     ▼                      ▼         │
│  ┌──────────────────────────────────────────────────────────┐ │
│  │              WHATSAPP_WEBHOOKS TABLE                     │ │
│  │  (Payloads entrantes - cola de procesamiento)            │ │
│  └────────────────────────┬─────────────────────────────────┘ │
│                           │                                    │
│                           ▼                                    │
│  ┌──────────────────────────────────────────────────────────┐ │
│  │         PROCESS_WHATSATSAPP_WEBHOOKS (Cron/Job)          │ │
│  │         ProcessWithAiAgentJob::dispatch()                │ │
│  └────────────────────────┬─────────────────────────────────┘ │
│                           │                                    │
│         ┌─────────────────┼─────────────────┐                │
│         ▼                 ▼                 ▼                │
│  ┌──────────┐      ┌──────────┐      ┌──────────┐            │
│  │ CONTACT  │      │ AI AGENT │      │ MESSAGE  │            │
│  │ CREATION │      │  ENGINE  │      │   LOGS   │            │
│  └──────────┘      └────┬─────┘      └──────────┘            │
│                          │                                      │
│                          ▼                                      │
│                  ┌───────────────┐                             │
│                  │ DEEPSEEK API │                             │
│                  │ (Respuestas)  │                             │
│                  └───────────────┘                             │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 2. Flujo del Simulador

### 2.1. Propósito del Simulador

El simulador permite **probar los AI Agents** sin necesidad de:
- Tener un número de WhatsApp real configurado
- Enviar mensajes reales a clientes
- Gastar créditos de Meta API

**Simula exactamente el mismo flujo** que un webhook real de Meta.

### 2.2. Flujo Completo del Simulador

```
USUARIO → SIMULADOR BLADE → SIMULATOR CONTROLLER → SIMULATOR SERVICE
                │                     │                        │
                ▼                     ▼                        ▼
           [Input]            [sendMessage()]         [sendMessageToAgent()]
                │                     │                        │
                │                     │                        ▼
                │                     │              CREATE WEBHOOK (Meta format)
                │                     │                        │
                │                     │                        ▼
                │                     │              WHATSAPP_WEBHOOKS TABLE
                │                     │                        │
                │                     │                        ▼
                │                     │              PROCESS WEBHOOK SYNCHRONOUSLY
                │                     │                        │
                │                     ▼                        ▼
                │           [processWebhookSynchronously()]    │
                │                     │                        │
                │                     ├──► EXTRACT CONTACT DATA │
                │                     │       (Source3 logic)   │
                │                     │                        │
                │                     ├──► CREATE/UPDATE CONTACT
                │                     │                        │
                │                     ├──► CREATE INCOMING MESSAGE LOG
                │                     │                        │
                │                     ├──► CALL AGENT ENGINE
                │                     │       (AI processing)   │
                │                     │                        │
                │                     ├──► CREATE OUTGOING MESSAGE LOG
                │                     │                        │
                │                     └──► RETURN RESPONSE      │
                │                     │                        │
                ▼                     ▼                        ▼
           [Display]          [JSON Response]         SIMULATOR MESSAGES TABLE
```

### 2.3. Componentes del Simulador

#### A. Frontend: `simulator.blade.php`

**Estado Global:**
```javascript
state = {
    vendors: [],              // Lista de vendors disponibles
    selectedVendor: null,     // Vendor seleccionado
    customerPhone: '',        // Teléfono del cliente simulado
    customerName: '',         // Nombre del cliente simulado
    messages: [],             // Historial de mensajes
    isSessionActive: false,   // Si hay una sesión activa
    sessionId: null,          // ID de la sesión
    lastMessageId: null       // Para polling incremental
}
```

**Funciones Principales:**
- `loadVendors()` - Carga vendors con AI Agents
- `createSession()` - Crea sesión de simulación
- `sendMessage()` - Envía mensaje al AI Agent
- `startPolling()` - Inicia polling de nuevos mensajes
- `renderMessages()` - Renderiza mensajes en pantalla

**Polling:**
```javascript
// Cada 2 segundos, busca nuevos mensajes
setInterval(async () => {
    const response = await fetch('/central-console/simulator/poll', {
        session_id: state.sessionId,
        last_message_id: state.lastMessageId
    });
    // Agrega solo mensajes nuevos
}, 2000);
```

#### B. Backend: `SimulatorController.php`

**Métodos Principales:**

| Método | Ruta | Propósito |
|--------|------|-----------|
| `index()` | GET /simulator | Muestra interfaz del simulador |
| `getVendors()` | GET /simulator/vendors | Retorna lista de vendors con AI Agents |
| `createSession()` | POST /simulator/session/create | Crea nueva sesión de simulación |
| `sendMessage()` | POST /simulator/send | Envía mensaje al AI Agent |
| `pollMessages()` | GET /simulator/poll | Polling para nuevos mensajes |
| `clearSession()` | POST /simulator/clear | Limpia mensajes de sesión |
| `endSession()` | POST /simulator/end | Termina sesión |

#### C. Servicio: `SimulatorService.php`

**Responsabilidades:**
1. Crear sesiones de simulación
2. Generar payloads idénticos a Meta
3. Registrar mensajes enviados/recibidos
4. Gestionar estado de sesiones

**Método Clave: `sendMessageToAgent()`**

```php
public function sendMessageToAgent(string $sessionId, string $message): array
{
    // 1. Obtener sesión
    $session = SimulatorSession::where('session_id', $sessionId)->firstOrFail();

    // 2. Crear mensaje INCOMING en simulador
    $simulatorMessage = SimulatorMessage::createIncoming($session->id, $message, 'text');

    // 3. Crear webhook EXACTAMENTE como Meta lo haría
    $webhookPayload = $this->createMetaWebhookPayload(
        $session->simulated_phone_number,
        $message,
        $session->vendor,
        $customerName
    );

    // 4. Guardar webhook en BD (como si viniera de Meta)
    $webhook = WhatsAppWebhook::create([
        'vendors__id' => $session->vendors__id,
        'payload' => $webhookPayload,
        'headers' => [
            'X-Simulator-Mode' => 'true',
            'X-Simulator-Session-Id' => $session->session_id,
        ],
        'status' => 'pending',
    ]);

    // 5. NOTA: NO retornamos contact_id
    // Será creado por processWebhookSynchronously() usando extractContactId()

    return [
        'success' => true,
        'session_id' => $session->session_id,
        'simulator_message_id' => $simulatorMessage->id,
        'webhook_id' => $webhook->id,
    ];
}
```

### 2.4. Diferencia Clave: Simulador vs Meta Real

| Aspecto | Meta Real | Simulador |
|---------|-----------|-----------|
| Origen | Servidores Meta | Navegador web |
| Webhook | HTTP POST externo | Creado localmente |
| Contacto | Extraído del payload | Mismo proceso |
| Velocidad | Asíncrono (cron) | Síncrono (espera respuesta) |
| Testing | Requiere número real | No requiere nada |
| Costo | Cuenta créditos Meta | Gratis |

---

## 3. Flujo del AI Agent

### 3.1. Arquitectura del AI Agent

```
┌─────────────────────────────────────────────────────────────────┐
│                      AGENT ENGINE SERVICE                      │
│  (Orquestador principal - "El Cerebro")                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ENTRADA: user_message + contact_id + vendor_id               │
│                                                                  │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │  1. VERIFICACIONES INICIALES                           │    │
│  │  ├─ AI Agent habilitado para el vendor?               │    │
│  │  ├─ Existe AI Agent activo?                           │    │
│  │  └─ Obtiene configuración del agente                   │    │
│  └─────────────────────────────────────────────────────────┘    │
│                           │                                      │
│                           ▼                                      │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │  2. GESTIÓN DE CONVERSACIÓN                            │    │
│  │  ├─ Obtiene o crea conversación                        │    │
│  │  ├─ Agrega mensaje del usuario al historial            │    │
│  │  └─ Maneja estado de la conversación                   │    │
│  └─────────────────────────────────────────────────────────┘    │
│                           │                                      │
│                           ▼                                      │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │  3. WORKFLOW ORCHESTRATOR (Intención + Tools)           │    │
│  │  ├─ Detecta intención del mensaje                       │    │
│  │  ├─ Ejecuta tools si corresponde                        │    │
│  │  ├─ Actualiza estado de conversación                    │    │
│  │  └─ PREPARA CONTEXTO (no genera respuesta)             │    │
│  └─────────────────────────────────────────────────────────┘    │
│                           │                                      │
│                           ▼                                      │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │  4. CARGA DE INDUSTRY TOOLS                            │    │
│  │  ├─ Obtiene tools según industria                       │    │
│  │  ├─ Crea Prism Tools con esquemas                       │    │
│  │  └─ Maneja parámetros (string, number, array, etc.)     │    │
│  └─────────────────────────────────────────────────────────┘    │
│                           │                                      │
│                           ▼                                      │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │  5. PREPARACIÓN DEL PROMPT                             │    │
│  │  ├─ System prompt base del agente                      │    │
│  │  ├─ Contexto de la conversación                        │    │
│  │  ├─ Información del contacto                           │    │
│  │  ├─ Estado del carrito/obra social                     │    │
│  │  └─ Lista de herramientas disponibles                  │    │
│  └─────────────────────────────────────────────────────────┘    │
│                           │                                      │
│                           ▼                                      │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │  6. AI AGENT SERVICE (DeepSeek)                        │    │
│  │  ├─ Prism::text()                                      │    │
│  │  ├─ withSystemPrompt()                                 │    │
│  │  ├─ withPrompt()                                       │    │
│  │  ├─ withTools()                                        │    │
│  │  └─ asText() → Response.text                           │    │
│  └─────────────────────────────────────────────────────────┘    │
│                           │                                      │
│                           ▼                                      │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │  7. PROCESAMIENTO DE RESPUESTA                         │    │
│  │  ├─ DeepSeek genera respuesta                          │    │
│  │  ├─ Si detecta tool call → la ejecuta                  │    │
│  │  ├─ Tool ejecuta → retorna resultado                   │    │
│  │  ├─ DeepSeek genera respuesta final con el resultado   │    │
│  │  └─ Respuesta formateada lista para enviar             │    │
│  └─────────────────────────────────────────────────────────┘    │
│                           │                                      │
│                           ▼                                      │
│  SALIDA: response + debug_info + usage                        │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

### 3.2. AgentEngineService - Flujo Detallado

```php
public function processMessage(
    int $vendorId,
    string $userMessage,
    ?string $contactId = null,
    ?string $sessionId = null
): array {

    // ═══════════════════════════════════════════════════════════
    // FASE 1: VERIFICACIONES
    // ═══════════════════════════════════════════════════════════
    if (!$this->isAiAgentEnabled($vendorId)) {
        return ['success' => false, 'use_legacy_bot' => true];
    }

    $agent = $this->getActiveAgent($vendorId);
    if (!$agent) {
        return ['success' => false, 'use_legacy_bot' => true];
    }

    // ═══════════════════════════════════════════════════════════
    // FASE 2: GESTIÓN DE CONVERSACIÓN
    // ═══════════════════════════════════════════════════════════
    $conversation = $this->conversationStateService->getOrCreateConversation(
        $vendorId,
        $contactId,
        $sessionId
    );

    $this->conversationStateService->addMessage(
        $conversation->id,
        'user',
        $userMessage
    );

    // ═══════════════════════════════════════════════════════════
    // FASE 3: WORKFLOW ORCHESTRATOR
    // Detecta intención y ejecuta tools si corresponde
    // NO genera respuestas, solo prepara el contexto
    // ═══════════════════════════════════════════════════════════
    $workflowResult = $this->workflowOrchestratorService->executeWorkflow(
        $conversation->id,
        $userMessage,
        $vendorId
    );

    // ═══════════════════════════════════════════════════════════
    // FASE 4: CARGA DE TOOLS
    // Herramientas especializadas según la industria
    // ═══════════════════════════════════════════════════════════
    $prismTools = $this->loadIndustryTools($agent, $vendorId);

    // ═══════════════════════════════════════════════════════════
    // FASE 5: PREPARACIÓN DEL PROMPT
    // System prompt + contexto + tools
    // ═══════════════════════════════════════════════════════════
    $systemPrompt = $this->prepareSystemPrompt($agent, $prismTools, $conversation);

    // ═══════════════════════════════════════════════════════════
    // FASE 6: LLAMADA A DEEPSEEK
    // ═══════════════════════════════════════════════════════════
    $result = $this->aiAgentService->generateResponse(
        prompt: $userMessage,
        systemPrompt: $systemPrompt,
        tools: $prismTools,
        vendorId: (string) $vendorId
    );

    // ═══════════════════════════════════════════════════════════
    // FASE 7: REGISTRO DE RESPUESTA
    // ═══════════════════════════════════════════════════════════
    if ($result['success']) {
        $this->conversationStateService->addMessage(
            $conversation->id,
            'assistant',
            $result['response']
        );
    }

    return array_merge($result, [
        'conversation_id' => $conversation->id,
        'conversation_state' => $conversation->conversation_state,
        'customer_state' => $conversation->customer_state,
    ]);
}
```

---

## 4. Componentes Principales

### 4.1. Servicios del AI Agent

| Servicio | Responsabilidad |
|----------|-----------------|
| **AgentEngineService** | Orquestador principal. Coordina todos los servicios. |
| **AiAgentService** | Interfaz con Prism/DeepSeek. Genera respuestas. |
| **ConversationStateService** | Maneja estado de conversaciones multi-turno. |
| **IndustryToolService** | Provee tools especializadas por industria. |
| **WorkflowOrchestratorService** | Detecta intención y ejecuta workflows. |
| **CustomerProfileService** | Obtiene datos del cliente (obra social, etc.). |
| **SimulatorService** | Maneja sesiones del simulador. |

### 4.2. Modelos de Base de Datos

| Tabla | Propósito |
|-------|-----------|
| **ai_agents** | Configuración de agentes por vendor |
| **ai_agent_conversations** | Historial de conversaciones con estado |
| **ai_agent_messages** | Mensajes individuales de cada conversación |
| **simulator_sessions** | Sesiones activas del simulador |
| **simulator_messages** | Mensajes enviados/recibidos en simulador |
| **whatsapp_webhooks** | Webhooks entrantes (Meta + Simulador) |
| **whatsapp_message_logs** | Logs de mensajes WhatsApp |
| **contacts** | Contactos de WhatsApp |

### 4.3. Prism Framework

**Prism** es el framework que conecta Laravel con modelos de IA.

```php
// Ejemplo de uso
Prism::text()
    ->using('deepseek', 'deepseek-chat')
    ->withSystemPrompt('Eres un asistente farmacéutico.')
    ->withPrompt('Tienes paracetamol?')
    ->withTools([$toolVerificarStock, $toolConsultarPrecio])
    ->asText()
    ->text; // Respuesta generada
```

**Componentes de Prism:**
- `Prism::text()` - Crea builder para texto
- `->using($provider, $model)` - Selecciona proveedor/modelo
- `->withSystemPrompt($prompt)` - Prompt del sistema
- `->withPrompt($prompt)` - Prompt del usuario
- `->withTools([$tools])` - Herramientas de function calling
- `->asText()` - Ejecuta y retorna Response object

---

## 5. Integración Meta Webhook

### 5.1. Flujo de Webhook Real (Meta)

```
META SERVER
    │
    │ HTTP POST
    │ /webhook/whatsapp
    ▼
┌─────────────────────┐
│ LARAVEL ROUTE       │
│ webhooks.whatsapp   │
└──────────┬──────────┘
           │
           ▼
┌─────────────────────────────────────┐
│ ProcessWhatsAppWebhooks (Cron/Job)  │
│ Procesa webhooks pendientes         │
└──────────────────┬──────────────────┘
                   │
                   ▼
          ┌────────────────┐
          │ extractContactId│
          │  (Source3 logic)│
          └────────┬────────┘
                   │
         ┌─────────┴─────────┐
         ▼                   ▼
    ┌─────────┐         ┌─────────┐
    │ CREATE  │         │  UPDATE │
    │ CONTACT │         │ CONTACT │
    └─────────┘         └─────────┘
         │                   │
         └─────────┬─────────┘
                   │
                   ▼
          ┌─────────────────┐
          │ CREATE MESSAGE  │
          │     LOG (IN)    │
          └────────┬────────┘
                   │
                   ▼
          ┌─────────────────┐
          │ProcessWithAiAgent│
          │      Job        │
          └────────┬────────┘
                   │
                   ▼
          ┌─────────────────┐
          │ AgentEngine     │
          │ ::processMessage│
          └────────┬────────┘
                   │
                   ▼
          ┌─────────────────┐
          │ CREATE MESSAGE  │
          │    LOG (OUT)    │
          └────────┬────────┘
                   │
                   ▼
          ┌─────────────────┐
          │ Send to WhatsApp│
          │   (via API)     │
          └─────────────────┘
```

### 5.2. Código `extractContactId` (Lógica Source3)

```php
protected function extractContactId(array $payload, int $vendorId, ?string $phone): ?int
{
    if (!$phone) return null;

    // 1. Buscar contacto por wa_id y vendor
    $contact = Contact::where('vendors__id', $vendorId)
        ->where('wa_id', $phone)
        ->first();

    // 2. Si existe, actualizar nombre si está vacío
    if ($contact) {
        if (!$contact->first_name) {
            $profileName = $this->extractProfileName($payload);
            if ($profileName) {
                $nameParts = explode(' ', $profileName, 2);
                $contact->update([
                    'first_name' => $nameParts[0] ?? 'Cliente',
                    'last_name' => $nameParts[1] ?? '',
                ]);
            }
        }
        return $contact->_id;
    }

    // 3. Si NO existe, CREAR NUEVO CONTACTO (Source3 línea 3281)
    $profileName = $this->extractProfileName($payload);
    $nameParts = explode(' ', $profileName, 2);

    $contact = Contact::create([
        'vendors__id' => $vendorId,
        '_uid' => \YesSecurity::generateUid(),
        'wa_id' => $phone,
        'first_name' => $nameParts[0] ?? 'Cliente',
        'last_name' => $nameParts[1] ?? '',
        'status' => 1,
    ]);

    return $contact->_id;
}
```

---

## 6. Estados y Transiciones

### 6.1. Estados de Conversación

```
                    ┌──────────────┐
                    │   GREETING   │
                    │ (Bienvenida) │
                    └──────┬───────┘
                           │
                           ▼
                    ┌──────────────┐
                    │ UNDERSTANDING│
                    │ (Entendiendo)│
                    └──────┬───────┘
                           │
              ┌────────────┼────────────┐
              ▼            ▼            ▼
        ┌──────────┐  ┌──────────┐  ┌──────────┐
        │ORDERING  │  │CONSULTING│  │ SUPPORT  │
        │(Pidiendo)│  │(Consultas)│  │(Soporte) │
        └─────┬────┘  └─────┬────┘  └─────┬────┘
              │             │             │
              └────────────┼─────────────┘
                           │
                           ▼
                    ┌──────────────┐
                    │   CLOSING    │
                    │ (Cerrando)   │
                    └──────────────┘
```

### 6.2. Campos de Estado en Conversación

| Campo | Tipo | Propósito |
|-------|------|-----------|
| `conversation_state` | string | Estado actual de la conversación |
| `customer_state` | string | Estado del cliente (new, returning, vip) |
| `metadata` | json | Datos adicionales (carrito, obra social, etc.) |

---

## 7. Function Calling

### 7.1. Arquitectura de Tools

```
┌─────────────────────────────────────────────────────────────┐
│                    INDUSTRY TOOL SERVICE                    │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  getToolsForAgent($agent)                                   │
│       │                                                      │
│       ▼                                                      │
│  ┌──────────────────────────────────────────────────┐       │
│  │            INDUSTRIA Y CONFIGURACIÓN              │       │
│  ├──────────────────────────────────────────────────┤       │
│  │  pharmacy → tools_medicamentos.json              │       │
│  │  clinic    → tools_turnos.json                   │       │
│  │  restaurant→ tools_menu.json                     │       │
│  │  retail    → tools_productos.json                │       │
│  └──────────────────────────────────────────────────┘       │
│       │                                                      │
│       ▼                                                      │
│  ┌──────────────────────────────────────────────────┐       │
│  │              TOOL DEFINITION                      │       │
│  │  {                                                  │       │
│  │    "name": "verificar_stock",                     │       │
│  │    "description": "Verifica stock de medicamento",│       │
│  │    "parameters": {                                │       │
│  │      "type": "object",                            │       │
│  │      "properties": {                              │       │
│  │        "medicamento_id": {                        │       │
│  │          "type": "string",                        │       │
│  │          "description": "ID del medicamento"      │       │
│  │        }                                          │       │
│  │      }                                             │       │
│  │    }                                               │       │
│  │  }                                                 │       │
│  └──────────────────────────────────────────────────┘       │
│       │                                                      │
│       ▼                                                      │
│  ┌──────────────────────────────────────────────────┐       │
│  │           PRISM TOOL BUILDER                     │       │
│  │  PrismTool::as('verificar_stock')                 │       │
│  │    ->for('Verifica stock de medicamento')         │       │
│  │    ->withStringParameter('medicamento_id', ...)  │       │
│  │    ->using(function ($args) {                    │       │
│  │        return $this->industryToolService          │       │
│  │          ->executeTool('verificar_stock', $args); │       │
│  │    })                                             │       │
│  └──────────────────────────────────────────────────┘       │
│       │                                                      │
│       ▼                                                      │
│  ┌──────────────────────────────────────────────────┐       │
│  │          EXECUTE TOOL                            │       │
│  │  1. Recibe parámetros                            │       │
│  │  2. Llama a API del negocio (si existe)          │       │
│  │  3. Retorna resultado estructurado               │       │
│  └──────────────────────────────────────────────────┘       │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

### 7.2. Ejecución de Tool por DeepSeek

```
USUARIO: "¿Tenés paracetamol 500?"
    │
    ▼
DEEPSEEK RECIBE:
- System prompt
- Tools disponibles
- User message
    │
    ▼
DEEPSEEK ANALIZA:
"El usuario pregunta por stock.
Debo usar verificar_stock."
    │
    ▼
DEEPSEEK GENERA TOOL CALL:
{
  "name": "verificar_stock",
  "arguments": {
    "medicamento_nombre": "paracetamol 500"
  }
}
    │
    ▼
PRISM EJECUTA LA FUNCIÓN ASOCIADA:
industryToolService->executeTool('verificar_stock', $args)
    │
    ▼
INDUSTRY TOOL SERVICE:
1. Busca configuración de la tool
2. Si hay API externa → llama a la API
3. Si no → retorna datos mock/error
4. Retorna resultado estructurado
    │
    ▼
RESULTADO A DEEPSEEK:
{
  "success": true,
  "data": {
    "stock": 25,
    "precio": 1500,
    "presentacion": "Caja x 20 comprimidos"
  }
}
    │
    ▼
DEEPSEEK GENERA RESPUESTA FINAL:
"Sí, tenemos paracetamol 500mg.
Stock disponible: 25 cajas
Precio: $1.500
Presentación: Caja x 20 comprimidos"
```

---

## 8. Manejo de Errores

### 8.1. Estrategia de Fallback

```
┌─────────────────────────────────────────────────────────────┐
│              ESTRATEGIA DE MANEJO DE ERRORES                │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  INTENTO 1: AI Agent (DeepSeek + Function Calling)         │
│       │                                                      │
│       │ Error?                                               │
│       ├── NO → SUCCESS → Respuesta generada                 │
│       │                                                      │
│       └── Sí ↓                                              │
│                                                              │
│  INTENTO 2: BotReply (Keywords + Respuestas predefinidas)   │
│       │                                                      │
│       │ Error?                                               │
│       ├── NO → SUCCESS → Respuesta predefinida              │
│       │                                                      │
│       └── Sí ↓                                              │
│                                                              │
│  INTENTO 3: Mensaje por defecto                             │
│       │                                                      │
│       └── "Lo siento, no pude procesar tu mensaje.          │
│              Por favor intenta más tarde o contacta a       │
│              un humano."                                    │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

### 8.2. Tipos de Errores Manejados

| Error | Causa | Solución |
|-------|-------|----------|
| `use_legacy_bot` | AI Agent no configurado | Usa BotReply |
| `no_credit` | Sin crédito en DeepSeek | Usa BotReply |
| `timeout` | API no responde | Reintenta + BotReply |
| `invalid_response` | Respuesta inválida | BotReply |
| `tool_failed` | Tool falló | Continúa sin resultado |

### 8.3. Logging

```php
Log::error('Error en AgentEngineService::processMessage', [
    'vendor_id' => $vendorId,
    'error' => $e->getMessage(),
    'trace' => $e->getTraceAsString(),
]);
```

---

## 9. Métricas y Debugging

### 9.1. Información de Debug

Cada respuesta incluye:

```php
return [
    'success' => true,
    'response' => 'Respuesta generada...',
    'usage' => [
        'promptTokens' => 150,
        'completionTokens' => 50,
        'totalTokens' => 200
    ],
    'finish_reason' => 'stop',
    'debug_info' => [
        'tools_executed' => ['verificar_stock'],
        'api_calls' => [
            ['endpoint' => '/api/stock', 'method' => 'GET']
        ],
        'processing_time_ms' => 1234
    ]
];
```

### 9.2. Panel de Debug del Simulador

```
┌─────────────────────────────────┐
│       PANEL DE DEBUG            │
├─────────────────────────────────┤
│                                 │
│  📊 ÚLTIMA RESPUESTA            │
│  ├─ Tokens: 200                 │
│  └─ Tiempo: 1.2s                │
│                                 │
│  🔧 TOOLS EJECUTADAS            │
│  └─ [verificar_stock]           │
│                                 │
│  🌐 LLAMADAS API                │
│  └─ GET /api/stock              │
│                                 │
│  🧠 INTENCIÓN DETECTADA         │
│  └─ stock_query                 │
│                                 │
└─────────────────────────────────┘
```

---

## 10. Resumen de Flujo Completo

### 10.1. Simulador

```
1. USUARIO selecciona vendor
2. USUARIO ingresa nombre/teléfono cliente
3. SISTEMA crea sesión de simulación
4. USUARIO envía mensaje
5. SIMULADOR crea webhook (Meta format)
6. WEBHOOK se procesa SÍNCRONICAMENTE
7. CONTACTO se crea/actualiza (Source3 logic)
8. MENSAJE INCOMING se loguea
9. WORKFLOW detecta intención
10. TOOLS se ejecutan si corresponde
11. DEEPSEEK genera respuesta
12. MENSAJE OUTGOING se loguea
13. RESPUESTA se muestra en pantalla
14. POLLING actualiza periódicamente
```

### 10.2. Meta Webhook Real

```
1. CLIENTE envía mensaje por WhatsApp
2. META recibe mensaje
3. META envía webhook a nuestro servidor
4. WEBHOOK se guarda en BD (status: pending)
5. CRON processWhatsAppWebhooks se ejecuta
6. WEBHOOK se procesa (ASÍNCRONO)
7. CONTACTO se crea/actualiza (Source3 logic)
8. MENSAJE INCOMING se loguea
9. JOB ProcessWithAiAgent se despacha
10. WORKFLOW detecta intención
11. TOOLS se ejecutan si corresponde
12. DEEPSEEK genera respuesta
13. MENSAJE OUTGOING se loguea
14. API de WhatsApp envía respuesta
15. CLIENTE recibe respuesta
```

---

## 11. Diferencias Clave: Source3 vs Sistema Actual

| Aspecto | Source3 | Sistema Actual |
|---------|---------|---------------|
| Procesamiento | Síncrono | Asíncrono (Jobs) |
| Bot | BotFlow/BotReply (reglas) | AI Agent (DeepSeek) |
| Speed | Rápido (reglas) | Lento (IA) pero más inteligente |
| Contact Creation | En proceso de webhook | Igual (mismo código) |
| Tools | No | Function Calling con Prism |
| Conversaciones | No | Multi-turno con estado |

---

## 12. Próximas Mejoras Posibles

### 12.1. Cortas Plazo
- [ ] Agregar más industrias
- [ ] Mejorar detección de intención
- [ ] Optimizar prompts por industria
- [ ] Agregar más tools

### 12.2. Mediano Plazo
- [ ] Streaming de respuestas
- [ ] Multimodal (imágenes, audio)
- [ ] Análisis de sentimiento
- [ ] Detección de urgencia

### 12.3. Largo Plazo
- [ ] Memoria a largo plazo
- [ ] Aprendizaje por conversación
- [ ] Transferencia a humano
- [ ] Análisis de conversaciones

---

**FIN DEL DOCUMENTO**

Para modificar este flujo, simplemente indícame qué parte deseas cambiar y analizaremos juntos la mejor implementación.
