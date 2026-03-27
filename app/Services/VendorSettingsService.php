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
 * VendorSettingsService.php - Main service file
 *
 * This file is part of the Vendor services.
 *-----------------------------------------------------------------------------*/

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use App\Core\CoreEngine;
use App\Models\Vendor;
use App\Models\User;
use App\Models\Configuration;
use App\Traits\CommonTrait;
use App\Services\WhatsAppConnectApiService;

class VendorSettingsService extends CoreEngine
{
    use CommonTrait;

    /**
     * @var WhatsAppConnectApiService - WhatsApp Connect Api Service
     */
    protected $whatsAppConnectApiService;

    /**
     * Constructor
     *
     * @param  WhatsAppConnectApiService  $whatsAppConnectApiService  - WhatsApp Connect Api Service
     * @return void
     *-----------------------------------------------------------------------*/

    public function __construct(WhatsAppConnectApiService $whatsAppConnectApiService)
    {
        $this->whatsAppConnectApiService = $whatsAppConnectApiService;

        // Log to verify service is injected
        if (is_null($this->whatsAppConnectApiService)) {
            \Log::error('WhatsAppConnectApiService is NULL in VendorSettingsService constructor');
        } else {
            \Log::info('WhatsAppConnectApiService injected successfully');
        }
    }

    /**
     * Prepare Configuration.
     *
     * @param  string  $pageType
     * @return array
     *---------------------------------------------------------------- */
    public function prepareConfigurations($pageType)
    {
        // Get settings from config
        $defaultSettings = $this->getDefaultSettings(config('__vendor-settings.items.' . $pageType));

        // check if default settings exists
        if (__isEmpty($defaultSettings)) {
            return $this->engineResponse(18, null, __tr('Invalid page type.'));
        }
        $configurationSettings = $dbConfigurationSettings = [];
        // Check if default settings exists
        if (! __isEmpty($defaultSettings)) {
            // Get selected default settings
            if (property_exists($this, 'vendorSettingsRepository') && $this->vendorSettingsRepository) {
                $configurationCollection = $this->vendorSettingsRepository->fetchByNames(array_keys($defaultSettings));
            } else {
                $configurationCollection = \App\Models\VendorSettings::whereIn('name', array_keys($defaultSettings))
                    ->where('vendors__id', getVendorId())
                    ->get();
            }
            // check if configuration collection exists
            if (! __isEmpty($configurationCollection)) {
                foreach ($configurationCollection as $configuration) {
                    $dbConfigurationSettings[$configuration->name] = $this->castValue($configuration->data_type, $configuration->value);
                }
            }
            // Loop over the default settings
            foreach ($defaultSettings as $defaultSetting) {
                $configurationSettings[$defaultSetting['key']] = $this->prepareDataForConfiguration($dbConfigurationSettings, $defaultSetting);
                $configurationSettings[$defaultSetting['key'] . '_options'] = array_get($defaultSetting, 'options', []);
            }
        }
        //check page type is currency
        if ($pageType == 'general') {
            $configurationSettings['timezone_list'] = $this->getTimeZone();
            if (property_exists($this, 'countryRepository') && $this->countryRepository) {
                $configurationSettings['countries_list'] = $this->countryRepository->fetchAll()->toArray();
            } else {
                // Fallback to model query - select _id as id and name like original repository
                $configurationSettings['countries_list'] = \App\Models\Country::select('_id as id', 'name')->get()->toArray();
            }
            $languages = getAppSettings('translation_languages');
            //set default language
            $languageList[] = [
                'id' => 'en',
                'name' => __tr('English (System Language)'),
                'status' => true,
            ];

            //check is not empty
            if (! __isEmpty($languages)) {
                foreach ($languages as $key => $language) {
                    if ($language['status']) {
                        $languageList[] = [
                            'id' => $language['id'],
                            'name' => $language['name'],
                            'status' => $language['status'],
                        ];
                    }
                }
            }
            $configurationSettings['languageList'] = $languageList;
        } elseif ($pageType == 'currency') {
            $configurationSettings['currencies'] = config('__currencies.currencies');
            $configurationSettings['currency_options'] = $this->generateCurrenciesArray($configurationSettings['currencies']['details']);
        } elseif ($pageType == 'email') {
            $configurationSettings['mail_drivers'] = configItem('mail_drivers');
            $configurationSettings['mail_encryption_types'] = configItem('mail_encryption_types');
        } elseif ($pageType == 'whatsapp_cloud_api_setup') {
            if (property_exists($this, 'contactRepository') && $this->contactRepository) {
                $configurationSettings['testContact'] = $this->contactRepository->fetchIt([
                    '_uid' => getVendorSettings('test_recipient_contact'),
                    'vendors__id' => getVendorId()
                ], [
                    '_uid',
                    'first_name',
                    'last_name',
                ])->wa_id ?? null;
            } else {
                $contact = \App\Models\Contact::where('_uid', getVendorSettings('test_recipient_contact'))
                    ->where('vendors__id', getVendorId())
                    ->first(['_uid', 'first_name', 'last_name', 'wa_id']);
                $configurationSettings['testContact'] = $contact->wa_id ?? null;
            }
        }
        return $this->engineSuccessResponse([
            'configurationData' => $configurationSettings,
        ]);
    }

