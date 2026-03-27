<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\AiAgentProduct;
use App\Models\AiAppointment;
use App\Models\AiAgentOrder;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class NativeToolsController extends Controller
{
    /**
     * Display the native tools panel.
     * Shows only tools that are enabled in the active agent's fallback_config.
     */
    public function index(): View
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();

        // Get the active agent and its enabled tools
        $activeAgent = AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', 1)
            ->orderBy('created_at', 'desc')
            ->first();

        $enabledTools = $activeAgent ? $activeAgent->getFallbackTools() : [];

        // Define available tools with their configuration
        $availableTools = [
            'appointments' => [
                'name' => __tr('Agenda de Citas'),
                'icon' => 'fa-calendar-check',
                'color' => 'primary',
                'route' => 'vendor.ai-agent.appointments',
            ],
            'products' => [
                'name' => __tr('Precios y Stock'),
                'icon' => 'fa-box',
                'color' => 'success',
                'route' => 'vendor.ai-agent.products',
            ],
            'orders' => [
                'name' => __tr('Pedidos'),
                'icon' => 'fa-shopping-cart',
                'color' => 'warning',
                'route' => 'vendor.ai-agent.orders',
            ],
        ];

        // Filter to show only enabled tools
        $tools = array_filter($availableTools, function ($key) use ($enabledTools) {
            return in_array($key, $enabledTools);
        }, ARRAY_FILTER_USE_KEY);

        return view('vendor.tools.index', [
            'activeAgent' => $activeAgent,
            'enabledTools' => $enabledTools,
            'tools' => $tools,
        ]);
    }

    /**
     * Get statistics for each enabled tool.
     * Returns JSON with count of records for each tool.
     */
    public function getStats(): JsonResponse
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();

        // Get the active agent and its enabled tools
        $activeAgent = AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', 1)
            ->orderBy('created_at', 'desc')
            ->first();

        $enabledTools = $activeAgent ? $activeAgent->getFallbackTools() : [];

        $stats = [];

        // Get stats for each enabled tool
        if (in_array('appointments', $enabledTools)) {
            $stats['appointments'] = AiAppointment::where('vendors__id', $vendorId)->count();
        }

        if (in_array('products', $enabledTools)) {
            $stats['products'] = AiAgentProduct::where('vendors__id', $vendorId)
                ->where('is_active', 1)->count();
        }

        if (in_array('orders', $enabledTools)) {
            $stats['orders'] = AiAgentOrder::where('vendors__id', $vendorId)->count();
        }

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
