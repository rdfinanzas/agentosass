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
 * VendorSettingsController.php - Controller file
 *
 * This file is part of the Vendor component.
 *-----------------------------------------------------------------------------*/

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\VendorService;
use App\Services\VendorSettingsService;
use App\Http\Requests\Vendor\VendorSettingsRequest;

class VendorSettingsController extends Controller
{
    /**
     * @var VendorSettingsService - VendorSettings Service
     */
    protected $vendorSettingsService;

    /**
     * @var VendorService - Vendor Service
     */
    protected $vendorService;

    /**
     * Constructor
     *
     * @param  VendorSettingsService  $vendorSettingsService  - VendorSettings Service
     * @param  VendorService $vendorService - Vendor Service

     * @return void
     *-----------------------------------------------------------------------*/
    public function __construct(
        VendorSettingsService $vendorSettingsService,
        VendorService $vendorService)
    {
        $this->vendorSettingsService = $vendorSettingsService;
        $this->vendorService = $vendorService;
    }

    /**
     * Settings - General
     */
    public function general()
    {
        validateVendorAccess('administrative');

        $basicSettings = $this->vendorService->getBasicSettings();

        $processReaction = $this->vendorSettingsService->prepareConfigurations('general');
        $configurationData = is_array($processReaction) ? ($processReaction['data'] ?? []) : $processReaction->data();

        return $this->loadView('vendor.settings.general', array_merge([
            'pageType' => 'general',
            'basicSettings' => $basicSettings,
        ], $configurationData), [
            'compress_page' => false
        ]);
    }

    /**
     * Settings - WhatsApp
     */
    public function whatsapp()
    {
        validateVendorAccess('administrative');

        $basicSettings = $this->vendorService->getBasicSettings();

        $processReaction = $this->vendorSettingsService->prepareConfigurations('whatsapp_cloud_api_setup');
        $configurationData = is_array($processReaction) ? ($processReaction['data'] ?? []) : $processReaction->data();

        return $this->loadView('vendor.settings.whatsapp-cloud-api-setup', array_merge([
            'pageType' => 'whatsapp_cloud_api_setup',
            'basicSettings' => $basicSettings,
        ], $configurationData), [
            'compress_page' => false
        ]);
    }

    /**
     * Settings - AI Chat Bot
     */
    public function aiChatBot()
    {
        validateVendorAccess('administrative');

        $basicSettings = $this->vendorService->getBasicSettings();

        $processReaction = $this->vendorSettingsService->prepareConfigurations('ai-chat-bot-setup');
        $configurationData = is_array($processReaction) ? ($processReaction['data'] ?? []) : $processReaction->data();

        return $this->loadView('vendor.settings.ai-chat-bot-setup', array_merge([
            'pageType' => 'ai-chat-bot-setup',
            'basicSettings' => $basicSettings,
        ], $configurationData), [
            'compress_page' => false
        ]);
    }

    /**
     * Settings - API Access
     */
    public function apiAccess()
    {
        validateVendorAccess('administrative');

        $basicSettings = $this->vendorService->getBasicSettings();

        $processReaction = $this->vendorSettingsService->prepareConfigurations('api-access');
        $configurationData = is_array($processReaction) ? ($processReaction['data'] ?? []) : $processReaction->data();
        $otherData['dynamicFields'] = [];

        return $this->loadView('vendor.settings.api-access', array_merge([
            'pageType' => 'api-access',
            'basicSettings' => $basicSettings,
        ], $configurationData, $otherData), [
            'compress_page' => false
        ]);
    }

    /**
     * Settings - Meta Integration (Instagram + Messenger)
     */
    public function metaIntegration()
    {
        validateVendorAccess('administrative');

        $basicSettings = $this->vendorService->getBasicSettings();

        $processReaction = $this->vendorSettingsService->prepareConfigurations('meta-integration');
        $configurationData = is_array($processReaction) ? ($processReaction['data'] ?? []) : $processReaction->data();

        return $this->loadView('vendor.settings.meta-integration', array_merge([
            'pageType' => 'meta-integration',
            'basicSettings' => $basicSettings,
        ], $configurationData), [
            'compress_page' => false
        ]);
    }

