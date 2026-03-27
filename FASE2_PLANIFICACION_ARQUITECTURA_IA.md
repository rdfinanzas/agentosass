# FASE 2: PLANIFICACIÓN DE LA NUEVA ARQUITECTURA - AGENTES IA

## Fecha: 2026-01-13

## Objetivo

Transformar WhatsJet SaaS en una plataforma de Agentes de IA Especializados multinegocios donde:

1. El usuario (dueño de negocio) conecta su propia API de Meta
2. El usuario elige un "Tipo de Agente" (Farmacia, Sanatorio, Mini Mercado, etc.)
3. El usuario proporciona una URL de su propia API de productos/servicios
4. La IA (DeepSeek/OpenAI) usa Function Calling para consultar esa API externa y responder por WhatsApp con datos reales de stock/precios

---

## 1. SISTEMA DE AGENTES DINÁMICOS

### 1.1 Modelo AiAgent

**Archivo:** `app/Models/AiAgent.php`

**Estructura del Modelo:**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class AiAgent extends Model
{
    protected $table = 'ai_agents';

    protected $primaryKey = '_id';

    protected $fillable = [
        '_uid',
        'vendors__id',              // Relación con el vendor/cliente
        'type',                     // Farmacia, Sanatorio, Mini Mercado, Restaurante, etc.
        'name',                     // Nombre personalizado del agente (ej: "Asistente Farmacia Central")
        'system_prompt',             // Personalidad y reglas de la IA
        'external_api_url',          // Endpoint para consultar stock/citas/pedidos
        'external_api_key',         // API Key para autenticar con la API externa
        'external_api_method',      // GET, POST
        'enabled',                  // Si el agente está activo o inactivo
        'temperature',              // Creatividad de la IA (0.0 - 1.0)
        'max_tokens',              // Límite de tokens de respuesta
        'context_window',          // Mensajes de historial a mantener (ej: 10)
        'welcome_message',         // Mensaje inicial del agente
        'handoff_to_human',       // Número de WhatsApp para derivar a humano
        'handoff_keywords',       // Palabras clave para derivar a humano
        'business_hours',         // Horarios de atención (JSON)
        'out_of_hours_message',   // Mensaje fuera de horario
        'model',                  // Modelo de IA: 'deepseek-chat', 'gpt-4', etc.
        'provider',               // 'deepseek', 'openai', 'anthropic'
        'function_calling_config', // Configuración de tools (JSON)
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'temperature' => 'float',
        'max_tokens' => 'integer',
        'context_window' => 'integer',
        'business_hours' => 'array',
        'handoff_keywords' => 'array',
        'function_calling_config' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = [
        'full_prompt',
    ];

    /**
     * Relación con el vendor
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Boot model - generar UID automáticamente
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->_uid)) {
                $model->_uid = \YesSecurity::generateUid();
            }
        });
    }
}
```

### 1.2 Tipos de Agentes Predefinidos

**Archivo:** `config/ai-agents.php`

```php
<?php

return [
    'types' => [
        'pharmacy' => [
            'name' => 'Farmacia',
            'system_prompt' => 'Eres un asistente virtual de farmacia. Tu rol es ayudar a los clientes a consultar stock, precios, disponibilidad de medicamentos, horarios de atención y ubicación. Siempre verifica la disponibilidad antes de prometer productos.',
            'external_api_fields' => [
                'product_name' => 'nombre_producto',
                'stock' => 'cantidad_disponible',
                'price' => 'precio',
                'category' => 'categoria',
            ],
            'handoff_keywords' => ['receta', 'duda médica', 'doctor', 'consulta médica'],
        ],
        'clinic' => [
            'name' => 'Sanatorio/Clinica',
            'system_prompt' => 'Eres un asistente virtual de clínica médica. Tu rol es ayudar a los pacientes a agendar citas, consultar disponibilidad de médicos, información de especialidades y horarios de atención. Nunca proporciones diagnósticos médicos.',
            'external_api_fields' => [
                'doctor_name' => 'nombre_medico',
                'specialty' => 'especialidad',
                'availability' => 'disponibilidad',
                'appointment_date' => 'fecha_cita',
            ],
            'handoff_keywords' => ['emergencia', 'urgencia', 'dolor fuerte', 'sangrado'],
        ],
        'minimarket' => [
            'name' => 'Mini Mercado',
            'system_prompt' => 'Eres un asistente virtual de mini mercado. Tu rol es ayudar a los clientes a consultar stock, precios, ofertas especiales y disponibilidad de productos. Siempre verifica disponibilidad y ofrece alternativas si el producto solicitado no está disponible.',
            'external_api_fields' => [
                'product_name' => 'nombre_producto',
                'stock' => 'cantidad_disponible',
                'price' => 'precio',
                'category' => 'categoria',
                'on_sale' => 'en_oferta',
            ],
            'handoff_keywords' => ['hablar con gerente', 'queja', 'devolución'],
        ],
        'restaurant' => [
            'name' => 'Restaurante',
            'system_prompt' => 'Eres un asistente virtual de restaurante. Tu rol es ayudar a los clientes a consultar el menú, hacer pedidos, reservar mesas y consultar horarios de atención. Siempre confirma detalles del pedido antes de procesarlo.',
            'external_api_fields' => [
                'dish_name' => 'nombre_plato',
                'price' => 'precio',
                'ingredients' => 'ingredientes',
                'availability' => 'disponible',
            ],
            'handoff_keywords' => ['alergia', 'intolerancia', 'dieta especial', 'reclamo'],
        ],
        'ecommerce' => [
            'name' => 'E-commerce General',
            'system_prompt' => 'Eres un asistente virtual de tienda online. Tu rol es ayudar a los clientes a buscar productos, consultar precios, verificar stock, rastrear pedidos y procesar devoluciones. Siempre proporciona información clara y precisa.',
            'external_api_fields' => [
                'product_name' => 'nombre_producto',
                'stock' => 'cantidad_disponible',
                'price' => 'precio',
                'category' => 'categoria',
                'sku' => 'codigo_producto',
            ],
            'handoff_keywords' => ['hablar con humano', 'soporte', 'urgente'],
        ],
    ],
];
```

---

## 2. MOTOR DE INFERENCIA (AI SERVICE)

### 2.1 Servicio AIService

**Archivo:** `app/Services/AIService.php`

```php
<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\ConversationHistory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIService
{
    /**
     * Generar respuesta de IA
     */
    public function generateResponse(
        string $userMessage,
        AiAgent $agent,
        string $contactUid,
        string $contactPhone = null
    ): array {
        try {
            // 1. Obtener historial de conversación
            $history = $this->getConversationHistory($agent->vendors__id, $contactUid, $agent->context_window);

            // 2. Construir el sistema de mensajes
            $messages = $this->buildMessages($agent, $history, $userMessage);

            // 3. Determinar si usar Function Calling
            $useFunctionCalling = $this->shouldUseFunctionCalling($userMessage, $agent);

            // 4. Preparar configuración de la solicitud
            $requestConfig = [
                'model' => $agent->model,
                'messages' => $messages,
                'temperature' => $agent->temperature,
                'max_tokens' => $agent->max_tokens,
            ];

            // 5. Agregar tools si es necesario
            if ($useFunctionCalling) {
                $requestConfig['tools'] = $this->buildTools($agent);
            }

            // 6. Enviar solicitud a DeepSeek/OpenAI
            $response = $this->sendRequest($agent->provider, $requestConfig);

            // 7. Procesar respuesta
            if ($useFunctionCalling && isset($response['choices'][0]['message']['tool_calls'])) {
                return $this->handleFunctionCall($response, $agent, $contactUid, $contactPhone);
            }

            // 8. Guardar en historial
            $this->saveToHistory($agent->vendors__id, $contactUid, 'user', $userMessage);
            $this->saveToHistory($agent->vendors__id, $contactUid, 'assistant', $response['content']);

            return [
                'success' => true,
                'response' => $response['content'],
                'metadata' => [
                    'model' => $agent->model,
                    'provider' => $agent->provider,
                    'tokens_used' => $response['usage']['total_tokens'] ?? 0,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('AIService Error', [
                'message' => $e->getMessage(),
                'agent_id' => $agent->_id,
                'contact_uid' => $contactUid,
            ]);

            return [
                'success' => false,
                'message' => 'Error generando respuesta: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Obtener historial de conversación
     */
    protected function getConversationHistory(int $vendorId, string $contactUid, int $limit): array
    {
        return ConversationHistory::where('vendors__id', $vendorId)
            ->where('contact_uid', $contactUid)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'role' => $item->role,
                    'content' => $item->content,
                ];
            })
            ->reverse()
            ->values()
            ->toArray();
    }

    /**
     * Construir mensajes para la API
     */
    protected function buildMessages(AiAgent $agent, array $history, string $userMessage): array
    {
        $messages = [];

        // Mensaje de sistema
        $messages[] = [
            'role' => 'system',
            'content' => $agent->system_prompt,
        ];

        // Mensaje de bienvenida si es el primer mensaje
        if (empty($history) && $agent->welcome_message) {
            $messages[] = [
                'role' => 'assistant',
                'content' => $agent->welcome_message,
            ];
        }

        // Historial de conversación
        foreach ($history as $item) {
            $messages[] = $item;
        }

        // Mensaje actual del usuario
        $messages[] = [
            'role' => 'user',
            'content' => $userMessage,
        ];

        return $messages;
    }

    /**
     * Determinar si usar Function Calling
     */
    protected function shouldUseFunctionCalling(string $message, AiAgent $agent): bool
    {
        // Palabras clave que indican necesidad de consultar datos externos
        $dataQueryKeywords = [
            'precio', 'stock', 'disponible', 'cantidad',
            'cita', 'agendar', 'horario', 'disponibilidad',
            'producto', 'buscar', 'encontrar', 'existencia',
        ];

        foreach ($dataQueryKeywords as $keyword) {
            if (stripos($message, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Construir tools (funciones) para Function Calling
     */
    protected function buildTools(AiAgent $agent): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'consultar_datos_negocio',
                    'description' => 'Consulta la API externa del negocio para obtener información actualizada de productos, stock, precios, citas o servicios. Use esta función cuando el usuario pregunte por disponibilidad, precios o realice consultas específicas del negocio.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query_type' => [
                                'type' => 'string',
                                'enum' => ['stock', 'price', 'availability', 'appointment', 'search'],
                                'description' => 'Tipo de consulta a realizar',
                            ],
                            'product_name' => [
                                'type' => 'string',
                                'description' => 'Nombre del producto a buscar (opcional)',
                            ],
                            'doctor_name' => [
                                'type' => 'string',
                                'description' => 'Nombre del médico (opcional, para citas)',
                            ],
                            'specialty' => [
                                'type' => 'string',
                                'description' => 'Especialidad médica (opcional, para citas)',
                            ],
                            'date' => [
                                'type' => 'string',
                                'description' => 'Fecha para cita (opcional, formato YYYY-MM-DD)',
                            ],
                        ],
                        'required' => ['query_type'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Enviar solicitud a DeepSeek/OpenAI
     */
    protected function sendRequest(string $provider, array $config): array
    {
        if ($provider === 'deepseek') {
            return $this->sendDeepSeekRequest($config);
        } elseif ($provider === 'openai') {
            return $this->sendOpenAIRequest($config);
        }

        throw new \Exception("Provider not supported: $provider");
    }

    /**
     * Enviar solicitud a DeepSeek
     */
    protected function sendDeepSeekRequest(array $config): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.deepseek.api_key'),
            'Content-Type' => 'application/json',
        ])->post('https://api.deepseek.com/v1/chat/completions', $config);

        if (!$response->successful()) {
            throw new \Exception('DeepSeek API Error: ' . $response->body());
        }

        return $response->json()['choices'][0]['message'];
    }

    /**
     * Enviar solicitud a OpenAI
     */
    protected function sendOpenAIRequest(array $config): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.openai.api_key'),
            'Content-Type' => 'application/json',
        ])->post('https://api.openai.com/v1/chat/completions', $config);

        if (!$response->successful()) {
            throw new \Exception('OpenAI API Error: ' . $response->body());
        }

        return $response->json()['choices'][0]['message'];
    }

    /**
     * Manejar Function Call
     */
    protected function handleFunctionCall(array $response, AiAgent $agent, string $contactUid, string $contactPhone): array
    {
        $toolCall = $response['choices'][0]['message']['tool_calls'][0];
        $functionName = $toolCall['function']['name'];
        $functionArgs = json_decode($toolCall['function']['arguments'], true);

        // Ejecutar la función
        $functionResult = $this->executeFunction($functionName, $functionArgs, $agent);

        // Enviar el resultado de vuelta a la IA
        $messages = [
            ['role' => 'system', 'content' => $agent->system_prompt],
            ['role' => 'user', 'content' => $functionResult['query']],
            ['role' => 'assistant', 'content' => '', 'tool_calls' => [$toolCall]],
            ['role' => 'tool', 'tool_call_id' => $toolCall['id'], 'content' => json_encode($functionResult['data'])],
        ];

        $requestConfig = [
            'model' => $agent->model,
            'messages' => $messages,
            'temperature' => $agent->temperature,
            'max_tokens' => $agent->max_tokens,
        ];

        $finalResponse = $this->sendRequest($agent->provider, $requestConfig);

        return [
            'success' => true,
            'response' => $finalResponse['content'],
            'function_called' => true,
            'function_result' => $functionResult,
        ];
    }

    /**
     * Ejecutar función de negocio
     */
    protected function executeFunction(string $functionName, array $args, AiAgent $agent): array
    {
        if ($functionName === 'consultar_datos_negocio') {
            return $this->consultarDatosNegocio($args, $agent);
        }

        throw new \Exception("Function not found: $functionName");
    }

    /**
     * Consultar datos del negocio
     */
    protected function consultarDatosNegocio(array $args, AiAgent $agent): array
    {
        $apiUrl = $agent->external_api_url;
        $apiKey = $agent->external_api_key;
        $method = $agent->external_api_method ?? 'GET';

        // Construir URL con query params si es GET
        if ($method === 'GET') {
            $queryParams = http_build_query($args);
            $fullUrl = $apiUrl . '?' . $queryParams;
        } else {
            $fullUrl = $apiUrl;
        }

        // Enviar solicitud a la API externa
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->{$method == 'GET' ? 'get' : 'post'}($fullUrl, $method === 'POST' ? $args : []);

        if (!$response->successful()) {
            Log::error('External API Error', [
                'url' => $fullUrl,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'query' => $args,
                'data' => null,
                'message' => 'Error consultando la API externa',
            ];
        }

        return [
            'success' => true,
            'query' => $args,
            'data' => $response->json(),
        ];
    }

    /**
     * Guardar en historial
     */
    protected function saveToHistory(int $vendorId, string $contactUid, string $role, string $content): void
    {
        ConversationHistory::create([
            'vendors__id' => $vendorId,
            'contact_uid' => $contactUid,
            'role' => $role,
            'content' => $content,
            'created_at' => now(),
        ]);
    }
}
```

### 2.2 Modelo ConversationHistory

**Archivo:** `app/Models/ConversationHistory.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConversationHistory extends Model
{
    protected $table = 'conversation_history';

    protected $fillable = [
        'vendors__id',
        'contact_uid',
        'role',           // 'user' o 'assistant'
        'content',
        'tokens_used',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
```

---

## 3. IMPLEMENTACIÓN DE TOOLS (FUNCTION CALLING)

### 3.1 Función consultar_datos_negocio

Esta función se define en el servicio AIService y se registra como tool para que la IA pueda invocarla.

**Flujo de Function Calling:**

```
Usuario: "¿Cuánto cuesta el ibuprofeno?"
    ↓
IA detecta palabras clave ("cuesta", "precio")
    ↓
IA decide usar Function Calling
    ↓
IA genera tool call: consultar_datos_negocio({
    "query_type": "price",
    "product_name": "ibuprofeno"
})
    ↓
Sistema ejecuta la función
    ↓
Sistema llama API externa del vendor: GET https://api-farmacia.com/stock?nombre=ibuprofeno
    ↓
API externa responde: {"precio": 250.50, "stock": 15}
    ↓
Sistema envía resultado a IA
    ↓
IA genera respuesta natural: "El ibuprofeno cuesta $250.50 y tenemos 15 unidades disponibles."
    ↓
Respuesta se envía por WhatsApp al cliente
```

### 3.2 Tipos de Consultas Soportadas

| query_type | Descripción | Parámetros | Ejemplo de Uso |
|-----------|-------------|-------------|-----------------|
| stock | Consultar cantidad disponible | product_name | "Tienen paracetamol en stock?" |
| price | Consultar precio | product_name | "¿Cuánto cuesta el ibuprofeno?" |
| availability | Verificar disponibilidad general | - | "¿Qué productos hay disponibles?" |
| appointment | Agendar cita | doctor_name, specialty, date | "Quiero agendar una cita con el Dr. Pérez" |
| search | Buscar productos | product_name | "¿Tienen medicamentos para la tos?" |

---

## 4. MANEJO DE COLAS (ASYNC)

### 4.1 Modificación del Flujo del Webhook

**Archivo:** `app/Services/WhatsAppServiceService.php`

**Método nuevo: processIncomingMessageWithAI**

```php
/**
 * Procesar mensaje entrante con IA (asíncrono)
 */
public function processIncomingMessageWithAI(array $webhookData, string $vendorUid): void
{
    // 1. Extraer datos del mensaje
    $messageEntry = $webhookData['entry'][0]['changes'][0];
    $phoneNumberId = $messageEntry['value']['metadata']['phone_number_id'];
    $messageObject = $messageEntry['value']['messages'][0];

    $waId = $messageObject['from'];
    $messageBody = $messageObject['text']['body'] ?? '';
    $messageType = $messageObject['type'] ?? 'text';

    // 2. Obtener vendor_id
    $vendorId = getPublicVendorId($vendorUid);
    if (!$vendorId) {
        return;
    }

    // 3. Verificar si el vendor tiene un agente IA habilitado
    $aiAgent = AiAgent::where('vendors__id', $vendorId)
        ->where('enabled', true)
        ->first();

    if (!$aiAgent) {
        // Sin agente IA - procesar normalmente
        return;
    }

    // 4. Despachar trabajo a la cola
    ProcessAIMessageJob::dispatch([
        'vendor_id' => $vendorId,
        'vendor_uid' => $vendorUid,
        'contact_phone' => $waId,
        'message_body' => $messageBody,
        'message_type' => $messageType,
        'ai_agent_id' => $aiAgent->_id,
    ]);
}
```

### 4.2 Job de Procesamiento de IA

**Archivo:** `app/Jobs/ProcessAIMessageJob.php`

```php
<?php

namespace App\Jobs;

use App\Services\AIService;
use App\Services\WhatsAppService;
use App\Models\AiAgent;
use App\Models\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAIMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function handle(): void
    {
        try {
            $vendorId = $this->data['vendor_id'];
            $aiAgentId = $this->data['ai_agent_id'];
            $messageBody = $this->data['message_body'];

            // 1. Obtener agente IA
            $aiAgent = AiAgent::find($aiAgentId);
            if (!$aiAgent || !$aiAgent->enabled) {
                return;
            }

            // 2. Verificar si debe derivar a humano
            if ($this->shouldHandoffToHuman($messageBody, $aiAgent)) {
                $this->handoffToHuman($aiAgent);
                return;
            }

            // 3. Verificar horarios de atención
            if (!$this->isWithinBusinessHours($aiAgent)) {
                $this->sendOutOfHoursMessage($aiAgent);
                return;
            }

            // 4. Generar respuesta con IA
            $aiService = app(AIService::class);
            $response = $aiService->generateResponse(
                $messageBody,
                $aiAgent,
                $this->data['contact_phone'], // Usamos el teléfono como UID temporal
                $this->data['contact_phone']
            );

            if (!$response['success']) {
                Log::error('AI Response Failed', $response);
                return;
            }

            // 5. Enviar respuesta por WhatsApp
            $whatsappService = app(WhatsAppService::class);
            $whatsappService->sendTextMessage(
                $this->data['contact_phone'],
                $response['response']
            );

        } catch (\Exception $e) {
            Log::error('ProcessAIMessageJob Error', [
                'message' => $e->getMessage(),
                'data' => $this->data,
            ]);
        }
    }

    /**
     * Verificar si debe derivar a humano
     */
    protected function shouldHandoffToHuman(string $message, AiAgent $agent): bool
    {
        $keywords = $agent->handoff_keywords ?? [];

        foreach ($keywords as $keyword) {
            if (stripos($message, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Derivar a humano
     */
    protected function handoffToHuman(AiAgent $agent): void
    {
        if (!$agent->handoff_to_human) {
            return;
        }

        $whatsappService = app(WhatsAppService::class);
        $whatsappService->sendTextMessage(
            $this->data['contact_phone'],
            "Derivando su consulta a un agente humano. Espere un momento..."
        );
    }

    /**
     * Verificar si está dentro de horarios
     */
    protected function isWithinBusinessHours(AiAgent $agent): bool
    {
        if (empty($agent->business_hours)) {
            return true; // Sin restricciones
        }

        $now = now()->setTimezone($agent->vendor->timezone ?? 'America/Argentina/Buenos_Aires');
        $dayOfWeek = $now->dayOfWeek; // 0 (Sunday) - 6 (Saturday)
        $currentTime = $now->format('H:i');

        $hoursForDay = $agent->business_hours[$dayOfWeek] ?? null;

        if (!$hoursForDay) {
            return false; // Cerrado este día
        }

        return $currentTime >= $hoursForDay['open'] && $currentTime <= $hoursForDay['close'];
    }

    /**
     * Enviar mensaje fuera de horario
     */
    protected function sendOutOfHoursMessage(AiAgent $agent): void
    {
        $message = $agent->out_of_hours_message
            ?? "Lo sentimos, estamos fuera de horario de atención. Por favor contáctenos nuevamente dentro de nuestro horario laboral.";

        $whatsappService = app(WhatsAppService::class);
        $whatsappService->sendTextMessage(
            $this->data['contact_phone'],
            $message
        );
    }
}
```

### 4.3 Configuración de Colas

**Archivo:** `config/queue.php`

```php
'connections' => [
    'database' => [
        'driver' => 'database',
        'table' => 'jobs',
        'queue' => 'default',
        'retry_after' => 90,
        'after_commit' => false,
    ],
    'redis' => [
        'driver' => 'redis',
        'connection' => 'default',
        'queue' => env('REDIS_QUEUE', 'default'),
        'retry_after' => 90,
        'block_for' => null,
    ],
],

'workers' => [
    'ai_processing' => [
        'connection' => env('QUEUE_CONNECTION', 'database'),
        'queue' => 'ai-processing',
        'max_tries' => 3,
        'timeout' => 300, // 5 minutos máximo por respuesta IA
    ],
],
```

---

## 5. MIGRACIONES DE BASE DE DATOS

### 5.1 Migración para AiAgent

**Archivo:** `database/migrations/2026_01_13_000001_create_ai_agents_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_agents', function (Blueprint $table) {
            $table->id('_id');
            $table->string('_uid')->unique();
            $table->unsignedBigInteger('vendors__id');
            $table->string('type')->nullable(); // Farmacia, Sanatorio, etc.
            $table->string('name')->nullable(); // Nombre personalizado
            $table->text('system_prompt');
            $table->string('external_api_url')->nullable();
            $table->string('external_api_key')->nullable();
            $table->string('external_api_method')->default('GET');
            $table->boolean('enabled')->default(true);
            $table->decimal('temperature', 2, 1)->default(0.7);
            $table->integer('max_tokens')->default(500);
            $table->integer('context_window')->default(10);
            $table->text('welcome_message')->nullable();
            $table->string('handoff_to_human')->nullable();
            $table->json('handoff_keywords')->nullable();
            $table->json('business_hours')->nullable();
            $table->text('out_of_hours_message')->nullable();
            $table->string('model')->default('deepseek-chat');
            $table->string('provider')->default('deepseek');
            $table->json('function_calling_config')->nullable();
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            $table->index('vendors__id');
            $table->index('enabled');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_agents');
    }
};
```

### 5.2 Migración para ConversationHistory

**Archivo:** `database/migrations/2026_01_13_000002_create_conversation_history_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_history', function (Blueprint $table) {
            $table->id('_id');
            $table->unsignedBigInteger('vendors__id');
            $table->string('contact_uid');
            $table->enum('role', ['user', 'assistant']);
            $table->text('content');
            $table->integer('tokens_used')->nullable();
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            $table->index(['vendors__id', 'contact_uid']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_history');
    }
};
```

### 5.3 Configuración de Servicios de IA

**Archivo:** `config/services.php`

```php
return [
    // ... otras configuraciones ...

    'deepseek' => [
        'api_key' => env('DEEPSEEK_API_KEY'),
        'base_url' => 'https://api.deepseek.com/v1',
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'base_url' => 'https://api.openai.com/v1',
    ],
];
```

---

## 6. INTEGRACIÓN CON WEBHOOK EXISTENTE

### 6.1 Modificación de processWebhookRequest

**En:** `app/Services/WhatsAppServiceService.php` o crear versión mejorada

**Punto de inyección:** Después de recibir un mensaje entrante, antes de procesar con lógica existente

```php
public function processWebhookRequest($request, $vendorUid)
{
    $messageEntry = $request->get('entry');
    $webhookField = Arr::get($messageEntry, '0.changes.0.field');

    // Si es mensaje entrante
    if ($webhookField === 'messages') {
        $messageObject = Arr::get($messageEntry, '0.changes.0.value.messages');

        if ($messageObject && Arr::get($messageObject, '0.from')) {
            $waId = Arr::get($messageObject, '0.from');
            $messageType = Arr::get($messageObject, '0.type');

            // Solo procesar mensajes de texto con IA
            if ($messageType === 'text') {
                $messageBody = Arr::get($messageObject, '0.text.body');

                // NUEVO: Procesar con IA si está habilitado
                $this->processIncomingMessageWithAI([
                    'entry' => $messageEntry,
                    'vendorUid' => $vendorUid,
                ], $vendorUid);

                // Continuar con lógica existente...
            }
        }
    }

    // ... resto de lógica existente
}
```

---

## 7. CONFIGURACIÓN DE VENDOR SETTINGS

### 7.1 Agregar Configuración de IA en Vendor

**Archivo:** `config/__vendor-settings.php`

```php
// Agregar estas secciones

'ai_agent_settings' => [
    'key' => 'ai_agent_settings',
    'type' => 'text',
    'group' => 'AI Agent Configuration',
    'placeholder' => 'Configuración del Agente IA',
],

'ai_agent_enabled' => [
    'key' => 'ai_agent_enabled',
    'type' => 'text',
    'group' => 'AI Agent Configuration',
    'placeholder' => 'Habilitar Agente IA',
],

'ai_agent_type' => [
    'key' => 'ai_agent_type',
    'type' => 'text',
    'group' => 'AI Agent Configuration',
    'placeholder' => 'Tipo de Agente',
],

'ai_external_api_url' => [
    'key' => 'ai_external_api_url',
    'type' => 'text',
    'group' => 'AI Agent Configuration',
    'placeholder' => 'URL de API Externa del Negocio',
    'validation_rules' => ['nullable', 'url'],
],
```

---

## 8. FLUJO COMPLETO DE IMPLEMENTACIÓN

### 8.1 Diagrama de Arquitectura

```
┌─────────────────────────────────────────────────────────────┐
│                 API de Meta / WhatsApp                   │
└─────────────────────┬───────────────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────────────────┐
│           Webhook Endpoint (WhatsAppServiceController)     │
│           Route: /whatsapp-webhook/{vendorUid}          │
└─────────────────────┬───────────────────────────────────┘
                      │
                      ▼
        ┌───────────────────────────┐
        │  ¿Tiene Agente IA?      │
        └─────────┬───────────────┘
                  │
        ┌─────────┴─────────────┐
        │                       │
       SÍ                      NO
        │                       │
        ▼                       ▼
┌───────────────────────┐  ┌────────────────────────┐
│  Queue Job:          │  │  Procesamiento      │
│  ProcessAIMessageJob │  │  Normal             │
└──────────┬──────────┘  └────────────────────────┘
           │
           ▼
┌───────────────────────────────┐
│  AIService::generateResponse() │
└───────────┬───────────────┘
            │
            ▼
  ┌───────────────────────┐
  │  Function Calling?    │
  └──────────┬───────────┘
             │
    ┌────────┴────────┐
    │                 │
   SÍ                NO
    │                 │
    ▼                 ▼
┌──────────┐   ┌───────────────────┐
│  Tool:   │   │  Respuesta       │
│ consultar │   │  Directa IA      │
│  API     │   └────────┬──────────┘
│  Externa │            │
└──────┬───┘            │
       │                │
       ▼                ▼
┌────────────────────────────┐
│  WhatsAppService::       │
│  sendTextMessage()      │
└───────────┬────────────┘
            │
            ▼
┌────────────────────────────┐
│  Respuesta enviada       │
│  al cliente por WhatsApp  │
└────────────────────────────┘
```

---

## 9. MIGRACIÓN DE CÓDIGO YANTRANA

### 9.1 WhatsAppApiService Migración Completa

**Archivo a crear:** `app/Services/WhatsAppApiService.php`

**Métodos a migrar desde Yantrana:**

1. `sendTextMessage($to, $text)`
2. `sendInteractiveMessage($to, $data, $vendorId)`
3. `sendTemplateMessage($templateName, $language, $to, $components, $vendorId)`
4. `downloadMedia($mediaId, $vendorId)`

### 9.2 Puntos de Integración Críticos

1. **Webhook Processing:**
   - Agregar llamada a `processIncomingMessageWithAI()`
   - Mantener compatibilidad con lógica existente de bots

2. **Queue System:**
   - Configurar worker para cola `ai-processing`
   - Implementar retry logic para errores de API

3. **Error Handling:**
   - Capturar y loggear errores de IA
   - Implementar fallback a respuesta genérica si IA falla

---

## 10. PRÓXIMOS PASOS - FASE 3: IMPLEMENTACIÓN

### 10.1 Orden de Implementación

1. **Configuración Base**
   - Crear migraciones
   - Crear modelo AiAgent
   - Crear modelo ConversationHistory

2. **Servicios Core**
   - Implementar AIService
   - Migrar WhatsAppApiService completo

3. **Sistema de Colas**
   - Crear ProcessAIMessageJob
   - Configurar queues y workers

4. **Integración con Webhook**
   - Modificar WhatsAppServiceController
   - Agregar lógica de routing con/sin IA

5. **Panel de Administración**
   - Crear vista para configurar agentes IA
   - Formulario para seleccionar tipo de agente
   - Campos para URL de API externa

6. **Testing**
   - Pruebas unitarias de AIService
   - Pruebas de integración con webhook
   - Pruebas E2E con WhatsApp sandbox

---

## FASE 2: ✅ PLANIFICACIÓN COMPLETADA

**Próximo paso:** FASE 3 - Implementación del Sistema de Agentes IA

---

*Fin del documento de Planificación*
