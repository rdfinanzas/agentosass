# FASE 1: DESCUBRIMIENTO Y AUDITORÍA DE LA ARQUITECTURA ACTUAL

## Fecha: 2026-01-13

## Objetivo
Analizar la estructura actual del código WhatsJet SaaS para comprender:
1. Flujo de entrada de mensajes de WhatsApp (Webhook)
2. Flujo de salida de mensajes a WhatsApp
3. Estructura de gestión de usuarios/suscripciones
4. Almacenamiento de credenciales de Meta

---

## 1. FLUJO DE ENTRADA (WEBHOOK) - MENSAJES DE META

### 1.1 Ruta del Webhook
**Archivo:** `routes/web.php` (línea 1358)
```php
Route::any('whatsapp-webhook/{vendorUid}', [
    WhatsAppServiceController::class,
    'webhook',
])->name('vendor.whatsapp_webhook');
```

**URL Ejemplo:** `http://127.0.0.1:8000/whatsapp-webhook/{vendorUid}`

**Excepción CSRF:**
```php
// app/Http/Middleware/VerifyCsrfToken.php (línea 21)
'whatsapp-webhook/*',
```

### 1.2 Controlador del Webhook
**Archivo:** `Source3/app/Yantrana/Components/WhatsAppService/Controllers/WhatsAppServiceController.php`

**Método:** `webhook(BaseRequestTwo $request, $vendorUid)` (línea 614)

**Flujo del Método:**

#### A. Verificación del Webhook (GET)
```php
// Verificación inicial de Meta para confirmar el webhook
if ($request->isMethod('get')) {
    if ($request->has('hub_challenge') and $request->has('hub_verify_token')) {
        $verifyToken = sha1($vendorUid);
        if ($request->get('hub_verify_token') === $verifyToken) {
            // Verificación exitosa - retorna challenge
            return response($request->get('hub_challenge'));
        }
    }
    return response('Invalid request', 403);
}
```

#### B. Procesamiento de Mensajes (POST)
```php
// Procesa el payload del webhook
$this->whatsAppServiceEngine->processWebhook($request, $vendorUid);
return response('done', 200);
```

### 1.3 Procesamiento del Webhook
**Archivo:** `Source3/app/Yantrana/Components/WhatsAppService/WhatsAppServiceEngine.php`

**Método:** `processWebhook($request, $vendorUid)` (línea 3005)

**Lógica de Procesamiento:**

```php
// Dos modos de procesamiento:
if (!getAppSettings('enable_wa_webhook_process_using_db')) {
    // MODO 1: Procesamiento síncrono directo
    return $this->processWebhookRequest($request, $vendorUid);
}

// MODO 2: Procesamiento asíncrono con base de datos
$webhookEntry = WhatsAppWebhookModel::create([
    '_uid' => YesSecurity::generateUid(),
    'payload' => $request->all(),
    'headers' => $request->headers->all(),
    'vendors__id' => $vendorId,
]);
```

### 1.4 Estructura del JSON de Entrada

**Formato del Payload de Meta:**
```json
{
  "entry": [
    {
      "changes": [
        {
          "field": "messages|account_update|history|smb_app_state_sync",
          "value": {
            "metadata": {
              "phone_number_id": "123456789"
            },
            "messages": [
              {
                "id": "wamid.xxxx",
                "from": "5491112345678",
                "to": "5491198765432",
                "timestamp": 1234567890,
                "type": "text|interactive|button|image|video|audio|document|sticker|location|contacts",
                "text": {
                  "body": "mensaje del usuario"
                }
              }
            ],
            "statuses": [
              {
                "id": "wamid.xxxx",
                "status": "sent|delivered|read|failed",
                "timestamp": 1234567890
              }
            ]
          }
        }
      ]
    }
  ]
}
```

**Campos Extraídos en processWebhookRequest (línea 3048):**

```php
$webhookField = Arr::get($messageEntry, '0.changes.0.field');

// Tipos de campo:
// 1. 'messages' - Mensajes entrantes o salientes
// 2. 'account_update' - Actualización de cuenta
// 3. 'history' - Historial
// 4. 'smb_app_state_sync' - Sincronización de estado

$phoneNumberId = Arr::get($messageEntry, '0.changes.0.value.metadata.phone_number_id');
$messageStatusObject = Arr::get($messageEntry, '0.changes.0.value.statuses');
$messageObject = Arr::get($messageEntry, '0.changes.0.value.messages');
```

### 1.5 Tipos de Mensajes Soportados

