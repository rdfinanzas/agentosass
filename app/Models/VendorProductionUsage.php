<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * VendorProductionUsage
 *
 * Modelo para tracking mensual del uso de PRODUCCIÓN (conversaciones reales con clientes).
 * El LÍMITE de tokens/conversaciones viene del plan del vendor (config/lw-plans.php),
 * este modelo solo registra el consumo mensual.
 *
 * NOTA: Este modelo es para conversaciones REALES con clientes, NO para el simulador.
 * El simulador usa AgentSimulatorUsage en su lugar.
 *
 * @package App\Models
 */
class VendorProductionUsage extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'vendor_production_usage';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vendors__id',
        'month',
        'conversations_count',
        'total_tokens_used',
        'meta_messages_sent',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'conversations_count' => 'integer',
        'total_tokens_used' => 'integer',
        'meta_messages_sent' => 'integer',
    ];

    /**
     * Disable timestamps for this model
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * Get the vendor that owns the usage record.
     */
    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    /**
     * Increment usage (conversation with tokens and optional meta messages).
     *
     * @param int $tokens
     * @param int $metaMessages
     * @return bool
     */
    public function incrementUsage(int $tokens, int $metaMessages = 0): bool
    {
        return $this->update([
            'conversations_count' => $this->conversations_count + 1,
            'total_tokens_used' => $this->total_tokens_used + $tokens,
            'meta_messages_sent' => $this->meta_messages_sent + $metaMessages,
        ]);
    }

    /**
     * Get or create usage record for a specific month.
     *
     * @param int $vendorId
     * @param string $month Format: YYYY-MM
     * @return self
     */
    public static function getOrCreate(int $vendorId, string $month): self
    {
        return self::firstOrCreate(
            ['vendors__id' => $vendorId, 'month' => $month],
            [
                'conversations_count' => 0,
                'total_tokens_used' => 0,
                'meta_messages_sent' => 0,
            ]
        );
    }
}
