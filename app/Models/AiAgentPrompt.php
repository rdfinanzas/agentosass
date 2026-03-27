<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

/**
 * AiAgentPrompt Model
 *
 * Representa un prompt editable para los AI Agents.
 * Los prompts pueden ser globales, por industria, o de patrón (ReAct).
 *
 * @package App\Models
 */
class AiAgentPrompt extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Tipos de prompts disponibles
     */
    const TYPE_GLOBAL = 'global';
    const TYPE_INDUSTRY = 'industry';
    const TYPE_REACT = 'react';
    const TYPE_FORMAT = 'format';

    /**
     * Los atributos que son asignables masivamente.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'type',
        'industry_type',
        'name',
        'content',
        'variables',
        'is_active',
        'version',
        'vendors__id',
    ];

    /**
     * Los atributos que deben ser convertidos.
     *
     * @var array<int, string>
     */
    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
        'version' => 'integer',
        'vendors__id' => 'integer',
    ];

    /**
     * Scope para filtrar prompts activos
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para filtrar por tipo
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope para filtrar por industria
     */
    public function scopeForIndustry(Builder $query, string $industryType): Builder
    {
        return $query->where('industry_type', $industryType);
    }

    /**
     * Scope para filtrar prompts del sistema (no personalizados por vendor)
     */
    public function scopeSystem(Builder $query): Builder
    {
        return $query->whereNull('vendors__id');
    }

    /**
     * Scope para filtrar prompts de un vendor específico o del sistema
     */
    public function scopeForVendor(Builder $query, ?int $vendorId): Builder
    {
        return $query->where(function ($q) use ($vendorId) {
            $q->whereNull('vendors__id')
              ->orWhere('vendors__id', $vendorId);
        });
    }

    /**
     * Obtener el prompt compilado reemplazando las variables
     *
     * @param array $variables Variables a reemplazar en el formato ['nombre' => 'valor']
     * @return string Prompt con variables reemplazadas
     */
    public function getCompiledContent(array $variables = []): string
    {
        $content = $this->content;

        foreach ($variables as $key => $value) {
            // Soportar both {key} y {key} format
            $content = str_replace('{' . $key . '}', $value, $content);
        }

        return $content;
    }

    /**
     * Obtener las variables disponibles como array
     *
     * @return array
     */
    public function getAvailableVariables(): array
    {
        return $this->variables ?? [];
    }

    /**
     * Verificar si el prompt es del sistema
     */
    public function isSystemPrompt(): bool
    {
        return $this->vendors__id === null;
    }

    /**
     * Verificar si el prompt es personalizado de un vendor
     */
    public function isVendorPrompt(): bool
    {
        return $this->vendors__id !== null;
    }

    /**
     * Obtener prompt global (con cache)
     *
     * @param int|null $vendorId ID del vendor para buscar prompt personalizado
     * @return self|null
     */
    public static function getGlobal(?int $vendorId = null): ?self
    {
        $cacheKey = 'ai_prompt_global_' . ($vendorId ?? 'system');

        return Cache::remember($cacheKey, 3600, function () use ($vendorId) {
            $query = static::active()
                ->ofType(self::TYPE_GLOBAL)
                ->forVendor($vendorId)
                ->orderByDesc('vendors__id') // Priorizar vendor-specific sobre system
                ->first();

            return $query;
        });
    }

    /**
     * Obtener prompt por industria (con cache)
     *
     * @param string $industryType Tipo de industria
     * @param int|null $vendorId ID del vendor para buscar prompt personalizado
     * @return self|null
     */
    public static function getByIndustry(string $industryType, ?int $vendorId = null): ?self
    {
        $cacheKey = 'ai_prompt_industry_' . $industryType . '_' . ($vendorId ?? 'system');

        return Cache::remember($cacheKey, 3600, function () use ($industryType, $vendorId) {
            return static::active()
                ->ofType(self::TYPE_INDUSTRY)
                ->forIndustry($industryType)
                ->forVendor($vendorId)
                ->orderByDesc('vendors__id')
                ->first();
        });
    }

    /**
     * Obtener prompt de ReAct (con cache)
     *
     * @param int|null $vendorId ID del vendor para buscar prompt personalizado
     * @return self|null
     */
    public static function getReact(?int $vendorId = null): ?self
    {
        $cacheKey = 'ai_prompt_react_' . ($vendorId ?? 'system');

        return Cache::remember($cacheKey, 3600, function () use ($vendorId) {
            return static::active()
                ->ofType(self::TYPE_REACT)
                ->forVendor($vendorId)
                ->orderByDesc('vendors__id')
                ->first();
        });
    }

    /**
     * Obtener prompt de formato de respuesta (con cache)
     *
     * @param int|null $vendorId ID del vendor para buscar prompt personalizado
     * @return self|null
     */
    public static function getFormat(?int $vendorId = null): ?self
    {
        $cacheKey = 'ai_prompt_format_' . ($vendorId ?? 'system');

        return Cache::remember($cacheKey, 3600, function () use ($vendorId) {
            return static::active()
                ->ofType(self::TYPE_FORMAT)
                ->forVendor($vendorId)
                ->orderByDesc('vendors__id')
                ->first();
        });
    }

    /**
     * Limpiar el cache de prompts
     *
     * @param string|null $type Tipo específico a limpiar, o null para todos
     * @param string|null $industryType Industria específica a limpiar
     * @param int|null $vendorId Vendor específico a limpiar
     * @return void
     */
    public static function clearCache(
        ?string $type = null,
        ?string $industryType = null,
        ?int $vendorId = null
    ): void {
        if ($type === null || $type === self::TYPE_GLOBAL) {
            Cache::forget('ai_prompt_global_' . ($vendorId ?? 'system'));
        }

        if ($type === null || $type === self::TYPE_REACT) {
            Cache::forget('ai_prompt_react_' . ($vendorId ?? 'system'));
        }

        if ($type === null || $type === self::TYPE_FORMAT) {
            Cache::forget('ai_prompt_format_' . ($vendorId ?? 'system'));
        }

        if ($type === null || $type === self::TYPE_INDUSTRY) {
            if ($industryType) {
                Cache::forget('ai_prompt_industry_' . $industryType . '_' . ($vendorId ?? 'system'));
            } else {
                // Limpiar todas las industrias
                $industries = ['retail', 'kiosco', 'distribuidora', 'pharmacy', 'farmacia',
                              'restaurant', 'restaurante', 'clinic', 'sanatorio', 'clinica',
                              'services', 'servicios', 'logistics', 'custom'];
                foreach ($industries as $industry) {
                    Cache::forget('ai_prompt_industry_' . $industry . '_' . ($vendorId ?? 'system'));
                }
            }
        }
    }

    /**
     * Limpiar cache antes de guardar
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($prompt) {
            self::clearCache($prompt->type, $prompt->industry_type, $prompt->vendors__id);
        });

        static::deleting(function ($prompt) {
            self::clearCache($prompt->type, $prompt->industry_type, $prompt->vendors__id);
        });
    }

    /**
     * Relación con el vendor
     */
    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }
}
