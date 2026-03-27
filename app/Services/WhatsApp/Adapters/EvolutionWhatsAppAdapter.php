<?php

namespace App\Services\WhatsApp\Adapters;

use App\Models\AiAgentChannel;
use App\Services\WhatsApp\Contracts\WhatsAppChannelInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EvolutionWhatsAppAdapter implements WhatsAppChannelInterface
{
    protected AiAgentChannel $channel;
    protected string $apiUrl;
    protected string $apiKey;
    protected string $instanceName;

    public function __construct(AiAgentChannel $channel)
    {
        $this->channel = $channel;
        
        $config = $channel->platform_config ?? [];
        $this->apiUrl = rtrim($config['api_url'] ?? '', '/');
        $this->apiKey = $config['api_key'] ?? '';
        $this->instanceName = $config['instance_name'] ?? '';
    }

    protected function getHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
        ];
    }

    public function sendTextMessage(string $to, string $message): array
    {
        try {
            $url = "{$this->apiUrl}/api/message/sendText/{$this->instanceName}";

            $response = Http::withHeaders($this->getHeaders())
                ->timeout(30)
                ->post($url, [
                    'number' => $to,
                    'text' => $message,
                ]);

            if ($response->successful()) {
                Log::info('EvolutionWhatsAppAdapter: Text message sent', [
                    'to' => $to,
                    'response' => $response->json(),
                ]);

                return [
                    'success' => true,
                    'message_id' => $response->json('key.id') ?? uniqid('evo_'),
                    'message' => $message,
                ];
            }

            Log::error('EvolutionWhatsAppAdapter: Failed to send text message', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'error' => $response->json('message', 'Failed to send message'),
            ];
        } catch (\Exception $e) {
            Log::error('EvolutionWhatsAppAdapter: Exception sending text message', [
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
            $url = "{$this->apiUrl}/api/message/sendMedia/{$this->instanceName}";

            $mediaData = [
                'number' => $to,
                'media' => $mediaUrl,
            ];

            $endpoint = match ($type) {
                'image' => 'sendImage',
                'video' => 'sendVideo',
                'document' => 'sendDocument',
                default => 'sendMedia',
            };

            $url = "{$this->apiUrl}/api/message/{$endpoint}/{$this->instanceName}";

            $response = Http::withHeaders($this->getHeaders())
                ->timeout(30)
                ->post($url, $mediaData);

            if ($response->successful()) {
                Log::info('EvolutionWhatsAppAdapter: Media message sent', [
                    'to' => $to,
                    'type' => $type,
                ]);

                return [
                    'success' => true,
                    'message_id' => $response->json('key.id') ?? uniqid('evo_'),
                    'type' => $type,
                ];
            }

            Log::error('EvolutionWhatsAppAdapter: Failed to send media message', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'error' => $response->json('message', 'Failed to send media'),
            ];
        } catch (\Exception $e) {
            Log::error('EvolutionWhatsAppAdapter: Exception sending media message', [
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
        try {
            $url = "{$this->apiUrl}/api/message/sendAudio/{$this->instanceName}";

            $response = Http::withHeaders($this->getHeaders())
                ->timeout(30)
                ->post($url, [
                    'number' => $to,
                    'audio' => $audioUrl,
                ]);

            if ($response->successful()) {
                Log::info('EvolutionWhatsAppAdapter: Audio message sent', [
                    'to' => $to,
                ]);

                return [
                    'success' => true,
                    'message_id' => $response->json('key.id') ?? uniqid('evo_'),
                ];
            }

            Log::error('EvolutionWhatsAppAdapter: Failed to send audio message', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'error' => $response->json('message', 'Failed to send audio'),
            ];
        } catch (\Exception $e) {
            Log::error('EvolutionWhatsAppAdapter: Exception sending audio message', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function testConnection(): array
    {
        try {
            $url = "{$this->apiUrl}/api/instance/connect/{$this->instanceName}";

            $response = Http::withHeaders($this->getHeaders())
                ->timeout(10)
                ->get($url);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json('message', 'Connection failed'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
