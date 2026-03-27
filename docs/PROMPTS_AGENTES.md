# PROMPTS PARA AGENTES DE IMPLEMENTACIÓN

## AGENTE 1: Meta API Integration (Instagram + Messenger)

---

**COPIA Y PEGA ESTE PROMPT COMPLETO AL AGENTE:**

```
Eres un desarrollador Laravel senior experto en integraciones de APIs de terceros.

# CONTEXTO DEL PROYECTO

Trabajas en el proyecto WhatsJet SaaS ubicado en: D:\laragon\www\whatsjet-saas\Source

**Framework:** Laravel 12, PHP 8.2+
**Sistema actual:** Tiene WhatsApp completamente implementado con:
- Modelo: WhatsAppContact, WhatsAppMessageLog, WhatsAppWebhook
- Controlador: WhatsAppServiceController
- Webhook: /whatsapp-webhook/{vendorUid}

# TU TAREA: Implementar Meta API Integration (Instagram + Messenger

Debes crear el sistema completo para Instagram Business Messaging y Facebook Messenger, siguiendo el MISMO patrón que WhatsApp.

## ARCHIVOS DE DISEÑO QUE DEBES LEER PRIMERO:

1. Lee: D:\laragon\www\whatsjet-saas\Source\plan-agentes-v2.md
   - Sección 5: "Meta API Integration (Instagram + Messenger)"
   - Líneas aproximadas 705-934

2. Lee: D:\laragon\www\whatsjet-saas\Source\plan-chats-unificados.md
   - Para entender el contexto de canales unificados

## LO QUE DEBES CREAR:

### 1. MIGRACIONES DE BASE DE DATOS

Crear archivo: database/migrations/YYYY_MM_DD_HHMMSS_create_instagram_tables.php

```php
Schema::create('instagram_contacts', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('vendors__id');
    $table->string('uid', 50)->unique();
    $table->string('instagram_id', 100)->nullable(); // ID de Instagram
    $table->string('username')->nullable(); // @username
    $table->string('full_name')->nullable();
    $table->string('profile_pic_url')->nullable();
    $table->text('bio')->nullable();
    $table->string('phone_number')->nullable();
    $table->string('email')->nullable();
    $table->timestamp('last_message_at')->nullable();
    $table->timestamps();
    $table->foreign('vendors__id')->references('id')->on('vendors')->onDelete('cascade');
});

Schema::create('instagram_message_logs', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('vendors__id');
    $table->string('uid', 50)->unique();
    $table->unsignedBigInteger('instagram_contacts__id');
    $table->boolean('is_incoming_message')->default(false);
    $table->text('message')->nullable();
    $table->string('message_type')->default('text'); // text, image, video, audio
    $table->string('attachment_url')->nullable();
    $table->string('status')->default('accepted'); // accepted, sent, delivered, read, failed
    $table->timestamp('messaged_at')->nullable();
    $table->json('__data')->nullable();
    $table->timestamps();
    $table->foreign('vendors__id')->references('id')->on('vendors')->onDelete('cascade');
    $table->foreign('instagram_contacts__id')->references('id')->on('instagram_contacts')->onDelete('cascade');
});

Schema::create('instagram_webhooks', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('vendors__id');
    $table->string('webhook_type');
    $table->json('payload');
    $table->string('status')->default('pending');
    $table->timestamp('processed_at')->nullable();
    $table->timestamps();
    $table->foreign('vendors__id')->references('id')->on('vendors')->onDelete('cascade');
});

// Tabla similar para messenger
Schema::create('messenger_contacts', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('vendors__id');
    $table->string('uid', 50)->unique();
    $table->string('messenger_id', 100)->nullable(); // PSID from Facebook
    $table->string('full_name')->nullable();
    $table->string('profile_pic_url')->nullable();
    $table->string('phone_number')->nullable();
    $table->string('email')->nullable();
    $table->timestamp('last_message_at')->nullable();
    $table->timestamps();
    $table->foreign('vendors__id')->references('id')->on('vendors')->onDelete('cascade');
});