```php
// Texto
'messageType == 'text'
$messageBody = Arr::get($messageObject, '0.text.body');

// Interactivo (botones/listas)
'messageType == 'interactive'
$messageBody = Arr::get($messageObject, '0.interactive.button_reply.title');
// o
$messageBody = Arr::get($messageObject, '0.interactive.list_reply.title');

// Botones antiguos
'messageType == 'button'
$messageBody = Arr::get($messageObject, '0.button.text');

// Media (imagen, video, audio, documento, sticker)
if (in_array($messageType, ['image', 'video', 'audio', 'document', 'sticker'])) {
    $downloadedFileInfo = $this->mediaEngine->downloadAndStoreMediaFile(
        $this->whatsAppApiService->downloadMedia(
            Arr::get($messageObject, "0.$messageType.id"),
            $vendorId
        ),
        $vendorUid,
        $messageType
    );
    $mediaData = [
        'type' => $messageType,
        'link' => Arr::get($downloadedFileInfo, 'path'),
        'caption' => Arr::get($messageObject, "0.$messageType.caption"),
        'mime_type' => Arr::get($messageObject, "0.$messageType.mime_type"),
        'file_name' => Arr::get($downloadedFileInfo, 'fileName'),
        'original_filename' => Arr::get($downloadedFileInfo, 'fileName'),
    ];
}

// Ubicación y contactos
if (in_array($messageType, ['location', 'contacts'])) {
    $otherMessageData = [
        'type' => $messageType,
        'data' => Arr::get($messageObject, "0.$messageType"),
    ];
}
```

### 1.6 Comando de Procesamiento Asíncrono

**Archivo:** `app/Console/Commands/ProcessWhatsAppWebhooks.php`

```php
protected $signature = 'whatsapp:webhooks:process {webhooksCount=25}';
protected $description = 'Process pending webhooks';

// Lee webhooks pendientes de la base de datos
$webhooks = WhatsAppWebhook::where('status', 'pending')
    ->limit($webhooksCount)
    ->get();

// Procesa cada webhook
app()->make(WhatsAppServiceService::class)->processWebhookRequest($request, $webhook->vendors__id);
```

---

## 2. FLUJO DE SALIDA - ENVÍO DE MENSAJES A WHATSAPP

### 2.1 Servicio de API de WhatsApp

**Archivo:** `Source3/app/Yantrana/Components/WhatsAppService/Services/WhatsAppApiService.php`

**Configuración:**
```php
protected $baseApiRequestEndpoint = 'https://graph.facebook.com/v23.0/';
protected $waAccountId;           // WhatsApp Business Account ID
protected $whatsAppPhoneNumberId;  // Phone number ID
protected $accessToken;           // Access token de Meta
protected $vendorId = null;
```

### 2.2 Métodos de Envío de Mensajes

#### A. Envío de Mensaje Interactivo
```php
// Línea 1774
$sendMessageResult = $this->whatsAppApiService->sendInteractiveMessage($contact->wa_id, [
    'type' => 'button|list|product_list|product',
    // ... datos del mensaje interactivo
], $contact->vendors__id);
```

#### B. Envío de Mensaje Template
```php
// Línea 1870
$sendMessageResult = $this->whatsAppApiService->sendTemplateMessage(
    $whatsAppTemplateName,
    $whatsAppTemplateLanguage,
    $contactWhatsappNumber,
    $messageComponents,
    $vendorId
);
```

### 2.3 Implementación Migrada

**Archivo:** `app/Services/WhatsAppService.php`

**Estado:** Simplificado - Sin integración completa con API de Meta

```php
public function sendMessage(array $data): array
{
    $messageLog = WhatsAppMessageLog::create([
        'vendors__id' => $vendorId,
        'contacts__id' => $data['contact_id'],
        'message_type' => $data['message_type'] ?? 'text',
        'message_content' => $data['message_content'],
        'status' => 'pending',
        'messaged_at' => now(),
        'is_incoming_message' => 0,
    ]);

    // Here you would integrate with WhatsApp Business API
    // For now, we'll just mark as sent
    $messageLog->update(['status' => 'sent']);
}
```

**⚠️ IMPORTANTE:** La versión migrada NO tiene la integración con la API de Meta. Solo simula el envío.

---

## 3. GESTIÓN DE USUARIOS/SUSCRIPCIONES

### 3.1 Estructura de Tablas

#### Tabla: users
**Modelo:** `app/Models/User.php`
**Tabla:** `users`
**Primary Key:** `_id`

