<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstagramMessageLog extends Model
{
    protected $table = 'instagram_message_logs';

    protected $fillable = [
        'vendors__id',
        'uid',
        'instagram_contacts__id',
        'is_incoming_message',
        'message',
        'message_type',
        'attachment_url',
        'status',
        'messaged_at',
        '__data',
    ];

    protected $casts = [
        'is_incoming_message' => 'boolean',
        'messaged_at' => 'datetime',
        '__data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(InstagramContact::class, 'instagram_contacts__id');
    }
}
