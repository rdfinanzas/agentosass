# AI Simulator - Contexto y Documentación

## Descripción General

El **AI Simulator** es una herramienta que permite probar los AI Agents de WhatsApp en un entorno controlado, simulando conversaciones reales sin usar WhatsApp. Los mensajes se procesan a través del **MISMO pipeline** que los mensajes reales de Meta/WhatsApp.

**URL del simulador**: `http://127.0.0.1:8000/central-console/simulator`

---

## Arquitectura del Simulador

### Flujo de Datos (IGUAL que Meta)

El simulador sigue el **EXACTO mismo flujo** que los webhooks reales de Meta:

```
1. USUARIO escribe en simulador
   ↓
2. Frontend envía POST a SimulatorController::sendMessage
   ↓
3. SimulatorController crea WhatsAppWebhook (PAYLOAD IDÉNTICO A META)
   {
     "entry": [{
       "changes": [{
         "value": {
           "messages": [{"from": "549351...", "text": {"body": "Hola"}}],
           "contacts": [{"wa_id": "549351..."}]
         }
       }]
     }]
   }
   ↓
4. processWebhookSynchronously() procesa el webhook:
   - Extrae mensaje del payload (IGUAL que ProcessWhatsAppWebhooks)
   - Busca/crea Contact por wa_id
   - Crea/obtiene AiAgentConversation session_id
   - Llama a AgentEngineService (IGUAL que ProcessWithAiAgentJob)
   ↓
5. AgentEngineService procesa con AI Agent
   - Detecta intención
   - Ejecuta tools si es necesario
   - Genera respuesta
   ↓
6. SimulatorService::recordOutgoingMessage() guarda respuesta
   ↓
7. Webhook se elimina (IGUAL que el proceso real)
   ↓
8. Respuesta vuelve al frontend (SÍNCRONO para el simulador)
   ↓
9. Frontend muestra la respuesta
```

### Diferencia con Producción

**Producción (WhatsApp real):**
- Meta envía webhook → Webhook se guarda en BD → Job asíncrono → AI Agent → Respuesta

**Simulador ( Desarrollo):**
- Usuario envía → Webhook se guarda en BD → Procesamiento SÍNCRONO → AI Agent → Respuesta

**EL PIPELINE ES EL MISMO**, solo cambia síncrono vs asíncrono para facilitar desarrollo.

### Modelos de Base de Datos

1. **simulator_sessions**: Sesiones de simulación activas
   - `session_id`: ID único de sesión
   - `simulated_phone_number`: Teléfono del cliente simulado
   - `vendors__id`: ID del vendor
   - `metadata`: Datos extra (customer_name, ai_agent, etc.)
   - `status`: active/completed

2. **simulator_messages**: Mensajes de la sesión
   - `direction`: incoming (usuario) / outgoing (agente)
   - `message_content`: Contenido del mensaje
   - `tools_executed`: Tools que ejecutó el agente
   - `api_calls`: Llamadas a APIs externas
   - `intention_detected`: Intención detectada
   - `debug_info`: Info de debugging (tokens, tiempo, etc.)

3. **contacts**: Contactos creados/actualizados por el simulador
   - `wa_id`: Número de WhatsApp (usado como ID único)
   - `first_name`, `last_name`: Nombre del cliente
   - `vendors__id`: Vendor al que pertenece

4. **whatsapp_webhooks**: Webhooks creados por el simulador
   - Header `X-Simulator-Mode: true` indica modo simulación
   - Header `X-Simulator-Session-Id`: ID de la sesión
   - Payload idéntico a WhatsApp real

---

## Archivos Principales

### Frontend
- **`resources/views/dashboard/simulator.blade.php`**: Vista principal del simulador
  - Usa Alpine.js para reactividad
  - Campos: `customerPhone`, `customerName` (personalizables)
  - Polling cada 2 segundos para nuevos mensajes

