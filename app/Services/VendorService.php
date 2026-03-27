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
 * VendorService.php - Main service file
 *
 * This file is part of the Vendor service.
 *-----------------------------------------------------------------------------*/

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorUser;

class VendorService
{

    /**
     * Prepare User Data table list.
     *
     * @param  int  $status
     *
     *---------------------------------------------------------------- */
     public function prepareVendorDataTableList()
     {
         $query = Vendor::leftJoin('users', 'users.vendors__id', '=', 'vendors._id')
             ->select(
                 'vendors._id',
                 'vendors._uid',
                 'vendors.title',
                 'vendors.created_at',
                 'vendors.status',
                 'vendors.slug',
                 'users._id as userId',
                 'users.username',
                 'users.email',
                 'users.status as user_status',
                 'users.mobile_number',
                 DB::raw("CONCAT(COALESCE(users.first_name, ''), ' ', COALESCE(users.last_name, '')) AS fullName")
             );

         // Get total count
         $total = $query->count();

         // Apply pagination and sorting (simplified, assuming default)
         $data = $query->paginate(10); // or use request params

         $isDemoMode = isDemo();
         $orderStatuses = configItem('status_codes');
         $requireColumns = [
             '_id',
             '_uid',
             'title',
             'created_at' => function ($key) {
                 return formatDate($key['created_at']);
             },
             'fullName' => function ($key) use (&$isDemoMode) {
                 return $isDemoMode ? maskForDemo($key['fullName'], 'fullName') : $key['fullName'];
             },
             'status' => function ($key) use ($orderStatuses) {
                 return Arr::get($orderStatuses, $key['status']);
             },
             'status_code' => function ($key) use ($orderStatuses) {
                 return $key['status'];
             },
             'user_status' => function ($key) use ($orderStatuses) {
                 return Arr::get($orderStatuses, $key['user_status']);
             },
             'email' => function ($key) use (&$isDemoMode) {
                 return $isDemoMode ? maskForDemo($key['email'], 'email') : $key['email'];
             },
             'mobile_number' => function ($key) use (&$isDemoMode) {
                 return $isDemoMode ? maskForDemo($key['mobile_number'], 'mobile_number') : $key['mobile_number'];
             },
             'username' => function ($key) use (&$isDemoMode) {
                 return $isDemoMode ? maskForDemo($key['username'], 'username') : $key['username'];
             },
             'userId',
             'slug',
         ];

          $rawData = $data->items();
          $enhancedData = [];

          foreach ($rawData as $vendorModel) {
              $key = is_array($vendorModel) ? $vendorModel : $vendorModel->toArray();
              $newDataFormat = [];
              foreach ($requireColumns as $dataItemKey => $dataItemValue) {
                  if (is_numeric($dataItemKey)) {
                      $newDataFormat[$dataItemValue] = $key[$dataItemValue];
                  } elseif (is_callable($dataItemValue)) {
                      $newDataFormat[$dataItemKey] = call_user_func($dataItemValue, $key);
                  } else {
                      $newDataFormat[$dataItemKey] = $key[$dataItemValue];
                  }
              }
              $primaryKey = array_key_exists('_id', $key) ? '_id' : 'id';
              $newDataFormat['DT_RowId'] = 'rowid_'.$key[$primaryKey];
              $enhancedData[] = $newDataFormat;
          }

         return [
             'recordsTotal' => $total,
             'data' => $enhancedData,
             'recordsFiltered' => $total,
             'draw' => (int) request()->get('draw'),
             'response_token' => (int) request()->get('fresh'),
         ];
     }

    /**
     * Get Vendor Basic Settings
     *
     * @return array|null
     */
    public function getBasicSettings($vendorUid = null)
    {
        if (! $vendorUid) {
            $vendorUid = getVendorUid();
            abortIf(!$vendorUid);
        }
        $vendorData = Vendor::where('_uid', $vendorUid)->first();
        if (!$vendorData) {
            return [
                'title' => null,
                'id' => null,
                'uid' => null,
                'slug' => null,
                'logo_image' => null,
                'logo_url' => null,
            ];
        }

        return [
            'title' => $vendorData->title,
            'id' => $vendorData->_id,
            'uid' => $vendorData->_uid,
            'slug' => $vendorData->slug,
            'status' => $vendorData->status,
            'logo_image' => $vendorData->logo_image,
            'logo_url' => getVendorSettings('logo_image_url'),
        ];
    }

