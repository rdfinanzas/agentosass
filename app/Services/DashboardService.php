<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class DashboardService
{
    /**
     * Prepare central dashboard data.
     */
    public function prepareDashboardData(): array
    {
        return [
            'vendorRegistrations' => $this->getVendorRegistrationsStats(),
            'newVendors' => $this->getNewVendors(),
            'totalVendors' => \App\Models\Vendor::count(),
            'totalContacts' => \App\Models\Contact::count(),
            'totalCampaigns' => \App\Models\Campaign::count(),
            'messagesInQueue' => \App\Models\WhatsAppMessageQueue::where('status', 1)->count(),
            'totalMessagesProcessed' => \App\Models\WhatsAppMessageLog::count(),
            'totalActiveVendors' => \App\Models\Vendor::where('status', 1)->count(),
        ];
    }

    /**
     * Prepare vendor dashboard data.
     */
    public function prepareVendorDashboardData($vendorId = null): array
    {
        if (!$vendorId) {
            $vendorId = getVendorId();
        } else {
            if (is_string($vendorId)) {
                $vendor = \App\Models\Vendor::where('_uid', $vendorId)->first();
                if ($vendor) {
                    $vendorId = $vendor->_id;
                }
            }
        }

        $vendorWhereClause = [
            'vendors__id' => $vendorId
        ];

        return array_merge([
            'firstOfMonth' => Carbon::now()->firstOfMonth(),
            'lastOfMonth' => Carbon::now()->lastOfMonth(),
            'vendorId' => $vendorId,
            'activeTeamMembers' => $this->countVendorsActiveUsers($vendorWhereClause),
            'vendorUserData' => \App\Models\User::where($vendorWhereClause)->first(),
            'totalContacts' => $this->totalContactsCountForVendor($vendorId),
            'totalGroups' => \App\Models\ContactGroup::where($vendorWhereClause)->count(),
            'totalCampaigns' => \App\Models\Campaign::where($vendorWhereClause)->count(),
            'totalTemplates' => \App\Models\WhatsAppTemplate::where($vendorWhereClause)->count(),
            'totalBotReplies' => $this->fetchBotReplyCount($vendorId),
            'messagesInQueue' => \App\Models\WhatsAppMessageQueue::where([
                'status' => 1,
                'vendors__id' => $vendorId
            ])->count(),
            'totalMessagesProcessed' => \App\Models\WhatsAppMessageLog::where(
                array_merge($vendorWhereClause, ['is_system_message' => null])
            )->count(),
        ]);
    }

    /**
     * Get vendor registrations stats (last 12 months).
     */
    protected function getVendorRegistrationsStats(): array
    {
        $stats = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthName = $date->format('M Y');
            $count = \App\Models\Vendor::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
            $stats[] = [
                'month_name' => $monthName,
                'vendors_count' => $count,
            ];
        }
        return $stats;
    }

    /**
     * Get new vendors (latest 5).
     */
    protected function getNewVendors()
    {
        return \App\Models\Vendor::orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
    }

    /**
     * Count vendors active users.
     */
    protected function countVendorsActiveUsers(array $whereClause): int
    {
        return \App\Models\User::where($whereClause)->where('status', 1)->count();
    }

    /**
     * Get total contacts count for vendor.
     */
    protected function totalContactsCountForVendor(int $vendorId): int
    {
        return \App\Models\Contact::where('vendors__id', $vendorId)->count();
    }

    /**
     * Get bot reply count for vendor.
     */
    protected function fetchBotReplyCount(int $vendorId): int
    {
        return \App\Models\BotReply::where('vendors__id', $vendorId)->count();
    }

    /**
     * Get dashboard stats (API).
     */
    public function getDashboardStats(array $filters = []): array
    {
        try {
            $stats = [
                'total_users' => \App\Models\User::count(),
                'total_contacts' => \App\Models\Contact::count(),
                'total_campaigns' => \App\Models\Campaign::count(),
                'total_messages' => \App\Models\WhatsAppMessageLog::count(),
            ];

            return [
                'success' => true,
                'data' => $stats,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }
}