### Backend
- **`app/Http/Controllers/Dashboard/SimulatorController.php`**: Controller
  - `getVendors()`: Lista vendors con AI Agents activos
  - `createSession()`: Crea nueva sesión (acepta phone, customer_name)
  - `sendMessage()`: Envía mensaje al AI Agent
  - `pollMessages()`: Polling para nuevas respuestas
  - `clearSession()`: Limpia mensajes de la sesión
  - `endSession()`: Termina sesión

- **`app/Services/SimulatorService.php`**: Lógica principal
  - `createSession()`: Crea sesión con teléfono/nombre personalizados
  - `sendMessageToAgent()`: Crea webhook payload
  - `getOrCreateSimulatedContact()`: Busca o crea contacto
  - `createMetaWebhookPayload()`: Genera payload idéntico a WhatsApp
  - `recordOutgoingMessage()`: Guarda respuesta del agente

### Rutas (routes/web.php)
```php
Route::prefix('simulator')->group(function () {
    Route::get('/', [SimulatorController::class, 'index'])->name('simulator');
    Route::get('/vendors', [SimulatorController::class, 'getVendors'])->name('simulator.vendors');
    Route::post('/session/create', [SimulatorController::class, 'createSession'])->name('simulator.session.create');
    Route::post('/send', [SimulatorController::class, 'sendMessage'])->name('simulator.send');
    Route::get('/poll', [SimulatorController::class, 'pollMessages'])->name('simulator.poll');
    Route::post('/clear', [SimulatorController::class, 'clearSession'])->name('simulator.clear');
    Route::post('/end', [SimulatorController::class, 'endSession'])->name('simulator.end');
});
```

---

## Usuarios de Prueba (Vendors)

### 1. Farmacia la Ciudad

#### Credenciales
- **URL**: `http://127.0.0.1:8000/login`
- **Usuario**: `farmacia_ciudad`
- **Contraseña**: `demo123`
- **Rol**: Vendor (no Super Admin)
- **Vendor Asociado**: Farmacia la Ciudad (ID: 1)

#### Configuración del AI Agent
- **Industry Type**: pharmacy
- **AI Provider**: DeepSeek
- **Model**: deepseek-chat
- **Temperature**: 0.7
- **Max Tokens**: 4000

#### Contactos de Prueba Creados
1. Ana Rodriguez (5493511111111) - "Hola, quisiera saber si tienen ibuprofeno 600mg"
2. Roberto Fernandez (5493512222222) - "¿Cuánto cuesta la amoxicilina 500mg?"
3. Maria Lopez (5493513333333) - "Tienen paracetamol 500mg?"
4. Diego Torres (5493514444444) - "¿Hacen envíos a domicilio?"
5. Laura Sanchez (5493515555555) - "¿A qué hora cierran hoy?"

#### URL del Chat
`http://127.0.0.1:8000/vendor-console/whatsapp/contact/chat`

---

### 2. Consultorio Dr. Pérez

#### Credenciales
- **URL**: `http://127.0.0.1:8000/login`
- **Usuario**: `consultorio_perez`
- **Contraseña**: `demo123`
- **Rol**: Vendor (no Super Admin)
- **Vendor Asociado**: Consultorio Dr. Pérez (ID: 3)
- **Email**: contacto@consultorioperez.com.ar
- **Teléfono**: +54 9 3765 444-500

#### Configuración del AI Agent
- **Industry Type**: clinic
- **AI Provider**: DeepSeek
- **Model**: deepseek-chat
- **Temperature**: 0.7
- **Max Tokens**: 4000
- **System Prompt**: "Eres el asistente virtual del Consultorio Dr. Pérez. Tu función es ayudar a los pacientes a agendar turnos, responder preguntas sobre horarios de atención, specialties disponibles, y proporcionar información general del consultorio. Siempre mantén un tono profesional y empático."

#### Contactos de Prueba Creados
1. María González (5493765111111) - "Hola, quisiera agendar un turno para medicina general"
2. Carlos Rodríguez (5493765222222) - "¿Qué horarios de atención tienen?"
3. Ana Martínez (5493765333333) - "Necesito cancelar mi turno de mañana"
4. Jorge López (5493765444444) - "¿Atienden por obra social?"
5. Lucía Fernández (5493765555555) - "Tienen turnos disponibles para pediatría?"