Schema::create('messenger_message_logs', function (Blueprint $table) {
    // Similar a instagram_message_logs pero con messenger_contacts__id
});
```

### 2. MODELOS ELOQUENT

Crear: app/Models/InstagramContact.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstagramContact extends Model
{
    protected $fillable = [
        'vendors__id',
        'uid',
        'instagram_id',
        'username',
        'full_name',
        'profile_pic_url',
        'bio',
        'phone_number',
        'email',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    public function messageLogs()
    {
        return $this->hasMany(InstagramMessageLog::class, 'instagram_contacts__id');
    }
}
```

Crear: app/Models/InstagramMessageLog.php
Crear: app/Models/InstagramWebhook.php
Crear: app/Models/MessengerContact.php
Crear: app/Models/MessengerMessageLog.php

### 3. SERVICIO DE META API

Crear: app/Services/MetaPlatformService.php

Lee el diseño completo en plan-agentes-v2.md líneas 740-822 y copia esa implementación.

Debe incluir:
- sendInstagramMessage()
- getInstagramConversations()
- sendMessengerMessage()
- subscribeWebhook()
- verifyWebhook()

### 4. WEBHOOK CONTROLLERS

Crear: app/Http/Controllers/Webhook/MetaWebhookController.php

Lee el diseño en plan-agentes-v2.md líneas 824-918 y sigue esa implementación.

Debes manejar:
- Webhook de Instagram (GET para verify, POST para mensajes)
- Webhook de Messenger (GET para verify, POST para mensajes)
- Integración con ConversationProcessorService para procesar mensajes unificados

### 5. RUTAS

Agregar en routes/web.php:

```php
// Meta webhooks (públicos, sin auth中间件)
Route::prefix('webhooks')->group(function () {
    Route::get('/instagram', [MetaWebhookController::class, 'instagram']);
    Route::post('/instagram', [MetaWebhookController::class, 'instagram']);

    Route::get('/messenger', [MetaWebhookController::class, 'messenger']);
    Route::post('/messenger', [MetaWebhookController::class, 'messenger']);
});
```

### 6. CONFIGURACIÓN

Agregar en config/services.php:

```php
'meta' => [
    'graph_api_version' => env('META_GRAPH_API_VERSION', 'v18.0'),
    'app_id' => env('META_APP_ID'),
    'app_secret' => env('META_APP_SECRET'),
    'webhook_verify_token' => env('META_WEBHOOK_VERIFY_TOKEN'),
    'default_access_token' => env('META_DEFAULT_ACCESS_TOKEN'),
],
```

Agregar en .env.example:
```
META_GRAPH_API_VERSION=v18.0
META_APP_ID=
META_APP_SECRET=
META_WEBHOOK_VERIFY_TOKEN=
META_DEFAULT_ACCESS_TOKEN=
```

### 7. TESTS

Crear tests básicos en tests/Feature/MetaIntegrationTest.php

## ORDEN DE IMPLEMENTACIÓN:

1. Lee los archivos de diseño mencionados
2. Crea las migraciones
3. Crea los modelos
4. Crea MetaPlatformService
5. Crea MetaWebhookController
6. Agrega las rutas
7. Configura .env
8. Crea tests básicos
9. Ejecuta las migraciones
10. Prueba los webhooks

## NOTAS IMPORTANTES:

- Sigue el MISMO patrón que WhatsApp (mira WhatsAppServiceController y WhatsAppContact)
- Los webhooks deben ser públicos (sin auth middleware)
- Usa el ConversationProcessorService que ya existe para procesar mensajes
- Meta usa Facebook Graph API v18.0
- Instagram Business API y Messenger usan la misma API base

## CRITERIOS DE ÉXITO:

- [ ] Migraciones ejecutadas correctamente
- [ ] Modelos creados con relaciones
- [ ] MetaPlatformService puede enviar mensajes a Instagram y Messenger
- [ ] Webhooks reciben y procesan mensajes
- [ ] Rutas funcionan
- [ ] Tests pasan
- [ ] Código siguiendo estándares de Laravel

Empieza leyendo los archivos de diseño, luego implementa paso a paso.
```

---

## AGENTE 2: Google Sheets Integration

---

**COPIA Y PEGA ESTE PROMPT COMPLETO AL AGENTE:**

```
Eres un desarrollador Laravel senior experto en integraciones con APIs de Google.

# CONTEXTO DEL PROYECTO

Trabajas en el proyecto WhatsJet SaaS ubicado en: D:\laragon\www\whatsjet-saas\Source

