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


use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Laravel\Cashier\Subscription;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Events\VendorChannelBroadcast;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorUser;
use App\Models\ManualSubscription;
use App\Models\Country;
use App\Models\Page;
use App\Models\ActivityLog;
use App\Support\SubscriptionPlanDetails;

if (! function_exists('getUserAuthInfo')) {
    /**
     * get the authenticated user info
     *
     * @param  int|string  $itemOrStatusCode
     * @return mixed
     */
    function getUserAuthInfo($itemOrStatusCode = null)
    {
        $userAuthInfo = [
            'authorized' => false,
            'reaction_code' => 9, // Not Authenticated
        ];

        if (Auth::check()) {
            // DO NOT cache user auth info - always get fresh data from Auth::user()
            // This prevents showing wrong user info after login/logout
            $user = User::with('role', 'vendor')->find(Auth::id());
            $vendorUser = null;
            $vendorId = $user->vendors__id ?? null;
            $vendorUid = $user->vendor->_uid ?? null;
            $vendorStatus = $user->vendor->status ?? null;
            if ($user->user_roles__id == 3) {
                $vendorUser = VendorUser::where('users__id', $user->_id)->first();
                $vendorId = $vendorUser->vendors__id;
                $vendor = Vendor::where('_id', $vendorId)->first();
                $vendorUid = $vendor->_uid;
                $vendorStatus = $vendor->status;
            }
            $userAuthInfo = [
                'authorized' => true,
                'reaction_code' => (! is_string($itemOrStatusCode) and ! empty($itemOrStatusCode))
                    ? $itemOrStatusCode : 10, // 10 is Authenticated
                'id' => $user->_id,
                'uuid' => $user->_uid,
                'role_id' => $user->role->_id,
                'role_title' => $user->role->title ?? '',
                'vendor_id' => $vendorId,
                'vendor_created_at' => $user->created_at ?? null,
                'vendor_uid' => $vendorUid,
                'vendor_status' => $vendorStatus,
                'personnel' => $user->_id,
                'status' => $user->status,
                'timezone' => $user->timezone ?? config('app.timezone'),
                'country_id' => $user->countries__id,
                'permissions' => $vendorUser?->__data['permissions'],
                'profile' => [
                    'username' => $user->username ?? '',
                    'full_name' => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')),
                    'first_name' => $user->first_name ?? '',
                    'last_name' => $user->last_name ?? '',
                    'email' => $user->email ?? '',
                    'mobile_number' => $user->mobile_number ?? '',
                ],
            ];
        }

        if (is_string($itemOrStatusCode)) {
            return array_get($userAuthInfo, $itemOrStatusCode, null);
        }

        return $userAuthInfo;
    }
}

if (! function_exists('isLoggedIn')) {
    /**
     * Check if user logged in or not
     *
     * @return bool
     */
    function isLoggedIn()
    {
        return Auth::check();
    }
}

if (! function_exists('getActivePages')) {
    function getActivePages()
    {
        return [
            ['title' => 'Home', 'slug' => 'home', '_uid' => '1'],
            ['title' => 'Pricing', 'slug' => 'pricing', '_uid' => '2'],
            ['title' => 'Contact', 'slug' => 'contact', '_uid' => '3'],
        ];
    }
}

if (! function_exists('slugIt')) {
    function slugIt($title, $separator = '-')
    {
        $flip = $separator == '-' ? '_' : '-';

        $title = preg_replace('![' . preg_quote($flip) . ']+!u', $separator, $title);

        $title = preg_replace('![' . preg_quote($separator) . '\s]+!u', $separator, $title);

        return Str::slug(strtolower(trim($title, $separator)));
    }
}