    /**
     * Delete configuration Item
     *
     * @param  string|array  $item
     * @param  int  $vendorId
     * @return EngineResponse
     *---------------------------------------------------------------- */
    public function deleteItemProcess($items, $vendorId = null)
    {
        if (!$vendorId) {
            $vendorId = getVendorId();
        }
        if (!$items) {
            return $this->engineFailedResponse([], __tr('Item name is required'));
        }
        if (!is_array($items)) {
            $items = [$items];
        }
        $totalSuccessItems = 0;
        foreach ($items as $item) {
            if (property_exists($this, 'vendorSettingsRepository') && $this->vendorSettingsRepository) {
                $itemToDelete = $this->vendorSettingsRepository->fetchIt([
                    'name' => $item,
                    'vendors__id' => $vendorId,
                ]);
            } else {
                $itemToDelete = \App\Models\VendorSettings::where('name', $item)
                    ->where('vendors__id', $vendorId)
                    ->first();
            }
            if ($itemToDelete) {
                if (!__isEmpty($itemToDelete)) {
                    if (property_exists($this, 'vendorSettingsRepository') && $this->vendorSettingsRepository) {
                        if ($this->vendorSettingsRepository->deleteIt($itemToDelete)) {
                            $totalSuccessItems++;
                        }
                    } else {
                        if ($itemToDelete->delete()) {
                            $totalSuccessItems++;
                        }
                    }
                }
            }
        }
        if ($totalSuccessItems) {
            return $this->engineSuccessResponse([], __tr("__totalSuccessItems__ items has been deleted", [
                '__totalSuccessItems__' => $totalSuccessItems
            ]));
        }
        return $this->engineFailedResponse([], __tr('Northing to disconnect'));
    }

