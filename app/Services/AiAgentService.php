<?php

namespace App\Services;

use Prism\Prism\Facades\Prism;
use Prism\Prism\Facades\Tool as PrismTool;
use Prism\Prism\Enums\Provider;
use Illuminate\Support\Facades\Log;
use App\Models\AiAgent;
use App\Models\AiAgentTool;
use App\Models\AiAgentConversation;
use App\Models\AiAgentMessage;
use App\Models\Contact;

/**
 * AI Agent Service - Sistema Multi-Agente basado en Prism
 *
 * Este servicio gestiona la comunicación con LLMs a través de la librería Prism.
 * Soporta Function Calling para consultar APIs externas en tiempo real.
 *
 * @package App\Services
 */
class AiAgentService
{
    /**
     * Provider por defecto para las consultas
     *
     * @var string
     */
    protected string $defaultProvider = 'deepseek';

    /**
     * Modelo por defecto a utilizar
     *
     * @var string
     */
    protected string $defaultModel = 'deepseek-chat';

    /**
     * Configuración del provider
     *
     * @var array
     */
    protected array $providerConfig;

    /**
     * Servicio para ejecutar APIs externas
     *
     * @var \App\Services\ExternalApiService
     */
    protected ExternalApiService $externalApiService;

    /**
     * Servicio para tracking de uso de producción
     *
     * @var \App\Services\VendorProductionUsageService
     */
    protected VendorProductionUsageService $productionUsageService;

    /**
     * Servicio para ejecutar herramientas de industria
     *
     * @var \App\Services\IndustryToolService
     */
    protected IndustryToolService $industryToolService;

    /**
     * Constructor
     */
    public function __construct(
        ExternalApiService $externalApiService,
        VendorProductionUsageService $productionUsageService,
        IndustryToolService $industryToolService
    ) {
        $this->providerConfig = config("prism.providers.{$this->defaultProvider}");
        $this->externalApiService = $externalApiService;
        $this->productionUsageService = $productionUsageService;
        $this->industryToolService = $industryToolService;
    }

    /**
     * Test de conexión con DeepSeek
     *
     * Envía un mensaje simple de prueba para verificar que la conexión funciona.
     *
     * @return array Respuesta con éxito/error
     */
    public function testConnection(): array
    {
        try {
            $response = Prism::text()
                ->using($this->defaultProvider, $this->defaultModel)
                ->withPrompt('Hola. Responde únicamente con "Conexión exitosa".')
                ->asText();

            return [
                'success' => true,
                'message' => 'Conexión establecida correctamente',
                'response' => $response,
                'provider' => $this->defaultProvider,
                'model' => $this->defaultModel,
            ];
        } catch (\Exception $e) {
            Log::error('Error en testConnection de AiAgentService', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Error al conectar con DeepSeek: ' . $e->getMessage(),
                'provider' => $this->defaultProvider,
                'model' => $this->defaultModel,
            ];
        }
    }

