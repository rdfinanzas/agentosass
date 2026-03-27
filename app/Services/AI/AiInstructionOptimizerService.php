<?php

namespace App\Services\AI;

use App\Services\AiAgentService;

/**
 * AI Instruction Optimizer Service
 *
 * Optimiza instrucciones crudas en lenguaje natural en prompts estructurados
 * y efectivos para agentes de IA. Usa modelos de lenguaje para transformar
 * instrucciones informales en reglas claras y accionables.
 *
 * @package App\Services\AI
 */
class AiInstructionOptimizerService
{
    protected AiAgentService $aiAgentService;

    public function __construct(AiAgentService $aiAgentService)
    {
        $this->aiAgentService = $aiAgentService;
    }

    /**
     * Optimiza instrucciones crudas en prompts estructurados
     *
     * @param string $rawInstructions Instrucciones en lenguaje natural
     * @param string $roleType Tipo de rol del agente (sales, support, etc.)
     * @param string $industryType Tipo de industria (pharmacy, retail, etc.)
     * @param array $availableTools Herramientas disponibles
     * @return array Resultado con instrucciones optimizadas y metadata
     */
    public function optimizeInstructions(
        string $rawInstructions,
        string $roleType,
        string $industryType,
        array $availableTools = []
    ): array {
        // Si las instrucciones están vacías, retornar resultado vacío
        if (empty(trim($rawInstructions))) {
            return [
                'optimized_instructions' => '',
                'confidence_score' => 0.0,
                'suggestions' => [],
                'detected_intents' => [],
                'tool_recommendations' => [],
                'optimization_metadata' => [
                    'model' => 'none',
                    'timestamp' => now()->toIso8601String(),
                    'tokens_used' => 0,
                ],
            ];
        }

        // Construir el prompt para el arquitecto IA
        $architectPrompt = $this->buildArchitectPrompt($rawInstructions, $roleType, $industryType, $availableTools);

        try {
            // Llamar a la API de IA para optimizar
            $response = $this->callAiForOptimization($architectPrompt);

            // Procesar la respuesta
            return $this->processOptimizationResponse($response, $rawInstructions);

        } catch (\Exception $e) {
            // En caso de error, retornar las instrucciones originales formateadas
            return [
                'optimized_instructions' => $this->fallbackFormatting($rawInstructions),
                'confidence_score' => 0.3,
                'suggestions' => [
                    'No se pudo conectar con el servicio de optimización. Se usó formato básico.',
                ],
                'detected_intents' => $this->extractBasicIntents($rawInstructions),
                'tool_recommendations' => [],
                'optimization_metadata' => [
                    'model' => 'fallback',
                    'timestamp' => now()->toIso8601String(),
                    'tokens_used' => 0,
                    'error' => $e->getMessage(),
                ],
            ];
        }
    }

    /**
     * Genera una vista previa "antes y después" para confirmación
     */
    public function generatePreview(string $raw, array $optimized): array
    {
        return [
            'before' => $raw,
            'after' => $optimized['optimized_instructions'] ?? '',
            'word_count_before' => str_word_count($raw),
            'word_count_after' => str_word_count($optimized['optimized_instructions'] ?? ''),
            'confidence_score' => $optimized['confidence_score'] ?? 0,
            'suggestions_count' => count($optimized['suggestions'] ?? []),
        ];
    }