#### Grupos de Contactos
- Pacientes Activos
- Turnos Pendientes
- Pacientes Nuevos

#### URL del Chat
`http://127.0.0.1:8000/vendor-console/whatsapp/contact/chat`

---

## Configuración del AI Agent (Farmacia la Ciudad)

**Vendor**: Farmacia la Ciudad
**Industry Type**: pharmacy
**AI Provider**: DeepSeek
**Model**: deepseek-chat
**Temperature**: 0.7
**Max Tokens**: 1000

### Workflow Implementado (WorkflowOrchestratorService)

El agente de farmacia sigue este flujo:
1. **Greeting** → Saludo inicial
2. **Understanding** → Captura nombre del cliente
3. **Consulting** → Consulta de productos (ejecuta tools)
4. **Offering** → Oferta de productos
5. **Capturing** → Captura datos de compra
6. **Payment** → Procesamiento de pago
7. **Fulfillment** → Coordinación de entrega
8. **Closing** → Cierre de conversación

### Intenciones Soportadas (IntentionDetectionService)

- `greeting`: Hola, buenos días, etc.
- `farewell`: Chau, adiós, etc.
- `product_inquiry`: Tienen, busco, necesito [producto]
- `stock_check`: ¿Tienen stock?
- `price_inquiry`: ¿Cuánto cuesta?
- `purchase`: Quiero comprar, confirmo
- `appointment`: Necesito turno, agendar
- `reservation`: Reservar mesa/lugar
- `info_request`: Horarios, ubicación
- `support`: Ayuda, problemas

---

## Cómo Funciona el Reconocimiento de Clientes

### Primer Contacto
```
Teléfono: 5493511111111
Nombre: Juan Pérez
→ Crea NUEVO contacto en la base de datos
→ Contact ID: 10
```

### Segundo Contacto (Mismo Teléfono)
```
Teléfono: 5493511111111 (MISMO)
Nombre: Juan Pérez (o diferente)
→ Usa contacto EXISTENTE (ID: 10)
→ El AI Agent puede ver historial previo
→ Puede saludar por nombre: "Hola Juan, ¿en qué puedo ayudarte hoy?"
```

### Por qué Funciona
- El `wa_id` (número de WhatsApp) es el identificador único
- Si el número ya existe en la tabla `contacts`, se reutiliza
- El AI Agent accede al historial de mensajes del contacto
- Puede recordar información previa (nombre, productos consultados, etc.)

---

## Fixes Recientes Aplicados

### 1. Modelo `AiAgent` - `model_config` Accessor
**Problema**: `array_merge()` recibía string JSON en lugar de array
**Solución**: Decodificar JSON antes del merge
```php
public function getModelConfigAttribute(): array
{
    $config = $this->attributes['model_config'] ?? '[]';
    if (is_string($config)) {
        $config = json_decode($config, true) ?? [];
    }
    return array_merge([...], $config);
}
```

### 2. `WhatsAppService` - Query `read_at` Inexistente
**Problema**: Consulta usaba columna `read_at` que no existe
**Solución**: Cambiar a contar mensajes entrantes
```php
->withCount(['messageLogs as unread_count' => function ($query) {
    $query->where('is_incoming_message', 1);
}])
```

### 3. `WhatsAppWebhook` - `_uid` en Tabla sin esa Columna
**Problema**: Modelo base agregaba `_uid` automáticamente pero tabla no tenía esa columna
**Solución**: Boot method para remover `_uid` antes de guardar
```php
protected static function boot() {
    parent::boot();
    static::creating(function ($model) {
        if (isset($model->attributes['_uid'])) {
            unset($model->attributes['_uid']);
        }
    });
}
```

### 4. Sidebar Collapse/Expand en Super Admin
**Problema**: Sidebar no se colapsaba en super admin
**Solución**: Agregar `hasCentralAccess()` al condition de `lw-minimized-menu`

### 5. Traducciones al Español
**Problema**: Chat view en inglés
**Solución**: Agregar +50 traducciones en `lang/es/messages.php`

---

