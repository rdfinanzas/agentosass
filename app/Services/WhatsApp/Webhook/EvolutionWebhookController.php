<?php

namespace App\Services\WhatsApp\Webhook;

use App\Http\Controllers\Controller;
use App\Services\WhatsApp\WhatsAppMessageHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EvolutionWebhookController extends Controller
{
    protected WhatsAppMessageHandler $messageHandler;

    public function __construct(WhatsAppMessageHandler $messageHandler)
    {
        $this->messageHandler = $messageHandler;
    }

    public function handle(Request $request, string $instance)
    {
        Log::info('EvolutionWebhookController: Webhook received', [
            'instance' => $instance,
            'payload' => $request->all(),
        ]);

        try {
            $payload = $request->all();
            $event = $payload['event'] ?? '';

            if ($event === 'messages.upsert') {
                $messages = $payload['data']['messages'] ?? [];

                foreach ($messages as $message) {
                    $this->processMessage($instance, $message);
                }
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('EvolutionWebhookController: Error processing webhook', [
                'error' => $e->getMessage(),
                'instance' => $instance,
            ]);

            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    protected function processMessage(string $instance, array $message): void
    {
        $key = $message['key'] ?? [];
        $messageContent = $message['message'] ?? [];
        
        $from = str_replace('@whatsapp.net', '', $key['remoteJid'] ?? '');
        $from = str_replace('@g.us', '', $from);
        
        $text = '';
        if (isset($messageContent['conversation'])) {
            $text = $messageContent['conversation'];
        } elseif (isset($messageContent['extendedTextMessage'])) {
            $text = $messageContent['extendedTextMessage']['text'];
        } elseif (isset($messageContent['text'])) {
            $text = $messageContent['text'];
        }

        if (empty($text)) {
            Log::info('EvolutionWebhookController: Skipping non-text message', [
                'instance' => $instance,
                'message_types' => array_keys($messageContent),
            ]);
            return;
        }

        if (isset($key['fromMe']) && $key['fromMe']) {
            Log::info('EvolutionWebhookController: Skipping outgoing message');
            return;
        }

        $messageData = [
            'channel' => 'evolution_api',
            'from' => $from,
            'message' => $text,
            'message_id' => $key['id'] ?? null,
            'timestamp' => $message['messageTimestamp'] ?? time(),
            'instance' => $instance,
            'type' => 'text',
        ];

        Log::info('EvolutionWebhookController: Processing message', [
            'from' => $from,
            'text' => $text,
            'instance' => $instance,
        ]);

        $this->messageHandler->handleIncomingMessage($messageData);
    }
}
