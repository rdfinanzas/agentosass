<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAgentChannel extends Model
{
    protected $table = 'ai_agent_channels';

    protected $fillable = [
        'ai_agents__id',
        'channel_type',
        'phone_number_id',
        'instagram_account_id',
        'page_id',
        'is_active',
        'platform_config',
        'access_token_encrypted',
        'webhook_url',
        'webhook_secret',
        'connection_status',
        'last_message_at',
        'last_webhook_at',
        'connected_at',
        'disconnected_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'platform_config' => 'array',
        'last_message_at' => 'datetime',
        'last_webhook_at' => 'datetime',
        'connected_at' => 'datetime',
        'disconnected_at' => 'datetime',
    ];

    protected $appends = [
        'channel_type_label',
        'connection_status_label',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    public function getChannelTypeLabelAttribute(): string
    {
        return match ($this->channel_type) {
            'whatsapp' => 'WhatsApp Cloud API',
            'instagram' => 'Instagram',
            'messenger' => 'Facebook Messenger',
            'evolution_api' => 'Evolution API',
            default => 'Desconocido',
        };
    }

    public function getConnectionStatusLabelAttribute(): string
    {
        return match ($this->connection_status) {
            'connected' => 'Conectado',
            'disconnected' => 'Desconectado',
            'error' => 'Error',
            'pending' => 'Pendiente',
            default => 'Desconocido',
        };
    }

    public function setAccessTokenAttribute($value)
    {
        $this->attributes['access_token_encrypted'] = encrypt($value);
    }

    public function getAccessTokenAttribute()
    {
        if (!isset($this->attributes['access_token_encrypted'])) {
            return null;
        }

        try {
            return decrypt($this->attributes['access_token_encrypted']);
        } catch (\Exception $e) {
            return null;
        }
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeConnected($query)
    {
        return $query->where('connection_status', 'connected');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('channel_type', $type);
    }

    public function markAsConnected(): void
    {
        $this->update([
            'connection_status' => 'connected',
            'connected_at' => now(),
        ]);
    }

    public function markAsDisconnected(): void
    {
        $this->update([
            'connection_status' => 'disconnected',
            'disconnected_at' => now(),
        ]);
    }

    public function markAsError(string $errorMessage = null): void
    {
        $updateData = [
            'connection_status' => 'error',
        ];

        if ($errorMessage) {
            $config = $this->platform_config ?? [];
            $config['last_error'] = $errorMessage;
            $config['last_error_at'] = now()->toIso8601String();
            $updateData['platform_config'] = $config;
        }

        $this->update($updateData);
    }

    public function updateLastMessageAt(): void
    {
        $this->update(['last_message_at' => now()]);
    }

    public function updateLastWebhookAt(): void
    {
        $this->update(['last_webhook_at' => now()]);
    }

    /**
     * Get the channel identifier based on channel type
     */
    public function getChannelIdentifierAttribute(): ?string
    {
        return match ($this->channel_type) {
            'whatsapp' => $this->phone_number_id,
            'instagram' => $this->instagram_account_id,
            'messenger' => $this->page_id,
            'evolution_api' => $this->platform_config['instance_name'] ?? null,
            default => null,
        };
    }

    /**
     * Scope to search channels by type and identifier
     */
    public function scopeWithIdentifier($query, string $channelType, string $identifier)
    {
        $column = match ($channelType) {
            'whatsapp' => 'phone_number_id',
            'instagram' => 'instagram_account_id',
            'messenger' => 'page_id',
            'evolution_api' => null,
            default => null,
        };

        if ($column) {
            return $query->where($column, $identifier);
        }

        if ($channelType === 'evolution_api') {
            return $query->whereJsonContains('platform_config->instance_name', $identifier);
        }

        return $query;
    }
}
