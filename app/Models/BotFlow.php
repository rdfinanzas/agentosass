<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotFlow extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'bot_flows';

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
        'vendors__id',
        'title',
        'start_trigger',
        'status',
        'flow_data',
        '__data',
        '_uid',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'flow_data' => 'array',
        '__data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vendor that owns the bot flow.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }
}
