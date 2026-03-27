<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MetaWebhookController extends Controller
{
    public function instagram(Request $request)
    {
        if ($request->isMethod('get')) {
            return $this->verifyWebhook($request);
        }

        $payload = $request->input();

        Log::info('Instagram webhook received', ['payload' => $payload]);

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $message) {
                if ($message['message'] ?? false) {
                    $messageData = [
                        'channel' => 'instagram',
                        'sender_id' => $message['sender']['id'] ?? null,
                        'recipient_id' => $message['recipient']['id'] ?? null,
                        'message' => $message['message']['text'] ?? null,
                        'attachments' => $message['message']['attachments'] ?? [],
                        'timestamp' => $message['timestamp'] ?? null,
                    ];

                    if (class_exists(\App\Services\ConversationProcessorService::class)) {
                        $processor = app(\App\Services\ConversationProcessorService::class);
                        $processor->processMessage($messageData);
                    }
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    public function messenger(Request $request)
    {
        if ($request->isMethod('get')) {
            return $this->verifyWebhook($request);
        }

        $payload = $request->input();

        Log::info('Messenger webhook received', ['payload' => $payload]);

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $message) {
                if ($message['message'] ?? false) {
                    $messageData = [
                        'channel' => 'messenger',
                        'sender_id' => $message['sender']['id'] ?? null,
                        'recipient_id' => $message['recipient']['id'] ?? null,
                        'message' => $message['message']['text'] ?? null,
                        'attachments' => $message['message']['attachments'] ?? [],
                        'timestamp' => $message['timestamp'] ?? null,
                    ];

                    if (class_exists(\App\Services\ConversationProcessorService::class)) {
                        $processor = app(\App\Services\ConversationProcessorService::class);
                        $processor->processMessage($messageData);
                    }
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    protected function verifyWebhook(Request $request)
    {
        $mode = $request->input('hub_mode');
        $token = $request->input('hub_verify_token');
        $challenge = $request->input('hub_challenge');

        $verifyToken = config('services.meta.webhook_verify_token');

        if ($mode === 'subscribe' && $token === $verifyToken) {
            return response($challenge, 200);
        }

        return response()->json(['error' => 'Forbidden'], 403);
    }
}
