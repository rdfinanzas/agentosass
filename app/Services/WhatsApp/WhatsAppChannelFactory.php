<?php

namespace App\Services\WhatsApp;

use App\Models\AiAgentChannel;
use App\Services\WhatsApp\Adapters\MetaWhatsAppAdapter;
use App\Services\WhatsApp\Adapters\EvolutionWhatsAppAdapter;
use App\Services\WhatsApp\Contracts\WhatsAppChannelInterface;
use Illuminate\Support\Facades\Log;

class WhatsAppChannelFactory
{
    public static function create(AiAgentChannel $channel): WhatsAppChannelInterface
    {
        return match ($channel->channel_type) {
            'whatsapp' => new MetaWhatsAppAdapter($channel),
            'evolution_api' => new EvolutionWhatsAppAdapter($channel),
            default => throw new \InvalidArgumentException("Unsupported channel type: {$channel->channel_type}"),
        };
    }

    public static function createByType(string $channelType, array $config): WhatsAppChannelInterface
    {
        $mockChannel = new AiAgentChannel([
            'channel_type' => $channelType,
            'platform_config' => $config,
        ]);

        return self::create($mockChannel);
    }
}