**Campos Principales:**
```php
protected $fillable = [
    'username',           // Nombre de usuario
    'first_name',         // Nombre
    'last_name',          // Apellido
    'email',              // Email
    'password',           // Contraseña (hashed)
    'mobile_number',      // Número de móvil
    'user_roles__id',    // ID del rol (FK a user_roles)
    'vendors__id',       // ID del vendor asociado (FK a vendors)
    'status',             // Estado del usuario
    'timezone',           // Zona horaria
    'countries__id',     // ID del país
    'remember_token',     // Token de remember me
    'email_verified_at',  // Fecha de verificación de email
];
```

**Relaciones:**
```php
public function role(): BelongsTo
{
    return $this->belongsTo(Role::class, 'user_roles__id', '_id');
}

public function vendor(): BelongsTo
{
    return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
}

public function vendorUserDetails(): HasOne
{
    return $this->hasOne(VendorUser::class, 'users__id', '_id')
        ->where('vendors__id', getVendorId());
}
```

#### Tabla: vendors
**Modelo:** `app/Models/Vendor.php`
**Tabla:** `vendors`
**Primary Key:** `_id`

**Campos Principales:**
```php
protected $fillable = [
    'slug',           // URL slug del vendor
    'name',           // Nombre del negocio
    'email',          // Email del vendor
    'status',         // Estado (active/inactive)
    'trial_ends_at',  // Fecha fin de trial
    'ends_at',        // Fecha fin de suscripción
];
```

**Relaciones:**
```php
public function users(): HasMany
{
    return $this->hasMany(User::class, 'vendors__id', '_id');
}

public function settings()
{
    return $this->hasOne(VendorSettings::class, 'vendors__id', '_id');
}

public function vendorUsers()
{
    return $this->hasMany(VendorUser::class, 'vendors__id', '_id');
}
```

**Trait Billable de Laravel Cashier:**
```php
use Laravel\Cashier\Billable;
// Habilita gestión de suscripciones con Stripe
```

#### Tabla: subscriptions
**Modelo:** `app/Models/Subscription.php`
**Tabla:** `subscriptions`
**Primary Key:** `_id`

**Campos Principales:**
```php
protected $fillable = [
    'vendors__id',   // ID del vendor (FK)
    'plan_id',       // ID del plan de suscripción
    'status',        // Estado (active/cancelled/expired)
    'starts_at',     // Fecha inicio
    'ends_at',       // Fecha fin
];
```

**Relaciones:**
```php
public function vendor(): BelongsTo
{
    return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
}
```

### 3.2 Flujo de Autenticación y Suscripción

```
Usuario → Login
  ↓
Verifica: User::where('email', $email)->where('status', 'active')
  ↓
Obtiene vendor_id del usuario
  ↓
Verifica suscripción activa: Subscription::where('vendors__id', $vendorId)->where('status', 'active')
  ↓
Si tiene suscripción activa → Permite acceso
Si no tiene suscripción → Redirige a página de compra de plan
```

---

## 4. ALMACENAMIENTO DE CREDENCIALES DE META

### 4.1 Estructura de Almacenamiento

**Modelo:** `app/Models/VendorSettings.php`
**Tabla:** `vendor_settings`
**Primary Key:** `_id`

**Campos:**
```php
protected $fillable = [
    'vendors__id',   // ID del vendor (FK)
    '__data',        // JSON con todas las configuraciones
];

protected $casts = [
    '__data' => 'array',  // Deserializa JSON a array
];
```

**Relación:**
```php
public function vendor(): BelongsTo
{
    return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
}
```

### 4.2 Campos de Configuración de WhatsApp

**Archivo:** `config/__vendor-settings.php`

**Credenciales de Meta Almacenadas:**

```php
// Token de acceso de WhatsApp Cloud API
'whatsapp_access_token' => [
    'key' => 'whatsapp_access_token',
    'type' => 'text',
    'placeholder' => 'WhatsApp Access Token',
],

// ID de WhatsApp Business Account
'whatsapp_business_account_id' => [
    'key' => 'whatsapp_business_account_id',
    'type' => 'text',
],

// ID del número de teléfono actual
'current_phone_number_id' => [
    'key' => 'current_phone_number_id',
    'type' => 'text',
],

// Bandera de token expirado
'whatsapp_access_token_expired' => [
    'key' => 'whatsapp_access_token_expired',
    'type' => 'text',
],

// Lista de números de teléfono
'whatsapp_phone_numbers' => [
    'key' => 'whatsapp_phone_numbers',
    'type' => 'text',
],

// Webhook verificado
'webhook_verified_at' => [
    'key' => 'webhook_verified_at',
    'type' => 'datetime',
],

// Campos de mensajes del webhook verificados
'webhook_messages_field_verified_at' => [
    'key' => 'webhook_messages_field_verified_at',
    'type' => 'datetime',
],
```

