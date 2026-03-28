<?php

namespace App\Services;

use App\Models\Vendor;
use App\Models\VendorProductionUsage;
use App\Models\Subscription;
use App\Models\ManualSubscription;
use Illuminate\Support\Facades\Log;

/**
 * Vendor Production Usage Service
 *
 * Servicio para tracking del uso de PRODUCCIÓN (conversaciones reales con clientes).
 * Lee los límites desde config/lw-plans.php y registra el consumo mensual.
 *
 * NOTA: Este servicio es para conversaciones REALES con clientes.
 * Para el simulador, usar SimulatorUsageService.
 *
 * @package App\Services
 */
class VendorProductionUsageService
{
    /**
     * Obtener el límite mensual de conversaciones desde el plan del vendor.
     *
     * @param int $vendorId
     * @return int -1 = unlimited
     */
    public function getConversationsLimit(int $vendorId): int
    {
        $planId = $this->getVendorPlanId($vendorId);
        $config = $this->getPlanConfig($planId, 'features.conversations_monthly');
        return $config['limit'] ?? 0;
    }

    /**
     * Obtener el límite mensual de tokens desde el plan del vendor.
     *
     * @param int $vendorId
     * @return int -1 = unlimited
     */
    public function getTokensLimit(int $vendorId): int
    {
        $planId = $this->getVendorPlanId($vendorId);
        $config = $this->getPlanConfig($planId, 'features.tokens_monthly');
        return $config['limit'] ?? 0;
    }

