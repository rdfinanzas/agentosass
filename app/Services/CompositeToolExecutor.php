<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiAgentTool;
use Illuminate\Support\Facades\Log;

/**
 * Composite Tool Executor
 *
 * Ejecuta herramientas compuestas que consisten en múltiples tools en secuencia.
 * Permite pasar resultados de una herramienta a la siguiente.
 *
 * @package App\Services
 */
class CompositeToolExecutor
{
    protected IndustryToolService $toolService;

    public function __construct(IndustryToolService $toolService)
    {
        $this->toolService = $toolService;
    }

    /**
     * Ejecuta una herramienta compuesta
     *
     * @param AiAgentTool $tool La herramienta compuesta configurada
     * @param array $parameters Parámetros de entrada del usuario
     * @param int $vendorId ID del vendor
     * @param AiAgent $agent El agente IA
     * @return array Resultados combinados de todos los pasos
     */
    public function execute(AiAgentTool $tool, array $parameters, int $vendorId, AiAgent $agent): array
    {
        $config = $tool->external_api_config ?? [];

        // Validar que existan los steps configurados
        if (empty($config['steps']) || !is_array($config['steps'])) {
            return [
                'success' => false,
                'error' => 'Composite tool configuration missing steps',
            ];
        }

        $steps = $config['steps'];
        $stepResults = [];
        $context = array_merge([], $parameters); // Contexto inicial con los parámetros de entrada

        foreach ($steps as $index => $step) {
            $stepNumber = $step['step'] ?? ($index + 1);
            $toolId = $step['tool_id'] ?? null;
            $stepParameters = $step['parameters'] ?? [];
            $saveAs = $step['save_as'] ?? null;
            $continueOnError = $step['continue_on_error'] ?? false;

            if (!$toolId) {
                Log::warning('Composite tool step missing tool_id', [
                    'composite_tool_id' => $tool->id,
                    'step' => $stepNumber,
                ]);

                if (!$continueOnError) {
                    return [
                        'success' => false,
                        'error' => "Step {$stepNumber}: Missing tool_id",
                        'completed_steps' => $stepResults,
                    ];
                }
                continue;
            }

            // Buscar la herramienta a ejecutar
            $stepTool = AiAgentTool::where('uid', $toolId)
                ->orWhere('_id', $toolId)
                ->active()
                ->first();

            if (!$stepTool) {
                Log::warning('Composite tool step tool not found', [
                    'composite_tool_id' => $tool->id,
                    'step' => $stepNumber,
                    'tool_id' => $toolId,
                ]);

                if (!$continueOnError) {
                    return [
                        'success' => false,
                        'error' => "Step {$stepNumber}: Tool not found (ID: {$toolId})",
                        'completed_steps' => $stepResults,
                    ];
                }
                continue;
            }

            // Resolver parámetros del paso (reemplazar variables)
            $resolvedParameters = $this->resolveParameters($stepParameters, $context);

            try {
                // Ejecutar la herramienta del paso
                $stepResult = $this->toolService->executeTool($stepTool, $resolvedParameters, $vendorId, $agent);

                $stepResultKey = "step_{$stepNumber}";

                if (!$stepResult['success']) {
                    Log::warning('Composite tool step execution failed', [
                        'composite_tool_id' => $tool->id,
                        'step' => $stepNumber,
                        'tool_id' => $toolId,
                        'error' => $stepResult['error'] ?? 'Unknown error',
                    ]);

                    $stepResults[$stepResultKey] = [
                        'step' => $stepNumber,
                        'tool_id' => $toolId,
                        'tool_name' => $stepTool->name,
                        'success' => false,
                        'error' => $stepResult['error'] ?? 'Unknown error',
                    ];

                    if (!$continueOnError) {
                        return [
                            'success' => false,
                            'error' => "Step {$stepNumber} failed: " . ($stepResult['error'] ?? 'Unknown error'),
                            'completed_steps' => $stepResults,
                            'failed_step' => $stepResultKey,
                        ];
                    }
                } else {
                    // Guardar resultado del paso
                    $stepResults[$stepResultKey] = [
                        'step' => $stepNumber,
                        'tool_id' => $toolId,
                        'tool_name' => $stepTool->name,
                        'success' => true,
                        'data' => $stepResult['data'] ?? [],
                    ];

                    // Guardar resultado en el contexto si se especificó save_as
                    if ($saveAs) {
                        $context[$saveAs] = $stepResult['data'] ?? [];

                        // También guardar como array con índice numérico para acceso fácil
                        if (!isset($context['__step_results'])) {
                            $context['__step_results'] = [];
                        }
                        $context['__step_results'][$stepResultKey] = $stepResult['data'] ?? [];
                    }

                    // Siempre guardar en __step_results para referencia
                    if (!isset($context['__step_results'])) {
                        $context['__step_results'] = [];
                    }
                    $context['__step_results'][$stepResultKey] = $stepResult['data'] ?? [];
                }

            } catch (\Exception $e) {
                Log::error('Composite tool step execution exception', [
                    'composite_tool_id' => $tool->id,
                    'step' => $stepNumber,
                    'tool_id' => $toolId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                $stepResults[$stepResultKey] = [
                    'step' => $stepNumber,
                    'tool_id' => $toolId,
                    'tool_name' => $stepTool->name,
                    'success' => false,
                    'error' => $e->getMessage(),
                ];

                if (!$continueOnError) {
                    return [
                        'success' => false,
                        'error' => "Step {$stepNumber} exception: " . $e->getMessage(),
                        'completed_steps' => $stepResults,
                        'failed_step' => $stepResultKey,
                    ];
                }
            }
        }

        // Aplicar formato de salida si está configurado
        $outputFormat = $config['output_format'] ?? [];

        if (!empty($outputFormat)) {
            $formattedOutput = $this->formatOutput($outputFormat, $context);

            return [
                'success' => true,
                'data' => $formattedOutput,
                'steps' => $stepResults,
                'source' => 'composite_tool',
            ];
        }

        return [
            'success' => true,
            'data' => $context,
            'steps' => $stepResults,
            'source' => 'composite_tool',
        ];
    }

    /**
     * Resuelve los parámetros de un paso reemplazando variables
     *
     * Las variables pueden ser:
     * - {{input.param}}: Parámetro original del usuario
     * - {{variable}}: Variable del contexto
     * - {{variable.field}}: Campo de una variable anidada
     * - {{step_X.data}}: Resultado de un paso específico
     *
     * @param array $parameters Parámetros con placeholders
     * @param array $context Contexto con valores disponibles
     * @return array Parámetros resueltos
     */
    protected function resolveParameters(array $parameters, array $context): array
    {
        $resolved = [];

        foreach ($parameters as $key => $value) {
            if (is_string($value)) {
                $resolved[$key] = $this->resolveVariable($value, $context);
            } elseif (is_array($value)) {
                $resolved[$key] = $this->resolveParameters($value, $context);
            } else {
                $resolved[$key] = $value;
            }
        }

        return $resolved;
    }

    /**
     * Resuelve una variable reemplazando placeholders con valores del contexto
     *
     * @param string $value Valor con placeholders
     * @param array $context Contexto con valores
     * @return mixed Valor resuelto
     */
    protected function resolveVariable(string $value, array $context)
    {
        // Patrones de variables:
        // {{input.param}} -> Parámetro original
        // {{variable}} -> Variable del contexto
        // {{step_X.data}} -> Resultado de un paso
        // {{variable.field}} -> Campo de variable anidada

        // Primero reemplazar {{input.param}} si existe
        $value = preg_replace_callback('/\{\{input\.(\w+)\}\}/', function ($matches) use ($context) {
            $paramKey = $matches[1];
            return $context[$paramKey] ?? $matches[0];
        }, $value);

        // Reemplazar {{step_X}} o {{step_X.data}}
        $value = preg_replace_callback('/\{\{step_(\d+)(?:\.(\w+))?\}\}/', function ($matches) use ($context) {
            $stepNum = $matches[1];
            $field = $matches[2] ?? null;

            $stepKey = "step_{$stepNum}";

            if (isset($context['__step_results'][$stepKey])) {
                $stepData = $context['__step_results'][$stepKey];

                if ($field && is_array($stepData)) {
                    return $stepData[$field] ?? $matches[0];
                }

                return is_array($stepData) ? json_encode($stepData) : $stepData;
            }

            return $matches[0];
        }, $value);

        // Reemplazar variables del contexto {{variable}} o {{variable.field}}
        $value = preg_replace_callback('/\{\{(\w+)(?:\.([^}]+))?\}\}/', function ($matches) use ($context) {
            $varName = $matches[1];
            $fieldPath = $matches[2] ?? null;

            if (!isset($context[$varName])) {
                return $matches[0];
            }

            $varValue = $context[$varName];

            if ($fieldPath && is_array($varValue)) {
                // Acceder a campo anidado usando notación de puntos
                return $this->getNestedValue($varValue, $fieldPath);
            }

            return is_array($varValue) ? json_encode($varValue) : $varValue;
        }, $value);

        return $value;
    }

    /**
     * Obtiene un valor anidado usando notación de puntos
     */
    protected function getNestedValue(array $data, string $path)
    {
        $keys = explode('.', $path);
        $value = $data;

        foreach ($keys as $key) {
            if (!is_array($value) || !isset($value[$key])) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }

    /**
     * Formatea la salida según el schema configurado
     */
    protected function formatOutput(array $outputFormat, array $context): array
    {
        $formatted = [];

        foreach ($outputFormat as $outputKey => $outputValue) {
            if (is_string($outputValue) && str_starts_with($outputValue, '{{') && str_ends_with($outputValue, '}}')) {
                // Es una referencia a una variable
                $variableReference = substr($outputValue, 2, -2);
                $formatted[$outputKey] = $this->resolveVariable($outputValue, $context);
            } elseif (is_array($outputValue)) {
                // Formato anidado
                $formatted[$outputKey] = $this->formatOutput($outputValue, $context);
            } else {
                // Valor literal
                $formatted[$outputKey] = $outputValue;
            }
        }

        return $formatted;
    }
}
