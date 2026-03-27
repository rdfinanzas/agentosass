<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotReply extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'bot_replies';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'vendors__id',
        'name',
        'reply_text',
        'trigger_type',
        'reply_trigger',
        'priority_index',
        'status',
        '__data',
        'bot_flows__id',
        'bot_replies__id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        '__data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vendor that owns the bot reply.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }
}
