<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAgentOrder extends Model
{
    protected $table = 'ai_agent_orders';

    protected $fillable = [
        'vendors__id',
        'contacts__id',
        'conversations__id',
        'order_number',
        'order_type',
        'items',
        'total_amount',
        'currency',
        'payment_status',
        'payment_method',
        'payment_reference',
        'delivery_type',
        'delivery_address',
        'delivery_status',
        'delivery_reference',
        'external_order_id',
        'metadata',
    ];

    protected $casts = [
        'vendors__id' => 'integer',
        'contacts__id' => 'integer',
        'conversations__id' => 'integer',
        'items' => 'array',
        'total_amount' => 'decimal:2',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = [
        'payment_status_label',
        'delivery_status_label',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contacts__id', '_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiAgentConversation::class, 'conversations__id');
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'pending' => 'Pendiente',
            'processing' => 'Procesando',
            'paid' => 'Pagado',
            'failed' => 'Fallido',
            'refunded' => 'Reembolsado',
            default => 'Desconocido',
        };
    }

    public function getDeliveryStatusLabelAttribute(): string
    {
        return match ($this->delivery_status) {
            'pending' => 'Pendiente',
            'processing' => 'Procesando',
            'shipped' => 'Enviado',
            'delivered' => 'Entregado',
            'cancelled' => 'Cancelado',
            default => 'Desconocido',
        };
    }

    public function scopePendingPayment($query)
    {
        return $query->where('payment_status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopePendingDelivery($query)
    {
        return $query->where('delivery_status', 'pending');
    }

    public function scopeByVendor($query, $vendorId)
    {
        return $query->where('vendors__id', $vendorId);
    }

    public function scopeByContact($query, $contactId)
    {
        return $query->where('contacts__id', $contactId);
    }

    public function markAsPaid(string $paymentMethod, ?string $reference = null): void
    {
        $this->update([
            'payment_status' => 'paid',
            'payment_method' => $paymentMethod,
            'payment_reference' => $reference,
        ]);
    }

    public function markAsShipped(string $deliveryReference): void
    {
        $this->update([
            'delivery_status' => 'shipped',
            'delivery_reference' => $deliveryReference,
        ]);
    }

    public function markAsDelivered(): void
    {
        $this->update(['delivery_status' => 'delivered']);
    }

    public function markAsCancelled(): void
    {
        $this->update(['delivery_status' => 'cancelled']);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->order_number)) {
                $model->order_number = 'ORD-' . date('Ymd') . '-' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
