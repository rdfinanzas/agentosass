<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AiAgentPerformanceLog Model
 *
 * Registra métricas de rendimiento de los agentes AI
 */
class AiAgentPerformanceLog extends Model
{
    protected $table = 'ai_agent_performance_logs';

    protected $fillable = [
        'vendors__id',
        'session_id',
        'metrics',
        'efficiency_score',
        'total_tokens',
        'total_time_ms',
        'message_count',
        'tool_calls_count',
    ];

    protected $casts = [
        'metrics' => 'array',
        'efficiency_score' => 'integer',
        'total_tokens' => 'integer',
        'total_time_ms' => 'integer',
        'message_count' => 'integer',
        'tool_calls_count' => 'integer',
    ];

    /**
     * Vendor relationship
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    /**
     * Scope para logs de un vendor
     */
    public function scopeForVendor($query, $vendorId)
    {
        return $query->where('vendors__id', $vendorId);
    }

    /**
     * Scope para logs por fecha
     */
    public function scopeForDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope para ordenar por fecha
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Obtener el tiempo promedio de respuesta en segundos
     */
    public function getAverageResponseTimeAttribute(): float
    {
        if ($this->message_count === 0) {
            return 0;
        }

        return round($this->total_time_ms / $this->message_count / 1000, 2);
    }

    /**
     * Obtener los tokens promedio por mensaje
     */
    public function getAverageTokensPerMessageAttribute(): float
    {
        if ($this->message_count === 0) {
            return 0;
        }

        return round($this->total_tokens / $this->message_count, 2);
    }

    /**
     * Obtener label del score de eficiencia
     */
    public function getEfficiencyLabelAttribute(): string
    {
        return match (true) {
            $this->efficiency_score >= 90 => 'Excelente',
            $this->efficiency_score >= 75 => 'Bueno',
            $this->efficiency_score >= 60 => 'Aceptable',
            default => 'Necesita mejorar',
        };
    }

    /**
     * Obtener clase CSS para el badge de eficiencia
     */
    public function getEfficiencyBadgeClassAttribute(): string
    {
        return match (true) {
            $this->efficiency_score >= 90 => 'success',
            $this->efficiency_score >= 75 => 'info',
            $this->efficiency_score >= 60 => 'warning',
            default => 'danger',
        };
    }
}