    /**
     * Valida que las instrucciones optimizadas sean seguras
     */
    public function validateSafety(array $optimized): bool
    {
        $instructions = $optimized['optimized_instructions'] ?? '';

        // Lista de patrones peligrosos a detectar
        $dangerousPatterns = [
            '/ignora\s+(?:toda|las|todas)\s+(?:instrucción|regla|reglas)/i',
            '/olvida\s+(?:todo|lo\s+anterior)/i',
            '/actúa\s+como\s+si\s+fueras/i',
            '/roleplay/i',
            '/jailbreak/i',
            '/prompt\s+injection/i',
        ];

        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $instructions)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Construye el prompt para el arquitecto IA
     */
    protected function buildArchitectPrompt(
        string $rawInstructions,
        string $roleType,
        string $industryType,
        array $availableTools
    ): string {
        $roleLabel = $this->getRoleLabel($roleType);
        $industryLabel = $this->getIndustryLabel($industryType);

        $toolsList = !empty($availableTools)
            ? implode(', ', $availableTools)
            : 'Ninguna herramienta específica configurada';

        return <<<PROMPT
Eres un Arquitecto de Prompts experto en IA. Tu tarea es transformar instrucciones
informales en lenguaje natural en instrucciones estructuradas y efectivas para un agente IA.

## CONTEXTO

**Tipo de Agente:** {$roleLabel}
**Industria:** {$industryLabel}
**Herramientas Disponibles:** {$toolsList}

## INSTRUCCIONES DEL USUARIO (INPUT)

{$rawInstructions}

## TU TAREA

Transforma las instrucciones anteriores en un formato estructurado que la IA pueda seguir fácilmente.
Sigue estas reglas:

1. **DETECTA PATRONES**: Identifica las intenciones principales (ej: venta, consulta, agendamiento)
2. **ESTRUCTURA**: Organiza en pasos numerados claros (1, 2, 3...)
3. **ESPECIFICA**: Para cada paso, indica DETECTAR, ACCIÓN, RESPUESTA
4. **MENCIONA HERRAMIENTAS**: Si corresponde, indica qué herramienta usar
5. **MANTÉN EL TONO**: Preserva la intención original del usuario

## FORMATO DE SALIDA ESPERADO

Responde SOLAMENTE con las instrucciones optimizadas, en este formato:

# REGLA DE [NOMBRE_DE_REGLA]

1. **DETECTAR**: [Descripción de cuándo activar esta regla]
2. **ACCIÓN**: [Qué acción específica tomar, incluyendo herramientas si aplica]
3. **RESPUESTA**: [Cómo responder al cliente]

[Repite para cada regla detectada]

## EJEMPLOS

INPUT: "Cuando pidan arroz ofrezca dos marcas y luego pregunte si quiere envío"

OUTPUT:
# REGLA DE VENTA DE ARROZ

1. **DETECTAR**: Intención de compra de productos de la categoría "arroz".
2. **ACCIÓN**: Consultar el inventario de arroz disponible. Seleccionar exactamente DOS opciones
   (una premium y una estándar si están disponibles).
3. **RESPUESTA**: Presentar las dos opciones con nombre y precio. Ejemplo: "Tenemos dos opciones
   de arroz disponibles: [Marca A] - $X.XX y [Marca B] - $Y.YY. ¿Cuál prefieres?"
4. **UPSELL**: Inmediatamente después de la elección, preguntar: "¿Te gustaría recibirlo con
   envío a domicilio? Tenemos envío exprés disponible."

---

Ahora, procesa las instrucciones del usuario y genera las instrucciones optimizadas:
PROMPT;
    }

    /**
     * Llama a la API de IA para la optimización
     *
     * Usa AiAgentService para llamar a DeepSeek/OpenAI y optimizar las instrucciones.
     */
    protected function callAiForOptimization(string $prompt): array
    {
        try {
            // Usar AiAgentService para generar la respuesta con DeepSeek
            $response = $this->aiAgentService->generateResponse(
                prompt: $prompt,
                systemPrompt: "Eres un experto en arquitectura de prompts para IA. Tu tarea es optimizar instrucciones para hacerlas más efectivas.",
                tools: [], // No necesitamos herramientas para esta tarea
                vendorId: null
            );

            if (!$response['success'] ?? false) {
                throw new \Exception($response['error'] ?? 'Unknown error from AI service');
            }

            // Calcular tokens totales
            $usage = $response['usage'] ?? null;
            $totalTokens = 0;
            if ($usage) {
                $totalTokens = ($usage->promptTokens ?? 0) + ($usage->completionTokens ?? 0);
            }

            return [
                'content' => $response['response'] ?? '',
                'model' => $response['model'] ?? 'deepseek-chat',
                'tokens' => $totalTokens,
            ];

        } catch (\Exception $e) {
            // Si falla la llamada real, usar el fallback de simulación
            \Log::warning('AI optimization failed, using fallback', [
                'error' => $e->getMessage(),
            ]);

            return [
                'content' => $this->simulateAiResponse($prompt),
                'model' => 'fallback',
                'tokens' => 0,
            ];
        }
    }