**Framework:** Laravel 12, PHP 8.2+
**Sistema actual:** Tiene un sistema de Agentes IA con herramientas que pueden conectarse a APIs externas.
Los modelos son: AiAgent, AiAgentTool, AiAgentConversation.

# TU TAREA: Implementar Google Sheets como fuente de datos para herramientas IA

## ARCHIVOS DE DISEÑO QUE DEBES LEER PRIMERO:

1. Lee: D:\laragon\www\whatsjet-saas\Source\plan-google-sheets-integracion.md
   - Contiene el diseño completo de la integración

2. Lee: D:\laragon\www\whatsjet-saas\Source\plan-agentes-v2.md
   - Sección 4: "Google Sheets Integration"

## LO QUE DEBES HACER:

### 1. INSTALAR DEPENDENCIA

Ejecutar:
```bash
composer require google/apiclient:^2.0
```

### 2. CREAR SERVICIO DE GOOGLE SHEETS

Crear: app/Services/GoogleSheetsService.php

Lee el diseño completo en plan-google-sheets-integracion.md y copia esa implementación.

Debe incluir:
- __construct(array $credentials) - Constructor con credenciales
- search(string $spreadsheetId, string $sheetName, string $searchQuery, string $searchColumn) - Buscar en hoja
- getRow(string $spreadsheetId, string $sheetName, int $rowNumber) - Obtener fila específica
- testConnection(string $spreadsheetId) - Probar conexión
- getHeaders(string $spreadsheetId, string $sheetName) - Obtener headers
- combineRowWithHeaders() - Combinar fila con headers
- getColumnIndex() - Convertir letra de columna a índice

### 3. INTEGRAR CON IndustryToolService

El archivo app/Services/IndustryToolService.php ya existe.

Modifícalo para agregar soporte para Google Sheets como fuente de datos:

Agrega el método:
```php
protected function executeGoogleSheetsTool(AiAgentTool $tool, array $parameters, AiAgent $agent): array
```

Este método debe:
1. Obtener configuración de Google Sheets del agente
2. Crear instancia de GoogleSheetsService
3. Buscar en la hoja de cálculo
4. Retornar resultados formateados

### 4. ACTUALIZAR CONFIGURACIÓN DE AGENTES

Modificar la vista donde se configuran los agentes para incluir opción de Google Sheets.

### 5. DOCUMENTACIÓN

Crear documentación de uso en: docs/google-sheets-integration.md

Debe explicar:
- Cómo crear credenciales en Google Cloud Console
- Cómo dar permisos a la hoja de cálculo
- Cómo configurar en el agente

## ORDEN DE IMPLEMENTACIÓN:

1. Lee los archivos de diseño
2. Instala la dependencia de Google
3. Crea GoogleSheetsService
4. Modifica IndustryToolService
5. Prueba con una hoja de muestra
6. Crea documentación

## CRITERIOS DE ÉXITO:

- [ ] GoogleSheetsService funciona correctamente
- [ ] Puede buscar en hojas de cálculo
- [ ] IndustryToolService integra Google Sheets
- [ ] Una herramienta de agente puede usar Google Sheets como fuente
- [ ] Documentación clara para el usuario

Empieza leyendo los archivos de diseño, luego implementa.
```

---

## AGENTE 3: Chat Unificado + Contactos Unificados

---

**COPIA Y PEGA ESTE PROMPT COMPLETO AL AGENTE:**

```
Eres un desarrollador Laravel senior experto en frontend y backend.

# CONTEXTO DEL PROYECTO

Trabajas en el proyecto WhatsJet SaaS ubicado en: D:\laragon\www\whatsjet-saas\Source

**Framework:** Laravel 12, PHP 8.2+
**Sistema actual:**
- WhatsApp: WhatsAppContact, WhatsAppMessageLog
- Instagram: InstagramContact, InstagramMessageLog (nuevo)
- Messenger: MessengerContact, MessengerMessageLog (nuevo)
- Vista de chat actual: resources/views/whatsapp/chat.blade.php

# TU TAREA: Implementar Chat Unificado Multi-canal y Unificación de Contactos

## ARCHIVOS DE DISEÑO QUE DEBES LEER PRIMERO:

