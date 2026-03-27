<?php

namespace App\Services\AI;

use App\Models\AiAgent;
use Illuminate\Support\Facades\Log;

/**
 * Prompt Optimizer Service
 *
 * Optimiza prompts usando IA para reducir tokens, pero SIEMPRE mantiene
 * el original como backup y permite A/B testing.
 */
class PromptOptimizerService
{
    protected AiAgentService $aiAgentService;

    public function __construct(AiAgentService $aiAgentService)
    {
        $this->aiAgentService = $aiAgentService;
    }

    /**
     * Optimiza el prompt de un agente usando IA
     *
     * @param AiAgent $agent
     * @param bool $validate Si true, hace una validación adicional
     * @return array Resultado de la optimización con información para decidir
     */
    public function optimizeAgentPrompt(AiAgent $agent, bool $validate = true): array
    {
        try {
            // 1. Construir el prompt original con todas las capas
            $layerBuilder = app(PromptLayerBuilderService::class);
            $tools = $agent->tools()->get()->toArray();
            $originalPrompt = $layerBuilder->buildLayeredPrompt($agent, $tools);

            // 2. Crear el prompt de optimización (más conservador)
            $optimizationPrompt = $this->getConservativeOptimizationPrompt($originalPrompt);

            // 3. Llamar a la IA para que optimice
            $optimizedPrompt = $this->callAiForOptimization($optimizationPrompt);

            // 4. Validación opcional: verificar que no se perdió info crítica
            $validation = $validate ? $this->validateOptimization($originalPrompt, $optimizedPrompt) : null;

            // 5. Calcular estadísticas
            $originalTokens = $this->estimateTokens($originalPrompt);
            $optimizedTokens = $this->estimateTokens($optimizedPrompt);
            $reduction = $originalTokens > 0 ? (($originalTokens - $optimizedTokens) / $originalTokens) * 100 : 0;

            // 6. NO guardar automáticamente - dejar que el usuario decida
            Log::info('Prompt optimization generated', [
                'agent_id' => $agent->id,
                'original_tokens' => $originalTokens,
                'optimized_tokens' => $optimizedTokens,
                'reduction' => round($reduction, 2) . '%',
                'validation_passed' => $validation ? $validation['passed'] : null,
            ]);

            return [
                'success' => true,
                'original_prompt' => $originalPrompt,
                'optimized_prompt' => $optimizedPrompt,
                'stats' => [
                    'original_tokens' => $originalTokens,
                    'optimized_tokens' => $optimizedTokens,
                    'reduction_percent' => round($reduction, 2),
                    'saved_tokens' => $originalTokens - $optimizedTokens,
                    'estimated_cost_saved_per_1k_queries' => $this->estimateCostSavings($originalTokens, $optimizedTokens),
                ],
                'validation' => $validation,
                // ⚠️ NO guardar automáticamente - requerir confirmación del usuario
                'requires_user_approval' => true,
            ];

        } catch (\Exception $e) {
            Log::error('Error optimizing prompt', [
                'agent_id' => $agent->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Guarda el prompt optimizado (solo después de aprobación del usuario)
     */
    public function approveOptimizedPrompt(AiAgent $agent, string $optimizedPrompt, array $metadata): bool
    {
        try {
            $agent->update([
                'optimized_system_prompt' => $optimizedPrompt,
                'prompt_optimization_metadata' => array_merge($metadata, [
                    'approved_at' => now()->toIso8601String(),
                    'approved_by' => auth()->id(),
                ]),
            ]);

            Log::info('Prompt optimization approved and saved', [
                'agent_id' => $agent->id,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Error saving optimized prompt', [
                'agent_id' => $agent->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Prompt más CONSERVADOR para la optimización
     * Enfatiza mantener toda la funcionalidad importante
     */
    protected function getConservativeOptimizationPrompt(string $fullPrompt): string
    {
        return <<<'PROMPT'
Tu tarea es OPTIMIZAR el siguiente prompt de sistema para un asistente virtual de IA.

## INSTRUCCIONES CRÍTICAS (prioridad absoluta)

1. **NO ELIMINAR** ninguna instrucción de seguridad o ética
2. **MANTENER** la personalidad y tono del rol definido
3. **PRESERVAR** todas las instrucciones específicas del negocio
4. **NO CAMBIAR** el significado de ninguna instrucción

## Qué PUEDES hacer

1. Eliminar redundancias obvias (misma instrucción repetida 2+ veces)
2. Resumir explicaciones largas sin perder el mensaje
3. Combinar instrucciones similares en una sola más concisa
4. Quitar formuleos innecesarios ("recuerda siempre", "ten en cuenta que", etc.)
5. Usar formato más compacto (listas en lugar de párrafos)

## Qué NO PODES hacer

1. Eliminar restricciones de seguridad
2. Cambiar la personalidad del rol
3. Quitar instrucciones específicas del negocio
4. Simplificar en exceso que pierda claridad
5. Cambiar el orden lógico de las instrucciones

## OBJETIVO
Reducir tokens un 20-40% MANTENIENDO 100% de la funcionalidad.

## PROMPT ORIGINAL A OPTIMIZAR
---

{$fullPrompt}

---

## PROMPT OPTIMIZADO:
PROMPT;
    }

    /**
     * Valida que la optimización no haya perdido información crítica
     */
    protected function validateOptimization(string $original, string $optimized): array
    {
        $checks = [
            'has_safety' => $this->hasKeywords($original, ['seguridad', 'protección', 'NO revelas', 'ética']),
            'optimized_has_safety' => $this->hasKeywords($optimized, ['seguridad', 'protección', 'NO revelas', 'ética']),
            'has_role' => $this->hasKeywords($original, ['TU ROL', 'Rol:', 'Eres un']),
            'optimized_has_role' => $this->hasKeywords($optimized, ['TU ROL', 'Rol:', 'Eres un']),
            'has_tools' => $this->hasKeywords($original, ['herramientas', 'HERRAMIENTAS', 'tools']),
            'optimized_has_tools' => $this->hasKeywords($optimized, ['herramientas', 'HERRAMIENTAS', 'tools']),
        ];

        $passed = true;
        $warnings = [];

        // Validar que se mantengan las restricciones de seguridad
        if ($checks['has_safety'] && !$checks['optimized_has_safety']) {
            $passed = false;
            $warnings[] = '⚠️ Se eliminaron instrucciones de seguridad';
        }

        // Validar que se mantenga el rol
        if ($checks['has_role'] && !$checks['optimized_has_role']) {
            $passed = false;
            $warnings[] = '⚠️ Se eliminó la definición del rol';
        }

        // Validar que se mantengan las herramientas
        if ($checks['has_tools'] && !$checks['optimized_has_tools']) {
            $warnings[] = 'ℹ️ No se mencionan las herramientas (puede ser intencional)';
        }

        return [
            'passed' => $passed,
            'warnings' => $warnings,
            'checks' => $checks,
        ];
    }

    /**
     * Verifica si existen palabras clave en un texto
     */
    protected function hasKeywords(string $text, array $keywords): bool
    {
        $lowerText = strtolower($text);
        foreach ($keywords as $keyword) {
            if (strpos($lowerText, strtolower($keyword)) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Llama a la IA para que optimice el prompt
     */
    protected function callAiForOptimization(string $prompt): string
    {
        $response = $this->aiAgentService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en prompt engineering especializado en optimización conservadora de prompts.',
            vendorId: 0,
            useTools: false,
        );

        // Limpiar el resultado (quitar markdown codes si existen)
        $result = $response['message'] ?? $prompt;
        $result = preg_replace('/```(?:markdown)?\n?/', '', $result);
        return trim($result);
    }

    /**
     * Estima la cantidad de tokens de un texto
     */
    protected function estimateTokens(string $text): int
    {
        return (int) ceil(mb_strlen($text) / 3.5);
    }

    /**
     * Estima el ahorro de costo por 1000 consultas
     */
    protected function estimateCostSavings(int $originalTokens, int $optimizedTokens): float
    {
        // DeepSeek: ~$0.14 por millón de tokens de input
        $tokensPerQuery = $originalTokens + 100; // +100 tokens de respuesta estimados
        $optimizedTokensPerQuery = $optimizedTokens + 100;

        $costPer1000Original = ($tokensPerQuery * 0.14 / 1000000) * 1000;
        $costPer1000Optimized = ($optimizedTokensPerQuery * 0.14 / 1000000) * 1000;

        return round(($costPer1000Original - $costPer1000Optimized) * 100) / 100;
    }

    /**
     * Obtiene el prompt efectivo para usar en conversaciones
     * Permite elegir entre original y optimizado
     */
    public function getEffectivePrompt(AiAgent $agent, bool $useOptimized = true): string
    {
        // Si se pide explícitamente no usar optimizado, construir con capas
        if (!$useOptimized) {
            $layerBuilder = app(PromptLayerBuilderService::class);
            $tools = $agent->tools()->get()->toArray();
            return $layerBuilder->buildLayeredPrompt($agent, $tools);
        }

        // Si hay prompt optimizado, usarlo
        if (!empty($agent->optimized_system_prompt)) {
            return $agent->optimized_system_prompt;
        }

        // Fallback: construir con capas
        $layerBuilder = app(PromptLayerBuilderService::class);
        $tools = $agent->tools()->get()->toArray();
        return $layerBuilder->buildLayeredPrompt($agent, $tools);
    }

    /**
     * Verifica si el prompt necesita re-optimizarse
     */
    public function needsReoptimization(AiAgent $agent): bool
    {
        if (empty($agent->optimized_system_prompt)) {
            return true;
        }

        $metadata = $agent->prompt_optimization_metadata;
        if (!empty($metadata['optimized_at'])) {
            $optimizedAt = now()->parse($metadata['optimized_at']);
            if ($optimizedAt->diffInDays(now()) > 30) {
                return true;
            }
        }

        return false;
    }
}
