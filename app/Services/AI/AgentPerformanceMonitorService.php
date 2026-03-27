<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Servicio de Monitoreo de Rendimiento del Agente IA
 *
 * Registra métricas de cada interacción para análisis y optimización
 */
class AgentPerformanceMonitorService
{
    protected array $metrics = [];
    protected float $startTime;
    protected int $vendorId;
    protected string $sessionId;

    /**
     * Iniciar monitoreo de una sesión
     */
    public function startSession(int $vendorId, string $sessionId = null): self
    {
        $this->vendorId = $vendorId;
        $this->sessionId = $sessionId ?? uniqid('agent_', true);
        $this->startTime = microtime(true);
        $this->metrics = [
            'vendor_id' => $vendorId,
            'session_id' => $this->sessionId,
            'started_at' => now()->toDateTimeString(),
            'messages' => [],
            'total_tokens_used' => 0,
            'total_tool_calls' => 0,
            'total_response_time_ms' => 0,
        ];

        Log::info('🔍 PERFORMANCE MONITOR: Session started', [
            'vendor_id' => $vendorId,
            'session_id' => $this->sessionId,
        ]);

        return $this;
    }

    /**
     * Registrar métricas de un mensaje
     */
    public function logMessage(array $data): self
    {
        $messageMetrics = [
            'timestamp' => now()->toDateTimeString(),
            'user_message' => $data['user_message'] ?? '',
            'agent_response_length' => strlen($data['agent_response'] ?? ''),
            'tokens_used' => $data['tokens_used'] ?? 0,
            'response_time_ms' => $data['response_time_ms'] ?? 0,
            'tool_calls_count' => $data['tool_calls_count'] ?? 0,
            'tool_calls' => $data['tool_calls'] ?? [],
            'iterations' => $data['iterations'] ?? 1,
            'model_used' => $data['model_used'] ?? 'deepseek-chat',
            'prompt_tokens' => $data['prompt_tokens'] ?? 0,
            'completion_tokens' => $data['completion_tokens'] ?? 0,
            'has_enriched_description' => $data['has_enriched_description'] ?? false,
            'cache_hit' => $data['cache_hit'] ?? false,
        ];

        $this->metrics['messages'][] = $messageMetrics;
        $this->metrics['total_tokens_used'] += $messageMetrics['tokens_used'];
        $this->metrics['total_tool_calls'] += $messageMetrics['tool_calls_count'];
        $this->metrics['total_response_time_ms'] += $messageMetrics['response_time_ms'];

        // Log en tiempo real para análisis
        $this->logPerformanceMetrics($messageMetrics);

        return $this;
    }

    /**
     * Registrar métricas de ejecución de herramienta
     */
    public function logToolExecution(array $data): self
    {
        $toolMetrics = [
            'timestamp' => now()->toDateTimeString(),
            'tool_name' => $data['tool_name'] ?? '',
            'execution_time_ms' => $data['execution_time_ms'] ?? 0,
            'success' => $data['success'] ?? true,
            'error' => $data['error'] ?? null,
            'parameters' => $data['parameters'] ?? [],
            'response_size' => strlen(json_encode($data['response'] ?? [])),
            'was_cached' => $data['was_cached'] ?? false,
        ];

        if (!isset($this->metrics['tool_executions'])) {
            $this->metrics['tool_executions'] = [];
        }

        $this->metrics['tool_executions'][] = $toolMetrics;

        Log::info('🔧 TOOL EXECUTION: ' . ($toolMetrics['success'] ? 'SUCCESS' : 'FAILED'), [
            'vendor_id' => $this->vendorId,
            'tool_name' => $toolMetrics['tool_name'],
            'execution_time_ms' => $toolMetrics['execution_time_ms'],
            'was_cached' => $toolMetrics['was_cached'],
            'success' => $toolMetrics['success'],
        ]);

        return $this;
    }

    /**
     * Finalizar sesión y generar reporte
     */
    public function endSession(): array
    {
        $totalTime = (microtime(true) - $this->startTime) * 1000;
        $messageCount = count($this->metrics['messages']);

        $this->metrics['ended_at'] = now()->toDateTimeString();
        $this->metrics['total_session_time_ms'] = $totalTime;
        $this->metrics['message_count'] = $messageCount;

        // Calcular promedios
        if ($messageCount > 0) {
            $this->metrics['avg_tokens_per_message'] = $this->metrics['total_tokens_used'] / $messageCount;
            $this->metrics['avg_response_time_ms'] = $this->metrics['total_response_time_ms'] / $messageCount;
        }

        // Calcular eficiencia
        $this->metrics['tool_usage_rate'] = $messageCount > 0
            ? $this->metrics['total_tool_calls'] / $messageCount
            : 0;

        // Calcular costo estimado (DeepSeek: ~$0.00014 por 1K tokens)
        $this->metrics['estimated_cost_usd'] = ($this->metrics['total_tokens_used'] / 1000) * 0.00014;

        // Guardar en BD para análisis histórico
        $this->saveToDatabase();

        // Log del reporte final
        Log::info('📊 PERFORMANCE REPORT', $this->getSummary());

        return $this->metrics;
    }