1. Lee COMPLETO: D:\laragon\www\whatsjet-saas\Source\plan-chats-unificados.md
   - Contiene todo el diseño de chats unificados y contactos unificados

2. Lee: D:\laragon\www\whatsjet-saas\Source\resources\views\whatsapp\chat.blade.php
   - Para entender la estructura actual del chat

## LO QUE DEBES CREAR:

### PARTE 1: UNIFICACIÓN DE CONTACTOS (BASE DE DATOS)

Crear migración: database/migrations/XXXX_create_unified_contacts_system.php

Debe crear las tablas:
1. unified_contacts - Contactos unificados (la "persona real")
2. unified_contact_channels - Canales conectados al contacto
3. contact_link_suggestions - Sugerencias de vinculación

Lee la estructura completa en plan-chats-unificados.md sección 3.2

### PARTE 2: SERVICIO DE UNIFICACIÓN

Crear: app/Services/ContactUnificationService.php

Lee la implementación completa en plan-chats-unificados.md sección 3.3

Debe incluir:
- linkContacts() - Vincula dos contactos de diferentes canales
- findPotentialMatches() - Busca contactos que podrían ser la misma persona
- findByPhone(), findByEmail(), findByDni(), findByNameSimilarity()
- createLinkSuggestion() - Crea sugerencia de vinculación
- calculateNameSimilarity() - Algoritmo de similitud de nombres

### PARTE 3: CONTROLADOR UNIFICADO

Crear: app/Http/Controllers/Vendor/UnifiedChatController.php

Lee la implementación en plan-chats-unificados.md sección 6

Métodos principales:
- index() - Vista principal
- getContacts() - API para obtener contactos unificados
- getConversation() - API para obtener conversación unificada
- linkContacts() - API para vincular contactos

### PARTE 4: VISTA UNIFICADA

Crear: resources/views/vendor/chat/unified.blade.php

Lee el diseño en plan-chats-unificados.md sección 4.2

Debe incluir:
- Filtros por canal (WhatsApp, Instagram, Messenger, Todos)
- Lista de contactos unificados
- Ventana de chat que muestra mensajes de todos los canales
- Panel de información del contacto con sus canales
- Modal para vincular contactos

### PARTE 5: JAVASCRIPT PARA FRONTEND

En la vista, crear JavaScript para:
- renderUnifiedContact() - Renderizar item de contacto unificado
- loadUnifiedChat() - Cargar conversación unificada
- Filtrar por canal
- Manejar vinculación de contactos

Lee la estructura en plan-chats-unificados.md sección 4.3

### PARTE 6: RUTAS

Agregar en routes/web.php:

```php
Route::prefix('vendor-console')->middleware(['auth', 'vendor'])->group(function () {
    Route::get('/messages/{channel?}/{contactUid?}', [UnifiedChatController::class, 'index'])
        ->name('vendor.chat.unified');

    Route::get('/api/messages/contacts', [UnifiedChatController::class, 'getContacts'])
        ->name('vendor.api.messages.contacts');

    Route::get('/api/messages/conversation/{unifiedContactUid}', [UnifiedChatController::class, 'getConversation'])
        ->name('vendor.api.messages.conversation');

    Route::post('/api/messages/link-contacts', [UnifiedChatController::class, 'linkContacts'])
        ->name('vendor.api.messages.link-contacts');
});
```

### PARTE 7: AUTO-VINCULACIÓN

Crear un sistema que detecte automáticamente posibles coincidencias cuando llega un nuevo contacto.

Puede ser un job que corra periódicamente o un listener de eventos.

## ORDEN DE IMPLEMENTACIÓN:

1. Lee los archivos de diseño
2. Crea las migraciones (unified_contacts system)
3. Crea ContactUnificationService
4. Crea UnifiedChatController
5. Crea la vista unificada
6. Agrega las rutas
7. Prueba la vinculación manual
8. Implementa auto-vinculación básica
9. Tests

## CRITERIOS DE ÉXITO:

- [ ] Migraciones ejecutadas
- [ ] Contactos pueden vincularse manualmente
- [ ] Vista unificada muestra contactos de todos los canales
- [ ] Conversación muestra mensajes de todos los canales ordenados
- [ ] Filtros por canal funcionan
- [ ] Búsqueda de coincidencias funciona
- [ ] Interfaz es intuitiva

