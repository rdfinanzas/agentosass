<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * AgentSimulatorSession
 *
 * Modelo para sesiones de simulación de AI Agent.
 * Cada sesión representa una conversación de prueba con un agente.
 *
 * @package App\Models
 */
class AgentSimulatorSession extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'agent_simulator_sessions';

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
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vendors__id',
        'ai_agents__id',
        'session_id',
        'mode',
        'message_count',
        'tokens_used',
        'tools_executed',
        'status',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'message_count' => 'integer',
        'tokens_used' => 'integer',
        'tools_executed' => 'integer',
        'metadata' => 'array',
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array<int, string>
     */
    protected $dates = [
        'created_at',
        'updated_at',
    ];

    /**
     * Get the vendor that owns the session.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    /**
     * Get the AI agent for this session.
     */
    public function aiAgent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    /**
     * Get all messages for this session.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(AgentSimulatorMessage::class, 'agent_simulator_session_id');
    }

    /**
     * Create a new session with unique ID.
     *
     * @param int $vendorId
     * @param int $agentId
     * @param string $mode
     * @return self
     */
    public static function createNew(int $vendorId, int $agentId, string $mode = 'sandbox'): self
    {
        return self::create([
            'vendors__id' => $vendorId,
            'ai_agents__id' => $agentId,
            'session_id' => strtoupper('sim_' . Str::random(16)),
            'mode' => $mode,
            'status' => 'active',
        ]);
    }

    /**
     * Update session stats after a message exchange.
     *
     * @param int $tokensUsed
     * @param int $toolsExecuted
     * @return bool
     */
    public function updateStats(int $tokensUsed, int $toolsExecuted = 0): bool
    {
        return $this->update([
            'message_count' => $this->message_count + 2, // user + assistant
            'tokens_used' => $this->tokens_used + $tokensUsed,
            'tools_executed' => $this->tools_executed + $toolsExecuted,
        ]);
    }

    /**
     * Mark session as completed.
     *
     * @return bool
     */
    public function markAsCompleted(): bool
    {
        return $this->update(['status' => 'completed']);
    }

    /**
     * Mark session as error.
     *
     * @return bool
     */
    public function markAsError(): bool
    {
        return $this->update(['status' => 'error']);
    }
}
