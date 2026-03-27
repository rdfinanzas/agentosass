<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppWebhook extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_webhooks';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'vendors__id',
        'webhook_type',
        'payload',
        'processed',
        'headers',
        'status',
        'attempted_at',
        '__data', // Important: stores WebBridge info (is_real_whatsapp, webhook_response_url)
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'payload' => 'array',
        'headers' => 'array',
        '__data' => 'array', // Cast to array for WebBridge data
        'processed' => 'boolean',
        'status' => 'string',
        'attempted_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vendor that owns the webhook.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Remove _uid before saving since table doesn't have this column
        static::creating(function ($model) {
            if (isset($model->attributes['_uid'])) {
                unset($model->attributes['_uid']);
            }
        });
    }
}
