# Plan V2: Sistema "Llave en Mano" - Configuración de Agentes IA

## Resumen Ejecutivo

Sistema de configuración de agentes IA "llave en mano" donde:

1. **JSON como fuente de verdad** - El agente completo se define en JSON (tipo workflow n8n)
2. **Importación/Exportación** - Generado por IA, importable desde admin
3. **Múltiples fuentes de datos** - API externa, Google Sheets, BD interna
4. **Multi-canal** - WhatsApp, Instagram, Facebook Messenger
5. **Herramientas 100% opcionales** - El bot funciona sin configurar nada

---

## 1. Estructura JSON Mejorada del Agente

### 1.1. Metadatos del Sistema

```json
{
  "schema_version": "2.0",
  "agent_definition_version": "1.0",
  "created_at": "2026-01-17T00:00:00Z",
  "updated_at": "2026-01-17T00:00:00Z",
  "created_by": "ai_generated|user|system",
  "agent_uid": "agent_pharmacy_v2_001",
  "compatibility_version": ">=2.0.0"
}
```

### 1.2. Definición Completa del Agente

```json
{
  "meta": {
    "schema_version": "2.0",
    "agent_uid": "agent_pharmacy_v2_001",
    "name": "Farmacia Smart",
    "description": "Asistente virtual completo para farmacias con gestión de productos, stock y obras sociales",
    "category": "pharmacy",
    "tags": ["farmacia", "salud", "medicamentos", "ventas"],
    "icon": "💊",
    "display_order": 1,
    "language": "es",
    "created_by": "ai_generated",
    "created_at": "2026-01-17T00:00:00Z",
    "version": "1.0.0"
  },

  "agent_config": {
    "personality": {
      "name": "Farmacéutica María",
      "tone": "professional_empathetic",
      "greeting_message": "¡Hola! Soy María, tu asistente virtual de Farmacia Smart. ¿En qué puedo ayudarte hoy?",
      "default_system_prompt": "Eres un asistente virtual de farmacia profesional y empático. Ayudas a los clientes con información sobre medicamentos, stock, precios y obras sociales. Si no encuentras un producto, sugerí alternativas.",
      "fallback_message": "Lo siento, no entendí tu consulta. ¿Podrías reformularla o ser más específico?",
      "handoff_to_human": {
        "enabled": true,
        "trigger_keywords": ["hablar con humano", "atención personal", "operador", "persona"],
        "message": "Te voy a transferir con un farmacéutico humano. Un momento por favor..."
      }
    },

    "ai_model": {
      "provider": "deepseek",
      "model": "deepseek-chat",
      "temperature": 0.7,
      "max_tokens": 4000,
      "response_format": "text"
    }
  },

  "supported_channels": [
    {
      "channel_type": "whatsapp",
      "enabled": true,
      "config": {
        "requires_webhook": true,
        "message_types": ["text", "image", "audio", "document"]
      }
    },
    {
      "channel_type": "instagram",
      "enabled": true,
      "config": {
        "requires_webhook": true,
        "message_types": ["text", "image", "story_mention"]
      }
    },
    {
      "channel_type": "messenger",
      "enabled": true,
      "config": {
        "requires_webhook": true,
        "message_types": ["text", "image", "attachment"]
      }
    }
  ],

  "tools": [
    {
      "id": "buscar_producto_farmacia",
      "name": "Buscar Producto",
      "description": "Busca medicamentos por nombre, marca o principio activo",
      "icon": "📦",
      "optional": true,
      "category": "products",
      "enabled_by_default": true,

      "data_sources": [
        {
          "type": "external_api",
          "priority": 1,
          "config": {
            "endpoint": "/productos/buscar",
            "method": "GET",
            "requires_auth": true,
            "auth_type": "bearer_token"
          }
        },
        {
          "type": "google_sheets",
          "priority": 2,
          "config": {
            "spreadsheet_id": "{{USER_PROVIDED}}",
            "sheet_name": "Productos",
            "range": "A:Z",
            "requires_auth": true
          }
        }
      ],

      "ai_instructions": [
        {
          "step": 1,
          "action": "understand_request",
          "condition": null,
          "prompt": "Cuando el cliente mencione un medicamento, identificá si busca por: nombre comercial, nombre genérico/principio activo, o síntoma/condición.",
          "requires_data": false
        },
        {
          "step": 2,
          "action": "search_product",
          "condition": null,
          "prompt": "Ejecuta la búsqueda con los datos identificados. Si el cliente dio el nombre genérico, también buscá por ese criterio.",
          "requires_data": true,
          "data_source": "buscar_producto_farmacia"
        },
        {
          "step": 3,
          "action": "present_results",
          "condition": "products_found",
          "prompt": "Si se encontraron productos: presentalos ordenados por mejor relación calidad-precio. Para cada producto: nombre, presentación, laboratorio, precio. Si hay genéricos, mencionalos como alternativas económicas.",
          "requires_data": false
        },
        {
          "step": 4,
          "action": "handle_out_of_stock",
          "condition": "product_found_but_no_stock",
          "prompt": "Si el producto NO tiene stock: informale amablemente y preguntale si desea que le avisen cuando llegue o si quiere ver alternativas similares.",
          "requires_data": false
        }
      ],

      "parameters_schema": {
        "type": "object",
        "properties": {
          "query": {
            "type": "string",
            "description": "Nombre del producto o medicamento a buscar",
            "example": "ibuprofeno 600"
          },
          "principio_activo": {
            "type": "string",
            "description": "Principio activo (opcional)",
            "example": "ibuprofeno"
          }
        },
        "required": []
      },

      "response_mapping": {
        "results_path": "data.productos",
        "fields": {
          "product_name": "nombre",
          "price": "precio",
          "stock": "stock",
          "presentation": "presentacion",
          "laboratory": "laboratorio"
        }
      }
    },

    {
      "id": "verificar_obra_social_farmacia",
      "name": "Verificar Obra Social",
      "description": "Verifica cobertura y porcentaje de obras sociales",
      "icon": "🏥",
      "optional": true,
      "category": "insurance",
      "enabled_by_default": true,

      "data_sources": [
        {
          "type": "google_sheets",
          "priority": 1,
          "config": {
            "spreadsheet_id": "{{USER_PROVIDED}}",
            "sheet_name": "Obras Sociales",
            "range": "A:D",
            "requires_auth": true
          }
        }
      ],

      "ai_instructions": [
        {
          "step": 1,
          "action": "collect_info",
          "prompt": "Preguntale al cliente: ¿Qué obra social tenés? ¿Y el plan?",
          "requires_data": false
        },
        {
          "step": 2,
          "action": "verify_coverage",
          "prompt": "Ejecuta la verificación de obra social.",
          "requires_data": true,
          "data_source": "verificar_obra_social_farmacia"
        },
        {
          "step": 3,
          "action": "inform_result",
          "condition": "accepted",
          "prompt": "Si está aceptada: informale el porcentaje de cobertura y si necesita recetas.",
          "requires_data": false
        }
      ]
    },

    {
      "id": "consultar_stock_farmacia",
      "name": "Consultar Stock",
      "description": "Consulta disponibilidad de stock en tiempo real",
      "icon": "📊",
      "optional": true,
      "category": "inventory",
      "enabled_by_default": true,

      "data_sources": [
        {
          "type": "internal_db",
          "priority": 1,
          "config": {
            "table": "products",
            "query_type": "select"
          }
        }
      ],

      "ai_instructions": [
        {
          "step": 1,
          "action": "check_stock",
          "prompt": "Ejecuta la consulta de stock del producto.",
          "requires_data": true,
          "data_source": "consultar_stock_farmacia"
        },
        {
          "step": 2,
          "action": "inform_available",
          "condition": "in_stock",
          "prompt": "Si hay stock: informale cantidad. Si hay menos de 5 unidades: sugerile pasar pronto.",
          "requires_data": false
        }
      ]
    }
  ],

  "business_hours": {
    "enabled": true,
    "timezone": "America/Argentina/Buenos_Aires",
    "schedule": [
      {"day": "monday", "open": "08:00", "close": "20:00"},
      {"day": "tuesday", "open": "08:00", "close": "20:00"},
      {"day": "wednesday", "open": "08:00", "close": "20:00"},
      {"day": "thursday", "open": "08:00", "close": "20:00"},
      {"day": "friday", "open": "08:00", "close": "20:00"},
      {"day": "saturday", "open": "09:00", "close": "14:00"},
      {"day": "sunday", "open": null, "close": null}
    ],
    "out_of_hours_message": "Hola, estamos fuera de horario. Nuestro horario es Lunes a Viernes de 8:00 a 20:00 y Sábados de 9:00 a 14:00. Déjanos tu consulta y te respondemos al día siguiente."
  },

  "analytics": {
    "track_conversations": true,
    "track_sentiment": true,
    "track_tool_usage": true,
    "track_handoffs": true
  }
}
```