## Uso del Simulador

### Paso a Paso

1. **Ingresar datos del cliente**
   - Número: `5493511234567` (sin + ni espacios)
   - Nombre: `Juan Pérez`

2. **Seleccionar vendor**
   - Click en "Farmacia la Ciudad"
   - Se crea sesión automáticamente

3. **Chatear**
   - Escribir mensaje y presionar Enter
   - El AI Agent responde
   - El Panel de Debug muestra:
     - Tokens usados
     - Tiempo de procesamiento
     - Tools ejecutadas
     - Llamadas API
     - Intención detectada

4. **Probar reconocimiento**
   - Terminar sesión (botón Stop)
   - Mantener el MISMO número
   - Cambiar el nombre (opcional)
   - Seleccionar vendor nuevamente
   - El agente reconocerá al cliente

### Variables de Estado del Frontend

```javascript
{
    customerPhone: '5493511111111',      // Teléfono del cliente
    customerName: 'Juan Pérez',           // Nombre del cliente
    selectedVendor: null,                 // Vendor seleccionado
    isSessionActive: false,               // Sesión activa
    isProcessing: false,                  // Esperando respuesta
    messages: [],                         // Historial de mensajes
    sessionId: null,                      // ID de sesión
    lastDebugInfo: null,                  // Info de última respuesta
    lastToolsExecuted: null,              // Tools ejecutadas
    lastApiCalls: null,                   // Llamadas API
    lastIntention: null                   // Intención detectada
}
```

---

## Próximos Pasos / Mejoras Pendientes

1. **Mejorar search de vendors** - Actualmente busca solo por nombre
2. **Guardar historial de sesiones** - Para analizar conversaciones posteriores
3. **Exportar conversaciones** - Para análisis o testing
4. **Modo de conversación automática** - Que el bot inicie conversación
5. **Simular multimedia** - Imágenes, videos, documentos
6. **Simular botones interactivos** - Respuestas quick reply
7. **Métricas de rendimiento** - Tiempo de respuesta promedio, etc.

---

## Comandos Útiles

### Ver contactos del vendor
```php
// Farmacia la Ciudad (ID: 1)
\DB::table('contacts')->where('vendors__id', 1)->get();

// Consultorio Dr. Pérez (ID: 3)
\DB::table('contacts')->where('vendors__id', 3)->get();
```

### Ver mensajes de WhatsApp
```php
// Farmacia la Ciudad (ID: 1)
\DB::table('whatsapp_message_logs')->where('vendors__id', 1)->latest()->get();

// Consultorio Dr. Pérez (ID: 3)
\DB::table('whatsapp_message_logs')->where('vendors__id', 3)->latest()->get();
```

### Ver sesiones del simulador
```php
\App\Models\SimulatorSession::with('messages')->get();
```

### Limpiar caché
```bash
php artisan optimize:clear
```

### Probar simulador desde Tinker
```php
$service = app(\App\Services\SimulatorService::class);
$session = $service->createSession(1, 1, '5493519999999', 'Juan Pérez');
$result = $service->sendMessageToAgent($session->session_id, 'Hola, necesito ibuprofeno');
```

---

## Notas Importantes

- **El simulador NO envía mensajes reales a WhatsApp** - Todo es local
- **Los contactos creados SÍ se guardan en la base de datos** - Aparecen en el chat del vendor
- **El mismo número = mismo contacto** - El AI Agent puede reconocer clientes recurrentes
- **Los webhooks creados tienen flag de simulador** - Se pueden filtrar si es necesario
- **Timeout de 10 segundos** - Si el bot no responde, el input se desbloquea automáticamente

---

## Configuración de Ambiente

**Archivo**: `.env`
```
DEEPSEEK_API_KEY=sk-560fbfd10e5b49d487bef967c978b744
DEEPSEEK_URL=https://api.deepseek.com/v1
NGROK_URL=https://06dddb64a074.ngrok-free.app
```

---

## PROBLEMA RESUELTO - 2026-01-15

### ✅ CAUSA RAÍZ IDENTIFICADA