### 4.3 Funciones Helper para Acceder a Configuración

**Archivo:** `app/Helpers/functions.php`

```php
// Obtener configuración del vendor
function getVendorSettings($key = null, $default = null, $vendorId = null) {
    $vendorId = $vendorId ?: getVendorId();
    $vendorSettings = VendorSettings::where('vendors__id', $vendorId)->first();

    if (!$vendorSettings) {
        return $default;
    }

    $data = $vendorSettings->__data ?? [];

    if ($key) {
        return $data[$key] ?? $default;
    }

    return $data;
}

// Guardar configuración del vendor
function setVendorSettings($key, $value, $vendorId = null) {
    $vendorId = $vendorId ?: getVendorId();
    $vendorSettings = VendorSettings::firstOrCreate(['vendors__id' => $vendorId]);
    $data = $vendorSettings->__data ?? [];
    $data[$key] = $value;
    $vendorSettings->__data = $data;
    $vendorSettings->save();
}
```

### 4.4 Proceso de Conexión con Meta

**Archivo:** `app/Services/WhatsAppConnectApiService.php`

**Flujo de Conexión:**

```php
// 1. Obtener configuración del vendor
$accessToken = getVendorSettings('whatsapp_access_token', null, null, $vendorId);
$wabaId = getVendorSettings('whatsapp_business_account_id', null, null, $vendorId);

// 2. Configurar URL del webhook
$webhookUrl = getViaSharedUrl(route('vendor.whatsapp_webhook', [
    'vendorUid' => getPublicVendorUid($vendorId)
]));

// 3. Registrar el webhook en Meta
$this->apiPostRequest("{$this->baseApiRequestEndpoint}{$wabaId}/subscribed_apps", [
    "override_callback_uri" => $webhookUrl,
]);

// 4. Guardar fecha de verificación
updateModelsViaVendorBroadcast($vendorUid, [
    'isWebhookVerified' => true
]);
```

---

## 5. ESTRUCTURA DE MODELOS RELACIONADOS

### 5.1 Modelo WhatsAppWebhook
**Tabla:** `whatsapp_webhooks`
**Primary Key:** `_id`

**Campos:**
```php
protected $fillable = [
    '_uid',           // UID único del webhook
    'webhook_type',    // Tipo de webhook
    'payload',         // JSON completo del payload de Meta
    'headers',         // Headers HTTP recibidos
    'vendors__id',     // ID del vendor (FK)
];
```

### 5.2 Modelo WhatsAppMessageLog
**Tabla:** `whatsapp_message_logs`
**Primary Key:** `_id`

**Campos:**
```php
protected $fillable = [
    'vendors__id',          // ID del vendor
    'contacts__id',         // ID del contacto
    'message_type',         // Tipo (text, interactive, template, etc.)
    'message_content',       // Contenido del mensaje
    'status',               // Estado (queued, sent, delivered, read, failed)
    'messaged_at',         // Fecha del mensaje
    'wamid',               // WhatsApp Message ID
    'wa_id',               // WhatsApp ID del contacto
    'is_incoming_message', // 1 = entrante, 0 = saliente
];
```

### 5.3 Modelo Contact
**Tabla:** `contacts`
**Primary Key:** `_id`

**Campos:**
```php
protected $fillable = [
    'vendors__id',          // ID del vendor
    '_uid',                // UID único del contacto
    'wa_id',                // WhatsApp ID (número)
    'name',                 // Nombre del contacto
    'email',                // Email del contacto
    'profile_picture',        // URL de foto de perfil
    'status',               // Estado (active, blocked, opted_out)
    'labels',               // Etiquetas/labels
];
```

---

## 6. ANÁLISIS DE PUNTOS DE INTEGRACIÓN PARA AGENTES IA

### 6.1 Punto de Inyección de Lógica IA

**Ubicación:** En el método `processWebhookRequest` después de recibir un mensaje entrante

**Línea:** Aproximadamente 3150-3200 en `WhatsAppServiceEngine.php`

**Flujo Actual:**
```php
// Actual: Extrae el mensaje y lo guarda
$messageBody = Arr::get($messageObject, '0.text.body');

// Crea registro en base de datos
$whatsAppMessageLogRepository->updateOrCreateWhatsAppMessageFromWebhook(...);
```