---

## 2. Tipos de Fuentes de Datos

### 2.1. External API

```json
{
  "type": "external_api",
  "config": {
    "base_url": "https://api.sistema-cliente.com",
    "endpoint": "/productos/buscar",
    "method": "GET",
    "auth": {
      "type": "bearer_token|api_key|basic_auth|oauth2",
      "token_location": "header|query",
      "header_name": "Authorization"
    },
    "headers": {
      "Content-Type": "application/json",
      "Accept": "application/json"
    },
    "rate_limiting": {
      "max_requests_per_minute": 60,
      "retry_on_limit": true,
      "retry_delay": 2000
    }
  }
}
```

### 2.2. Google Sheets

```json
{
  "type": "google_sheets",
  "config": {
    "spreadsheet_id": "1BxiMVs0XRA5nFMdKbBdB_1234567890abcdef",
    "sheet_name": "Productos",
    "range": "A2:Z1000",
    "auth": {
      "type": "oauth2",
      "scopes": [
        "https://www.googleapis.com/auth/spreadsheets.readonly"
      ],
      "credentials": {
        "type": "service_account",
        "project_id": "your-project-id",
        "private_key_id": "{{USER_PROVIDED}}",
        "private_key": "{{USER_PROVIDED}}",
        "client_email": "your-app@your-project.iam.gserviceaccount.com"
      }
    },
    "data_mapping": {
      "headers_row": 1,
      "columns": {
        "name": "A",
        "price": "B",
        "stock": "C",
        "presentation": "D"
      }
    }
  }
}
```

