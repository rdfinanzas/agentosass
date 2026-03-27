<?php
/**
 * WhatsJet
 *
 * This file is part of the WhatsJet software package developed and licensed by livelyworks.
 *
 * You must have a valid license to use this software.
 *
 * © 2025 livelyworks. All rights reserved.
 * Redistribution or resale of this file, in whole or in part, is prohibited without prior written permission from the author.
 *
 * For support or inquiries, contact: contact@livelyworks.net
 *
 * @package     WhatsJet
 * @author      livelyworks <contact@livelyworks.net>
 * @copyright   Copyright (c) 2025, livelyworks
 * @website     https://livelyworks.net
 */


/**
 * UserController.php - Controller file
 *
 * This file is part of the User component.
 *-----------------------------------------------------------------------------*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use App\Models\User;

class UserController extends Controller
{
    /**
     * @var UserService - User Service
     */
    protected $userService;

    /**
     * Constructor
     *
     * @param  UserService  $userService  - User Service
     * @return void
     *-----------------------------------------------------------------------*/
    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Show form for editing profile.
     */
    public function profileEditForm()
    {
        return view('vendor.user.profile-edit');
    }

    /**
     * Update Profile
     */
    public function updateProfile(Request $request)
    {
        if(str_starts_with($request->get('mobile_number'), '0') or str_starts_with($request->get('mobile_number'), '+')) {
            return $this->errorResponse(__tr('mobile number should be numeric value without prefixing 0 or +.'));
        }
        
        $vendorId = getVendorId();
        $mobileNumber = $request->mobile_number;
        
        $request->validate([
            'first_name' => ['required', 'min:3'],
            'last_name' => ['required', 'min:3'],
            'mobile_number' => [
                'required',
                'min:9',
                'max:15',
                function ($attribute, $value, $fail) use ($mobileNumber, $vendorId) {
                    $exists = User::where('mobile_number', $mobileNumber)
                        ->where('vendors__id', '!=', $vendorId)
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
                Rule::unique('users', 'email')->ignore(auth()->id(), '_id')
            ],
        ]);
        
        $processReaction = $this->userService->processUpdateProfile($request->all());

        return $processReaction['success']
            ? $this->successResponse($processReaction['data'] ?? [], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * ChangeLocale - It also managed from index.php.
     *---------------------------------------------------------------- */
    public function changeLocale(Request $request, $localeId = null)
    {
        if (is_string($localeId)) {
            changeAppLocale($localeId);
            if(!$request->ajax() && !$request->wantsJson()) {
                return redirect('/');
            }

            // Return response with reaction 21 to trigger page reload
            return response()->json([
                'success' => true,
                'reaction' => 21,
                'data' => [
                    'reloadPage' => true
                ],
                'message' => __tr('Locale changed successfully')
            ]);
        }
        return abort(404);
    }

    /**
     * ChangeLocale - It also managed from index.php.
     *---------------------------------------------------------------- */
    public function changeAppTheme(Request $request, $themeId = null)
    {
        if (is_string($themeId) && preg_match('/^[a-zA-Z0-9_-]+$/', $themeId)) {
            session(['users_current_app_theme' => $themeId]);
            if(!$request->ajax() && !$request->wantsJson()) {
                return redirect('/');
            }

            return $this->successResponse([], __tr('Theme changed successfully'));
        } else {
            return abort(404);
        }
    }

    /**
     * list of User
     *
     * @return  json object
     *---------------------------------------------------------------- */
    public function showUserView()
    {
        validateVendorAccess('administrative');
        return view('vendor.user.list');
    }
    
    /**
     * list of User
     *
     * @return  json object
     *---------------------------------------------------------------- */
    public function prepareUserList()
    {
        validateVendorAccess('administrative');
        return $this->userService->prepareUserDataTableSource();
    }

    /**
     * User process delete
     *
     * @param  mix $userIdOrUid
     *
     * @return  json object
     *---------------------------------------------------------------- */
    public function processUserDelete($userIdOrUid, Request $request)
    {
        validateVendorAccess('administrative');
        $processReaction = $this->userService->processUserDelete($userIdOrUid);
        return $processReaction['success']
            ? $this->successResponse([], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * User create process
     *
     * @param  object Request $request
     *
     * @return  json object
     *---------------------------------------------------------------- */
    public function processUserCreate(Request $request)
    {
        if(str_starts_with($request->get('mobile_number'), '0') or str_starts_with($request->get('mobile_number'), '+')) {
            return $this->errorResponse(__tr('mobile number should be numeric value without prefixing 0 or +.'));
        }
        
        validateVendorAccess('administrative');
        $mobileNumber = $request->mobile_number;
        
        $request->validate([
            'email' => 'required|string|email|unique:users,email' . (getAppSettings('disallow_disposable_emails') ? '|indisposable' : ''),
            'password' => 'required|string|min:8',
            'username' => 'required|string|unique:users|alpha_dash|min:2|max:45|unique:users,username',
            'first_name' => 'required|string|min:1|max:45',
            'last_name' => 'required|string|min:1|max:45',
            'mobile_number' => [
                'required',
                'min_digits:9',
                'numeric',
                'max_digits:15',
                function ($attribute, $value, $fail) use ($mobileNumber) {
                    $exists = User::where('mobile_number', $mobileNumber)->exists();
                    if ($exists) {
                        $fail('The mobile number has already been taken with given country code.');
                    }
                }
            ],
        ]);
        
        $processReaction = $this->userService->processUserCreate($request->all());
        
        return $processReaction['success']
            ? $this->successResponse($processReaction['data'], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * User login as
     *
     * @param  object Request $request
     *
     * @return  json object
     *---------------------------------------------------------------- */
    public function loginAsUser(Request $request, $userIdOrUid)
    {
        validateVendorAccess('administrative');
        $processReaction = $this->userService->processLoginAs($userIdOrUid);
        
        if(!$processReaction['success']) {
            return $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
        }
        
        $redirectUrl = hasVendorAccess() ? route('vendor.console') : route('home');
        
        return redirect()->to($redirectUrl)
            ->with('success', $processReaction['message']);
    }
    
    /**
     * User logout as
     *
     * @param  object Request $request
     *
     * @return  json object
     *---------------------------------------------------------------- */
    public function logoutAsUser(Request $request)
    {
        $processReaction = $this->userService->processLogoutAs();
        
        $redirectUrl = hasVendorAccess() ? route('vendor.console') : route('home');
        
        return redirect()->to($redirectUrl)
            ->with('success', $processReaction['message']);
    }

    /**
     * User get update data
     *
     * @param  mix $userIdOrUid
     *
     * @return  json object
     *---------------------------------------------------------------- */
    public function updateUserData($userIdOrUid)
    {
        validateVendorAccess('administrative');
        $processReaction = $this->userService->prepareUserUpdateData($userIdOrUid);
        return $processReaction['success']
            ? $this->successResponse($processReaction['data'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * User process update
     *
     * @param  mix @param  mix $userIdOrUid
     * @param  object Request $request
     *
     * @return  json object
     *---------------------------------------------------------------- */
    public function processUserUpdate(Request $request)
    {
        if(str_starts_with($request->get('mobile_number'), '0') or str_starts_with($request->get('mobile_number'), '+')) {
            return $this->errorResponse(__tr('mobile number should be numeric value without prefixing 0 or +.'));
        }
        
        validateVendorAccess('administrative');
        $mobileNumber = $request->mobile_number;
        $userUid = $request->userIdOrUid;
        
        $request->validate([
            'userIdOrUid' => 'required',
            'email' => [
                'required',
                'email',
                (getAppSettings('disallow_disposable_emails') ? 'indisposable' : ''),
                Rule::unique('users', 'email')->ignore($request->get('userIdOrUid'), '_uid')
            ],
            'password' => 'nullable|string|min:8',
            'first_name' => 'required|string|min:1|max:45',
            'last_name' => 'required|string|min:1|max:45',
            'mobile_number' => [
                'required',
                'numeric',
                'min_digits:9',
                'max_digits:15',
                function ($attribute, $value, $fail) use ($mobileNumber, $userUid) {
                    $exists = User::where('mobile_number', $mobileNumber)
                        ->where('_uid', '!=', $userUid)
                        ->exists();
                    if ($exists) {
                        $fail('The mobile number has already been taken with given country code.');
                    }
                }
            ],
        ]);
        
        $processReaction = $this->userService->processUserUpdate($request->get('userIdOrUid'), $request->all());
        
        return $processReaction['success']
            ? $this->successResponse([], $processReaction['message'])
            : $this->errorResponse($processReaction['message'], $processReaction['status'] ?? 400);
    }

    /**
     * Get user profile.
     */
    public function profile(): JsonResponse
    {
        $result = $this->userService->getProfile();

        if ($result['success']) {
            return $this->successResponse($result['data']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Get users datatable.
     */
    public function datatable(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);

        $result = $this->userService->getDatatable($perPage);

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'pagination' => $result['pagination'],
            ]);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Delete user.
     */
    public function delete($userId): JsonResponse
    {
        $result = $this->userService->delete($userId);

        if ($result['success']) {
            return $this->successResponse([], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }
}
