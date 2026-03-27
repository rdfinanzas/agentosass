<?php

namespace App\Services;

use Prism\Prism\Facades\Prism;
use Prism\Prism\Facades\Tool as PrismTool;
use App\Models\AiAgent;
use App\Models\AiAgentConversation;
use App\Models\VendorSettings;
use App\Services\AI\AgentPerformanceMonitorService;
use App\Services\AI\AgentResponseCacheService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Agent Engine Service - El "Cerebro" de Agento
 *
 * Este servicio orquesta la comunicación entre los AI Agents, Prism y las APIs externas.
 * Implementa Function Calling para que la IA pueda consultar datos del negocio en tiempo real.
 * Mantiene conversaciones multi-turnos con estados.
 *
 * @package App\Services
 */
class AgentEngineService
{
    protected AiAgentService $aiAgentService;
    protected IndustryToolService $industryToolService;
    protected ToolContextService $toolContextService;
    protected ConversationStateService $conversationStateService;
    protected CustomerProfileService $customerProfileService;
    protected WorkflowOrchestratorService $workflowOrchestratorService;
    protected VendorProductionUsageService $productionUsageService;
    protected AgentPerformanceMonitorService $performanceMonitor;
    protected AgentResponseCacheService $responseCache;

    public function __construct(
        AiAgentService $aiAgentService,
        IndustryToolService $industryToolService,
        ToolContextService $toolContextService,
        ConversationStateService $conversationStateService,
        CustomerProfileService $customerProfileService,
        WorkflowOrchestratorService $workflowOrchestratorService,
        VendorProductionUsageService $productionUsageService,
        AgentPerformanceMonitorService $performanceMonitor,
        AgentResponseCacheService $responseCache
    ) {
        $this->aiAgentService = $aiAgentService;
        $this->industryToolService = $industryToolService;
        $this->toolContextService = $toolContextService;
        $this->conversationStateService = $conversationStateService;
        $this->customerProfileService = $customerProfileService;
        $this->workflowOrchestratorService = $workflowOrchestratorService;
        $this->productionUsageService = $productionUsageService;
        $this->performanceMonitor = $performanceMonitor;
        $this->responseCache = $responseCache;
    }

