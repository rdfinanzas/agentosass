<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactCustomField extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'contact_custom_fields';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'vendors__id',
        'field_name',
        'field_type',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the values for the custom field.
     */
    public function values(): HasMany
    {
        return $this->hasMany(ContactCustomFieldValue::class, 'contact_custom_fields__id', '_id');
    }
}
