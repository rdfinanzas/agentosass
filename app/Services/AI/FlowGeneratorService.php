<?php

namespace App\Services\AI;

use App\Services\AiAgentService;
use Illuminate\Support\Facades\Log;

/**
 * Flow Generator Service - SIMPLIFICADO
 *
 * Solo genera prompts mejorados por DeepSeek.
 * No genera diagramas visuales (LogicFlow eliminado).
 */
class FlowGeneratorService
{
    private AiAgentService $aiService;

    public function __construct(AiAgentService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Genera un prompt mejorado por DeepSeek
     * Proceso en UN SOLO PASO: Mejora el prompt del usuario
     */
    public function generateImprovedPrompt(
        string $description,
        array $tools,
        string $roleType,
        string $industryType
    ): array {
        Log::info('Generando prompt mejorado con DeepSeek', [
            'description_length' => strlen($description),
            'tools_count' => count($tools),
            'role_type' => $roleType,
            'industry_type' => $industryType,
        ]);

        // Generar prompt mejorado
        $improvedPrompt = $this->improvePromptWithDeepSeek($description, $tools, $roleType, $industryType);

        Log::info('Prompt mejorado generado', [
            'original_length' => strlen($description),
            'improved_length' => strlen($improvedPrompt),
        ]);

        return [
            'prompt_original' => $description,
            'prompt_mejorado' => $improvedPrompt,
            'sugerencias' => $this->generateSuggestions($description, $tools, $roleType, $industryType),
        ];
    }

    /**
     * Genera prompt mejorado por DeepSeek
     */
    private function improvePromptWithDeepSeek(string $description, array $tools, string $roleType, string $industryType): string
    {
        $roleLabels = [
            'sales' => 'Agente de Ventas',
            'support' => 'Agente de Soporte',
            'accountant' => 'Agente de Contabilidad',
            'purchasing' => 'Agente de Compras',
            'logistics' => 'Agente de Logística',
            'general' => 'Asistente General',
        ];

        $industryLabels = [
            'pharmacy' => 'Farmacia',
            'clinic' => 'Clínica/Consultorio',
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
        ];

        $roleLabel = $roleLabels[$roleType] ?? $roleType;
        $industryLabel = $industryLabels[$industryType] ?? $industryType;

        // Herramientas disponibles
        $toolsText = empty($tools)
            ? 'Sin herramientas específicas'
            : implode(', ', $tools);

        // Prompt para mejorar el prompt
        $prompt = <<<PROMPT
Eres un experto analista de negocios especializado en {$industryLabel}. Tu tarea es MEJORAR Y DETALLAR la descripción del proceso de un {$roleLabel}.

## CONTEXTO
**Industria:** {$industryLabel}
**Rol:** {$roleLabel}
**Herramientas disponibles:** {$toolsText}

## DESCRIPCIÓN ORIGINAL DEL USUARIO
{$description}

## TU TAREA
Analiza la descripción original y crea una versión MEJORADA y MÁS DETALLADA que incluya:

1. **CLARIDAD**: Explica mejor cada paso del proceso
2. **COMPLETUD**: Agrega pasos faltantes que sean lógicos
3. **DETALLE**: Especifica qué información se necesita en cada paso
4. **DECISIONES**: Identifica puntos de decisión (¿qué pasa si...?)
5. **EXCEPCIONES**: Considera casos especiales o errores
6. **MENSAJES**: Sugiere mensajes claros y profesionales para cada paso
7. **REGLAS DE NEGOCIO**: Incluye reglas importantes del negocio (horarios, formas de pago, políticas, etc.)

## FORMATO DE RESPUESTA
Responde ÚNICAMENTE con la descripción mejorada, en formato texto plano, sin explicaciones adicionales.

Ejemplo de formato esperado:
"El proceso comienza cuando el cliente envía un mensaje. Primero, el agente detecta la intención del cliente y saluda profesionalmente. Luego, si el cliente pregunta por productos, consulta el catálogo..."

Ahora, mejora la siguiente descripción:
PROMPT;

        $response = $this->callDeepSeek($prompt);

        if (!$response['success']) {
            Log::warning('Error al mejorar prompt, usando original', [
                'error' => $response['error'] ?? '',
            ]);
            return $description; // Fallback al original
        }

        $improved = trim($response['response']);

        // Si la respuesta está vacía o muy corta, usar el original
        if (empty($improved) || strlen($improved) < strlen($description) * 0.5) {
            Log::info('La respuesta mejorada es muy corta, usando original');
            return $description;
        }

        return $improved;
    }

    /**
     * Genera sugerencias de mejora para el prompt
     */
    private function generateSuggestions(string $description, array $tools, string $roleType, string $industryType): array
    {
        $suggestions = [];

        // Analizar la descripción original
        if (strlen($description) < 200) {
            $suggestions[] = 'La descripción es muy corta. Agrega más detalles sobre el proceso.';
        }

        if (empty($tools)) {
            $suggestions[] = 'Considera activar herramientas (clientes, pedidos, productos) para enriquecer las respuestas.';
        }

        if (!str_contains(strtolower($description), 'horario') && !str_contains(strtolower($description), 'hora')) {
            $suggestions[] = 'Agrega información sobre horarios de atención y días laborables.';
        }

        if (!str_contains(strtolower($description), 'pago') && !str_contains(strtolower($description), 'forma de pago')) {
            $suggestions[] = 'Especifica los medios de pago disponibles y políticas de cobro.';
        }

        if (!str_contains(strtolower($description), 'error') && !str_contains(strtolower($description), 'problema') && !str_contains(strtolower($description), 'except')) {
            $suggestions[] = 'Considera incluir manejo de excepciones: "¿Qué pasa si no hay stock?", "¿Qué pasa si no es horario laboral?", etc.';
        }

        return $suggestions;
    }

    /**
     * Llama a DeepSeek
     */
    private function callDeepSeek(string $prompt): array
    {
        try {
            $apiKey = env('DEEPSEEK_API_KEY');
            $url = env('DEEPSEEK_URL', 'https://api.deepseek.com/v1') . '/chat/completions';

            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(90)
              ->post($url, [
                'model' => 'deepseek-chat',
                'messages' => [
                    ['role' => 'system', 'content' => 'Eres un experto en análisis de procesos y optimización de prompts. Siempre responde con el formato solicitado, sin explicaciones adicionales.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.7,
                'max_tokens' => 4000,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'response' => $data['choices'][0]['message']['content'] ?? '',
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'API Error: ' . $response->status(),
                ];
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return [
                'success' => false,
                'error' => 'Timeout: La IA tardó demasiado en responder.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