El modelo `WhatsAppMessageLog` tenía **nombres de columnas INCORRECTOS** en el `$fillable`:
- Tenía `'message_content'` cuando la columna real es `'message'`
- Tenía `'wa_message_id'` cuando la columna real es `'wamid'`

Esto causaba que Laravel ignorara silenciosamente estos campos al crear registros desde el simulador (debido a la protección de mass assignment), resultando en registros con `message=NULL`.

### ✅ SOLUCIÓN APLICADA

**Archivo**: `app/Models/WhatsAppMessageLog.php`

**Antes (INCORRECTO)**:
```php
protected $fillable = [
    'vendors__id',
    'contacts__id',
    'message_type',
    'message_content',     // ❌ NO EXISTE en la tabla
    'status',
    'messaged_at',
    'is_incoming_message',
    'wa_message_id',       // ❌ NO EXISTE en la tabla
];
```

**Después (CORRECTO)**:
```php
protected $fillable = [
    '_id',
    '_uid',
    'vendors__id',
    'contacts__id',
    'campaigns__id',
    'message',                    // ✅ Columna real en la BD
    'status',
    'messaged_at',
    'is_incoming_message',
    'wamid',                      // ✅ Columna real en la BD
    'wab_phone_number_id',
    'contact_wa_id',
    'is_forwarded',
    'replied_to_whatsapp_message_logs__uid',
    'messaged_by_users__id',
    'is_system_message',
    '__data',
];
```

### Columnas REALES de la tabla `whatsapp_message_logs`:
```
_id, _uid, status, updated_at, created_at,
message, contacts__id, campaigns__id, vendors__id, contact_wa_id,
wamid, wab_phone_number_id, is_incoming_message, __data,
messaged_at, is_forwarded, replied_to_whatsapp_message_logs__uid,
messaged_by_users__id, is_system_message
```

---

## NOTAS ADICIONALES

### Cambios Realizados Antes de Encontrar la Causa

#### 1. `app/Jobs/ProcessWithAiAgentJob.php`
```php
// Agregado: Crear mensaje INCOMING al inicio del handle()
$incomingMessageLog = \App\Models\WhatsAppMessageLog::create([
    'vendors__id' => $this->vendorId,
    'contacts__id' => $this->contactId,
    'message' => $this->userMessage,  // CORRECTO: no 'message_content'
    'status' => 'received',
    'messaged_at' => now(),
    'is_incoming_message' => 1,
    'wamid' => 'wamid.' . \Illuminate\Support\Str::random(30),
]);

// Agregado: Crear mensaje OUTGOING siempre (antes solo para Meta)
$messageLog = \App\Models\WhatsAppMessageLog::create([
    'vendors__id' => $this->vendorId,
    'contacts__id' => $this->contactId,
    'message' => $response,
    'status' => 'pending',
    'messaged_at' => now(),
    'is_incoming_message' => 0,
    'wamid' => $this->simulatorSessionId ? 'sim-' . \Illuminate\Support\Str::random(30) : null,
]);
```

#### 2. `app/Http/Controllers/Dashboard/SimulatorController.php`
```php
// Modificado: Pasar contact_id desde sendMessageToAgent()
$response = $this->processWebhookSynchronously(
    $webhook,
    $session->vendors__id,
    $webhookResult['contact_id'] ?? null  // <-- Usar contacto ya creado
);

// Modificado: processWebhookSynchronously() ahora acepta $contactId
protected function processWebhookSynchronously(
    \App\Models\WhatsAppWebhook $webhook,
    int $vendorId,
    ?int $contactId = null
): array {
    // Crea mensajes INCOMING y OUTGOING en whatsapp_message_logs
}
```

### Estructura Correcta de `whatsapp_message_logs`
```
Columnas que EXISTEN:
- _id, _uid
- message (text) ← USAR ESTA (NO 'message_content')
- status
- messaged_at
- is_incoming_message
- vendors__id
- contacts__id
- wamid
- created_at, updated_at

Columnas que NO EXISTEN (causan error si se usan):
- message_type ❌
- message_content ❌
```

