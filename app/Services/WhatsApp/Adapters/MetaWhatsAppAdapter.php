<?php

namespace App\Services\WhatsApp\Adapters;

use App\Models\AiAgentChannel;
use App\Services\WhatsApp\Contracts\WhatsAppChannelInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaWhatsAppAdapter implements WhatsAppChannelInterface
{
    protected AiAgentChannel $channel;
    protected string $accessToken;
    protected string $phoneNumberId;
    protected string $apiVersion;

    public function __construct(AiAgentChannel $channel)
    {
        $this->channel = $channel;
        $this->accessToken = $channel->access_token;
        $this->phoneNumberId = $channel->phone_number_id;
        $this->apiVersion = config('services.whatsapp.api_version', 'v21.0');
    }

    public function sendTextMessage(string $to, string $message): array
    {
        try {
            $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => [
                        'body' => $message,
                    ],
                ]);

            if ($response->successful()) {
                Log::info('MetaWhatsAppAdapter: Text message sent', [
                    'to' => $to,
                    'message_id' => $response->json('messages.0.id'),
                ]);

                return [
                    'success' => true,
                    'message_id' => $response->json('messages.0.id'),
                    'message' => $message,
                ];
            }

            Log::error('MetaWhatsAppAdapter: Failed to send text message', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'error' => $response->json('error.message', 'Failed to send message'),
            ];
        } catch (\Exception $e) {
            Log::error('MetaWhatsAppAdapter: Exception sending text message', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function sendMediaMessage(string $to, string $mediaUrl, string $type = 'image'): array
    {
        try {
            $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

            $mediaTypes = [
                'image' => 'image',
                'video' => 'video',
                'document' => 'document',
                'audio' => 'audio',
            ];

            $messagingType = $mediaTypes[$type] ?? 'image';

            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => $messagingType,
                    $messagingType => [
                        'link' => $mediaUrl,
                    ],
                ]);

            if ($response->successful()) {
                Log::info('MetaWhatsAppAdapter: Media message sent', [
                    'to' => $to,
                    'type' => $type,
                    'message_id' => $response->json('messages.0.id'),
                ]);

                return [
                    'success' => true,
                    'message_id' => $response->json('messages.0.id'),
                    'type' => $type,
                ];
            }

            Log::error('MetaWhatsAppAdapter: Failed to send media message', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'error' => $response->json('error.message', 'Failed to send media'),
            ];
        } catch (\Exception $e) {
            Log::error('MetaWhatsAppAdapter: Exception sending media message', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function sendAudioMessage(string $to, string $audioUrl): array
    {
        return $this->sendMediaMessage($to, $audioUrl, 'audio');
    }
}
