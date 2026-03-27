<?php

namespace App\Services\AI;

use App\Services\AiAgentService;
use App\Services\IndustryToolService;
use Illuminate\Support\Facades\Log;

/**
 * ReAct Agent Service
 *
 * Implementa el patrón ReAct (Reasoning + Acting)
 * para que el agente piense antes de actuar.
 *
 * El patrón ReAct obliga al modelo a seguir un bucle de pensamiento explícito:
 * 1. Thought: El agente analiza qué hacer
 * 2. Action: Ejecuta una herramienta
 * 3. Observation: Analiza el resultado
 * 4. Final Answer: Responde al usuario
 *
 * Esto aumenta drásticamente la precisión del agente.
 *
 * @package App\Services\AI
 */
class ReActAgentService
{
    /**
     * Constructor
     */
    public function __construct(
        private AiAgentService $aiService,
        private IndustryToolService $toolService
    ) {}

    /**
     * Ejecutar usando el patrón ReAct
     *
     * Flujo completo:
     * 1. THOUGHT - Pedir al modelo que razone
     * 2. ACTION - Ejecutar herramienta si es necesario
     * 3. OBSERVATION - Analizar el resultado
     * 4. Iterar o responder
     *
     * @param string $userMessage Mensaje del usuario
     * @param string $systemPrompt Prompt del sistema
     * @param array $tools Herramientas disponibles (Prism Tools)
     * @param string $vendorId ID del vendor
     * @param int|null $agentId ID del agente
     * @param array $conversationHistory Historial de conversación
     * @return array Respuesta con pasos de razonamiento
     */
    public function executeWithReAct(
        string $userMessage,
        string $systemPrompt,
        array $tools,
        string $vendorId,
        ?int $agentId = null,
        array $conversationHistory = []
    ): array {
        $maxSteps = 5;
        $steps = [];
        $allToolResults = [];

        // Paso 0: Análisis inicial si hay historial
        if (!empty($conversationHistory)) {
            $contextSummary = $this->summarizeConversationContext($conversationHistory);
            Log::info('ReAct: Contexto de conversación', ['context' => $contextSummary]);
        }

        for ($step = 0; $step < $maxSteps; $step++) {
            // Paso 1: THOUGHT - Pedir al modelo que razone
            $thought = $this->generateThought(
                userMessage: $userMessage,
                previousSteps: $steps,
                systemPrompt: $systemPrompt,
                availableTools: $tools,
                conversationHistory: $conversationHistory
            );

            $steps[] = [
                'step' => $step + 1,
                'phase' => 'thought',
                'content' => $thought,
            ];

            Log::info('ReAct: Thought generado', [
                'step' => $step + 1,
                'thought_preview' => substr($thought, 0, 200),
            ]);

            // Analizar el thought para determinar acción
            $decision = $this->parseThoughtForAction($thought);

            if ($decision['should_respond']) {
                // El modelo está listo para responder
                Log::info('ReAct: Listo para responder directamente');

                $finalResponse = $this->generateFinalResponse(
                    userMessage: $userMessage,
                    thoughts: $steps,
                    systemPrompt: $systemPrompt,
                    conversationHistory: $conversationHistory
                );

                return [
                    'response' => $finalResponse,
                    'steps' => $steps,
                    'total_steps' => count($steps),
                    'tool_results' => $allToolResults,
                    'reasoning_complete' => true,
                ];
            }

            // Paso 2: ACTION - Ejecutar herramienta
            if (!empty($decision['tool_to_execute'])) {
                Log::info('ReAct: Ejecutando herramienta', [
                    'tool' => $decision['tool_to_execute']['name'],
                    'parameters' => $decision['tool_to_execute']['parameters'],
                ]);

                $toolResult = $this->executeAction(
                    toolName: $decision['tool_to_execute']['name'],
                    parameters: $decision['tool_to_execute']['parameters'],
                    agentId: $agentId,
                    vendorId: $vendorId
                );

                $allToolResults[] = $toolResult;

                $steps[] = [
                    'step' => $step + 1,
                    'phase' => 'action',
                    'tool' => $decision['tool_to_execute']['name'],
                    'parameters' => $decision['tool_to_execute']['parameters'],
                    'result_summary' => $this->summarizeToolResult($toolResult),
                ];

                // Paso 3: OBSERVATION - Analizar resultado
                $observation = $this->generateObservation(
                    thought: $thought,
                    toolResult: $toolResult,
                    toolName: $decision['tool_to_execute']['name']
                );

                $steps[] = [
                    'step' => $step + 1,
                    'phase' => 'observation',
                    'content' => $observation,
                    'tool_result_summary' => $this->summarizeToolResult($toolResult),
                ];

                Log::info('ReAct: Observation completada', [
                    'tool_success' => $toolResult['success'] ?? false,
                    'observation' => substr($observation, 0, 200),
                ]);
            }
        }

        // Si llegamos al máximo de pasos, usar generateResponseWithToolLoop como fallback
        Log::warning('ReAct: Máximo de pasos alcanzado, usando fallback');

        return $this->aiService->generateResponseWithToolLoop(
            prompt: $userMessage,
            systemPrompt: $systemPrompt,
            tools: $tools,
            vendorId: $vendorId,
            initialMessages: $conversationHistory,
            agentId: $agentId
        );
    }

