<?php

namespace App\Http\Controllers\Subscription;

use App\Http\Controllers\Controller;
use App\Services\MercadoPagoService;
use App\Services\ManualSubscriptionService;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MercadoPagoController extends Controller
{
    protected $mercadoPagoService;
    protected $manualSubscriptionService;

    public function __construct(MercadoPagoService $mercadoPagoService, ManualSubscriptionService $manualSubscriptionService)
    {
        $this->mercadoPagoService = $mercadoPagoService;
        $this->manualSubscriptionService = $manualSubscriptionService;
    }

    /**
     * Create payment preference for subscription upgrade
     *
     * @param  Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createPreference(Request $request)
    {
        $request->validate([
            'plan' => 'required|in:free,plan_1,plan_2',
        ]);

        validateVendorAccess('administrative');

        $vendor = auth()->user()->vendor;
        $plan = $request->plan;

        // Generate URLs
        $baseUrl = config('app.url');
        $successUrl = $baseUrl . '/mercadopago/success/' . $vendor->_uid;
        $pendingUrl = $baseUrl . '/mercadopago/pending/' . $vendor->_uid;
        $failureUrl = $baseUrl . '/mercadopago/failure/' . $vendor->_uid;

        try {
            $result = $this->mercadoPagoService->createSubscriptionPreference(
                $vendor,
                $plan,
                $successUrl,
                $pendingUrl,
                $failureUrl
            );

            return response()->json([
                'success' => true,
                'preference_id' => $result['preference_id'],
                'init_point' => $result['init_point'],
                'sandbox_init_point' => $result['sandbox_init_point'],
            ]);
        } catch (\Exception $e) {
            Log::error('MercadoPago createPreference error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __tr('Error creating payment preference'),
            ], 500);
        }
    }

    /**
     * Payment success page
     *
     * @param  string  $vendorUid
     * @return \Illuminate\View\View
     */
    public function success($vendorUid)
    {
        return view('subscription.mercadopago.success', compact('vendorUid'));
    }

    /**
     * Payment pending page
     *
     * @param  string  $vendorUid
     * @return \Illuminate\View\View
     */
    public function pending($vendorUid)
    {
        return view('subscription.mercadopago.pending', compact('vendorUid'));
    }

    /**
     * Payment failure page
     *
     * @param  string  $vendorUid
     * @return \Illuminate\View\View
     */
    public function failure($vendorUid)
    {
        return view('subscription.mercadopago.failure', compact('vendorUid'));
    }

    /**
     * Handle webhook notifications from MercadoPago
     *
     * @param  Request  $request
     * @return \Illuminate\Http\Response
     */
    public function webhook(Request $request)
    {
        // Get the type and data ID
        $type = $request->input('type');
        $data = $request->input('data');

        // Log for debugging
        Log::info('MercadoPago webhook received', [
            'type' => $type,
            'data' => $data,
        ]);

        // Verify signature (optional but recommended)
        $signature = $request->header('x-signature');
        $payload = $request->getContent();

        if ($signature && !$this->mercadoPagoService->verifyWebhookSignature($signature, $payload)) {
            Log::warning('MercadoPago webhook: Invalid signature');
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        // Process webhook
        $result = $this->mercadoPagoService->processWebhook($type, $data);

        return response()->json(['received' => $result]);
    }
}