### 2.3. Internal Database

```json
{
  "type": "internal_db",
  "config": {
    "connection": "mysql_vendor_data",
    "table": "products",
    "query_type": "select|insert|update",
    "query_template": "SELECT * FROM products WHERE name LIKE :query",
    "cache_enabled": true,
    "cache_ttl": 300
  }
}
```

---

## 3. Sistema de Importación/Exportación

### 3.1. Flujo de Importación

```
Usuario                    Admin Panel                    Sistema
    │                           │                            │
    │  1. Clic "Importar Agente" │                            │
    ├──────────────────────────>│                            │
    │                           │                            │
    │  2. Selecciona archivo    │                            │
    │  (.json)                  │                            │
    ├──────────────────────────>│                            │
    │                           │                            │
    │                           │  3. Validar JSON           │
    │                           ├──────────────────────────>│
    │                           │                            │
    │                           │  4. JSON válido?           │
    │                           │<──────────────────────────┤
    │                           │                            │
    │  5. Previsualización      │                            │
    ├──────────────────────────<│                            │
    │                           │                            │
    │  6. Confirmar importación │                            │
    ├──────────────────────────>│                            │
    │                           │                            │
    │                           │  7. Crear agente            │
    │                           │  8. Guardar herramientas   │
    │                           │  9. Configurar canales      │
    │                           ├──────────────────────────>│
    │                           │                            │
    │  10. Agente creado        │                            │
    ├──────────────────────────<│                            │
```

### 3.2. Validación de JSON

```php
// app/Services/AgentImportService.php

class AgentImportService
{
    public function validateAgentJson(string $json): array
    {
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('JSON inválido: ' . json_last_error_msg());
        }

        // Validar versión de schema
        if (!isset($data['meta']['schema_version'])) {
            throw new \Exception('Falta schema_version en metadatos');
        }

        if (version_compare($data['meta']['schema_version'], '2.0', '<')) {
            throw new \Exception('Versión de schema no compatible');
        }

        // Validar estructura requerida
        $required = ['meta', 'agent_config', 'tools'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                throw new \Exception("Campo requerido faltante: {$field}");
            }
        }

        // Validar herramientas
        foreach ($data['tools'] as $tool) {
            if (!isset($tool['id'], $tool['name'], $tool['data_sources'])) {
                throw new \Exception('Herramienta mal formada');
            }

            // Validar fuentes de datos
            foreach ($tool['data_sources'] as $source) {
                $this->validateDataSource($source);
            }
        }

        return [
            'valid' => true,
            'warnings' => $this->collectWarnings($data),
            'preview' => $this->generatePreview($data)
        ];
    }

    private function validateDataSource(array $source): void
    {
        $validTypes = ['external_api', 'google_sheets', 'internal_db'];

        if (!in_array($source['type'], $validTypes)) {
            throw new \Exception("Tipo de fuente de datos inválido: {$source['type']}");
        }
    }
}
```

