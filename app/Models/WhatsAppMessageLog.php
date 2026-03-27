<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppMessageLog extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_message_logs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        '_id',
        '_uid',
        'vendors__id',
        'contacts__id',
        'campaigns__id',
        'message',                    // Columna real en la BD (antes message_content)
        'status',
        'messaged_at',
        'is_incoming_message',
        'wamid',                      // Columna real en la BD (antes wa_message_id)
        'wab_phone_number_id',
        'contact_wa_id',
        'is_forwarded',
        'replied_to_whatsapp_message_logs__uid',
        'messaged_by_users__id',
        'is_system_message',
        '__data',
        'created_at',
        'updated_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'messaged_at' => 'datetime',
        'is_incoming_message' => 'boolean',
        '__data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vendor that owns the message log.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Get the contact that owns the message log.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contacts__id', '_id');
    }
}
