<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MetaPlatformService
{
    protected $graphApiVersion;
    protected $accessToken;

    public function __construct(string $accessToken = null)
    {
        $this->graphApiVersion = config('services.meta.graph_api_version', 'v18.0');
        $this->accessToken = $accessToken ?? config('services.meta.default_access_token');
    }

    public function sendInstagramMessage(string $igBusinessId, string $recipientId, string $message): array
    {
        $url = "https://graph.facebook.com/{$this->graphApiVersion}/{$igBusinessId}/messages";

        $response = Http::post($url, [
            'recipient' => ['id' => $recipientId],
            'message' => ['text' => $message]
        ], [
            'Authorization' => 'Bearer ' . $this->accessToken
        ]);

        return $response->json();
    }

    public function getInstagramConversations(string $igBusinessId): array
    {
        $url = "https://graph.facebook.com/{$this->graphApiVersion}/{$igBusinessId}/conversations";

        $response = Http::get($url, [
            'fields' => 'participants,messages,unread_count',
            'access_token' => $this->accessToken
        ]);

        return $response->json();
    }

    public function sendMessengerMessage(string $pageId, string $recipientId, string $message): array
    {
        $url = "https://graph.facebook.com/{$this->graphApiVersion}/{$pageId}/messages";

        $response = Http::post($url, [
            'recipient' => ['id' => $recipientId],
            'message' => ['text' => $message]
        ], [
            'Authorization' => 'Bearer ' . $this->accessToken
        ]);

        return $response->json();
    }

    public function subscribeWebhook(string $pageId, string $webhookUrl): bool
    {
        $url = "https://graph.facebook.com/{$this->graphApiVersion}/{$pageId}/subscribed_apps";

        $response = Http::post($url, [
            'callback_url' => $webhookUrl,
            'fields' => ['messages', 'messaging_postbacks'],
            'access_token' => $this->accessToken
        ]);

        return $response->successful();
    }

    public function verifyWebhook(string $mode, string $token, string $verifyToken): bool
    {
        return $mode === 'subscribe' && $token === $verifyToken;
    }
}
