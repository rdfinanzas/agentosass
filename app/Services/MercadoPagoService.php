<?php

namespace App\Services;

use MercadoPago\Payment;
use MercadoPago\Preference;
use MercadoPago\SDK as MercadoPagoSDK;
use App\Models\Vendor;
use Illuminate\Support\Arr;

class MercadoPagoService
{
    protected $accessToken;
    protected $webhookSecret;

    public function __construct()
    {
        $this->accessToken = env('MERCADOPAGO_ACCESS_TOKEN');
        $this->webhookSecret = env('MERCADOPAGO_WEBHOOK_SECRET', 'default_secret');

        // Configure MercadoPago SDK
        MercadoPagoSDK::setAccessToken($this->accessToken);
        MercadoPagoSDK::setRuntimeOptions([
            'connect_timeout' => 10,
            'timeout' => 30,
        ]);
    }

    /**
     * Create payment preference for subscription
     *
     * @param  Vendor  $vendor
     * @param  string  $planId
     * @param  string  $successUrl
     * @param  string  $pendingUrl
     * @param  string  $failureUrl
     * @return array
     */
    public function createSubscriptionPreference($vendor, $planId, $successUrl, $pendingUrl, $failureUrl)
    {
        $plansConfig = config('lw-plans');

        // Get plan details
        if ($planId === 'free') {
            $amount = 0;
            $planTitle = 'Free - Start';
        } else {
            $amount = Arr::get($plansConfig, "paid.{$planId}.charges.monthly.charge", 0) * 100; // Convert to cents
            $planTitle = Arr::get($plansConfig, "paid.{$planId}.title", 'Plan');
        }

        // Create preference
        $preference = new Preference();

        // Build items
        $item = new \MercadoPago\Item();
        $item->title = "Suscripción {$planTitle} - {$vendor->title}";
        $item->quantity = 1;
        $item->unit_price = $amount / 100; // MercadoPago uses decimals, not cents
        $item->currency_id = 'ARS'; // Argentine Peso - change as needed

        $preference->items = [$item];

        // Set back URLs
        $preference->back_urls = [
            'success' => $successUrl,
            'pending' => $pendingUrl,
            'failure' => $failureUrl,
        ];

        $preference->auto_return = 'approved';

        // Set external reference (for tracking)
        $preference->external_reference = "vendor_{$vendor->_id}_plan_{$planId}_" . time();

        // Set metadata
        $preference->metadata = [
            'vendor_id' => $vendor->_id,
            'vendor_uid' => $vendor->_uid,
            'plan_id' => $planId,
        ];

        // Set binary mode (for pending payments)
        $preference->binary_mode = true;

        // Save preference
        $preference->save();

        return [
            'success' => true,
            'preference_id' => $preference->id,
            'init_point' => $preference->init_point,
            'sandbox_init_point' => $preference->sandbox_init_point,
            'external_reference' => $preference->external_reference,
        ];
    }

