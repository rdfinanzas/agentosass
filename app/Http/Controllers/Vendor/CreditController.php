<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Services\VendorCreditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CreditController extends Controller
{
    /**
     * @var VendorCreditService
     */
    protected $creditService;

    public function __construct(VendorCreditService $creditService)
    {
        $this->creditService = $creditService;
    }

    /**
     * Show credit dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function show()
    {
        $vendor = $this->getCurrentVendor();
        
        if (!$vendor) {
            return redirect()->route('home')->with('error', 'No se encontró el vendor');
        }

        $balance = $this->creditService->getBalance($vendor);
        $transactions = $this->creditService->getTransactions($vendor, 20);
        $availableAmounts = $this->creditService->getAvailableAmounts();
        $hasLowBalance = $this->creditService->hasLowBalance($vendor);
        $usageStats = $this->creditService->getUsageStats($vendor, 30);

        return view('vendor.credit.show', compact(
            'vendor',
            'balance',
            'transactions',
            'availableAmounts',
            'hasLowBalance',
            'usageStats'
        ));
    }

    /**
     * Show add credit form.
     *
     * @return \Illuminate\View\View
     */
    public function showAddCredit()
    {
        $vendor = $this->getCurrentVendor();
        
        if (!$vendor) {
            return redirect()->route('home')->with('error', 'No se encontró el vendor');
        }

        $availableAmounts = $this->creditService->getAvailableAmounts();
        $paymentMethods = $this->getAvailablePaymentMethods($vendor);

        return view('vendor.credit.add', compact(
            'vendor',
            'availableAmounts',
            'paymentMethods'
        ));
    }

    /**
     * Process add credit request.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function addCredit(Request $request)
    {
        $vendor = $this->getCurrentVendor();
        
        if (!$vendor) {
            return redirect()->route('home')->with('error', 'No se encontró el vendor');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:5|max:1000',
            'payment_method' => 'required|in:stripe,mercadopago',
        ]);

        $amount = $validated['amount'];
        $paymentMethod = $validated['payment_method'];

        // Check if payment method is available for this vendor
        $availableMethods = $this->getAvailablePaymentMethods($vendor);
        if (!in_array($paymentMethod, $availableMethods)) {
            return redirect()->back()->with('error', 'Método de pago no disponible');
        }

        // Redirect to appropriate payment gateway
        if ($paymentMethod === 'stripe') {
            return redirect()->route('vendor.credit.stripe.checkout', ['amount' => $amount]);
        }

        if ($paymentMethod === 'mercadopago') {
            return redirect()->route('vendor.credit.mercadopago.checkout', ['amount' => $amount]);
        }

        return redirect()->back()->with('error', 'Método de pago no soportado');
    }

    /**
     * Get available payment methods for vendor.
     *
     * @param Vendor $vendor
     * @return array
     */
    protected function getAvailablePaymentMethods(Vendor $vendor): array
    {
        $methods = ['stripe'];

        // Get country from vendor settings or default to AR
        $country = $vendor->settings->country ?? 'AR';

        // MercadoPago only available for Argentina
        if ($country === 'AR') {
            $methods[] = 'mercadopago';
        }

        return $methods;
    }

    /**
     * Get current vendor.
     *
     * @return Vendor|null
     */
    protected function getCurrentVendor(): ?Vendor
    {
        $user = Auth::user();
        
        if (!$user) {
            return null;
        }

        return Vendor::where('_id', $user->vendors__id)->first();
    }

    /**
     * Show transaction history.
     *
     * @return \Illuminate\View\View
     */
    public function history()
    {
        $vendor = $this->getCurrentVendor();
        
        if (!$vendor) {
            return redirect()->route('home')->with('error', 'No se encontró el vendor');
        }

        $transactions = $this->creditService->getTransactions($vendor, 100);

        return view('vendor.credit.history', compact('vendor', 'transactions'));
    }
}
