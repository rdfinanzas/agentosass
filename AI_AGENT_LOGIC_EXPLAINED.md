# Lógica del AI Agent Explicada

**Fecha**: 2026-01-16
**Versión**: 1.1
**Autor**: Claude Code

---

## Tabla de Contenidos

1. [¿Cómo Recibe Contexto la IA?](#1-cómo-recibe-contexto-la-ia)
2. [¿Cómo Sabe si Debe Consultar Stock?](#2-cómo-sabe-si-debe-consultar-stock)
3. [¿De Dónde Toma sus Herramientas?](#3-de-dónde-toma-sus-herramientas)
4. [¿Dónde se Carga el Contexto a la IA?](#4-dónde-se-carga-el-contexto-a-la-ia)
5. [¿Cómo se le Explica a la IA Qué Debe Hacer?](#5-cómo-se-le-explica-a-la-ia-qué-debe-hacer)
6. [¿Dónde se Auto-Administra?](#6-dónde-se-auto-administra)
7. [¿Es Eficiente?](#7-es-eficiente)
8. [Diagrama Completo del Flujo](#8-diagrama-completo-del-flujo-de-un-mensaje)
9. [Fix Aplicado: Contexto de Conversación](#9-fix-aplicado-contexto-de-conversación)

---

## 1. ¿Cómo Recibe Contexto la IA?

```
┌─────────────────────────────────────────────────────────────┐
│         FLUJO DE CONTEXTO HASTA LLEGAR A DEEPSEEK           │
└─────────────────────────────────────────────────────────────┘

USUARIO: "Querés Biupirena?"
    │
    ▼
AGENT ENGINE SERVICE (línea 107)
    │
    ├──► getHistory(conversation_id)  ────┐
    │                                      │
    │  BUSCA en BD:                        │
    │  ai_agent_messages                   │
    │  WHERE conversation_id = X           │
    │  ORDER BY created_at ASC             │
    │                                      │
    │  RETORNA: [                          │
    │    {role: 'user', content: 'hola'},  │
    │    {role: 'assistant', content: '...'},│
    │    {role: 'user', content: 'Querés...'},│
    │    ...                                │
    │  ]                                   │
    │                                      │
    └──────────────────────────────────────┘
                   │
                   ▼
          AI AGENT SERVICE (línea 128)
                   │
                   ├──► withMessages($history)
                   │     │
                   │     └──► Prism convierte a formato DeepSeek:
                   │           [
                   │             {role: "user", content: "..."},
                   │             {role: "assistant", content: "..."},
                   │             {role: "user", content: "..."}
                   │           ]
                   │
                   ▼
          DEEPSEEK API RECIBE:
          - System Prompt (instrucciones)
          - Messages (historial completo)
          - Tools (funciones disponibles)
                   │
                   ▼
          DEEPSEEK PROCESA CON TODO EL CONTEXTO
          "Ah, el usuario me preguntó primero por
           medicamentos, luego específicamente por
           Biupirena. Ahora me dice 'está bien'.
           Entiende que es continuación."
```

**Código clave:**
```php
// ANTES (sin contexto):
$prismBuilder->withPrompt($userMessage); // Solo "está bien..."

// AHORA (con contexto):
$conversationHistory = $this->conversationStateService->getHistory($conversation->id);
$prismBuilder->withMessages($conversationHistory); // Todo el historial
```

---

## 2. ¿Cómo Sabe si Debe Consultar Stock?

```
┌─────────────────────────────────────────────────────────────┐
│        TOMA DE DECISIÓN: ¿USAR TOOL O RESPONDER DIRECTO?    │
└─────────────────────────────────────────────────────────────┘

DEEPSEEK RECIBE:
├─ System Prompt: "Eres un asistente farmacéutico..."
├─ Tools: [
│     {name: "verificar_stock", description: "..."},
│     {name: "buscar_producto", description: "..."},
│     {name: "consultar_precio", description: "..."}
│   ]
└─ Messages: ["¿Tenés Biupirena?"]

         │
         ▼
    PROCESO INTERNO DE DEEPSEEK
         │
         ├──► ANALIZA: El usuario pregunta sobre disponibilidad
         │
         ├──► BUSCA: ¿Hay alguna tool que pueda ayudar?
         │     ✓ verificar_stock - "Consulta stock de producto"
         │
         ├──► DECIDE: "Necesito usar verificar_stock"
         │
         └──► GENERA: Tool Call en lugar de respuesta directa

{
  "name": "verificar_stock",
  "arguments": {
    "producto_nombre": "Biupirena"
  }
}
```

**No es código nuestro** - es la inteligencia de DeepSeek decidiendo automáticamente basado en:
1. La descripción de la tool
2. El mensaje del usuario
3. El contexto de la conversación

---

## 3. ¿De Dónde Toma sus Herramientas?

```
┌─────────────────────────────────────────────────────────────┐
│              CADENA DE SUMINISTRO DE TOOLS                 │
└─────────────────────────────────────────────────────────────┘

     INDUSTRIA DEL VENDOR
              │
              ▼
    ┌─────────────────────────────────┐
    │  IndustryToolService            │
    │  getToolsForAgent($agent)      │
    │                                 │
    │  Lee archivos JSON según        │
    │  industry_type:                 │
    │  ├─ pharmacy → tools_medicamentos.json
    │  ├─ clinic → tools_turnos.json
    │  ├─ restaurant → tools_menu.json
    │  └─ retail → tools_productos.json
    └────────────┬────────────────────┘
                 │
                 ▼
          ┌──────────────┐
          │ TOOL DEFINITION│
          │ (desde JSON)  │
          │ {              │
          │   name: "verificar_stock",│
          │   description: "Consulta stock...",│
          │   parameters: {...}│
          │ }              │
          └──────────────┘
                 │
                 ▼
    ┌─────────────────────────────────┐
    │  AgentEngineService             │
    │  createPrismToolFromSchema()   │
    │                                 │
    │  Convierte JSON a Prism Tool:  │
    │  PrismTool::as('verificar_stock')│
    │    ->for('Consulta stock...')   │
    │    ->withStringParameter(...)  │
    │    ->using(function ($args) {  │
    │      return industryToolService │
    │        ->executeTool(...);      │
    │    })                           │
    └────────────┬────────────────────┘
                 │
                 ▼
          ARRAY DE PRISM TOOLS
          [$tool1, $tool2, $tool3]
                 │
                 ▼
          PASADO A DEEPSEEK
          via ->withTools($tools)
```

**Ejemplo real de tool en JSON:**
```json
{
  "name": "verificar_stock",
  "description": "Verifica el stock de un medicamento o producto",
  "parameters": {
    "type": "object",
    "properties": {
      "producto_nombre": {
        "type": "string",
        "description": "Nombre del medicamento o producto"
      }
    },
    "required": ["producto_nombre"]
  }
}
```

---

## 4. ¿Dónde se Carga el Contexto a la IA?

```
┌─────────────────────────────────────────────────────────────┐
│          PREPARACIÓN DEL PROMPT (3 CAPAS)                  │
└─────────────────────────────────────────────────────────────┘

CAPA 1: SYSTEM PROMPT BASE
├─ Viene de: ai_agents.system_prompt
├─ O default por industria
└─ Ejemplo: "Eres un asistente farmacéutico amable..."

CAPA 2: CONTEXTO DE LA CONVERSACIÓN
├─ Nombre del cliente
├─ Estado del cliente (nuevo/recurrente)
├─ Carrito actual (si existe)
├─ Obra social (si aplica)
└─ Historial de mensajes

CAPA 3: HERRAMIENTAS DISPONIBLES
├─ Lista de tools con descripciones
├─ Parámetros de cada tool
└─ Instrucciones de cuándo usarlas

     TODO ESTO SE ARMA EN:

     prepareSystemPrompt() [línea 104 de AgentEngineService]

     RETORNA algo como:

     """
     Eres un asistente farmacéutico amable y profesional.

     CONTEXTO DE LA CONVERSACIÓN:
     El cliente se llama Juan Pérez.
     Estado del cliente: new.

     HERRAMIENTAS DISPONIBLES:
     - verificar_stock: Verifica el stock de un medicamento
     - buscar_producto: Busca productos por síntoma
     - consultar_precio: Consulta el precio de un producto

     REGLAS IMPORTANTES:
     1. Si el usuario pregunta sobre stock, DEBES usar las herramientas.
     2. NO INVENTES datos. Si no conoces la información, usa la herramienta.
     """
```

**Código en `AgentEngineService.php`:**
```php
protected function prepareSystemPrompt(
    AiAgent $agent,
    array $tools,
    ?AiAgentConversation $conversation = null
): string {
    $basePrompt = $agent->system_prompt ?? $this->getDefaultSystemPrompt($agent);

    // Agregar información del contexto de la conversación
    $contextInfo = '';
    if ($conversation) {
        $firstName = $this->conversationStateService->getMetadata($conversation->id, 'first_name');
        $customerState = $conversation->customer_state;

        if ($firstName) {
            $contextInfo .= "El cliente se llama {$firstName}. ";
        }

        if ($customerState) {
            $contextInfo .= "Estado del cliente: {$customerState}. ";
        }

        // Agregar información del carrito si existe
        $cart = $this->conversationStateService->getMetadata($conversation->id, 'cart');
        if (!empty($cart)) {
            $contextInfo .= "Tiene productos en el carrito: " . implode(', ', array_column($cart, 'name')) . ". ";
        }

        // Agregar información de obra social si existe
        $insurance = $this->customerProfileService->getInsuranceData($conversation->contacts__id, $agent->vendors__id);
        if (!empty($insurance)) {
            $insuranceName = $insurance['name'] ?? 'N/A';
            $insurancePlan = $insurance['plan'] ?? 'N/A';
            $contextInfo .= "Obra social: {$insuranceName} - Plan: {$insurancePlan}. ";
        }
    }

    // Crear lista de herramientas
    $toolsList = '';
    foreach ($tools as $tool) {
        $toolsList .= "- {$tool->name()}: {$tool->description()}\n";
    }

    // Instrucciones de Function Calling
    $functionCallingInstructions = <<<EOT

CONTEXTO DE LA CONVERSACIÓN:
{$contextInfo}

HERRAMIENTAS DISPONIBLES:
{$toolsList}

REGLAS IMPORTANTES:
1. Si el usuario pregunta sobre información en tiempo real (stock, precios, disponibilidad, turnos), DEBES usar las herramientas.

2. NO INVENTES datos. Si no conoces la información, usa la herramienta antes de responder.

3. Usa la información del contexto para personalizar tus respuestas.

EOT;

    return $basePrompt . "\n\n" . $functionCallingInstructions;
}
```

---

## 5. ¿Cómo se le Explica a la IA Qué Debe Hacer?

```
┌─────────────────────────────────────────────────────────────┐
│       MECANISMOS DE INSTRUCCIÓN A LA IA                     │
└─────────────────────────────────────────────────────────────┘

1. SYSTEM PROMPT (Instrucciones generales)
   └─ "Eres un asistente farmacéutico..."

2. TOOL DESCRIPTIONS (Instrucciones específicas)
   └─ "verificar_stock: Verifica stock de medicamentos"
      Cuando DeepSeek ve esto, SABE que puede usarla.

3. CONTEXT FROM CONVERSATION (Estado actual)
   └─ "El cliente se llama Juan"
      DeepSeek SABE a quién está hablando.

4. MESSAGES HISTORY (Conversación previa)
   └─ [
      {role: user, content: "Hola"},
      {role: assistant, content: "¡Hola! ¿En qué puedo ayudarte?"},
      {role: user, content: "Querés Biupirena?"}
      ]
      DeepSeek SABE qué se habló antes.

┌─────────────────────────────────────────────────────────────┐
│  DEEPSEEK COMBINA TODO ESTO PARA TOMAR DECISIONES         │
└─────────────────────────────────────────────────────────────┘

Usuario: "¿Tenés Biupirena?"

ANÁLISIS DE DEEPSEEK:
├─ Contexto: Cliente pregunta por medicamento específico
├─ Tools disponibles: verificar_stock existe
├─ Descripción de tool: "Verifica stock de medicamentos"
├─ Instrucción: "Si pregunta sobre stock, DEBES usar tool"
│
└──► DECISIÓN: Usar verificar_stock con "Biupirena"
```

---

## 6. ¿Dónde se Auto-Administra?

```
┌─────────────────────────────────────────────────────────────┐
│           AUTOMATIZACIONES DEL SISTEMA                     │
└─────────────────────────────────────────────────────────────┘

NO SE AUTO-ADMINISTRA EN:
❌ Qué herramientas cargar (viene de config JSON)
❌ System prompt base (viene de BD)
❌ Industry type (viene de BD)

SE AUTO-ADMINISTRA EN:
✅ DECISIÓN DE USAR TOOLS
   └─ DeepSeek decide automáticamente cuándo usar cada tool

✅ DETECCIÓN DE INTENCIÓN
   └─ WorkflowOrchestrator detecta intención automáticamente

✅ ESTADO DE CONVERSACIÓN
   └─ ConversationStateService actualiza estado automáticamente

✅ GESTIÓN DE CONTACTOS
   └─ Se crean/actualizan automáticamente al procesar webhooks

✅ HISTORIAL DE MENSAJES
   └─ Se guarda automáticamente en cada interacción
```

---

## 7. ¿Es Eficiente?

```
┌─────────────────────────────────────────────────────────────┐
│           ANÁLISIS DE EFICIENCIA                          │
└─────────────────────────────────────────────────────────────┘

✅ EFICIENTE:
├─ DeepSeek decide automáticamente cuándo usar tools
├─ Historial se maneja con BD (persistente)
├─ Conversaciones multi-turno funcionan bien (ahora con el fix)
└─ Tools se cargan dinámicamente por industria

⚠️ PUEDE MEJORAR:
├─ System prompt se reconstruye en cada mensaje
│  └─ PODRIA: Cachear system prompt base
│
├─ Tools se reconstruyen en cada mensaje
│  └─ PODRIA: Cachear Prism tools
│
├─ Historial completo se pasa siempre
│  └─ PODRIA: Resumir conversaciones largas
│
└─ WorkflowOrchestrator se ejecuta siempre
   └─ PODRIA: Solo cuando es necesario

❌ INEFICIENTE:
├─ getHistory() consulta BD en cada mensaje
├─ prepareSystemPrompt() arma string gigante cada vez
└─ No hay caché de nada

PROBLEMA ACTUAL (antes del fix):
└─ Sin historial, la IA "olvidaba" contexto
   → ARREGLADO: Ahora pasa historial completo
```

---

## 8. Diagrama Completo del Flujo de un Mensaje

```
USUARIO ENVÍA: "¿Tenés Biupirena?"
    │
    ▼
WHATSAPP WEBHOOK (o Simulador)
    │
    ▼
ProcessWhatsAppWebhooks (Cron) / SimulatorController
    │
    ├──► extractContactId() → Crea/actualiza contacto
    │
    ├──► AgentEngineService::processMessage()
    │     │
    │     ├──► getOrCreateConversation() → Obtiene/crea conversación
    │     │
    │     ├──► addMessage(user, "¿Tenés Biupirena?") → Guarda en BD
    │     │
    │     ├──► WorkflowOrchestrator::executeWorkflow()
    │     │     └──► Detecta intención: "stock_check"
    │     │
    │     ├──► loadIndustryTools()
    │     │     └──► Carga tools de farmacia
    │     │           → verificar_stock
    │     │           → buscar_producto
    │     │           → consultar_precio
    │     │
    │     ├──► prepareSystemPrompt()
    │     │     └──► Arma prompt con:
    │     │           - System base
    │     │           - Contexto (Juan Pérez)
    │     │           - Tools disponibles
    │     │
    │     ├──► getHistory()
    │     │     └──► Obtiene mensajes anteriores:
    │     │           ["Hola", "¡Hola! ¿En qué puedo ayudarte?", "Querés..."]
    │     │
    │     └──► AiAgentService::generateResponse()
    │           │
    │           └──► Prism::text()
    │                 ├──► using('deepseek', 'deepseek-chat')
    │                 ├──► withSystemPrompt($preparedPrompt)
    │                 ├──► withMessages($history)  ← NUEVO FIX
    │                 ├──► withTools($tools)
    │                 └──► asText()
    │                       │
    │                       ▼ DEEPSEEK API
    │                       │
    │                       ├──► RECIBE:
    │                       │   - System: "Eres farmacéutico..."
    │                       │   - Messages: [conversación completa]
    │                       │   - Tools: [verificar_stock, ...]
    │                       │
    │                       ├──► PROCESA:
    │                       │   "Usuario pregunta por Biupirena.
    │                       │    Tengo tool verificar_stock.
    │                       │    La debo usar."
    │                       │
    │                       ├──► GENERA TOOL CALL:
    │                       │   {name: "verificar_stock", args: {...}}
    │                       │
    │                       └──► RETORNA
    │
    │     └──► addMessage(assistant, response) → Guarda respuesta
    │
    └──► Crea WhatsAppMessageLog (OUTGOING)
          │
          ▼
    ENVÍA RESPUESTA A USUARIO
```

---

## 9. Fix Aplicado: Contexto de Conversación

### Problema Identificado

**Situación:**
```
Usuario: "Hola"
IA: "¡Hola! Soy Farmacia Smart..."

Usuario: "Quiero un medicamento"
IA: "Para ayudarte..."

Usuario: "¿Tenés Biupirena?"
IA: "Para consultar stock necesito..."

Usuario: "Está bien, solo te estoy probando"
IA: "¡Hola! Soy Farmacia Smart..."  ❌ REINICIÓ
```

**Causa:**
```php
// ANTES - Solo pasaba el mensaje actual
$prismBuilder->withPrompt($userMessage);
// DeepSeek recibía: "Está bien, solo te estoy probando"
// Sin contexto, no sabía qué venía antes
```

### Solución Implementada

**Cambio 1: `AiAgentService.php`**
```php
public function generateResponse(
    string $prompt,
    ?string $systemPrompt = null,
    array $tools = [],
    ?string $vendorId = null,
    array $messages = []  // ← NUEVO PARÁMETRO
): array {
    // ...

    // Si hay historial de mensajes, usar withMessages para contexto
    if (!empty($messages)) {
        $prismBuilder->withMessages($messages);
    } else {
        $prismBuilder->withPrompt($prompt);
    }

    // ...
}
```

**Cambio 2: `AgentEngineService.php`**
```php
// 6.5. Obtener historial de conversación para contexto
$conversationHistory = $this->conversationStateService->getHistory($conversation->id);

$result = $this->aiAgentService->generateResponse(
    prompt: $userMessage,
    systemPrompt: $systemPrompt,
    tools: $prismTools,
    vendorId: (string) $vendorId,
    messages: $conversationHistory  // ← NUEVO: Historial completo
);
```

### Resultado

**AHORA:**
```
Usuario: "Hola"
IA: "¡Hola! Soy Farmacia Smart..."

Usuario: "Quiero un medicamento"
IA: "Para ayudarte..."

Usuario: "¿Tenés Biupirena?"
IA: "Para consultar stock necesito..."

Usuario: "Está bien, solo te estoy probando"
IA: "¡Entendido! Estás testeando mis capacidades. ✅ MANTIENE CONTEXTO
     Puedo ayudarte a consultar stock, precios, buscar medicamentos..."
```

---

## 10. Flujo de Datos Detallado

### 10.1. Desde que el Usuario Envía hasta que Recibe Respuesta

```
┌─────────────────────────────────────────────────────────────┐
│              PASO A PASO: MENSAJE → RESPUESTA              │
└─────────────────────────────────────────────────────────────┘

1. USUARIO ESCRIBE MENSAJE
   └─ "¿Tenés ibuprofeno?"

2. WEBHOOK ENTRA AL SISTEMA
   ├─ Si es REAL: Viene de Meta (HTTP POST)
   └─ Si es SIMULADOR: Se crea manualmente

3. WEBHOOK SE GUARDA EN BD
   └─ whatsapp_webhooks (status: pending)

4. CRÓNJOB PROCESA WEBHOOKS (o síncrono en simulador)
   └─ ProcessWhatsAppWebhooks

5. EXTRACT CONTACT ID
   ├─ Busca contacto por wa_id
   ├─ Si existe → actualiza nombre si está vacío
   └─ Si NO existe → CREA nuevo contacto (Source3 logic)

6. CREA MESSAGE LOG INCOMING
   └─ whatsapp_message_logs (is_incoming_message: 1)

7. OBTIENE O CREA CONVERSACIÓN
   └─ ai_agent_conversations

8. AGREGA MENSAJE AL HISTORIAL
   └─ ai_agent_messages (role: user)

9. WORKFLOW ORCHESTRATOR
   ├─ Detecta intención: "stock_check"
   ├─ Actualiza conversation_state si es necesario
   └─ Ejecuta tools si corresponde (pre-validación)

10. CARGA INDUSTRY TOOLS
    └─ Según industria (pharmacy, clinic, restaurant, etc.)

11. PREPARA SYSTEM PROMPT
    ├─ Prompt base del agente
    ├─ Contexto del cliente
    ├─ Información del carrito/obra social
    └─ Lista de herramientas disponibles

12. OBTIENE HISTORIAL DE CONVERSACIÓN
    └─ getHistory() → últimos 20 mensajes

13. LLAMA A AI AGENT SERVICE
    └─ generateResponse(
        prompt: "¿Tenés ibuprofeno?",
        systemPrompt: "...",
        tools: [$tool1, $tool2, ...],
        messages: $historial
    )

14. PRISM BUILDER ARMA REQUEST
    ├─ using('deepseek', 'deepseek-chat')
    ├─ withSystemPrompt($systemPrompt)
    ├─ withMessages($historial)
    └─ withTools($tools)

15. ENVÍA A DEEPSEEK API
    └─ HTTP POST con todo el contexto

16. DEEPSEEK PROCESA
    ├─ Analiza mensaje
    ├─ Revisa historial
    ├─ Decide si usar tool
    ├─ Si usa tool → ejecuta
    ├─ Genera respuesta
    └─ Retorna texto

17. RESPONSE SE PROCESA
    └─ $response->text (texto plano)

18. AGREGA RESPUESTA AL HISTORIAL
    └─ ai_agent_messages (role: assistant)

19. CREA MESSAGE LOG OUTGOING
    └─ whatsapp_message_logs (is_incoming_message: 0)

20. ENVÍA A USUARIO
    ├─ Si es REAL: WhatsApp API
    └─ Si es SIMULADOR: Retorna JSON

21. USUARIO RECIBE RESPUESTA
    └─ "Sí, tenemos ibuprofeno 600mg. Stock: 15 cajas..."
```

---

## 11. Estructura de Datos

### 11.1. Formato de Mensajes para DeepSeek

```php
// Formato que recibe DeepSeek
[
    [
        'role' => 'system',
        'content' => 'Eres un asistente farmacéutico...'
    ],
    [
        'role' => 'user',
        'content' => 'Hola'
    ],
    [
        'role' => 'assistant',
        'content' => '¡Hola! ¿En qué puedo ayudarte?'
    ],
    [
        'role' => 'user',
        'content' => '¿Tenés ibuprofeno?'
    ]
]
```

### 11.2. Formato de Tools para DeepSeek

```php
// Formato que recibe DeepSeek
[
    [
        'name' => 'verificar_stock',
        'description' => 'Verifica el stock de un medicamento',
        'parameters' => [
            'type' => 'object',
            'properties' => [
                'producto_nombre' => [
                    'type' => 'string',
                    'description' => 'Nombre del medicamento'
                ]
            ],
            'required' => ['producto_nombre']
        ]
    ]
]
```

---

## 12. Optimizaciones Futuras

### 12.1. Caching

```php
// ACTUAL: Se reconstruye todo en cada mensaje
$systemPrompt = $this->prepareSystemPrompt($agent, $prismTools, $conversation);
$prismTools = $this->loadIndustryTools($agent, $vendorId);

// FUTURO: Cachear prompts y tools
$cacheKey = "agent_{$agent->id}_prompt";
$systemPrompt = Cache::remember($cacheKey, 3600, function() use ($agent) {
    return $agent->system_prompt ?? $this->getDefaultSystemPrompt($agent);
});
```

### 12.2. Resumen de Conversaciones Largas

```php
// ACTUAL: Pasa hasta 20 mensajes completos
$history = $this->getHistory($conversation->id, 20);

// FUTURO: Resumir mensajes antiguos
if (count($history) > 10) {
    $recent = array_slice($history, -10);
    $summary = $this->summarizeMessages(array_slice($history, 0, -10));
    $history = array_merge([$summary], $recent);
}
```

### 12.3. Lazy Loading de Tools

```php
// ACTUAL: Carga todas las tools siempre
$tools = $this->industryToolService->getToolsForAgent($agent);

// FUTURO: Cargar solo según intención probable
$intention = $this->detectIntention($userMessage);
$tools = $this->industryToolService->getToolsForIntention($intention);
```

---

## 13. Conclusión

El sistema de AI Agent funciona mediante:

1. **Contexto Acumulativo**: Historial de conversación que se pasa a DeepSeek
2. **Herramientas Especializadas**: Tools que se cargan según la industria
3. **Decisión Automática**: DeepSeek decide cuándo usar cada tool
4. **Persistencia**: Todo se guarda en BD para mantener contexto

**Fix aplicado**: Ahora el historial completo se pasa a DeepSeek, permitiendo conversaciones coherentes multi-turno.

---

**FIN DEL DOCUMENTO**
