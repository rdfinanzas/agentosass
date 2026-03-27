<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnifiedContact extends Model
{
    protected $table = 'unified_contacts';

    protected $fillable = [
        'vendors__id',
        'uid',
        'full_name',
        'email',
        'phone_number',
        'dni',
        'tax_id',
        'source_channel',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = [
        'name_initials',
    ];

    public function getNameInitialsAttribute(): string
    {
        $name = $this->full_name ?? '';
        if (empty($name)) {
            return '?';
        }
        
        $words = explode(' ', trim($name));
        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }
        
        return strtoupper(substr($name, 0, 2));
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    public function channels(): HasMany
    {
        return $this->hasMany(UnifiedContactChannel::class, 'unified_contacts__id');
    }

    public function linkSuggestions(): HasMany
    {
        return $this->hasMany(ContactLinkSuggestion::class, 'unified_contacts__id');
    }
}
