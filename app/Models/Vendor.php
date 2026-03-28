<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Cashier\Billable;
use Laravel\Cashier\Subscription;

class Vendor extends Model
{
    use Billable;

    /**
     * Get the subscriptions for the vendor.
     * Cashier override to use correct foreign key.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'vendor_model__id', '_id')->orderByDesc('created_at');
    }

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'vendors';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = '_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'slug',
        'title', // Note: Database uses 'title', but model may reference 'name' in some places
        'name',
        'email',
        'status',
        'trial_ends_at',
        'ends_at',
        // Configuración del negocio (compartida por todos los agentes)
        'business_description',
        'business_hours',
        'business_location',
        'payment_methods',
        'industry_type',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'trial_ends_at' => 'datetime',
        'ends_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the users for the vendor.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'vendors__id', '_id');
    }

    /**
     * Get the vendor settings.
     */
    public function settings()
    {
        return $this->hasOne(VendorSettings::class, 'vendors__id', '_id');
    }

    /**
     * Get the AI Agent for the vendor.
     */
    public function aiAgent()
    {
        return $this->hasOne(AiAgent::class, 'vendors__id', '_id');
    }

    /**
     * Get the vendor users.
     */
    public function vendorUsers()
    {
        return $this->hasMany(VendorUser::class, 'vendors__id', '_id');
    }

    /**
     * Get the credit record for the vendor.
     */
    public function credit(): HasOne
    {
        return $this->hasOne(VendorCredit::class, 'vendors__id', '_id');
    }

    /**
     * Get the storage subscription for the vendor.
     */
    public function storageSubscription(): HasOne
    {
        return $this->hasOne(VendorStorageSubscription::class, 'vendors__id', '_id');
    }

    /**
     * Get the credit transactions for the vendor.
     */
    public function creditTransactions(): HasMany
    {
        return $this->hasMany(VendorCreditTransaction::class, 'vendors__id', '_id');
    }

    /**
     * Verifica si el vendor tiene la configuración mínima del negocio completa
     */
    public function hasCompleteBusinessConfig(): bool
    {
        // Campos requeridos
        if (empty($this->business_description) || strlen($this->business_description) < 50) {
            return false;
        }

        if (empty($this->industry_type)) {
            return false;
        }

        return true;
    }

    /**
     * Obtiene el porcentaje de completitud de la configuración del negocio
     */
    public function getBusinessConfigCompletion(): array
    {
        $required = [
            'description' => !empty($this->business_description) && strlen($this->business_description) >= 50,
            'industry' => !empty($this->industry_type),
        ];

        $optional = [
            'hours' => !empty($this->business_hours),
            'location' => !empty($this->business_location),
            'payment_methods' => !empty($this->payment_methods),
        ];

        $requiredComplete = count(array_filter($required));
        $requiredTotal = count($required);
        $requiredPercentage = $requiredTotal > 0 ? ($requiredComplete / $requiredTotal) * 100 : 0;

        $optionalComplete = count(array_filter($optional));
        $optionalTotal = count($optional);
        $optionalPercentage = $optionalTotal > 0 ? ($optionalComplete / $optionalTotal) * 100 : 0;

        return [
            'required' => $required,
            'optional' => $optional,
            'required_percentage' => $requiredPercentage,
            'optional_percentage' => $optionalPercentage,
            'is_complete' => $requiredPercentage === 100,
        ];
    }
}
