<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstagramContact extends Model
{
    protected $table = 'instagram_contacts';

    protected $fillable = [
        'vendors__id',
        'uid',
        'instagram_id',
        'username',
        'full_name',
        'profile_pic_url',
        'bio',
        'phone_number',
        'email',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = [
        'name_initials',
        '_uid',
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

    public function getUidAttribute(): string
    {
        return $this->attributes['uid'] ?? '';
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    public function messageLogs(): HasMany
    {
        return $this->hasMany(InstagramMessageLog::class, 'instagram_contacts__id');
    }
}