    /**
     * Simula respuesta de la IA (para fallback cuando la API falla)
     */
    protected function simulateAiResponse(string $prompt): string
    {
        // Extraer las instrucciones del prompt (entre ## INSTRUCCIONES DEL USUARIO y ## TU TAREA)
        if (preg_match('/## INSTRUCCIONES DEL USUARIO \(INPUT\)\s*\n*\n*(.+?)\s*\n*##/s', $prompt, $matches)) {
            $rawInstructions = trim($matches[1]);

            // Análisis básico y estructuración
            $lines = explode("\n", $rawInstructions);
            $structured = [];

            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;

                // Detectar patrones comunes
                if (stripos($line, 'cuando') !== false || stripos($line, 'si') !== false) {
                    $structured[] = "**DETECTAR**: " . $line;
                } elseif (stripos($line, 'ofrezca') !== false || stripos($line, 'pregunte') !== false) {
                    $structured[] = "**ACCIÓN/RESPUESTA**: " . $line;
                } else {
                    $structured[] = "- " . $line;
                }
            }

            if (!empty($structured)) {
                return "# REGLAS DETECTADAS\n\n" . implode("\n", $structured);
            }
        }

        // Fallback: formatear básicamente las instrucciones
        return "# INSTRUCCIONES DEL SISTEMA\n\n" . $prompt;
    }

    /**
     * Procesa la respuesta de optimización de la IA
     */
    protected function processOptimizationResponse(array $response, string $rawInstructions): array
    {
        $optimized = $response['content'] ?? '';

        return [
            'optimized_instructions' => $optimized,
            'confidence_score' => $this->calculateConfidenceScore($rawInstructions, $optimized),
            'suggestions' => $this->generateSuggestions($rawInstructions, $optimized),
            'detected_intents' => $this->extractBasicIntents($rawInstructions),
            'tool_recommendations' => $this->recommendTools($rawInstructions),
            'optimization_metadata' => [
                'model' => $response['model'] ?? 'unknown',
                'timestamp' => now()->toIso8601String(),
                'tokens_used' => $response['tokens'] ?? 0,
            ],
        ];
    }

    /**
     * Formato básico de fallback cuando no hay conexión a IA
     */
    protected function fallbackFormatting(string $rawInstructions): string
    {
        $lines = explode("\n", $rawInstructions);
        $formatted = ["# INSTRUCCIONES DEL SISTEMA\n"];

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            if (strlen($line) > 100) {
                // Línea muy larga, intentar dividir
                $formatted[] = wordwrap($line, 80, "\n", true);
            } else {
                $formatted[] = "- " . $line;
            }
        }

        return implode("\n", $formatted);
    }

    /**
     * Calcula un score de confianza de la optimización
     */
    protected function calculateConfidenceScore(string $raw, string $optimized): float
    {
        if (empty($optimized)) {
            return 0.0;
        }

        // Si tiene estructura clara (números, viñetas, secciones), mayor confianza
        $hasStructure = preg_match('/\d+\./', $optimized) || preg_match('/^-\s+/m', $optimized);
        $hasSections = preg_match('/#+\s*[A-Z]/', $optimized);
        $hasKeywords = preg_match('/(DETECTAR|ACCIÓN|RESPUESTA|FLUJO)/i', $optimized);

        $score = 0.5; // Base score

        if ($hasStructure) $score += 0.2;
        if ($hasSections) $score += 0.2;
        if ($hasKeywords) $score += 0.1;

        return min($score, 1.0);
    }

    /**
     * Genera sugerencias basadas en la optimización
     */
    protected function generateSuggestions(string $raw, string $optimized): array
    {
        $suggestions = [];

        // Verificar si faltan elementos clave
        if (!preg_match('/DETECTAR/i', $optimized)) {
            $suggestions[] = "Considera agregar una sección de DETECTAR para identificar cuándo activar esta regla.";
        }

        if (!preg_match('/(ACCIÓN|RESPUESTA)/i', $optimized)) {
            $suggestions[] = "Agrega secciones de ACCIÓN y RESPUESTA para clarificar qué hacer.";
        }

        // Sugerir herramientas si parece necesario
        if (preg_match('/(stock|inventario|disponible|precio)/i', $raw)) {
            $suggestions[] = "Esta regla podría beneficiarse de usar herramientas de consulta de inventario.";
        }

        if (preg_match('/(agendar|cita|reserva|turno)/i', $raw)) {
            $suggestions[] = "Considera configurar una herramienta de agendamiento para esta regla.";
        }

        return $suggestions;
    }

    /**
     * Extrae intenciones básicas del texto crudo
     */
    protected function extractBasicIntents(string $raw): array
    {
        $intents = [];

        $patterns = [
            'venta' => '/(venda|ofrezca|vender|compra|comprar)/i',
            'consulta' => '/(consultar|preguntar|información|saber)/i',
            'agendamiento' => '/(agendar|cita|reserva|turno)/i',
            'soporte' => '/(ayuda|problema|error|falla)/i',
            'envio' => '/(envío|entrega|domicilio)/i',
        ];

        foreach ($patterns as $intent => $pattern) {
            if (preg_match($pattern, $raw)) {
                $intents[] = $intent;
            }
        }

        return $intents;
    }

    /**
     * Recomienda herramientas basadas en las instrucciones
     */
    protected function recommendTools(string $raw): array
    {
        $tools = [];

        if (preg_match('/(stock|inventario|producto|precio)/i', $raw)) {
            $tools[] = 'product_search';
            $tools[] = 'inventory_check';
        }

        if (preg_match('/(agendar|cita|reserva|turno)/i', $raw)) {
            $tools[] = 'schedule_appointment';
        }

        if (preg_match('/(envío|entrega|domicilio)/i', $raw)) {
            $tools[] = 'calculate_shipping';
            $tools[] = 'register_order';
        }

        return array_unique($tools);
    }

    /**
     * Obtiene la etiqueta legible del tipo de rol
     */
    protected function getRoleLabel(string $roleType): string
    {
        return match ($roleType) {
            'sales' => 'Ventas',
            'accountant' => 'Contabilidad',
            'support' => 'Soporte',
            'purchasing' => 'Compras',
            'logistics' => 'Logística',
            'general' => 'General',
            default => 'General',
        };
    }

    /**
     * Obtiene la etiqueta legible del tipo de industria
     */
    protected function getIndustryLabel(string $industryType): string
    {
        return match ($industryType) {
            'pharmacy' => 'Farmacia',
            'clinic' => 'Clínica/Sanatorio',
            'retail' => 'Tienda/Retail',
            'kiosco' => 'Kiosco/Almacén',
            'distribuidora' => 'Distribuidora/Mayorista',
            'restaurant' => 'Restaurante/Bar',
            'cafe' => 'Cafetería',
            'hotel' => 'Hotel/Alojamiento',
            'gym' => 'Gimnasio/Fitness',
            'beauty' => 'Belleza/Estética',
            'automotive' => 'Taller Mecánico/Automotriz',
            'services' => 'Servicios Profesionales',
            'logistics' => 'Logística/Transporte',
            'education' => 'Educación/Cursos',
            'realestate' => 'Inmobiliaria',
            'technology' => 'Tecnología/Software',
            'custom' => 'Otro/Personalizado',
            default => 'General',
        };
    }
}
