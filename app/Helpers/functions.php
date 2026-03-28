<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

if (! function_exists('__tr')) {
    /**
     * Translation helper
     *
     * @param  string  $key
     * @param  array  $replace
     * @return string
     */
    function __tr($key, $replace = [])
    {
        // Get current locale
        $locale = app()->getLocale();

        // Load translation file manually - use base_path, not resource_path
        $translations = [];
        $langFile = base_path("lang/{$locale}/messages.php");

        if (file_exists($langFile)) {
            $translations = include $langFile;
        }

        // Debug log (only for Dashboard key to avoid spam)
        if ($key === 'Dashboard' || $key === 'Settings') {
            \Log::info('__tr() debug:', [
                'key' => $key,
                'locale' => $locale,
                'langFile' => $langFile,
                'fileExists' => file_exists($langFile),
                'translationFound' => isset($translations[$key]),
                'translation' => $translations[$key] ?? 'NOT FOUND'
            ]);
        }

        // Get translation from array
        $translation = $translations[$key] ?? null;

        // If not found in custom file, try Laravel's standard system
        if ($translation === null) {
            $translation = trans($key, $replace);
        }

        // Apply replacements if needed (for __key__ => value format)
        if (!empty($replace) && is_array($replace)) {
            foreach ($replace as $search => $value) {
                $translation = str_replace($search, $value, $translation);
            }
        }

        return $translation ?: $key;
    }
}

if (! function_exists('viaFlashCache')) {
    /**
     * Flash cache helper function
     * Similar to Cache::remember() but without facade dependencies
     *
     * @param  string  $key
     * @param  callable  $callback
     * @return mixed
     */
    function viaFlashCache($key, $callback)
    {
        return Cache::remember($key, 3600, $callback);
    }
}

if (! function_exists('emptyFlashCache')) {
    /**
     * Clear flash cache by key
     *
     * @param  string  $key
     * @return void
     */
    function emptyFlashCache($key = null)
    {
        if ($key) {
            Cache::forget('flash_cache_' . $key);
        }
    }
}