    /**
     * Obtener resumen ejecutivo
     */
    public function getSummary(): array
    {
        return [
            'vendor_id' => $this->vendorId,
            'session_id' => $this->sessionId,
            'duration_seconds' => round(($this->metrics['total_session_time_ms'] ?? 0) / 1000, 2),
            'messages' => $this->metrics['message_count'] ?? 0,
            'total_tokens' => $this->metrics['total_tokens_used'] ?? 0,
            'avg_tokens_per_message' => round($this->metrics['avg_tokens_per_message'] ?? 0),
            'avg_response_time_ms' => round($this->metrics['avg_response_time_ms'] ?? 0),
            'tool_calls' => $this->metrics['total_tool_calls'] ?? 0,
            'tool_usage_rate' => round($this->metrics['tool_usage_rate'] ?? 0, 2),
            'estimated_cost_usd' => '$' . number_format($this->metrics['estimated_cost_usd'] ?? 0, 6),
            'efficiency_score' => $this->calculateEfficiencyScore(),
        ];
    }

    /**
     * Calcular score de eficiencia (0-100)
     */
    protected function calculateEfficiencyScore(): int
    {
        $score = 100;

        // Penalizar si usa demasiados tokens (>3000 por mensaje)
        $avgTokens = $this->metrics['avg_tokens_per_message'] ?? 0;
        if ($avgTokens > 3000) {
            $score -= min(30, ($avgTokens - 3000) / 100);
        }

        // Penalizar si respuestas son lentas (>10s)
        $avgTime = $this->metrics['avg_response_time_ms'] ?? 0;
        if ($avgTime > 10000) {
            $score -= min(20, ($avgTime - 10000) / 500);
        }

        // Bonificar por buen uso de herramientas
        $toolRate = $this->metrics['tool_usage_rate'] ?? 0;
        if ($toolRate > 0.3 && $toolRate < 0.7) {
            $score += 10; // Buen equilibrio
        }

        return max(0, min(100, (int)$score));
    }

    /**
     * Guardar métricas en base de datos
     */
    protected function saveToDatabase(): void
    {
        try {
            DB::table('ai_agent_performance_logs')->insert([
                'vendors__id' => $this->vendorId,
                'session_id' => $this->sessionId,
                'metrics' => json_encode($this->metrics),
                'efficiency_score' => $this->calculateEfficiencyScore(),
                'total_tokens' => $this->metrics['total_tokens_used'] ?? 0,
                'total_time_ms' => $this->metrics['total_session_time_ms'] ?? 0,
                'message_count' => $this->metrics['message_count'] ?? 0,
                'tool_calls_count' => $this->metrics['total_tool_calls'] ?? 0,
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('⚠️ Could not save performance metrics to DB', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Log de métricas individuales para análisis
     */
    protected function logPerformanceMetrics(array $metrics): void
    {
        // Calcular eficiencia de este mensaje
        $tokensPerSecond = $metrics['response_time_ms'] > 0
            ? ($metrics['tokens_used'] / ($metrics['response_time_ms'] / 1000))
            : 0;

        // Alertas de optimización
        if ($metrics['tokens_used'] > 5000) {
            Log::warning('⚠️ HIGH TOKEN USAGE', [
                'tokens' => $metrics['tokens_used'],
                'message_length' => strlen($metrics['agent_response']),
                'recommendation' => 'Consider reducing prompt size or enabling caching',
            ]);
        }

        if ($metrics['response_time_ms'] > 15000) {
            Log::warning('⚠️ SLOW RESPONSE', [
                'response_time_ms' => $metrics['response_time_ms'],
                'iterations' => $metrics['iterations'],
                'tool_calls' => $metrics['tool_calls_count'],
                'recommendation' => 'Consider caching or streaming responses',
            ]);
        }

        if (!$metrics['has_enriched_description'] && $metrics['tool_calls_count'] > 0) {
            Log::info('💡 OPTIMIZATION OPPORTUNITY', [
                'message' => 'Tool description not enriched',
                'recommendation' => 'Enable AI enrichment for better tool descriptions',
            ]);
        }

        Log::info('📈 MESSAGE METRICS', [
            'tokens' => $metrics['tokens_used'],
            'response_time_ms' => $metrics['response_time_ms'],
            'tokens_per_second' => round($tokensPerSecond),
            'tool_calls' => $metrics['tool_calls_count'],
            'iterations' => $metrics['iterations'],
            'enriched' => $metrics['has_enriched_description'],
        ]);
    }

    /**
     * Obtener métricas históricas de un vendor
     */
    public function getVendorMetrics(int $vendorId, int $days = 7): array
    {
        return DB::table('ai_agent_performance_logs')
            ->where('vendors__id', $vendorId)
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('
                COUNT(*) as total_sessions,
                SUM(total_tokens) as total_tokens,
                AVG(total_tokens) as avg_tokens_per_session,
                AVG(efficiency_score) as avg_efficiency_score,
                AVG(total_time_ms) as avg_session_time_ms,
                SUM(tool_calls_count) as total_tool_calls
            ')
            ->first();
    }
}
