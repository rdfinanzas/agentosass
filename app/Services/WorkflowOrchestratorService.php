<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiAgentConversation;
use App\Services\AI\PromptLayerBuilderService;
use App\Services\AI\DefaultToolsService;
use App\Services\AI\NativeToolsService;
use Illuminate\Support\Facades\Log;

/**
 * Workflow Orchestrator Service (Refactorizado)
 *
 * Orquesta los workflows usando IA y la arquitectura de prompts en capas.
 * La responsabilidad de decidir el flujo ahora está en la IA, no en reglas rígidas.
 *
 * @package App\Services
 */
class WorkflowOrchestratorService
{
    protected PromptLayerBuilderService $promptLayerBuilder;
    protected AiAgentService $aiAgentService;
    protected ConversationStateService $conversationStateService;
    protected CustomerProfileService $customerProfileService;
    protected IndustryToolService $industryToolService;
    protected DefaultToolsService $defaultToolsService;
    protected NativeToolsService $nativeToolsService;

    public function __construct(
        PromptLayerBuilderService $promptLayerBuilder,
        AiAgentService $aiAgentService,
        ConversationStateService $conversationStateService,
        CustomerProfileService $customerProfileService,
        IndustryToolService $industryToolService,
        DefaultToolsService $defaultToolsService,
        NativeToolsService $nativeToolsService
    ) {
        $this->promptLayerBuilder = $promptLayerBuilder;
        $this->aiAgentService = $aiAgentService;
        $this->conversationStateService = $conversationStateService;
        $this->customerProfileService = $customerProfileService;
        $this->industryToolService = $industryToolService;
        $this->defaultToolsService = $defaultToolsService;
        $this->nativeToolsService = $nativeToolsService;
    }

