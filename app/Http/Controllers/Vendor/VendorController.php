<?php
/**
 * WhatsJet
 *
 * This file is part of WhatsJet software package developed and licensed by livelyworks.
 *
 * You must have a valid license to use this software.
 *
 * ©2025 livelyworks. All rights reserved.
 * Redistribution or resale of this file, in whole or in part, is prohibited without prior written permission from author.
 *
 * For support or inquiries, contact: contact@livelyworks.net
 *
 * @package     WhatsJet
 * @author      livelyworks <contact@livelyworks.net>
 * @copyright   Copyright (c) 2025, livelyworks
 * @website     https://livelyworks.net
 */


/**
 * VendorController.php - Controller file
 *
 * This file is part of Vendor component.
 *-----------------------------------------------------------------------------*/

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\VendorService;
use App\Services\AuthService;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use App\Models\User;

class VendorController extends Controller
{
    /**
     * @var VendorService - Vendor Service
     */
    protected $vendorService;

    /**
     * @var AuthService - Auth Service
     */
    protected $authService;

    /**
     * @var DashboardService - Dashboard Service
     */
    protected $dashboardService;

    /**
     * Constructor
     */
    public function __construct(VendorService $vendorService, AuthService $authService, DashboardService $dashboardService)
    {
        $this->vendorService = $vendorService;
        $this->authService = $authService;
        $this->dashboardService = $dashboardService;
    }

    /**
     * Manage User List.
     *
     * @return json object
     *---------------------------------------------------------------- */
    public function vendorDataTableList()
    {
        return $this->vendorService->prepareVendorDataTableList();
    }