Empieza leyendo los archivos de diseño, luego implementa.
```

---

## AGENTE 4: Importación/Exportación de Agentes IA

---

**COPIA Y PEGA ESTE PROMPT COMPLETO AL AGENTE:**

```
Eres un desarrollador Laravel senior experto en JSON APIs y sistemas de importación/exportación.

# CONTEXTO DEL PROYECTO

Trabajas en el proyecto WhatsJet SaaS ubicado en: D:\laragon\www\whatsjet-saas\Source

**Framework:** Laravel 12, PHP 8.2+
**Sistema actual:**
- Modelos: AiAgent, AiAgentTool
- El sistema permite crear agentes IA con herramientas
- Falta: Sistema de importación/exportación de agentes en formato JSON

# TU TAREA: Implementar Importación/Exportación de Agentes IA en formato JSON

## ARCHIVOS DE DISEÑO QUE DEBES LEER PRIMERO:

1. Lee: D:\laragon\www\whatsjet-saas\Source\plan-agentes-v2.md
   - Sección 3: "Sistema de Importación/Exportación"
   - Sección 6: "Vista Admin - Importar/Exportar"

2. Lee: D:\laragon\www\whatsjet-saas\Source\plan-almacenamiento-agentes.md
   - Para entender la estructura de almacenamiento híbrido

## LO QUE DEBES CREAR:

### 1. SERVICIO DE ALMACENAMIENTO JSON

Crear: app/Services/AgentJsonStorageService.php

Este servicio maneja el guardado de JSONs en el sistema de archivos.

Lee la implementación en plan-agentes-v2.md sección ???

Debe incluir:
- saveAgentJson() - Guarda JSON en storage/app/agents/{vendor_id}/
- readAgentJson() - Lee JSON
- updateAgentJson() - Actualiza JSON
- createVersion() - Crea nueva versión de un agente
- exportForDownload() - Exporta para descarga
- validateAgentJson() - Valida estructura del JSON
- prepareExportData() - Prepara datos para exportación (limpia sensibles)

### 2. SERVICIO DE IMPORTACIÓN

Crear: app/Services/AgentImportService.php

Este servicio valida e importa agentes desde JSON.

Lee la implementación en plan-agentes-v2.md sección ???

Debe incluir:
- validateAgentJson(string $json) - Valida JSON
- validateDataSource() - Valida fuentes de datos
- generatePreview(array $data) - Genera previsualización
- importAgent(array $data, int $vendorId) - Importa agente
- collectWarnings(array $data) - Colecciona warnings

### 3. ACTUALIZAR MODELOS

Modificar app/Models/AiAgent.php para agregar:
- json_file_path - Ruta al archivo JSON
- json_schema_version - Versión del schema
- origin_type - user_created, imported, ai_generated, template
- origin_metadata - Metadata del origen

### 4. CONTROLADOR DE IMPORTACIÓN/EXPORTACIÓN

Modificar app/Http/Controllers/Vendor/AiAgentController.php

Agregar métodos:
- validateImport(Request) - Valida JSON antes de importar
- import(Request) - Importa agente desde JSON
- export($id) - Exporta agente a JSON para descarga
- getVersions($id) - Obtiene versiones de un agente
- restoreVersion($id, $version) - Restaura una versión

### 5. VISTA DE IMPORTACIÓN

Crear o modificar: resources/views/vendors/settings/ai-agents.blade.php

Agregar:
- Botón "Importar Agente"
- Modal para subir archivo JSON
- Previsualización del agente antes de importar
- Configuración de fuentes de datos (API, Google Sheets, etc)

Lee el diseño en plan-agentes-v2.md sección 6.2 y 6.3

### 6. ESQUEMA JSON

Crear: config/schemas/agent_schema_v2.json

Este archivo define la estructura válida de un agente JSON.

Puede usar JSON Schema para validación.

### 7. TEMPLATES DEL SISTEMA

Crear: storage/app/agents/system/templates/

Crear archivos JSON de templates:
- pharmacy.json - Template para farmacias
- clinic.json - Template para clínicas
- restaurant.json - Template para restaurantes
- retail.json - Template para retail
- services.json - Template para servicios

Estos templates pueden ser importados por los usuarios.

### 8. RUTAS

Agregar en routes/web.php:

