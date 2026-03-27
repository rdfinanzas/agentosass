<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactLinkSuggestion extends Model
{
    protected $table = 'contact_link_suggestions';

    protected $fillable = [
        'vendors__id',
        'contact_a_id',
        'contact_a_type',
        'contact_b_id',
        'contact_b_type',
        'match_reason',
        'match_score',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'match_score' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }
}

