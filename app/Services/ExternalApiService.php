<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\AiAgentToolLog;
use App\Models\AiAgentTool;

/**
 * External API Service
 *
 * Servicio especializado para hacer consultas a APIs externas de los clientes.
 * Maneja caché, logging y transformación de respuestas.
 *
 * @package App\Services
 */
class ExternalApiService
{
    /**
     * Tiempo de caché por defecto (5 minutos)
     */
    private const DEFAULT_CACHE_TTL = 300;

    /**
     * Máximo número de reintentos
     */
    private const MAX_RETRIES = 3;

    /**
     * Timeout por defecto para las peticiones (segundos)
     */
    private const DEFAULT_TIMEOUT = 30;

    /**
     * Ejecutar una llamada a API externa
     *
     * @param AiAgentTool $tool Herramienta configurada
     * @param array $parameters Parámetros para la llamada
     * @param int $vendorId ID del vendor para logging
     * @param array $overrideOptions Opciones adicionales (timeout, headers, etc.)
     * @return array Respuesta con éxito/error
     */
    public function execute(AiAgentTool $tool, array $parameters, int $vendorId, array $overrideOptions = []): array
    {
        $startTime = microtime(true);

        // Verificar caché si está configurado
        if ($tool->cache_ttl > 0) {
            $cacheKey = $this->getCacheKey($tool, $parameters);
            $cached = Cache::get($cacheKey);

            if ($cached !== null) {
                $this->logExecution($tool, $vendorId, $parameters, $cached, true, $startTime);

                return [
                    'success' => true,
                    'data' => $cached,
                    'cached' => true,
                    'from_cache' => true,
                ];
            }
        }

        try {
            // Preparar la petición
            $url = $this->prepareUrl($tool, $parameters);
            $method = $tool->external_api_method ?? 'GET';
            $headers = $this->prepareHeaders($tool);
            $body = $this->prepareBody($tool, $parameters);

            // Opciones adicionales
            $options = array_merge([
                'timeout' => self::DEFAULT_TIMEOUT,
            ], $overrideOptions);

            // Ejecutar la petición
            $response = Http::timeout($options['timeout'])
                ->withHeaders($headers);

            if ($method === 'GET') {
                $response = $response->get($url);
            } elseif ($method === 'POST') {
                $response = $response->post($url, $body);
            } elseif ($method === 'PUT') {
                $response = $response->put($url, $body);
            } elseif ($method === 'DELETE') {
                $response = $response->delete($url);
            } else {
                $response = $response->get($url);
            }

            $statusCode = $response->status();
            $responseBody = $response->body()->getContents();
            $executionTime = (int) ((microtime(true) - $startTime) * 1000);

            // Verificar si la petición fue exitosa
            $success = $statusCode >= 200 && $statusCode < 300;

            if ($success) {
                // Transformar la respuesta según el mapeo configurado
                $transformedData = $this->transformResponse($tool, $responseBody);

                // Guardar en caché si corresponde
                if ($tool->cache_ttl > 0) {
                    Cache::put($this->getCacheKey($tool, $parameters), $transformedData, $tool->cache_ttl);
                }

                // Log exitoso
                $this->logExecution($tool, $vendorId, $parameters, $transformedData, false, $startTime, $statusCode, $responseBody, $executionTime, true);

                return [
                    'success' => true,
                    'data' => $transformedData,
                    'cached' => false,
                    'http_status' => $statusCode,
                    'execution_time_ms' => $executionTime,
                ];
            } else {
                // Log de error
                $this->logExecution($tool, $vendorId, $parameters, null, false, $startTime, $statusCode, $responseBody, $executionTime, false, "HTTP {$statusCode}");

                return [
                    'success' => false,
                    'error' => "HTTP Error: {$statusCode}",
                    'http_status' => $statusCode,
                    'response' => $responseBody,
                    'execution_time_ms' => $executionTime,
                ];
            }
        } catch (\Exception $e) {
            $executionTime = (int) ((microtime(true) - $startTime) * 1000);

            // Log de excepción
            $this->logExecution($tool, $vendorId, $parameters, null, false, $startTime, null, null, $executionTime, false, $e->getMessage());

            Log::error('ExternalApiService execution failed', [
                'tool' => $tool->name,
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'execution_time_ms' => $executionTime,
            ];
        }
    }

    /**
     * Preparar la URL con reemplazo de variables
     */
    private function prepareUrl(AiAgentTool $tool, array $parameters): string
    {
        $url = $tool->external_api_url;

        foreach ($parameters as $key => $value) {
            $url = str_replace('{' . $key . '}', $value, $url);
        }

        return $url;
    }

    /**
     * Preparar headers para la petición
     */
    private function prepareHeaders(AiAgentTool $tool): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        // Headers adicionales configurados en la herramienta
        if ($tool->external_api_headers) {
            $headers = array_merge($headers, $tool->external_api_headers);
        }

        return $headers;
    }

