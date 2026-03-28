<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class VendorBusinessController extends Controller
{
    /**
     * Redirigir a la configuración general
     * GET /vendor-console/settings/business
     */
    public function index()
    {
        return redirect()->route('vendor.settings.general');
    }

    /**
     * Obtener la configuración del negocio del vendor actual
     * GET /vendor-console/business
     */
    public function show(): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();

            $vendor = \App\Models\Vendor::where('_id', $vendorId)->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => [
                    'business_description' => $vendor->business_description ?? null,
                    'business_hours' => $vendor->business_hours ?? null,
                    'business_location' => $vendor->business_location ?? null,
                    'payment_methods' => $vendor->payment_methods ?? null,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting vendor business config', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Actualizar la configuración del negocio del vendor actual
     * PUT /vendor-console/business
     */
    public function update(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();

            $validated = $request->validate([
                'business_description' => 'nullable|string|max:2000',
                'business_hours' => 'nullable|string|max:500',
                'business_location' => 'nullable|string|max:500',
                'payment_methods' => 'nullable|string|max:500',
                'industry_type' => 'nullable|string|max:100',
            ]);

            $vendor = \App\Models\Vendor::where('_id', $vendorId)->firstOrFail();
            $vendor->update($validated);

            Log::info('Vendor business config updated', [
                'vendor_id' => $vendorId,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Configuración del negocio actualizada correctamente',
                'data' => [
                    'business_description' => $vendor->business_description ?? null,
                    'business_hours' => $vendor->business_hours ?? null,
                    'business_location' => $vendor->business_location ?? null,
                    'payment_methods' => $vendor->payment_methods ?? null,
                    'industry_type' => $vendor->industry_type ?? null,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating vendor business config', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
