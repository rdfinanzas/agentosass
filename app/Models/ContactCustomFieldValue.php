<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactCustomFieldValue extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'contact_custom_field_values';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'contacts__id',
        'contact_custom_fields__id',
        'value',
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
     * Get the custom field that owns the value.
     */
    public function customField(): BelongsTo
    {
        return $this->belongsTo(ContactCustomField::class, 'contact_custom_fields__id', '_id');
    }

    /**
     * Get the contact that owns the value.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contacts__id', '_id');
    }
}