    /**
     * Procesar un mensaje del usuario con soporte multi-turnos
     *
     * @param int $vendorId ID del vendor
     * @param string $userMessage Mensaje del usuario
     * @param string|null $contactId ID del contacto (opcional, null en sandbox)
     * @param string|null $sessionId ID de sesión (opcional)
     * @param string $mode Modo de operación: 'production' o 'sandbox'
     * @return array
     */
    public function processMessage(
        int $vendorId,
        string $userMessage,
        ?string $contactId = null,
        ?string $sessionId = null,
        string $mode = 'production'
    ): array {
        try {
            // MODO SANDBOX: Simulación directa sin crear conversaciones
            if ($mode === 'sandbox' && $sessionId) {
                return $this->processSandboxMessage($vendorId, $userMessage, $sessionId);
            }

            // MODO PRODUCCIÓN: Código existente sin cambios
            // 1. Verificar si el vendor tiene AI Agents habilitados
            if (!$this->isAiAgentEnabled($vendorId)) {
                return [
                    'success' => false,
                    'error' => 'AI Agents not enabled for this vendor',
                    'use_legacy_bot' => true,
                ];
            }

            // 2. Cargar el agente activo del vendor
            $agent = $this->getActiveAgent($vendorId);

            if (!$agent) {
                return [
                    'success' => false,
                    'error' => 'No active AI Agent found',
                    'use_legacy_bot' => true,
                ];
            }

            // 3. Obtener o crear conversación
            $conversation = $this->conversationStateService->getOrCreateConversation(
                $vendorId,
                $contactId,
                $sessionId
            );

            // 🔮 FASE 1C: Análisis de intención con IA antes de procesar el mensaje
            $intentAnalysis = null;
            try {
                $intentAnalyzer = app(\App\Services\AI\AIIntentAnalyzerService::class);

                // Obtener herramientas disponibles para el análisis
                $availableTools = $this->industryToolService->getToolsForAgent($agent);

                // Obtener contexto de conversación anterior
                $conversationContext = $this->conversationStateService->getHistory($conversation->id);

                $intentAnalysis = $intentAnalyzer->detectIntention(
                    message: $userMessage,
                    industryType: $agent->industry_type ?? 'retail',
                    availableTools: $availableTools,
                    conversationContext: $conversationContext
                );

                Log::info('🔮 AI Intent Analysis', [
                    'intention' => $intentAnalysis['intention'] ?? 'unknown',
                    'confidence' => $intentAnalysis['confidence'] ?? 0,
                    'suggested_tools' => $intentAnalysis['suggested_tools'] ?? [],
                    'sentiment' => $intentAnalysis['sentiment'] ?? 'neutral',
                ]);

                // Si la IA detectó que el usuario necesita clarificación, responder directamente
                if (!empty($intentAnalysis['needs_clarification']) && $intentAnalysis['needs_clarification']) {
                    $clarificationMessage = $intentAnalysis['clarification_question'] ?? '¿Podrías darme más detalles sobre lo que necesitas?';

                    // Agregar mensaje de clarificación al historial
                    $this->conversationStateService->addMessage(
                        $conversation->id,
                        'assistant',
                        $clarificationMessage,
                        'clarification_needed'
                    );

                    return [
                        'success' => true,
                        'response' => $clarificationMessage,
                        'conversation_id' => $conversation->id,
                        'intent_analysis' => $intentAnalysis,
                        'requires_clarification' => true,
                    ];
                }

            } catch (\Exception $e) {
                Log::warning('⚠️ AI Intent Analysis failed (continuing without intent analysis)', [
                    'error' => $e->getMessage(),
                ]);
                $intentAnalysis = null;
            }

            // 4. Agregar mensaje del usuario al historial
            $this->conversationStateService->addMessage(
                $conversation->id,
                'user',
                $userMessage,
                null, // La intención se detectará después
                null,
                null,
                null,
                0
            );

            // 5. Ejecutar workflow para detectar intención y ejecutar tools
            // El workflow NO genera respuestas, solo prepara el contexto
            $workflowResult = $this->workflowOrchestratorService->executeWorkflow(
                $conversation->id,
                $userMessage,
                $vendorId
            );

            // 6. El workflow actualizó el estado y ejecutó tools si era necesario
            // Ahora USAR SIEMPRE DeepSeek para generar la respuesta
            $prismTools = $this->loadIndustryTools($agent, $vendorId);
            $systemPrompt = $this->prepareSystemPrompt($agent, $prismTools, $conversation);

            // 6.5. Obtener historial de conversación para contexto
            $conversationHistory = $this->conversationStateService->getHistory($conversation->id);

            $result = $this->aiAgentService->generateResponse(
                prompt: $userMessage,
                systemPrompt: $systemPrompt,
                tools: $prismTools,
                vendorId: (string) $vendorId,
                messages: $conversationHistory
            );

            // 7. Agregar respuesta al historial
            if ($result['success']) {
                $this->conversationStateService->addMessage(
                    $conversation->id,
                    'assistant',
                    $result['response'],
                );

                // 7.5. Trackear uso de producción (SOLO en modo production, NO sandbox)
                if ($mode === 'production') {
                    try {
                        $usage = $result['usage'] ?? null;
                        $tokensUsed = 0;

                        if ($usage && isset($usage->totalTokens)) {
                            $tokensUsed = $usage->totalTokens;
                        }

                        if ($tokensUsed > 0) {
                            $this->productionUsageService->trackConversation($vendorId, $tokensUsed);
                        }
                    } catch (\Exception $e) {
                        Log::error('Error tracking production usage', [
                            'vendor_id' => $vendorId,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            return array_merge($result, [
                'conversation_id' => $conversation->id,
                'conversation_state' => $conversation->conversation_state,
                'customer_state' => $conversation->customer_state,
            ]);

        } catch (\Exception $e) {
            Log::error('Error en AgentEngineService::processMessage', [
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'use_legacy_bot' => true,
            ];
        }
    }

    /**
     * Cargar las tools especializadas según la industria
     */
    protected function loadIndustryTools(AiAgent $agent, int $vendorId): array
    {
        $toolsData = $this->industryToolService->getToolsForAgent($agent);
        $prismTools = [];

        foreach ($toolsData as $toolData) {
            $toolName = $toolData['name'];
            $description = $toolData['description'];
            $parameters = $toolData['parameters'];

            $prismTool = $this->createPrismToolFromSchema(
                $toolName,
                $description,
                $parameters,
                $vendorId
            );

            $prismTools[] = $prismTool;
        }

        if (empty($prismTools)) {
            $prismTools[] = $this->createGenericTool($agent, $vendorId);
        }

        return $prismTools;
    }

    /**
     * Crea una Prism Tool a partir del schema
     */
    protected function createPrismToolFromSchema(
        string $toolName,
        string $description,
        array $parametersSchema,
        int $vendorId
    ) {
        $toolBuilder = PrismTool::as($toolName)
            ->for($description);

        $properties = $parametersSchema['properties'] ?? [];
        $required = $parametersSchema['required'] ?? [];

        Log::info('Creating Prism tool', [
            'tool_name' => $toolName,
            'properties' => $properties,
            'required' => $required,
        ]);

        foreach ($properties as $paramName => $paramConfig) {
            $isRequired = in_array($paramName, $required);
            $paramDescription = $paramConfig['description'] ?? $paramName;

            $type = $paramConfig['type'] ?? 'string';

            Log::info('Adding parameter to tool', [
                'tool_name' => $toolName,
                'param_name' => $paramName,
                'param_type' => $type,
                'param_description' => $paramDescription,
                'is_required' => $isRequired,
                'optional' => !$isRequired,
            ]);

            match ($type) {
                'string' => $toolBuilder->withStringParameter($paramName, $paramDescription, !$isRequired),
                'integer', 'number' => $toolBuilder->withNumberParameter($paramName, $paramDescription, !$isRequired),
                'boolean' => $toolBuilder->withBooleanParameter($paramName, $paramDescription, !$isRequired),
                'array' => $this->addArrayParameter($toolBuilder, $paramName, $paramDescription, $paramConfig, !$isRequired),
                default => $toolBuilder->withStringParameter($paramName, $paramDescription, !$isRequired),
            };
        }

        $toolBuilder->using(function (array $arguments) use ($toolName, $vendorId) {
            Log::info('Tool called with arguments', [
                'tool_name' => $toolName,
                'arguments' => $arguments,
            ]);
            return $this->industryToolService->executeTool($toolName, $arguments, $vendorId);
        });

        return $toolBuilder;
    }

    /**
     * Agrega un parámetro de array al tool builder
     * Maneja los items del array según el schema
     */
    protected function addArrayParameter($toolBuilder, string $paramName, string $paramDescription, array $paramConfig, bool $optional)
    {
        $itemsType = $paramConfig['items']['type'] ?? 'string';

        // Crear el schema para los items del array
        // Los schema requieren name y description como parámetros del constructor
        $itemsSchema = match ($itemsType) {
            'string' => new \Prism\Prism\Schema\StringSchema('item', 'array item'),
            'integer', 'number' => new \Prism\Prism\Schema\NumberSchema('item', 'array item'),
            'boolean' => new \Prism\Prism\Schema\BooleanSchema('item', 'array item'),
            default => new \Prism\Prism\Schema\StringSchema('item', 'array item'),
        };

        return $toolBuilder->withArrayParameter($paramName, $paramDescription, $itemsSchema, !$optional);
    }

    /**
     * Crea la tool genérica de fallback
     */
    protected function createGenericTool(AiAgent $agent, int $vendorId)
    {
        $hasApi = !empty($agent->external_api_url);

        return PrismTool::as('consultar_datos_negocio')
            ->for($hasApi
                ? 'Consulta datos del negocio en tiempo real (usa esto si ninguna otra herramienta aplica)'
                : 'Consulta datos del negocio (no configurado - API no disponible)')
            ->withStringParameter('consulta', 'Consulta o pregunta del usuario', false)
            ->using(function (array $arguments) use ($vendorId) {
                return [
                    'success' => false,
                    'message' => 'No hay herramientas específicas configuradas para esta consulta.',
                ];
            });
    }

    /**
     * Preparar el prompt del sistema
     * Ahora incluye las descripciones personalizadas de herramientas
     */
    protected function prepareSystemPrompt(
        AiAgent $agent,
        array $tools,
        ?AiAgentConversation $conversation = null
    ): string {
        // Usar ToolContextService para construir el prompt enriquecido
        $basePrompt = $this->toolContextService->buildAgentSystemPrompt($agent);

        // Fallback si no hay system_prompt
        if (empty($agent->system_prompt)) {
            $basePrompt = $this->getDefaultSystemPrompt($agent);
        }

        // Agregar información del contexto de la conversación
        $contextInfo = '';
        if ($conversation) {
            $firstName = $this->conversationStateService->getMetadata($conversation->id, 'first_name');
            $customerState = $conversation->customer_state;

            if ($firstName) {
                $contextInfo .= "El cliente se llama {$firstName}. ";
            }

            if ($customerState) {
                $contextInfo .= "Estado del cliente: {$customerState}. ";
            }

            // Agregar información del carrito si existe
            $cart = $this->conversationStateService->getMetadata($conversation->id, 'cart');
            if (!empty($cart)) {
                $contextInfo .= "Tiene productos en el carrito: " . implode(', ', array_column($cart, 'name')) . ". ";
            }

            // Agregar información de obra social si existe
            $insurance = $this->customerProfileService->getInsuranceData($conversation->contacts__id, $agent->vendors__id);
            if (!empty($insurance)) {
                $insuranceName = $insurance['name'] ?? 'N/A';
                $insurancePlan = $insurance['plan'] ?? 'N/A';
                $contextInfo .= "Obra social: {$insuranceName} - Plan: {$insurancePlan}. ";
            }
        }

        // Crear lista de herramientas básica (para compatibilidad)
        $toolsList = '';
        foreach ($tools as $tool) {
            $toolsList .= "- {$tool->name()}: {$tool->description()}\n";
        }

        // Instrucciones de Function Calling
        $functionCallingInstructions = <<<EOT

CONTEXTO DE LA CONVERSACIÓN:
{$contextInfo}

HERRAMIENTAS DISPONIBLES:
{$toolsList}

REGLAS IMPORTANTES:
1. Si el usuario pregunta sobre información en tiempo real (stock, precios, disponibilidad, turnos), DEBES usar las herramientas.

2. NO INVENTES datos. Si no conoces la información, usa la herramienta antes de responder.

3. Usa la información del contexto para personalizar tus respuestas.

4. Lee atentamente las descripciones de cada herramienta arriba, ya que contienen instrucciones específicas del usuario sobre cuándo y cómo usarlas.

EOT;

        return $basePrompt . "\n\n" . $functionCallingInstructions;
    }

    /**
     * Obtener el prompt por defecto según industria
     */
    protected function getDefaultSystemPrompt(AiAgent $agent): string
    {
        return match ($agent->industry_type) {
            'pharmacy' => "Eres un asistente farmacéutico amable y profesional. Ayudas a los clientes a encontrar medicamentos, consultar stock y precios.",
            'clinic', 'sanatorio' => "Eres un asistente de una clínica/sanatorio. Ayudas a los pacientes a buscar turnos y agendar citas.",
            'restaurant' => "Eres un asistente de restaurante. Ayudas a los clientes a consultar el menú y hacer reservas.",
            'retail', 'kiosco' => "Eres un asistente de tienda. Ayudas a los clientes a buscar productos y consultar precios.",
            'services' => "Eres un asistente de servicios. Ayudas a los clientes con consultas y citas.",
            default => "Eres un asistente virtual amable y profesional.",
        };
    }

    /**
     * Obtener el agente activo
     */
    protected function getActiveAgent(int $vendorId): ?AiAgent
    {
        return AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', true)
            ->where('status', 1)
            ->first();
    }

    /**
     * Verificar si los AI Agents están habilitados
     */
    protected function isAiAgentEnabled(int $vendorId): bool
    {
        $enabled = VendorSettings::where('vendors__id', $vendorId)
            ->where('name', 'enable_ai_agents')
            ->first();

        return $enabled && $enabled->value === '1';
    }

    /**
     * Probar la conexión con la API del negocio
     */
    public function testBusinessApiConnection(int $vendorId): array
    {
        try {
            $agent = $this->getActiveAgent($vendorId);

            if (!$agent) {
                return [
                    'success' => false,
                    'error' => 'No active AI Agent found',
                ];
            }

            $apiEndpoint = $agent->external_api_url ?? null;

            if (!$apiEndpoint) {
                return [
                    'success' => false,
                    'error' => 'No API endpoint configured',
                ];
            }

            $response = Http::timeout(5)
                ->withHeaders(['Accept' => 'application/json'])
                ->get($apiEndpoint);

            return [
                'success' => $response->status() >= 200 && $response->status() < 300,
                'status_code' => $response->status(),
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Obtener información del agente
     */
    public function getActiveAgentInfo(int $vendorId): ?array
    {
        $agent = $this->getActiveAgent($vendorId);

        if (!$agent) {
            return null;
        }

        return [
            'id' => $agent->id,
            'name' => $agent->name,
            'industry_type' => $agent->industry_type,
            'model' => $agent->model,
            'provider' => $agent->provider,
            'external_api_url' => $agent->external_api_url,
            'has_external_api' => !empty($agent->external_api_url),
        ];
    }

    /**
     * Obtener historial de conversación
     */
    public function getConversationHistory(int $conversationId, int $limit = 20): array
    {
        return $this->conversationStateService->getHistory($conversationId, $limit);
    }

    /**
     * Procesar mensaje en modo sandbox (simulador)
     *
     * En este modo:
     * - NO crea contactos
     * - NO crea webhooks
     * - NO guarda en chat_history
     * - SÍ ejecuta herramientas
     * - SÍ llama a la IA
     * - SÍ devuelve respuesta completa con debug info
     *
     * @param int $vendorId ID del vendor
     * @param string $userMessage Mensaje del usuario
     * @param string $sessionId ID de sesión del simulador
     * @return array
     */
    protected function processSandboxMessage(int $vendorId, string $userMessage, string $sessionId): array
    {
        try {
            // 1. Cargar el agente específico (por ID de la sesión)
            $session = \App\Models\AgentSimulatorSession::where('session_id', $sessionId)->first();

            if (!$session) {
                throw new \Exception('Sesión de simulación no encontrada.');
            }

            $agent = \App\Models\AiAgent::where('id', $session->ai_agents__id)
                ->where('vendors__id', $vendorId)
                ->first();

            if (!$agent) {
                throw new \Exception('Agente no encontrado.');
            }

            // 🔮 FASE 1C: Análisis de intención con IA en sandbox también
            $intentAnalysis = null;
            try {
                $intentAnalyzer = app(\App\Services\AI\AIIntentAnalyzerService::class);
                $availableTools = $this->industryToolService->getToolsForAgent($agent);

                $intentAnalysis = $intentAnalyzer->detectIntention(
                    message: $userMessage,
                    industryType: $agent->industry_type ?? 'retail',
                    availableTools: $availableTools,
                    conversationContext: []
                );

                Log::info('🔮 Sandbox AI Intent Analysis', [
                    'intention' => $intentAnalysis['intention'] ?? 'unknown',
                    'confidence' => $intentAnalysis['confidence'] ?? 0,
                    'suggested_tools' => $intentAnalysis['suggested_tools'] ?? [],
                ]);
            } catch (\Exception $e) {
                Log::warning('⚠️ Sandbox AI Intent Analysis failed', [
                    'error' => $e->getMessage(),
                ]);
            }

            // 2. Preparar herramientas del agente
            $prismTools = $this->loadIndustryTools($agent, $vendorId);
            $systemPrompt = $this->prepareSystemPrompt($agent, $prismTools, null);

            // 3. Generar respuesta con la IA
            $result = $this->aiAgentService->generateResponse(
                prompt: $userMessage,
                systemPrompt: $systemPrompt,
                tools: $prismTools,
                vendorId: (string) $vendorId,
                messages: [] // Sin historial en sandbox
            );

            if (!$result['success']) {
                throw new \Exception($result['error'] ?? 'Error generando respuesta');
            }

            // 4. Calcular tokens usados desde el objeto Prism
            $tokensUsed = 0;
            $tokenBreakdown = ['prompt' => 0, 'completion' => 0, 'total' => 0];
            
            if (isset($result['raw_response']) && is_object($result['raw_response'])) {
                $rawResponse = $result['raw_response'];
                // Extraer usage del objeto Prism
                if (isset($rawResponse->usage) && is_object($rawResponse->usage)) {
                    $promptTokens = (int) ($rawResponse->usage->promptTokens ?? 0);
                    $completionTokens = (int) ($rawResponse->usage->completionTokens ?? 0);
                    $tokensUsed = $promptTokens + $completionTokens;
                    $tokenBreakdown = [
                        'prompt' => $promptTokens,
                        'completion' => $completionTokens,
                        'total' => $tokensUsed,
                    ];
                }
            }

            // 5. Extraer información de herramientas ejecutadas
            $toolCalls = null;
            if (!empty($result['tool_calls'])) {
                $toolCalls = $result['tool_calls'];
            }

            // 6. Detectar intención (si está disponible)
            $intention = null;
            $confidence = null;

            // Si tenemos workflow result, extraer intención
            if (isset($result['workflow_result']['intention'])) {
                $intention = $result['workflow_result']['intention'];
                $confidence = $result['workflow_result']['confidence'] ?? null;
            }

            // 7. Construir respuesta con debug info
            return [
                'response' => $result['response'],
                'tokens_used' => $tokensUsed,
                'tool_calls' => $toolCalls,
                'intention' => $intention,
                'confidence' => $confidence,
                'debug_info' => [
                    'model' => $agent->model,
                    'provider' => $agent->provider,
                    'temperature' => $agent->model_config['temperature'] ?? 0.7,
                    'token_breakdown' => $tokenBreakdown,
                    'raw_response' => $result['raw_response'] ?? null,
                    'agent_name' => $agent->name,
                    'industry_type' => $agent->industry_type,
                ],
                'success' => true,
            ];

        } catch (\Exception $e) {
            Log::error('Error en AgentEngineService::processSandboxMessage', [
                'vendor_id' => $vendorId,
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'response' => 'Lo siento, hubo un error al procesar tu mensaje. Por favor intenta nuevamente.',
                'tokens_used' => 0,
                'tool_calls' => null,
                'intention' => null,
                'confidence' => null,
                'debug_info' => null,
            ];
        }
    }

    /**
     * Procesar mensaje para testing directo (sin sesión de simulador)
     *
     * Este método es para el panel de "Test AI Agent" donde el usuario
     * quiere probar su bot directamente sin crear sesiones ni conversaciones.
     *
     * @param int $vendorId
     * @param string $userMessage
     * @param array $conversationHistory Historial de conversación [{role, content}]
     * @return array
     */
    public function processDirectTest(int $vendorId, string $userMessage, array $conversationHistory = []): array
    {
        $startTime = microtime(true);

        Log::info('🔍 ================================================');
        Log::info('🔍 AGENTE INTELIGENTE - INICIANDO PROCESAMIENTO', [
            'vendor_id' => $vendorId,
            'message' => $userMessage,
            'history_count' => count($conversationHistory),
        ]);
        Log::info('🔍 ================================================');

        try {
            // 💾 CACHE CHECK: Verificar si hay respuesta cacheada
            $cachedResponse = $this->responseCache->get($vendorId, $userMessage);
            if ($cachedResponse) {
                Log::info('💾 CACHE HIT: Retornando respuesta cacheada', [
                    'vendor_id' => $vendorId,
                    'cached_at' => $cachedResponse['metadata']['cached_at'] ?? 'unknown',
                ]);

                return [
                    'success' => true,
                    'response' => $cachedResponse['response'],
                    'tokens_used' => 0,
                    'from_cache' => true,
                    'debug_info' => ['cached' => true],
                ];
            }

            // 📊 MONITOR: Iniciar monitoreo de rendimiento
            $sessionId = uniqid('agent_', true);
            $this->performanceMonitor->startSession($vendorId, $sessionId);

            Log::info('📍 STEP 1: Buscando AI Agent activo...', ['vendor_id' => $vendorId]);

            // 1. Obtener el AI Agent del vendor (para testing, permite agentes inactivos)
            // En modo test, usamos el agente más reciente del vendor, activo o no
            $agent = \App\Models\AiAgent::where('vendors__id', $vendorId)
                ->orderBy('created_at', 'desc')
                ->first();

            if ($agent) {
                Log::info('✅ STEP 1: Agente encontrado', [
                    'agent_id' => $agent->id,
                    'agent_name' => $agent->name,
                    'industry_type' => $agent->industry_type,
                    'model' => $agent->model ?? 'deepseek-chat',
                    'is_active' => $agent->is_active,
                ]);
            } else {
                Log::warning('❌ STEP 1: No se encontró agente', ['vendor_id' => $vendorId]);
            }

            if (!$agent) {
                Log::warning('AgentEngineService::processDirectTest - No agent found', [
                    'vendor_id' => $vendorId,
                ]);

                return [
                    'success' => false,
                    'error' => 'No tienes ningún AI Agent creado. Ve a AI Agents > Crear Agente primero.',
                    'response' => 'No tienes ningún AI Agent creado. Ve a AI Agents > Crear Agente primero.',
                ];
            }

            // 2. Preparar el system prompt (ahora usando prompts optimizados de BD)
            Log::info('📝 STEP 2: Construyendo System Prompt...');
            $systemPrompt = $this->prepareSystemPrompt($agent, [], null);
            Log::info('📝 STEP 2: System Prompt construido', [
                'prompt_length' => strlen($systemPrompt),
                'prompt_tokens_estimate' => round(strlen($systemPrompt) / 4), // ~4 chars por token
            ]);

            // 3. Construir mensajes para Prism con el historial completo
            Log::info('💬 STEP 3: Preparando historial de mensajes...', [
                'history_count' => count($conversationHistory),
            ]);
            $messages = [];
            foreach ($conversationHistory as $msg) {
                $role = $msg['role'] ?? 'user';
                $content = $msg['content'] ?? '';

                if ($role === 'assistant' || $role === 'ai') {
                    $messages[] = ['role' => 'assistant', 'content' => $content];
                } else {
                    $messages[] = ['role' => 'user', 'content' => $content];
                }
            }

            // Agregar el mensaje actual del usuario
            $messages[] = ['role' => 'user', 'content' => $userMessage];
            Log::info('💬 STEP 3: Mensajes preparados', [
                'total_messages' => count($messages),
            ]);

            // 4. Llamada a la IA CON HERRAMIENTAS usando el loop corregido
            Log::info('🔧 STEP 4: Cargando herramientas del agente...');
            $tools = $this->loadAgentTools($agent, $vendorId);
            $toolsWithEnrichment = [];
            foreach ($tools as $tool) {
                $toolsWithEnrichment[] = $tool->name();
            }

            Log::info('🔧 STEP 4: Herramientas cargadas', [
                'tools_count' => count($tools),
                'tools_names' => array_map(fn($t) => $t->name(), $tools),
                'with_enriched_description' => true, // Ahora usa descripciones enriquecidas
            ]);

            Log::info('🤖 STEP 5: Llamando a DeepSeek con herramientas...', [
                'model' => $agent->model ?? 'deepseek-chat',
            ]);

            $result = $this->aiAgentService->generateResponseWithToolLoop(
                prompt: $userMessage,
                systemPrompt: $systemPrompt,
                tools: $tools, // HERRAMIENTAS CON DESCRIPCIONES ENRIQUECIDAS
                vendorId: (string) $vendorId,
                initialMessages: $messages,
                agentId: $agent->id
            );

            if (!$result['success']) {
                Log::error('❌ STEP 5: Error en respuesta de DeepSeek', [
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
                return [
                    'success' => false,
                    'error' => $result['error'] ?? 'Error generando respuesta',
                ];
            }

            Log::info('✅ STEP 5: Respuesta recibida de DeepSeek', [
                'response_length' => strlen($result['response'] ?? ''),
                'iterations' => $result['iterations'] ?? 1,
                'tools_used' => !empty($result['tool_calls']) ? array_map(fn($t) => $t->name ?? $t, $result['tool_calls']) : [],
                'finish_reason' => $result['finish_reason'] instanceof \Prism\Prism\Enums\FinishReason
                    ? $result['finish_reason']->name
                    : ($result['finish_reason'] ?? 'unknown'),
            ]);

            // 5. Obtener tokens usados
            Log::info('📊 STEP 6: Calculando tokens usados...');
            $tokensUsed = $result['total_tokens'] ?? 0;
            $tokenBreakdown = [];
            if (isset($result['usage']) && $result['usage']) {
                $usage = $result['usage'];
                $tokensUsed = ($usage->promptTokens ?? 0) + ($usage->completionTokens ?? 0);
                $tokenBreakdown = [
                    'prompt_tokens' => $usage->promptTokens ?? 0,
                    'completion_tokens' => $usage->completionTokens ?? 0,
                    'total_tokens' => $tokensUsed,
                ];
                Log::info('📊 STEP 6: Tokens calculados', $tokenBreakdown);
            }

            // 6. Construir respuesta
            $response = $result['response'] ?? '';
            $responseTime = (microtime(true) - $startTime) * 1000;
            $toolCallsCount = !empty($result['tool_calls']) ? count($result['tool_calls']) : 0;

            Log::info('✅ ================================================');
            Log::info('✅ AGENTE INTELIGENTE - PROCESAMIENTO COMPLETADO', [
                'response_preview' => substr($response, 0, 150),
                'tools_used' => $toolCallsCount,
                'tokens_used' => $tokensUsed,
                'response_time_ms' => round($responseTime),
            ]);
            Log::info('✅ ================================================');

            // 📊 MONITOR: Registrar métricas de este mensaje
            $this->performanceMonitor->logMessage([
                'user_message' => $userMessage,
                'agent_response' => $response,
                'tokens_used' => $tokensUsed,
                'response_time_ms' => $responseTime,
                'tool_calls_count' => $toolCallsCount,
                'tool_calls' => !empty($result['tool_calls']) ? array_map(fn($t) => $t->name ?? $t, $result['tool_calls']) : [],
                'iterations' => $result['iterations'] ?? 1,
                'model_used' => $agent->model ?? 'deepseek-chat',
                'prompt_tokens' => $tokenBreakdown['prompt_tokens'] ?? 0,
                'completion_tokens' => $tokenBreakdown['completion_tokens'] ?? 0,
                'has_enriched_description' => true, // Ahora siempre usa descripciones enriquecidas
                'cache_hit' => false,
            ]);

            // 💾 CACHE: Guardar respuesta si es cacheable (no usó herramientas)
            if ($toolCallsCount === 0 && strlen($response) < 2000 && strlen($response) > 50) {
                $this->responseCache->put($vendorId, $userMessage, $response, [
                    'tool_calls' => 0,
                    'tokens_used' => $tokensUsed,
                ]);
            }

            return [
                'success' => true,
                'response' => $response,
                'tokens_used' => $tokensUsed,
                'tool_calls' => $result['tool_calls'] ?? null,
                'tool_results' => $result['tool_results'] ?? [],
                'intention' => null,
                'confidence' => null,
                'debug_info' => [
                    'agent_id' => $agent->id,
                    'agent_name' => $agent->name,
                    'agent_vendor_id' => $agent->vendors__id,
                    'model' => $agent->model ?? 'deepseek-chat',
                    'provider' => $agent->provider ?? 'deepseek',
                    'tokens_used' => $tokensUsed,
                    'token_breakdown' => $tokenBreakdown,
                    'tools_count' => count($tools),
                    'tools_used' => !empty($result['tool_calls']) ? array_map(fn($t) => $t->name ?? $t, $result['tool_calls']) : [],
                    'iterations' => $result['iterations'] ?? 1,
                    'finish_reason' => $result['finish_reason'] instanceof \Prism\Prism\Enums\FinishReason
                        ? $result['finish_reason']->name
                        : ($result['finish_reason'] ?? 'unknown'),
                    'response_time_ms' => round($responseTime),
                    'from_cache' => false,
                    'optimized_prompts' => true, // Indicador de que usa prompts optimizados
                ],
            ];

        } catch (\Exception $e) {
            Log::error('Error en AgentEngineService::processDirectTest', [
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'response' => 'Lo siento, hubo un error al procesar tu mensaje. Por favor intenta nuevamente.',
            ];
        }
    }

    /**
     * Analiza el mensaje del usuario para determinar si necesita usar una herramienta
     * Devuelve el nombre de la herramienta y los parámetros que la IA generó
     */
    protected function analyzeToolNeeds(string $userMessage, array $toolsData, string $systemPrompt): array
    {
        try {
            // Construir lista de herramientas disponibles para la IA
            $toolsList = "HERRAMIENTAS DISPONIBLES:\n\n";
            foreach ($toolsData as $tool) {
                $toolsList .= "- {$tool['name']}: {$tool['description']}\n";
                if (!empty($tool['parameters'])) {
                    $toolsList .= "  Parámetros: " . json_encode($tool['parameters'], JSON_UNESCAPED_UNICODE) . "\n";
                }
            }

            $analysisPrompt = <<<EOT
Eres un asistente que analiza mensajes y decide si se debe usar una herramienta.

{$toolsList}

TU TAREA:
Analiza el siguiente mensaje del usuario y determina:
1. Si necesita usar una herramienta de las disponibles
2. Qué herramienta usar
3. Qué parámetros pasarle

Mensaje del usuario: "{$userMessage}"

RESPUESTA (solo JSON, sin texto adicional):
{
  "needs_tool": true/false,
  "tool_name": "nombre de la herramienta o null",
  "parameters": {param1: valor1, ...} o {},
  "reasoning": "breve explicación de por qué se necesita o no la herramienta"
}

EJEMPLOS:
- Usuario: "que precio tenes el arroz"
  Respuesta: {"needs_tool": true, "tool_name": "buscar_productos", "parameters": {"query": "arroz"}, "reasoning": "El usuario quiere saber el precio del arroz"}

- Usuario: "hola, como estas?"
  Respuesta: {"needs_tool": false, "tool_name": null, "parameters": {}, "reasoning": "Es un saludo, no necesita buscar información"}
EOT;

            $response = Prism::text()
                ->using('deepseek', 'deepseek-chat')
                ->withPrompt($analysisPrompt)
                ->asText();

            Log::info('AI tool analysis', ['response' => $response->text]);

            // Extraer JSON de la respuesta
            // Buscar el primer objeto JSON completo (que puede tener saltos de línea)
            $jsonText = null;
            $braceCount = 0;
            $startPos = -1;

            for ($i = 0; $i < strlen($response->text); $i++) {
                if ($response->text[$i] === '{') {
                    if ($braceCount === 0) {
                        $startPos = $i;
                    }
                    $braceCount++;
                } elseif ($response->text[$i] === '}') {
                    $braceCount--;
                    if ($braceCount === 0 && $startPos >= 0) {
                        $jsonText = substr($response->text, $startPos, $i - $startPos + 1);
                        break;
                    }
                }
            }

            if ($jsonText) {
                $decision = json_decode($jsonText, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    return [
                        'needs_tool' => $decision['needs_tool'] ?? false,
                        'tool_name' => $decision['tool_name'] ?? null,
                        'parameters' => $decision['parameters'] ?? [],
                        'reasoning' => $decision['reasoning'] ?? '',
                    ];
                }
            }

            // Si no pudo parsear JSON, devolver que no necesita tool
            return [
                'needs_tool' => false,
                'tool_name' => null,
                'parameters' => [],
            ];

        } catch (\Exception $e) {
            Log::warning('Error in analyzeToolNeeds', ['error' => $e->getMessage()]);
            return [
                'needs_tool' => false,
                'tool_name' => null,
                'parameters' => [],
            ];
        }
    }

    /**
     * Formatea el resultado de una herramienta para pasárselo a la IA
     */
    protected function formatToolResult(string $toolName, array $toolResult): string
    {
        $output = "=== RESULTADO DE {$toolName} ===\n";

        if (!empty($toolResult['data'])) {
            $output .= "Datos obtenidos: " . json_encode($toolResult['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } else {
            $output .= "No se encontraron resultados.";
        }

        $output .= "\n=== FIN DE RESULTADOS ===\n";

        return $output;
    }

    /**
     * Formatea el resultado cuando la búsqueda no devuelve datos
     */
    protected function formatEmptyResult(string $toolName, array $parameters): string
    {
        $paramsText = json_encode($parameters, JSON_UNESCAPED_UNICODE);

        return "=== RESULTADO DE {$toolName} ===\n" .
               "La búsqueda se ejecutó correctamente pero NO se encontraron resultados.\n" .
               "Parámetros de búsqueda: {$paramsText}\n" .
               "=== FIN DE RESULTADOS ===\n" .
               "\nINSTRUCCIONES PARA LA IA: " .
               "Informa al usuario que no se encontró lo que busca y sugiere alternativas. " .
               "No digas que hubo un error técnico, solo que no hay resultados para esa búsqueda.";
    }

    /**
     * Formatea el resultado cuando hay un error en la ejecución de la herramienta
     */
    protected function formatErrorResult(string $toolName, string $errorMessage): string
    {
        return "=== ERROR EN {$toolName} ===\n" .
               "Error al ejecutar la herramienta: {$errorMessage}\n" .
               "=== FIN DE ERROR ===\n" .
               "\nINSTRUCCIONES PARA LA IA: " .
               "Informa al usuario que hubo un problema temporal al buscar la información. " .
               "Sugiere contacting por teléfono o WhatsApp. No muestres el mensaje de error técnico al usuario.";
    }

    /**
     * Cargar las herramientas de un agente y convertirlas a Tools de Prism
     *
     * Este método carga las herramientas configuradas del agente y las convierte
     * en objetos Prism Tool para Function Calling.
     *
     * @param \App\Models\AiAgent $agent
     * @param int $vendorId
     * @return array Array de Prism Tools
     */
    protected function loadAgentTools(\App\Models\AiAgent $agent, int $vendorId): array
    {
        $tools = [];

        try {
            $industryToolService = app(\App\Services\IndustryToolService::class);

            // 🔮 FASE 1D: Corregido - Usar getToolsForAgent en lugar de getToolsForIndustry
            // Según el nuevo diseño, TODAS las herramientas son personalizadas por el agente
            $agentTools = $industryToolService->getToolsForAgent($agent);

            if (empty($agentTools)) {
                Log::info('⚠️ No tools found for agent', [
                    'agent_id' => $agent->id,
                    'agent_name' => $agent->name,
                    'industry_type' => $agent->industry_type,
                ]);
                return $tools;
            }

            $toolDescriptions = $agent->tool_descriptions ?? [];

            foreach ($agentTools as $toolData) {
                $toolName = $toolData['name'];
                $description = $toolData['description'] ?? $toolData['display_name'] ?? $toolData['user_description'];

                // Usar llm_description si está disponible (enriquecida por IA)
                if (!empty($toolData['llm_description'])) {
                    $description = $toolData['llm_description'];
                }

                // Crear handler que ejecuta directamente la herramienta del agente
                $handler = function (array $arguments) use ($toolName, $agent, $vendorId) {
                    $industryToolService = app(\App\Services\IndustryToolService::class);
                    $result = $industryToolService->executeToolForAgent(
                        toolName: $toolName,
                        parameters: $arguments,
                        agentId: $agent->id,
                        vendorId: $vendorId
                    );

                    if ($result['success']) {
                        return $result['data'] ?? $result;
                    } else {
                        return [
                            'error' => true,
                            'message' => $result['error'] ?? 'Error al ejecutar la herramienta',
                        ];
                    }
                };

                // Crear la herramienta de Prism
                $prismTool = \Prism\Prism\Facades\Tool::as($toolName)
                    ->for($description);

                // Agregar parámetros si existen
                $parametersSchema = $toolData['parameters'] ?? $toolData['parameters_schema'] ?? [];
                if (!empty($parametersSchema) && isset($parametersSchema['type'])) {
                    $schema = $this->convertJsonSchemaToPrismSchema($parametersSchema);
                    $prismTool = $prismTool->withParameter($schema, false);
                }

                // Asignar el handler
                $prismTool = $prismTool->using($handler);

                $tools[] = $prismTool;
            }

            Log::info('✅ Agent tools loaded successfully', [
                'agent_id' => $agent->id,
                'agent_name' => $agent->name,
                'vendor_id' => $vendorId,
                'tools_count' => count($tools),
                'tool_names' => array_column($agentTools, 'name'),
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error loading agent tools', [
                'agent_id' => $agent->id,
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return $tools;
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
}
