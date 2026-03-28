<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorCreditTransaction extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'vendor_credit_transactions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'vendors__id',
        'type',
        'amount',
        'token_count',
        'description',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'amount' => 'float',
        'token_count' => 'integer',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vendor that owns the transaction.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Scope for credit added transactions.
     */
    public function scopeCreditAdded($query)
    {
        return $query->where('type', 'credit_added');
    }

    /**
     * Scope for token consumed transactions.
     */
    public function scopeTokenConsumed($query)
    {
        return $query->where('type', 'token_consumed');
    }

    /**
     * Scope for refunds.
     */
    public function scopeRefunds($query)
    {
        return $query->where('type', 'refund');
    }

    /**
     * Check if this is a credit addition.
     */
    public function isCreditAdded(): bool
    {
        return $this->type === 'credit_added';
    }

    /**
     * Check if this is a token consumption.
     */
    public function isTokenConsumed(): bool
    {
        return $this->type === 'token_consumed';
    }

    /**
     * Get formatted amount with sign.
     */
    public function getFormattedAmountAttribute(): string
    {
        $sign = $this->amount >= 0 ? '+' : '';
        return $sign . '$' . number_format($this->amount, 2);
    }
}