    /**
     * Generar pensamiento del agente
     *
     * @param string $userMessage Mensaje del usuario
     * @param array $previousSteps Pasos anteriores
     * @param string $systemPrompt Prompt del sistema
     * @param array $tools Herramientas disponibles
     * @param array $conversationHistory Historial de conversación
     * @return string Pensamiento generado
     */
    private function generateThought(
        string $userMessage,
        array $previousSteps,
        string $systemPrompt,
        array $tools,
        array $conversationHistory
    ): string {
        // Construir contexto de pasos anteriores
        $previousThoughts = '';
        if (!empty($previousSteps)) {
            foreach ($previousSteps as $stepData) {
                if ($stepData['phase'] === 'thought') {
                    $previousThoughts .= "\nPensamiento: " . $stepData['content'];
                } elseif ($stepData['phase'] === 'observation') {
                    $previousThoughts .= "\nObservación: " . ($stepData['tool_result_summary'] ?? $stepData['content']);
                }
            }
        }

        // Construir lista de herramientas
        $toolsList = '';
        foreach ($tools as $tool) {
            $toolName = is_object($tool) ? $tool->name() : $tool['name'] ?? 'unknown';
            $toolDesc = is_object($tool) ? $tool->description() : ($tool['description'] ?? '');
            $toolsList .= "- {$toolName}: {$toolDesc}\n";
        }

        // Construir contexto de historial
        $historyContext = '';
        if (!empty($conversationHistory)) {
            $lastMessages = array_slice($conversationHistory, -3);
            foreach ($lastMessages as $msg) {
                $role = $msg['role'] ?? 'user';
                $content = substr($msg['content'] ?? '', 0, 100);
                $historyContext .= "\n{$role}: {$content}...";
            }
        }

        $prompt = <<<PROMPT
Analiza el siguiente mensaje del usuario y decide qué hacer.

Mensaje del usuario: "{$userMessage}"
{$historyContext}
{$previousThoughts}

Herramientas disponibles:
{$toolsList}

TU TAREA:
1. Analiza qué quiere el usuario
2. Determina si necesitas información adicional (ejecutar una herramienta)
3. Si TIENES suficiente información, responde "READY_TO_RESPOND"
4. Si NECESITAS información, indica qué herramienta usar y con qué parámetros

Responde en este formato EXACTO:
```
ANÁLISIS: [tu análisis del mensaje]
INFORMACIÓN_DISPONIBLE: [qué información ya tienes]
INFORMACIÓN_FALTANTE: [qué información te falta]
ACCIÓN: READY_TO_RESPOND | USE_TOOL:[nombre_tool]
PARÁMETROS: [solo si usas tool, en JSON válido]
```

EJEMPLOS:

Ejemplo 1 - Respuesta directa:
Usuario: "hola, como estas?"
ANÁLISIS: El usuario está saludando
INFORMACIÓN_DISPONIBLE: Es un saludo simple
INFORMACIÓN_FALTANTE: Ninguna
ACCIÓN: READY_TO_RESPOND

Ejemplo 2 - Usar herramienta:
Usuario: "que precio tenes el arroz?"
ANÁLISIS: El usuario quiere saber el precio del arroz
INFORMACIÓN_DISPONIBLE: Nombre del producto (arroz)
INFORMACIÓN_FALTANTE: Precio actual del arroz
ACCIÓN: USE_TOOL:buscar_productos
PARÁMETROS: {"query": "arroz"}
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: $systemPrompt . "\n\nEres un agente analítico que piensa antes de actuar. Responde siempre en el formato especificado.",
            tools: [],
            vendorId: $vendorId = config('ai.default_vendor_id', 'deepseek')
        );

