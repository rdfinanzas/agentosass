<?php

namespace App\Services;

use App\Models\Vendor;
use App\Models\VendorStorageSubscription;
use Illuminate\Support\Collection;

class VendorStorageService
{
    /**
     * Get free storage amount in GB.
     *
     * @return int
     */
    public function getFreeStorage(): int
    {
        return (int) getAppSettings('free_storage_gb', 1);
    }

    /**
     * Get free storage amount in MB.
     *
     * @return int
     */
    public function getFreeStorageInMb(): int
    {
        return $this->getFreeStorage() * 1024;
    }

    /**
     * Get or create storage subscription for vendor.
     *
     * @param Vendor $vendor
     * @return VendorStorageSubscription|null
     */
    public function getSubscription(Vendor $vendor): ?VendorStorageSubscription
    {
        return VendorStorageSubscription::where('vendors__id', $vendor->_id)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Get total storage limit for vendor.
     *
     * @param Vendor $vendor
     * @return int
     */
    public function getStorageLimit(Vendor $vendor): int
    {
        $freeStorage = $this->getFreeStorage();
        $subscription = $this->getSubscription($vendor);

        if ($subscription) {
            return $freeStorage + $subscription->storage_gb;
        }

        return $freeStorage;
    }

    /**
     * Get total storage limit in MB.
     *
     * @param Vendor $vendor
     * @return int
     */
    public function getStorageLimitInMb(Vendor $vendor): int
    {
        return $this->getStorageLimit($vendor) * 1024;
    }

    /**
     * Get storage used by vendor (files + database).
     *
     * @param Vendor $vendor
     * @return int
     */
    public function getStorageUsed(Vendor $vendor): int
    {
        $filesStorage = $vendor->storage_used_mb ?? 0;
        $dbStorage = $this->getDatabaseStorageUsed($vendor);

        return $filesStorage + $dbStorage;
    }

    /**
     * Get database storage used by vendor (estimated).
     *
     * @param Vendor $vendor
     * @return int
     */
    public function getDatabaseStorageUsed(Vendor $vendor): int
    {
        $multipliers = json_decode(getAppSettings('db_storage_multipliers', json_encode([
            'messages' => 500,
            'contacts' => 200,
            'conversations' => 100,
            'logs' => 300,
        ])), true);

        // Count records and calculate estimated size
        $messagesCount = \App\Models\AiAgentMessage::where('vendors__id', $vendor->_id)->count();
        $contactsCount = \App\Models\UnifiedContact::where('vendors__id', $vendor->_id)->count();
        $conversationsCount = 0; // Placeholder - adjust based on your actual model
        $logsCount = 0; // Placeholder - adjust based on your actual model

        $totalBytes = (
            ($messagesCount * $multipliers['messages']) +
            ($contactsCount * $multipliers['contacts']) +
            ($conversationsCount * $multipliers['conversations']) +
            ($logsCount * $multipliers['logs'])
        );

        // Convert to MB
        return ceil($totalBytes / 1024 / 1024);
    }

    /**
     * Get database storage breakdown.
     *
     * @param Vendor $vendor
     * @return array
     */
    public function getDatabaseStorageBreakdown(Vendor $vendor): array
    {
        $multipliers = json_decode(getAppSettings('db_storage_multipliers', json_encode([
            'messages' => 500,
            'contacts' => 200,
            'conversations' => 100,
            'logs' => 300,
        ])), true);

        $messagesCount = \App\Models\AiAgentMessage::where('vendors__id', $vendor->_id)->count();
        $contactsCount = \App\Models\UnifiedContact::where('vendors__id', $vendor->_id)->count();
        $conversationsCount = 0;
        $logsCount = 0;

        return [
            'messages' => [
                'count' => $messagesCount,
                'mb' => ceil(($messagesCount * $multipliers['messages']) / 1024 / 1024),
            ],
            'contacts' => [
                'count' => $contactsCount,
                'mb' => ceil(($contactsCount * $multipliers['contacts']) / 1024 / 1024),
            ],
            'conversations' => [
                'count' => $conversationsCount,
                'mb' => ceil(($conversationsCount * $multipliers['conversations']) / 1024 / 1024),
            ],
            'logs' => [
                'count' => $logsCount,
                'mb' => ceil(($logsCount * $multipliers['logs']) / 1024 / 1024),
            ],
        ];
    }

    /**
     * Get storage used in GB.
     *
     * @param Vendor $vendor
     * @return float
     */
    public function getStorageUsedInGb(Vendor $vendor): float
    {
        return round($this->getStorageUsed($vendor) / 1024, 2);
    }

    /**
     * Check if vendor has available storage.
     *
     * @param Vendor $vendor
     * @param int $requiredMb
     * @return bool
     */
    public function hasStorageAvailable(Vendor $vendor, int $requiredMb = 0): bool
    {
        $limit = $this->getStorageLimitInMb($vendor);
        $used = $this->getStorageUsed($vendor);

        return ($limit - $used) >= $requiredMb;
    }

    /**
     * Get available storage in MB.
     *
     * @param Vendor $vendor
     * @return int
     */
    public function getAvailableStorage(Vendor $vendor): int
    {
        $limit = $this->getStorageLimitInMb($vendor);
        $used = $this->getStorageUsed($vendor);

        return max(0, $limit - $used);
    }

    /**
     * Get storage usage percentage.
     *
     * @param Vendor $vendor
     * @return float
     */
    public function getUsagePercentage(Vendor $vendor): float
    {
        $limit = $this->getStorageLimitInMb($vendor);
        $used = $this->getStorageUsed($vendor);

        if ($limit === 0) {
            return 0;
        }

        return round(($used / $limit) * 100, 1);
    }

    /**
     * Check if storage usage is high.
     *
     * @param Vendor $vendor
     * @param float $threshold
     * @return bool
     */
    public function isStorageHigh(Vendor $vendor, float $threshold = 80): bool
    {
        return $this->getUsagePercentage($vendor) >= $threshold;
    }

    /**
     * Get available storage plans.
     *
     * @return array
     */
    public function getStoragePlans(): array
    {
        $plans = json_decode(getAppSettings('storage_plans', json_encode([
            [
                'id' => 'basic',
                'name' => 'Básico',
                'gb' => 1,
                'price' => 0,
                'description' => 'Incluido gratis',
            ],
            [
                'id' => 'extra_5',
                'name' => 'Extra 5GB',
                'gb' => 5,
                'price' => 5,
                'description' => '5GB adicionales',
            ],
            [
                'id' => 'extra_10',
                'name' => 'Extra 10GB',
                'gb' => 10,
                'price' => 8,
                'description' => '10GB adicionales',
            ],
            [
                'id' => 'extra_25',
                'name' => 'Extra 25GB',
                'gb' => 25,
                'price' => 15,
                'description' => '25GB adicionales',
            ],
        ])), true);

        return is_array($plans) ? $plans : [];
    }

    /**
     * Subscribe to storage plan.
     *
     * @param Vendor $vendor
     * @param int $gb
     * @param float $price
     * @param string $stripeSubscriptionId
     * @return VendorStorageSubscription
     */
    public function subscribe(Vendor $vendor, int $gb, float $price, string $stripeSubscriptionId = null): VendorStorageSubscription
    {
        // Cancel any existing subscription
        $existing = $this->getSubscription($vendor);
        if ($existing) {
            $existing->cancel();
        }

        // Create new subscription
        $subscription = VendorStorageSubscription::create([
            'vendors__id' => $vendor->_id,
            'storage_gb' => $gb,
            'price' => $price,
            'status' => 'active',
            'stripe_subscription_id' => $stripeSubscriptionId,
        ]);

        $subscription->activate();

        return $subscription;
    }

    /**
     * Cancel storage subscription.
     *
     * @param Vendor $vendor
     * @return bool
     */
    public function cancel(Vendor $vendor): bool
    {
        $subscription = $this->getSubscription($vendor);

        if ($subscription) {
            $subscription->cancel();
            return true;
        }

        return false;
    }

    /**
     * Update storage used.
     *
     * @param Vendor $vendor
     * @param int $mb
     * @return void
     */
    public function updateStorageUsed(Vendor $vendor, int $mb): void
    {
        $vendor->storage_used_mb = $mb;
        $vendor->save();
    }

    /**
     * Add storage used.
     *
     * @param Vendor $vendor
     * @param int $mb
     * @return void
     */
    public function addStorageUsed(Vendor $vendor, int $mb): void
    {
        $vendor->storage_used_mb = ($vendor->storage_used_mb ?? 0) + $mb;
        $vendor->save();
    }

    /**
     * Subtract storage used.
     *
     * @param Vendor $vendor
     * @param int $mb
     * @return void
     */
    public function subtractStorageUsed(Vendor $vendor, int $mb): void
    {
        $vendor->storage_used_mb = max(0, ($vendor->storage_used_mb ?? 0) - $mb);
        $vendor->save();
    }

    /**
     * Get storage statistics.
     *
     * @param Vendor $vendor
     * @return array
     */
    public function getStorageStats(Vendor $vendor): array
    {
        $limit = $this->getStorageLimit($vendor);
        $used = $this->getStorageUsedInGb($vendor);
        $available = $limit - $used;

        return [
            'limit_gb' => $limit,
            'used_gb' => $used,
            'available_gb' => max(0, $available),
            'usage_percentage' => $this->getUsagePercentage($vendor),
            'is_high' => $this->isStorageHigh($vendor),
        ];
    }
}
