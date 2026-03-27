<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AgentSimulatorUsage
 *
 * Modelo para tracking mensual del uso del simulador de AI Agent.
 * El LÍMITE de tokens viene del plan del vendor (config/lw-plans.php),
 * este modelo solo registra el consumo mensual.
 *
 * @package App\Models
 */
class AgentSimulatorUsage extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'agent_simulator_usage';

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
        'month',
        'tokens_used',
        'messages_count',
        'sessions_count',
        'tools_executed',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tokens_used' => 'integer',
        'messages_count' => 'integer',
        'sessions_count' => 'integer',
        'tools_executed' => 'integer',
    ];

    /**
     * Disable timestamps for this model
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * Get the vendor that owns the usage record.
     */
    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    /**
     * Increment token usage.
     *
     * @param int $tokens
     * @param int $messages
     * @param int $tools
     * @return bool
     */
    public function incrementUsage(int $tokens, int $messages = 1, int $tools = 0): bool
    {
        return $this->update([
            'tokens_used' => $this->tokens_used + $tokens,
            'messages_count' => $this->messages_count + $messages,
            'tools_executed' => $this->tools_executed + $tools,
        ]);
    }
}