    public function addVendor(Request $request)
    {
        if(str_starts_with($request->get('mobile_number'), '0') or str_starts_with($request->get('mobile_number'), '+')) {
            return $this->errorResponse(__tr('mobile number should be numeric value without prefixing 0 or +.'));
        }
        
        $mobileNumber = $request->mobile_number;
        $request->validate([
            'vendor_title' => 'required|string|min:2|max:100',
            'username' => 'required|string|alpha_dash|min:2|max:45|unique:users,username',
            'first_name' => 'required|string|min:1|max:45',
            'last_name' => 'required|string|min:1|max:45',
            'mobile_number' => [
                'required',
                'min:9',
                'max:15',
                function ($attribute, $value, $fail) use ($mobileNumber) {
                    $exists = User::where('mobile_number', $mobileNumber)->exists();
                    if ($exists) {
                        $fail('The mobile number has already been taken with given country code.');
                    }
                }
            ],
            'email' => 'required|string|email|max:255|unique:users,email' . (getAppSettings('disallow_disposable_emails') ? '|indisposable' : ''),
            'password' => 'required|string|confirmed|min:8',
            'password_confirmation' => 'required',
        ]);
       
        $processReaction = $this->authService->register($request->all());

        return $processReaction['success']
            ? $this->successResponse($processReaction['data'], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    public function pwaManifest()
    {
        return response(view('vendors.pwa-manifest'))
            ->header('Content-Type', 'application/manifest+json');
    }

    public function pwaServiceWorker()
    {
        return response(view('vendors.pwa-service-worker-js'))
            ->header('Content-Type', 'text/javascript');
    }

    public function infoPage($vendorSlug, $pageSlug)
    {
        return view('vendors.info-page-view',
            $this->vendorService->pageInfo($pageSlug)
        );
    }

    /**
     * Prepare Vendor's Delete
     */
    public function prepareVendorDelete($vendorIdOrUid)
    {
        $processReaction = $this->vendorService->prepareVendorDelete($vendorIdOrUid);
        return $processReaction['success']
            ? $this->successResponse([], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * Prepare Vendor's Permanant Delete
     */
    public function prepareVendorPermanentDelete($vendorIdOrUid)
    {
        $processReaction = $this->vendorService->prepareVendorPermanentDelete($vendorIdOrUid);
        return $processReaction['success']
            ? $this->successResponse([], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * Prepare Update Vendor Data
     */
    public function prepareUpdateVendorData($vendorIdOrUid)
    {
        $processReaction = $this->vendorService->prepareVendorUpdateData($vendorIdOrUid);
        return $processReaction['success']
            ? $this->successResponse($processReaction['data'], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * Update Vendor's Data
     */
    public function updateVendorData(Request $request)
    {
        if(str_starts_with($request->get('mobile_number'), '0') or str_starts_with($request->get('mobile_number'), '+')) {
            return $this->errorResponse(__tr('mobile number should be numeric value without prefixing 0 or +.'));
        }
        
        $mobileNumber = $request->mobile_number;
        $userUid = $request->userIdOrUid;
        
        $request->validate([
            'vendorIdOrUid' => 'required',
            'userIdOrUid' => '',
            'title' => 'required|string|min:2|max:100',
            'username' => [
                'required',
                'string',
                'alpha_dash',
                'min:2',
                'max:45',
                Rule::unique('users', 'username')->ignore($request->userIdOrUid, '_uid')
            ],
            'first_name' => 'required|string|min:1|max:45',
            'last_name' => 'required|string|min:1|max:45',
            'mobile_number' => [
                'required',
                'min:9',
                'max:15',
                function ($attribute, $value, $fail) use ($mobileNumber, $userUid) {
                    $exists = User::where('mobile_number', $mobileNumber)
                        ->where('_uid', '!=', $userUid)
                        ->exists();
                    if ($exists) {
                        $fail('The mobile number has already been taken with given country code.');
                    }
                }
            ],
            'email' => [
                'required',
                'email',
                (getAppSettings('disallow_disposable_emails') ? 'indisposable' : ''),
                Rule::unique('users', 'email')->ignore($request->userIdOrUid, '_uid')
            ],
            'status' => '',
        ]);
        
        $processReaction = $this->vendorService->processVendorUpdate($request->all());
        return $processReaction['success']
            ? $this->successResponse([], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * Change Password Vendor Data
     */
    public function changePasswordVendorData($vendorIdOrUid)
    {
        $processReaction = $this->vendorService->prepareVendorPasswordData($vendorIdOrUid);
        return $processReaction['success']
            ? $this->successResponse($processReaction['data'], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * Change Password Vendor
     */
    public function changePasswordVendor(Request $request)
    {
        $request->validate([
            'password' => ['required', 'min:6', 'confirmed'],
            'password_confirmation' => ['required', 'min:6', 'same:password'],
        ]);
        
        $processReaction = $this->vendorService->processChangePasswordBySuperAdmin($request->all());
        return $processReaction['success']
            ? $this->successResponse([], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * Vendor Dashboard
     */
    public function vendorDashboard($vendorIdOrUid)
    {
        $vendorInfo = $this->vendorService->getBasicSettings($vendorIdOrUid);
        
        return view('central.vendors.dashboard', array_merge($this->dashboardService->prepareVendorDashboardData($vendorIdOrUid), [
            'vendorViewBySuperAdmin' => true,
            'vendorIdOrUid' => $vendorIdOrUid,
            'vendorInfo' => $vendorInfo,
            'vendorSlug' => $vendorInfo['slug'] ?? '',
        ]));
    }

    /**
     * Vendor Details
     */
    public function vendorDetails($vendorIdOrUid)
    {
        $vendorInfo = $this->vendorService->getBasicSettings($vendorIdOrUid);
        
        return view('central.vendors.subscription', array_merge($this->dashboardService->prepareVendorDashboardData($vendorIdOrUid), [
            'vendorViewBySuperAdmin' => true,
            'vendorIdOrUid' => $vendorIdOrUid,
            'vendorInfo' => $vendorInfo,
            'vendorSlug' => $vendorInfo['slug'] ?? '',
        ]));
    }

    /**
     * User login as
     */
    public function loginAsVendorAdmin(Request $request, $vendorUid)
    {
        $processReaction = $this->vendorService->processLoginAsVendorAdmin($vendorUid);
        
        if (!$processReaction['success']) {
            return $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
        }
        
        $redirectUrl = hasVendorAccess() ? route('vendor.console') : route('home');
        return redirect()->to($redirectUrl)->with('success', $processReaction['message']);
    }

    /**
     * User logout as
     */
    public function logoutAsVendorAdmin(Request $request)
    {
        $processReaction = $this->vendorService->processVendorAdminLogoutAs();
        
        $redirectUrl = hasVendorAccess() ? route('central.vendors') : route('home');
        return redirect()->to($redirectUrl)->with('success', $processReaction['message']);
    }

    /**
     * Get vendor settings.
     */
    public function settings(): JsonResponse
    {
        $result = $this->vendorService->getSettings();

        if ($result['success']) {
            return $this->successResponse($result['data']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Update vendor settings.
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $data = $request->all();

        $result = $this->vendorService->updateSettings($data);

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Get vendors datatable.
     */
    public function datatable(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);

        $result = $this->vendorService->getDatatable($perPage);

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'pagination' => $result['pagination'],
            ]);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }
}
