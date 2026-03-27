<?php

namespace App\Services\AI;

use App\Services\AiAgentService;
use Illuminate\Support\Facades\Log;

/**
 * Action Planner Service
 *
 * Planifica secuencias de acciones antes de ejecutarlas.
 * Ayuda al agente a pensar en múltiples pasos y optimizar el uso de herramientas.
 *
 * @package App\Services\AI
 */
class ActionPlannerService
{
    public function __construct(
        private AiAgentService $aiService,
        private AIIntentAnalyzerService $intentAnalyzer
    ) {}

    /**
     * Crear plan de acción
     *
     * @param string $userGoal Objetivo del usuario
     * @param array $availableTools Herramientas disponibles
     * @param array $conversationContext Contexto de conversación
     * @param string $industryType Tipo de industria
     * @return array Plan creado
     */
    public function createPlan(
        string $userGoal,
        array $availableTools,
        array $conversationContext,
        string $industryType
    ): array {
        // 1. Analizar intención
        $intent = $this->intentAnalyzer->detectIntention(
            message: $userGoal,
            industryType: $industryType,
            availableTools: $availableTools,
            conversationContext: $conversationContext
        );

        // 2. Si no requiere herramientas, retornar temprano
        if ($intent['response_strategy'] === 'direct') {
            return [
                'requires_tools' => false,
                'intent' => $intent,
                'plan' => []
            ];
        }

        // 3. Crear plan usando IA
        $plan = $this->generatePlan(
            userGoal: $userGoal,
            intent: $intent,
            availableTools: $availableTools,
            context: $conversationContext
        );

        return [
            'requires_tools' => true,
            'intent' => $intent,
            'plan' => $plan,
            'estimated_steps' => count($plan['steps'] ?? [])
        ];
    }

    /**
     * Ejecutar plan
     *
     * @param array $plan Plan a ejecutar
     * @param callable $toolExecutor Función para ejecutar herramientas
     * @param int $maxSteps Máximo de pasos
     * @return array Resultados de la ejecución
     */
    public function executePlan(
        array $plan,
        callable $toolExecutor,
        int $maxSteps = 5
    ): array {
        $results = [];
        $stepResults = [];

        foreach ($plan['steps'] as $index => $step) {
            if ($index >= $maxSteps) {
                break;
            }

            // Verificar dependencias
            if (!empty($step['depends_on'])) {
                $dependenciesMet = true;
                foreach ($step['depends_on'] as $dep) {
                    if (!isset($stepResults[$dep]) || !$stepResults[$dep]['success']) {
                        $dependenciesMet = false;
                        break;
                    }
                }
                if (!$dependenciesMet) {
                    continue;
                }
            }

            // Ejecutar herramienta
            try {
                $result = $toolExecutor(
                    $step['tool'],
                    $step['parameters']
                );

                $stepResults[$index] = [
                    'success' => $result['success'] ?? false,
                    'data' => $result['data'] ?? null,
                    'error' => $result['error'] ?? null
                ];

                $results[] = [
                    'step' => $step,
                    'result' => $stepResults[$index]
                ];

            } catch (\Exception $e) {
                $stepResults[$index] = [
                    'success' => false,
                    'error' => $e->getMessage()
                ];
            }
        }

        return [
            'results' => $results,
            'completed_steps' => count(array_filter($stepResults, fn($r) => $r['success'] ?? false)),
            'total_steps' => count($plan['steps']),
            'all_successful' => count(array_filter($stepResults, fn($r) => !($r['success'] ?? false))) === 0
        ];
    }

    /**
     * Generar plan con IA
     *
     * @param string $userGoal Objetivo
     * @param array $intent Intención detectada
     * @param array $availableTools Herramientas
     * @param array $context Contexto
     * @return array Plan generado
     */
    private function generatePlan(
        string $userGoal,
        array $intent,
        array $availableTools,
        array $context
    ): array {
        $toolsInfo = collect($availableTools)->map(fn($t) => [
            'name' => is_object($t) ? $t->name() : ($t['name'] ?? 'unknown'),
            'description' => is_object($t) ? $t->description() : ($t['description'] ?? ''),
            'parameters' => []
        ])->toArray();

        $prompt = <<<PROMPT
Crea un plan de acción eficiente para cumplir el objetivo del usuario.

Objetivo: "{$userGoal}"

Intención detectada:
```json
{$this->formatJson($intent)}
```

Herramientas disponibles:
```json
{$this->formatJson($toolsInfo)}
```

Crea un plan eficiente que:
1. Minimice el número de llamadas a herramientas
2. Combine información cuando sea posible
3. Maneje errores de forma inteligente
4. Retorne información útil al usuario

Responde en JSON:
{
    "approach": "sequential|parallel",
    "steps": [
        {
            "step": 1,
            "tool": "nombre_herramienta",
            "purpose": "por qué se necesita este paso",
            "parameters": {"param": "valor"},
            "depends_on": [],
            "fallback": "qué hacer si falla"
        }
    ],
    "expected_outcome": "qué se espera lograr",
    "estimated_duration": "quick|medium|long"
}
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un planificador experto de acciones para IA. Responde en JSON.',
            tools: []
        );

        return json_decode($result['response'], true) ?? [
            'steps' => [],
            'approach' => 'sequential'
        ];
    }

    /**
     * Formatear datos como JSON
     *
     * @param mixed $data Datos a formatear
     * @return string JSON formateado
     */
    private function formatJson($data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
