<?php

namespace App\Services;

use App\Models\AiAgentConversation;
use App\Models\AiAgentMessage;
use App\Models\AiAgent;
use App\Models\Contact;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Conversation State Service
 *
 * Gestiona los estados de las conversaciones multi-turnos
 *
 * @package App\Services
 */
class ConversationStateService
{
    /**
     * Estados de conversación
     */
    const STATE_GREETING = 'greeting';
    const STATE_UNDERSTANDING = 'understanding';
    const STATE_CONSULTING = 'consulting';
    const STATE_OFFERING = 'offering';
    const STATE_CAPTURING = 'capturing';
    const STATE_PAYMENT = 'payment';
    const STATE_FULFILLMENT = 'fulfillment';
    const STATE_CLOSING = 'closing';

    /**
     * Estados del cliente
     */
    const CUSTOMER_NEW = 'new';
    const CUSTOMER_IDENTIFIED = 'identified';
    const CUSTOMER_BROWSING = 'browsing';
    const CUSTOMER_SELECTING = 'selecting';
    const CUSTOMER_PURCHASING = 'purchasing';
    const CUSTOMER_WAITING = 'waiting';
    const CUSTOMER_CONFIRMED = 'confirmed';
    const CUSTOMER_SERVED = 'served';

    /**
     * Obtener o crear conversación
     */
    public function getOrCreateConversation(
        int $vendorId,
        int $contactId,
        ?string $sessionId = null
    ): AiAgentConversation {
        // Buscar conversación activa existente
        $conversation = AiAgentConversation::where('vendors__id', $vendorId)
            ->where('contacts__id', $contactId)
            ->where('status', 'active')
            ->first();

        if (!$conversation) {
            // Crear nueva conversación
            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('is_active', true)
                ->first();

            $conversation = AiAgentConversation::create([
                'vendors__id' => $vendorId,
                'ai_agents__id' => $agent?->id,
                'contacts__id' => $contactId,
                'session_id' => $sessionId ?? $this->generateSessionId(),
                'status' => 'active',
                'conversation_state' => self::STATE_GREETING,
                'customer_state' => self::CUSTOMER_NEW,
                'metadata' => [
                    'first_time' => true,
                    'products_viewed' => [],
                    'cart' => [],
                ],
                'last_message_at' => now(),
            ]);

            Log::info('New conversation created', [
                'conversation_id' => $conversation->id,
                'vendor_id' => $vendorId,
                'contact_id' => $contactId,
            ]);
        }

        return $conversation;
    }

    /**
     * Actualizar estado de conversación
     */
    public function updateState(
        int $conversationId,
        ?string $conversationState = null,
        ?string $customerState = null,
        ?array $metadata = null
    ): void {
        $updateData = [];

        if ($conversationState) {
            $updateData['conversation_state'] = $conversationState;
        }

        if ($customerState) {
            $updateData['customer_state'] = $customerState;
        }

        if ($metadata) {
            $conversation = AiAgentConversation::find($conversationId);
            $currentMetadata = $conversation->metadata ?? [];
            $updateData['metadata'] = array_merge($currentMetadata, $metadata);
        }

        if (!empty($updateData)) {
            AiAgentConversation::where('id', $conversationId)->update($updateData);
        }

        Log::info('Conversation state updated', [
            'conversation_id' => $conversationId,
            'conversation_state' => $conversationState,
            'customer_state' => $customerState,
        ]);
    }

    /**
     * Agregar mensaje a la conversación
     */
    public function addMessage(
        int $conversationId,
        string $role,
        string $content,
        ?string $intention = null,
        ?array $toolsUsed = null,
        ?array $apiCalls = null,
        ?array $toolResults = null,
        ?int $tokensUsed = 0
    ): AiAgentMessage {
        $message = AiAgentMessage::create([
            'ai_agent_conversations__id' => $conversationId,
            'role' => $role,
            'content' => $content,
            'intention' => $intention,
            'tool_calls' => $toolsUsed,
            'tool_results' => $toolResults,
            'analytics' => $apiCalls ? ['api_calls' => $apiCalls] : null,
            'tokens_used' => $tokensUsed,
        ]);

        // Actualizar contadores de la conversación
        $conversation = AiAgentConversation::find($conversationId);
        $conversation->increment('message_count');
        if ($toolsUsed) {
            $conversation->increment('tool_call_count');
        }
        if ($tokensUsed > 0) {
            $conversation->increment('total_tokens_used', $tokensUsed);
        }
        $conversation->update(['last_message_at' => now()]);

        return $message;
    }

