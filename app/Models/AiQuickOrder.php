<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AiQuickOrder Model
 *
 * Pedidos rápidos generados por el sistema QuickOrder (fallback de IA)
 *
 * @package App\Models
 */
class AiQuickOrder extends Model
{
    protected $table = 'ai_quick_orders';

    protected $fillable = [
        'ai_agents__id',
        'contact_id',
        'status_summary',
        'items_extracted',
        'estimated_total',
        'status',
        'delivery_address',
        'notes',
    ];

    protected $casts = [
        'ai_agents__id' => 'integer',
        'contact_id' => 'integer',
        'items_extracted' => 'array',
        'estimated_total' => 'decimal:2',
    ];

    /**
     * Get the agent that owns the order.
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    /**
     * Get the contact for the order.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    /**
     * Scope a query to only include new orders.
     */
    public function scopeNew($query)
    {
        return $query->where('status', 'new');
    }

    /**
     * Scope a query to only include processing orders.
     */
    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }

    /**
     * Scope a query to only include completed orders.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include cancelled orders.
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Scope a query to only include orders for a specific agent.
     */
    public function scopeForAgent($query, int $agentId)
    {
        return $query->where('ai_agents__id', $agentId);
    }

    /**
     * Mark the order as processing.
     */
    public function markAsProcessing(): void
    {
        $this->status = 'processing';
        $this->save();
    }

    /**
     * Mark the order as completed.
     */
    public function markAsCompleted(): void
    {
        $this->status = 'completed';
        $this->save();
    }

    /**
     * Mark the order as cancelled.
     */
    public function markAsCancelled(): void
    {
        $this->status = 'cancelled';
        $this->save();
    }

    /**
     * Check if the order is new.
     */
    public function isNew(): bool
    {
        return $this->status === 'new';
    }

    /**
     * Check if the order is processing.
     */
    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    /**
     * Calculate the estimated total from items.
     */
    public function calculateTotal(): void
    {
        $total = 0;
        $items = $this->items_extracted ?? [];

        foreach ($items as $item) {
            $quantity = $item['quantity'] ?? 1;
            $price = $item['price'] ?? 0;
            $total += $quantity * $price;
        }

        $this->estimated_total = $total;
        $this->save();
    }

    /**
     * Get the count of items in the order.
     */
    public function getItemsCount(): int
    {
        return count($this->items_extracted ?? []);
    }

    /**
     * Get a formatted summary of the order.
     */
    public function getFormattedSummary(): string
    {
        if ($this->status_summary) {
            return $this->status_summary;
        }

        $items = $this->items_extracted ?? [];
        if (empty($items)) {
            return 'Sin items';
        }

        $summary = 'Pedido: ';
        $itemNames = [];

        foreach ($items as $item) {
            $name = $item['name'] ?? 'Producto';
            $qty = $item['quantity'] ?? 1;
            $itemNames[] = "{$name} x{$qty}";
        }

        $summary .= implode(', ', $itemNames);

        if ($this->estimated_total > 0) {
            $summary .= " - Total: \${$this->estimated_total}";
        }

        return $summary;
    }
}