    /**
     * Process Configuration Store.
     *
     * @param  string  $pageType
     * @param  array  $inputData
     * @return EngineResponse
     *---------------------------------------------------------------- */
    public function updateProcess($pageType, $inputData, $vendorId = null)
    {
        $dataForStoreOrUpdate = $configurationKeysForDelete = [];
        $isDataAddedOrUpdated = false;
        $vendorId =  $vendorId ?: getVendorId();
        // Get settings from config
        $defaultSettings = $this->getDefaultSettings(config('__vendor-settings.items.' . $pageType));

        // check if default settings exists
        if (__isEmpty($defaultSettings)) {
            return $this->engineResponse(18, ['show_message' => true], __tr('Invalid page type.'));
        }

        // Validación especial para AI Agent Setup - Requiere WhatsApp activo
        if ($pageType === 'ai-agent-setup' && isset($inputData['enable_ai_agents']) && $inputData['enable_ai_agents'] == '1') {
            $hasWhatsAppChannel = \App\Models\AiAgentChannel::whereHas('agent', function ($query) use ($vendorId) {
                    $query->where('vendors__id', $vendorId)->where('is_template', false);
                })
                ->where('channel_type', 'whatsapp')
                ->where('is_active', true)
                ->where('connection_status', 'connected')
                ->exists();

            if (!$hasWhatsAppChannel) {
                return $this->engineFailedResponse([
                    'show_message' => true
                ], __tr('Debes conectar un canal de WhatsApp activo antes de activar el Agente IA.'));
            }
        }
        // Get selected default settings
        if (property_exists($this, 'vendorSettingsRepository') && $this->vendorSettingsRepository) {
            $configurationCollection = $this->vendorSettingsRepository->fetchByNames(array_keys($defaultSettings))->pluck('value', 'name')->toArray();
        } else {
            $configurationCollection = \App\Models\VendorSettings::whereIn('name', array_keys($defaultSettings))
                ->where('vendors__id', $vendorId)
                ->pluck('value', 'name')
                ->toArray();
        }
        // Check if input data exists
        if (! __isEmpty($inputData)) {
            foreach ($defaultSettings as $defaultInputKey => $defaultInputValue) {
                $inputKey = $defaultInputKey;
                // pre modify
                // test contact
                if (in_array($inputKey, [
                   'test_recipient_contact',
                   ]) and isset($inputData['test_recipient_contact']) and $inputData['test_recipient_contact']) {
                    if (property_exists($this, 'contactRepository') && $this->contactRepository) {
                        $testContact = $this->contactRepository->fetchIt([
                            'wa_id' => $inputData['test_recipient_contact'],
                            'vendors__id' => $vendorId
                        ]);
                        if (__isEmpty($testContact)) {
                            $testContact = $this->contactRepository->storeContact([
                                'first_name' => 'Test',
                                'last_name' => 'Contact',
                                'phone_number' => $inputData['test_recipient_contact'],
                            ]);
                        }
                    } else {
                        $testContact = \App\Models\Contact::where('wa_id', $inputData['test_recipient_contact'])
                            ->where('vendors__id', $vendorId)
                            ->first();
                        if (__isEmpty($testContact)) {
                            $testContact = \App\Models\Contact::create([
                                'first_name' => 'Test',
                                'last_name' => 'Contact',
                                'phone_number' => $inputData['test_recipient_contact'],
                                'wa_id' => $inputData['test_recipient_contact'],
                                'vendors__id' => $vendorId,
                                '_uid' => Str::uuid()
                            ]);
                        }
                    }
                    if (!__isEmpty($testContact)) {
                        $inputData['test_recipient_contact'] = $testContact->_uid;
                    };
                }
                // < pre modify

                $inputValue = Arr::get($inputData, $inputKey);

                // ignore the item for saving/updating if sent the empty values sent
                if (Arr::get($defaultSettings, "$inputKey.ignore_empty") and ! $inputValue) {
                    continue;
                }

                // Check if default text and form text not same
                $castValues = $this->castValue(
                    ($defaultSettings[$inputKey]['data_type'] == 4)
                        ? 5 : $defaultSettings[$inputKey]['data_type'], // for Encode purpose only
                    $inputValue
                );
                if (array_get($defaultSettings[$inputKey], 'hide_value') and ! __isEmpty($inputValue)) {
                    $dataForStoreOrUpdate[] = [
                        'name' => $inputKey,
                        'value' => ($castValues and is_string($castValues) or is_numeric($castValues)) ? encrypt($castValues) : $castValues,
                        'data_type' => $defaultSettings[$inputKey]['data_type'],
                    ];
                } elseif (! array_get($defaultSettings[$inputKey], 'hide_value')) {
                    $dataForStoreOrUpdate[] = [
                        'name' => $inputKey,
                        'value' => $castValues,
                        'data_type' => $defaultSettings[$inputKey]['data_type'],
                    ];
                }
                // if not done through Embedded signup
                if (!array_key_exists('embedded_setup_done_at', $inputData)) {
                    // register webhook
                    if (in_array($inputKey, [
                        // 'facebook_app_id',
                        'facebook_app_secret',
                        ]) and $inputValue) {
                        // connect webhook
                        $connectedWebhookSetup = $this->whatsAppConnectApiService->connectBaseWebhook(
                            $inputData['facebook_app_id'],
                            $inputData['facebook_app_secret'],
                            getVendorUid()
                        );
                        if (!isset($connectedWebhookSetup['success']) or !$connectedWebhookSetup['success']) {
                            $errorMessage = $connectedWebhookSetup['message'] ?? __tr('Failed to register Webhook.');

                            // Show error details if available
                            if (isset($connectedWebhookSetup['error_details']['error'])) {
                                $fbError = $connectedWebhookSetup['error_details']['error'];
                                $errorMessage .= ' - ' . ($fbError['message'] ?? '');
                                if (isset($fbError['code'])) {
                                    $errorMessage .= ' (Error Code: ' . $fbError['code'] . ')';
                                }
                            }

                            return $this->engineFailedResponse([
                                'show_message' => true
                            ], $errorMessage);
                        }
                    }
                    if (in_array($inputKey, [
                        'whatsapp_access_token',
                        ]) and $inputValue) {
                        // get debug token info
                        $debugTokenInfo = $this->whatsAppConnectApiService->debugTokenInfo(getVendorSettings('facebook_app_id'), getVendorSettings('facebook_app_secret'), $inputValue);

                        // Check if error occurred
                        if (isset($debugTokenInfo['success']) && !$debugTokenInfo['success']) {
                            return $this->engineFailedResponse([
                                'show_message' => true
                            ], $debugTokenInfo['message'] ?? __tr('Failed to validate access token'));
                        }

                        if (Arr::get($debugTokenInfo, 'data.error')) {
                            return $this->engineFailedResponse([
                                'show_message' => true
                            ], Arr::get($debugTokenInfo, 'data.error.message'));
                        }
                        $debugTokenInfo = $debugTokenInfo['data'];
                        $requiredPermissions = [
                            'whatsapp_business_management',
                            'whatsapp_business_messaging',
                            'public_profile',
                        ];
                        $checkPermissions = array_diff($requiredPermissions, $debugTokenInfo['scopes']);
                        if (!empty($checkPermissions)) {
                            return $this->engineFailedResponse(['show_message' => true], __tr('Access token missing following required permissions: __requiredPermissions__', [
                                '__requiredPermissions__' => implode(',', $checkPermissions)
                            ]));
                        }
                        // store token info in system
                        if (!$this->updateProcess('whatsapp_cloud_api_setup', [
                            'whatsapp_token_info_data' => $debugTokenInfo
                        ], $vendorId)) {
                            return $this->engineFailedResponse(['show_message' => true], __tr('Failed to update token info'));
                        };
                    }
                    // business account and access key setup
                    if (in_array($inputKey, [
                        'whatsapp_business_account_id',
                        ]) and $inputValue) {
                        if (isset($inputData['current_phone_number_id']) and $inputData['current_phone_number_id']) {
                            unset($inputData['current_phone_number_id']);
                        }
                        $accessToken = (isset($inputData['whatsapp_access_token']) and $inputData['whatsapp_access_token']) ? $inputData['whatsapp_access_token'] : getVendorSettings('whatsapp_access_token');

                        // Remove existing webhooks
                        $removeWebhooksResult = $this->whatsAppConnectApiService->removeExistingWebhooks($inputData['whatsapp_business_account_id'], $accessToken);
                        if (isset($removeWebhooksResult['success']) && !$removeWebhooksResult['success']) {
                            return $this->engineFailedResponse([
                                'show_message' => true
                            ], $removeWebhooksResult['message'] ?? __tr('Failed to remove existing webhooks'));
                        }

                        $connectedWebhookSetup = $this->whatsAppConnectApiService->connectBaseWebhook(getVendorSettings('facebook_app_id'), getVendorSettings('facebook_app_secret'), getVendorUid());
                        if (!isset($connectedWebhookSetup['success']) or !$connectedWebhookSetup['success']) {
                            return $this->engineFailedResponse([
                                'show_message' => true
                            ], __tr('Failed to update Webhook.'));
                        }
                        $phoneNumbersResult = $this->whatsAppConnectApiService->getPhoneNumbers($inputData['whatsapp_business_account_id'], (isset($inputData['whatsapp_access_token']) and $inputData['whatsapp_access_token']) ? $inputData['whatsapp_access_token'] : getVendorSettings('whatsapp_access_token'));

                        if (isset($phoneNumbersResult['success']) && !$phoneNumbersResult['success']) {
                            return $this->engineFailedResponse([
                                'show_message' => true
                            ], $phoneNumbersResult['message'] ?? __tr('Failed to get phone numbers'));
                        }

                        $phoneNumbers = $phoneNumbersResult['data'] ?? [];
                        if (empty($phoneNumbers)) {
                            return $this->engineFailedResponse(['show_message' => true], __tr('Phone numbers not found'));
                        }
                        $phoneNumberRecord = $phoneNumbers[0];
                        if (!$this->updateProcess('whatsapp_cloud_api_setup', [
                            'current_phone_number_number' => cleanDisplayPhoneNumber($phoneNumberRecord['display_phone_number']),
                            'current_phone_number_id' => $phoneNumberRecord['id'],
                            'whatsapp_phone_numbers' => $phoneNumbers,
                        ], $vendorId)) {
                            return $this->engineFailedResponse(['show_message' => true], __tr('Failed to update Phone Numbers.'));
                        };
                    } elseif (in_array($inputKey, [
                        'current_phone_number_id', // it will get automatically updated
                    ])
                    and !in_array('whatsapp_phone_numbers', array_keys($inputData))
                    and (!$inputData['whatsapp_access_token'])
                    and $inputValue) { // get and set phone number
                        $phoneNumbers = getVendorSettings('whatsapp_phone_numbers');
                        if (!$phoneNumbers) {
                            $phoneNumbers = $this->whatsAppConnectApiService->getPhoneNumbers(getVendorSettings('whatsapp_business_account_id'), getVendorSettings('whatsapp_access_token'))['data'] ?? [];
                            if (empty($phoneNumbers)) {
                                return $this->engineFailedResponse(['show_message' => true], __tr('Phone numbers not found'));
                            }
                        }
                        // get the record of current requested phone number id
                        $phoneNumberRecord = Arr::first(($phoneNumbers ?? []), function ($value, $key) use (&$inputValue) {
                            return $value['id'] == $inputValue;
                        });
                        if (!is_array($phoneNumberRecord)) {
                            return $this->engineFailedResponse(['show_message' => true], __tr('Please re-sync phone numbers'));
                        }
                        if (!$this->updateProcess('whatsapp_cloud_api_setup', [
                            'current_phone_number_number' => cleanDisplayPhoneNumber($phoneNumberRecord['display_phone_number']),
                        ], $vendorId)) {
                            return $this->engineFailedResponse(['show_message' => true], __tr('Failed to update Phone Numbers.'));
                        };
                    }
                }
                if (array_key_exists('open_ai_input_training_data', $inputData)) {
                    // if existing data is changed needs to create embedding again
                    if (getVendorSettings('open_ai_input_training_data') != $inputData['open_ai_input_training_data']) {
                        try {
                            $inputData['open_ai_embedded_training_data'] = app()->make(\App\Services\OpenAiService::class)->embedLargeData($inputData['open_ai_input_training_data'], [
                                'open_ai_access_key' => $inputData['open_ai_access_key'] ?? null,
                                'open_ai_organization_id' => $inputData['open_ai_organization_id'] ?? null,
                            ]);
                        } catch (\Throwable $th) {
                            return $this->engineFailedResponse(['show_message' => true], __tr($th->getMessage()));
                        }
                    }
                }
            } // loop ends
            // Send data for store or update
            $isStored = false;
            if (!__isEmpty($dataForStoreOrUpdate)) {
                if (property_exists($this, 'vendorSettingsRepository') && $this->vendorSettingsRepository) {
                    $isStored = $this->vendorSettingsRepository->storeOrUpdate($dataForStoreOrUpdate, $vendorId);
                } else {
                    foreach ($dataForStoreOrUpdate as $data) {
                        \App\Models\VendorSettings::updateOrCreate(
                            [
                                'name' => $data['name'],
                                'vendors__id' => $vendorId
                            ],
                            [
                                'value' => $data['value'],
                                'data_type' => $data['data_type']
                            ]
                        );
                    }
                    $isStored = true;
                }
            }
            if ($isStored) {
                // Clear cache so new settings are loaded
                \Illuminate\Support\Facades\Cache::forget('vendor_setting_all_' . $vendorId);

                // activityLog('vendor settings updated'); // Commented out - function not implemented
                $isDataAddedOrUpdated = true;
                // sync templates
                if (isset($inputData['whatsapp_business_account_id']) and $inputData['whatsapp_business_account_id']) {
                    // sync templates
                    app()->make(\App\Services\WhatsAppTemplateService::class)->processSyncTemplates();
                    app()->make(\App\Services\WhatsAppServiceService::class)->refreshHealthStatus();
                }
            }

            // Check if data added / updated or deleted
            if ($isDataAddedOrUpdated) {
                \Log::info('VendorSettingsService::updateProcess - Data updated successfully', [
                    'vendorId' => $vendorId,
                    'pageType' => $pageType,
                    'dataCount' => count($dataForStoreOrUpdate)
                ]);

                // set token is not expired
                if (isset($inputData['whatsapp_access_token']) and $inputData['whatsapp_access_token']) {
                    $this->deleteItemProcess('whatsapp_access_token_expired', $vendorId);
                }

                $response = $this->engineResponse(21, [
                    'show_message' => true,
                    'messageType' => 'success',
                    'reloadPage' => true
                ], __tr('Settings updated successfully ... reloading'));

                \Log::info('VendorSettingsService::updateProcess - Returning reaction 21', [
                    'reaction_code' => $response->reaction(),
                    'data' => $response->data()
                ]);

                return $response;
            }

            \Log::info('VendorSettingsService::updateProcess - Nothing updated', [
                'vendorId' => $vendorId,
                'pageType' => $pageType,
                'isStored' => $isStored ?? false,
                'dataCount' => count($dataForStoreOrUpdate ?? [])
            ]);

            return $this->engineResponse(14, ['show_message' => true], __tr('Nothing updated.'));
        }

        return $this->engineFailedResponse(['show_message' => true], __tr('Something went wrong on server.'));
    }

