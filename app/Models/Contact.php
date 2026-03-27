<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Contact extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'contacts';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'vendors__id',
        'wa_id',
        'phone_number',
        'profile_pic_url',
        'first_name',
        'last_name',
        'email',
        'status',
        'messaged_at',
        'unread_messages_count',
        'disable_ai_bot',
        'assigned_users__id',
        'countries__id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'messaged_at' => 'datetime',
        'unread_messages_count' => 'integer',
        'disable_ai_bot' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'full_name',
        'name_initials',
    ];

    /**
     * Get the vendor that owns the contact.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Get the assigned user.
     */
    public function assignedUser(): HasOne
    {
        return $this->hasOne(User::class, '_id', 'assigned_users__id');
    }

    /**
     * Get the country of the contact.
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'countries__id', '_id');
    }

    /**
     * Get the custom field values for the contact.
     */
    public function customFieldValues(): HasMany
    {
        return $this->hasMany(ContactCustomFieldValue::class, 'contacts__id', '_id');
    }

    /**
     * Get the message logs for the contact.
     */
    public function messageLogs(): HasMany
    {
        return $this->hasMany(WhatsAppMessageLog::class, 'contacts__id', '_id');
    }

    /**
     * Get the groups for the contact.
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(ContactGroup::class, 'group_contacts', 'contacts__id', 'contact_groups__id');
    }

    /**
     * Get the last message for the contact.
     */
    public function lastMessage(): HasOne
    {
        return $this->hasOne(WhatsAppMessageLog::class, 'contacts__id', '_id')
            ->latest('messaged_at');
    }

    /**
     * Prepare and get contact full name.
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn(mixed $value, array $attributes) => (($attributes['first_name'] ?? '') . ' ' . ($attributes['last_name'] ?? '')),
        );
    }

    /**
     * Get the initials of the full name.
     */
    protected function nameInitials(): Attribute
    {
        return Attribute::make(function(mixed $value, array $attributes) {
            $nameParts = explode(' ', trim(($attributes['first_name'] ?? '') . ' ' . ($attributes['last_name'] ?? '')));
            return mb_substr(array_shift($nameParts) ?? '', 0, 1) . mb_substr(array_pop($nameParts) ?? '', 0, 1);
        });
    }

    /**
     * Prepare and get contact whatsapp number.
     */
    protected function whatsappNumber(): Attribute
    {
        return Attribute::make(
            get: fn(mixed $value, array $attributes) => $attributes['wa_id'],
        );
    }
}