if (! function_exists('dispatchVendorWebhook')) {
    /**
     * Dispatch vendor Webhook
     *
     * @return mixed
     */
    function dispatchVendorWebhook($vendorId, $payload = [])
    {
        $payload = array_merge([
            'contact' => null,
            'message' => [
                'whatsapp_business_phone_number_id' => null,
                'whatsapp_message_id' => null,
                'replied_to_whatsapp_message_id' => null,
                'is_new_message' => null,
                'body' => null,
                'status' => null,
                'media' => null,
            ],
            'whatsapp_webhook_payload' => null,
        ], $payload);
        $vendorPlanDetails = vendorPlanDetails('api_access', 0, $vendorId);
        if ($vendorPlanDetails['is_limit_available'] and getVendorSettings('enable_vendor_webhook', null, null, $vendorId) and ($vendorWebhookEndpoint = getVendorSettings('vendor_webhook_endpoint', null, null, $vendorId))) {
            try {
                Http::post($vendorWebhookEndpoint, $payload); //->throw();
            } catch (\Throwable $th) {
                // __logDebug('Webhook error:');
                // __logDebug($th->getMessage());
            }
        }
    }
}
if (! function_exists('setRedirectAlertMessage')) {
    /**
     * Set alert redirect message
     *
     * @return void
     */
    function setRedirectAlertMessage($message, $messageType = 'info')
    {
        session()->flash('alertMessage', $message);
        session()->flash('alertMessageType', $messageType);
    }
}

if (! function_exists('swaksharyipadtalni')) {
    function swaksharyipadtalni()
    {
        return true;
    }
}
if (! function_exists('swaksharyipadtalniforadditionals')) {
    function swaksharyipadtalniforadditionals($item)
    {
        return true;
    }
}



/**
 * Check request coming from mobile app
 *
 * @return number.
 *-------------------------------------------------------- */
if (! function_exists('isMobileAppRequest')) {
    function isMobileAppRequest()
    {
        //Check request coming from mobile app
        return request()->header('Api-Request-Signature') === 'mobile-app-request';
    }
}

/**
 * sets the Authentication token (jwt)
 *
 * @return boolean.
 *-------------------------------------------------------- */
if (! function_exists('setAccessToken')) {
    function setAccessToken($token)
    {
        //set token
        config(['app.additional' => [
            'token_refreshed' => $token,
        ]]);
    }
}
/**
 * Check if AI bot available
 *
 * @return boolean.
 *-------------------------------------------------------- */
if (! function_exists('isAiBotAvailable')) {
    function isAiBotAvailable($vendorId = null)
    {
        if (!$vendorId) {
            $vendorId = getVendorId();
        }
        return (getVendorSettings('enable_flowise_ai_bot', null, null, $vendorId) and getVendorSettings('flowise_url', null, null, $vendorId)) or (getVendorSettings('enable_open_ai_bot', null, null, $vendorId) and getVendorSettings('open_ai_access_key', null, null, $vendorId));
    }
}

if (! function_exists('getDemoNumbersForTest')) {
    /**
     * Check if number is registered for demo
     *
     * @return void
     */
    function getDemoNumbersForTest($checkThisNumber = null, $returnString = false, $ignoreTestContact = false)
    {
        $demoAccountTestPhoneNumbers = [];
        if (!$ignoreTestContact) {
            $demoAccountTestPhoneNumbers = [
                config('__misc.demo_test_recipient_contact_number')
            ];
        }
        $collectedNumbers = [];
        if (isMobileAppRequest()) {
            $numbers = array_unique(array_filter(explode(',', request()->demo_phone_numbers)));
            if ($numbers) {
                foreach ($numbers as $phoneNumber) {
                    $numLength = strlen((string) $phoneNumber);
                    if (!is_numeric($phoneNumber) or $numLength < 9) {
                        continue;
                    }
                    $collectedNumbers[] = ltrim((string) ltrim((string) $phoneNumber, '+'), '0');
                }
            }
        }

        $demoAccountTestPhoneNumbers = array_unique(array_filter(array_merge($demoAccountTestPhoneNumbers, session('__demoAccountTestPhoneNumbers') ?: [], $collectedNumbers)));
        if ($checkThisNumber) {
            return in_array($checkThisNumber, $demoAccountTestPhoneNumbers);
        }
        if ($returnString) {
            return implode(',', $demoAccountTestPhoneNumbers);
        }
        return $demoAccountTestPhoneNumbers;
    }
}

if (! function_exists('whatsAppServiceEngine')) {
    /**
     * Get WhatsApp Service Engine Instance
     *
     * @return \App\Services\WhatsAppServiceService
     */
    function whatsAppServiceEngine()
    {
        return app()->make(\App\Services\WhatsAppServiceService::class);
    }
}

