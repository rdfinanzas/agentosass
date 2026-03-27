<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimulatorMessage extends Model
{
    protected $table = 'simulator_messages';
    public $timestamps = false;

    protected $fillable = [
        'simulator_session_id',
        'direction',
        'message_content',
        'message_type',
        'tools_executed',
        'api_calls',
        'intention_detected',
        'debug_info',
        'created_at',
    ];

    protected $casts = [
        'tools_executed' => 'array',
        'api_calls' => 'array',
        'intention_detected' => 'array',
        'debug_info' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Relationship with Simulator Session
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(SimulatorSession::class, 'simulator_session_id');
    }

    /**
     * Scope: Incoming messages (user to bot)
     */
    public function scopeIncoming($query)
    {
        return $query->where('direction', 'incoming');
    }

    /**
     * Scope: Outgoing messages (bot to user)
     */
    public function scopeOutgoing($query)
    {
        return $query->where('direction', 'outgoing');
    }

    /**
     * Check if this is an incoming message
     */
    public function isIncoming(): bool
    {
        return $this->direction === 'incoming';
    }

    /**
     * Check if this is an outgoing message
     */
    public function isOutgoing(): bool
    {
        return $this->direction === 'outgoing';
    }

    /**
     * Create incoming message
     */
    public static function createIncoming(int $sessionId, string $content, string $type = 'text'): self
    {
        return self::create([
            'simulator_session_id' => $sessionId,
            'direction' => 'incoming',
            'message_content' => $content,
            'message_type' => $type,
            'created_at' => now(),
        ]);
    }

    /**
     * Create outgoing message with debug info
     */
    public static function createOutgoing(
        int $sessionId,
        string $content,
        ?array $toolsExecuted = null,
        ?array $apiCalls = null,
        ?array $debugInfo = null
    ): self {
        return self::create([
            'simulator_session_id' => $sessionId,
            'direction' => 'outgoing',
            'message_content' => $content,
            'message_type' => 'text',
            'tools_executed' => $toolsExecuted,
            'api_calls' => $apiCalls,
            'debug_info' => $debugInfo,
            'created_at' => now(),
        ]);
    }
}