        return $result['response'] ?? '';
    }

    /**
     * Parsear el pensamiento para determinar la acción
     *
     * @param string $thought Pensamiento del modelo
     * @return array Decisión parseada
     */
    private function parseThoughtForAction(string $thought): array
    {
        $decision = [
            'should_respond' => false,
            'tool_to_execute' => null,
        ];

        // Buscar patrón ACCIÓN:
        if (preg_match('/ACCIÓN:\s*READY_TO_RESPOND/i', $thought)) {
            $decision['should_respond'] = true;
            return $decision;
        }

        // Buscar patrón USE_TOOL:
        if (preg_match('/ACCIÓN:\s*USE_TOOL:([a-zA-Z_]+)/i', $thought, $matches)) {
            $toolName = $matches[1];

            // Extraer parámetros
            $parameters = [];
            if (preg_match('/PARÁMETROS:\s*({[^}]+})/is', $thought, $paramMatches)) {
                $parameters = json_decode($paramMatches[1], true) ?? [];
            }

            $decision['tool_to_execute'] = [
                'name' => $toolName,
                'parameters' => $parameters,
            ];
        }

        return $decision;
    }

    /**
     * Ejecutar acción (herramienta)
     *
     * @param string $toolName Nombre de la herramienta
     * @param array $parameters Parámetros
     * @param int|null $agentId ID del agente
     * @param string $vendorId ID del vendor
     * @return array Resultado de la ejecución
     */
    private function executeAction(
        string $toolName,
        array $parameters,
        ?int $agentId,
        string $vendorId
    ): array {
        try {
            return $this->toolService->executeToolForAgent(
                toolName: $toolName,
                parameters: $parameters,
                agentId: $agentId,
                vendorId: (int) $vendorId
            );
        } catch (\Exception $e) {
            Log::error('ReAct: Error ejecutando herramienta', [
                'tool' => $toolName,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
            ];
        }
    }

    /**
     * Generar observación del resultado
     *
     * @param string $thought Pensamiento original
     * @param array $toolResult Resultado de la herramienta
     * @param string $toolName Nombre de la herramienta
     * @return string Observación generada
     */
    private function generateObservation(
        string $thought,
        array $toolResult,
        string $toolName
    ): string {
        if ($toolResult['success'] ?? false) {
            $data = $toolResult['data'] ?? [];
            $count = is_array($data) ? count($data) : 1;

            return "La herramienta {$toolName} se ejecutó correctamente. Se obtuvieron {$count} resultados.";
        }

        return "La herramienta {$toolName} falló: " . ($toolResult['error'] ?? 'Error desconocido');
    }

    /**
     * Resumir resultado de herramienta para el historial
     *
     * @param array $result Resultado de la herramienta
     * @return string Resumen
     */
    private function summarizeToolResult(array $result): string
    {
        if ($result['success'] ?? false) {
            $data = $result['data'] ?? [];

            if (is_array($data) && count($data) > 0) {
                $firstItem = $data[0];
                if (isset($firstItem['name']) && isset($firstItem['price'])) {
                    return "Se encontraron " . count($data) . " productos. Ejemplo: {$firstItem['name']} - \${$firstItem['price']}";
                }

                return "Se obtuvieron " . count($data) . " resultados exitosos.";
            }

            return "Se obtuvieron resultados exitosos.";
        }

        return "Error: " . ($result['error'] ?? 'Desconocido');
    }

    /**
     * Generar respuesta final
     *
     * @param string $userMessage Mensaje original del usuario
     * @param array $thoughts Pasos de pensamiento
     * @param string $systemPrompt Prompt del sistema
     * @param array $conversationHistory Historial de conversación
     * @return string Respuesta final
     */
    private function generateFinalResponse(
        string $userMessage,
        array $thoughts,
        string $systemPrompt,
        array $conversationHistory = []
    ): string {
        // Construir resumen del proceso de razonamiento
        $reasoningSummary = '';
        foreach ($thoughts as $step) {
            if ($step['phase'] === 'observation') {
                $reasoningSummary .= "- " . ($step['tool_result_summary'] ?? $step['content']) . "\n";
            }
        }

        $historyContext = '';
        if (!empty($conversationHistory)) {
            $lastMessages = array_slice($conversationHistory, -2);
            foreach ($lastMessages as $msg) {
                $historyContext .= $msg['role'] . ': ' . substr($msg['content'] ?? '', 0, 100) . "\n";
            }
        }

        $prompt = <<<PROMPT
Basándote en toda la información recopilada, responde al usuario de manera natural y conversacional.

Mensaje original: "{$userMessage}"

Historial reciente:
{$historyContext}

Información recopilada:
{$reasoningSummary}

Tu respuesta debe ser:
1. Natural y conversacional
2. Basada SOLO en la información recopilada
3. Útil y directa
4. En el mismo idioma del usuario
5. Sin mencionar que usaste herramientas o que hiciste análisis

Responde como si naturalmente supieras la información.
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: $systemPrompt,
            tools: [],
            vendorId: config('ai.default_vendor_id', 'deepseek')
        );

        return $result['response'] ?? '';
    }

    /**
     * Resumir contexto de conversación
     *
     * @param array $conversationHistory Historial de conversación
     * @return string Resumen del contexto
     */
    private function summarizeConversationContext(array $conversationHistory): string
    {
        if (empty($conversationHistory)) {
            return '';
        }

        $summary = [];
        foreach ($conversationHistory as $msg) {
            $role = $msg['role'] ?? 'user';
            $content = substr($msg['content'] ?? '', 0, 50);
            $summary[] = "{$role}: {$content}...";
        }

        return implode(' | ', $summary);
    }
}
