<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerProfile extends Model
{
    protected $table = 'customer_profiles';

    protected $fillable = [
        'vendors__id',
        'contacts__id',
        'industry_type',
        'profile_data',
        'preferences',
        'total_orders',
        'total_spent',
        'last_purchase_at',
    ];

    protected $casts = [
        'vendors__id' => 'integer',
        'contacts__id' => 'integer',
        'profile_data' => 'array',
        'preferences' => 'array',
        'total_orders' => 'integer',
        'total_spent' => 'decimal:2',
        'last_purchase_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contacts__id', '_id');
    }

    public function scopeByVendor($query, $vendorId)
    {
        return $query->where('vendors__id', $vendorId);
    }

    public function scopeByIndustry($query, $industryType)
    {
        return $query->where('industry_type', $industryType);
    }

    public function scopeVip($query)
    {
        return $query->where('total_orders', '>=', 10);
    }

    public function incrementOrders(float $amount): void
    {
        $this->increment('total_orders');
        $this->increment('total_spent', $amount);
        $this->update(['last_purchase_at' => now()]);
    }

    public function getProfileData(string $key, mixed $default = null): mixed
    {
        return data_get($this->profile_data, $key, $default);
    }

    public function setProfileData(string $key, mixed $value): void
    {
        $data = $this->profile_data ?? [];
        data_set($data, $key, $value);
        $this->update(['profile_data' => $data]);
    }

    public function getPreference(string $key, mixed $default = null): mixed
    {
        return data_get($this->preferences, $key, $default);
    }

    public function setPreference(string $key, mixed $value): void
    {
        $data = $this->preferences ?? [];
        data_set($data, $key, $value);
        $this->update(['preferences' => $data]);
    }

    public function isFirstTime(): bool
    {
        return $this->total_orders === 0;
    }
}
