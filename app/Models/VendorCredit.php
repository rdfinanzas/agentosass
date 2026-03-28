<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorCredit extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'vendor_credits';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'vendors__id',
        'balance',
        'total_spent',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'balance' => 'float',
        'total_spent' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vendor that owns the credit.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Get the credit transactions for this vendor.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(VendorCreditTransaction::class, 'vendors__id', 'vendors__id');
    }

    /**
     * Add credit to the vendor's balance.
     *
     * @param float $amount
     * @param string $description
     * @param array $metadata
     * @return self
     */
    public function addCredit(float $amount, string $description = '', array $metadata = []): self
    {
        $this->balance += $amount;
        $this->save();

        // Create transaction record
        VendorCreditTransaction::create([
            'vendors__id' => $this->vendors__id,
            'type' => 'credit_added',
            'amount' => $amount,
            'description' => $description,
            'metadata' => $metadata,
        ]);

        return $this;
    }

    /**
     * Deduct credit from the vendor's balance.
     *
     * @param float $amount
     * @param int|null $tokens
     * @param string $description
     * @param array $metadata
     * @return bool
     */
    public function deductCredit(float $amount, ?int $tokens = null, string $description = '', array $metadata = []): bool
    {
        if ($this->balance < $amount) {
            return false;
        }

        $this->balance -= $amount;
        $this->total_spent += $amount;
        $this->save();

        // Create transaction record
        VendorCreditTransaction::create([
            'vendors__id' => $this->vendors__id,
            'type' => 'token_consumed',
            'amount' => -$amount,
            'token_count' => $tokens,
            'description' => $description,
            'metadata' => $metadata,
        ]);

        return true;
    }

    /**
     * Check if the vendor has sufficient balance.
     *
     * @param float $amount
     * @return bool
     */
    public function hasBalance(float $amount = 0.01): bool
    {
        return $this->balance >= $amount;
    }

    /**
     * Get the current balance.
     *
     * @return float
     */
    public function getBalance(): float
    {
        return $this->balance;
    }

    /**
     * Check if balance is low (less than threshold).
     *
     * @param float $threshold
     * @return bool
     */
    public function isLowBalance(float $threshold = 1.00): bool
    {
        return $this->balance < $threshold;
    }
}