    /**
     * Process Vendor basic details update
     *
     * @param [type] $inputData
     * @return void
     */
    public function updateBasicSettingsProcess($inputData)
    {
        $updateData = [];
        if (Arr::get($inputData, 'store_name')) {
            $updateData['title'] = $inputData['store_name'];
        }

        if (Arr::get($inputData, 'logo_name')) {
            $updateData['logo_image'] = $inputData['logo_name'];
        }

        if (Arr::get($inputData, 'favicon_name')) {
            $updateData['favicon'] = $inputData['favicon_name'];
        }

        if (Vendor::where('_uid', getVendorUid())->first()->update($updateData)) {
            // Clear cache so new settings are loaded
            $vendor = Vendor::where('_uid', getVendorUid())->first();
            if ($vendor) {
                \Illuminate\Support\Facades\Cache::forget('vendor_setting_all_' . $vendor->_id);
            }
            return $this->engineSuccessResponse(['show_message' => true], __tr('Settings updated successfully.'));
        }

        return $this->engineResponse(14, ['show_message' => true], __tr('Nothing updated.'));
    }

    /**
     * Obtener el Agente AI activo del vendor
     *
     * @param  int|null  $vendorId
     * @return \App\Models\AiAgent|null
     */
    public function getActiveAiAgent($vendorId = null)
    {
        $vendorId = $vendorId ?: getVendorId();

        $activeAgentId = getVendorSettings('active_ai_agent', null, $vendorId);

        if (!$activeAgentId) {
            return null;
        }

        return \App\Models\AiAgent::where('id', $activeAgentId)
            ->where('vendors__id', $vendorId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Establecer el Agente AI activo del vendor
     *
     * @param  int  $agentId
     * @param  int|null  $vendorId
     * @return \App\Core\EngineResponse
     */
    public function setActiveAiAgent($agentId, $vendorId = null)
    {
        $vendorId = $vendorId ?: getVendorId();

        // Verificar que el agente pertenezca al vendor
        $agent = \App\Models\AiAgent::where('id', $agentId)
            ->where('vendors__id', $vendorId)
            ->first();

        if (!$agent) {
            return $this->engineFailedResponse([], __tr('AI Agent not found or does not belong to this vendor.'));
        }

        // Actualizar el setting
        $isStored = \App\Models\VendorSettings::updateOrCreate(
            [
                'name' => 'active_ai_agent',
                'vendors__id' => $vendorId
            ],
            [
                'value' => $agentId,
                'data_type' => 3, // int
            ]
        );

        // Clear cache
        \Illuminate\Support\Facades\Cache::forget('vendor_setting_all_' . $vendorId);

        return $this->engineSuccessResponse([
            'agent' => $agent
        ], __tr('AI Agent activated successfully.'));
    }

    /**
     * Obtener lista de AI Agents disponibles para el vendor
     *
     * @param  int|null  $vendorId
     * @return \Illuminate\Support\Collection
     */
    public function getVendorAiAgents($vendorId = null)
    {
        $vendorId = $vendorId ?: getVendorId();

        return \App\Models\AiAgent::where('vendors__id', $vendorId)
            ->where('is_template', false)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Verificar si los AI Agents están habilitados para el vendor
     *
     * @param  int|null  $vendorId
     * @return bool
     */
    public function isAiAgentsEnabled($vendorId = null)
    {
        $vendorId = $vendorId ?: getVendorId();
        return (bool) getVendorSettings('enable_ai_agents', false, null, $vendorId);
    }

    /**
     * Preparar configuración de AI Agents para la vista
     *
     * @param  int|null  $vendorId
     * @return \App\Core\EngineResponse
     */
    public function prepareAiAgentsConfig($vendorId = null)
    {
        $vendorId = $vendorId ?: getVendorId();

        // Obtener todos los agentes del vendor
        $agents = $this->getVendorAiAgents($vendorId);

        // Obtener el agente activo
        $activeAgent = $this->getActiveAiAgent($vendorId);

        // Obtener templates disponibles para crear nuevos agentes
        $templates = \App\Models\AiAgentTemplate::active()
            ->ordered()
            ->get()
            ->map(function ($template) {
                return [
                    'uid' => $template->uid,
                    'name' => $template->name,
                    'slug' => $template->slug,
                    'industry_type' => $template->industry_type,
                    'industry_type_label' => $template->industry_type_label,
                    'description' => $template->description,
                    'icon' => $template->icon,
                    'color' => $template->color,
                    'features' => $template->features,
                ];
            });

        return $this->engineSuccessResponse([
            'agents' => $agents,
            'active_agent' => $activeAgent,
            'templates' => $templates,
            'is_enabled' => $this->isAiAgentsEnabled($vendorId),
            'settings' => [
                'enable_ai_agents' => getVendorSettings('enable_ai_agents', false, $vendorId),
                'ai_agent_fallback_message' => getVendorSettings('ai_agent_fallback_message', null, $vendorId),
                'ai_agent_max_tokens' => getVendorSettings('ai_agent_max_tokens', 1000, $vendorId),
                'ai_agent_temperature' => getVendorSettings('ai_agent_temperature', 0.7, $vendorId),
                'ai_agent_enable_streaming' => getVendorSettings('ai_agent_enable_streaming', false, $vendorId),
            ],
        ]);
    }

    /**
     * Crear un nuevo AI Agent desde un template
     *
     * @param  string  $templateSlug
     * @param  array  $overrides
     * @param  int|null  $vendorId
     * @return \App\Core\EngineResponse
     */
    public function createAgentFromTemplate($templateSlug, $overrides = [], $vendorId = null)
    {
        $vendorId = $vendorId ?: getVendorId();

        $aiAgentService = app()->make(\App\Services\AiAgentService::class);
        $result = $aiAgentService->createAgentFromTemplate($vendorId, $templateSlug, $overrides);

        if ($result['success']) {
            // Clear cache
            \Illuminate\Support\Facades\Cache::forget('vendor_setting_all_' . $vendorId);

            return $this->engineSuccessResponse([
                'agent' => $result['agent']
            ], __tr('AI Agent created successfully from template: __template__', [
                '__template__' => $result['template']
            ]));
        }

        return $this->engineFailedResponse([], $result['error'] ?? __tr('Failed to create AI Agent.'));
    }

    /**
     * Actualizar configuración de AI Agents
     *
     * @param  array  $inputData
     * @param  int|null  $vendorId
     * @return \App\Core\EngineResponse
     */
    public function updateAiAgentsConfig($inputData, $vendorId = null)
    {
        $vendorId = $vendorId ?: getVendorId();

        return $this->updateProcess('ai_agents', $inputData, $vendorId);
    }
}