    /**
     * Obtener historial de mensajes
     */
    public function getHistory(int $conversationId, int $limit = 20): array
    {
        return AiAgentMessage::where('ai_agent_conversations__id', $conversationId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($message) {
                return [
                    'role' => $message->role,
                    'content' => $message->content,
                    'intention' => $message->intention,
                    'tools_used' => $message->tool_calls,
                    'created_at' => $message->created_at?->toIso8601String(),
                ];
            })
            ->reverse()
            ->values()
            ->toArray();
    }

    /**
     * Marcar conversación como completada
     */
    public function complete(int $conversationId, ?string $summary = null): void
    {
        $updateData = [
            'status' => 'completed',
            'conversation_state' => self::STATE_CLOSING,
        ];

        if ($summary) {
            $updateData['summary'] = $summary;
        }

        AiAgentConversation::where('id', $conversationId)->update($updateData);

        Log::info('Conversation completed', [
            'conversation_id' => $conversationId,
            'summary' => $summary,
        ]);
    }

    /**
     * Marcar conversación como abandonada
     */
    public function markAsAbandoned(int $conversationId): void
    {
        AiAgentConversation::where('id', $conversationId)->update([
            'status' => 'archived',
            'conversation_state' => self::STATE_CLOSING,
            'customer_state' => self::CUSTOMER_NEW,
        ]);

        Log::info('Conversation marked as abandoned', [
            'conversation_id' => $conversationId,
        ]);
    }

    /**
     * Avanzar al siguiente estado según workflow
     */
    public function advanceState(int $conversationId, string $industryType): string
    {
        $conversation = AiAgentConversation::find($conversationId);
        $currentState = $conversation->conversation_state ?? self::STATE_GREETING;

        $workflow = $this->getWorkflow($industryType);
        $currentIndex = array_search($currentState, $workflow);

        if ($currentIndex !== false && $currentIndex < count($workflow) - 1) {
            $nextState = $workflow[$currentIndex + 1];
            $this->updateState($conversationId, $nextState);
            return $nextState;
        }

        return $currentState;
    }

    /**
     * Obtener workflow según industria
     */
    protected function getWorkflow(string $industryType): array
    {
        return match ($industryType) {
            'pharmacy' => [
                self::STATE_GREETING,
                self::STATE_UNDERSTANDING,
                self::STATE_CONSULTING,
                self::STATE_OFFERING,
                self::STATE_CAPTURING,
                self::STATE_PAYMENT,
                self::STATE_FULFILLMENT,
                self::STATE_CLOSING,
            ],
            'clinic', 'sanatorio' => [
                self::STATE_GREETING,
                self::STATE_UNDERSTANDING,
                self::STATE_CONSULTING,
                self::STATE_CAPTURING,
                self::STATE_CLOSING,
            ],
            'restaurant' => [
                self::STATE_GREETING,
                self::STATE_UNDERSTANDING,
                self::STATE_CONSULTING,
                self::STATE_CAPTURING,
                self::STATE_PAYMENT,
                self::STATE_FULFILLMENT,
                self::STATE_CLOSING,
            ],
            'retail', 'kiosco' => [
                self::STATE_GREETING,
                self::STATE_UNDERSTANDING,
                self::STATE_CONSULTING,
                self::STATE_OFFERING,
                self::STATE_CAPTURING,
                self::STATE_PAYMENT,
                self::STATE_FULFILLMENT,
                self::STATE_CLOSING,
            ],
            'services' => [
                self::STATE_GREETING,
                self::STATE_UNDERSTANDING,
                self::STATE_CONSULTING,
                self::STATE_CAPTURING,
                self::STATE_CLOSING,
            ],
            default => [
                self::STATE_GREETING,
                self::STATE_UNDERSTANDING,
                self::STATE_CLOSING,
            ],
        };
    }

    /**
     * Generar session ID único
     */
    protected function generateSessionId(): string
    {
        return 'conv-' . Str::random(16) . '-' . time();
    }

    /**
     * Obtener conversación activa
     */
    public function getActiveConversation(int $vendorId, int $contactId): ?AiAgentConversation
    {
        return AiAgentConversation::where('vendors__id', $vendorId)
            ->where('contacts__id', $contactId)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Obtener metadata de conversación
     */
    public function getMetadata(int $conversationId, string $key = null): mixed
    {
        $conversation = AiAgentConversation::find($conversationId);
        if ($key) {
            return data_get($conversation->metadata, $key);
        }
        return $conversation->metadata;
    }

    /**
     * Actualizar metadata de conversación
     */
    public function setMetadata(int $conversationId, string $key, mixed $value): void
    {
        $conversation = AiAgentConversation::find($conversationId);
        $metadata = $conversation->metadata ?? [];
        data_set($metadata, $key, $value);
        $conversation->update(['metadata' => $metadata]);
    }

    /**
     * Verificar si es primera vez del cliente
     */
    public function isFirstTime(int $conversationId): bool
    {
        return $this->getMetadata($conversationId, 'first_time') ?? true;
    }
}
