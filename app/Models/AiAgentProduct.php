<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

/**
 * AiAgentProduct Model
 *
 * Productos con precio y stock para herramientas nativas del agente
 *
 * @package App\Models
 */
class AiAgentProduct extends Model
{
    use SoftDeletes;

    protected $table = 'ai_agent_products';

    protected $fillable = [
        'vendors__id',
        'ai_agents__id',
        'name',
        'description',
        'sku',
        'category',
        'price',
        'currency',
        'stock_available',
        'stock_minimum',
        'track_stock',
        'is_active',
        'image_url',
        'metadata',
    ];

    protected $casts = [
        'vendors__id' => 'integer',
        'ai_agents__id' => 'integer',
        'price' => 'decimal:2',
        'stock_available' => 'integer',
        'stock_minimum' => 'integer',
        'track_stock' => 'boolean',
        'is_active' => 'boolean',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = [
        'stock_status',
        'formatted_price',
    ];

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_available', '>', 0);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock_available', '<=', 'stock_minimum');
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('stock_available', '<=', 0);
    }

    public function scopeByVendor(Builder $query, int $vendorId): Builder
    {
        return $query->where('vendors__id', $vendorId);
    }

    public function scopeByAgent(Builder $query, ?int $agentId): Builder
    {
        return $query->where('ai_agents__id', $agentId);
    }

    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%");
        });
    }

    // ============================================
    // ACCESSORS
    // ============================================

    public function getStockStatusAttribute(): string
    {
        if (!$this->track_stock) {
            return 'unlimited';
        }

        if ($this->stock_available <= 0) {
            return 'out_of_stock';
        }

        if ($this->stock_available <= $this->stock_minimum) {
            return 'low_stock';
        }

        return 'in_stock';
    }

    public function getStockStatusLabelAttribute(): string
    {
        return match ($this->stock_status) {
            'unlimited' => 'Sin límite',
            'in_stock' => 'En stock',
            'low_stock' => 'Stock bajo',
            'out_of_stock' => 'Agotado',
            default => 'Desconocido',
        };
    }

    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price, 2, ',', '.');
    }

    // ============================================
    // METHODS
    // ============================================

    /**
     * Verificar si hay stock disponible
     */
    public function hasStock(int $quantity = 1): bool
    {
        if (!$this->track_stock) {
            return true;
        }

        return $this->stock_available >= $quantity;
    }

    /**
     * Reducir stock
     */
    public function reduceStock(int $quantity): bool
    {
        if (!$this->hasStock($quantity)) {
            return false;
        }

        $this->decrement('stock_available', $quantity);
        return true;
    }

    /**
     * Aumentar stock
     */
    public function increaseStock(int $quantity): void
    {
        $this->increment('stock_available', $quantity);
    }

    /**
     * Marcar como activo/inactivo
     */
    public function toggleActive(): void
    {
        $this->is_active = !$this->is_active;
        $this->save();
    }

    /**
     * Obtener categorías disponibles para un vendor
     */
    public static function getCategoriesForVendor(int $vendorId): array
    {
        return self::byVendor($vendorId)
            ->active()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->select('category')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->toArray();
    }

    /**
     * Obtener estadísticas de stock para un vendor
     */
    public static function getStockStatsForVendor(int $vendorId): array
    {
        $query = self::byVendor($vendorId)->active();

        return [
            'total_products' => $query->count(),
            'in_stock' => (clone $query)->inStock()->count(),
            'low_stock' => (clone $query)->lowStock()->count(),
            'out_of_stock' => (clone $query)->outOfStock()->count(),
        ];
    }
}
