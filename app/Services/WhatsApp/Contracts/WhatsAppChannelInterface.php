<?php

namespace App\Services\WhatsApp\Contracts;

interface WhatsAppChannelInterface
{
    public function sendTextMessage(string $to, string $message): array;

    public function sendMediaMessage(string $to, string $mediaUrl, string $type): array;

    public function sendAudioMessage(string $to, string $audioUrl): array;
}