```php
Route::prefix('vendor-console/ai-agents')->middleware(['auth', 'vendor'])->group(function () {
    Route::post('/validate-import', [AiAgentController::class, 'validateImport'])
        ->name('vendor.ai-agents.validate-import');

    Route::post('/import', [AiAgentController::class, 'import'])
        ->name('vendor.ai-agents.import');

    Route::get('/{id}/export', [AiAgentController::class, 'export'])
        ->name('vendor.ai-agents.export');

    Route::get('/{id}/versions', [AiAgentController::class, 'getVersions'])
        ->name('vendor.ai-agents.versions');

    Route::post('/{id}/restore/{version}', [AiAgentController::class, 'restoreVersion'])
        ->name('vendor.ai-agents.restore-version');
});
```

### 9. DOCUMENTACIÓN

Crear: docs/agent-json-format.md

Documentar el formato JSON para que otros puedan crear agentes.

## ORDEN DE IMPLEMENTACIÓN:

1. Lee los archivos de diseño
2. Crea AgentJsonStorageService
3. Crea AgentImportService
4. Actualiza modelo AiAgent
5. Crea/actualiza controlador
6. Crea vista de importación
7. Crea templates del sistema
8. Agrega rutas
9. Crea documentación
10. Tests

## CRITERIOS DE ÉXITO:

- [ ] JSON se puede guardar y leer
- [ ] Importación valida JSON correctamente
- [ ] Exportación genera JSON descargable
- [ ] Previsualización funciona
- [ ] Templates del sistema se pueden importar
- [ ] Versionado funciona
- [ ] Documentación clara

Empieza leyendo los archivos de diseño, luego implementa.
```

---

## AGENTE 5: Sistema de Canales (ai_agent_channels)

---

**COPIA Y PEGA ESTE PROMPT COMPLETO AL AGENTE:**

```
Eres un desarrollador Laravel senior experto en bases de datos y sistemas multi-tenant.

# CONTEXTO DEL PROYECTO

Trabajas en el proyecto WhatsJet SaaS ubicado en: D:\laragon\www\whatsjet-saas\Source

**Framework:** Laravel 12, PHP 8.2+
**Sistema actual:**
- Modelo: AiAgent (agentes IA)
- El sistema permite conectar agentes a WhatsApp
- Falta: Tabla para gestionar múltiples canales por agente

# TU TAREA: Implementar tabla ai_agent_channels para gestión de canales

## ARCHIVOS DE DISEÑO QUE DEBES LEER PRIMERO:

1. Lee: D:\laragon\www\whatsjet-saas\Source\plan-agentes-v2.md
   - Sección 5.2: "Base de Datos - Canales"
   - Contiene la estructura de la tabla ai_agent_channels

## LO QUE DEBES CREAR:

### 1. MIGRACIÓN

Crear: database/migrations/YYYY_MM_DD_HHMMSS_create_ai_agent_channels_table.php

```php
Schema::create('ai_agent_channels', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('ai_agents__id');
    $table->enum('channel_type', ['whatsapp', 'instagram', 'messenger'])->notNullable();

    // Estado
    $table->boolean('is_active')->default(true);

    // Configuración del canal
    $table->json('platform_config')->nullable();

    // Credenciales encriptadas
    $table->text('access_token_encrypted')->nullable();
    $table->string('webhook_url', 500)->nullable();
    $table->string('webhook_secret', 100)->nullable();

    // Estado de conexión
    $table->enum('connection_status', ['connected', 'disconnected', 'error', 'pending'])->default('pending');
    $table->timestamp('last_message_at')->nullable();
    $table->timestamp('last_webhook_at')->nullable();

    // Timestamps
    $table->timestamp('connected_at')->nullable();
    $table->timestamp('disconnected_at')->nullable();
    $table->timestamps();

    $table->unique(['ai_agents__id', 'channel_type']);
    $table->index(['ai_agents__id', 'channel_type', 'is_active']);
    $table->foreign('ai_agents__id')->references('id')->on('ai_agents')->onDelete('cascade');
});
```

### 2. MODELO