    /**
     * Ejecutar workflow completo usando IA
     *
     * @param int $conversationId
     * @param string $message
     * @param int $vendorId
     * @return array Respuesta generada
     */
    public function executeWorkflow(
        int $conversationId,
        string $message,
        int $vendorId
    ): array {
        $conversation = AiAgentConversation::find($conversationId);

        if (!$conversation) {
            return [
                'success' => false,
                'error' => 'Conversación no encontrada',
            ];
        }

        // 1. Obtener agente activo del vendor
        $agent = AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', true)
            ->first();

        if (!$agent) {
            return [
                'success' => false,
                'error' => 'No hay un agente IA activo para este vendor',
            ];
        }

        try {
            // 2. Obtener herramientas disponibles para el agente
            $tools = $this->loadAgentTools($agent);

            // 3. Construir prompt con la arquitectura de capas
            $layeredPrompt = $this->promptLayerBuilder->buildLayeredPrompt($agent, $tools);

            // 4. Cargar historial de mensajes de la conversación
            $initialMessages = $this->loadConversationHistory($conversation);

            // 5. Llamar a AiAgentService con el prompt construido
            $response = $this->aiAgentService->generateResponseWithToolLoop(
                prompt: $message,
                systemPrompt: $layeredPrompt,
                tools: $tools,
                vendorId: $vendorId,
                initialMessages: $initialMessages,
                agentId: $agent->id
            );

            // 6. Actualizar estado de la conversación si corresponde
            if ($response['conversation_completed'] ?? false) {
                $this->conversationStateService->complete(
                    $conversationId,
                    'Conversación completada por IA'
                );
            }

            return $response;

        } catch (\Exception $e) {
            Log::error('Error en WorkflowOrchestratorService', [
                'error' => $e->getMessage(),
                'conversation_id' => $conversationId,
                'vendor_id' => $vendorId,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Error al procesar la solicitud: ' . $e->getMessage(),
                'response' => 'Lo siento, tuve un problema al procesar tu solicitud. Por favor intenta nuevamente.',
            ];
        }
    }

    /**
     * Cargar las herramientas disponibles para un agente
     *
     * @param AiAgent $agent
     * @return array
     */
    protected function loadAgentTools(AiAgent $agent): array
    {
        $tools = [];

        // 1. Herramientas NATIVAS del sistema (basado en enabled_tools y role_type)
        $nativeTools = $this->nativeToolsService->getNativeToolsForAgent($agent);
        $tools = array_merge($tools, $nativeTools);

        // 2. Herramientas específicas de la industria (legacy - compatibilidad)
        $industryTools = $this->industryToolService->getToolsForIndustry($agent->industry_type);
        $tools = array_merge($tools, $industryTools);

        // 3. Herramientas del agente (tool_apis) - personalizadas vía API
        if (!empty($agent->tool_apis) && is_array($agent->tool_apis)) {
            foreach ($agent->tool_apis as $toolName => $toolConfig) {
                if (!empty($toolConfig['enabled'])) {
                    $tools[] = [
                        'name' => $toolName,
                        'description' => $toolConfig['description'] ?? "Herramienta: {$toolName}",
                        'config' => $toolConfig,
                    ];
                }
            }
        }

        // 4. Herramientas de fallback si están configuradas
        if ($agent->hasFallbackTool('quick_schedule')) {
            $tools[] = [
                'name' => 'quick_schedule',
                'description' => 'Agendar una cita/turno (sistema básico de agendamiento)',
                'type' => 'fallback',
            ];
        }

        if ($agent->hasFallbackTool('quick_order')) {
            $tools[] = [
                'name' => 'quick_order',
                'description' => 'Tomar un pedido básico (notifica al negocio)',
                'type' => 'fallback',
            ];
        }

        if ($agent->hasFallbackTool('internal_knowledge')) {
            $tools[] = [
                'name' => 'internal_knowledge',
                'description' => 'Buscar en la base de conocimiento del negocio',
                'type' => 'fallback',
            ];
        }

        Log::info('WorkflowOrchestratorService::loadAgentTools', [
            'agent_id' => $agent->id,
            'native_tools_count' => count($nativeTools),
            'industry_tools_count' => count($industryTools),
            'fallback_tools_count' => count(array_filter($tools, fn($t) => ($t['type'] ?? '') === 'fallback')),
            'total_tools_count' => count($tools),
        ]);

        return $tools;
    }

    /**
     * Ejecutar una herramienta de fallback
     *
     * @param AiAgent $agent
     * @param string $toolName
     * @param array $params
     * @return array
     */
    public function executeFallbackTool(AiAgent $agent, string $toolName, array $params): array
    {
        if (!$this->defaultToolsService->hasFallback($agent, $toolName)) {
            return [
                'success' => false,
                'error' => "La herramienta de fallback '{$toolName}' no está configurada para este agente",
            ];
        }

        return $this->defaultToolsService->executeFallback($agent, $toolName, $params);
    }

    /**
     * Cargar historial de mensajes de una conversación
     *
     * @param AiAgentConversation $conversation
     * @param int $limit Máximo número de mensajes a cargar
     * @return array
     */
    protected function loadConversationHistory(AiAgentConversation $conversation, int $limit = 50): array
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
     * Obtener siguiente paso del workflow (para compatibilidad con código legado)
     *
     * @param string $industryType
     * @param string $currentState
     * @return string|null
     */
    public function getNextStep(string $industryType, string $currentState): ?string
    {
        $workflow = $this->getWorkflow($industryType);
        $currentIndex = array_search($currentState, $workflow);

        if ($currentIndex !== false && $currentIndex < count($workflow) - 1) {
            return $workflow[$currentIndex + 1];
        }

        return null;
    }

    /**
     * Obtener workflow completo según industria (para compatibilidad con código legado)
     *
     * @param string $industryType
     * @return array
     */
    protected function getWorkflow(string $industryType): array
    {
        return match ($industryType) {
            'pharmacy' => [
                ConversationStateService::STATE_GREETING,
                ConversationStateService::STATE_UNDERSTANDING,
                ConversationStateService::STATE_CONSULTING,
                ConversationStateService::STATE_OFFERING,
                ConversationStateService::STATE_CAPTURING,
                ConversationStateService::STATE_PAYMENT,
                ConversationStateService::STATE_FULFILLMENT,
                ConversationStateService::STATE_CLOSING,
            ],
            'clinic', 'sanatorio' => [
                ConversationStateService::STATE_GREETING,
                ConversationStateService::STATE_UNDERSTANDING,
                ConversationStateService::STATE_CONSULTING,
                ConversationStateService::STATE_CAPTURING,
                ConversationStateService::STATE_CLOSING,
            ],
            'restaurant' => [
                ConversationStateService::STATE_GREETING,
                ConversationStateService::STATE_UNDERSTANDING,
                ConversationStateService::STATE_CONSULTING,
                ConversationStateService::STATE_CAPTURING,
                ConversationStateService::STATE_PAYMENT,
                ConversationStateService::STATE_FULFILLMENT,
                ConversationStateService::STATE_CLOSING,
            ],
            default => [
                ConversationStateService::STATE_GREETING,
                ConversationStateService::STATE_UNDERSTANDING,
                ConversationStateService::STATE_CLOSING,
            ],
        };
    }

    // ============================================================
    // MÉTODOS DE COMPATIBILIDAD CON CÓDIGO LEGADO
    // ============================================================

    /**
     * Generar respuesta de saludo (legacy - ahora manejado por IA)
     * @deprecated Usar executeWorkflow que maneja todo con IA
     */
    public function generateGreetingResponse(AiAgent $agent, bool $isFirstTime): string
    {
        $baseGreeting = match ($agent->industry_type) {
            'pharmacy' => "¡Hola! 👋 Bienvenido a Farmacia {$agent->name}.",
            'clinic', 'sanatorio' => "¡Hola! 👋 Bienvenido a {$agent->name}.",
            'restaurant' => "¡Hola! 👋 Bienvenido a {$agent->name}.",
            'retail', 'kiosko' => "¡Hola! 👋 Bienvenido a {$agent->name}.",
            'services' => "¡Hola! 👋 Bienvenido a {$agent->name}.",
            default => "¡Hola! 👋",
        };

        if ($isFirstTime) {
            return $baseGreeting . " Es tu primera vez por aquí. ¿En qué puedo ayudarte?";
        }

        return $baseGreeting . " ¿En qué puedo ayudarte hoy?";
    }

    /**
     * Generar respuesta de cierre (legacy - ahora manejado por IA)
     * @deprecated Usar executeWorkflow que maneja todo con IA
     */
    public function generateClosingResponse(AiAgent $agent, AiAgentConversation $conversation): string
    {
        return "¡Gracias por tu compra! 🙏 Si necesitas algo más, no dudes en escribirnos. ¡Te esperamos pronto!";
    }

    /**
     * Generar respuesta genérica (legacy - ahora manejado por IA)
     * @deprecated Usar executeWorkflow que maneja todo con IA
     */
    public function generateGenericResponse(AiAgent $agent, AiAgentConversation $conversation, string $message): string
    {
        $firstName = $this->conversationStateService->getMetadata($conversation->id, 'first_name');

        return match ($agent->industry_type) {
            'pharmacy' => "Hola" . ($firstName ? " {$firstName}" : '') . "! ¿Podrías decirme qué necesitas? Estoy aquí para ayudarte.",
            'clinic', 'sanatorio' => "Hola" . ($firstName ? " {$firstName}" : '') . "! ¿En qué puedo ayudarte hoy?",
            default => "Hola" . ($firstName ? " {$firstName}" : '') . "! ¿En qué puedo ayudarte?",
        };
    }
}
