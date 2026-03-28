<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiModel extends Model
{
    use HasFactory;

    protected $table = 'ai_models';

    protected $fillable = [
        'name',
        'provider',
        'model_id',
        'type',
        'input_price_per_1k',
        'output_price_per_1k',
        'max_tokens',
        'capabilities',
        'base_url',
        'api_key_config_key',
        'is_active',
        'is_default',
        'display_order',
        'description',
    ];

    protected $casts = [
        'input_price_per_1k' => 'decimal:6',
        'output_price_per_1k' => 'decimal:6',
        'capabilities' => 'array',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(AiModelAssignment::class, 'ai_model_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByProvider($query, string $provider)
    {
        return $query->where('provider', $provider);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function getCostPerToken(bool $isInput = true): float
    {
        $price = $isInput ? $this->input_price_per_1k : $this->output_price_per_1k;
        return $price / 1000;
    }

    public function calculateCost(int $inputTokens, int $outputTokens): float
    {
        $inputCost = ($inputTokens * $this->input_price_per_1k) / 1000;
        $outputCost = ($outputTokens * $this->output_price_per_1k) / 1000;
        return $inputCost + $outputCost;
    }

    public function calculateCostWithMargin(int $inputTokens, int $outputTokens, float $marginPercent = 20): float
    {
        $baseCost = $this->calculateCost($inputTokens, $outputTokens);
        $marginMultiplier = 1 + ($marginPercent / 100);
        return $baseCost * $marginMultiplier;
    }

    public function supportsCapability(string $capability): bool
    {
        if (empty($this->capabilities)) {
            return false;
        }
        return in_array($capability, $this->capabilities);
    }

    public static function getDefaultForType(string $type): ?self
    {
        return self::byType($type)->where('is_default', true)->first()
            ?? self::byType($type)->active()->first();
    }
}