### Flujo Actual (Depuración Necesaria)
```
1. SimulatorService::sendMessageToAgent()
   - Crea Contact ✅
   - Crea WhatsAppWebhook ✅
   - Devuelve contact_id en el array ✅

2. SimulatorController::sendMessage()
   - Obtiene webhookResult ✅
   - Llama processWebhookSynchronously($webhook, $vendorId, $contactId) ✅

3. processWebhookSynchronously()
   - Debería crear whatsapp_message_logs ❌ NO LO HACE
   - $contactId puede ser null o puede haber excepción silenciosa
```

### Logs Observados
```
[2026-01-15 12:51:56] local.INFO: Simulator message sent to AI Agent
[2026-01-15 12:51:56] local.INFO: New conversation created
[2026-01-15 12:51:56] local.INFO: Intention detected
[2026-01-15 12:51:56] local.INFO: Simulator outgoing message recorded
```
**NO se ve** creación de `whatsapp_message_logs`.

### Próximos Pasos para Diagnosticar
1. **Agregar Log antes de crear mensaje** para ver si `$contactId` es null
2. **Try-catch específico** alrededor de `WhatsAppMessageLog::create()`
3. **Verificar si el problema es que el simulador usa procesamiento síncrono** y no pasa por `ProcessWithAiAgentJob`

### Datos de Prueba

**Farmacia la Ciudad (ID: 1)**
- Usuario: `farmacia_ciudad` / `demo123`
- Teléfonos probados: `5493511111111`, `5493512222222`
- Mensajes: "hola farmacia", "tienen ibuprofeno"

**Consultorio Dr. Pérez (ID: 3)**
- Usuario: `consultorio_perez` / `demo123`
- Teléfonos probados: `5493765111111`, `5493765222222`
- Mensajes: "hola consultorio", "necesito agendar un turno"

### Código para Debuggear
```php
// Agregar en processWebhookSynchronously()
\Log::info('processWebhookSynchronously DEBUG', [
    'contactId' => $contactId,
    'contactId_type' => gettype($contactId),
    'userMessage' => $userMessage,
]);

if ($contactId) {
    try {
        $log = \App\Models\WhatsAppMessageLog::create([...]);
        \Log::info('Message log created', ['id' => $log->id]);
    } catch (\Exception $e) {
        \Log::error('Error creating message log', ['error' => $e->getMessage()]);
    }
} else {
    \Log::warning('contactId is NULL, cannot create message log');
}
```

---

---

## ARQUITECTURA CORRECTA - 2026-01-15

### Comparación: Source3 vs Con AI Agent

| Concepto | Source3 (Original) | Con AI Agent (Actual) |
|----------|-------------------|----------------------|
| **Crear Contacto** | ✅ Sí, si no existe | ❌ NO - Solo busca |
| **Mensaje INCOMING** | ✅ whatsapp_message_logs | ✅ whatsapp_message_logs |
| **Bot Replies** | BotFlow, BotReply | ❌ Reemplazado por AI Agent |
| **Respuesta** | Bot tradicional | ✅ AI Agent + Tools |
| **Mensaje OUTGOING** | ✅ whatsapp_message_logs | ✅ whatsapp_message_logs |
| **Conversación** | No manejada | ✅ AiAgentConversation (memoria) |

### Flujo Original Source3 (WhatsAppServiceEngine.php:3257-3287)

```php
// 1. Extraer datos del payload
$waId = Arr::get($messageObject, '0.from');
$profileName = Arr::get($messageEntry, '0.changes.0.value.contacts.0.profile.name');

// 2. Buscar contacto por wa_id
$contact = $this->contactRepository->getVendorContactByWaId($waId, $vendorId);

// 3. Si existe, actualizar nombre si está vacío
if (!__isEmpty($contact)) {
    if (!$contact->first_name) {
        $firstName = Arr::get(explode(' ', $profileName), '0');
        $contact = $this->contactRepository->updateIt($contact, [
            'first_name' => $firstName,
            'last_name' => str_replace($firstName, ' ', $profileName),
        ], $vendorId);
    }
}
// 4. Si NO existe, CREAR NUEVO CONTACTO
else {
    $firstName = Arr::get(explode(' ', $profileName), '0');
    $contact = $this->contactRepository->storeContact([
        'first_name' => $firstName,
        'last_name' => str_replace($firstName, ' ', $profileName),
        'phone_number' => $waId,
    ], $vendorId);
}

// 5. Guardar mensaje entrante
$this->whatsAppMessageLogRepository->storeIncomingMessage(...);
```