    /**
     * Preparar body para POST/PUT
     */
    private function prepareBody(AiAgentTool $tool, array $parameters): array
    {
        if ($tool->external_api_body_template) {
            $body = $tool->external_api_body_template;

            foreach ($parameters as $key => $value) {
                $body = str_replace('{' . $key . '}', $value, $body);
            }

            return json_decode($body, true) ?? [];
        }

        return $parameters;
    }

    /**
     * Transformar la respuesta según el mapeo configurado
     */
    private function transformResponse(AiAgentTool $tool, string $responseBody): array
    {
        $data = json_decode($responseBody, true);

        if ($tool->external_api_mapping && is_array($data)) {
            $mapped = [];

            foreach ($tool->external_api_mapping as $targetKey => $sourceKey) {
                $mapped[$targetKey] = $data[$sourceKey] ?? null;
            }

            return $mapped;
        }

        return $data ?? [];
    }

    /**
     * Generar clave de caché
     */
    private function getCacheKey(AiAgentTool $tool, array $parameters): string
    {
        $prefix = $tool->cache_key_prefix ?? 'external_api';
        $paramsHash = md5(json_encode($parameters));

        return "{$prefix}:{$tool->id}:{$paramsHash}";
    }

    /**
     * Registrar la ejecución en el log
     */
    private function logExecution(
        AiAgentTool $tool,
        int $vendorId,
        array $parameters,
        $result,
        bool $wasCached,
        float $startTime,
        ?int $httpStatusCode = null,
        ?string $requestBody = null,
        ?string $responseBody = null,
        ?int $executionTime = null,
        bool $success = true,
        ?string $errorMessage = null
    ): void {
        $log = AiAgentToolLog::create([
            'ai_agent_tools__id' => $tool->id,
            'ai_agents__id' => $tool->ai_agents__id,
            'vendors__id' => $vendorId,
            'parameters' => $parameters,
            'request_body' => $requestBody,
            'response_body' => $responseBody,
            'http_status_code' => $httpStatusCode,
            'execution_time_ms' => $executionTime ?? (int) ((microtime(true) - $startTime) * 1000),
            'success' => $success,
            'error_message' => $errorMessage,
            'was_cached' => $wasCached,
            'cache_key' => $wasCached ? $this->getCacheKey($tool, $parameters) : null,
            'executed_at' => now(),
        ]);

        // Limpiar logs antiguos (máximo 1000 por vendor)
        $this->cleanOldLogs($vendorId);
    }

    /**
     * Limpiar logs antiguos para evitar saturación
     */
    private function cleanOldLogs(int $vendorId, int $keepLast = 1000): void
    {
        $totalLogs = AiAgentToolLog::where('vendors__id', $vendorId)->count();

        if ($totalLogs > $keepLast) {
            $idsToDelete = AiAgentToolLog::where('vendors__id', $vendorId)
                ->orderBy('executed_at', 'desc')
                ->offset($keepLast)
                ->limit($totalLogs - $keepLast)
                ->pluck('id');

            AiAgentToolLog::whereIn('id', $idsToDelete)->delete();
        }
    }

