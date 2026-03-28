<?php

namespace App\Services;

use App\Models\Vendor;
use App\Models\VendorCredit;
use App\Models\VendorCreditTransaction;
use Illuminate\Support\Collection;

class VendorCreditService
{
    /**
     * Get or create credit record for vendor.
     *
     * @param Vendor $vendor
     * @return VendorCredit
     */
    public function getOrCreateCredit(Vendor $vendor): VendorCredit
    {
        $credit = VendorCredit::where('vendors__id', $vendor->_id)->first();

        if (!$credit) {
            $credit = VendorCredit::create([
                'vendors__id' => $vendor->_id,
                'balance' => 0.00,
                'total_spent' => 0.00,
            ]);
        }

        return $credit;
    }

    /**
     * Get current balance.
     *
     * @param Vendor $vendor
     * @return float
     */
    public function getBalance(Vendor $vendor): float
    {
        $credit = $this->getOrCreateCredit($vendor);
        return $credit->getBalance();
    }

    /**
     * Check if vendor has sufficient balance.
     *
     * @param Vendor $vendor
     * @param float $amount
     * @return bool
     */
    public function hasBalance(Vendor $vendor, float $amount = 0.01): bool
    {
        $credit = $this->getOrCreateCredit($vendor);
        return $credit->hasBalance($amount);
    }

    /**
     * Add credit to vendor.
     *
     * @param Vendor $vendor
     * @param float $amount
     * @param string $paymentMethod
     * @param string $description
     * @param array $metadata
     * @return VendorCredit
     */
    public function addCredit(Vendor $vendor, float $amount, string $paymentMethod, string $description = '', array $metadata = []): VendorCredit
    {
        $credit = $this->getOrCreateCredit($vendor);

        $metadata['payment_method'] = $paymentMethod;
        $metadata['transaction_id'] = $metadata['transaction_id'] ?? null;

        $description = $description ?: "Crédito cargado via {$paymentMethod}";

        return $credit->addCredit($amount, $description, $metadata);
    }

    /**
     * Consume credit for tokens used.
     *
     * @param Vendor $vendor
     * @param int $tokens
     * @param array $tokenBreakdown
     * @param string $model
     * @return bool
     */
    public function consumeCredit(Vendor $vendor, int $tokens, array $tokenBreakdown, string $model = 'deepseek-chat'): bool
    {
        $credit = $this->getOrCreateCredit($vendor);

        if (!$credit->hasBalance()) {
            return false;
        }

        $cost = $this->calculateCost(
            $tokenBreakdown['prompt'] ?? 0,
            $tokenBreakdown['completion'] ?? 0,
            $model
        );

        if ($cost <= 0) {
            return true;
        }

        $description = "Consumo de {$tokens} tokens ({$model})";
        $metadata = [
            'model' => $model,
            'prompt_tokens' => $tokenBreakdown['prompt'] ?? 0,
            'completion_tokens' => $tokenBreakdown['completion'] ?? 0,
        ];

        return $credit->deductCredit($cost, $tokens, $description, $metadata);
    }

    /**
     * Get transactions for vendor.
     *
     * @param Vendor $vendor
     * @param int $limit
     * @return Collection
     */
    public function getTransactions(Vendor $vendor, int $limit = 50): Collection
    {
        return VendorCreditTransaction::where('vendors__id', $vendor->_id)
            ->orderBy('created_at', 'desc')
            ->take($limit)
            ->get();
    }

    /**
     * Get price configuration for model.
     *
     * @param string $model
     * @return array
     */
    public function getTokenPrice(string $model): array
    {
        $prices = json_decode(getAppSettings('token_prices', json_encode([
            'deepseek-chat' => ['prompt' => 0.0001, 'completion' => 0.0002],
            'deepseek-coder' => ['prompt' => 0.0001, 'completion' => 0.0002],
        ])), true);

        return $prices[$model] ?? ['prompt' => 0.0001, 'completion' => 0.0002];
    }

    /**
     * Calculate cost for tokens.
     *
     * @param int $inputTokens
     * @param int $outputTokens
     * @param string $model
     * @return float
     */
    public function calculateCost(int $inputTokens, int $outputTokens, string $model = 'deepseek-chat'): float
    {
        $prices = $this->getTokenPrice($model);
        // Nuevo sistema: profit_margin_percent es el % directo (20 = 20% ganancia)
        $marginPercent = getAppSettings('profit_margin_percent', 20);
        $multiplier = 1 + ($marginPercent / 100);

        $promptCost = ($inputTokens / 1000000) * $prices['prompt'];
        $completionCost = ($outputTokens / 1000000) * $prices['completion'];

        $totalCost = $promptCost + $completionCost;
        return round($totalCost * $multiplier, 6);
    }

    /**
     * Check if vendor has low balance.
     *
     * @param Vendor $vendor
     * @param float $threshold
     * @return bool
     */
    public function hasLowBalance(Vendor $vendor, float $threshold = 1.00): bool
    {
        $credit = $this->getOrCreateCredit($vendor);
        return $credit->isLowBalance($threshold);
    }

    /**
     * Get total spent by vendor.
     *
     * @param Vendor $vendor
     * @return float
     */
    public function getTotalSpent(Vendor $vendor): float
    {
        $credit = $this->getOrCreateCredit($vendor);
        return $credit->total_spent;
    }

    /**
     * Get credit usage statistics.
     *
     * @param Vendor $vendor
     * @param int $days
     * @return array
     */
    public function getUsageStats(Vendor $vendor, int $days = 30): array
    {
        $fromDate = now()->subDays($days);

        $transactions = VendorCreditTransaction::where('vendors__id', $vendor->_id)
            ->where('created_at', '>=', $fromDate)
            ->get();

        $creditAdded = $transactions
            ->where('type', 'credit_added')
            ->sum('amount');

        $creditConsumed = abs($transactions
            ->where('type', 'token_consumed')
            ->sum('amount'));

        $totalTokens = $transactions
            ->where('type', 'token_consumed')
            ->sum('token_count');

        return [
            'period_days' => $days,
            'credit_added' => $creditAdded,
            'credit_consumed' => $creditConsumed,
            'total_tokens' => $totalTokens,
            'average_cost_per_token' => $totalTokens > 0 ? round($creditConsumed / $totalTokens, 6) : 0,
        ];
    }

    /**
     * Get available credit amounts for UI.
     *
     * @return array
     */
    public function getAvailableAmounts(): array
    {
        $amounts = getAppSettings('credit_amounts', '5,10,20,50,100');
        return array_map('intval', explode(',', $amounts));
    }
}