### Flujo Completo con AI Agent (Debe ser)

```
┌─────────────────────────────────────────────────────────────┐
│ 1. META/SIMULADOR envía webhook                              │
│    - Payload con wa_id, message, profile_name                │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ 2. Webhook se guarda en BD (whatsapp_webhooks)              │
│    - status: 'pending'                                       │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ 3. ProcessWhatsAppWebhooks (Cron/Job) procesa webhook       │
│    Extrae del payload:                                       │
│    - $waId = message[0]['from']                             │
│    - $messageBody = message[0]['text']['body']              │
│    - $profileName = contacts[0]['profile']['name']          │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ 4. LÓGICA SOURCE3: Busca o CREA Contacto                    │
│                                                             │
│    $contact = Contact::where('wa_id', $waId)->first();      │
│                                                             │
│    if ($contact) {                                          │
│        // Actualiza nombre si está vacío                    │
│    } else {                                                 │
│        // CREA NUEVO CONTACTO (Source3 línea 3281)          │
│        $nameParts = explode(' ', $profileName, 2);          │
│        $contact = Contact::create([                         │
│            'vendors__id' => $vendorId,                      │
│            'wa_id' => $waId,                                │
│            'first_name' => $nameParts[0] ?? 'Cliente',      │
│            'last_name' => $nameParts[1] ?? '',              │
│            'status' => 1,                                   │
│        ]);                                                  │
│    }                                                        │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ 5. Crea mensaje INCOMING en whatsapp_message_logs           │
│    WhatsAppMessageLog::create([                             │
│        'vendors__id' => $vendorId,                          │
│        'contacts__id' => $contact->_id,  ← SIEMPRE existe   │
│        'message' => $messageBody,                           │
│        'is_incoming_message' => 1,                          │
│        'status' => 'received',                              │
│        'wamid' => $messageWamid,                            │
│    ])                                                       │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ 6. Busca o CREA conversación (AiAgentConversation)          │
│    - Si existe conversación activa → usa su session_id       │
│    - Si NO existe → crea nuevo session_id                   │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ 7. Procesa con AI Agent                                     │
│    AgentEngineService::processMessage([                     │
│        'vendorId' => $vendorId,                             │
│        'userMessage' => $messageBody,                       │
│        'contactId' => $contact->_id,  ← SIEMPRE tiene ID   │
│        'sessionId' => $sessionId,                           │
│    ])                                                       │
│                                                             │
│    El AI Agent:                                             │
│    - Detecta intención                                     │
│    - Ejecuta tools (checkProducts, etc.)                   │
│    - Genera respuesta                                      │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ 8. Crea mensaje OUTGOING en whatsapp_message_logs           │
│    WhatsAppMessageLog::create([                             │
│        'vendors__id' => $vendorId,                          │
│        'contacts__id' => $contact->_id,                     │
│        'message' => $aiResponse,                            │
│        'is_incoming_message' => 0,                          │
│        'status' => 'sent',                                  │
│    ])                                                       │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ 9. Envía respuesta                                          │
│    - Si es Meta → WhatsAppService::sendTextMessage()        │
│    - Si es Simulador → SimulatorService::recordOutgoing()   │
└─────────────────────────────────────────────────────────────┘
```

### Problema Identificado

**Línea 230-242 de `ProcessWhatsAppWebhooks.php`:**
```php
protected function extractContactId(array $payload, int $vendorId, ?string $phone): ?int
{
    if (!$phone) {
        return null;
    }

    // Buscar contacto por teléfono y vendor
    $contact = Contact::where('vendors__id', $vendorId)
        ->where('wa_id', $phone)
        ->first();

    return $contact?->_id;  // ❌ Retorna null si no existe
}
```