**Flujo Propuesto con IA:**
```php
// Propuesto: Antes de guardar, enviar a IA para generar respuesta
$messageBody = Arr::get($messageObject, '0.text.body');

// Obtener configuración del agente IA para este vendor
$aiAgent = AiAgent::where('vendors__id', $vendorId)->first();

if ($aiAgent && $aiAgent->type && $aiAgent->external_api_url) {
    // Generar respuesta con IA
    $aiResponse = $this->aiService->generateResponse(
        $messageBody,
        $aiAgent->system_prompt,
        $contactUid,
        $aiAgent->external_api_url
    );

    if ($aiResponse['success']) {
        // Enviar respuesta automática
        $this->whatsAppApiService->sendTextMessage(
            $waId,
            $aiResponse['response']
        );
    }
}
```

### 6.2 Puntos Clave para Implementación

1. **Webhook Processing:**
   - ✅ Ubicación conocida: `WhatsAppServiceEngine::processWebhookRequest`
   - ✅ Tiene acceso al mensaje entrante
   - ✅ Tiene acceso al vendor_id
   - ✅ Tiene acceso al contact_uid

2. **Envío de Respuestas:**
   - ✅ Servicio disponible: `WhatsAppApiService`
   - ⚠️ Necesita migración completa en `app/Services/`
   - ✅ Método `sendTextMessage` existe en Yantrana

3. **Gestión de Usuarios:**
   - ✅ Modelo User con vendors__id
   - ✅ Modelo Vendor con relación 1:N a User
   - ✅ Sistema de suscripción con Laravel Cashier

4. **Almacenamiento de Configuración:**
   - ✅ VendorSettings con campo __data (JSON)
   - ✅ Helper getVendorSettings() disponible
   - ✅ Sistema flexible para agregar nuevas configuraciones

---

## 7. CONCLUSIONES DE AUDITORÍA

### ✅ Puntos Fuertes

1. **Arquitectura Modular:**
   - Separación clara entre Controllers, Services, Engines, Repositories
   - Fácil de extender sin afectar código existente

2. **Sistema de Webhook Robusto:**
   - Dos modos: síncrono (directo) y asíncrono (con DB)
   - Manejo de todos los tipos de mensajes de Meta
   - Verificación de token SHA1 para seguridad

3. **Sistema de Configuración Flexible:**
   - VendorSettings con JSON permite agregar configuraciones nuevas sin migraciones
   - Ideal para almacenar configuración de agentes IA

4. **Modelos Eloquent Bien Estructurados:**
   - Relaciones bien definidas
   - Uso de traits (Billable, HasFactory)
   - Primary keys personalizados (_id)

### ⚠️ Puntos de Atención

1. **Código Migrado Incompleto:**
   - `app/Services/WhatsAppService.php` es un stub
   - Falta migración completa de `WhatsAppApiService`
   - Métodos de envío no implementados

2. **Dependencia de Yantrana:**
   - Mucho código aún usa namespace `App\Yantrana\Components\*`
   - Métodos como `engineReaction()`, `dataTableResponse()` son específicos de Yantrana
   - Helpers usan clases Yantrana (YesSecurity, YesFileStorage, etc.)

3. **Sistema de Colas:**
   - Implementado pero con configuración opcional
   - Necesita verificar configuración de queue worker
   - Critical para procesamiento asíncrono de IA

### 🎯 Recomendaciones para FASE 2

1. **Crear Modelo AiAgent:**
   - vendors__id (FK)
   - type (Farmacia, Sanatorio, Mini Mercado, etc.)
   - system_prompt (configuración de personalidad)
   - external_api_url (endpoint para consultar datos)
   - active (booleano)

2. **Crear Servicio AIService:**
   - Integración con DeepSeek (compatible con OpenAI SDK)
   - Manejo de historial de conversación
   - Implementación de Function Calling
   - Tool: consultar_datos_negocio()

3. **Modificar processWebhookRequest:**
   - Inyectar lógica de IA antes de guardar mensaje
   - Usar cola para procesamiento de IA
   - Mantener compatibilidad con lógica existente

4. **Configuración de Vendor:**
   - Agregar campos en `config/__vendor-settings.php`:
     - ai_agent_enabled
     - ai_agent_type
     - ai_agent_system_prompt
     - ai_agent_external_api_url

5. **Migrar WhatsAppApiService:**
   - Mover métodos clave a `app/Services/WhatsAppApiService.php`
   - Implementar sendTextMessage, sendInteractiveMessage
   - Mantener compatibilidad con tokens y phone_number_id

---

## FASE 1: ✅ COMPLETADA

**Próximo paso:** Ir a FASE 2 - Planificación de la Nueva Arquitectura de Agentes IA

---

*Fin del documento de Auditoría*