### 3.3. Exportación de Agente

```php
// app/Http/Controllers/Vendor/AiAgentController.php

public function export(Request $request, string $id): JsonResponse
{
    $agent = AiAgent::where('vendors__id', getVendorId())
        ->where('id', $id)
        ->firstOrFail();

    $export = [
        'meta' => [
            'schema_version' => '2.0',
            'agent_uid' => $agent->uid,
            'name' => $agent->name,
            'description' => $agent->description,
            'category' => $agent->industry_type,
            'created_at' => $agent->created_at->toISOString(),
            'version' => '1.0.0'
        ],
        'agent_config' => [
            'personality' => [
                'name' => $agent->name,
                'tone' => 'professional',
                'greeting_message' => $agent->welcome_message,
                'default_system_prompt' => $agent->system_prompt
            ],
            'ai_model' => [
                'provider' => $agent->provider,
                'model' => $agent->model,
                'temperature' => $agent->temperature
            ]
        ],
        'tools' => $this->exportTools($agent),
        'supported_channels' => $this->exportChannels($agent)
    ];

    return response()->json($export, 200, [
        'Content-Disposition' => 'attachment; filename="agent_' . $agent->uid . '.json"'
    ]);
}
```

---

## 4. Google Sheets Integration

### 4.1. Configuración de Google Cloud Project

```bash
# 1. Crear proyecto en Google Cloud Console
# 2. Habilitar Google Sheets API
# 3. Crear cuenta de servicio
# 4. Descargar clave JSON

# Instalar cliente PHP
composer require google/apiclient:^2.0
```

### 4.2. Servicio Google Sheets

```php
// app/Services/GoogleSheetsService.php

<?php

namespace App\Services;

use Google\Client;
use Google\Service\Sheets;

class GoogleSheetsService
{
    protected $client;
    protected $service;

    public function __construct(array $credentials)
    {
        $this->client = new Client();
        $this->client->setAuthConfig($credentials);
        $this->client->addScope(Sheets::SPREADSHEETS_READONLY);
        $this->service = new Sheets($this->client);
    }

    public function readSheet(
        string $spreadsheetId,
        string $range,
        array $mapping = []
    ): array {
        $response = $this->service->spreadsheets_values->get(
            $spreadsheetId,
            $range
        );

        $values = $response->getValues();

        if (empty($values)) {
            return [];
        }

        // Si hay mapping, transformar a array asociativo
        if (!empty($mapping)) {
            return $this->mapValues($values, $mapping);
        }

        return $values;
    }

    public function search(
        string $spreadsheetId,
        string $sheetName,
        string $searchQuery,
        string $searchColumn = 'A'
    ): array {
        $range = "{$sheetName}!A:Z";
        $values = $this->readSheet($spreadsheetId, $range);

        $results = [];
        $headerIndex = array_search(strtolower($searchColumn), array_map('strtolower', $values[0]));

        if ($headerIndex === false) {
            throw new \Exception("Columna '{$searchColumn}' no encontrada");
        }

        foreach ($values as $index => $row) {
            if ($index === 0) continue; // Skip header

            if (isset($row[$headerIndex])) {
                if (stripos($row[$headerIndex], $searchQuery) !== false) {
                    $results[] = array_combine($values[0], $row);
                }
            }
        }

        return $results;
    }

    private function mapValues(array $values, array $mapping): array
    {
        $headers = array_shift($values); // Primera fila = headers
        $results = [];

        foreach ($values as $row) {
            $item = [];
            foreach ($mapping as $field => $column) {
                $index = array_search($column, $headers);
                if ($index !== false && isset($row[$index])) {
                    $item[$field] = $row[$index];
                }
            }
            $results[] = $item;
        }

        return $results;
    }

    public function testConnection(string $spreadsheetId): bool
    {
        try {
            $this->service->spreadsheets->get($spreadsheetId);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
```