if (! function_exists('getUserAppTheme')) {
    /**
     * Get User App Theme
     *
     * @return string
     */
    function getUserAppTheme()
    {
        $themeOptions = configItem('theme_options');
        $appTheme = '';
        // Check if theme changes are allowed and if a custom theme exists in the session
        if (getAppSettings('allow_to_change_theme') and session()->has('users_current_app_theme')) {
            $appTheme = session('users_current_app_theme');
        }
        if (!(getAppSettings('allow_to_change_theme')) or ! $appTheme) {
            // Default theme from settings
            $appTheme = getAppSettings('current_app_theme');
        }
        return $appTheme;
    }
}
if (! function_exists('logSystemVendorChatMessage')) {
    /**
     * Log System message in vendor chat
     *
     * @param eloquent $contact
     * @param string $action
     * @param string $dynamicTitle
     * @return eloquent|bool
     */
    function logSystemVendorChatMessage($contact, $action, $dynamicTitle)
    {
        return storeWhatsAppLogChatHistory([
            'status' => 'initialize',
            'contacts__id' => $contact->_id,
            'vendors__id' => $contact->vendors__id,
            'contact_wa_id' => $contact->wa_id,
            'is_system_message' => 1,
            'is_incoming_message' => 0,
            'messaged_at' => now(),
            '__data' => [
                'system_message_data' => [
                    'action' => $action,
                    'dynamicKey' => '__dynamicTitle__',
                    'dynamicValue' => $dynamicTitle
                ]
            ]
        ]);
    }
}

// WhatsAppMessageLogRepository
if (! function_exists('storeWhatsAppLogChatHistory')) {
    /**
     * Store WhatsApp Log Chat History
     *
     * @return mixed
     */
    function storeWhatsAppLogChatHistory($inputData)
    {
        $whatsAppMessageLogRepository = new WhatsAppMessageLogRepository();

        return $whatsAppMessageLogRepository->storeIt($inputData);
    }
}

if (! function_exists('darkenColorValue')) {
    function darkenColorValue($hexColor, $percent = 50)
    {
        $hexColor = str_replace('#', '', $hexColor);
        $r = hexdec(substr($hexColor, 0, 2));
        $g = hexdec(substr($hexColor, 2, 2));
        $b = hexdec(substr($hexColor, 4, 2));
        $factor = 1 - ($percent / 100);
        $r = max(0, min(255, $r * $factor));
        $g = max(0, min(255, $g * $factor));
        $b = max(0, min(255, $b * $factor));
        return sprintf("#%02x%02x%02x", $r, $g, $b);
    }
}

if (! function_exists('getViaSharedUrl')) {
    function getViaSharedUrl(string $webhookUrl)
    {
        if (config('app.debug')) {
            $webhookUrl = config('__misc.ngrok_url') ? strtr($webhookUrl, [
                (request()->isSecure() ? secure_url('/') : url('/')) . '/' => config('__misc.ngrok_url'),
            ]) : $webhookUrl;
        }
        return $webhookUrl;
    }
}

if (! function_exists('getConfigPlans')) {
    function getConfigPlans($plansItem = null)
    {
        if ($plansItem) {
            return config('lw-plans.' . $plansItem);
        }

        return config('lw-plans', []);
    }
}

if (! function_exists('getConfigFreePlan')) {
    function getConfigFreePlan($plansItem = null)
    {
        if ($plansItem) {
            return getConfigPlans('free.' . $plansItem);
        }

        return getConfigPlans('free');
    }
}

if (! function_exists('getFreePlan')) {
    function getFreePlan($plansItem = null)
    {
        $configFreePlan = getConfigPlans('free');
        if ($plansItem) {
            return \Illuminate\Support\Arr::get($configFreePlan, $plansItem);
        }

        return $configFreePlan;
    }
}

if (! function_exists('getConfigPaidPlans')) {
    function getConfigPaidPlans($plansItem = null)
    {
        if ($plansItem) {
            return getConfigPlans('paid.' . $plansItem);
        }

        return getConfigPlans('paid');
    }
}

if (! function_exists('getPaidPlans')) {
    function getPaidPlans($plansItem = null)
    {
        $configPaidPlans = getConfigPlans('paid');
        if ($plansItem) {
            return \Illuminate\Support\Arr::get($configPaidPlans, $plansItem);
        }

        return $configPaidPlans;
    }
}