if (! function_exists('__isEmpty')) {
    /**
     * Check if value is empty
     *
     * @param  mixed  $value
     * @return bool
     */
    function __isEmpty($value)
    {
        if (is_array($value) || is_object($value)) {
            return empty($value);
        }

        return (! isset($value) || trim((string) $value) === '');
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

if (! function_exists('getUserId')) {
    /**
     * Get authenticated user ID
     *
     * @return int|null
     */
    function getUserId()
    {
        return Auth::id();
    }
}

if (! function_exists('getUserAuthInfo')) {
    /**
     * Get the authenticated user info
     * Note: This will be updated after models are migrated
     *
     * @param  string|null  $key
     * @return mixed
     */
    function getUserAuthInfo($key = null)
    {
        static $userAuthInfo = null;

        // Always refresh user data to get current first_name
        if (Auth::check()) {
            $user = Auth::user();
            $userAuthInfo = [
                'authorized' => true,
                'reaction_code' => 10,
                'id' => $user->_id ?? $user->id,
                'profile' => [
                    'username' => $user->username ?? '',
                    'email' => $user->email ?? '',
                    'first_name' => $user->first_name ?? '',
                    'last_name' => $user->last_name ?? '',
                    'full_name' => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')),
                ],
            ];
        } elseif ($userAuthInfo === null) {
            $userAuthInfo = [
                'authorized' => false,
                'reaction_code' => 9,
            ];
        }

        if ($key) {
            return Arr::get($userAuthInfo, $key, null);
        }

        return $userAuthInfo;
    }
}

if (! function_exists('getVendorId')) {
    /**
     * Get Vendor Id
     *
     * @return int|null
     */
    function getVendorId()
    {
        $vendorId = getUserAuthInfo('vendor_id');

        // Fallback: if getUserAuthInfo returns null, try to get it from auth user directly
        if ($vendorId === null && Auth::check()) {
            $user = Auth::user();
            $vendorId = $user->vendors__id ?? null;

            // For role 3 (vendor team members), get vendor from VendorUser
            if ($vendorId === null && $user->user_roles__id == 3) {
                $vendorUser = \App\Models\VendorUser::where('users__id', $user->_id)->first();
                $vendorId = $vendorUser->vendors__id ?? null;
            }
        }

        return $vendorId;
    }
}

if (! function_exists('getVendorUid')) {
    /**
     * Get Vendor Uid (placeholder - will be updated after Vendor model migration)
     *
     * @return string|null
     */
    function getVendorUid()
    {
        return getUserAuthInfo('vendor_uid');
    }
}

if (! function_exists('viaFlashCache')) {
    /**
     * Cache with flash cache support
     *
     * @param  string  $key
     * @param  callable  $callback
     * @param  int  $ttl
     * @return mixed
     */
    function viaFlashCache($key, $callback, $ttl = 60)
    {
        $cacheKey = 'flash_cache_'.$key;

        return Cache::remember($cacheKey, $ttl, $callback);
    }
}

if (! function_exists('getAppSettings')) {
    /**
     * Get application settings from database
     *
     * @param  string  $itemName
     * @param  string|null  $itemKeys
     * @return mixed
     */
    function getAppSettings($itemName, $itemKeys = null)
    {
        if ($itemKeys) {
            return Arr::get(getAppSettings($itemName), $itemKeys);
        }

        // Dynamic image URLs
        if ($itemName == 'logo_image_url') {
            $logoName = getAppSettings('logo_name');
            $logoNameInConfig = configItem('logo_name');
            if ($logoName == $logoNameInConfig) {
                return asset('imgs/' . $logoNameInConfig);
            }
            $logoFilePath = getPathByKey('logo') . '/' . $logoName;
            return getMediaUrl($logoFilePath);
        }

        if ($itemName == 'favicon_image_url') {
            $faviconName = getAppSettings('favicon_name');
            if (!$faviconName) {
                $faviconName = configItem('favicon_name');
            }
            return asset('imgs/' . $faviconName);
        }

        static $settingsCache = null;

        if ($settingsCache === null) {
            $settingsCache = Cache::remember('app_settings_all', 3600, function () {
                $configurations = \App\Models\Configuration::select('name', 'value')->get();
                $settings = [];
                foreach ($configurations as $config) {
                    $settings[$config->name] = $config->value;
                }
                return $settings;
            });
        }

        // Check if setting exists in cache and is not null
        if (array_key_exists($itemName, $settingsCache) && $settingsCache[$itemName] !== null) {
            return $settingsCache[$itemName];
        }

        // Get default from config - need to loop through sections
        $defaultSettings = config('__settings.items', []);
        if (!__isEmpty($defaultSettings)) {
            foreach ($defaultSettings as $section) {
                if (is_array($section) && array_key_exists($itemName, $section)) {
                    return $section[$itemName]['default'] ?? null;
                }
            }
        }

        return null;
    }
}

if (! function_exists('hasCentralAccess')) {
    /**
     * Check if user has central access
     *
     * @return bool
     */
    function hasCentralAccess()
    {
        if (!Auth::check()) {
            return false;
        }

        $user = Auth::user();

        // Check if user has central/admin role (role 1)
        return $user->user_roles__id == 1;
    }
}

if (! function_exists('hasVendorAccess')) {
    /**
     * Check if user has vendor access
     *
     * @param  string|null  $permission
     * @return bool
     */
    function hasVendorAccess($permission = null)
    {
        if (!Auth::check()) {
            return false;
        }

        $user = Auth::user();

        // If vendor admin (role 2), grant all access
        if ($user->user_roles__id == 2) {
            return true;
        }

        // If vendor team member (role 3), check permissions
        if (hasVendorUserAccess() and $permission) {
            return getUserAuthInfo("permissions.$permission") === 'allow';
        }

        return false;
    }
}

if (! function_exists('hasVendorUserAccess')) {
    /**
     * Check if user is Vendor Team Member (role 3)
     *
     * @return bool
     */
    function hasVendorUserAccess()
    {
        if (!Auth::check()) {
            return false;
        }

        return getUserAuthInfo('role_id') === 3;
    }
}

if (! function_exists('validateVendorAccess')) {
    /**
     * Validate vendor access permission
     *
     * @param  string|array  $permissions
     * @return \Illuminate\Auth\Access\Response
     */
    function validateVendorAccess(string|array $permissions)
    {
        $hasAccess = false;
        if (is_array($permissions)) {
            foreach ($permissions as $permission) {
                $hasAccess = hasVendorAccess($permission);
                if ($hasAccess) {
                    break;
                }
            }
        } else {
            $hasAccess = hasVendorAccess($permissions);
        }
        return \Illuminate\Support\Facades\Gate::allowIf($hasAccess);
    }
}

if (! function_exists('formatDate')) {
    /**
     * Format date
     *
     * @param  mixed  $date
     * @param  string  $format
     * @return string
     */
    function formatDate($date, $format = 'Y-m-d H:i:s')
    {
        if (! $date) {
            return '';
        }

        if (! $date instanceof \DateTime) {
            $date = \Carbon\Carbon::parse($date);
        }

        return $date->format($format);
    }
}

if (! function_exists('isDemo')) {
    /**
     * Check if application is in demo mode
     *
     * @return bool
     */
    function isDemo()
    {
        return config('app.demo', false);
    }
}

if (! function_exists('array_get')) {
    /**
     * Get array item using dot notation
     *
     * @param  array  $array
     * @param  string  $key
     * @param  mixed  $default
     * @return mixed
     */
    function array_get($array, $key, $default = null)
    {
        return Arr::get($array, $key, $default);
    }
}

if (! function_exists('configItem')) {
    /**
     * Get the technical items from tech items
     *
     * @param  string  $key
     * @param  mixed  $requireKeys
     * @return mixed
     */
    function configItem($key, $requireKeys = null)
    {
        if (! __isEmpty($requireKeys) and ! is_array($requireKeys)) {
            return config('__tech.' . $key . '.' . $requireKeys);
        }

        return array_get(config('__tech'), $key);
    }
}

if (! function_exists('__yesset')) {
    /**
     * Generating public js/css links
     *
     * @param  string|array  $file  - file path from public path
     * @param  bool  $generateTag  - if you want to generate script/link tags
     * @return string
     */
    function __yesset($file, $generateTag = false, $options = [])
    {
        $options = array_merge([
            'random' => false,
            'prevent_exception' => false,
            'multiple_extensions' => false,
            'defer' => false,
        ], $options);

        $filesString = '';
        $files = [];

        if (is_array($file) === false) {
            $files = [$file];
        } else {
            $files = $file;
        }

        foreach ($files as $keyFile) {
            $keyFile = strip_tags(trim($keyFile));

            $fileHash = null;
            $fileExt = null;

            $getFileName = $keyFile;

            $fileinfo = pathinfo($getFileName);
            $fileExt = isset($fileinfo['extension']) ? $fileinfo['extension'] : strtolower(substr($getFileName, -3));
            $fileHash = sha1_file(public_path($getFileName));
            $fileString = asset($getFileName) . '?sign=' . $fileHash;

            if ((is_array($file) === true) or ($generateTag === true)) {
                $jsItemTOMatch = 'js';
                if (!$fileExt) {
                    $fileExt = strtolower(substr($getFileName, -3));
                    $jsItemTOMatch = '.js';
                }

                $deferAttr = $options['defer'] ? ' defer' : '';
                switch ($fileExt) {
                    case 'js':
                    case '.js':
                        $filesString .= '<script type="text/javascript" src="' . $fileString . '"' . $deferAttr . '></script>' . PHP_EOL;
                        break;
                    case 'css':
                        $filesString .= '<link rel="stylesheet" type="text/css" href="' . $fileString . '"/>' . PHP_EOL;
                        break;
                    default:
                        $filesString .= $fileString;
                }

                continue;
            }
            $filesString = $fileString;
        }

        unset($files, $file, $generateTag);

        return $filesString;
    }
}

if (! function_exists('getVendorSettings')) {
    /**
     * Get vendor settings
     *
     * @param  string  $itemName
     * @param  string|null  $itemKeys
     * @param  mixed  $otherItem
     * @param  int|string|null  $forVendorIdOrUid
     * @return mixed
     */
    function getVendorSettings($itemName, $itemKeys = null, $otherItem = null, $forVendorIdOrUid = null)
    {
        $vendorId = $forVendorIdOrUid;

        // If vendor ID is not provided, try to get it from the current context
        if (!$vendorId && function_exists('getVendorId')) {
            $vendorId = getVendorId();
        }

        if (!$vendorId) {
            return $itemKeys ?? null;
        }

        // Query the vendor settings from database
        $setting = \App\Models\VendorSettings::where('vendors__id', $vendorId)
            ->where('name', $itemName)
            ->first();

        if (!$setting) {
            return $itemKeys ?? null;
        }

        // Return the setting value
        return $setting->value ?? $itemKeys ?? null;
    }
}

if (! function_exists('vendorPlanDetails')) {
    /**
     * Get the subscription details of the vendor
     *
     * @param  string|null  $feature
     * @param  int|string|null  $currentUsage
     * @param  int|null  $vendor
     * @return object
     */
    function vendorPlanDetails($feature = null, $currentUsage = null, $vendor = null, $options = [])
    {
        $detailsContainer = [
            'has_active_plan' => true,
            'plan_type' => 'free',
            'is_limit_available' => true,
            'feature' => $feature,
            'current_usage' => $currentUsage,
            'message' => 'Available',
            'plan_feature_limit' => 0,
            'subscription_type' => 'free',
            'frequency' => null,
            'ends_at' => null,
            'is_expiring' => false,
        ];

        return new \App\Support\SubscriptionPlanDetails($detailsContainer);
    }
}

if (! function_exists('getUserAppTheme')) {
    /**
     * Get user app theme
     *
     * @return string
     */
    function getUserAppTheme()
    {
        return 'light';
    }
}

if (! function_exists('hasVendorCredit')) {
    /**
     * Check if vendor has sufficient credit
     *
     * @param  float  $amount
     * @param  int|null  $vendorId
     * @return bool
     */
    function hasVendorCredit($amount = 0.01, $vendorId = null)
    {
        if (!$vendorId) {
            $vendorId = getVendorId();
        }

        if (!$vendorId) {
            return false;
        }

        $creditService = app(\App\Services\VendorCreditService::class);
        $vendor = \App\Models\Vendor::find($vendorId);

        return $vendor && $creditService->hasBalance($vendor, $amount);
    }
}

if (! function_exists('getPublicVendorId')) {
    /**
     * Get Vendor Id
     *
     * @return int|null
     */
    function getPublicVendorId($vendorIdOrUid = null)
    {
        return null;
    }
}

if (! function_exists('getPublicVendorUid')) {
    /**
     * Get Vendor Uid
     *
     * @return string|null
     */
    function getPublicVendorUid($publicVendorId = null)
    {
        return null;
    }
}

if (! function_exists('getPublicVendorSlug')) {
    /**
     * Get Vendor Slug
     *
     * @return string|null
     */
    function getPublicVendorSlug()
    {
        return null;
    }
}

if (! function_exists('isVendorAdmin')) {
    /**
     * Check if has vendor admin access
     *
     * @return bool
     */
    function isVendorAdmin($vendorId)
    {
        return hasVendorAccess() and (getVendorId() === $vendorId);
    }
}

if (! function_exists('isVendorShop')) {
    /**
     * Check if user is on Vendor Shop
     *
     * @return bool
     */
    function isVendorShop()
    {
        return getPublicVendorId();
    }
}

if (! function_exists('getCurrency')) {
    /**
     * Get set currency
     *
     * @return string
     */
    function getCurrency()
    {
        return html_entity_decode(getAppSettings('currency_value', 'USD'));
    }
}

if (! function_exists('getCurrencySymbol')) {
    /**
     * Get set currency Symbol
     *
     * @return string
     */
    function getCurrencySymbol()
    {
        return html_entity_decode(getAppSettings('currency_symbol', '$'));
    }
}

if (! function_exists('formatAmount')) {
    /**
     * Return formatted price
     *
     * @param  float|null  $amount
     * @param  bool|string  $currencyCode
     * @param  bool|string  $currencySymbol
     * @return string
     */
    function formatAmount($amount = null, $currencyCode = false, $currencySymbol = false, $options = [])
    {
        if ($currencyCode === true) {
            $currencyCode = ' ' . getCurrency();
        } elseif ($currencyCode === false) {
            $currencyCode = '';
        } else {
            $currencyCode = ' ' . $currencyCode;
        }

        if ($currencySymbol === true) {
            $currencySymbol = getCurrencySymbol();
        } elseif ($currencySymbol === false) {
            $currencySymbol = '';
        }

        $formattedCurrency = html_entity_decode($currencySymbol) . number_format((float) $amount, 2) . $currencyCode;

        return __tr($formattedCurrency);
    }
}

if (! function_exists('formatVendorAmount')) {
    /**
     * Format currency for vendor
     *
     * @param  number  $amount
     * @return string
     */
    function formatVendorAmount($amount, $forVendorIdOrUid = null)
    {
        return formatAmount($amount, getVendorSettings('currency'), getVendorSettings('currency_symbol'));
    }
}

if (! function_exists('getMediaUrl')) {
    /**
     * Get Media Path
     *
     * @param  string  $storagePath
     * @param  string  $filename
     * @return string|null
     */
    function getMediaUrl($storagePath, $filename = '')
    {
        if (starts_with($filename, ['http://', 'https://'])) {
            return $filename;
        }

        if ($filename) {
            $separator = '/';
            if (substr($storagePath, -1) == '/') {
                $separator = '';
            }
            $storagePath .= $separator . $filename;
        }

        $currentFileSystemDriver = config('filesystems.default', 'public-media-storage');
        $storagePath = cleanPath($storagePath);

        if ($currentFileSystemDriver == 'public-media-storage') {
            return asset($storagePath);
        }

        if (config("filesystems.disks.$currentFileSystemDriver.full_url")) {
            return config("filesystems.disks.$currentFileSystemDriver.full_url", asset('/')) . $storagePath;
        }

        return config("filesystems.disks.$currentFileSystemDriver.url", asset('/')) . $storagePath;
    }
}

if (! function_exists('cleanPath')) {
    /**
     * Clean path
     *
     * @param  string  $str
     * @param  string  $startWith
     * @return string
     */
    function cleanPath($str, $startWith = '')
    {
        $str = preg_replace('#/+#', '/', $str);
        $str = trim($str, '/');

        return $startWith . $str;
    }
}

if (! function_exists('appTimezone')) {
    /**
     * Convert date with setting time zone
     *
     * @param mixed $rawDate
     * @param int|null $vendorId
     * @param string|null $appTimezone
     * @return \Carbon\Carbon
     */
    function appTimezone($rawDate, $vendorId = null, $appTimezone = null)
    {
        if (is_numeric($rawDate)) {
            $carbonDate = \Carbon\Carbon::createFromTimestamp($rawDate);
        } else {
            $carbonDate = \Carbon\Carbon::parse($rawDate);
        }

        if (!$appTimezone) {
            $appTimezone = getVendorSettings('timezone', null, null, $vendorId);
            if (!$appTimezone) {
                $appTimezone = getAppSettings('timezone');
            }
        }
        if (!__isEmpty($appTimezone)) {
            $carbonDate->timezone = $appTimezone;
        }

        return $carbonDate;
    }
}

if (! function_exists('formatDateTime')) {
    /**
     * Get formatted Date Time based on vendor id and timezone
     *
     * @param mixed $rawDateTime
     * @param string|null $format
     * @param int|null $vendorId
     * @param string|null $timezone
     * @return string
     */
    function formatDateTime($rawDateTime, $format = null, $vendorId = null, $timezone = null)
    {
        if (!$format) {
            $format = 'l jS F Y g:i:s a';
        }

        return formatDate($rawDateTime, $format, $vendorId, $timezone);
    }
}

if (! function_exists('formatDiffForHumans')) {
    /**
     * Get formatted date from passed raw date using timezone
     *
     * @param mixed $rawDateTime
     * @param int $parts
     * @param int|null $vendorId
     * @return string
     */
    function formatDiffForHumans($rawDateTime, $parts = 1, $vendorId = null)
    {
        $date = appTimezone($rawDateTime, $vendorId);

        return $date->diffForHumans(null, null, false, $parts);
    }
}

if (! function_exists('getActiveTranslationLanguages')) {
    /**
     * Get active translation languages
     *
     * @return array
     */
    function getActiveTranslationLanguages()
    {
        $translationLanguages = getAppSettings('translation_languages', []);
        if (__isEmpty($translationLanguages)) {
            $translationLanguages = [];
        }

        $defaultLang = configItem('default_translation_language');
        if ($defaultLang) {
            $translationLanguages[config('__tech.default_translation_language.id', 'en')] = $defaultLang;
        }

        return array_filter($translationLanguages, function ($languageItem) {
            return isset($languageItem['status']) && $languageItem['status'] !== false;
        });
    }
}

if (! function_exists('getPathByKey')) {
    /**
     * Get path by key
     *
     * @param  string  $key
     * @param  array  $params
     * @return string
     */
    function getPathByKey($key, $params = [])
    {
        return '/';
    }
}

if (! function_exists('cleanDisplayPhoneNumber')) {
    /**
     * Clean display phone number
     *
     * @param  string  $phone
     * @return string
     */
    function cleanDisplayPhoneNumber($phone)
    {
        return preg_replace('/[^0-9]/', '', $phone);
    }
}

if (! function_exists('getVendorCurrencySymbol')) {
    /**
     * Get vendor currency symbol
     *
     * @return string
     */
    function getVendorCurrencySymbol()
    {
        return html_entity_decode(getVendorSettings('currency_symbol', '$'));
    }
}

if (! function_exists('getVendorCurrency')) {
    /**
     * Get vendor currency
     *
     * @return string
     */
    function getVendorCurrency()
    {
        return getVendorSettings('currency', 'USD');
    }
}

if (! function_exists('getConfigPlans')) {
    /**
     * Get the plans from config
     *
     * @param  string|int|null  $plansItem
     * @return mixed
     */
    function getConfigPlans($plansItem = null)
    {
        if ($plansItem) {
            return config('lw-plans.' . $plansItem);
        }

        return config('lw-plans', []);
    }
}

if (! function_exists('getConfigFreePlan')) {
    /**
     * Get the free plan config
     *
     * @param  string|int|null  $plansItem
     * @return mixed
     */
    function getConfigFreePlan($plansItem = null)
    {
        if ($plansItem) {
            return getConfigPlans('free.' . $plansItem);
        }

        return getConfigPlans('free');
    }
}

if (! function_exists('getFreePlan')) {
    /**
     * Get the free plan from config
     *
     * @param  string|int|null  $plansItem
     * @return mixed
     */
    function getFreePlan($plansItem = null)
    {
        $configFreePlan = getConfigPlans('free');
        if ($plansItem) {
            return Arr::get($configFreePlan, $plansItem);
        }

        return $configFreePlan;
    }
}

if (! function_exists('getConfigPaidPlans')) {
    /**
     * Get the paid plans config
     *
     * @param  string|int|null  $plansItem
     * @return mixed
     */
    function getConfigPaidPlans($plansItem = null)
    {
        if ($plansItem) {
            return getConfigPlans('paid.' . $plansItem);
        }

        return getConfigPlans('paid');
    }
}

if (! function_exists('getPaidPlans')) {
    /**
     * Get the paid plans from config
     *
     * @param  string|int|null  $plansItem
     * @return mixed
     */
    function getPaidPlans($plansItem = null)
    {
        $configPaidPlans = getConfigPlans('paid');
        if ($plansItem) {
            return Arr::get($configPaidPlans, $plansItem);
        }

        return $configPaidPlans;
    }
}

if (! function_exists('getActivePages')) {
    /**
     * Get active pages for menu
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    function getActivePages()
    {
        return \App\Models\Page::where('status', 1)
            ->where('show_in_menu', 1)
            ->get(['title', 'status', 'slug', '_uid']);
    }
}

if (! function_exists('__response')) {
    /**
     * Prepare response data
     *
     * @param  array  $data
     * @param  int  $reactionCode
     * @return array
     */
    function __response($data, $reactionCode = 1)
    {
        $response = [
            'reaction_code' => $reactionCode,
        ];

        if (is_array($data)) {
            $response = array_merge($response, $data);
        } else {
            $response['data'] = $data;
        }

        return $response;
    }
}

if (! function_exists('__apiResponse')) {
    /**
     * Return JSON API response
     *
     * @param  array  $data
     * @param  int  $reactionCode
     * @param  int|null  $httpCode
     * @return \Illuminate\Http\JsonResponse
     */
    function __apiResponse($data, $reactionCode = 1, $httpCode = null)
    {
        $data = __response($data, $reactionCode);

        if ($httpCode and is_int($httpCode)) {
            return response()->json($data, $httpCode);
        }

        return response()->json($data);
    }
}

if (! function_exists('markAsActiveLink')) {
    /**
     * Mark sidebar link as active based on current route
     *
     * @param  string  $alias
     * @return string
     */
    function markAsActiveLink($alias)
    {
        if (Route::getCurrentRoute()->getName() == $alias) {
            return ' active ';
        }
        return '';
    }
}

if (! function_exists('getPendingSubscriptionCount')) {
    /**
     * Get count of pending subscriptions (legacy - no longer used with credit system)
     *
     * @return int
     */
    function getPendingSubscriptionCount()
    {
        return viaFlashCache('pending_subscriptions_count', function () {
            if (!hasCentralAccess()) {
                return 0;
            }
            // Credit system doesn't have pending subscriptions
            return 0;
        });
    }
}

if (! function_exists('isWhatsAppBusinessAccountReady')) {
    /**
     * Check if WhatsApp business account is ready
     *
     * @param  int|string|null  $vendorIdOrUid
     * @return bool
     */
    function isWhatsAppBusinessAccountReady($vendorIdOrUid = null)
    {
        if (!$vendorIdOrUid) {
            $vendorIdOrUid = getVendorId();
        }
        return getVendorSettings('facebook_app_id', null, null, $vendorIdOrUid)
            && getVendorSettings('whatsapp_access_token', null, null, $vendorIdOrUid)
            && getVendorSettings('whatsapp_business_account_id', null, null, $vendorIdOrUid)
            && getVendorSettings('current_phone_number_number', null, null, $vendorIdOrUid)
            && getVendorSettings('current_phone_number_id', null, null, $vendorIdOrUid)
            && getVendorSettings('webhook_verified_at', null, null, $vendorIdOrUid)
            && !getVendorSettings(
                'whatsapp_access_token_expired',
                null,
                null,
                $vendorIdOrUid
            );
    }
}

if (! function_exists('isDemo')) {
    /**
     * Check if demo mode is on
     *
     * @return bool
     */
    function isDemo()
    {
        return config('app.is_demo_mode', false) == true;
    }
}

if (! function_exists('isDemoVendorAccount')) {
    /**
     * Check if this is the demo vendor account
     *
     * @return bool
     */
    function isDemoVendorAccount()
    {
        return config('app.demo_account_id') == getVendorId();
    }
}

if (! function_exists('isThisDemoVendorAccountAccess')) {
    /**
     * Check if logged in account is for demo
     *
     * @return bool
     */
    function isThisDemoVendorAccountAccess()
    {
        return (isDemo() and isDemoVendorAccount() and hasVendorAccess());
    }
}

if (! function_exists('abortIf')) {
    /**
     * Abort if condition is true
     *
     * @param  bool  $boolean
     * @param  int  $code
     * @param  string  $message
     * @param  array  $headers
     * @return void
     */
    function abortIf($boolean, $code = 404, $message = '', array $headers = [])
    {
        if ($boolean) {
            if ($code === 0) {
                $code = 400;
            }
            abort($code, $message, $headers);
        }
    }
}

if (! function_exists('getListOfPermissions')) {
    /**
     * Get list of available permissions
     *
     * @return array
     */
    function getListOfPermissions()
    {
        $permissionsPath = app_path('Support/permissions.php');
        if (file_exists($permissionsPath)) {
            return require $permissionsPath;
        }
        // Default permissions if file doesn't exist
        return [
            'contact_management' => 'Contact Management',
            'campaign_management' => 'Campaign Management',
            'template_management' => 'Template Management',
            'bot_management' => 'Bot Management',
            'user_management' => 'User Management',
            'settings_management' => 'Settings Management',
        ];
    }
}

if (! function_exists('getVendorCurrentActiveSubscription')) {
    /**
     * Get vendor's credit balance (replaces old subscription check)
     *
     * @param  int  $vendorId
     * @return \App\Models\VendorCredit|null
     */
    function getVendorCurrentActiveSubscription($vendorId)
    {
        return viaFlashCache('current_user_credit_vendor_' . $vendorId, function () use (&$vendorId) {
            return \App\Models\VendorCredit::where('vendors__id', $vendorId)->first();
        });
    }
}

if (! function_exists('getVendorCreditBalance')) {
    /**
     * Get vendor's current credit balance
     *
     * @param  int|null  $vendorId
     * @return float
     */
    function getVendorCreditBalance($vendorId = null)
    {
        if (!$vendorId) {
            $vendorId = getVendorId();
        }

        if (!$vendorId) {
            return 0.00;
        }

        $credit = \App\Models\VendorCredit::where('vendors__id', $vendorId)->first();

        return $credit ? $credit->balance : 0.00;
    }
}

if (! function_exists('getUserUid')) {
    /**
     * Get current logged-in user's UID
     *
     * @return string|null
     */
    function getUserUid()
    {
        if (Auth::check()) {
            return Auth::user()->_uid;
        }
        return null;
    }
}

if (! function_exists('__isValidReactionCode')) {
    /**
     * Check if reaction code is valid
     *
     * @param  int  $reactionCode
     * @return bool
     */
    function __isValidReactionCode($reactionCode)
    {
        // Simplified validation - accept any positive integer as valid reaction code
        if (is_int($reactionCode) === true and $reactionCode > 0) {
            return true;
        }

        return false;
    }
}

if (! function_exists('getMediaRestriction')) {
    /**
     * Get Media Restriction
     *
     * @param  string  $mediaType
     * @param  bool  $encoded
     * @return mixed
     */
    function getMediaRestriction($mediaType, $encoded = true)
    {
        $mediaConfiguration = config('yes-file-storage.element_config');
        $allowedExtension = Arr::get($mediaConfiguration, $mediaType, null);
        // Check if allowed extension exists
        if (! __isEmpty($allowedExtension)) {
            $mediaRestriction = Arr::get($allowedExtension, 'restrictions.allowedFileTypes');
            if ($encoded) {
                return json_encode($mediaRestriction);
            }

            return $mediaRestriction;
        }

        return false;
    }
}

if (! function_exists('getTimezonesArray')) {
    /**
     * Get Timezones Array
     *
     * @return array
     */
    function getTimezonesArray()
    {
        $timezoneCollection = [];

        // Popular timezones first (for easy access)
        $popularTimezones = [
            'America/Argentina/Buenos_Aires',
            'America/New_York',
            'America/Chicago',
            'America/Denver',
            'America/Los_Angeles',
            'America/Mexico_City',
            'America/Sao_Paulo',
            'Europe/London',
            'Europe/Paris',
            'Europe/Berlin',
            'Europe/Madrid',
            'Europe/Rome',
            'Asia/Dubai',
            'Asia/Tokyo',
            'Asia/Shanghai',
            'Asia/Singapore',
            'Asia/Kolkata',
            'Australia/Sydney',
            'Pacific/Auckland',
        ];

        // Add popular timezones with better labels
        foreach ($popularTimezones as $timezone) {
            if (in_array($timezone, timezone_identifiers_list())) {
                $timezoneCollection[] = [
                    'value' => $timezone,
                    'text' => str_replace('_', ' ', $timezone) . ' ⭐',
                ];
            }
        }

        // Add separator
        $timezoneCollection[] = [
            'value' => '',
            'text' => '─────────────────────────────',
            'disabled' => true,
        ];

        // Add all timezones
        $timezoneList = timezone_identifiers_list();
        foreach ($timezoneList as $timezone) {
            // Skip if already added as popular
            if (!in_array($timezone, $popularTimezones)) {
                $timezoneCollection[] = [
                    'value' => $timezone,
                    'text' => str_replace('_', ' ', $timezone),
                ];
            }
        }

        return $timezoneCollection;
    }
}
if (! function_exists("getCountryPhoneCodes")) {
    /**
     * Get Country Phone Codes
     *
     * @return array
     */
    function getCountryPhoneCodes()
    {
        return config("country-phone-codes.codes", []);
    }
}

if (! function_exists('__processResponse')) {
    /**
     * Process response data
     *
     * @param  string  $reaction
     * @param  array  $messages
     * @param  array  $data
     * @param  bool  $append
     * @param  int|null  $httpCode
     * @return array
     */
    function __processResponse($reaction, $messages = [], $data = [], $append = false, $httpCode = null)
    {
        return [
            'reaction' => $reaction,
            'messages' => $messages,
            'data' => $data,
        ];
    }
}
