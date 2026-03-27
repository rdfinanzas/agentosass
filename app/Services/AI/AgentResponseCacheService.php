<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Servicio de Cache para Respuestas Comunes del Agente IA
 *
 * Cachea respuestas frecuentes para reducir tokens y tiempo de respuesta
 */
class AgentResponseCacheService
{
    protected int $cacheTtl = 43200; // 12 horas por defecto
    protected array $cacheHits = [];
    protected array $cacheMisses = [];

    // Patrones de preguntas comunes que pueden cachearse
    protected array $cacheablePatterns = [
        'hola' => 'greeting',
        'buen dia' => 'greeting',
        'buenas tardes' => 'greeting',
        'buenas noches' => 'greeting',
        'que tienen' => 'catalog_inquiry',
        'que venden' => 'catalog_inquiry',
        'catalogo' => 'catalog_inquiry',
        'horarios' => 'hours_inquiry',
        'abren' => 'hours_inquiry',
        'cierran' => 'hours_inquiry',
        'envios' => 'delivery_inquiry',
        'delivery' => 'delivery_inquiry',
        'domicilio' => 'delivery_inquiry',
        'formas de pago' => 'payment_inquiry',
        'pagos' => 'payment_inquiry',
        'aceptan' => 'payment_inquiry',
    ];

    /**
     * Obtener respuesta cacheada si existe
     */
    public function get(int $vendorId, string $message): ?array
    {
        $cacheKey = $this->getCacheKey($vendorId, $message);

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            $this->cacheHits[] = $cacheKey;

            Log::info('💾 CACHE HIT', [
                'vendor_id' => $vendorId,
                'message' => substr($message, 0, 50),
                'cached_response_length' => strlen($cached['response']),
            ]);

            return $cached;
        }

        $this->cacheMisses[] = $cacheKey;

        // Verificar si es una pregunta común sin caché aún
        $pattern = $this->matchCacheablePattern($message);
        if ($pattern) {
            Log::info('💡 CACHE OPPORTUNITY', [
                'pattern' => $pattern,
                'message' => substr($message, 0, 50),
                'hint' => 'Consider pre-caching common responses for this pattern',
            ]);
        }