if (! function_exists('getVendorSettings')) {
    /**
     * Get vendor settings from database or config defaults
     *
     * @param  string  $itemName  Setting name to retrieve
     * @param  string|null  $itemKeys  Nested key to retrieve from the setting
     * @param  string|null  $otherItem  Other item (for complex queries)
     * @param  int|string|null  $forVendorIdOrUid  Specific vendor ID or UID
     * @return mixed
     */
    function getVendorSettings($itemName, $itemKeys = null, $otherItem = null, $forVendorIdOrUid = null)
    {
        if ($itemKeys) {
            return Arr::get(getVendorSettings($itemName), $itemKeys);
        }

        // Get vendor ID
        $vendorId = null;
        if ($forVendorIdOrUid) {
            $vendor = \App\Models\Vendor::where('_id', $forVendorIdOrUid)
                ->orWhere('_uid', $forVendorIdOrUid)
                ->first();
            if ($vendor) {
                $vendorId = $vendor->_id;
            }
        } else {
            $vendorId = getVendorId();
        }

        if (!$vendorId) {
            return null;
        }

        // Get default settings from config
        $defaultSettings = config('__vendor-settings.items');
        if (empty($defaultSettings)) {
            return null;
        }

        // Get all vendor settings from database (cached)
        $storeConfiguration = \Illuminate\Support\Facades\Cache::remember('vendor_setting_all_' . $vendorId, 60, function () use ($vendorId) {
            $appSettings = [];

            // Get settings from database
            $configurationSettings = \App\Models\VendorSettings::where('vendors__id', $vendorId)
                ->select('name', 'value', 'data_type')
                ->get();

            if (!$configurationSettings->isEmpty()) {
                foreach ($configurationSettings as $configurationSetting) {
                    // Decrypt if needed (data_type 3 is encrypted)
                    $value = $configurationSetting->value;

                    // Cast value based on data_type
                    if ($configurationSetting->data_type == 2) {
                        // Boolean
                        $value = (bool) $value;
                    } elseif ($configurationSetting->data_type == 3) {
                        // Integer
                        $value = (int) $value;
                    } elseif ($configurationSetting->data_type == 4) {
                        // Array/JSON
                        $value = is_string($value) ? json_decode($value, true) : $value;
                    } else {
                        // String
                        $value = (string) $value;
                    }

                    $appSettings[$configurationSetting->name] = $value;
                }
            }

            // Add vendor data
            $vendor = \App\Models\Vendor::where('_id', $vendorId)
                ->select('logo_image', 'slug', 'title', 'favicon')
                ->first();

            if ($vendor) {
                $appSettings['logo_image'] = $vendor->logo_image;
                $appSettings['favicon'] = $vendor->favicon;
                $appSettings['slug'] = $vendor->slug;
                $appSettings['title'] = $vendor->title;
            }

            return $appSettings;
        });

        // Find the item in default settings to get its default value and data type
        foreach ($defaultSettings as $defaultSetting) {
            if (array_key_exists($itemName, $defaultSetting)) {
                $defaultValue = $defaultSetting[$itemName]['default'] ?? null;

                // If value exists in database, return it (cast to correct type)
                if (array_key_exists($itemName, $storeConfiguration)) {
                    return $storeConfiguration[$itemName];
                }

                // Return default value
                return $defaultValue;
            }
        }

        return null;
    }
}

if (! function_exists('getVendorId')) {
    /**
     * Get current vendor ID
     *
     * @return int|null
     */
    function getVendorId()
    {
        if (Auth::check()) {
            $user = Auth::user();
            // CRITICAL FIX: Use vendors__id column FIRST, not the vendor relation
            // The vendor relation can be cached or loaded from a previous request
            if (!empty($user->vendors__id)) {
                return (int) $user->vendors__id;
            }
            // For vendor team members (role 3), get vendor from VendorUser
            if ($user->user_roles__id == 3) {
                $vendorUser = \App\Models\VendorUser::where('users__id', $user->_id)->first();
                if ($vendorUser && !empty($vendorUser->vendors__id)) {
                    return (int) $vendorUser->vendors__id;
                }
            }
        }
        return null;
    }
}

if (! function_exists('ignoreFacebookApiError')) {
    /**
     * Get or set ignore Facebook API error state
     *
     * @param  bool|null  $state
     * @return mixed
     */
    function ignoreFacebookApiError($state = null)
    {
        if ($state === null) {
            return config('app.ignore_facebook_api_error', false);
        }
        config(['app.ignore_facebook_api_error' => $state]);
        return $state;
    }
}
