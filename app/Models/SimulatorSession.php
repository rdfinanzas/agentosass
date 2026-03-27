<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimulatorSession extends Model
{
    protected $table = 'simulator_sessions';
    protected $fillable = [
        'vendors__id',
        'created_by',
        'session_id',
        'simulated_phone_number',
        'status',
        'metadata',
        'last_message_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_message_at' => 'datetime',
    ];

    /**
     * Relationship with Vendor
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Relationship with Messages
     */
    public function messages(): HasMany
    {
        return $this->hasMany(SimulatorMessage::class, 'simulator_session_id')
            ->orderBy('created_at', 'asc');
    }

    /**
     * Mark as completed
     */
    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
        ]);
    }

    /**
     * Mark as abandoned
     */
    public function markAsAbandoned(): void
    {
        $this->update([
            'status' => 'abandoned',
        ]);
    }

    /**
     * Update last message timestamp
     */
    public function updateLastMessageAt(): void
    {
        $this->update([
            'last_message_at' => now(),
        ]);
    }

    /**
     * Scope: Active sessions
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope: By vendor
     */
    public function scopeByVendor($query, $vendorId)
    {
        return $query->where('vendors__id', $vendorId);
    }

    /**
     * Scope: By central user
     */
    public function scopeByCentralUser($query, $userId)
    {
        return $query->where('central_users__id', $userId);
    }
}
