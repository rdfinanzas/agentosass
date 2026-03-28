<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Services\VendorStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StorageController extends Controller
{
    /**
     * @var VendorStorageService
     */
    protected $storageService;

    public function __construct(VendorStorageService $storageService)
    {
        $this->storageService = $storageService;
    }

    /**
     * Show storage dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function show()
    {
        $vendor = $this->getCurrentVendor();
        
        if (!$vendor) {
            return redirect()->route('home')->with('error', 'No se encontró el vendor');
        }

        $stats = $this->storageService->getStorageStats($vendor);
        $plans = $this->storageService->getStoragePlans();
        $subscription = $this->storageService->getSubscription($vendor);

        return view('vendor.storage.show', compact(
            'vendor',
            'stats',
            'plans',
            'subscription'
        ));
    }

    /**
     * Show subscribe form.
     *
     * @param string $plan
     * @return \Illuminate\View\View
     */
    public function showSubscribe(string $plan)
    {
        $vendor = $this->getCurrentVendor();
        
        if (!$vendor) {
            return redirect()->route('home')->with('error', 'No se encontró el vendor');
        }

        $plans = $this->storageService->getStoragePlans();
        $selectedPlan = null;

        foreach ($plans as $p) {
            if ($p['id'] === $plan) {
                $selectedPlan = $p;
                break;
            }
        }

        if (!$selectedPlan || $selectedPlan['price'] === 0) {
            return redirect()->route('vendor.storage.show')->with('error', 'Plan no válido');
        }

        return view('vendor.storage.subscribe', compact(
            'vendor',
            'selectedPlan'
        ));
    }

    /**
     * Process subscription request.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function subscribe(Request $request)
    {
        $vendor = $this->getCurrentVendor();
        
        if (!$vendor) {
            return redirect()->route('home')->with('error', 'No se encontró el vendor');
        }

        $validated = $request->validate([
            'plan_id' => 'required|string',
        ]);

        $planId = $validated['plan_id'];
        $plans = $this->storageService->getStoragePlans();
        $selectedPlan = null;

        foreach ($plans as $p) {
            if ($p['id'] === $planId) {
                $selectedPlan = $p;
                break;
            }
        }

        if (!$selectedPlan || $selectedPlan['price'] === 0) {
            return redirect()->back()->with('error', 'Plan no válido');
        }

        // Redirect to Stripe checkout for subscription
        return redirect()->route('vendor.storage.stripe.checkout', [
            'plan_id' => $planId,
            'gb' => $selectedPlan['gb'],
            'price' => $selectedPlan['price'],
        ]);
    }

    /**
     * Cancel storage subscription.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function cancel()
    {
        $vendor = $this->getCurrentVendor();
        
        if (!$vendor) {
            return redirect()->route('home')->with('error', 'No se encontró el vendor');
        }

        $cancelled = $this->storageService->cancel($vendor);

        if ($cancelled) {
            return redirect()->route('vendor.storage.show')->with('success', 'Suscripción cancelada correctamente');
        }

        return redirect()->route('vendor.storage.show')->with('error', 'No tienes una suscripción activa');
    }

    /**
     * Show storage history.
     *
     * @return \Illuminate\View\View
     */
    public function history()
    {
        $vendor = $this->getCurrentVendor();
        
        if (!$vendor) {
            return redirect()->route('home')->with('error', 'No se encontró el vendor');
        }

        $subscription = $this->storageService->getSubscription($vendor);
        $stats = $this->storageService->getStorageStats($vendor);

        return view('vendor.storage.history', compact(
            'vendor',
            'subscription',
            'stats'
        ));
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
}
