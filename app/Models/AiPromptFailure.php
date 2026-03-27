<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * AiPromptFailure Model
 *
 * Registra cuando el sistema de prompts usa el fallback hardcodeado
 * debido a errores o ausencia de prompts en la base de datos.
 *
 * @package App\Models
 */
class AiPromptFailure extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendors__id',
        'prompt_type',
        'industry_type',
        'failure_type',
        'error_message',
        'stack_trace',
        'context',
        'resolved',
        'resolved_at',
    ];

    protected $casts = [
        'context' => 'array',
        'resolved' => 'boolean',
        'resolved_at' => 'datetime',
        'vendors__id' => 'integer',
    ];

    // Tipos de falla
    const FAILURE_NOT_FOUND = 'not_found';
    const FAILURE_DB_ERROR = 'database_error';
    const FAILURE_EMPTY_CONTENT = 'empty_content';
    const FAILURE_CACHE_ERROR = 'cache_error';

    /**
     * Scope para fallas no resueltas
     */
    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->where('resolved', false);
    }

    /**
     * Scope para fallas recientes (últimas 24 horas)
     */
    public function scopeRecent(Builder $query): Builder
    {
        return $query->where('created_at', '>=', now()->subHours(24));
    }

    /**
     * Scope para fallas críticas (muchas ocurrencias)
     */
    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('created_at', '>=', now()->subHours(1))
            ->groupBy('prompt_type', 'industry_type')
            ->havingRaw('COUNT(*) >= 5');
    }

    /**
     * Marcar como resuelto
     */
    public function markAsResolved(): void
    {
        $this->update([
            'resolved' => true,
            'resolved_at' => now(),
        ]);
    }

    /**
     * Registrar una nueva falla
     */
    public static function logFailure(
        string $promptType,
        string $failureType,
        ?string $errorMessage = null,
        ?string $stackTrace = null,
        ?int $vendorId = null,
        ?string $industryType = null,
        ?array $context = null
    ): self {
        // Verificar si ya existe una falla similar no resuelta en la última hora
        $recentFailure = static::unresolved()
            ->where('prompt_type', $promptType)
            ->where('industry_type', $industryType)
            ->where('failure_type', $failureType)
            ->where('created_at', '>=', now()->subHour())
            ->first();

        if ($recentFailure) {
            // Actualizar la falla existente con nuevo timestamp
            $recentFailure->touch();
            return $recentFailure;
        }

        return static::create([
            'vendors__id' => $vendorId,
            'prompt_type' => $promptType,
            'industry_type' => $industryType,
            'failure_type' => $failureType,
            'error_message' => $errorMessage,
            'stack_trace' => $stackTrace,
            'context' => $context,
        ]);
    }

    /**
     * Contar fallas por tipo
     */
    public static function getCountByType(): array
    {
        return static::unresolved()
            ->selectRaw('prompt_type, industry_type, COUNT(*) as count')
            ->groupBy('prompt_type', 'industry_type')
            ->get()
            ->keyBy(function ($item) {
                return $item->prompt_type . '_' . ($item->industry_type ?? 'all');
            })
            ->toArray();
    }

    /**
     * Relación con el vendor
     */
    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    /**
     * Descripción legible del tipo de falla
     */
    public function getFailureTypeDescriptionAttribute(): string
    {
        return match ($this->failure_type) {
            self::FAILURE_NOT_FOUND => 'Prompt no encontrado en BD',
            self::FAILURE_DB_ERROR => 'Error de base de datos',
            self::FAILURE_EMPTY_CONTENT => 'Contenido vacío',
            self::FAILURE_CACHE_ERROR => 'Error de caché',
            default => 'Error desconocido',
        };
    }
}
