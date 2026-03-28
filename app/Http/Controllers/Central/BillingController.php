<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Configuration;
use App\Models\Vendor;
use App\Models\VendorCredit;
use App\Models\VendorCreditTransaction;
use App\Services\VendorCreditService;
use App\Services\VendorStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BillingController extends Controller
{
    /**
     * @var VendorCreditService
     */
    protected $creditService;

    /**
     * @var VendorStorageService
     */
    protected $storageService;

    public function __construct(
        VendorCreditService $creditService,
        VendorStorageService $storageService
    ) {
        $this->creditService = $creditService;
        $this->storageService = $storageService;
    }

    /**
     * Credit Pricing Configuration
     */
    public function creditPricing()
    {
        $configurationData = $this->getCreditPricingConfig();
        
        // Obtener modelos AI activos para mostrar sus precios
        $aiModels = \App\Models\AiModel::active()
            ->orderBy('type')
            ->orderBy('display_order')
            ->get();
        
        return view('central.billing.credit-pricing', compact('configurationData', 'aiModels'));
    }

    /**
     * Save Credit Pricing Configuration
     */
    public function saveCreditPricing(Request $request)
    {
        $rules = [
            'profit_margin_percent' => 'required|numeric|min:0|max:200',
            'low_balance_threshold' => 'required|numeric|min:0',
            'credit_amounts' => 'required|string',
        ];

        // Agregar reglas dinámicas para cada modelo AI
        $aiModels = \App\Models\AiModel::active()->get();
        foreach ($aiModels as $model) {
            $modelKey = str_replace(['-', '.'], '_', $model->model_id);
            $rules["model_prices.{$model->id}.input"] = 'required|numeric|min:0';
            $rules["model_prices.{$model->id}.output"] = 'required|numeric|min:0';
        }

        $validated = $request->validate($rules);

        // Save configurations
        Configuration::updateOrCreate(
            ['name' => 'profit_margin_percent'],
            ['value' => $validated['profit_margin_percent'], 'data_type' => 3]
        );

        // Actualizar precios de cada modelo AI
        if (isset($validated['model_prices'])) {
            foreach ($validated['model_prices'] as $modelId => $prices) {
                $model = \App\Models\AiModel::find($modelId);
                if ($model) {
                    $model->update([
                        'input_price_per_1k' => $prices['input'],
                        'output_price_per_1k' => $prices['output'],
                    ]);
                }
            }
        }

        Configuration::updateOrCreate(
            ['name' => 'low_balance_threshold'],
            ['value' => $validated['low_balance_threshold'], 'data_type' => 3]
        );

        Configuration::updateOrCreate(
            ['name' => 'credit_amounts'],
            ['value' => $validated['credit_amounts'], 'data_type' => 1]
        );

        return redirect()
            ->route('central.billing.credit-pricing')
            ->with('success', 'Configuración guardada correctamente');
    }

    /**
     * Payment Gateways Configuration
     */
    public function paymentGateways()
    {
        $configurationData = $this->getPaymentGatewayConfig();
        
        return view('central.billing.payment-gateways', compact('configurationData'));
    }

    /**
     * Save Payment Gateways Configuration
     */
    public function savePaymentGateways(Request $request)
    {
        $validated = $request->validate([
            'stripe_enabled' => 'boolean',
            'stripe_publishable_key' => 'nullable|string',
            'stripe_secret_key' => 'nullable|string',
            'stripe_webhook_secret' => 'nullable|string',
            'stripe_currency' => 'nullable|string|max:3',
            'mercadopago_enabled' => 'boolean',
            'mercadopago_public_key' => 'nullable|string',
            'mercadopago_access_token' => 'nullable|string',
            'mercadopago_webhook_secret' => 'nullable|string',
            'mercadopago_currency' => 'nullable|string|max:3',
        ]);

        // Save Stripe config
        Configuration::updateOrCreate(
            ['name' => 'stripe_enabled'],
            ['value' => $validated['stripe_enabled'] ?? false, 'data_type' => 2]
        );

        if (!empty($validated['stripe_publishable_key'])) {
            Configuration::updateOrCreate(
                ['name' => 'stripe_publishable_key'],
                ['value' => $validated['stripe_publishable_key'], 'data_type' => 1]
            );
        }

        if (!empty($validated['stripe_secret_key'])) {
            Configuration::updateOrCreate(
                ['name' => 'stripe_secret_key'],
                ['value' => encrypt($validated['stripe_secret_key']), 'data_type' => 1]
            );
        }

        if (!empty($validated['stripe_webhook_secret'])) {
            Configuration::updateOrCreate(
                ['name' => 'stripe_webhook_secret'],
                ['value' => encrypt($validated['stripe_webhook_secret']), 'data_type' => 1]
            );
        }

        Configuration::updateOrCreate(
            ['name' => 'stripe_currency'],
            ['value' => $validated['stripe_currency'] ?? 'USD', 'data_type' => 1]
        );

        // Save MercadoPago config
        Configuration::updateOrCreate(
            ['name' => 'mercadopago_enabled'],
            ['value' => $validated['mercadopago_enabled'] ?? false, 'data_type' => 2]
        );

        if (!empty($validated['mercadopago_public_key'])) {
            Configuration::updateOrCreate(
                ['name' => 'mercadopago_public_key'],
                ['value' => $validated['mercadopago_public_key'], 'data_type' => 1]
            );
        }

        if (!empty($validated['mercadopago_access_token'])) {
            Configuration::updateOrCreate(
                ['name' => 'mercadopago_access_token'],
                ['value' => encrypt($validated['mercadopago_access_token']), 'data_type' => 1]
            );
        }

        if (!empty($validated['mercadopago_webhook_secret'])) {
            Configuration::updateOrCreate(
                ['name' => 'mercadopago_webhook_secret'],
                ['value' => encrypt($validated['mercadopago_webhook_secret']), 'data_type' => 1]
            );
        }

        Configuration::updateOrCreate(
            ['name' => 'mercadopago_currency'],
            ['value' => $validated['mercadopago_currency'] ?? 'ARS', 'data_type' => 1]
        );

        return redirect()
            ->route('central.billing.payment-gateways')
            ->with('success', 'Configuración de pasarelas de pago guardada correctamente');
    }

    /**
     * Credit Tracking - List all vendors
     */
    public function creditTracking(Request $request)
    {
        $vendors = Vendor::with(['credit', 'settings'])
            ->paginate(50);

        // Calculate stats for each vendor
        foreach ($vendors as $vendor) {
            $vendor->balance = $this->creditService->getBalance($vendor);
            $vendor->credit_status = $this->getCreditStatus($vendor);
            $vendor->total_spent = $vendor->credit ? $vendor->credit->total_spent : 0;
        }

        return view('central.billing.credit-tracking', compact('vendors'));
    }

    /**
     * Vendor Credit Details
     */
    public function vendorCreditDetails($vendorId)
    {
        $vendor = Vendor::with(['credit', 'creditTransactions'])->findOrFail($vendorId);
        
        $balance = $this->creditService->getBalance($vendor);
        $transactions = $this->creditService->getTransactions($vendor, 100);
        $usageStats = $this->creditService->getUsageStats($vendor, 30);

        return view('central.billing.vendor-credit-details', compact(
            'vendor',
            'balance',
            'transactions',
            'usageStats'
        ));
    }

    /**
     * Add Credit Manually (Admin)
     */
    public function addCreditManual(Request $request, $vendorId)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:10000',
            'description' => 'required|string|max:255',
            'reason' => 'required|string|in:compensation,promotion,adjustment,other',
        ]);

        $vendor = Vendor::findOrFail($vendorId);

        $this->creditService->addCredit(
            $vendor,
            $validated['amount'],
            'manual',
            $validated['description'],
            ['reason' => $validated['reason'], 'admin_id' => auth()->id()]
        );

        return redirect()
            ->route('central.billing.credit-tracking.details', $vendorId)
            ->with('success', 'Crédito agregado correctamente');
    }

    /**
     * Storage Plans Configuration
     */
    public function storagePlans()
    {
        $configurationData = $this->getStoragePlansConfig();
        
        return view('central.billing.storage-plans', compact('configurationData'));
    }

    /**
     * Save Storage Plans Configuration
     */
    public function saveStoragePlans(Request $request)
    {
        $validated = $request->validate([
            'free_storage_gb' => 'required|integer|min:0',
            'storage_price_per_gb' => 'required|numeric|min:0',
            'high_storage_threshold' => 'required|integer|min:50|max:100',
            'plans' => 'required|array',
            'plans.*.id' => 'required|string',
            'plans.*.name' => 'required|string',
            'plans.*.gb' => 'required|integer|min:1',
            'plans.*.price' => 'required|numeric|min:0',
            'plans.*.description' => 'required|string',
        ]);

        Configuration::updateOrCreate(
            ['name' => 'free_storage_gb'],
            ['value' => $validated['free_storage_gb'], 'data_type' => 3]
        );

        Configuration::updateOrCreate(
            ['name' => 'storage_price_per_gb'],
            ['value' => $validated['storage_price_per_gb'], 'data_type' => 3]
        );

        Configuration::updateOrCreate(
            ['name' => 'high_storage_threshold'],
            ['value' => $validated['high_storage_threshold'], 'data_type' => 3]
        );

        Configuration::updateOrCreate(
            ['name' => 'storage_plans'],
            ['value' => json_encode($validated['plans']), 'data_type' => 4]
        );

        return redirect()
            ->route('central.billing.storage-plans')
            ->with('success', 'Planes de almacenamiento guardados correctamente');
    }

    /**
     * Profit Reports
     */
    public function profitReports(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $report = $this->generateProfitReport($period, $startDate, $endDate);

        return view('central.billing.profit-reports', compact('report', 'period'));
    }

    /**
     * Helper: Get Credit Pricing Config
     */
    private function getCreditPricingConfig()
    {
        $tokenPrices = json_decode(getAppSettings('token_prices', json_encode([
            'deepseek-chat' => ['prompt' => 0.0001, 'completion' => 0.0002],
            'deepseek-coder' => ['prompt' => 0.0001, 'completion' => 0.0002],
        ])), true);

        // Ensure array structure exists
        if (!is_array($tokenPrices)) {
            $tokenPrices = [
                'deepseek-chat' => ['prompt' => 0.0001, 'completion' => 0.0002],
                'deepseek-coder' => ['prompt' => 0.0001, 'completion' => 0.0002],
            ];
        }

        // Ensure nested arrays exist
        if (!isset($tokenPrices['deepseek-chat']) || !is_array($tokenPrices['deepseek-chat'])) {
            $tokenPrices['deepseek-chat'] = ['prompt' => 0.0001, 'completion' => 0.0002];
        }
        if (!isset($tokenPrices['deepseek-coder']) || !is_array($tokenPrices['deepseek-coder'])) {
            $tokenPrices['deepseek-coder'] = ['prompt' => 0.0001, 'completion' => 0.0002];
        }

        return [
            'token_percentage' => getAppSettings('token_percentage', 120),
            'profit_margin_percent' => getAppSettings('profit_margin_percent', 20),
            'token_prices' => $tokenPrices,
            'low_balance_threshold' => getAppSettings('low_balance_threshold', 1.00),
            'credit_amounts' => getAppSettings('credit_amounts', '5,10,20,50,100'),
        ];
    }

    /**
     * Helper: Get Payment Gateway Config
     */
    private function getPaymentGatewayConfig()
    {
        return [
            'stripe_enabled' => getAppSettings('stripe_enabled', false),
            'stripe_publishable_key' => getAppSettings('stripe_publishable_key', ''),
            'stripe_currency' => getAppSettings('stripe_currency', 'USD'),
            'mercadopago_enabled' => getAppSettings('mercadopago_enabled', false),
            'mercadopago_public_key' => getAppSettings('mercadopago_public_key', ''),
            'mercadopago_currency' => getAppSettings('mercadopago_currency', 'ARS'),
        ];
    }

    /**
     * Helper: Get Storage Plans Config
     */
    private function getStoragePlansConfig()
    {
        return [
            'free_storage_gb' => getAppSettings('free_storage_gb', 1),
            'storage_price_per_gb' => getAppSettings('storage_price_per_gb', 1),
            'high_storage_threshold' => getAppSettings('high_storage_threshold', 80),
            'db_storage_multipliers' => json_decode(getAppSettings('db_storage_multipliers', json_encode([
                'messages' => 500,
                'contacts' => 200,
                'conversations' => 100,
                'logs' => 300,
            ])), true),
            'storage_plans' => json_decode(getAppSettings('storage_plans', json_encode([
                ['id' => 'basic', 'name' => 'Básico', 'gb' => 1, 'price' => 0, 'description' => '1 GB incluido gratis'],
                ['id' => 'extra_5', 'name' => 'Extra 5GB', 'gb' => 5, 'price' => 5, 'description' => '5 GB adicionales'],
                ['id' => 'extra_10', 'name' => 'Extra 10GB', 'gb' => 10, 'price' => 8, 'description' => '10 GB adicionales'],
                ['id' => 'extra_25', 'name' => 'Extra 25GB', 'gb' => 25, 'price' => 15, 'description' => '25 GB adicionales'],
            ])), true),
        ];
    }

    /**
     * Helper: Get Credit Status
     */
    private function getCreditStatus(Vendor $vendor)
    {
        $balance = $this->creditService->getBalance($vendor);
        $threshold = getAppSettings('low_balance_threshold', 1.00);

        if ($balance <= 0) {
            return 'empty';
        } elseif ($balance < $threshold) {
            return 'low';
        } else {
            return 'active';
        }
    }

    /**
     * Helper: Generate Profit Report
     */
    private function generateProfitReport($period, $startDate = null, $endDate = null)
    {
        // Calculate date range
        switch ($period) {
            case 'today':
                $start = now()->startOfDay();
                $end = now()->endOfDay();
                break;
            case 'week':
                $start = now()->subDays(7)->startOfDay();
                $end = now()->endOfDay();
                break;
            case 'month':
                $start = now()->startOfMonth();
                $end = now()->endOfMonth();
                break;
            case 'custom':
                $start = $startDate ? \Carbon\Carbon::parse($startDate) : now()->subDays(30);
                $end = $endDate ? \Carbon\Carbon::parse($endDate) : now();
                break;
            default:
                $start = now()->subDays(30);
                $end = now();
        }

        // Get transactions
        $creditAdded = VendorCreditTransaction::where('type', 'credit_added')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');

        $tokenConsumed = VendorCreditTransaction::where('type', 'token_consumed')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $totalTokens = $tokenConsumed->sum('token_count');
        $totalCost = 0; // Calculate based on metadata

        foreach ($tokenConsumed as $transaction) {
            if (isset($transaction->metadata['real_cost'])) {
                $totalCost += $transaction->metadata['real_cost'];
            }
        }

        $revenue = $creditAdded;
        $profit = $revenue - $totalCost;
        $margin = $revenue > 0 ? ($profit / $revenue) * 100 : 0;

        return [
            'period' => $period,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'summary' => [
                'total_revenue' => $revenue,
                'total_cost' => $totalCost,
                'profit' => $profit,
                'margin_percentage' => round($margin, 2),
                'total_tokens' => $totalTokens,
            ],
        ];
    }
}
