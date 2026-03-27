<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AiAppointment Model
 *
 * Citas generadas por el sistema QuickSchedule (fallback de IA)
 *
 * @package App\Models
 */
class AiAppointment extends Model
{
    protected $table = 'ai_appointments';

    protected $fillable = [
        'ai_agents__id',
        'contact_id',
        'starts_at',
        'ends_at',
        'reason',
        'status',
        'notes',
    ];

    protected $casts = [
        'ai_agents__id' => 'integer',
        'contact_id' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /**
     * Get the agent that owns the appointment.
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    /**
     * Get the contact for the appointment.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    /**
     * Scope a query to only include pending appointments.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include confirmed appointments.
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    /**
     * Scope a query to only include upcoming appointments.
     */
    public function scopeUpcoming($query)
    {
        return $query->where('starts_at', '>=', now());
    }

    /**
     * Scope a query to only include past appointments.
     */
    public function scopePast($query)
    {
        return $query->where('starts_at', '<', now());
    }

    /**
     * Scope a query to only include appointments for a specific agent.
     */
    public function scopeForAgent($query, int $agentId)
    {
        return $query->where('ai_agents__id', $agentId);
    }

    /**
     * Mark the appointment as confirmed.
     */
    public function markAsConfirmed(): void
    {
        $this->status = 'confirmed';
        $this->save();
    }

    /**
     * Mark the appointment as cancelled.
     */
    public function markAsCancelled(): void
    {
        $this->status = 'cancelled';
        $this->save();
    }

    /**
     * Mark the appointment as completed.
     */
    public function markAsCompleted(): void
    {
        $this->status = 'completed';
        $this->save();
    }

    /**
     * Check if the appointment is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if the appointment is confirmed.
     */
    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    /**
     * Check if the appointment is in the future.
     */
    public function isUpcoming(): bool
    {
        return $this->starts_at && $this->starts_at->isFuture();
    }
}
