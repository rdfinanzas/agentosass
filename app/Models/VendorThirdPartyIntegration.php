<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

/**
 * VendorThirdPartyIntegration Model
 *
 * Almacena las credenciales y configuraciones de integraciones con terceros
 * (Shopify, WooCommerce, MercadoLibre, etc.) para un vendor.
 *
 * @package App\Models
 */
class VendorThirdPartyIntegration extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'vendor_third_party_integrations';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vendors__id',
        'uid',
        'provider',
        'api_key',
        'api_secret',
        'access_token',
        'refresh_token',
        'credentials_json',
        'shop_url',
        'store_id',
        'provider_config',
        'is_active',
        'is_verified',
        'last_verified_at',
        'verification_error',
        'total_requests',
        'failed_requests',
        'last_used_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'vendors__id' => 'integer',
        'credentials_json' => 'array',
        'provider_config' => 'array',
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
        'last_verified_at' => 'datetime',
        'total_requests' => 'integer',
        'failed_requests' => 'integer',
        'last_used_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'provider_label',
        'status_label',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'api_key',
        'api_secret',
        'access_token',
        'refresh_token',
        'credentials_json',
    ];

    /**
     * Get the vendor that owns the integration.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Get the tools that use this integration.
     */
    public function tools(): HasMany
    {
        return $this->hasMany(AiAgentTool::class, 'third_party_integration_id');
    }

    /**
     * Get label for provider.
     */
    public function getProviderLabelAttribute(): string
    {
        return match ($this->provider) {
            'shopify' => 'Shopify',
            'woocommerce' => 'WooCommerce',
            'mercadolibre' => 'MercadoLibre',
            'tiendanube' => 'TiendaNube',
            'google_analytics' => 'Google Analytics',
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'whatsapp_business' => 'WhatsApp Business',
            'stripe' => 'Stripe',
            'mercado_pago' => 'Mercado Pago',
            'custom' => 'Personalizado',
            default => 'Desconocido',
        };
    }

    /**
     * Get label for status.
     */
    public function getStatusLabelAttribute(): string
    {
        if (!$this->is_active) {
            return 'Inactiva';
        }

        if (!$this->is_verified) {
            return 'No Verificada';
        }

        return 'Activa y Verificada';
    }

    /**
     * Get the provider configuration from catalog.
     */
    public function getProviderCatalogConfig(): ?array
    {
        $catalog = config('integrations_catalog.providers', []);
        return $catalog[$this->provider] ?? null;
    }

    /**
     * Get the provider icon.
     */
    public function getProviderIconAttribute(): string
    {
        $config = $this->getProviderCatalogConfig();
        return $config['icon'] ?? 'fas fa-plug';
    }

    /**
     * Get the provider category.
     */
    public function getProviderCategoryAttribute(): ?string
    {
        $config = $this->getProviderCatalogConfig();
        return $config['category'] ?? null;
    }

    /**
     * Check if the integration is verified and active.
     */
    public function isReady(): bool
    {
        return $this->is_active && $this->is_verified;
    }

    /**
     * Check if the integration needs refresh token.
     */
    public function needsRefreshToken(): bool
    {
        return in_array($this->provider, ['shopify', 'mercadolibre', 'facebook', 'instagram'])
            && !empty($this->refresh_token);
    }

    /**
     * Increment the total requests count.
     */
    public function incrementTotalRequests(): bool
    {
        $this->total_requests++;
        $this->last_used_at = now();
        return $this->save();
    }

    /**
     * Increment the failed requests count.
     */
    public function incrementFailedRequests(): bool
    {
        $this->failed_requests++;
        return $this->save();
    }

    /**
     * Mark as verified.
     */
    public function markAsVerified(?string $error = null): bool
    {
        $this->is_verified = is_null($error);
        $this->last_verified_at = now();
        $this->verification_error = $error;
        return $this->save();
    }

    /**
     * Get the success rate.
     */
    public function getSuccessRateAttribute(): float
    {
        if ($this->total_requests === 0) {
            return 0.0;
        }

        $failed = $this->failed_requests ?? 0;
        $successful = $this->total_requests - $failed;

        return round(($successful / $this->total_requests) * 100, 2);
    }

    /**
     * Scope to only include active integrations.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to only include verified integrations.
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope to only include ready integrations (active and verified).
     */
    public function scopeReady(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_verified', true);
    }

    /**
     * Scope to filter by provider.
     */
    public function scopeByProvider(Builder $query, string $provider): Builder
    {
        return $query->where('provider', $provider);
    }

    /**
     * Scope to filter by vendor.
     */
    public function scopeForVendor(Builder $query, int $vendorId): Builder
    {
        return $query->where('vendors__id', $vendorId);
    }

    /**
     * Scope to search integrations by shop URL or store ID.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search) {
            $q->where('shop_url', 'like', "%{$search}%")
                ->orWhere('store_id', 'like', "%{$search}%");
        });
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

        // Auto-encrypt sensitive fields before saving
        static::saving(function ($model) {
            if (!empty($model->api_key)) {
                // You can implement encryption here if needed
                // $model->api_key = encrypt($model->api_key);
            }

            if (!empty($model->api_secret)) {
                // You can implement encryption here if needed
                // $model->api_secret = encrypt($model->api_secret);
            }

            if (!empty($model->access_token)) {
                // You can implement encryption here if needed
                // $model->access_token = encrypt($model->access_token);
            }

            if (!empty($model->refresh_token)) {
                // You can implement encryption here if needed
                // $model->refresh_token = encrypt($model->refresh_token);
            }
        });

        // Auto-decrypt after retrieving
        static::retrieved(function ($model) {
            if (!empty($model->api_key)) {
                // You can implement decryption here if needed
                // $model->api_key = decrypt($model->api_key);
            }

            if (!empty($model->api_secret)) {
                // You can implement decryption here if needed
                // $model->api_secret = decrypt($model->api_secret);
            }

            if (!empty($model->access_token)) {
                // You can implement decryption here if needed
                // $model->access_token = decrypt($model->access_token);
            }

            if (!empty($model->refresh_token)) {
                // You can implement decryption here if needed
                // $model->refresh_token = decrypt($model->refresh_token);
            }
        });
    }
}
