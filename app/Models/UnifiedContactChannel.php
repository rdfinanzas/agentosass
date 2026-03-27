<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnifiedContactChannel extends Model
{
    protected $table = 'unified_contact_channels';

    protected $fillable = [
        'unified_contacts__id',
        'channel_type',
        'channel_contact_id',
        'channel_contact_uid',
        'channel_specific_id',
        'channel_username',
        'is_active',
        'is_primary',
        'linked_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_primary' => 'boolean',
        'linked_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = [
        'icon',
        'label',
    ];

    public function getIconAttribute(): string
    {
        return match ($this->channel_type) {
            'whatsapp' => '<i class="fab fa-whatsapp text-success"></i>',
            'instagram' => '<i class="fab fa-instagram text-warning"></i>',
            'messenger' => '<i class="fab fa-facebook-messenger text-primary"></i>',
            default => '<i class="fas fa-comment"></i>',
        };
    }

    public function getLabelAttribute(): string
    {
        return match ($this->channel_type) {
            'whatsapp' => 'WhatsApp',
            'instagram' => 'Instagram',
            'messenger' => 'Messenger',
            default => ucfirst($this->channel_type),
        };
    }

    public function whatsappContact()
    {
        return $this->belongsTo(Contact::class, 'channel_contact_id');
    }

    public function instagramContact()
    {
        return $this->belongsTo(InstagramContact::class, 'channel_contact_id');
    }

    public function messengerContact()
    {
        return $this->belongsTo(MessengerContact::class, 'channel_contact_id');
    }

    public function unifiedContact(): BelongsTo
    {
        return $this->belongsTo(UnifiedContact::class, 'unified_contacts__id');
    }
}