    /**
     * get the page info from config
     *
     * @param  string  $pageSlug
     * @return string
     */
    public function pageInfo($pageSlug)
    {
        $pageSlug = str_slug($pageSlug, '_');
        $pageInfo = getVendorSettings($pageSlug);
        $pagesAllowed = [
            'info_terms_and_conditions',
            'info_refund_policy',
        ];
        if ($pageInfo and in_array($pageSlug, $pagesAllowed)) {
            return [
                'pageId' => $pageSlug,
                'pageData' => $pageInfo,
            ];
        }
        abort(404, __tr('Not Found'));
    }

    /**
     * Prepare Vendor Delete
     *
     * @param  mix  $vendorIdOrUid
     * @return array
     */
    public function prepareVendorDelete($vendorIdOrUid)
    {
        $vendor = Vendor::where('_uid', $vendorIdOrUid)->first();

        // Check if $vendor not exist then throw not found
        // exception
        if (!$vendor) {
            return $this->engineReaction(18, null, __tr('Vendor not found.'));
        }
        // check if already soft deleted
        if ($vendor->status == 5) {
            return $this->engineReaction(18, null, __tr('Vendor already in soft deleted state.'));
        }
        $result = DB::transaction(function () use ($vendor) {
            $keyValue = [
                'status' => 5,
            ];
            // mark user as deleted
            /* if ($user = User::where('vendors__id', $vendor->_id)->first()) {
                if (!$user->update($keyValue)) {
                    return false;
                }
            } */
            // ask to delete the record
            if ($vendor->update($keyValue)) {
                // if successful
                return ['success' => true, 'data' => ['show_message' => true], 'message' => __tr('Vendor soft deleted successfully')];
            }

            return ['success' => false, 'data' => ['show_message' => true], 'message' => __tr('Failed to delete vendor')];
        });

        return $result;
    }

    /**
     * Prepare Vendor Update Data
     *
     * @param  mix  $vendorIdOrUid
     * @return array
     */
    public function prepareVendorUpdateData($vendorIdOrUid)
    {
        $vendor = Vendor::leftJoin('users', 'users.vendors__id', '=', 'vendors._id')
            ->select(
                'vendors._id',
                'vendors._uid',
                'vendors.title',
                'vendors.created_at',
                'vendors.status as store_status',
                'users._id as userId',
                'users._uid as userUId',
                'users.username',
                'users.email',
                'users.status',
                'users.first_name',
                'users.last_name',
                'users.mobile_number',
                DB::raw('CONCAT(users.first_name, " ", users.last_name) AS FullName')
            )
            ->where('vendors._uid', $vendorIdOrUid)
            ->first();
        // Check if $vendor not exist then throw not found
        // exception
        if (!$vendor) {
            return $this->engineReaction(18, null, __tr('Vendor not found.'));
        }
        $vendor = $vendor->toArray();
        $isDemoMode = isDemo();
        if($isDemoMode) {
            $vendor['username'] = maskForDemo($vendor['username']);
            $vendor['email'] = maskForDemo($vendor['email']);
            $vendor['first_name'] = maskForDemo($vendor['first_name']);
            $vendor['last_name'] = maskForDemo($vendor['last_name']);
        }

        return $this->engineReaction(1, $vendor);
    }

    /**
     * Process Vendor Update
     *
     * @param  array  $inputData
     * @return array
     */
    public function processVendorUpdate($inputData)
    {
        $vendorData = Vendor::where('_uid', $inputData['vendorIdOrUid'])->first();
        $userData = User::where('_uid', $inputData['userIdOrUid'])->first();

        $requireColumnsForVendor = [
            'title' => $inputData['title'],
            'status' => formSwitchValue($inputData['store_status']),
        ];

        $requireColumnsForUser = [
            'first_name' => $inputData['first_name'],
            'last_name' => $inputData['last_name'],
            'username' => $inputData['username'],
            'email' => $inputData['email'],
            'mobile_number' => $inputData['mobile_number'],
            'status' => formSwitchValue($inputData['status']),
        ];
        $updateUserData = $userData->update($requireColumnsForUser);
        $updateAccountData = $vendorData->update($requireColumnsForVendor);
        if ($updateUserData or $updateAccountData) {
            return $this->engineReaction(1, null, __tr('Vendor updated.'));
        }

        return $this->engineReaction(14, null, __tr('Vendor not updated.'));
    }

    /**
     * Prepare Vendor Password Data
     *
     * @param  int  $inputData
     * @return array|string
     */
    public function prepareVendorPasswordData($inputData)
    {
        $user = User::where('_uid', $inputData)->first();
        // Check if $user not exist then throw not found
        // exception
        if (!$user) {
            return $this->engineReaction(18, null, __tr('Vendor not found.'));
        }

        return $this->engineReaction(1, $user->toArray());
    }