### 4.3. Integración en IndustryToolService

```php
// app/Services/IndustryToolService.php

protected function executeGoogleSheetsTool(
    AiAgentTool $tool,
    array $parameters,
    AiAgent $agent
): array {
    // Obtener configuración de Google Sheets
    $sheetsConfig = $agent->getToolConfig($tool->name . '_sheets');

    if (!$sheetsConfig || empty($sheetsConfig->api_url)) {
        return [
            'success' => false,
            'error' => 'Google Sheets no configurado',
        ];
    }

    $config = json_decode($sheetsConfig->api_url, true);

    try {
        $sheetsService = new GoogleSheetsService($config['credentials']);
        $spreadsheetId = $config['spreadsheet_id'];
        $sheetName = $config['sheet_name'] ?? 'Sheet1';

        // Buscar en la hoja
        $results = $sheetsService->search(
            $spreadsheetId,
            $sheetName,
            $parameters['query'] ?? '',
            $config['search_column'] ?? 'A'
        );

        return [
            'success' => true,
            'data' => $results,
            'count' => count($results)
        ];

    } catch (\Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
```

---

## 5. Meta API Integration (Instagram + Messenger)

### 5.1. Configuración de Meta App

```bash
# 1. Crear app en Meta for Developers
# 2. Habilitar productos:
#    - Messenger
#    - Instagram Messaging
# 3. Configurar webhooks
# 4. Obtener Access Token
```

### 5.2. Base de Datos - Canales

```sql
CREATE TABLE ai_agent_channels (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ai_agents__id BIGINT UNSIGNED NOT NULL,
    channel_type ENUM('whatsapp', 'instagram', 'messenger') NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    platform_config JSON,
    webhook_url VARCHAR(500),
    webhook_secret VARCHAR(100),
    access_token_encrypted TEXT,
    connected_at TIMESTAMP NULL,
    last_message_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    FOREIGN KEY (ai_agents__id) REFERENCES ai_agents(id) ON DELETE CASCADE,
    UNIQUE KEY (ai_agents__id, channel_type)
);
```

### 5.3. Servicio Meta

```php
// app/Services/MetaPlatformService.php

<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MetaPlatformService
{
    protected $graphApiVersion = 'v18.0';
    protected $accessToken;

    public function __construct(string $accessToken)
    {
        $this->accessToken = $accessToken;
    }

    // Instagram Messaging
    public function sendInstagramMessage(string $igBusinessId, string $recipientId, string $message): array
    {
        $url = "https://graph.facebook.com/{$this->graphApiVersion}/{$igBusinessId}/messages";

        $response = Http::post($url, [
            'recipient' => ['id' => $recipientId],
            'message' => ['text' => $message]
        ], [
            'Authorization' => 'Bearer ' . $this->accessToken
        ]);

        return $response->json();
    }

    public function getInstagramConversations(string $igBusinessId): array
    {
        $url = "https://graph.facebook.com/{$this->graphApiVersion}/{$igBusinessId}/conversations";

        $response = Http::get($url, [
            'fields' => 'participants,messages,unread_count',
            'access_token' => $this->accessToken
        ]);

        return $response->json();
    }

    // Facebook Messenger
    public function sendMessengerMessage(string $pageId, string $recipientId, string $message): array
    {
        $url = "https://graph.facebook.com/{$this->graphApiVersion}/{$pageId}/messages";

        $response = Http::post($url, [
            'recipient' => ['id' => $recipientId],
            'message' => ['text' => $message]
        ], [
            'Authorization' => 'Bearer ' . $this->accessToken
        ]);

        return $response->json();
    }

    public function subscribeWebhook(string $pageId, string $webhookUrl): bool
    {
        $url = "https://graph.facebook.com/{$this->graphApiVersion}/{$pageId}/subscribed_apps";

        $response = Http::post($url, [
            'callback_url' => $webhookUrl,
            'fields' => ['messages', 'messaging_postbacks'],
            'access_token' => $this->accessToken
        ]);

        return $response->successful();
    }

    // Webhook verification
    public function verifyWebhook(string $mode, string $token, string $verifyToken): bool
    {
        return $mode === 'subscribe' && $token === $verifyToken;
    }
}
```

