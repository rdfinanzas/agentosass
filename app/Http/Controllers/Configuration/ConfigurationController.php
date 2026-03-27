<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;

class ConfigurationController extends Controller
{
    public function showMobileAppConfiguration()
    {
        return view('central.configuration.mobile-app');
    }

    public function getConfiguration(Request $request, $pageType)
    {
        // check if settings available
      
        abortIf(!file_exists(resource_path("views/configuration/$pageType.blade.php")));

        $configurationData = [];

        // For general page, get data from getAppSettings
        if ($pageType === 'general') {
            $configurationData = [
                'name' => getAppSettings('name') ?: 'WhatsJet',
                'description' => getAppSettings('description') ?: '',
                'contact_email' => getAppSettings('contact_email') ?: '',
                'contact_details' => getAppSettings('contact_details') ?: '',
                'timezone' => getAppSettings('timezone') ?: 'UTC',
                'timezone_list' => getTimezonesArray(),
                'default_language' => getAppSettings('default_language') ?: 'en',
                'languageList' => getAppSettings('translation_languages') ?: [],
            ];
        } elseif ($pageType === 'currency') {
            $currenciesConfig = config('__currencies.currencies');
            $configurationData['currencies'] = $currenciesConfig;
            $configurationData['currency_options'] = !empty($currenciesConfig['details'])
                ? $this->generateCurrenciesArray($currenciesConfig['details'])
                : [];
            $configurationData['currency'] = getAppSettings('currency') ?: 'USD';
            $configurationData['currency_value'] = getAppSettings('currency_value') ?: 'USD';
            $configurationData['currency_symbol'] = getAppSettings('currency_symbol') ?: '$';
        } elseif ($pageType === 'email') {
            $configurationData['mail_drivers'] = configItem('mail_drivers');
            $configurationData['mail_encryption_types'] = configItem('mail_encryption_types');
            $configs = \App\Models\Configuration::whereIn('name', [
                'use_env_default_email_settings', 'mail_driver', 'mail_from_address', 'mail_from_name',
                'smtp_mail_port', 'smtp_mail_host', 'smtp_mail_username', 'smtp_mail_encryption',
                'smtp_mail_password_or_apikey', 'sparkpost_mail_password_or_apikey',
                'mailgun_mail_password_or_apikey', 'mailgun_domain', 'mailgun_endpoint',
            ])->get()->pluck('value', 'name')->toArray();
            // Ensure all expected keys exist with defaults
            $defaults = [
                'use_env_default_email_settings' => false,
                'mail_driver' => 'smtp',
                'mail_from_address' => '',
                'mail_from_name' => '',
                'smtp_mail_port' => 587,
                'smtp_mail_host' => '',
                'smtp_mail_username' => '',
                'smtp_mail_encryption' => 'tls',
                'smtp_mail_password_or_apikey' => '',
                'sparkpost_mail_password_or_apikey' => '',
                'mailgun_mail_password_or_apikey' => '',
                'mailgun_domain' => '',
                'mailgun_endpoint' => '',
            ];
            $configurationData = array_merge($defaults, $configs);
            // Override with actual mail_drivers and mail_encryption_types
            $configurationData['mail_drivers'] = configItem('mail_drivers');
            $configurationData['mail_encryption_types'] = configItem('mail_encryption_types');
        } elseif ($pageType === 'user') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_vendor_registration', 'message_for_disabled_registration',
                'activation_required_for_new_user', 'send_welcome_email', 'welcome_email_content',
                'disallow_disposable_emails', 'user_terms', 'vendor_terms', 'privacy_policy',
            ])->get()->pluck('value', 'name')->toArray();
            $configurationData = array_merge($configurationData, $configs);
        } elseif ($pageType === 'misc_settings') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'current_home_page_view', 'other_home_page_url', 'cron_process_messages_per_lot',
                'enable_requeue_healthy_error_msg', 'enable_queue_jobs_for_campaigns',
                'enable_wa_webhook_process_using_db', 'contacts_import_limit_per_request',
                'current_app_theme', 'allow_to_change_theme', 'disable_bg_image', 'page_head_code',
            ])->get()->pluck('value', 'name')->toArray();
            $configurationData = array_merge($configurationData, $configs);
        } elseif ($pageType === 'language-settings') {
            $configurationData['translation_languages'] = getAppSettings('translation_languages') ?: [];
        } elseif ($pageType === 'manual_whatsapp_onboarding') {
            $configurationData['enable_whatsapp_manual_signup'] = getAppSettings('enable_whatsapp_manual_signup') ?: false;
        } elseif ($pageType === 'social-login') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'allow_facebook_login', 'facebook_client_id', 'facebook_client_secret',
                'allow_google_login', 'google_client_id', 'google_client_secret',
            ])->get()->pluck('value', 'name')->toArray();
            $configurationData = array_merge($configurationData, $configs);
        } elseif ($pageType === 'pusher') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'broadcast_connection_driver', 'pusher_app_id', 'pusher_app_key',
                'pusher_app_secret', 'pusher_app_cluster', 'pusher_app_host',
                'pusher_app_port', 'pusher_app_scheme', 'pusher_app_use_tls', 'pusher_app_encrypted',
            ])->get()->pluck('value', 'name')->toArray();
            $configurationData = array_merge($configurationData, $configs);
        } elseif ($pageType === 'bank_transfer') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_bank_transfer', 'bank_transfer_instructions', 'payment_upi_customer_notes',
            ])->get()->pluck('value', 'name')->toArray();
            $configurationData = array_merge($configurationData, $configs);
        } elseif ($pageType === 'upi_payment') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_upi_payment', 'payment_upi_address', 'payment_upi_customer_notes',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = ['enable_upi_payment' => false, 'payment_upi_address' => '', 'payment_upi_customer_notes' => ''];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'paypal_payment') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_paypal', 'paypal_checkout_testing_publishable_key', 'paypal_checkout_testing_secret_key',
                'paypal_checkout_live_secret_key', 'paypal_checkout_live_publishable_key', 'use_test_paypal_checkout',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'enable_paypal' => false, 'paypal_checkout_testing_publishable_key' => '', 'paypal_checkout_testing_secret_key' => '',
                'paypal_checkout_live_secret_key' => '', 'paypal_checkout_live_publishable_key' => '', 'use_test_paypal_checkout' => false,
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'razorpay_payment') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_razorpay', 'razorpay_testing_publishable_key', 'razorpay_testing_secret_key',
                'razorpay_live_secret_key', 'razorpay_live_publishable_key', 'razorpay_live_webhook_secret',
                'use_test_razorpay', 'razorpay_testing_webhook_secret',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'enable_razorpay' => false, 'razorpay_testing_publishable_key' => '', 'razorpay_testing_secret_key' => '',
                'razorpay_live_secret_key' => '', 'razorpay_live_publishable_key' => '', 'razorpay_live_webhook_secret' => '',
                'use_test_razorpay' => false, 'razorpay_testing_webhook_secret' => '',
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'payment') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_stripe', 'stripe_enable_calculate_taxes', 'stripe_enable_invoice_list',
                'use_test_stripe', 'stripe_testing_secret_key', 'stripe_testing_publishable_key',
                'stripe_testing_webhook_secret', 'stripe_live_secret_key', 'stripe_live_publishable_key',
                'stripe_live_webhook_secret', 'stripe_testing_client_id', 'stripe_live_client_id',
                'stripe_invoice_prefix',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'enable_stripe' => false, 'stripe_enable_calculate_taxes' => false, 'stripe_enable_invoice_list' => true,
                'use_test_stripe' => false, 'stripe_testing_secret_key' => '', 'stripe_testing_publishable_key' => '',
                'stripe_testing_webhook_secret' => '', 'stripe_live_secret_key' => '', 'stripe_live_publishable_key' => '',
                'stripe_live_webhook_secret' => '', 'stripe_testing_client_id' => '', 'stripe_live_client_id' => '',
                'stripe_invoice_prefix' => '',
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'paystack_payment') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_paystack', 'paystack_checkout_testing_publishable_key', 'paystack_checkout_testing_secret_key',
                'paystack_checkout_live_secret_key', 'paystack_checkout_live_publishable_key', 'use_test_paystack_checkout',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'enable_paystack' => false, 'paystack_checkout_testing_publishable_key' => '', 'paystack_checkout_testing_secret_key' => '',
                'paystack_checkout_live_secret_key' => '', 'paystack_checkout_live_publishable_key' => '', 'use_test_paystack_checkout' => false,
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'yoomoney_payment') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_yoomoney', 'use_test_yoomoney', 'yoomoney_testing_shop_id',
                'yoomoney_testing_secret_key', 'yoomoney_live_secret_key', 'yoomoney_live_shop_id', 'yoomoney_live_vat_id',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'enable_yoomoney' => false, 'use_test_yoomoney' => false, 'yoomoney_testing_shop_id' => '',
                'yoomoney_testing_secret_key' => '', 'yoomoney_live_secret_key' => '', 'yoomoney_live_shop_id' => '', 'yoomoney_live_vat_id' => 1,
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'integrations') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'microsoft_translator_api_key', 'microsoft_translator_api_region',
                'recaptcha_site_key', 'recaptcha_secret_key', 'enable_recaptcha',
                'api_documentation_url', 'page_footer_code_all', 'page_footer_code_logged_user_only',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'microsoft_translator_api_key' => '', 'microsoft_translator_api_region' => '',
                'recaptcha_site_key' => '', 'recaptcha_secret_key' => '', 'enable_recaptcha' => false,
                'api_documentation_url' => 'https://documenter.getpostman.com/view/17404097/2sA35D4hpx',
                'page_footer_code_all' => '', 'page_footer_code_logged_user_only' => '',
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'whatsapp_onboarding') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_embedded_signup', 'embedded_signup_app_id', 'embedded_signup_app_secret',
                'embedded_signup_config_id', 'enable_business_app_onboarding',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'enable_embedded_signup' => false, 'embedded_signup_app_id' => '', 'embedded_signup_app_secret' => '',
                'embedded_signup_config_id' => '', 'enable_business_app_onboarding' => false,
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'application_styles_and_colors') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'app_bg_color', 'app_sidebar_bg_color', 'app_sidebar_text_color',
                'app_bs_color_primary', 'app_bs_color_default', 'app_bs_color_secondary',
                'app_bs_color_danger', 'app_bs_color_light', 'app_bs_color_dark',
                'app_bs_color_warning', 'app_bs_color_success', 'app_bs_color_muted',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'app_bg_color' => '#f8f6f3', 'app_sidebar_bg_color' => '#ffffff', 'app_sidebar_text_color' => '#212528',
                'app_bs_color_primary' => '#09bb9c', 'app_bs_color_default' => '#172b4d', 'app_bs_color_secondary' => '#6c757d',
                'app_bs_color_danger' => '#f5365c', 'app_bs_color_light' => '#adb5bd', 'app_bs_color_dark' => '#212528',
                'app_bs_color_warning' => '#fb6340', 'app_bs_color_success' => '#2dce89', 'app_bs_color_muted' => '#8898aa',
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'application_dark_theme_styles_and_colors') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'dark_theme_app_bg_color', 'dark_theme_app_sidebar_bg_color', 'dark_theme_app_sidebar_text_color',
                'dark_theme_app_bs_color_primary', 'dark_theme_app_bs_color_default', 'dark_theme_app_bs_color_secondary',
                'dark_theme_app_bs_color_danger', 'dark_theme_app_bs_color_light', 'dark_theme_app_bs_color_dark',
                'dark_theme_app_bs_color_warning', 'dark_theme_app_bs_color_success', 'dark_theme_app_bs_color_muted',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'dark_theme_app_bg_color' => '#1E1E25', 'dark_theme_app_sidebar_bg_color' => '#15151a', 'dark_theme_app_sidebar_text_color' => '#FFFFFF',
                'dark_theme_app_bs_color_primary' => '#1e8d7a', 'dark_theme_app_bs_color_default' => '#172b4d', 'dark_theme_app_bs_color_secondary' => '#6c757d',
                'dark_theme_app_bs_color_danger' => '#f5365c', 'dark_theme_app_bs_color_light' => '#adb5bd', 'dark_theme_app_bs_color_dark' => '#212528',
                'dark_theme_app_bs_color_warning' => '#fb6340', 'dark_theme_app_bs_color_success' => '#2dce89', 'dark_theme_app_bs_color_muted' => '#8898aa',
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'social-login') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'allow_facebook_login', 'facebook_client_id', 'facebook_client_secret',
                'allow_google_login', 'google_client_id', 'google_client_secret',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'allow_facebook_login' => false, 'facebook_client_id' => '', 'facebook_client_secret' => '',
                'allow_google_login' => false, 'google_client_id' => '', 'google_client_secret' => '',
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'pusher') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'broadcast_connection_driver', 'pusher_app_id', 'pusher_app_key',
                'pusher_app_secret', 'pusher_app_cluster', 'pusher_app_host',
                'pusher_app_port', 'pusher_app_scheme', 'pusher_app_use_tls', 'pusher_app_encrypted',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'broadcast_connection_driver' => 'pusher', 'pusher_app_id' => '', 'pusher_app_key' => '',
                'pusher_app_secret' => '', 'pusher_app_cluster' => '', 'pusher_app_host' => '',
                'pusher_app_port' => 443, 'pusher_app_scheme' => 'https', 'pusher_app_use_tls' => true, 'pusher_app_encrypted' => true,
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'bank_transfer') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_bank_transfer', 'bank_transfer_instructions', 'payment_upi_customer_notes',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = ['enable_bank_transfer' => false, 'bank_transfer_instructions' => '', 'payment_upi_customer_notes' => ''];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'user') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'enable_vendor_registration', 'message_for_disabled_registration',
                'activation_required_for_new_user', 'send_welcome_email', 'welcome_email_content',
                'disallow_disposable_emails', 'user_terms', 'vendor_terms', 'privacy_policy',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'enable_vendor_registration' => true, 'message_for_disabled_registration' => '',
                'activation_required_for_new_user' => false, 'send_welcome_email' => false, 'welcome_email_content' => '',
                'disallow_disposable_emails' => false, 'user_terms' => '', 'vendor_terms' => '', 'privacy_policy' => '',
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'misc_settings') {
            $configs = \App\Models\Configuration::whereIn('name', [
                'current_home_page_view', 'other_home_page_url', 'cron_process_messages_per_lot',
                'enable_requeue_healthy_error_msg', 'enable_queue_jobs_for_campaigns',
                'enable_wa_webhook_process_using_db', 'contacts_import_limit_per_request',
                'current_app_theme', 'allow_to_change_theme', 'disable_bg_image', 'page_head_code',
            ])->get()->pluck('value', 'name')->toArray();
            $defaults = [
                'current_home_page_view' => 'list', 'other_home_page_url' => '', 'cron_process_messages_per_lot' => 100,
                'enable_requeue_healthy_error_msg' => false, 'enable_queue_jobs_for_campaigns' => false,
                'enable_wa_webhook_process_using_db' => false, 'contacts_import_limit_per_request' => 500,
                'current_app_theme' => 'light', 'allow_to_change_theme' => true, 'disable_bg_image' => false, 'page_head_code' => '',
            ];
            $configurationData = array_merge($defaults, $configs);
        } elseif ($pageType === 'manual_whatsapp_onboarding') {
            $configurationData['enable_whatsapp_manual_signup'] = getAppSettings('enable_whatsapp_manual_signup') ?? false;
        } elseif ($pageType === 'language-settings') {
            $configurationData['translation_languages'] = getAppSettings('translation_languages') ?: [];
        }

        return view("configuration.settings", [
            'configurationData' => $configurationData,
            'pageType' => $pageType,
            'compress_page' => false
        ]);
    }

    private function generateCurrenciesArray($currencies)
    {
        $currencyOptions = [];
        if (!empty($currencies)) {
            foreach ($currencies as $currency) {
                $currencyOptions[$currency['code']] = $currency['name'] . ' - ' . $currency['code'];
            }
        }
        return $currencyOptions;
    }

    public function processStoreConfiguration(Request $request, $pageType)
    {
        $inputData = $request->all();
        $saved = false;

        switch ($pageType) {
            case 'currency':
                foreach (['currency', 'currency_value', 'currency_symbol'] as $field) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => 1]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'general':
                $generalFields = [
                    'logo_name', 'small_logo_name', 'favicon_name',
                    'dark_theme_logo_name', 'dark_theme_small_logo_name', 'dark_theme_favicon_name',
                    'name', 'description', 'contact_email', 'contact_details',
                    'default_language', 'timezone',
                ];
                foreach ($generalFields as $field) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => 1]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'bank_transfer':
                $bankFields = [
                    'enable_bank_transfer' => 2,
                    'bank_transfer_instructions' => 1,
                    'payment_upi_customer_notes' => 1,
                ];
                foreach ($bankFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'application_styles_and_colors':
                $styleFields = [
                    'app_bg_color', 'app_sidebar_bg_color', 'app_sidebar_text_color',
                    'app_bs_color_primary', 'app_bs_color_default', 'app_bs_color_secondary',
                    'app_bs_color_danger', 'app_bs_color_light', 'app_bs_color_dark',
                    'app_bs_color_warning', 'app_bs_color_success', 'app_bs_color_muted',
                ];
                foreach ($styleFields as $field) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => 1]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'application_dark_theme_styles_and_colors':
                $darkStyleFields = [
                    'dark_theme_app_bg_color', 'dark_theme_app_sidebar_bg_color', 'dark_theme_app_sidebar_text_color',
                    'dark_theme_app_bs_color_primary', 'dark_theme_app_bs_color_default', 'dark_theme_app_bs_color_secondary',
                    'dark_theme_app_bs_color_danger', 'dark_theme_app_bs_color_light', 'dark_theme_app_bs_color_dark',
                    'dark_theme_app_bs_color_warning', 'dark_theme_app_bs_color_success', 'dark_theme_app_bs_color_muted',
                ];
                foreach ($darkStyleFields as $field) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => 1]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'integrations':
                $integrationFields = [
                    'microsoft_translator_api_key' => 1,
                    'microsoft_translator_api_region' => 1,
                    'recaptcha_site_key' => 1,
                    'recaptcha_secret_key' => 1,
                    'enable_recaptcha' => 2,
                    'api_documentation_url' => 1,
                    'page_footer_code_all' => 1,
                    'page_footer_code_logged_user_only' => 1,
                ];
                foreach ($integrationFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        $value = $inputData[$field];
                        if (in_array($field, ['microsoft_translator_api_key', 'microsoft_translator_api_region', 'recaptcha_site_key', 'recaptcha_secret_key'])) {
                            $value = encrypt($value);
                        }
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $value, 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'whatsapp_onboarding':
                $waFields = [
                    'enable_embedded_signup' => 2,
                    'embedded_signup_app_id' => 1,
                    'embedded_signup_app_secret' => 1,
                    'embedded_signup_config_id' => 1,
                    'enable_business_app_onboarding' => 2,
                ];
                foreach ($waFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        $value = $inputData[$field];
                        if (in_array($field, ['embedded_signup_app_id', 'embedded_signup_app_secret', 'embedded_signup_config_id'])) {
                            $value = encrypt($value);
                        }
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $value, 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'upi_payment':
                $upiFields = [
                    'enable_upi_payment' => 2,
                    'payment_upi_address' => 1,
                    'payment_upi_customer_notes' => 1,
                ];
                foreach ($upiFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'paypal_payment':
                $paypalFields = [
                    'enable_paypal' => 2,
                    'paypal_checkout_testing_publishable_key' => 1,
                    'paypal_checkout_testing_secret_key' => 1,
                    'paypal_checkout_live_secret_key' => 1,
                    'paypal_checkout_live_publishable_key' => 1,
                    'use_test_paypal_checkout' => 2,
                ];
                foreach ($paypalFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'razorpay_payment':
                $razorpayFields = [
                    'enable_razorpay' => 2,
                    'razorpay_testing_publishable_key' => 1,
                    'razorpay_testing_secret_key' => 1,
                    'razorpay_live_secret_key' => 1,
                    'razorpay_live_publishable_key' => 1,
                    'razorpay_live_webhook_secret' => 1,
                    'use_test_razorpay' => 2,
                    'razorpay_testing_webhook_secret' => 1,
                ];
                foreach ($razorpayFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        $value = $inputData[$field];
                        if (in_array($field, ['razorpay_live_webhook_secret', 'razorpay_testing_webhook_secret'])) {
                            $value = encrypt($value);
                        }
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $value, 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'payment':
                $stripeFields = [
                    'enable_stripe' => 2,
                    'stripe_enable_calculate_taxes' => 2,
                    'stripe_enable_invoice_list' => 2,
                    'use_test_stripe' => 2,
                    'stripe_testing_secret_key' => 1,
                    'stripe_testing_publishable_key' => 1,
                    'stripe_testing_webhook_secret' => 1,
                    'stripe_live_secret_key' => 1,
                    'stripe_live_publishable_key' => 1,
                    'stripe_live_webhook_secret' => 1,
                    'stripe_testing_client_id' => 1,
                    'stripe_live_client_id' => 1,
                    'stripe_invoice_prefix' => 1,
                ];
                foreach ($stripeFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        $value = $inputData[$field];
                        if (in_array($field, [
                            'stripe_testing_secret_key', 'stripe_testing_webhook_secret',
                            'stripe_live_secret_key', 'stripe_live_webhook_secret'
                        ])) {
                            $value = encrypt($value);
                        }
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $value, 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'paystack_payment':
                $paystackFields = [
                    'enable_paystack' => 2,
                    'paystack_checkout_testing_publishable_key' => 1,
                    'paystack_checkout_testing_secret_key' => 1,
                    'paystack_checkout_live_secret_key' => 1,
                    'paystack_checkout_live_publishable_key' => 1,
                    'use_test_paystack_checkout' => 2,
                ];
                foreach ($paystackFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'yoomoney_payment':
                $yoomoneyFields = [
                    'enable_yoomoney' => 2,
                    'use_test_yoomoney' => 2,
                    'yoomoney_testing_shop_id' => 1,
                    'yoomoney_testing_secret_key' => 1,
                    'yoomoney_live_secret_key' => 1,
                    'yoomoney_live_shop_id' => 1,
                    'yoomoney_live_vat_id' => 1,
                ];
                foreach ($yoomoneyFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'user':
                $userFields = [
                    'enable_vendor_registration' => 2,
                    'message_for_disabled_registration' => 1,
                    'activation_required_for_new_user' => 2,
                    'send_welcome_email' => 2,
                    'welcome_email_content' => 1,
                    'disallow_disposable_emails' => 2,
                    'user_terms' => 1,
                    'vendor_terms' => 1,
                    'privacy_policy' => 1,
                ];
                foreach ($userFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'email':
                $emailFields = [
                    'use_env_default_email_settings' => 2,
                    'mail_driver' => 1,
                    'mail_from_address' => 1,
                    'mail_from_name' => 1,
                    'smtp_mail_port' => 3,
                    'smtp_mail_host' => 1,
                    'smtp_mail_username' => 1,
                    'smtp_mail_encryption' => 1,
                    'smtp_mail_password_or_apikey' => 1,
                    'sparkpost_mail_password_or_apikey' => 1,
                    'mailgun_mail_password_or_apikey' => 1,
                    'mailgun_domain' => 1,
                    'mailgun_endpoint' => 1,
                ];
                foreach ($emailFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'misc_settings':
                $miscFields = [
                    'current_home_page_view' => 1,
                    'other_home_page_url' => 1,
                    'cron_process_messages_per_lot' => 3,
                    'enable_requeue_healthy_error_msg' => 2,
                    'enable_queue_jobs_for_campaigns' => 2,
                    'enable_wa_webhook_process_using_db' => 2,
                    'contacts_import_limit_per_request' => 3,
                    'current_app_theme' => 1,
                    'allow_to_change_theme' => 2,
                    'disable_bg_image' => 2,
                    'page_head_code' => 1,
                ];
                foreach ($miscFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $inputData[$field], 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'language-settings':
                if (isset($inputData['translation_languages'])) {
                    \App\Models\Configuration::updateOrCreate(
                        ['name' => 'translation_languages'],
                        ['value' => json_encode($inputData['translation_languages']), 'data_type' => 4]
                    );
                    $saved = true;
                }
                break;

            case 'manual_whatsapp_onboarding':
                if (isset($inputData['enable_whatsapp_manual_signup'])) {
                    \App\Models\Configuration::updateOrCreate(
                        ['name' => 'enable_whatsapp_manual_signup'],
                        ['value' => $inputData['enable_whatsapp_manual_signup'], 'data_type' => 2]
                    );
                    $saved = true;
                }
                break;

            case 'social-login':
                $socialFields = [
                    'allow_facebook_login' => 2,
                    'facebook_client_id' => 1,
                    'facebook_client_secret' => 1,
                    'allow_google_login' => 2,
                    'google_client_id' => 1,
                    'google_client_secret' => 1,
                ];
                foreach ($socialFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        $value = $inputData[$field];
                        if (in_array($field, ['facebook_client_id', 'facebook_client_secret', 'google_client_id', 'google_client_secret'])) {
                            $value = encrypt($value);
                        }
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $value, 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'pusher':
                $pusherFields = [
                    'broadcast_connection_driver' => 1,
                    'pusher_app_id' => 1,
                    'pusher_app_key' => 1,
                    'pusher_app_secret' => 1,
                    'pusher_app_cluster' => 1,
                    'pusher_app_host' => 1,
                    'pusher_app_port' => 3,
                    'pusher_app_scheme' => 1,
                    'pusher_app_use_tls' => 2,
                    'pusher_app_encrypted' => 2,
                ];
                foreach ($pusherFields as $field => $dataType) {
                    if (isset($inputData[$field])) {
                        $value = $inputData[$field];
                        if (in_array($field, ['pusher_app_id', 'pusher_app_key', 'pusher_app_secret', 'pusher_app_cluster'])) {
                            $value = encrypt($value);
                        }
                        \App\Models\Configuration::updateOrCreate(
                            ['name' => $field],
                            ['value' => $value, 'data_type' => $dataType]
                        );
                        $saved = true;
                    }
                }
                break;

            case 'subscription_plans':
                $configPlanId = $inputData['config_plan_id'] ?? null;
                if ($configPlanId) {
                    $planType = in_array($configPlanId, ['free']) ? 'free' : 'paid';
                    
                    $storedPlans = \App\Models\Configuration::where('name', 'subscription_plans')->value('value');
                    $storedPlans = $storedPlans ? json_decode($storedPlans, true) : [];
                    
                    if ($planType == 'free') {
                        $features = config('lw-plans.free.features', []);
                        $existingPlan = $storedPlans['free'] ?? [];
                    } else {
                        $features = config("lw-plans.paid.$configPlanId.features", []);
                        $charges = config("lw-plans.paid.$configPlanId.charges", []);
                        $existingPlan = $storedPlans['paid'][$configPlanId] ?? [];
                    }
                    
                    $featuresArray = [];
                    foreach ($features as $featureKey => $feature) {
                        $featuresArray[$featureKey] = [
                            'description' => $featureKey . '_description',
                            'limit' => $featureKey . '_limit',
                        ];
                    }
                    
                    $existingPlan['title'] = $inputData['title'] ?? '';
                    $existingPlan['enabled'] = isset($inputData['enabled']) ? 1 : 0;
                    $existingPlan['features'] = $featuresArray;
                    
                    if (!empty($charges)) {
                        foreach ($charges as $chargeKey => $chargeItem) {
                            $existingPlan['charges'][$chargeKey]['enabled'] = isset($inputData[$chargeKey . '_enabled']) ? 1 : 0;
                            $existingPlan['charges'][$chargeKey]['price_id'] = $inputData[$chargeKey . '_plan_price_id'] ?? '';
                            $existingPlan['charges'][$chargeKey]['charge'] = (float) ($inputData[$chargeKey . '_charge'] ?? 0);
                        }
                    }
                    
                    if ($planType == 'free') {
                        $storedPlans['free'] = $existingPlan;
                    } else {
                        $storedPlans['paid'][$configPlanId] = $existingPlan;
                    }
                    
                    \App\Models\Configuration::updateOrCreate(
                        ['name' => 'subscription_plans'],
                        ['value' => json_encode($storedPlans), 'data_type' => 4]
                    );
                    $saved = true;
                }
        }

        if ($saved) {
            emptyFlashCache('app_setting_all');
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => __tr('Configuration saved successfully.'),
                ]);
            }
            
            return redirect()->back()->with('success', __tr('Configuration saved successfully.'));
        }

        return redirect()->back()->with('error', __tr('No data to save.'));
    }

    public function subscriptionPlans()
    {
        // Get free plan from config
        $freePlan = config('lw-plans.free', []);
        
        // Get free plan features structure
        $freePlanStructure = ['features' => $freePlan['features'] ?? []];
        
        // Get custom plans from database
        $dbPlans = \App\Models\Configuration::where('name', 'custom_subscription_plans')->value('value');
        $customPlans = $dbPlans ? json_decode($dbPlans, true) : [];
        
        // Get config paid plans
        $configPlans = config('lw-plans.paid', []);
        
        // Merge config plans with custom plans
        $allPlans = array_merge($configPlans, $customPlans);
        
        // Get saved plan details from database
        $dbPlanDetails = \App\Models\Configuration::where('name', 'subscription_plans')->value('value');
        $planDetails = $dbPlanDetails ? json_decode($dbPlanDetails, true) : [];

        return view('central.subscription-plan.plan-list', [
            'planDetails' => $planDetails,
            'freePlan' => $freePlan,
            'planStructure' => $allPlans,
            'freePlanStructure' => $freePlanStructure,
            'customPlans' => $customPlans,
        ]);
    }

    public function addSubscriptionPlan(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,yearly',
        ]);
        
        // Get existing custom plans
        $dbPlans = \App\Models\Configuration::where('name', 'custom_subscription_plans')->value('value');
        $customPlans = $dbPlans ? json_decode($dbPlans, true) : [];
        
        // Generate new plan ID
        $newPlanId = 'plan_' . (count($customPlans) + count(getConfigPaidPlans()) + 1);
        
        // Default features
        $defaultFeatures = [
            'contacts' => ['description' => 'Contacts', 'limit' => 100],
            'campaigns' => ['limit_duration' => 'monthly', 'limit_duration_title' => 'Per Month', 'description' => 'Campaigns', 'limit' => 50],
            'bot_replies' => ['description' => 'Bot Replies', 'limit' => 100],
            'bot_flows' => ['description' => 'Bot Flows', 'limit' => 10],
            'contact_custom_fields' => ['description' => 'Contact Custom Fields', 'limit' => 5],
            'system_users' => ['description' => 'Team Members/Agents', 'limit' => 5],
            'ai_chat_bot' => ['type' => 'switch', 'description' => 'AI Chat Bot', 'limit' => 0],
            'api_access' => ['type' => 'switch', 'description' => 'API and Webhook Access', 'limit' => 0],
        ];
        
        $customPlans[$newPlanId] = [
            'id' => $newPlanId,
            'enabled' => false,
            'popular' => false,
            'title' => $request->title,
            'trial_days' => 0,
            'features' => $defaultFeatures,
            'charges' => [
                $request->billing_cycle => [
                    'title' => $request->billing_cycle,
                    'enabled' => false,
                    'price_id' => '',
                    'charge' => $request->price,
                ],
            ],
            'is_custom' => true,
        ];
        
        \App\Models\Configuration::updateOrCreate(
            ['name' => 'custom_subscription_plans'],
            ['value' => json_encode($customPlans), 'data_type' => 4]
        );
        
        return redirect()->back()->with('success', 'Plan added successfully.');
    }

    public function deleteSubscriptionPlan(Request $request, $planId)
    {
        // Get existing custom plans
        $dbPlans = \App\Models\Configuration::where('name', 'custom_subscription_plans')->value('value');
        $customPlans = $dbPlans ? json_decode($dbPlans, true) : [];
        
        if (isset($customPlans[$planId])) {
            unset($customPlans[$planId]);
            
            \App\Models\Configuration::updateOrCreate(
                ['name' => 'custom_subscription_plans'],
                ['value' => json_encode($customPlans), 'data_type' => 4]
            );
            
            return redirect()->back()->with('success', 'Plan deleted successfully.');
        }
        
        return redirect()->back()->with('error', 'Plan not found.');
    }

    public function createStripeWebhook(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => 'Stripe webhook creation not implemented yet.',
        ]);
    }

    public function optimizeApp()
    {
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');

        return redirect()->back()->with('success', 'Application optimized successfully.');
    }

    public function clearOptimize()
    {
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');

        return redirect()->back()->with('success', 'Cache cleared successfully.');
    }
}