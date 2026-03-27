<?php

namespace App\Services\AI;

use App\Services\AiAgentService;
use Illuminate\Support\Facades\Log;

/**
 * Error Handler Service
 *
 * Maneja errores de forma inteligente con reintentos y alternativas.
 *
 * @package App\Services\AI
 */
class ErrorHandlerService
{
    public function __construct(
        private ResultValidatorService $validator,
        private AiAgentService $aiService
    ) {}

    /**
     * Ejecutar con recuperación de errores
     *
     * @param callable $operation Operación a ejecutar
     * @param int $maxRetries Máximo de reintentos
     * @param callable|null $onRetry Callback al reintentar
     * @param callable|null $onFailure Callback al fallar
     * @return array Resultado
     */
    public function executeWithRecovery(
        callable $operation,
        int $maxRetries = 3,
        ?callable $onRetry = null,
        ?callable $onFailure = null
    ): array {
        $attempts = 0;
        $lastError = null;

        while ($attempts < $maxRetries) {
            try {
                $result = $operation();

                // Validar resultado
                $validation = $this->validator->validate($result);

                if ($validation['is_valid'] && !$validation['is_empty']) {
                    return [
                        'success' => true,
                        'data' => $result,
                        'attempts' => $attempts + 1,
                        'validation' => $validation
                    ];
                }

                // Si está vacío pero podemos reintentar
                if ($validation['should_retry'] && $attempts < $maxRetries - 1) {
                    $attempts++;

                    if ($onRetry) {
                        $adjustedParams = $onRetry($attempts, $validation);
                        if ($adjustedParams) {
                            continue;
                        }
                    }
                }

                return [
                    'success' => $validation['quality_score'] > 0.3,
                    'data' => $result,
                    'attempts' => $attempts + 1,
                    'validation' => $validation
                ];

            } catch (\Exception $e) {
                $attempts++;
                $lastError = $e;

                if ($onRetry) {
                    $shouldContinue = $onRetry($attempts, $e);
                    if ($shouldContinue === false) {
                        break;
                    }
                }

                // Exponential backoff
                if ($attempts < $maxRetries) {
                    usleep(min(1000000, 100000 * pow(2, $attempts - 1)));
                }
            }
        }

        // Todos los intentos fallaron
        if ($onFailure) {
            $fallbackResult = $onFailure($lastError);
            if ($fallbackResult) {
                return $fallbackResult;
            }
        }

        return [
            'success' => false,
            'error' => $lastError ? $lastError->getMessage() : 'Unknown error',
            'attempts' => $attempts
        ];
    }

    /**
     * Generar mensaje de error amigable
     *
     * @param \Exception $error Error ocurrido
     * @param string $toolName Nombre de la herramienta
     * @param string $userLanguage Idioma del usuario
     * @return string Mensaje amigable
     */
    public function getFriendlyErrorMessage(
        \Exception $error,
        string $toolName,
        string $userLanguage = 'es'
    ): string {
        $errorType = $this->classifyError($error);

        $messages = [
            'es' => [
                'network' => "Lo siento, estoy teniendo problemas de conexión para {$toolName}. Por favor intenta nuevamente en unos segundos.",
                'timeout' => "La consulta está tomando más tiempo del esperado. Por favor intenta con una búsqueda más específica.",
                'not_found' => "No pude encontrar esa información. ¿Podrías ser más específico?",
                'permission' => "No tengo acceso a esa información en este momento.",
                'invalid_params' => "Algo salió mal con la búsqueda. Por favor verifica los datos e intenta nuevamente.",
                'rate_limit' => "He hecho demasiadas consultas. Por favor espera unos momentos antes de intentar nuevamente.",
                'unknown' => "Lo siento, hubo un problema al procesar tu solicitud. Por favor intenta nuevamente."
            ],
            'en' => [
                'network' => "Sorry, I'm having connection issues for {$toolName}. Please try again in a few seconds.",
                'timeout' => "The query is taking longer than expected. Please try with a more specific search.",
                'not_found' => "I couldn't find that information. Could you be more specific?",
                'permission' => "I don't have access to that information right now.",
                'invalid_params' => "Something went wrong with the search. Please verify the data and try again.",
                'rate_limit' => "I've made too many queries. Please wait a moment before trying again.",
                'unknown' => "Sorry, there was a problem processing your request. Please try again."
            ]
        ];

        return $messages[$userLanguage][$errorType] ?? $messages[$userLanguage]['unknown'];
    }

    /**
     * Clasificar tipo de error
     *
     * @param \Exception $error Error a clasificar
     * @return string Tipo de error
     */
    private function classifyError(\Exception $error): string
    {
        $message = strtolower($error->getMessage());

        if (str_contains($message, 'timeout') || str_contains($message, 'timed out')) {
            return 'timeout';
        }

        if (str_contains($message, 'connection') || str_contains($message, 'network')) {
            return 'network';
        }

        if (str_contains($message, 'not found') || str_contains($message, '404')) {
            return 'not_found';
        }

        if (str_contains($message, 'permission') || str_contains($message, 'unauthorized') || str_contains($message, '403')) {
            return 'permission';
        }

        if (str_contains($message, 'rate limit') || str_contains($message, '429')) {
            return 'rate_limit';
        }

        if (str_contains($message, 'invalid') || str_contains($message, '400')) {
            return 'invalid_params';
        }

        return 'unknown';
    }

    /**
     * Generar respuesta de fallback cuando todo falla
     *
     * @param string $originalQuery Query original
     * @param array $attemptedTools Herramientas intentadas
     * @param string $userLanguage Idioma
     * @return string Respuesta de fallback
     */
    public function generateFallbackResponse(
        string $originalQuery,
        array $attemptedTools,
        string $userLanguage = 'es'
    ): string {
        $prompt = $userLanguage === 'es'
            ? "El usuario preguntó: '{$originalQuery}'. Intenté usar estas herramientas pero fallaron: " . implode(', ', $attemptedTools) . ". Genera una respuesta amable y útil que:"
            : "The user asked: '{$originalQuery}'. I tried these tools but they failed: " . implode(', ', $attemptedTools) . ". Generate a friendly and helpful response that:";

        $instructions = $userLanguage === 'es'
            ? "1. Acknowledges que no pude obtener la información específica\n2. Ofrece alternativas útiles\n3. Sugiere cómo el usuario puede obtener la información\n4. Es amable y profesional"
            : "1. Acknowledges I couldn't get the specific information\n2. Offers useful alternatives\n3. Suggests how the user can get the information\n4. Is friendly and professional";

        $result = $this->aiService->generateResponse(
            prompt: $prompt . "\n\n" . $instructions,
            systemPrompt: "Eres un asistente de servicio al cliente útil y profesional. Responde en {$userLanguage}.",
            tools: []
        );

        return $result['response'] ?? ($userLanguage === 'es'
            ? "Lo siento, no pude obtener esa información en este momento. ¿Hay algo más en lo que pueda ayudarte?"
            : "Sorry, I couldn't get that information right now. Is there anything else I can help you with?");
    }
}
