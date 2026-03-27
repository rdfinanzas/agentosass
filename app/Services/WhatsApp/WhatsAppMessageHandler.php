<?php

namespace App\Services\WhatsApp;

use App\Models\AiAgentChannel;
use App\Services\ConversationProcessorService;
use App\Services\WhatsApp\Contracts\WhatsAppChannelInterface;
use Illuminate\Support\Facades\Log;

class WhatsAppMessageHandler
{
    protected ConversationProcessorService $conversationProcessor;

    public function __construct(ConversationProcessorService $conversationProcessor)
    {
        $this->conversationProcessor = $conversationProcessor;
    }

    public function handleIncomingMessage(array $messageData): array
    {
        try {
            $normalized = $this->normalizeMessage($messageData);

            Log::info('WhatsAppMessageHandler: Processing message', [
                'channel' => $normalized['channel'] ?? 'unknown',
                'from' => $normalized['from'] ?? 'unknown',
            ]);

            $result = $this->conversationProcessor->processMessage($normalized);

            if ($result['success'] && !empty($result['response'])) {
                $this->sendResponse($normalized, $result['response']);
            }

            return [
                'success' => true,
                'processed' => true,
            ];
        } catch (\Exception $e) {
            Log::error('WhatsAppMessageHandler: Error processing message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function normalizeMessage(array $messageData): array
    {
        $channel = $messageData['channel'] ?? 'whatsapp';
        
        return [
            'channel' => $channel,
            'sender_id' => $messageData['from'] ?? $messageData['sender'] ?? '',
            'recipient_id' => $messageData['to'] ?? $messageData['recipient'] ?? '',
            'message' => $messageData['message'] ?? $messageData['text'] ?? '',
            'message_id' => $messageData['message_id'] ?? $messageData['key']['id'] ?? null,
            'timestamp' => $messageData['timestamp'] ?? now()->timestamp,
            'type' => $messageData['type'] ?? 'text',
            'attachments' => $messageData['attachments'] ?? [],
            'instance' => $messageData['instance'] ?? null,
        ];
    }

    protected function sendResponse(array $originalMessage, string $responseText): void
    {
        try {
            $channelType = $originalMessage['channel'];
            $to = $originalMessage['sender_id'];
            $instance = $originalMessage['instance'] ?? null;

            // Buscar el canal correcto según el tipo
            $channelQuery = AiAgentChannel::where('is_active', true)
                ->where('connection_status', 'connected');

            if ($channelType === 'evolution_api' && $instance) {
                // Para Evolution API, buscar por instance_name en platform_config
                $channel = $channelQuery->where('channel_type', 'evolution_api')
                    ->whereJsonContains('platform_config->instance_name', $instance)
                    ->first();
            } else {
                $channel = $channelQuery->where('channel_type', $channelType)
                    ->first();
            }

            if (!$channel) {
                Log::warning('WhatsAppMessageHandler: No active channel found', [
                    'channel_type' => $channelType,
                    'instance' => $instance,
                ]);
                return;
            }

            $adapter = WhatsAppChannelFactory::create($channel);
            $result = $adapter->sendTextMessage($to, $responseText);

            Log::info('WhatsAppMessageHandler: Response sent', [
                'to' => $to,
                'channel' => $channelType,
                'success' => $result['success'] ?? false,
            ]);
        } catch (\Exception $e) {
            Log::error('WhatsAppMessageHandler: Error sending response', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