    /**
     * Get payment details by ID
     *
     * @param  string  $paymentId
     * @return array|null
     */
    public function getPayment($paymentId)
    {
        try {
            $payment = Payment::get_by_id($paymentId);

            return [
                'id' => $payment->id,
                'status' => $payment->status,
                'status_detail' => $payment->status_detail,
                'external_reference' => $payment->external_reference,
                'transaction_amount' => $payment->transaction_amount,
                'payment_method_id' => $payment->payment_method_id,
                'date_created' => $payment->date_created,
                'date_approved' => $payment->date_approved,
                'metadata' => $payment->metadata,
            ];
        } catch (\Exception $e) {
            \Log::error('MercadoPago getPayment error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Search payments by external reference
     *
     * @param  string  $externalReference
     * @return array
     */
    public function searchPaymentsByExternalReference($externalReference)
    {
        try {
            $paymentClient = new \MercadoPago\Payment();
            $payments = $paymentClient->search([
                'external_reference' => $externalReference,
                'limit' => 10,
            ]);

            return $payments->results;
        } catch (\Exception $e) {
            \Log::error('MercadoPago searchPayments error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Verify webhook signature
     *
     * @param  string  $signature
     * @param  string  $payload
     * @return bool
     */
    public function verifyWebhookSignature($signature, $payload)
    {
        // For MercadoPago, verify the x-signature header
        // https://www.mercadopago.com.ar/developers/es/docs/checkout-bricks/pro-integration-configuration/webhooks/notification-webhook

        $receivedSignature = $signature;
        $expectedSignature = hash_hmac('sha256', $payload, $this->webhookSecret);

        return hash_equals($expectedSignature, $receivedSignature);
    }

    /**
     * Get vendor and plan from external reference
     *
     * @param  string  $externalReference
     * @return array|null
     */
    public function parseExternalReference($externalReference)
    {
        // Format: vendor_{vendor_id}_plan_{plan_id}_{timestamp}
        if (preg_match('/vendor_(\d+)_plan_(free|plan_\d+)_(\d+)/', $externalReference, $matches)) {
            return [
                'vendor_id' => $matches[1],
                'plan_id' => $matches[2],
                'timestamp' => $matches[3],
            ];
        }

        return null;
    }

    /**
     * Process webhook notification
     *
     * @param  string  $type
     * @param  array  $data
     * @return bool
     */
    public function processWebhook($type, $data)
    {
        try {
            switch ($type) {
                case 'payment':
                    $paymentId = $data['data']['id'] ?? null;
                    if (!$paymentId) {
                        \Log::error('MercadoPago webhook: No payment ID');
                        return false;
                    }

                    $payment = $this->getPayment($paymentId);
                    if (!$payment) {
                        \Log::error('MercadoPago webhook: Payment not found: ' . $paymentId);
                        return false;
                    }

                    // Only process approved payments
                    if ($payment['status'] !== 'approved') {
                        \Log::info('MercadoPago webhook: Payment not approved', $payment);
                        return false;
                    }

                    $refData = $this->parseExternalReference($payment['external_reference']);
                    if (!$refData) {
                        \Log::error('MercadoPago webhook: Invalid external reference: ' . $payment['external_reference']);
                        return false;
                    }

                    // Activate subscription
                    return $this->activateSubscription($refData['vendor_id'], $refData['plan_id'], $payment);

                default:
                    \Log::info('MercadoPago webhook: Unsupported type: ' . $type);
                    return false;
            }
        } catch (\Exception $e) {
            \Log::error('MercadoPago processWebhook error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Activate subscription after successful payment
     *
     * @param  int  $vendorId
     * @param  string  $planId
     * @param  array  $paymentData
     * @return bool
     */
    protected function activateSubscription($vendorId, $planId, $paymentData)
    {
        try {
            $vendor = Vendor::find($vendorId);
            if (!$vendor) {
                \Log::error('MercadoPago activateSubscription: Vendor not found: ' . $vendorId);
                return false;
            }

            // Cancel existing subscriptions
            $this->cancelExistingSubscriptions($vendorId);

            // Create manual subscription
            $plansConfig = config('lw-plans');
            $planPrice = Arr::get($plansConfig, "paid.{$planId}.charges.monthly.charge", 0);

            // Calculate end date (1 month from now)
            $endsAt = now()->addMonth();

            \App\Models\ManualSubscription::create([
                'vendors__id' => $vendorId,
                '_uid' => (string) \Illuminate\Support\Str::uuid(),
                'plan_id' => $planId,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => $endsAt,
                'charges' => $planPrice,
                'charges_frequency' => 'monthly',
                '__data' => [
                    'manual_txn_details' => [
                        'selected_payment_method' => 'mercadopago',
                        'txn_reference' => $paymentData['id'],
                        'payment_method_id' => $paymentData['payment_method_id'],
                        'transaction_amount' => $paymentData['transaction_amount'],
                    ],
                ],
            ]);

            \Log::info('MercadoPago subscription activated', [
                'vendor_id' => $vendorId,
                'plan_id' => $planId,
                'payment_id' => $paymentData['id'],
            ]);

            return true;
        } catch (\Exception $e) {
            \Log::error('MercadoPago activateSubscription error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Cancel existing Stripe or Manual subscriptions
     *
     * @param  int  $vendorId
     * @return void
     */
    protected function cancelExistingSubscriptions($vendorId)
    {
        // Cancel Stripe subscription
        $stripeSubscription = \Laravel\Cashier\Subscription::where('vendor_model__id', $vendorId)
            ->where('stripe_status', 'active')
            ->first();

        if ($stripeSubscription) {
            $stripeSubscription->stripe_status = 'cancelled';
            $stripeSubscription->ends_at = now();
            $stripeSubscription->save();
        }

        // Cancel existing Manual subscription
        $manualSubscription = \App\Models\ManualSubscription::where('vendors__id', $vendorId)
            ->whereIn('status', ['active', 'pending'])
            ->first();

        if ($manualSubscription) {
            $manualSubscription->status = 'cancelled';
            $manualSubscription->ends_at = now();
            $manualSubscription->save();
        }
    }
}