        return null;
    }

    /**
     * Guardar respuesta en cache
     */
    public function put(int $vendorId, string $message, string $response, array $metadata = []): void
    {
        // Solo cachear si cumple ciertos criterios
        if (!$this->shouldCache($message, $response, $metadata)) {
            return;
        }

        $cacheKey = $this->getCacheKey($vendorId, $message);

        Cache::put($cacheKey, [
            'response' => $response,
            'metadata' => array_merge($metadata, [
                'cached_at' => now()->toDateTimeString(),
                'response_length' => strlen($response),
            ]),
        ], $this->cacheTtl);

        Log::info('💾 CACHE STORE', [
            'vendor_id' => $vendorId,
            'cache_key' => $cacheKey,
            'ttl_hours' => $this->cacheTtl / 3600,
        ]);
    }

    /**
     * Pre-cargar respuestas comunes para un vendor
     */
    public function preloadCommonResponses(int $vendorId, string $industryType = 'retail'): void
    {
        $commonResponses = $this->getCommonResponses($industryType);

        foreach ($commonResponses as $trigger => $response) {
            $this->put($vendorId, $trigger, $response, [
                'type' => 'preloaded',
                'industry' => $industryType,
            ]);
        }

        Log::info('🔄 PRELOADED COMMON RESPONSES', [
            'vendor_id' => $vendorId,
            'industry' => $industryType,
            'count' => count($commonResponses),
        ]);
    }

    /**
     * Determinar si una respuesta debe cachearse
     */
    protected function shouldCache(string $message, string $response, array $metadata): bool
    {
        // No cachear si la respuesta usa herramientas (datos dinámicos)
        if (isset($metadata['tool_calls']) && $metadata['tool_calls'] > 0) {
            return false;
        }

        // No cachear respuestas muy largas (>2000 chars)
        if (strlen($response) > 2000) {
            return false;
        }

        // No cachear respuestas muy cortas (<50 chars) - probablemente errores
        if (strlen($response) < 50) {
            return false;
        }

        // Cachear si es un saludo o pregunta común
        $pattern = $this->matchCacheablePattern($message);
        if ($pattern) {
            return true;
        }

        // Cachear si no tiene variables dinámicas (nombres, fechas, etc.)
        if (!$this->hasDynamicContent($response)) {
            return true;
        }

        return false;
    }

    /**
     * Verificar si el contenido tiene variables dinámicas
     */
    protected function hasDynamicContent(string $text): bool
    {
        // Buscar patrones que indiquen contenido dinámico
        $dynamicPatterns = [
            '/\d{2}:\d{2}/', // Horas
            '/\d{1,2}\/\d{1,2}\/\d{2,4}/', // Fechas
            '/\$[\d,]+\.?\d*/', // Precios específicos
            '/\b(en|dentro de)\s+\d+\s+(minutos?|horas?)/i', // Tiempos
        ];

        foreach ($dynamicPatterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Obtener respuestas comunes por industria
     */
    protected function getCommonResponses(string $industryType): array
    {
        $responses = [];

        switch ($industryType) {
            case 'retail':
                $responses = [
                    'hola' => "¡Hola! 👋 Soy tu asistente virtual de la Distribuidora. ¿En qué puedo ayudarte hoy?",
                    'buen dia' => "¡Buen día! 👋 Soy tu asistente virtual. ¿Buscas algún producto en particular?",
                    'que tienen' => "Contamos con una amplia variedad de productos: alimentos, bebidas, artículos de limpieza e higiene personal. ¿Qué categoría te interesa?",
                    'horarios' => "🕐 Nuestro horario de atención es Lunes a Viernes de 8:00 a 18:00hs y Sábados de 8:00 a 13:00hs.",
                    'envios' => "🚚 Realizamos envíos a domicilio por compras mayores a $15.000. La entrega es en 24-48hs según tu zona.",
                    'formas de pago' => "💳 Aceptamos efectivo, transferencia bancaria y tarjetas de crédito/débito.",
                ];
                break;

            case 'pharmacy':
                $responses = [
                    'hola' => "¡Hola! 👋 Soy tu asistente virtual de la Farmacia. ¿Qué necesitas?",
                    'horarios' => "🕐 Nuestro horario de atención es Lunes a Viernes de 8:00 a 20:00hs y Sábados de 9:00 a 14:00hs.",
                    'envios' => "🚚 Realizamos envíos a domicilio en zona cercana. El horario de entrega es de 10:00 a 18:00hs.",
                ];
                break;

            case 'restaurant':
                $responses = [
                    'hola' => "¡Hola! 👋 Bienvenido al restaurante. ¿Quieres consultar nuestro menú o hacer una reserva?",
                    'horarios' => "🕐 Abrimos Martes a Domingo de 12:00 a 15:30hs y de 20:00 a 00:00hs. Lunes cerrado.",
                    'reservas' => "📞 Puedes hacer una reserva llamando o por WhatsApp. Hasta 15 personas sin reserva previa.",
                ];
                break;

            default:
                $responses = [
                    'hola' => "¡Hola! 👋 ¿En qué puedo ayudarte?",
                    'horarios' => "🕐 Por favor, consulta nuestro horario de atención en la sección de contacto.",
                ];
        }

        return $responses;
    }

    /**
     * Obtener clave de cache
     */
    protected function getCacheKey(int $vendorId, string $message): string
    {
        $normalized = strtolower(trim($message));
        $hash = md5($normalized);
        return "agent_response:{$vendorId}:{$hash}";
    }

    /**
     * Verificar si el mensaje coincide con un patrón cacheable
     */
    protected function matchCacheablePattern(string $message): ?string
    {
        $normalized = strtolower(trim($message));

        foreach ($this->cacheablePatterns as $pattern => $type) {
            if (str_contains($normalized, $pattern)) {
                return $type;
            }
        }

        return null;
    }

    /**
     * Limpiar cache de un vendor
     */
    public function clearVendorCache(int $vendorId): void
    {
        // Nota: En una implementación real, necesitarías rastrear las keys
        // Por ahora, solo log
        Log::info('🗑️ CLEAR VENDOR CACHE REQUEST', [
            'vendor_id' => $vendorId,
        ]);
    }

    /**
     * Obtener estadísticas de cache
     */
    public function getStats(): array
    {
        $total = count($this->cacheHits) + count($this->cacheMisses);
        $hitRate = $total > 0 ? count($this->cacheHits) / $total : 0;

        return [
            'hits' => count($this->cacheHits),
            'misses' => count($this->cacheMisses),
            'total_requests' => $total,
            'hit_rate' => round($hitRate * 100, 2) . '%',
            'tokens_saved' => count($this->cacheHits) * 1000, // Estimado: 1000 tokens por hit
        ];
    }

    /**
     * Invalidar cache por patrón
     */
    public function invalidatePattern(int $vendorId, string $pattern): void
    {
        // Implementación para invalidar caches que coincidan con un patrón
        Log::info('🔄 INVALIDATE CACHE PATTERN', [
            'vendor_id' => $vendorId,
            'pattern' => $pattern,
        ]);
    }
}
