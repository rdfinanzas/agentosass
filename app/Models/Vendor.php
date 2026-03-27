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
}