### 5.4. Webhooks Controller

```php
// app/Http/Controllers/Webhook/MetaWebhookController.php

<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\ConversationProcessorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MetaWebhookController extends Controller
{
    protected $processor;

    public function __construct(ConversationProcessorService $processor)
    {
        $this->processor = $processor;
    }

    // Instagram Webhook
    public function instagram(Request $request)
    {
        // Verificación de webhook
        if ($request->isMethod('get')) {
            return $this->verifyWebhook($request);
        }

        // Procesar mensaje
        $payload = $request->input();

        Log::info('Instagram webhook received', ['payload' => $payload]);

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $message) {
                $this->processor->processMessage([
                    'channel' => 'instagram',
                    'sender_id' => $message['sender']['id'],
                    'recipient_id' => $message['recipient']['id'],
                    'message' => $message['message']['text'] ?? null,
                    'attachments' => $message['message']['attachments'] ?? [],
                    'timestamp' => $message['timestamp']
                ]);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    // Messenger Webhook
    public function messenger(Request $request)
    {
        if ($request->isMethod('get')) {
            return $this->verifyWebhook($request);
        }

        $payload = $request->input();

        Log::info('Messenger webhook received', ['payload' => $payload]);

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $message) {
                $this->processor->processMessage([
                    'channel' => 'messenger',
                    'sender_id' => $message['sender']['id'],
                    'recipient_id' => $message['recipient']['id'],
                    'message' => $message['message']['text'] ?? null,
                    'attachments' => $message['message']['attachments'] ?? [],
                    'timestamp' => $message['timestamp']
                ]);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    protected function verifyWebhook(Request $request)
    {
        $mode = $request->input('hub_mode');
        $token = $request->input('hub_verify_token');
        $challenge = $request->input('hub_challenge');

        // Verificar token configurable por agente
        $verifyToken = config('services.meta.webhook_verify_token');

        if ($mode === 'subscribe' && $token === $verifyToken) {
            return response($challenge, 200);
        }

        return response()->json(['error' => 'Forbidden'], 403);
    }
}
```

### 5.5. Rutas de Webhooks

```php
// routes/web.php

// Meta webhooks (no requieren auth, se validan por token)
Route::prefix('webhooks')->group(function () {
    Route::get('/instagram', [MetaWebhookController::class, 'instagram']);
    Route::post('/instagram', [MetaWebhookController::class, 'instagram']);

    Route::get('/messenger', [MetaWebhookController::class, 'messenger']);
    Route::post('/messenger', [MetaWebhookController::class, 'messenger']);
});
```

---

## 6. Vista Admin - Importar/Exportar

### 6.1. Botón Importar Agentes

```blade
<!-- resources/views/vendors/settings/ai-agents.blade.php -->

<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-1">Mis Agentes</h5>
                <p class="text-muted mb-0">Importa agentes pre-configurados o crea los tuyos</p>
            </div>
            <div class="btn-group">
                <button type="button" class="btn btn-outline-primary"
                        onclick="showImportModal()">
                    <i class="fas fa-file-import"></i> Importar Agente
                </button>
                <button type="button" class="btn btn-primary"
                        onclick="showCreateModal()">
                    <i class="fas fa-plus"></i> Crear Nuevo
                </button>
            </div>
        </div>
    </div>
</div>
```

### 6.2. Modal de Importación

