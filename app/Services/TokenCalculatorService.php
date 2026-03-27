<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Token Calculator Service
 *
 * Servicio para calcular tokens usados en las consultas a la IA.
 * Estima tokens basado en el modelo y extrae tokens reales de la respuesta.
 *
 * @package App\Services
 */
class TokenCalculatorService
{
    /**
     * Tokens aproximados por palabra (para estimación).
     *
     * @var float
     */
    protected const TOKENS_PER_WORD = 0.75;

    /**
     * Tokens aproximados por carácter (para texto corto).
     *
     * @var float
     */
    protected const TOKENS_PER_CHAR = 0.25;

    /**
     * Estimar tokens de un texto basado en el modelo.
     *
     * @param string $text
     * @param string $model
     * @return int
     */
    public function estimateTokens(string $text, string $model = 'deepseek-chat'): int
    {
        if (empty($text)) {
            return 0;
        }

        $wordCount = str_word_count($text);
        $charCount = strlen($text);

        // Para textos cortos, usar caracteres
        if ($charCount < 100) {
            return (int) ceil($charCount * self::TOKENS_PER_CHAR);
        }

        // Para textos largos, usar palabras
        $estimated = (int) ceil($wordCount * self::TOKENS_PER_WORD);

        // Ajustar según el modelo
        return $this->adjustForModel($estimated, $model);
    }

    /**
     * Extraer tokens reales desde la respuesta de la API.
     *
     * @param array|object $apiResponse
     * @return int
     */
    public function calculateFromApiResponse($apiResponse): int
    {
        // Si es un objeto, convertir a array
        if (is_object($apiResponse)) {
            $apiResponse = (array) $apiResponse;
        }

        // Si no es array, retornar 0
        if (!is_array($apiResponse)) {
            return 0;
        }

        // Buscar en diferentes estructuras de respuesta

        // Prism Library format - puede ser objeto Usage
        if (isset($apiResponse['usage'])) {
            $usage = $apiResponse['usage'];
            if (is_object($usage)) {
                // Es un objeto Usage de Prism
                if (isset($usage->totalTokens)) {
                    return (int) $usage->totalTokens;
                }
                if (isset($usage->total_tokens)) {
                    return (int) $usage->total_tokens;
                }
                // Intentar convertir a array
                $usageArray = (array) $usage;
                if (isset($usageArray['totalTokens'])) {
                    return (int) $usageArray['totalTokens'];
                }
            }
            // Es un array
            if (isset($usage['totalTokens'])) {
                return (int) $usage['totalTokens'];
            }
            if (isset($usage['total_tokens'])) {
                return (int) $usage['total_tokens'];
            }
            if (isset($usage['input_tokens']) && isset($usage['output_tokens'])) {
                return (int) $usage['input_tokens'] + (int) $usage['output_tokens'];
            }
        }

        // OpenAI format
        if (isset($apiResponse['usage']['total_tokens'])) {
            return (int) $apiResponse['usage']['total_tokens'];
        }

        // Anthropic format
        if (isset($apiResponse['usage']['input_tokens']) && isset($apiResponse['usage']['output_tokens'])) {
            return (int) $apiResponse['usage']['input_tokens'] + (int) $apiResponse['usage']['output_tokens'];
        }

        // Si no hay info de tokens, estimar desde el contenido
        if (isset($apiResponse['content'])) {
            return $this->estimateTokens($apiResponse['content']);
        }

        // Último recurso: estimar desde choices
        if (isset($apiResponse['choices'][0]['message']['content'])) {
            return $this->estimateTokens($apiResponse['choices'][0]['message']['content']);
        }

        return 0;
    }

    /**
     * Obtener breakdown de tokens (prompt + completion).
     *
     * @param array|object $apiResponse
     * @return array{prompt: int, completion: int, total: int}
     */
    public function getTokenBreakdown($apiResponse): array
    {
        // Si es un objeto, convertir a array
        if (is_object($apiResponse)) {
            $apiResponse = (array) $apiResponse;
        }

        // Si no es array, retornar默认值
        if (!is_array($apiResponse)) {
            return ['prompt' => 0, 'completion' => 0, 'total' => 0];
        }

        $promptTokens = 0;
        $completionTokens = 0;

        // Prism Library format - puede ser objeto Usage
        if (isset($apiResponse['usage'])) {
            $usage = $apiResponse['usage'];
            if (is_object($usage)) {
                // Es un objeto Usage de Prism
                if (isset($usage->promptTokens)) {
                    $promptTokens = (int) $usage->promptTokens;
                }
                if (isset($usage->completionTokens)) {
                    $completionTokens = (int) $usage->completionTokens;
                }
            } elseif (is_array($usage)) {
                // Es un array
                $promptTokens = (int) ($usage['promptTokens'] ?? $usage['prompt_tokens'] ?? 0);
                $completionTokens = (int) ($usage['completionTokens'] ?? $usage['completion_tokens'] ?? 0);
            }
        }

        return [
            'prompt' => $promptTokens,
            'completion' => $completionTokens,
            'total' => $promptTokens + $completionTokens,
        ];
    }

    /**
     * Ajustar estimación según el modelo.
     *
     * @param int $estimated
     * @param string $model
     * @return int
     */
    protected function adjustForModel(int $estimated, string $model): int
    {
        // Modelos con diferentes ratios de tokenización
        $multipliers = [
            'gpt-4' => 1.2,
            'gpt-4-turbo' => 1.1,
            'gpt-3.5-turbo' => 1.0,
            'deepseek-chat' => 1.0,
            'deepseek-coder' => 1.0,
            'claude-3' => 1.15,
            'claude-2' => 1.1,
        ];

        foreach ($multipliers as $modelPattern => $multiplier) {
            if (str_contains($model, $modelPattern)) {
                return (int) ceil($estimated * $multiplier);
            }
        }

        return $estimated;
    }

    /**
     * Calcular costo estimado en USD.
     *
     * @param int $promptTokens
     * @param int $completionTokens
     * @param string $model
     * @return float
     */
    public function estimateCost(int $promptTokens, int $completionTokens, string $model = 'deepseek-chat'): float
    {
        // Precios por millón de tokens (ejemplos, actualizar según precios reales)
        $prices = [
            'gpt-4' => ['prompt' => 0.03, 'completion' => 0.06],
            'gpt-4-turbo' => ['prompt' => 0.01, 'completion' => 0.03],
            'gpt-3.5-turbo' => ['prompt' => 0.0005, 'completion' => 0.0015],
            'deepseek-chat' => ['prompt' => 0.0001, 'completion' => 0.0002],
            'deepseek-coder' => ['prompt' => 0.0001, 'completion' => 0.0002],
            'claude-3-opus' => ['prompt' => 0.015, 'completion' => 0.075],
            'claude-3-sonnet' => ['prompt' => 0.003, 'completion' => 0.015],
        ];

        $price = $prices[$model] ?? ['prompt' => 0.001, 'completion' => 0.002];

        $promptCost = ($promptTokens / 1000000) * $price['prompt'];
        $completionCost = ($completionTokens / 1000000) * $price['completion'];

        return round($promptCost + $completionCost, 6);
    }

    /**
     * Formatar cantidad de tokens para mostrar.
     *
     * @param int $tokens
     * @return string
     */
    public static function formatTokens(int $tokens): string
    {
        if ($tokens >= 1000000) {
            return number_format($tokens / 1000000, 1) . 'M';
        }

        if ($tokens >= 1000) {
            return number_format($tokens / 1000, 1) . 'K';
        }

        return (string) $tokens;
    }
}