    /**
     * Obtener el límite diario de mensajes Meta desde el plan del vendor.
     *
     * @param int $vendorId
     * @return int -1 = unlimited
     */
    public function getMetaMessagesLimit(int $vendorId): int
    {
        $planId = $this->getVendorPlanId($vendorId);
        $config = $this->getPlanConfig($planId, 'features.meta_messages_daily');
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
     * @return VendorProductionUsage
     */
    public function getUsage(int $vendorId, ?string $month = null): VendorProductionUsage
    {
        $month = $month ?? now()->format('Y-m');

        return VendorProductionUsage::firstOrCreate(
            [
                'vendors__id' => $vendorId,
                'month' => $month,
            ],
            [
                'conversations_count' => 0,
                'total_tokens_used' => 0,
                'meta_messages_sent' => 0,
            ]
        );
    }

    /**
     * Trackear una conversación con uso de tokens.
     *
     * @param int $vendorId
     * @param int $tokensUsed
     * @param int $metaMessages
     * @param array $tokenBreakdown
     * @param string $model
     * @return bool
     */
    public function trackConversation(int $vendorId, int $tokensUsed, int $metaMessages = 0, array $tokenBreakdown = [], string $model = 'deepseek-chat'): bool
    {
        $vendor = Vendor::find($vendorId);
        if (!$vendor) {
            Log::error('Vendor not found for tracking', ['vendor_id' => $vendorId]);
            return false;
        }

        // Check if vendor has credit
        $creditService = app(VendorCreditService::class);
        if (!$creditService->hasBalance($vendor)) {
            Log::warning('Vendor has no credit', ['vendor_id' => $vendorId]);
            return false;
        }

        // Deduct credit for tokens used
        $consumed = $creditService->consumeCredit($vendor, $tokensUsed, $tokenBreakdown, $model);
        if (!$consumed) {
            Log::warning('Failed to consume credit', [
                'vendor_id' => $vendorId,
                'tokens' => $tokensUsed,
            ]);
            return false;
        }

        $usage = $this->getUsage($vendorId);
        $usage->incrementUsage($tokensUsed, $metaMessages);

        Log::info('Production usage tracked', [
            'vendor_id' => $vendorId,
            'tokens' => $tokensUsed,
            'meta_messages' => $metaMessages,
            'month' => $usage->month,
        ]);

        return true;
    }

    /**
     * Trackear solo mensajes Meta (sin tokens).
     *
     * @param int $vendorId
     * @param int $count
     * @return void
     */
    public function trackMetaMessage(int $vendorId, int $count = 1): void
    {
        $usage = $this->getUsage($vendorId);
        $usage->increment('meta_messages_sent', $count);
    }

    /**
     * Verificar si el vendor tiene conversaciones disponibles.
     *
     * @param int $vendorId
     * @return bool
     */
    public function hasRemainingConversations(int $vendorId): bool
    {
        $vendor = Vendor::find($vendorId);
        if (!$vendor) {
            return false;
        }

        // Check if vendor has credit
        $creditService = app(VendorCreditService::class);
        return $creditService->hasBalance($vendor);
    }

    /**
     * Verificar si el vendor tiene tokens disponibles.
     *
     * @param int $vendorId
     * @param int $estimatedTokens
     * @return bool
     */
    public function hasRemainingTokens(int $vendorId, int $estimatedTokens = 0): bool
    {
        $vendor = Vendor::find($vendorId);
        if (!$vendor) {
            return false;
        }

        // Check if vendor has credit
        $creditService = app(VendorCreditService::class);
        return $creditService->hasBalance($vendor);
    }

    /**
     * Verificar si el vendor tiene mensajes Meta disponibles.
     *
     * @param int $vendorId
     * @param int $estimatedMessages
     * @return bool
     */
    public function hasRemainingMetaMessages(int $vendorId, int $estimatedMessages = 1): bool
    {
        $limit = $this->getMetaMessagesLimit($vendorId);

        // Unlimited
        if ($limit === -1) {
            return true;
        }

        // Obtener mensajes enviados HOY (no acumulados del mes)
        $usage = $this->getUsage($vendorId);
        // Nota: meta_messages_sent es acumulado mensual, no diario
        // Para tracking diario real, necesitaríamos un campo 'date' en la tabla
        // Por ahora, usamos el acumulado mensual como aproximación
        return ($usage->meta_messages_sent + $estimatedMessages) <= $limit;
    }

    /**
     * Obtener información completa de uso para la UI.
     *
     * @param int $vendorId
     * @return array
     */
    public function getUsageInfo(int $vendorId): array
    {
        $planId = $this->getVendorPlanId($vendorId);
        $conversationsLimit = $this->getConversationsLimit($vendorId);
        $tokensLimit = $this->getTokensLimit($vendorId);
        $metaLimit = $this->getMetaMessagesLimit($vendorId);
        $usage = $this->getUsage($vendorId);

        return [
            'plan' => $planId,
            'plan_name' => $this->getPlanName($planId),
            'conversations' => [
                'limit' => $conversationsLimit,
                'used' => $usage->conversations_count,
                'remaining' => $conversationsLimit === -1 ? -1 : max(0, $conversationsLimit - $usage->conversations_count),
                'percentage' => $conversationsLimit === -1 ? 0 : ($conversationsLimit > 0 ? ($usage->conversations_count / $conversationsLimit * 100) : 0),
            ],
            'tokens' => [
                'limit' => $tokensLimit,
                'used' => $usage->total_tokens_used,
                'remaining' => $tokensLimit === -1 ? -1 : max(0, $tokensLimit - $usage->total_tokens_used),
                'percentage' => $tokensLimit === -1 ? 0 : ($tokensLimit > 0 ? ($usage->total_tokens_used / $tokensLimit * 100) : 0),
            ],
            'meta_messages' => [
                'limit' => $metaLimit,
                'used' => $usage->meta_messages_sent,
                'remaining' => $metaLimit === -1 ? -1 : max(0, $metaLimit - $usage->meta_messages_sent),
                'percentage' => $metaLimit === -1 ? 0 : ($metaLimit > 0 ? ($usage->meta_messages_sent / $metaLimit * 100) : 0),
            ],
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
        // Buscar en subscriptions
        $subscription = Subscription::where('vendors__id', $vendorId)
            ->where('status', 'active')
            ->first();

        if ($subscription) {
            return $subscription->plan_id;
        }

        // Buscar en manual_subscriptions
        $manualSubscription = ManualSubscription::where('vendors__id', $vendorId)
            ->where('status', 'active')
            ->first();

        return $manualSubscription->plan_id ?? 'free';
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
     * Resetear uso mensual (para testing o cron job).
     *
     * @param int $vendorId
     * @return void
     */
    public function resetMonthlyUsage(int $vendorId): void
    {
        VendorProductionUsage::where('vendors__id', $vendorId)
            ->where('month', now()->format('Y-m'))
            ->update([
                'conversations_count' => 0,
                'total_tokens_used' => 0,
                'meta_messages_sent' => 0,
            ]);
    }
}