    /**
     * Process Change Password By SuperAdmin
     *
     * @param  array  $inputData
     * @return array
     */
    public function processChangePasswordBySuperAdmin($inputData)
    {
        $user = User::find($inputData['users_id']);

        if (!$user) {
            return $this->engineReaction(18, null, __tr('Author not found.'));
        }
        // This variable give the update password field.
        $updateData = [
            'password' => Hash::make($inputData['password']),
        ];

        if ($user->update($updateData)) {
            return $this->engineReaction(1, null, __tr('Password updated.'));
        }

        return $this->engineReaction(14, null, __tr('Password not updated.'));
    }

    /**
      * Process login as for Team Member
      *
      * @param  string $userIdOrUid
      *
      * @return  EngineResponse
      *---------------------------------------------------------------- */

    public function processLoginAsVendorAdmin($vendorUid)
    {
        // demo
        if(isDemo()) {
            return $this->engineFailedResponse([], __tr('Functionality is disabled for demo'));
        }
        //   $vendorId = getVendorId();
        $vendor = Vendor::where('_uid', $vendorUid)->first();
        if(!$vendor) {
            return $this->engineFailedResponse([], __tr('Invalid vendor'));
        }
        $user = User::with('role')->where('vendors__id', $vendor->_id)->first();
        if(!$user) {
            return $this->engineFailedResponse([], __tr('Invalid user'));
        }
        // check if the user is vendor admin
        if($user->role->_id !== 2) {
            return $this->engineFailedResponse([], __tr('Invalid user role'));
        }

        if($user->_id == getUserID()) {
            return $this->engineFailedResponse([], __tr('You can not logged in to your own account.'));
        }
        session([
            'loggedBySuperAdmin' => [
                'id' => getUserID(),
                'name' => getUserAuthInfo('profile.full_name'),
            ]
        ]);
        Auth::loginUsingId($user->_id);
        return $this->engineSuccessResponse([
            'show_message' => true,
        ], __tr('Welcome, you are logged as __userName__ successfully.', [
            '__userName__' => $user->full_name
        ]));
    }

    /**
    * Process logout as for Vendor admin
    *
    *
    * @return  array
    *---------------------------------------------------------------- */

    public function processVendorAdminLogoutAs()
    {
        Auth::logout();
        Auth::loginUsingId(session('loggedBySuperAdmin.id'));
        session()->forget('loggedBySuperAdmin');
        return [
            'success' => true,
            'data' => ['show_message' => true],
            'message' => __tr('Welcome, back to your account.'),
        ];
    }
     /**
      * Prepare Vendor Delete
      *
      * @param  mix  $vendorIdOrUid
      * @return array
      */
    public function prepareVendorPermanentDelete($vendorIdOrUid)
    {
        $vendor = Vendor::where('_uid', $vendorIdOrUid)->first();
        // Check if $vendor not exist then throw not found
        // exception
        if (!$vendor) {
            return [
                'success' => false,
                'data' => null,
                'message' => __tr('Vendor not found.'),
            ];
        }
        // disconnect vendor setup
        try {
            ignoreFacebookApiError(true);
            app()->make(\App\Services\WhatsAppServiceService::class)->processDisconnectAccount($vendor->_id);
            ignoreFacebookApiError(false);
        } catch (\Throwable $th) {
            ignoreFacebookApiError(false);
            //throw $th;
        }
        // ask to delete the record
        if ($vendor->delete()) {
            // if successful
            return [
                'success' => true,
                'data' => [],
                'message' => __tr('Vendor deleted successfully'),
            ];
        }

        // if failed to delete
        return [
            'success' => false,
            'data' => [],
            'message' => __tr('Failed to delete Vendor'),
        ];

    }

    private function engineReaction($reactionCode, $data = null, $message = null, $httpCode = null)
    {
        return [
            'reaction_code' => (int) $reactionCode,
            'data' => $data,
            'message' => $message,
            'http_code' => $httpCode,
        ];
    }

    private function engineResponse($reactionCode, $data = [], $message = null, $httpCode = null)
    {
        return $this->engineReaction($reactionCode, $data, $message, $httpCode);
    }

    private function engineSuccessResponse(array $data = [], ?string $message = null, ?int $httpCode = null)
    {
        return $this->engineResponse(1, $data, $message, $httpCode);
    }

    private function engineFailedResponse(array $data = [], ?string $message = null, ?int $httpCode = null)
    {
        return $this->engineResponse(2, $data, $message, $httpCode);
    }
}