```blade
<!-- Modal: Importar Agente -->
<div class="modal fade" id="importAgentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-file-import"></i> Importar Agente
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Paso 1: Subir archivo -->
                <div id="importStep1">
                    <div class="upload-area" id="dropZone"
                         ondrop="handleDrop(event)"
                         ondragover="handleDragOver(event)"
                         ondragleave="handleDragLeave(event)">
                        <i class="fas fa-cloud-upload-alt fa-3x text-muted"></i>
                        <h5 class="mt-3">Arrastra tu archivo JSON aquí</h5>
                        <p class="text-muted">o haz clic para seleccionar</p>
                        <input type="file" id="agentJsonFile" class="d-none"
                               accept=".json" onchange="handleFileSelect(event)">
                        <button type="button" class="btn btn-outline-primary mt-2"
                                onclick="document.getElementById('agentJsonFile').click()">
                            Seleccionar Archivo
                        </button>
                    </div>
                </div>

                <!-- Paso 2: Previsualización -->
                <div id="importStep2" class="d-none">
                    <h6 class="mb-3">Agente detectado: <span id="previewAgentName"></span></h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="preview-card">
                                <h6>Información</h6>
                                <dl class="row">
                                    <dt class="col-sm-4">Nombre:</dt>
                                    <dd class="col-sm-8" id="previewName"></dd>
                                    <dt class="col-sm-4">Categoría:</dt>
                                    <dd class="col-sm-8" id="previewCategory"></dd>
                                    <dt class="col-sm-4">Versión:</dt>
                                    <dd class="col-sm-8" id="previewVersion"></dd>
                                </dl>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="preview-card">
                                <h6>Herramientas</h6>
                                <ul id="previewTools" class="list-unstyled"></ul>
                            </div>
                        </div>
                    </div>
                    <div class="preview-card mt-3">
                        <h6>Canales Soportados</h6>
                        <div id="previewChannels"></div>
                    </div>
                </div>

                <!-- Paso 3: Configurar fuentes de datos -->
                <div id="importStep3" class="d-none">
                    <h6 class="mb-3">Configura las fuentes de datos</h6>
                    <p class="text-muted small">
                        Este agente requiere las siguientes conexiones:
                    </p>
                    <div id="dataSourcesConfig"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" id="btnImportBack" class="btn btn-secondary d-none"
                        onclick="goToImportStep(1)">
                    ← Atrás
                </button>
                <button type="button" id="btnImportNext" class="btn btn-primary d-none"
                        onclick="goToImportStep(3)">
                    Siguiente →
                </button>
                <button type="button" id="btnImportConfirm" class="btn btn-success d-none"
                        onclick="confirmImport()">
                    <i class="fas fa-check"></i> Importar Agente
                </button>
            </div>
        </div>
    </div>
</div>
```

### 6.3. JavaScript de Importación

```javascript
let importedAgentData = null;

function showImportModal() {
    $('#importAgentModal').modal('show');
    goToImportStep(1);
    resetImportForm();
}

function handleFileSelect(event) {
    const file = event.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        try {
            const data = JSON.parse(e.target.result);
            validateAndPreview(data);
        } catch (error) {
            alert('JSON inválido: ' + error.message);
        }
    };
    reader.readAsText(file);
}

function validateAndPreview(data) {
    $.ajax({
        url: '{{ route('vendor.ai-agents.validate-import') }}',
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        },
        data: JSON.stringify({ agent_json: data }),
        success: function(response) {
            if (response.valid) {
                importedAgentData = data;
                showPreview(response.preview);
            } else {
                alert('Error de validación: ' + response.error);
            }
        },
        error: function(xhr) {
            const msg = xhr.responseJSON?.error || 'Error al validar JSON';
            alert(msg);
        }
    });
}

function showPreview(preview) {
    $('#previewAgentName').text(preview.name);
    $('#previewName').text(preview.name);
    $('#previewCategory').text(preview.category);
    $('#previewVersion').text(preview.version);

    // Herramientas
    const toolsList = $('#previewTools');
    toolsList.empty();
    preview.tools.forEach(tool => {
        toolsList.append(`
            <li class="mb-2">
                <span class="tool-icon">${tool.icon}</span>
                ${tool.name}
                <span class="badge badge-info ml-2">${tool.category}</span>
            </li>
        `);
    });

    // Canales
    const channelsDiv = $('#previewChannels');
    channelsDiv.empty();
    preview.channels.forEach(channel => {
        const icon = channel === 'whatsapp' ? '📱' :
                     channel === 'instagram' ? '📷' :
                     channel === 'messenger' ? '💬' : '🔌';
        channelsDiv.append(`
            <span class="badge badge-success mr-2">
                ${icon} ${channel.charAt(0).toUpperCase() + channel.slice(1)}
            </span>
        `);
    });

    goToImportStep(2);
}

function confirmImport() {
    const dataSources = {};

    // Recopilar configuración de fuentes de datos
    $('[data-source-config]').each(function() {
        const sourceId = $(this).data('source-config');
        const type = $(this).data('source-type');
        const config = {};

        if (type === 'external_api') {
            config.api_url = $(`#ds_${sourceId}_url`).val();
            config.api_token = $(`#ds_${sourceId}_token`).val();
        } else if (type === 'google_sheets') {
            config.spreadsheet_id = $(`#ds_${sourceId}_sheet_id`).val();
            config.credentials = $(`#ds_${sourceId}_credentials`).val();
        }

        dataSources[sourceId] = config;
    });

    $.ajax({
        url: '{{ route('vendor.ai-agents.import') }}',
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        },
        data: JSON.stringify({
            agent_json: importedAgentData,
            data_sources: dataSources
        }),
        success: function(response) {
            if (response.success) {
                $('#importAgentModal').modal('hide');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr) {
            alert('Error al importar: ' + xhr.responseJSON?.message);
        }
    });
}
```

---

## 7. Resumen de Archivos a Crear/Modificar

| Acción | Archivo |
|--------|---------|
| **CREAR** | `config/schemas/agent_schema_v2.json` |
| **CREAR** | `app/Services/AgentImportService.php` |
| **CREAR** | `app/Services/GoogleSheetsService.php` |
| **CREAR** | `app/Services/MetaPlatformService.php` |
| **CREAR** | `app/Http/Controllers/Webhook/MetaWebhookController.php` |
| **CREAR** | `app/Models/AiAgentChannel.php` |
| **CREAR** | `database/migrations/xxxx_create_ai_agent_channels_table.php` |
| **MODIFICAR** | `app/Services/IndustryToolService.php` - agregar fuentes de datos |
| **MODIFICAR** | `app/Http/Controllers/Vendor/AiAgentController.php` - import/export |
| **MODIFICAR** | `routes/web.php` - webhooks de Meta |
| **MODIFICAR** | `resources/views/vendors/settings/ai-agents.blade.php` |

---

## 8. Rutas Nuevas

```php
// Import/Export
Route::post('/ai-agents/validate-import', [AiAgentController::class, 'validateImport'])
    ->name('vendor.ai-agents.validate-import');