    /**
     * Generar respuesta simple (sin streaming)
     *
     * @param string $prompt Mensaje del usuario
     * @param string|null $systemPrompt Instrucción del sistema (opcional)
     * @param array $tools Herramientas disponibles para Function Calling
     * @param string|null $vendorId ID del vendor para contexto específico
     * @param array $messages Historial de conversación para contexto
     * @return array
     */
    public function generateResponse(
        string $prompt,
        ?string $systemPrompt = null,
        array $tools = [],
        ?string $vendorId = null,
        array $messages = []
    ): array {
        Log::info('🤖 ================================================');
        Log::info('🤖 DEEPSEEK AI - generateResponse() INICIO', [
            'provider' => $this->defaultProvider,
            'model' => $this->defaultModel,
            'vendor_id' => $vendorId,
            'has_tools' => !empty($tools),
            'tools_count' => count($tools),
        ]);
        Log::info('🤖 ================================================');

        try {
            $prismBuilder = Prism::text()
                ->using($this->defaultProvider, $this->defaultModel);

            // Agregar system prompt si se proporciona
            if ($systemPrompt) {
                $prismBuilder->withSystemPrompt($systemPrompt);
                Log::info('📝 System Prompt configurado', [
                    'length' => strlen($systemPrompt),
                    'preview' => substr($systemPrompt, 0, 150) . '...',
                ]);
            }

            // Si hay historial de mensajes, convertir a Message objects y usar withMessages
            // Sino, usar withPrompt para el mensaje individual
            if (!empty($messages)) {
                $prismMessages = $this->convertToPrismMessages($messages);
                Log::info('💬 Usando historial de mensajes', [
                    'messages_count' => count($messages),
                ]);
                $prismBuilder->withMessages($prismMessages);
            } else {
                Log::info('💬 Usando prompt individual', [
                    'prompt' => substr($prompt, 0, 100),
                ]);
                $prismBuilder->withPrompt($prompt);
            }

            // Agregar herramientas si se proporcionan
            if (!empty($tools)) {
                Log::info('🔧 Herramientas configuradas para Function Calling', [
                    'tools_count' => count($tools),
                    'tools_names' => array_map(fn($t) => $t->name(), $tools),
                ]);
                $prismBuilder->withTools($tools);
            } else {
                Log::warning('⚠️ No se configuraron herramientas para esta llamada');
            }

            Log::info('🚀 Llamando a DeepSeek API...');

            $response = $prismBuilder->asText();

            Log::info('✅ Respuesta recibida de DeepSeek', [
                'finish_reason' => $response->finishReason->name,
                'has_tool_calls' => !empty($response->toolCalls),
                'tool_calls_count' => count($response->toolCalls),
                'tool_results_count' => count($response->toolResults),
                'steps_count' => $response->steps->count(),
                'response_length' => strlen($response->text),
                'response_preview' => substr($response->text, 0, 300),
            ]);

            if (!empty($response->toolCalls)) {
                Log::info('🔧 DeepSeek decidió usar herramientas:');
                foreach ($response->toolCalls as $tc) {
                    Log::info('   📌 Tool Call', [
                        'id' => $tc->id,
                        'name' => $tc->name,
                        'arguments' => $tc->arguments(),
                    ]);
                }
            }

            if (!empty($response->toolCalls)) {
                foreach ($response->toolCalls as $tc) {
                    Log::info('ToolCall detail', [
                        'id' => $tc->id,
                        'name' => $tc->name,
                    ]);
                }
            }

            if (!empty($response->toolResults)) {
                foreach ($response->toolResults as $tr) {
                    Log::info('ToolResult detail', [
                        'tool_name' => $tr->toolName,
                        'tool_call_id' => $tr->toolCallId,
                        'args' => $tr->args,
                        'has_result' => !empty($tr->result),
                    ]);
                }
            }

            Log::info('✅ ================================================');
            Log::info('✅ DEEPSEEK AI - generateResponse() COMPLETADO', [
                'response_length' => strlen($response->text),
                'tokens_used' => ($response->usage->promptTokens ?? 0) + ($response->usage->completionTokens ?? 0),
            ]);
            Log::info('✅ ================================================');

            return [
                'success' => true,
                'response' => $response->text,
                'tool_calls' => $response->toolCalls,
                'tool_results' => $response->toolResults,
                'raw_response' => $response,
                'usage' => $response->usage,
                'finish_reason' => $response->finishReason,
                'provider' => $this->defaultProvider,
                'model' => $this->defaultModel,
                'vendor_id' => $vendorId,
            ];
        } catch (\Exception $e) {
            Log::error('❌ ================================================');
            Log::error('❌ DEEPSEEK AI - generateResponse() ERROR', [
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
            ]);
            Log::error('❌ ================================================');
            Log::error('Error en generateResponse de AiAgentService', [
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
            ];
        }
    }

    /**
     * Generar respuesta con manejo automático de tool calls (multi-turno)
     *
     * Este método maneja automáticamente las múltiples llamadas necesarias
     * cuando la IA decide usar herramientas. Si hay tool_calls, hace una
     * segunda llamada con los resultados para obtener la respuesta final.
     *
     * @param string $prompt Mensaje del usuario
     * @param string|null $systemPrompt Instrucción del sistema (opcional)
     * @param array $tools Herramientas disponibles para Function Calling
     * @param string|null $vendorId ID del vendor para contexto específico
     * @param array $initialMessages Historial inicial de conversación (opcional)
     * @param int|null $agentId ID del agente para ejecutar herramientas (opcional)
     * @return array
     */
    public function generateResponseWithToolLoop(
        string $prompt,
        ?string $systemPrompt = null,
        array $tools = [],
        ?string $vendorId = null,
        array $initialMessages = [],
        ?int $agentId = null
    ): array {
        Log::info('🔄 ================================================');
        Log::info('🔄 DEEPSEEK AI - generateResponseWithToolLoop() INICIO', [
            'tools_count' => count($tools),
            'tools_names' => array_map(fn($t) => $t->name(), $tools),
            'initial_messages_count' => count($initialMessages),
            'agent_id' => $agentId,
        ]);
        Log::info('🔄 ================================================');

        try {
            $maxIterations = 5;
            $finalResponse = null;
            $allToolCalls = [];
            $allToolResults = [];
            $totalTokens = 0;
            $lastToolCalls = [];

            // Construir historial de mensajes usando objetos de Prism
            $prismMessages = [];

            // Agregar system prompt si existe
            if ($systemPrompt) {
                $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\SystemMessage($systemPrompt);
            }

            // Agregar mensajes iniciales (historial)
            foreach ($initialMessages as $msg) {
                $role = $msg['role'] ?? 'user';
                $content = $msg['content'] ?? '';

                if ($role === 'system') {
                    $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\SystemMessage($content);
                } elseif ($role === 'assistant') {
                    $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\AssistantMessage($content);
                } else {
                    $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\UserMessage($content);
                }
            }

            // Agregar el mensaje actual del usuario
            if (!empty($prompt)) {
                $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\UserMessage($prompt);
            }

            for ($iteration = 0; $iteration < $maxIterations; $iteration++) {
                Log::info('🔄 -----------------------------------------------');
                Log::info("🔄 ITERACIÓN {$iteration} de {$maxIterations}", [
                    'messages_count' => count($prismMessages),
                ]);

                // Preparar builder
                $prismBuilder = Prism::text()
                    ->using($this->defaultProvider, $this->defaultModel);

                $prismBuilder->withMessages($prismMessages);

                if (!empty($tools)) {
                    $prismBuilder->withTools($tools);
                }

                Log::info('🚀 Llamando a DeepSeek (iteración ' . ($iteration + 1) . ')...');

                // Ejecutar llamada
                try {
                    $response = $prismBuilder->asText();

                    Log::info('✅ Respuesta recibida de DeepSeek', [
                        'iteration' => $iteration + 1,
                        'finish_reason' => $response->finishReason->name,
                        'has_tool_calls' => !empty($response->toolCalls),
                        'tool_calls_count' => count($response->toolCalls),
                        'response_text' => substr($response->text ?? '', 0, 200),
                    ]);

                } catch (\Exception $e) {
                    Log::error('❌ Error en llamada a DeepSeek', [
                        'error' => $e->getMessage(),
                        'iteration' => $iteration + 1,
                    ]);
                    return [
                        'success' => false,
                        'response' => 'Lo siento, hubo un error al procesar tu solicitud. Por favor intenta nuevamente.',
                        'error' => $e->getMessage(),
                        'vendor_id' => $vendorId,
                    ];
                }

                // Acumular tokens
                if (isset($response->usage)) {
                    $totalTokens += ($response->promptTokens ?? 0) + ($response->completionTokens ?? 0);
                    Log::info('📊 Tokens acumulados: ' . $totalTokens);
                }

                // Verificar si hay tool calls
                if (!empty($response->toolCalls)) {
                    Log::info('🔧 DeepSeek decidió usar herramientas - Ejecutando...', [
                        'count' => count($response->toolCalls),
                        'tools' => array_map(fn($t) => $t->name, $response->toolCalls),
                    ]);

                    $allToolCalls = array_merge($allToolCalls, $response->toolCalls);
                    $lastToolCalls = $response->toolCalls;

                    // Agregar mensaje de assistant con tool_calls al historial
                    $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\AssistantMessage(
                        content: $response->text ?? '',
                        toolCalls: $response->toolCalls
                    );

                    // EJECUTAR HERRAMIENTAS MANUALMENTE
                    $currentToolResults = [];

                    foreach ($response->toolCalls as $toolCall) {
                        $toolName = $toolCall->name;
                        // Usar método arguments() en lugar de propiedad protegida
                        // El método ya devuelve array parseado
                        $toolArguments = $toolCall->arguments();
                        $toolCallId = $toolCall->id;

                        Log::info('🔨 Ejecutando herramienta manualmente', [
                            'tool_name' => $toolName,
                            'arguments' => $toolArguments,
                            'agent_id' => $agentId,
                            'vendor_id' => $vendorId,
                        ]);

                        try {
                            // Ejecutar la herramienta usando IndustryToolService
                            $result = $this->industryToolService->executeToolForAgent(
                                toolName: $toolName,
                                parameters: $toolArguments,
                                agentId: $agentId,
                                vendorId: (int) $vendorId
                            );

                            // Formatear resultado para la IA
                            $formattedResult = $this->formatToolResultForAI($result);

                            Log::info('🔨 Herramienta ejecutada', [
                                'tool_name' => $toolName,
                                'success' => $result['success'] ?? false,
                                'result_preview' => substr($formattedResult, 0, 200),
                            ]);

                            $currentToolResults[] = [
                                'toolCallId' => $toolCallId,
                                'toolName' => $toolName,
                                'result' => $formattedResult,
                            ];

                            $allToolResults[] = [
                                'tool' => $toolName,
                                'args' => $toolArguments,
                                'result' => $formattedResult,
                                'success' => $result['success'] ?? false,
                            ];

                        } catch (\Exception $e) {
                            Log::error('❌ Error ejecutando herramienta', [
                                'tool_name' => $toolName,
                                'error' => $e->getMessage(),
                            ]);

                            $errorResult = json_encode([
                                'error' => true,
                                'message' => "Error al ejecutar {$toolName}: " . $e->getMessage(),
                            ]);

                            $currentToolResults[] = [
                                'toolCallId' => $toolCallId,
                                'toolName' => $toolName,
                                'result' => $errorResult,
                            ];

                            $allToolResults[] = [
                                'tool' => $toolName,
                                'args' => $toolArguments,
                                'result' => $errorResult,
                                'success' => false,
                            ];
                        }
                    }

                    // Agregar ToolResultMessage al historial
                    // Convertir a array de ToolResult
                    $toolResultObjects = [];
                    foreach ($currentToolResults as $tr) {
                        $toolResultObjects[] = new \Prism\Prism\ValueObjects\ToolResult(
                            toolCallId: $tr['toolCallId'],
                            toolName: $tr['toolName'],
                            args: [],
                            result: $tr['result']
                        );
                    }

                    $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\ToolResultMessage(
                        toolResults: $toolResultObjects
                    );

                    Log::info('🔧 Herramientas ejecutadas, continuando loop para respuesta final', [
                        'results_count' => count($currentToolResults),
                    ]);

                    // Continuar el loop para obtener la respuesta final
                    continue;
                }

                // No hay tool calls - respuesta final
                Log::info('✅ DeepSeek completó la respuesta (sin tool calls)');
                $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\AssistantMessage(
                    content: $response->text ?? ''
                );
                $finalResponse = $response;
                break;
            }

            // Si después de las iteraciones no tenemos respuesta final
            if (!$finalResponse) {
                $warningMsg = 'Se alcanzó el máximo de iteraciones sin respuesta final';
                if (!empty($lastToolCalls)) {
                    $warningMsg .= '. Últimas herramientas: ' . implode(', ', array_map(fn($t) => $t->name, $lastToolCalls));
                }

                Log::warning('⚠️ ' . $warningMsg, [
                    'iterations' => $maxIterations,
                    'tool_calls_total' => count($allToolCalls),
                ]);

                $finalResponse = (object) [
                    'text' => 'Lo siento, no pude procesar tu solicitud completamente. Por favor intenta con una consulta más específica.',
                    'finishReason' => \Prism\Prism\Enums\FinishReason::Stop,
                    'usage' => null,
                ];
            }

            Log::info('🔄 ================================================');
            Log::info('🔄 DEEPSEEK AI - generateResponseWithToolLoop() COMPLETADO', [
                'iterations' => $iteration + 1,
                'total_tokens' => $totalTokens,
                'tool_calls_total' => count($allToolCalls),
                'tool_results_count' => count($allToolResults),
                'final_response_length' => strlen($finalResponse->text ?? ''),
            ]);
            Log::info('🔄 ================================================');

            return [
                'success' => true,
                'response' => $finalResponse->text ?? '',
                'tool_calls' => $allToolCalls,
                'tool_results' => $allToolResults,
                'raw_response' => $finalResponse,
                'usage' => $finalResponse->usage ?? null,
                'finish_reason' => $finalResponse->finishReason ?? \Prism\Prism\Enums\FinishReason::Stop,
                'total_tokens' => $totalTokens,
                'iterations' => $iteration + 1,
                'provider' => $this->defaultProvider,
                'model' => $this->defaultModel,
                'vendor_id' => $vendorId,
            ];
        } catch (\Exception $e) {
            Log::error('Error en generateResponseWithToolLoop de AiAgentService', [
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
            ];
        }
    }

    /**
     * Formatear resultado de herramienta para mostrar a la IA
     *
     * @param array $result Resultado de la herramienta
     * @return string JSON formateado para la IA
     */
    protected function formatToolResultForAI(array $result): string
    {
        if ($result['success'] ?? false) {
            $data = $result['data'] ?? [];

            // Si es array, formatear como JSON legible
            if (is_array($data)) {
                return json_encode([
                    'success' => true,
                    'data' => $data,
                    'count' => count($data),
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }

            return json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        }

        // Error
        return json_encode([
            'success' => false,
            'error' => $result['error'] ?? 'Error desconocido',
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Generar respuesta con Streaming (optimizado para eficiencia de memoria)
     *
     * Este método implementa streaming para respuestas más rápidas y eficientes.
     * Ideal para interfaces de chat en tiempo real.
     *
     * @param string $prompt Mensaje del usuario
     * @param string|null $systemPrompt Instrucción del sistema (opcional)
     * @param array $tools Herramientas disponibles para Function Calling
     * @param callable|null $streamCallback Callback para procesar cada chunk
     * @param string|null $vendorId ID del vendor para contexto específico
     * @return array
     */
    public function generateResponseWithStreaming(
        string $prompt,
        ?string $systemPrompt = null,
        array $tools = [],
        ?callable $streamCallback = null,
        ?string $vendorId = null
    ): array {
        try {
            $fullResponse = '';

            $prismBuilder = Prism::text()
                ->using($this->defaultProvider, $this->defaultModel);

            // Agregar system prompt si se proporciona
            if ($systemPrompt) {
                $prismBuilder->withSystemPrompt($systemPrompt);
            }

            // Agregar el prompt del usuario
            $prismBuilder->withPrompt($prompt);

            // Agregar herramientas si se proporcionan
            if (!empty($tools)) {
                $prismBuilder->withTools($tools);
            }

            // Generar respuesta con streaming
            $response = $prismBuilder->asStream(function (string $chunk) use (&$fullResponse, $streamCallback) {
                $fullResponse .= $chunk;

                // Ejecutar callback si se proporciona
                if ($streamCallback && is_callable($streamCallback)) {
                    $streamCallback($chunk, $fullResponse);
                }
            });

            return [
                'success' => true,
                'response' => $fullResponse,
                'provider' => $this->defaultProvider,
                'model' => $this->defaultModel,
                'vendor_id' => $vendorId,
                'streaming' => true,
            ];
        } catch (\Exception $e) {
            Log::error('Error en generateResponseWithStreaming de AiAgentService', [
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
            ];
        }
    }

    /**
     * Convierte arrays de mensajes a Prism Message objects
     *
     * @param array $messages Array de mensajes con formato ['role' => 'user|assistant', 'content' => '...']
     * @return array Array de Prism Message objects
     */
    protected function convertToPrismMessages(array $messages): array
    {
        $prismMessages = [];

        foreach ($messages as $message) {
            $role = $message['role'] ?? 'user';
            $content = $message['content'] ?? '';

            match ($role) {
                'user' => $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\UserMessage($content),
                'assistant' => $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\AssistantMessage($content),
                'system' => $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\SystemMessage($content),
                default => $prismMessages[] = new \Prism\Prism\ValueObjects\Messages\UserMessage($content),
            };
        }

        return $prismMessages;
    }

    /**
     * Generar respuesta con historial de conversación
     *
     * @param array $messages Historial de mensajes [['role' => 'user|assistant', 'content' => '...']]
     * @param array $tools Herramientas disponibles para Function Calling
     * @param bool $streaming Usar streaming o no
     * @param callable|null $streamCallback Callback para streaming
     * @param string|null $vendorId ID del vendor para contexto específico
     * @return array
     */
    public function generateResponseWithHistory(
        array $messages,
        array $tools = [],
        bool $streaming = false,
        ?callable $streamCallback = null,
        ?string $vendorId = null
    ): array {
        try {
            $prismBuilder = Prism::text()
                ->using($this->defaultProvider, $this->defaultModel);

            // Procesar historial de mensajes
            foreach ($messages as $message) {
                if (isset($message['role']) && isset($message['content'])) {
                    if ($message['role'] === 'system') {
                        $prismBuilder->withSystemPrompt($message['content']);
                    } elseif ($message['role'] === 'user') {
                        $prismBuilder->withPrompt($message['content']);
                    }
                }
            }

            // Agregar herramientas si se proporcionan
            if (!empty($tools)) {
                foreach ($tools as $tool) {
                    $prismBuilder->withTool($tool);
                }
            }

            if ($streaming) {
                $fullResponse = '';
                $response = $prismBuilder->asStream(function (string $chunk) use (&$fullResponse, $streamCallback) {
                    $fullResponse .= $chunk;
                    if ($streamCallback && is_callable($streamCallback)) {
                        $streamCallback($chunk, $fullResponse);
                    }
                });

                return [
                    'success' => true,
                    'response' => $fullResponse,
                    'provider' => $this->defaultProvider,
                    'model' => $this->defaultModel,
                    'vendor_id' => $vendorId,
                    'streaming' => true,
                ];
            } else {
                $response = $prismBuilder->asText();

                return [
                    'success' => true,
                    'response' => $response,
                    'provider' => $this->defaultProvider,
                    'model' => $this->defaultModel,
                    'vendor_id' => $vendorId,
                ];
            }
        } catch (\Exception $e) {
            Log::error('Error en generateResponseWithHistory de AiAgentService', [
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
                'messages_count' => count($messages),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
            ];
        }
    }

    /**
     * Crear una herramienta (Tool) para Function Calling
     *
     * @param string $name Nombre de la función
     * @param string $description Descripción de lo que hace la función
     * @param callable $handler Función a ejecutar cuando la IA llame a esta herramienta
     * @param array $parameters Parámetros de la función (schema JSON)
     * @return \Prism\Prism\Tool
     */
    public function createTool(
        string $name,
        string $description,
        callable $handler,
        array $parameters = []
    ) {
        return PrismTool:: as($name)
            ->for($description)
            ->withParameter($parameters)
            ->using($handler);
    }

    /**
     * Ejecutar una herramienta de Function Calling
     *
     * @param string $toolName Nombre de la herramienta
     * @param array $arguments Argumentos para la función
     * @param callable $handler Función a ejecutar
     * @return mixed
     */
    public function executeTool(string $toolName, array $arguments, callable $handler)
    {
        try {
            return $handler($arguments);
        } catch (\Exception $e) {
            Log::error("Error ejecutando herramienta {$toolName}", [
                'error' => $e->getMessage(),
                'arguments' => $arguments,
            ]);

            return [
                'error' => true,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Cambiar el provider y modelo a utilizar
     *
     * @param string $provider Nombre del provider (deepseek, openai, anthropic, etc.)
     * @param string|null $model Modelo a usar (null para usar el default del provider)
     * @return self
     */
    public function withProvider(string $provider, ?string $model = null): self
    {
        $this->defaultProvider = $provider;
        if ($model) {
            $this->defaultModel = $model;
        }
        $this->providerConfig = config("prism.providers.{$provider}");

        return $this;
    }

    /**
     * Obtener información del provider actual
     *
     * @return array
     */
    public function getProviderInfo(): array
    {
        return [
            'provider' => $this->defaultProvider,
            'model' => $this->defaultModel,
            'config' => [
                'url' => $this->providerConfig['url'] ?? null,
                'has_api_key' => !empty($this->providerConfig['api_key']),
            ],
        ];
    }

    /**
     * Verificar si el provider está configurado correctamente
     *
     * @return bool
     */
    public function isProviderConfigured(): bool
    {
        return !empty($this->providerConfig['api_key']) && !empty($this->providerConfig['url']);
    }

    /**
     * Generar embeddings para búsqueda semántica
     *
     * @param string $text Texto a convertir en embedding
     * @param string|null $vendorId ID del vendor
     * @return array
     */
    public function generateEmbedding(string $text, ?string $vendorId = null): array
    {
        try {
            // Nota: DeepSeek no tiene API de embeddings oficial,
            // se puede usar OpenAI u otro provider si es necesario
            $embedding = Prism::embeddings()
                ->using('openai', 'text-embedding-3-small')
                ->fromInput($text)
                ->asEmbedding();

            return [
                'success' => true,
                'embedding' => $embedding,
                'vendor_id' => $vendorId,
            ];
        } catch (\Exception $e) {
            Log::error('Error en generateEmbedding de AiAgentService', [
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
            ];
        }
    }

    /**
     * Generar respuesta para un Vendor con su Agente configurado
     *
     * Este es el método principal que integra todo el sistema de AI Agents.
     * Carga el agente activo del vendor, sus herramientas, gestiona las conversaciones
     * y ejecuta las llamadas a APIs externas cuando el AI lo solicita.
     *
     * @param int $vendorId ID del vendor
     * @param string $userMessage Mensaje del usuario
     * @param int|null $contactId ID del contacto (opcional)
     * @param string|null $sessionId ID de sesión para continuar conversación (opcional)
     * @param bool $streaming Usar streaming o no
     * @param callable|null $streamCallback Callback para streaming
     * @return array Respuesta con el mensaje del AI y metadatos
     */
    public function generateResponseForVendor(
        int $vendorId,
        string $userMessage,
        ?int $contactId = null,
        ?string $sessionId = null,
        bool $streaming = false,
        ?callable $streamCallback = null,
        string $mode = 'production'
    ): array {
        $startTime = microtime(true);

        try {
            // 1. Cargar el agente activo del vendor
            $agent = AiAgent::getActiveForVendor($vendorId);

            if (!$agent) {
                Log::warning('No active agent found for vendor', ['vendor_id' => $vendorId]);

                return [
                    'success' => false,
                    'error' => 'No hay un agente activo configurado para este vendor',
                    'vendor_id' => $vendorId,
                ];
            }

            // 2. Cargar o crear la conversación
            $conversation = $this->getOrCreateConversation($agent, $vendorId, $contactId, $sessionId);

            // 3. Cargar el historial de mensajes
            $chatHistory = $this->loadChatHistory($conversation);

            // 4. Cargar las herramientas del agente
            $tools = $this->loadAgentTools($agent, $vendorId);

            // 5. Guardar el mensaje del usuario
            $userMessageRecord = AiAgentMessage::create([
                'ai_agent_conversations__id' => $conversation->id,
                'uid' => \YesSecurity::generateUid(),
                'role' => 'user',
                'content' => $userMessage,
                'created_at' => now(),
            ]);

            // 6. Preparar el builder de Prism
            $provider = $agent->provider ?? $this->defaultProvider;
            $model = $agent->model ?? $this->defaultModel;

            $prismBuilder = Prism::text()
                ->using($provider, $model);

            // 7. Construir prompt contextualizado
            // Usar PromptLayerBuilder para agentes especializados, ToolContextBuilder para general/legacy
            if ($agent->isSpecialized()) {
                // Usar nueva arquitectura de capas para agentes especializados
                $layerBuilder = app(\App\Services\AI\PromptLayerBuilderService::class);
                $systemPrompt = $layerBuilder->buildLayeredPrompt($agent, $tools);
            } else {
                // Mantener compatibilidad con agentes existentes (general o sin role_type)
                $contextBuilder = app(\App\Services\ToolContextBuilder::class);
                $systemPrompt = $contextBuilder->buildSystemPrompt($agent, $tools);
            }
            $prismBuilder->withSystemPrompt($systemPrompt);

            // 8. Agregar historial de conversación
            foreach ($chatHistory as $message) {
                if ($message['role'] === 'system') {
                    $prismBuilder->withSystemPrompt($message['content']);
                } elseif ($message['role'] === 'user') {
                    $prismBuilder->withPrompt($message['content']);
                } elseif ($message['role'] === 'assistant') {
                    $prismBuilder->withAssistantMessage($message['content']);
                }
            }

            // 9. Agregar el mensaje actual del usuario
            $prismBuilder->withPrompt($userMessage);

            // 10. Agregar herramientas (Function Calling)
            if (!empty($tools)) {
                $prismBuilder->withTools($tools);
            }

            // 11. Ejecutar la llamada al AI
            $completionTime = 0;
            $tokensUsed = 0;
            $aiResponse = '';
            $toolCalls = [];
            $toolResults = [];

            if ($streaming) {
                $prismBuilder->asStream(function (string $chunk) use (&$aiResponse, $streamCallback) {
                    $aiResponse .= $chunk;
                    if ($streamCallback && is_callable($streamCallback)) {
                        $streamCallback($chunk, $aiResponse);
                    }
                });
            } else {
                $response = $prismBuilder->asText();
                $aiResponse = $response;

                // Detectar si el AI hizo tool calls
                // Nota: Prism debería exponer las tool calls en la respuesta
                // Esto puede requerir ajustes dependiendo de la versión de Prism
            }

            $completionTime = (int) ((microtime(true) - $startTime) * 1000);

            // 12. Guardar la respuesta del AI
            $assistantMessageRecord = AiAgentMessage::create([
                'ai_agent_conversations__id' => $conversation->id,
                'uid' => \YesSecurity::generateUid(),
                'role' => 'assistant',
                'content' => $aiResponse,
                'tool_calls' => !empty($toolCalls) ? $toolCalls : null,
                'tool_results' => !empty($toolResults) ? $toolResults : null,
                'model_used' => $model,
                'tokens_used' => $tokensUsed,
                'completion_time_ms' => $completionTime,
                'created_at' => now(),
            ]);

            // 13. Actualizar la conversación
            $conversation->update([
                'message_count' => $conversation->message_count + 2,
                'total_tokens_used' => $conversation->total_tokens_used + $tokensUsed,
                'last_message_at' => now(),
            ]);

            // 14. Trackear uso de producción (SOLO en modo production, NO sandbox)
            if ($mode === 'production' && $tokensUsed > 0) {
                try {
                    $this->productionUsageService->trackConversation($vendorId, $tokensUsed);
                } catch (\Exception $e) {
                    Log::error('Error tracking production usage', [
                        'vendor_id' => $vendorId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return [
                'success' => true,
                'response' => $aiResponse,
                'conversation_id' => $conversation->id,
                'session_id' => $conversation->session_id,
                'agent' => [
                    'id' => $agent->id,
                    'name' => $agent->name,
                    'industry_type' => $agent->industry_type,
                ],
                'tool_calls' => $toolCalls,
                'model_used' => $model,
                'tokens_used' => $tokensUsed,
                'completion_time_ms' => $completionTime,
                'streaming' => $streaming,
            ];

        } catch (\Exception $e) {
            $completionTime = (int) ((microtime(true) - $startTime) * 1000);

            Log::error('Error en generateResponseForVendor de AiAgentService', [
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'vendor_id' => $vendorId,
                'completion_time_ms' => $completionTime,
            ];
        }
    }

    /**
     * Obtener o crear una conversación para el vendor
     *
     * @param \App\Models\AiAgent $agent
     * @param int $vendorId
     * @param int|null $contactId
     * @param string|null $sessionId
     * @return \App\Models\AiAgentConversation
     */
    protected function getOrCreateConversation(
        AiAgent $agent,
        int $vendorId,
        ?int $contactId = null,
        ?string $sessionId = null
    ): AiAgentConversation {
        if ($sessionId) {
            $conversation = AiAgentConversation::withSession($sessionId)
                ->forAgent($agent->id)
                ->active()
                ->first();

            if ($conversation) {
                return $conversation;
            }
        }

        return AiAgentConversation::create([
            'ai_agents__id' => $agent->id,
            'vendors__id' => $vendorId,
            'contacts__id' => $contactId,
            'uid' => \YesSecurity::generateUid(),
            'session_id' => $sessionId ?? \YesSecurity::generateUid() . '-' . time(),
            'title' => 'Conversación ' . now()->format('d/m/Y H:i'),
            'status' => 'active',
            'message_count' => 0,
            'tool_call_count' => 0,
            'total_tokens_used' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Cargar el historial de chat de una conversación
     *
     * @param \App\Models\AiAgentConversation $conversation
     * @param int $limit Máximo número de mensajes a cargar
     * @return array
     */
    protected function loadChatHistory(AiAgentConversation $conversation, int $limit = 50): array
    {
        $messages = $conversation->messages()
            ->orderBy('created_at', 'asc')
            ->limit($limit)
            ->get();

        $history = [];

        foreach ($messages as $message) {
            $history[] = [
                'role' => $message->role,
                'content' => $message->content,
            ];
        }

        return $history;
    }

    /**
     * Cargar las herramientas de un agente y convertirlas a Tools de Prism
     *
     * Este método carga las herramientas GLOBALES del sistema y las combina con
     * la configuración ESPECÍFICA del agente (descripciones personalizadas, fuentes de datos).
     *
     * @param \App\Models\AiAgent $agent
     * @param int $vendorId
     * @return array
     */
    protected function loadAgentTools(AiAgent $agent, int $vendorId): array
    {
        $tools = [];

        try {
            // 1. Obtener herramientas globales para la industria del agente
            $industryToolService = app(\App\Services\IndustryToolService::class);
            $globalTools = $industryToolService->getToolsForIndustry($agent->industry_type);

            if (empty($globalTools)) {
                return $tools;
            }

            // 2. Obtener descripciones personalizadas del agente
            $toolDescriptions = $agent->tool_descriptions ?? [];

            // 3. Crear herramienta de Prism para cada herramienta global
            foreach ($globalTools as $toolData) {
                $toolName = $toolData['name'];
                $actualToolName = $toolData['actual_name'] ?? $toolName;

                // 4. Usar descripción personalizada si existe, si no la global
                $description = $toolDescriptions[$toolName] ?? $toolData['description'] ?? $toolData['display_name'];

                // 5. Crear handler que usa ToolExecutorService (router inteligente)
                $handler = function (array $arguments) use ($toolName, $actualToolName, $agent) {
                    $executor = app(\App\Services\ToolExecutorService::class);
                    $result = $executor->executeTool($toolName, $arguments, $agent, $actualToolName);

                    // Formatear respuesta para que la IA la entienda
                    if ($result['success']) {
                        return $result['data'];
                    } else {
                        // Devolver mensaje de error que la IA pueda comunicar
                        return [
                            'error' => true,
                            'message' => $result['error'] ?? 'Error al ejecutar la herramienta',
                        ];
                    }
                };

                // 6. Crear la herramienta de Prism
                $prismTool = PrismTool:: as($toolName)
                    ->for($description);

                // 7. Agregar parámetros si existen
                $parametersSchema = $toolData['parameters_schema'] ?? [];
                if (!empty($parametersSchema) && isset($parametersSchema['type'])) {
                    $schema = $this->convertJsonSchemaToPrismSchema($parametersSchema);
                    $prismTool = $prismTool->withParameter($schema, false);
                }

                // 8. Asignar el handler
                $prismTool = $prismTool->using($handler);

                $tools[] = $prismTool;
            }

            Log::info('Agent tools loaded successfully', [
                'agent_id' => $agent->id,
                'vendor_id' => $vendorId,
                'tools_count' => count($tools),
            ]);

        } catch (\Exception $e) {
            Log::error('Error loading agent tools', [
                'agent_id' => $agent->id,
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return $tools;
    }

    /**
     * Crear una herramienta de Prism a partir de un AiAgentTool
     * Método legacy mantenido por compatibilidad
     *
     * @param \App\Models\AiAgentTool $tool
     * @param callable $handler
     * @return \Prism\Prism\Tool
     */
    protected function createPrismToolFromSchema(AiAgentTool $tool, callable $handler)
    {
        // Usar descripción enriquecida por IA si está disponible y habilitada
        $toolDescription = $tool->description ?? $tool->display_name;

        // Verificar si debemos usar la descripción enriquecida por IA
        if (!empty($tool->llm_description)
            && (!isset($tool->enrichment_enabled) || $tool->enrichment_enabled)
            && (!isset($tool->enrichment_confidence) || $tool->enrichment_confidence >= 0.5)
        ) {
            $toolDescription = $tool->llm_description;
        }

        $prismTool = PrismTool:: as($tool->name)
            ->for($toolDescription);

        // Convertir el JSON schema a objetos Schema de Prism
        $parametersSchema = $tool->parameters_schema ?? [];

        if (!empty($parametersSchema) && isset($parametersSchema['type'])) {
            $schema = $this->convertJsonSchemaToPrismSchema($parametersSchema);
            $prismTool = $prismTool->withParameter($schema, false);
        }

        return $prismTool->using($handler);
    }

    /**
     * Convertir JSON Schema estándar a objetos Schema de Prism
     *
     * @param array $jsonSchema
     * @return \Prism\Prism\Contracts\Schema
     */
    protected function convertJsonSchemaToPrismSchema(array $jsonSchema)
    {
        $type = $jsonSchema['type'] ?? 'string';
        $description = $jsonSchema['description'] ?? '';

        switch ($type) {
            case 'object':
                $properties = [];
                $required = $jsonSchema['required'] ?? [];

                if (isset($jsonSchema['properties']) && is_array($jsonSchema['properties'])) {
                    foreach ($jsonSchema['properties'] as $propName => $propSchema) {
                        $properties[$propName] = $this->convertJsonSchemaToPrismSchema($propSchema);
                    }
                }

                return new \Prism\Prism\Schema\ObjectSchema(
                    name: 'parameters',
                    description: $description,
                    properties: $properties,
                    requiredFields: $required,
                    allowAdditionalProperties: true
                );

            case 'array':
                $itemsSchema = $jsonSchema['items'] ?? ['type' => 'string'];
                $items = $this->convertJsonSchemaToPrismSchema($itemsSchema);
                return new \Prism\Prism\Schema\ArraySchema(
                    name: 'array',
                    description: $description,
                    items: $items
                );

            case 'number':
            case 'integer':
                return new \Prism\Prism\Schema\NumberSchema(
                    name: 'number',
                    description: $description
                );

            case 'boolean':
                return new \Prism\Prism\Schema\BooleanSchema(
                    name: 'boolean',
                    description: $description
                );

            case 'string':
            default:
                return new \Prism\Prism\Schema\StringSchema(
                    name: 'string',
                    description: $description
                );
        }
    }

    /**
     * Ejecutar una herramienta específica por nombre
     *
     * @param int $vendorId ID del vendor
     * @param string $toolName Nombre de la herramienta a ejecutar
     * @param array $arguments Argumentos para la herramienta
     * @return array
     */
    public function executeAgentTool(int $vendorId, string $toolName, array $arguments): array
    {
        try {
            // Buscar el agente activo del vendor
            $agent = AiAgent::getActiveForVendor($vendorId);

            if (!$agent) {
                return [
                    'success' => false,
                    'error' => 'No hay un agente activo configurado',
                ];
            }

            // Buscar la herramienta
            $tool = AiAgentTool::where('ai_agents__id', $agent->id)
                ->where('name', $toolName)
                ->where('is_active', true)
                ->first();

            if (!$tool) {
                return [
                    'success' => false,
                    'error' => "Herramienta '{$toolName}' no encontrada",
                ];
            }

            // Ejecutar la herramienta
            return $this->externalApiService->execute($tool, $arguments, $vendorId);

        } catch (\Exception $e) {
            Log::error('Error ejecutando herramienta del agente', [
                'vendor_id' => $vendorId,
                'tool_name' => $toolName,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Crear un nuevo agente desde un template
     *
     * @param int $vendorId ID del vendor
     * @param string $templateSlug Slug del template a usar
     * @param array $overrides Configuración personalizada
     * @return array
     */
    public function createAgentFromTemplate(int $vendorId, string $templateSlug, array $overrides = []): array
    {
        try {
            $template = \App\Models\AiAgentTemplate::where('slug', $templateSlug)
                ->active()
                ->first();

            if (!$template) {
                return [
                    'success' => false,
                    'error' => "Template '{$templateSlug}' no encontrado",
                ];
            }

            $agent = $template->createAgentForVendor($vendorId, $overrides);

            // Crear las herramientas del template
            if ($template->default_tools) {
                foreach ($template->default_tools as $toolConfig) {
                    AiAgentTool::create(array_merge($toolConfig, [
                        'ai_agents__id' => $agent->id,
                    ]));
                }
            }

            return [
                'success' => true,
                'agent' => $agent,
                'template' => $template->name,
            ];

        } catch (\Exception $e) {
            Log::error('Error creando agente desde template', [
                'vendor_id' => $vendorId,
                'template_slug' => $templateSlug,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Listar templates disponibles
     *
     * @param string|null $industryType Filtrar por tipo de industria
     * @return array
     */
    public function listTemplates(?string $industryType = null): array
    {
        $query = \App\Models\AiAgentTemplate::active();

        if ($industryType) {
            $query->ofIndustry($industryType);
        }

        $templates = $query->ordered()->get();

        return [
            'success' => true,
            'templates' => $templates->map(function ($template) {
                return [
                    'uid' => $template->uid,
                    'name' => $template->name,
                    'slug' => $template->slug,
                    'industry_type' => $template->industry_type,
                    'industry_type_label' => $template->industry_type_label,
                    'description' => $template->description,
                    'category' => $template->category,
                    'features' => $template->features,
                    'is_featured' => $template->is_featured,
                ];
            })->toArray(),
        ];
    }
}