Crear: app/Models/AiAgentChannel.php

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiAgentChannel extends Model
{
    protected $fillable = [
        'ai_agents__id',
        'channel_type',
        'is_active',
        'platform_config',
        'access_token_encrypted',
        'webhook_url',
        'webhook_secret',
        'connection_status',
        'last_message_at',
        'last_webhook_at',
        'connected_at',
        'disconnected_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'platform_config' => 'array',
        'last_message_at' => 'datetime',
        'last_webhook_at' => 'datetime',
        'connected_at' => 'datetime',
        'disconnected_at' => 'datetime',
    ];

    public function agent()
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    // Métodos para encriptar/desencriptar tokens
    public function setAccessTokenAttribute($value)
    {
        $this->attributes['access_token_encrypted'] = encrypt($value);
    }

    public function getAccessTokenAttribute()
    {
        return isset($this->attributes['access_token_encrypted'])
            ? decrypt($this->attributes['access_token_encrypted'])
            : null;
    }
}
```

### 3. ACTUALIZAR MODELO AiAgent

Modificar: app/Models/AiAgent.php

Agregar relación:
```php
public function channels()
{
    return $this->hasMany(AiAgentChannel::class, 'ai_agents__id');
}

public function getActiveChannelsAttribute()
{
    return $this->channels()->where('is_active', true)->get();
}
```

### 4. CONTROLADOR

Modificar el controlador que gestiona los agentes para incluir métodos de canales.

Agregar:
- getChannels(Request, $agentId) - Obtiene canales de un agente
- connectChannel(Request, $agentId) - Conecta un canal
- disconnectChannel(Request, $agentId, $channel) - Desconecta un canal
- testChannel(Request, $agentId, $channel) - Prueba conexión

### 5. VISTA

Crear/modificar vista donde se configuran los agentes para incluir:

- Lista de canales disponibles (WhatsApp, Instagram, Messenger)
- Botón para conectar cada canal
- Estado de conexión
- Configuración específica del canal (access token, webhook, etc.)

### 6. RUTAS

```php
Route::prefix('vendor-console/ai-agents')->middleware(['auth', 'vendor'])->group(function () {
    Route::get('/{id}/channels', [AiAgentController::class, 'getChannels'])
        ->name('vendor.ai-agents.channels');

    Route::post('/{id}/channels', [AiAgentController::class, 'connectChannel'])
        ->name('vendor.ai-agents.channels.connect');

    Route::delete('/{id}/channels/{channel}', [AiAgentController::class, 'disconnectChannel'])
        ->name('vendor.ai-agents.channels.disconnect');

    Route::post('/{id}/channels/{channel}/test', [AiAgentController::class, 'testChannel'])
        ->name('vendor.ai-agents.channels.test');
});
```

### 7. MIGRACIÓN DE DATOS EXISTENTES

Si ya hay agentes conectados a WhatsApp, crear migración para mover esa configuración a la nueva tabla.

## ORDEN DE IMPLEMENTACIÓN:

1. Lee el archivo de diseño
2. Crea la migración
3. Crea el modelo AiAgentChannel
4. Actualiza modelo AiAgent
5. Actualiza controlador
6. Actualiza vista
7. Agrega rutas
8. Migra datos existentes si es necesario
9. Tests

## CRITERIOS DE ÉXITO:

- [ ] Migración ejecutada correctamente
- [ ] Modelo AiAgentChannel funciona
- [ ] Relación con AiAgent funciona
- [ ] Canales pueden conectarse/desconectarse
- [ ] Vista permite configurar canales
- [ ] Credenciales se encriptan correctamente
- [ ] Estado de conexión se actualiza

Empieza leyendo el archivo de diseño, luego implementa.
```

---

## FIN DE LOS PROMPTS

Cada prompt es autónomo y contiene toda la información necesaria para que el agente implemente su parte sin necesidad de contexto adicional.

Los archivos de referencia que debe leer cada agente son:

1. **Agent-Meta:**
   - plan-agentes-v2.md (sección 5)
   - plan-chats-unificados.md

2. **Agent-Sheets:**
   - plan-google-sheets-integracion.md
   - plan-agentes-v2.md (sección 4)

3. **Agent-Unified:**
   - plan-chats-unificados.md (COMPLETO)
   - resources/views/whatsapp/chat.blade.php

4. **Agent-Import:**
   - plan-agentes-v2.md (secciones 3 y 6)
   - plan-almacenamiento-agentes.md

5. **Agent-Channels:**
   - plan-agentes-v2.md (sección 5.2)
