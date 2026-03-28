<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class VendorStorageSubscription extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'vendor_storage_subscriptions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'vendors__id',
        'storage_gb',
        'price',
        'billing_cycle_start',
        'billing_cycle_end',
        'status',
        'stripe_subscription_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'storage_gb' => 'integer',
        'price' => 'float',
        'billing_cycle_start' => 'date',
        'billing_cycle_end' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vendor that owns the subscription.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Scope for active subscriptions.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Check if subscription is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Activate the subscription.
     */
    public function activate(): self
    {
        $this->status = 'active';
        $this->billing_cycle_start = Carbon::now();
        $this->billing_cycle_end = Carbon::now()->addMonth();
        $this->save();

        return $this;
    }

    /**
     * Cancel the subscription.
     */
    public function cancel(): self
    {
        $this->status = 'cancelled';
        $this->save();

        return $this;
    }

    /**
     * Get the storage limit in GB.
     */
    public function getStorageLimit(): int
    {
        return $this->storage_gb;
    }

    /**
     * Get the storage limit in MB.
     */
    public function getStorageLimitInMb(): int
    {
        return $this->storage_gb * 1024;
    }

    /**
     * Get total storage limit including free tier.
     */
    public function getTotalStorageLimit(): int
    {
        $freeStorage = (int) getAppSettings('free_storage_gb', 1);
        return $freeStorage + $this->storage_gb;
    }

    /**
     * Get total storage limit in MB including free tier.
     */
    public function getTotalStorageLimitInMb(): int
    {
        return $this->getTotalStorageLimit() * 1024;
    }

    /**
     * Check if subscription is past due.
     */
    public function isPastDue(): bool
    {
        return $this->status === 'past_due';
    }

    /**
     * Mark as past due.
     */
    public function markAsPastDue(): self
    {
        $this->status = 'past_due';
        $this->save();

        return $this;
    }

    /**
     * Renew the subscription for another month.
     */
    public function renew(): self
    {
        $this->billing_cycle_start = Carbon::now();
        $this->billing_cycle_end = Carbon::now()->addMonth();
        $this->status = 'active';
        $this->save();

        return $this;
    }

    /**
     * Get days until next billing cycle.
     */
    public function getDaysUntilRenewal(): int
    {
        if (!$this->billing_cycle_end) {
            return 0;
        }

        return Carbon::now()->diffInDays($this->billing_cycle_end, false);
    }
}