    /**
     * Limpiar caché de una herramienta específica
     */
    public function clearToolCache(AiAgentTool $tool, ?array $parameters = null): void
    {
        if ($parameters) {
            Cache::forget($this->getCacheKey($tool, $parameters));
        } else {
            // Limpiar toda la caché de esta herramienta
            Cache::forget("{$tool->cache_key_prefix}:{$tool->id}:*");
        }
    }

    /**
     * Limpiar toda la caché de APIs externas de un vendor
     */
    public function clearVendorCache(int $vendorId): void
    {
        $tools = AiAgentTool::whereHas('agent', function ($query) use ($vendorId) {
            $query->where('vendors__id', $vendorId);
        })->get();

        foreach ($tools as $tool) {
            $this->clearToolCache($tool);
        }
    }

    /**
     * Verificar si una API externa está accesible
     */
    public function ping(string $url, array $headers = []): array
    {
        try {
            $response = Http::timeout(5)
                ->withHeaders($headers)
                ->get($url);

            return [
                'success' => $response->successful(),
                'status' => $response->status(),
                'response_time_ms' => $response->handlerStats()['total_time'] ?? 0,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Crear una herramienta de ejemplo para una API de stock
     */
    public function createStockToolExample(int $agentId, string $apiUrl): array
    {
        return [
            'name' => 'check_stock',
            'display_name' => 'Consultar Stock',
            'description' => 'Consulta el stock disponible de un producto',
            'tool_type' => 'external_api',
            'external_api_url' => rtrim($apiUrl, '/') . '/products/{product_id}/stock',
            'external_api_method' => 'GET',
            'external_api_headers' => [
                'Authorization' => 'Bearer {api_token}',
            ],
            'parameters_schema' => [
                'type' => 'object',
                'properties' => [
                    'product_id' => [
                        'type' => 'string',
                        'description' => 'ID o código del producto',
                    ],
                    'api_token' => [
                        'type' => 'string',
                        'description' => 'Token de autenticación (opcional si está configurado globalmente)',
                    ],
                ],
                'required' => ['product_id'],
            ],
            'external_api_mapping' => [
                'stock' => 'stock_quantity',
                'product_name' => 'name',
                'price' => 'unit_price',
            ],
            'cache_ttl' => 300,
            'cache_key_prefix' => 'stock_api',
            'ai_agents__id' => $agentId,
            'is_active' => true,
            'status' => 1,
        ];
    }

    /**
     * Crear una herramienta de ejemplo para una API de turnos
     */
    public function createAppointmentToolExample(int $agentId, string $apiUrl): array
    {
        return [
            'name' => 'book_appointment',
            'display_name' => 'Reservar Turno',
            'description' => 'Reserva un turno para una fecha y hora específica',
            'tool_type' => 'external_api',
            'external_api_url' => rtrim($apiUrl, '/') . '/appointments',
            'external_api_method' => 'POST',
            'external_api_headers' => [
                'Authorization' => 'Bearer {api_token}',
            ],
            'parameters_schema' => [
                'type' => 'object',
                'properties' => [
                    'date' => [
                        'type' => 'string',
                        'description' => 'Fecha de la cita (formato: YYYY-MM-DD)',
                    ],
                    'time' => [
                        'type' => 'string',
                        'description' => 'Hora de la cita (formato: HH:MM)',
                    ],
                    'patient_name' => [
                        'type' => 'string',
                        'description' => 'Nombre del paciente',
                    ],
                    'service_id' => [
                        'type' => 'string',
                        'description' => 'ID del servicio médico',
                    ],
                    'api_token' => [
                        'type' => 'string',
                        'description' => 'Token de autenticación',
                    ],
                ],
                'required' => ['date', 'time', 'patient_name', 'service_id'],
            ],
            'external_api_mapping' => [
                'appointment_id' => 'id',
                'confirmation_code' => 'confirmation_number',
                'status' => 'booking_status',
            ],
            'cache_ttl' => 0, // No cachear reservas
            'cache_key_prefix' => 'appointments_api',
            'ai_agents__id' => $agentId,
            'is_active' => true,
            'status' => 1,
        ];
    }
}
