<?php

namespace App\Services;

use App\Models\AgentSimulatorUsage;
use App\Models\Subscription;
use App\Models\ManualSubscription;
use Illuminate\Support\Facades\Log;

/**
 * Simulator Usage Service
 *
 * Servicio para tracking del uso del simulador de AI Agent.
 * Lee los límites desde config/lw-plans.php y registra el consumo mensual.
 *
 * @package App\Services
 */
class SimulatorUsageService
{
    /**
     * Obtener el límite mensual de tokens desde el plan del vendor.
     *
     * @param int $vendorId
     * @return int -1 = unlimited
     */
    public function getMonthlyLimit(int $vendorId): int
    {
        $planId = $this->getVendorPlanId($vendorId);
        $config = $this->getPlanConfig($planId, 'features.ai_simulator_credits');
        return $config['limit'] ?? 0;
    }

    /**
     * Obtener la configuración de un plan específico.
     * Maneja la estructura anidada de planes pagos.
     *
     * @param string $planId
     * @param string|null $key Clave opcional dentro del plan
     * @return array
     */
    protected function getPlanConfig(string $planId, ?string $key = null): array
    {
        // Try direct path first (for 'free')
        $config = config("lw-plans.{$planId}");

        // If not found and not 'free', try nested path (for paid plans)
        if (!$config && $planId !== 'free') {
            $config = config("lw-plans.paid.{$planId}");
        }

        // If key is specified, get nested value
        if ($key && $config) {
            $keys = explode('.', $key);
            foreach ($keys as $k) {
                if (isset($config[$k])) {
                    $config = $config[$k];
                } else {
                    return [];
                }
            }
            return is_array($config) ? $config : ['limit' => $config];
        }

        return $config ?? [];
    }

    /**
     * Obtener el registro de uso del mes actual.
     *
     * @param int $vendorId
     * @param string|null $month Formato YYYY-MM, null para mes actual
     * @return AgentSimulatorUsage
     */
    public function getUsage(int $vendorId, ?string $month = null): AgentSimulatorUsage
    {
        $month = $month ?? now()->format('Y-m');

        return AgentSimulatorUsage::firstOrCreate(
            [
                'vendors__id' => $vendorId,
                'month' => $month,
            ],
            [
                'tokens_used' => 0,
                'messages_count' => 0,
                'sessions_count' => 0,
                'tools_executed' => 0,
            ]
        );
    }

    /**
     * Registrar uso de tokens.
     *
     * @param int $vendorId
     * @param int $tokens
     * @param int $messages
     * @param int $tools
     * @return void
     */
    public function trackTokens(int $vendorId, int $tokens, int $messages = 1, int $tools = 0): void
    {
        $usage = $this->getUsage($vendorId);
        $usage->incrementUsage($tokens, $messages, $tools);

        Log::info('Simulator usage tracked', [
            'vendor_id' => $vendorId,
            'tokens' => $tokens,
            'messages' => $messages,
            'tools' => $tools,
            'month' => $usage->month,
        ]);
    }

    /**
     * Verificar si el vendor tiene créditos suficientes.
     *
     * @param int $vendorId
     * @param int $estimatedTokens
     * @return bool
     */
    public function hasEnoughCredits(int $vendorId, int $estimatedTokens): bool
    {
        $limit = $this->getMonthlyLimit($vendorId);

        // Unlimited
        if ($limit === -1) {
            return true;
        }

        $usage = $this->getUsage($vendorId);
        return ($usage->tokens_used + $estimatedTokens) <= $limit;
    }

    /**
     * Verificar si el vendor está cerca del límite.
     *
     * @param int $vendorId
     * @param float $threshold Umbral (0.0 a 1.0)
     * @return bool
     */
    public function isNearLimit(int $vendorId, float $threshold = 0.80): bool
    {
        $credits = $this->getCreditsInfo($vendorId);
        return $credits['percentage'] >= ($threshold * 100);
    }

    /**
     * Obtener información completa de créditos para la UI.
     *
     * @param int $vendorId
     * @return array
     */
    public function getCreditsInfo(int $vendorId): array
    {
        $planId = $this->getVendorPlanId($vendorId);
        $limit = $this->getMonthlyLimit($vendorId);
        $usage = $this->getUsage($vendorId);
        $used = $usage->tokens_used;

        // Calcular valores
        if ($limit === -1) {
            // Unlimited
            $remaining = -1;
            $percentage = 0;
        } else {
            $remaining = max(0, $limit - $used);
            $percentage = $limit > 0 ? ($used / $limit * 100) : 0;
        }

        $isNearLimit = $limit !== -1 && $percentage >= 80;
        $isExhausted = $limit !== -1 && $remaining === 0;

        return [
            'plan' => $planId,
            'plan_name' => $this->getPlanName($planId),
            'limit' => $limit,
            'used' => $used,
            'remaining' => $remaining,
            'percentage' => round($percentage, 2),
            'is_near_limit' => $isNearLimit,
            'is_exhausted' => $isExhausted,
            'month' => $usage->month,
        ];
    }

    /**
     * Obtener el ID del plan del vendor.
     *
     * @param int $vendorId
     * @return string
     */
    protected function getVendorPlanId(int $vendorId): string
    {
        // Usar la misma función helper que el resto del sistema
        $subscription = getVendorCurrentActiveSubscription($vendorId);

        if ($subscription) {
            return $subscription->plan_id ?? 'free';
        }

        return 'free';
    }

    /**
     * Obtener el nombre legible del plan.
     *
     * @param string $planId
     * @return string
     */
    protected function getPlanName(string $planId): string
    {
        $names = [
            'free' => 'Start',
            'plan_1' => 'Pro',
            'plan_2' => 'Enterprise',
            'plan_3' => 'Ultimate',
        ];

        return $names[$planId] ?? ucfirst(str_replace('_', ' ', $planId));
    }

    /**
     * Incrementar contador de sesiones.
     *
     * @param int $vendorId
     * @return void
     */
    public function incrementSessionCount(int $vendorId): void
    {
        $usage = $this->getUsage($vendorId);
        $usage->increment('sessions_count');
    }

    /**
     * Resetear uso mensual (para testing o cron job).
     *
     * @param int $vendorId
     * @return void
     */
    public function resetMonthlyUsage(int $vendorId): void
    {
        AgentSimulatorUsage::where('vendors__id', $vendorId)
            ->where('month', now()->format('Y-m'))
            ->update([
                'tokens_used' => 0,
                'messages_count' => 0,
                'sessions_count' => 0,
                'tools_executed' => 0,
            ]);
    }
}