**Falta la lógica de crear el contacto si no existe** (como en Source3 línea 3281).

### Cambios Necesarios

1. **Modificar `extractContactId()`** para crear contacto si no existe
2. **Eliminar lógica del simulador que crea contacto prematuramente**
3. **El simulador debe ser "tonto"** - solo enviar webhook, no crear contactos

---

## IMPLEMENTACIÓN COMPLETADA - 2026-01-16

### Cambios Realizados

#### 1. ProcessBotRepliesJob Creado
- **Archivo**: `app/Jobs/ProcessBotRepliesJob.php`
- **Propósito**: Fallback cuando AI Agent falla (sin crédito, timeouts, errores)
- **Lógica**: Basado en Source3 (WhatsAppServiceEngine.php:2644-2730)
  - Busca BotReply por keyword matching
  - Procesa respuesta y crea WhatsAppMessageLog
  - Envía mensaje por WhatsApp

#### 2. extractContactId() Actualizado
- **Archivo**: `app/Console/Commands/ProcessWhatsAppWebhooks.php`
- **Cambio**: Ahora CREA el contacto si no existe (Source3 línea 3281)
- **Método agregado**: `extractProfileName()` - Extrae nombre del perfil del payload

```php
// 1. Buscar contacto
$contact = Contact::where('vendors__id', $vendorId)
    ->where('wa_id', $phone)->first();

// 2. Si existe, actualizar nombre si está vacío
if ($contact && !$contact->first_name) {
    // Actualizar con profile_name del payload
}

// 3. Si NO existe, CREAR NUEVO CONTACTO
if (!$contact) {
    $contact = Contact::create([
        'vendors__id' => $vendorId,
        'wa_id' => $phone,
        'first_name' => $nameParts[0] ?? 'Cliente',
        'last_name' => $nameParts[1] ?? '',
        'status' => 1,
    ]);
}
```

#### 3. SimulatorService Actualizado
- **Archivo**: `app/Services/SimulatorService.php`
- **Cambio**: Eliminada creación prematura de contacto
- **Resultado**: El simulador ahora es "tonto" como Meta - solo crea webhooks

**Antes**:
```php
// 2. Ensure a contact exists for the simulated phone number
$contact = $this->getOrCreateSimulatedContact($session);
```

**Después**:
```php
// NO retornamos contact_id - será creado por el procesador del webhook
return [
    'success' => true,
    'webhook_id' => $webhook->id,
    // 'contact_id' => ELIMINADO
];
```

#### 4. SimulatorController Actualizado
- **Archivo**: `app/Http/Controllers/Dashboard/SimulatorController.php`
- **Cambios**:
  1. Eliminado parámetro `$contactId` de `processWebhookSynchronously()`
  2. `extractContactId()` ahora CREA contactos si no existen
  3. Agregado método `extractProfileName()`

### Flujo Unificado

```
┌─────────────────────────────────────────────────────────────┐
│ META / SIMULADOR (Ambos "tontos")                            │
│   Solo crean webhook con payload idéntico                    │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ ProcessWhatsAppWebhooks / SimulatorController               │
│   → extractContactId() CREA contacto si no existe ✅         │
│   → Crea WhatsAppMessageLog INCOMING ✅                      │
│   → ProcessWithAiAgentJob / AI Agent                        │
│   → Crea WhatsAppMessageLog OUTGOING ✅                      │
└─────────────────────────────────────────────────────────────┘
                            ↓
                Si AI Agent falla ↓
┌─────────────────────────────────────────────────────────────┐
│ ProcessBotRepliesJob (Fallback)                             │
│   → Busca BotReply por keyword                              │
│   → Responde con reglas predefinidas                         │
└─────────────────────────────────────────────────────────────┘
```

### Validación Pendiente

- [ ] Probar flujo completo con Simulador
- [ ] Probar flujo con Meta (producción)
- [ ] Verificar creación automática de contactos
- [ ] Verificar fallback a BotReply cuando AI Agent falla

---

Última actualización: 2026-01-16 (Implementación completada)