Route::post('/ai-agents/import', [AiAgentController::class, 'import'])
    ->name('vendor.ai-agents.import');
Route::get('/ai-agents/{id}/export', [AiAgentController::class, 'export'])
    ->name('vendor.ai-agents.export');

// Canales
Route::get('/ai-agents/{id}/channels', [AiAgentController::class, 'getChannels'])
    ->name('vendor.ai-agents.channels');
Route::post('/ai-agents/{id}/channels', [AiAgentController::class, 'connectChannel'])
    ->name('vendor.ai-agents.channels.connect');
Route::delete('/ai-agents/{id}/channels/{channel}', [AiAgentController::class, 'disconnectChannel'])
    ->name('vendor.ai-agents.channels.disconnect');

// Webhooks (públicos)
Route::prefix('webhooks')->group(function () {
    Route::get('/instagram', [MetaWebhookController::class, 'instagram']);
    Route::post('/instagram', [MetaWebhookController::class, 'instagram']);
    Route::get('/messenger', [MetaWebhookController::class, 'messenger']);
    Route::post('/messenger', [MetaWebhookController::class, 'messenger']);
});
```

---

## 9. Flujo Completo - Generado por IA

```
1. Usuario pide a IA: "Creame un agente para farmacia"
   ↓
2. IA genera JSON completo
   ↓
3. Usuario descarga JSON
   ↓
4. Usuario entra al admin
   ↓
5. Clic "Importar Agente"
   ↓
6. Sube el JSON
   ↓
7. Sistema valida y previsualiza
   ↓
8. Usuario configura fuentes de datos (opcional)
   ↓
9. Clic "Importar"
   ↓
10. Agente creado y listo para usar
   ↓
11. Usuario configura canales (WhatsApp, Instagram, Messenger)
   ↓
12. Agente funcionando en todos los canales
```

---

## 10. TODO List - Próximos Pasos

- [ ] Crear schema JSON de validación
- [ ] Implementar AgentImportService
- [ ] Implementar GoogleSheetsService
- [ ] Implementar MetaPlatformService
- [ ] Crear webhooks para Instagram y Messenger
- [ ] Crear tabla ai_agent_channels
- [ ] Implementar import/export en admin
- [ ] Crear documentación para generar agentes con IA

---

**Fin del Plan V2**
