<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AgentSimulatorMessage
 *
 * Modelo para mensajes individuales de una sesión de simulación.
 * Almacena información detallada de cada interacción con el agente.
 *
 * @package App\Models
 */
class AgentSimulatorMessage extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'agent_simulator_messages';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'agent_simulator_session_id',
        'direction',
        'content',
        'role',
        'tokens_used',
        'tool_calls',
        'intention_detected',
        'confidence_score',
        'debug_info',
        'created_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tokens_used' => 'integer',
        'tool_calls' => 'array',
        'debug_info' => 'array',
        'confidence_score' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    /**
     * Get the session that owns the message.
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AgentSimulatorSession::class, 'agent_simulator_session_id');
    }

    /**
     * Create an incoming user message.
     *
     * @param int $sessionId
     * @param string $content
     * @param int $tokensUsed
     * @return self
     */
    public static function createIncoming(int $sessionId, string $content, int $tokensUsed = 0): self
    {
        return self::create([
            'agent_simulator_session_id' => $sessionId,
            'direction' => 'incoming',
            'content' => $content,
            'role' => 'user',
            'tokens_used' => $tokensUsed,
            'created_at' => now(),
        ]);
    }

    /**
     * Create an outgoing assistant message.
     *
     * @param int $sessionId
     * @param string $content
     * @param int $tokensUsed
     * @param array|null $toolCalls
     * @param string|null $intention
     * @param float|null $confidence
     * @param array|null $debugInfo
     * @return self
     */
    public static function createOutgoing(
        int $sessionId,
        string $content,
        int $tokensUsed = 0,
        ?array $toolCalls = null,
        ?string $intention = null,
        ?float $confidence = null,
        ?array $debugInfo = null
    ): self {
        return self::create([
            'agent_simulator_session_id' => $sessionId,
            'direction' => 'outgoing',
            'content' => $content,
            'role' => 'assistant',
            'tokens_used' => $tokensUsed,
            'tool_calls' => $toolCalls,
            'intention_detected' => $intention,
            'confidence_score' => $confidence,
            'debug_info' => $debugInfo,
            'created_at' => now(),
        ]);
    }

    /**
     * Check if this message involved tool execution.
     *
     * @return bool
     */
    public function hasToolCalls(): bool
    {
        return !empty($this->tool_calls);
    }

    /**
     * Get tool calls as a readable string.
     *
     * @return string
     */
    public function getToolCallsSummary(): string
    {
        if (!$this->hasToolCalls()) {
            return 'No tools executed';
        }

        $summaries = [];
        foreach ($this->tool_calls as $call) {
            $summaries[] = $call['name'] ?? 'unknown_tool';
        }

        return implode(', ', $summaries);
    }
}