    /**
     * Save Meta Configuration
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveMetaConfiguration(Request $request)
    {
        validateVendorAccess('administrative');

        // restrict demo user
        if (isDemo() and isDemoVendorAccount()) {
            return $this->processResponse(22, [
                22 => __tr('Functionality is disabled in this demo.')
            ], [], true);
        }

        $validated = $request->validate([
            'meta_app_id' => 'nullable|string|max:100',
            'meta_app_secret' => 'nullable|string|max:255',
            'meta_access_token' => 'nullable|string|max:500',
            'instagram_business_account_id' => 'nullable|string|max:100',
            'facebook_page_id' => 'nullable|string|max:100',
        ]);

        $vendorId = getVendorId();

        // Guardar cada configuración en vendor_settings
        $settingsToSave = [
            'meta_app_id' => $request->meta_app_id,
            'meta_app_secret' => $request->meta_app_secret,
            'meta_access_token' => $request->meta_access_token,
            'instagram_business_account_id' => $request->instagram_business_account_id,
            'facebook_page_id' => $request->facebook_page_id,
        ];

        foreach ($settingsToSave as $key => $value) {
            if (!empty($value)) {
                \App\Models\VendorSettings::updateOrCreate(
                    [
                        'vendors__id' => $vendorId,
                        'name' => $key
                    ],
                    [
                        'value' => $value,
                        'data_type' => 'string',
                        '_uid' => (string) Str::uuid()
                    ]
                );
            }
        }

        return response()->json([
            'success' => true,
            'message' => __tr('Configuración de Meta guardada correctamente.'),
            'reaction_code' => 1
        ]);
    }

    /**
     * Get Configuration Data.
     *
     * @param  BaseRequest  $request
     * @return json object
     *---------------------------------------------------------------- */
    public function update(VendorSettingsRequest $request)
    {
        validateVendorAccess('administrative');
        // restrict demo user
        if(isDemo() and isDemoVendorAccount()) {
            return $this->processResponse(22, [
                22 => __tr('Functionality is disabled in this demo.')
            ], [], true);
        }

        $validationRules = [
            'pageType' => 'required',
        ];
        $request->validate($this->settingsValidationRules($request->pageType, $validationRules,$request->all()));
        $processReaction = $this->vendorSettingsService->updateProcess($request->pageType, $request->all());

        // Log the process reaction for debugging
        \Log::info('VendorSettingsController::update - processReaction', [
            'pageType' => $request->pageType,
            'is_array' => is_array($processReaction),
            'is_object' => is_object($processReaction),
            'reaction_code' => is_array($processReaction) ? ($processReaction['reaction_code'] ?? 'N/A') : (is_object($processReaction) ? $processReaction->reaction() : 'N/A'),
        ]);

        $processedResponse = $this->processResponse($processReaction, [], [], true);
        \Log::info('VendorSettingsController::update - processedResponse', ['processedResponse' => $processedResponse]);

        $finalResponse = $this->responseAction($processedResponse);
        \Log::info('VendorSettingsController::update - finalResponse', [
            'status_code' => $finalResponse->status(),
            'content' => $finalResponse->getContent()
        ]);
        return $finalResponse;
    }

    /**
     * Get Configuration Data.
     *
     *
     * @return json object
     *---------------------------------------------------------------- */
    public function updateBasicSettings(VendorSettingsRequest $request)
    {
        validateVendorAccess('administrative');
        // restrict demo user
        if(isDemo() and isDemoVendorAccount()) {
            return $this->processResponse(22, [
                22 => __tr('Functionality is disabled in this demo.')
            ], [], true);
        }

        $validationRules = [
            'store_name' => [
                'required',
                'max:200',
            ],
        ];
        $request->validate($this->settingsValidationRules($request->pageType, $validationRules,$request->all()));
        $processReaction = $this->vendorSettingsService->updateBasicSettingsProcess($request->all());

        return $this->responseAction($this->processResponse($processReaction, [], [], true));
    }

    /**
     * Setup validation array
     *
     * @param  string  $pageType
     * @param  array  $validationRules
     * @param  array  $inputFields
     * @return mixed
     */
    protected function settingsValidationRules($pageType, $validationRules = [], $inputFields = [])
    {
        if (! $pageType) {
            return $validationRules;
        }

        // Fields that should NOT be validated for 'general' pageType
        // as they are not in the form
        $excludeFromValidation = ['name', 'vendor_slug', 'logo_name', 'favicon_name'];

        foreach (config('__vendor-settings.items.' . $pageType) as $settingItemKey => $settingItemValue) {
            // Skip validation for excluded fields
            if (in_array($settingItemKey, $excludeFromValidation)) {
                continue;
            }

            $settingsValidationRules = Arr::get($settingItemValue, 'validation_rules', []);
            $isValueHidden = Arr::get($settingItemValue, 'hide_value');

            if ($settingsValidationRules) {
                // Skip validation if field is not in input and it's hidden
                if (!array_key_exists($settingItemKey, $inputFields) or ($isValueHidden and empty(Arr::get($inputFields, $settingItemKey)) and getVendorSettings($settingItemKey))) {
                    continue;
                }

                $existingItemRules = Arr::get($validationRules, $settingItemKey, []);
                $validationRules[$settingItemKey] = array_merge(
                    ! is_array($existingItemRules) ? [$existingItemRules] : $existingItemRules,
                    $settingsValidationRules
                );
            }
        }

        return $validationRules;
    }



    public function disableSoundForMessageNotification() {
        // as it cones from flash memory so it won't be fresh data in single request
        // thats why we have applied reverse logic here
        $isSoundDisabled = getVendorSettings('is_disabled_message_sound_notification');
        $this->vendorSettingsService->updateProcess('internals', [
            'is_disabled_message_sound_notification' => $isSoundDisabled ? false : true
        ]);
        updateClientModels([
            'disableSoundForMessageNotification' =>  !$isSoundDisabled
        ]);
        return $this->processResponse(1, [
            1 => $isSoundDisabled ? __tr('Sound for message notification enabled') : __tr('Sound for message notification disabled')
        ], [], true);
    }

    /**
     * Test API Connection for AI Agent
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function testApiConnection(\Illuminate\Http\Request $request)
    {
        validateVendorAccess('administrative');

        $request->validate([
            'url' => 'required|url',
            'token' => 'nullable|string',
        ]);

        $url = $request->input('url');
        $token = $request->input('token');

        try {
            // Create HTTP client
            $httpClient = \Illuminate\Support\Facades\Http::timeout(10);

            // Add token if provided
            if (!empty($token)) {
                $httpClient->withToken($token);
            }

            // Test with a simple GET request
            // Replace {endpoint} placeholder with a test value
            $testUrl = str_replace('{endpoint}', 'test', $url);

            $response = $httpClient->get($testUrl);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => __tr('Conexión exitosa! La API respondió correctamente.'),
                    'details' => __tr('Status: :status', ['status' => $response->status()])
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => __tr('La API respondió con un error.'),
                    'details' => __tr('Status: :status', ['status' => $response->status()])
                ], 400);
            }

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('No se pudo conectar a la API. Verifica la URL.'),
                'details' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('Error al probar la conexión.'),
                'details' => $e->getMessage()
            ], 400);
        }
    }
}
