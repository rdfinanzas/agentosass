<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Appointment Model
 *
 * Represents a basic appointment/schedule created by the fallback QuickSchedule tool.
 * Used when external calendar APIs are not configured.
 */
class Appointment extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'appointments';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vendors__id',
        'ai_agents__id',
        'contacts__id',
        'uid',
        'appointment_time',
        'status',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'vendors__id' => 'integer',
        'ai_agents__id' => 'integer',
        'contacts__id' => 'integer',
        'appointment_time' => 'datetime',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the vendor that owns the appointment.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    /**
     * Get the AI agent that created the appointment.
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    /**
     * Get the contact associated with the appointment.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contacts__id');
    }

    /**
     * Scope to only include pending appointments.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to only include confirmed appointments.
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    /**
     * Scope to only include cancelled appointments.
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Scope to only include completed appointments.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope to get upcoming appointments.
     */
    public function scopeUpcoming($query)
    {
        return $query->where('appointment_time', '>=', now())
            ->whereIn('status', ['pending', 'confirmed'])
            ->orderBy('appointment_time');
    }

    /**
     * Scope to get past appointments.
     */
    public function scopePast($query)
    {
        return $query->where('appointment_time', '<', now())
            ->orderBy('appointment_time', 'desc');
    }

    /**
     * Scope to filter by vendor.
     */
    public function scopeForVendor($query, $vendorId)
    {
        return $query->where('vendors__id', $vendorId);
    }

    /**
     * Check if appointment is upcoming.
     */
    public function isUpcoming(): bool
    {
        return $this->appointment_time->isFuture()
            && in_array($this->status, ['pending', 'confirmed']);
    }

    /**
     * Check if appointment is in the past.
     */
    public function isPast(): bool
    {
        return $this->appointment_time->isPast();
    }

    /**
     * Check if appointment is pending confirmation.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if appointment is confirmed.
     */
    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    /**
     * Mark appointment as confirmed.
     */
    public function markAsConfirmed(): bool
    {
        return $this->update(['status' => 'confirmed']);
    }

    /**
     * Mark appointment as cancelled.
     */
    public function markAsCancelled(): bool
    {
        return $this->update(['status' => 'cancelled']);
    }

    /**
     * Mark appointment as completed.
     */
    public function markAsCompleted(): bool
    {
        return $this->update(['status' => 'completed']);
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Generate UID automatically
        static::creating(function ($model) {
            if (empty($model->uid)) {
                $model->uid = \YesSecurity::generateUid();
            }
        });
    }
}
