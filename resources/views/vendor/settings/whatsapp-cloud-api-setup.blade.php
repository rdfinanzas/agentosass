@extends('layouts.app', ['title' => __tr('WhatsApp Cloud API Setup')])

@section('content')
    @include('vendor.user.partials.header', [
        'title' => __tr('WhatsApp Cloud API Setup'),
        'description' => __tr('Configure your WhatsApp Cloud API integration'),
        'class' => 'col-lg-12'
    ])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-12">
                <!-- card start -->
                <div class="card">
                    <!-- card body -->
                    <div class="card-body">
@php
    $configurationData = $configurationData ?? [];
    $embeddedSignupDoneAt = getVendorSettings('embedded_setup_done_at');
    $isOnboardedViaEmbeddedSignup = (isWhatsAppBusinessAccountReady() and $embeddedSignupDoneAt);
    $isWhatsAppBusinessMobileAppOnboarded = getVendorSettings('whatsapp_onboarding_raw_data', 'is_app_onboarded');
    $phoneQualityRatings = [
        'GREEN' => __tr('Green - High quality'),
        'YELLOW' => __tr('Yellow - Medium quality'),
        'RED' => __tr('Red - Low quality'),
    ];
    // Calculate setup progress
    $setupProgress = 0;
    $setupSteps = [];
    if ($isOnboardedViaEmbeddedSignup || getVendorSettings('facebook_app_id')) {
        $setupProgress += 25;
        $setupSteps['facebook'] = true;
    }
    if (getVendorSettings('webhook_verified_at')) {
        $setupProgress += 25;
        $setupSteps['webhook'] = true;
    }
    if (getVendorSettings('whatsapp_access_token')) {
        $setupProgress += 25;
        $setupSteps['token'] = true;
    }
    if (getVendorSettings('whatsapp_business_account_id')) {
        $setupProgress += 25;
        $setupSteps['business'] = true;
    }
@endphp
<script>
    var phoneNumbersQualityRatings = @json($phoneQualityRatings);
</script>
<style>
    /* Setup Wizard Styles */
    .setup-wizard-container {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 0;
        overflow: hidden;
    }
    .setup-progress-header {
        background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
        color: white;
        padding: 24px;
        text-align: center;
    }
    .setup-progress-bar {
        height: 8px;
        background: rgba(255,255,255,0.3);
        border-radius: 4px;
        overflow: hidden;
        margin-top: 12px;
    }
    .setup-progress-fill {
        height: 100%;
        background: white;
        border-radius: 4px;
        transition: width 0.5s ease;
    }
    .setup-steps-indicator {
        display: flex;
        justify-content: space-around;
        margin-top: 16px;
    }
    .setup-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        font-size: 11px;
        opacity: 0.6;
        transition: opacity 0.3s;
    }
    .setup-step.active {
        opacity: 1;
    }
    .setup-step-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: rgba(255,255,255,0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 4px;
    }
    .setup-step.completed .setup-step-icon {
        background: white;
        color: #25D366;
    }

    /* Method Selection Cards */
    .setup-method-container {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
        padding: 24px;
        margin-bottom: 0;
    }
    @media (max-width: 768px) {
        .setup-method-container {
            grid-template-columns: 1fr;
        }
    }
    .setup-method-card {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 12px;
        padding: 24px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    .setup-method-card:hover:not(.disabled) {
        border-color: #25D366;
        box-shadow: 0 4px 20px rgba(37, 211, 102, 0.15);
        transform: translateY(-2px);
    }
    .setup-method-card.selected {
        border-color: #25D366;
        background: linear-gradient(135deg, rgba(37,211,102,0.05) 0%, rgba(18,140,142,0.05) 100%);
        box-shadow: 0 4px 20px rgba(37, 211, 102, 0.2);
    }
    .setup-method-card.disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    .setup-method-card.disabled::after {
        content: '✓';
        position: absolute;
        top: 12px;
        right: 12px;
        width: 24px;
        height: 24px;
        background: #25D366;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }
    .setup-method-icon {
        width: 64px;
        height: 64px;
        margin: 0 auto 16px;
        background: #f0f2f5;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
    }
    .setup-method-card.automatic .setup-method-icon {
        background: linear-gradient(135deg, #1877F2 0%, #0d6efd 100%);
        color: white;
    }
    .setup-method-card.manual .setup-method-icon {
        background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
        color: white;
    }
    .setup-method-title {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 8px;
        color: #212529;
    }
    .setup-method-description {
        font-size: 14px;
        color: #6c757d;
        line-height: 1.5;
        margin-bottom: 12px;
    }
    .setup-method-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 500;
    }
    .setup-method-badge.recommended {
        background: #e7f5ff;
        color: #0d6efd;
    }
    .setup-method-badge.advanced {
        background: #f8f9fa;
        color: #6c757d;
    }

    /* Setup Content Sections */
    .setup-content-section {
        padding: 0 24px 24px;
        display: none;
    }
    .setup-content-section.active {
        display: block;
        animation: fadeIn 0.3s ease;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Simplified Fieldset */
    .setup-fieldset {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 16px;
    }
    .setup-fieldset-legend {
        font-size: 16px;
        font-weight: 600;
        color: #212529;
        padding: 0 8px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Webhook Config Simplified */
    .webhook-config-card {
        background: linear-gradient(135deg, #e7f5ff 0%, #f0f8ff 100%);
        border-left: 4px solid #0d6efd;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 16px;
    }
    .webhook-config-item {
        background: white;
        border-radius: 6px;
        padding: 12px;
        margin-bottom: 8px;
    }
    .webhook-config-label {
        font-size: 12px;
        color: #6c757d;
        margin-bottom: 4px;
    }
    .webhook-config-value {
        font-family: 'Monaco', 'Consolas', monospace;
        font-size: 13px;
        color: #212529;
        word-break: break-all;
    }
    .webhook-copy-btn {
        float: right;
        padding: 2px 8px;
        font-size: 11px;
    }

    /* Status Summary Card */
    .status-summary-card {
        background: white;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 16px;
    }
    .status-item {
        display: flex;
        align-items: center;
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .status-item:last-child {
        border-bottom: none;
    }
    .status-icon {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        font-size: 12px;
    }
    .status-icon.success {
        background: #d4edda;
        color: #155724;
    }
    .status-icon.pending {
        background: #fff3cd;
        color: #856404;
    }
    .status-label {
        flex: 1;
        font-size: 14px;
        color: #495057;
    }
    .status-action {
        font-size: 12px;
    }
</style>
<div class="row">
   
    <div class="col-md-8" x-data="{ enableStep2: {{ getVendorSettings('facebook_app_id') ? 1 : 0 }}, enableStep3: {{ getVendorSettings('whatsapp_access_token') ? 1 : 0 }}, selectedMethod: 'none' }"
        x-cloak>

        <!-- Page Heading -->
        <h1 class="mb-4"> <?= __tr('WhatsApp Cloud API Setup') ?> </h1>

        <!-- Setup Progress Overview -->
        <div class="setup-wizard-container mb-4">
            <div class="setup-progress-header">
                @if ($isOnboardedViaEmbeddedSignup)
                    <div class="mb-2"><i class="fas fa-check-circle fa-2x"></i></div>
                    <h4 class="mb-0">{{ __tr('¡WhatsApp Conectado!') }}</h4>
                    <p class="mb-0 small opacity-75">{{ __tr('Tu cuenta está configurada y lista para usar') }}</p>
                @else
                    <h4 class="mb-2">{{ __tr('Configura tu WhatsApp API') }}</h4>
                    <p class="mb-0 small opacity-75">{{ __tr('Completa los pasos para conectar WhatsApp') }}</p>
                @endif
                <div class="setup-progress-bar">
                    <div class="setup-progress-fill" style="width: {{ $setupProgress }}%"></div>
                </div>
                <div class="setup-steps-indicator">
                    <div class="setup-step @isset($setupSteps['facebook'])completed @endisset">
                        <div class="setup-step-icon"><i class="fas fa-@isset($setupSteps['facebook'])check @else facebook@endisset" @endisset></i></div>
                        <span>{{ __tr('Facebook') }}</span>
                    </div>
                    <div class="setup-step @isset($setupSteps['webhook'])completed @endisset">
                        <div class="setup-step-icon"><i class="fas fa-@isset($setupSteps['webhook'])check @else link@endisset" @endisset></i></div>
                        <span>{{ __tr('Webhook') }}</span>
                    </div>
                    <div class="setup-step @isset($setupSteps['token'])completed @endisset">
                        <div class="setup-step-icon"><i class="fas fa-@isset($setupSteps['token'])check @else key@endisset" @endisset></i></div>
                        <span>{{ __tr('Token') }}</span>
                    </div>
                    <div class="setup-step @isset($setupSteps['business'])completed @endisset">
                        <div class="setup-step-icon"><i class="fas fa-@isset($setupSteps['business'])check @else phone@endisset" @endisset></i></div>
                        <span>{{ __tr('Cuenta') }}</span>
                    </div>
                </div>
            </div>
        </div>
        <!-- Setup Method Selection -->
        @if (!$isOnboardedViaEmbeddedSignup)
            <div class="setup-wizard-container mb-4">
                @if (getAppSettings('enable_embedded_signup') && !$embeddedSignupDoneAt && !getVendorSettings('facebook_app_id'))
                    <!-- Show both methods -->
                    <div class="setup-method-container">
                        <!-- Automatic Method -->
                        <div class="setup-method-card automatic"
                            @click="!$el.classList.contains('disabled') && (selectedMethod = 'automatic')"
                            :class="{ 'selected': selectedMethod === 'automatic', 'disabled': {{ $isOnboardedViaEmbeddedSignup ? 'true' : 'false' }} }">
                            <div class="setup-method-icon">
                                <i class="fab fa-facebook"></i>
                            </div>
                            <div class="setup-method-title">{{ __tr('Método Automático') }}</div>
                            <div class="setup-method-description">
                                {{ __tr('Conecta WhatsApp rápidamente usando tu cuenta de Facebook. Es la forma más fácil y rápida.') }}
                            </div>
                            <span class="setup-method-badge recommended">{{ __tr('Recomendado') }}</span>
                            <div class="mt-3" x-show="selectedMethod === 'automatic'">
                                <button type="button"
                                    style="background-color: #1877f2; border: 0; border-radius: 4px; color: #fff; cursor: pointer; font-family: Helvetica, Arial, sans-serif; "
                                    class="btn btn-lg" onclick="launchWhatsAppSignup()">
                                    <i class="fab fa-facebook"></i>
                                    <span class="text-white">{{ __tr('Conectar con Facebook') }}</span>
                                    <i class="fa fa-sign-in-alt ml-2"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Manual Method -->
                        <div class="setup-method-card manual"
                            @click="selectedMethod = 'manual'"
                            :class="{ 'selected': selectedMethod === 'manual' }">
                            <div class="setup-method-icon">
                                <i class="fas fa-cogs"></i>
                            </div>
                            <div class="setup-method-title">{{ __tr('Método Manual') }}</div>
                            <div class="setup-method-description">
                                {{ __tr('Configura WhatsApp manualmente con tus credenciales de Meta Developer. Requiere más pasos.') }}
                            </div>
                            <span class="setup-method-badge advanced">{{ __tr('Avanzado') }}</span>
                            <div class="mt-3" x-show="selectedMethod === 'manual'">
                                <button type="button" class="btn btn-outline-dark" @click="window.scrollTo({top: 500, behavior: 'smooth'})">
                                    <i class="fas fa-arrow-down mr-2"></i>
                                    {{ __tr('Ver instrucciones') }}
                                </button>
                            </div>
                        </div>
                    </div>
                @elseif (getAppSettings('enable_whatsapp_manual_signup') && !$embeddedSignupDoneAt)
                    <!-- Show only manual method -->
                    <div class="setup-method-container" style="grid-template-columns: 1fr;">
                        <div class="setup-method-card manual selected">
                            <div class="setup-method-icon">
                                <i class="fas fa-cogs"></i>
                            </div>
                            <div class="setup-method-title">{{ __tr('Configuración Manual') }}</div>
                            <div class="setup-method-description">
                                {{ __tr('Configura WhatsApp manualmente con tus credenciales de Meta Developer.') }}
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <div class="accordion" id="whatsAppSetupSettingsBlock" x-data="{isSetupInProcess:false,newWhatsAppBusinessAccountId:null}" x-cloak>
            <template x-if="isSetupInProcess">
                <div class="text-center">
                    <div class="lw-loading-block col-12 text-center p-6" x-data="{lwProgressText:''}">
                        <img src="{{ asset('imgs/processing.svg') }}" alt="{{ __tr('Connecting WhatsApp API ...') }}">
                        <h2 class="text-danger mt-4 mb-2">{{  __tr('Please wait while we connecting you to the WhatsApp Cloud API, Do not refresh or redirect.') }}</h2>
                        <pre class="p-2" x-cloak x-text="lwProgressText"></pre>
                    </div>
                </div>
            </template>
            <section x-show="!isSetupInProcess">
                @if ($isOnboardedViaEmbeddedSignup)
                    <div class="alert alert-success mb-4">
                        <i class="fas fa-check-circle fa-2x float-left mr-3"></i>
                        <strong>{{ __tr('¡Conectado con Éxito!') }}</strong>
                        <p class="mb-0 mt-2">
                            @if ($isWhatsAppBusinessMobileAppOnboarded)
                                {{ __tr('WhatsApp Business App conectado via Facebook el __date__', ['__date__' => formatDateTime($embeddedSignupDoneAt)]) }}
                            @else
                                {{ __tr('WhatsApp API conectado via Facebook el __date__', ['__date__' => formatDateTime($embeddedSignupDoneAt)]) }}
                            @endif
                        </p>
                    </div>
                @endif

                @if (getAppSettings('enable_whatsapp_manual_signup') && !$embeddedSignupDoneAt)
                    <!-- Manual Setup Section -->
                    <div class="setup-wizard-container mb-4" x-show="selectedMethod === 'manual' || selectedMethod === 'none' || {{ getAppSettings('enable_embedded_signup') ? 'false' : 'true' }}">
                        <div class="p-4">
                            <!-- Alert box for connection errors -->
                            <div id="whatsappConnectionAlert" class="alert alert-danger d-none" role="alert">
                                <h5 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> {{ __tr('Connection Error') }}</h5>
                                <hr>
                                <p class="mb-0" id="whatsappConnectionAlertMessage"></p>
                                <div class="mt-3">
                                    <strong>{{ __tr('Common solutions:') }}</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>{{ __tr('Verify your Facebook App ID is correct') }}</li>
                                        <li>{{ __tr('Verify your Facebook App Secret is correct') }}</li>
                                        <li>{{ __tr('Make sure WhatsApp API is configured in your Facebook app') }}</li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Simplified Webhook Configuration -->
                            <div class="webhook-config-card">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-link fa-2x text-primary mr-3"></i>
                                    <div>
                                        <h5 class="mb-0">{{ __tr('Paso 1: Configurar Webhook en Meta') }}</h5>
                                        <small class="text-muted">{{ __tr('Necesario para recibir mensajes') }}</small>
                                    </div>
                                    @if (getVendorSettings('webhook_verified_at'))
                                        <span class="ml-auto badge badge-success">{{ __tr('✓ Configurado') }}</span>
                                    @else
                                        <span class="ml-auto badge badge-warning">{{ __tr('Pendiente') }}</span>
                                    @endif
                                </div>

                                @php
                                    $currentVendorUid = getVendorUid();
                                    $webhookBaseUrl = getViaSharedUrl(route('vendor.whatsapp_webhook', ['vendorUid' => $currentVendorUid]));
                                    $webhookVerifyToken = sha1($currentVendorUid);
                                @endphp

                                <div class="webhook-config-item">
                                    <div class="webhook-config-label">{{ __tr('Webhook URL') }}</div>
                                    <div class="webhook-config-value">{{ $webhookBaseUrl }}</div>
                                    <button class="btn btn-sm btn-outline-primary webhook-copy-btn" onclick="copyToClipboard('webhookUrlDisplay')">
                                        <i class="fas fa-copy"></i> {{ __tr('Copiar') }}
                                    </button>
                                    <input type="hidden" id="webhookUrlDisplay" value="{{ $webhookBaseUrl }}">
                                </div>

                                <div class="webhook-config-item">
                                    <div class="webhook-config-label">{{ __tr('Verify Token') }}</div>
                                    <div class="webhook-config-value">{{ $webhookVerifyToken }}</div>
                                    <button class="btn btn-sm btn-outline-success webhook-copy-btn" onclick="copyToClipboard('webhookTokenDisplay')">
                                        <i class="fas fa-copy"></i> {{ __tr('Copiar') }}
                                    </button>
                                    <input type="hidden" id="webhookTokenDisplay" value="{{ $webhookVerifyToken }}">
                                </div>

                                <details class="mt-3">
                                    <summary class="cursor-pointer text-primary">
                                        <i class="fas fa-question-circle mr-1"></i>
                                        <strong>{{ __tr('¿Cómo configurar el webhook?') }}</strong>
                                    </summary>
                                    <div class="mt-3 pl-3 border-left border-info" style="font-size: 14px;">
                                        <ol class="mb-0">
                                            <li class="mb-1">{{ __tr('Ve a') }} <a href="https://developers.facebook.com/apps" target="_blank"><strong>developers.facebook.com/apps</strong></a></li>
                                            <li class="mb-1">{{ __tr('Selecciona tu App') }}</li>
                                            <li class="mb-1">{{ __tr('Haz clic en WhatsApp > Configuration > Webhooks') }}</li>
                                            <li class="mb-1">{{ __tr('Pega la URL y el Token de arriba') }}</li>
                                            <li class="mb-1">{{ __tr('Activa el campo "messages"') }}</li>
                                            <li>{{ __tr('Haz clic en "Verify and Save"') }}</li>
                                        </ol>
                                    </div>
                                </details>
                            </div>
                        </div>
                    </div>
                    <!-- /Manual Setup Section -->
                @endif

                <!-- Manual Setup: Facebook App Configuration -->
                @if (getAppSettings('enable_whatsapp_manual_signup') && !$embeddedSignupDoneAt)
                    <div class="setup-wizard-container mb-4" x-show="selectedMethod === 'manual' || selectedMethod === 'none' || {{ getAppSettings('enable_embedded_signup') ? 'false' : 'true' }}">
                        <div class="p-4">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fab fa-facebook fa-2x text-primary mr-3"></i>
                                <div>
                                    <h5 class="mb-0">{{ __tr('Paso 2: Configurar App de Facebook') }}</h5>
                                    <small class="text-muted">{{ __tr('Conecta tu aplicación de Meta') }}</small>
                                </div>
                            </div>

                            <fieldset class="lw-fieldset mb-3" @php  $isFacebookAppRequirement=$embeddedSignupDoneAt ?  getVendorSettings('facebook_app_id') : (getVendorSettings('facebook_app_id')); @endphp
                                x-data="{openForUpdate:false,fbAppIdExists:{{ $isFacebookAppRequirement  ? 1 : 0 }},isWebhookVerified: {{ getVendorSettings('webhook_verified_at') ? 1 : 0 }},isWebhookMessagesFieldVerified: {{ getVendorSettings('webhook_messages_field_verified_at') ? 1 : 0 }}}">
                                <legend data-toggle="collapse" data-target="#lwFacebookAppSettings" aria-expanded="true" aria-controls="lwFacebookAppSettings">{!! __tr('Facebook Developer Account & Facebook App')                 !!} 
                                    <small class="text-muted">{{ __tr('Click to expand/collapse') }}</small>
                                </legend>
                                <div class="collapse {{ $isFacebookAppRequirement ? '' : 'show' }}" id="lwFacebookAppSettings" data-parent="#whatsAppSetupSettingsBlock">
                                    <!-- whatsapp cloud api setup form -->
                                    <form id="lwWhatsAppFacebookAppForm" class="lw-ajax-form lw-form"
                                        name="whatsapp_setup_facebook_app_form" method="post"
                                        action="<?= route('vendor.settings.write.update') ?>">
                                        <input type="hidden" name="pageType" value="whatsapp_cloud_api_setup">
                                        <!-- set hidden input field with form type -->
                                        <input type="hidden" name="form_type" value="whatsapp_setup_facebook_app_form" />
                                        <a href="https://developers.facebook.com/docs/whatsapp/cloud-api/get-started#set-up-developer-assets"
                                            target="_blank" class="float-right">{!! __tr('Help & More Information') !!} 
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                        <p>  {!! __tr('To get started you should have __facebookApp__, you mostly need to select  Business as type of your app.', [ '__facebookApp__' => '<strong>' . __tr('Facebook App') . '</strong>',  ],
                                            ) !!}
                                            <div>
                                                <a target="_blank" href="https://developers.facebook.com/apps/"
                                                    class="btn btn-dark">{{
                                                    __tr('Create or Select Facebook App') }}
                                                    <i class="fas fa-external-link-alt"></i>
                                                </a>
                                            </div>
                                        </p>
                                        <p>
                                            {!! __tr('Once you have the Facebook app, add your App ID below, you will find it in App Settings > Basic') !!}
                                        </p>
                                        <div>
                                            <div x-show="!fbAppIdExists">
                                                <x-lw.input-field type="text" id="lwFacebookAppId"
                                                    data-form-group-class="col-md-12 col-lg-4" :label="__tr('Facebook App ID')"
                                                    name="facebook_app_id"
                                                    placeholder="{{ getVendorSettings('facebook_app_id') ? __tr('App ID exists, add new to update') : __tr('Your Facebook App ID') }}" >
                                                    @if (getVendorSettings('facebook_app_id'))
                                                        <x-slot name="prependText">
                                                            <i class="fa fa-check text-success"></i>
                                                        </x-slot>
                                                    @else
                                                        <x-slot name="prependText">
                                                            <i class="fa fa-times text-danger"></i>
                                                        </x-slot>
                                                    @endif
                                                </x-lw.input-field>
                                                <x-lw.input-field type="text" id="lwFacebookAppSecret"
                                                    data-form-group-class="col-md-12 col-lg-4"
                                                    :label="__tr('Facebook App Secret')"
                                                    placeholder="{{ getVendorSettings('facebook_app_secret') ? __tr('App Secret exists, add new to update') : __tr('Add your Facebook App Secret') }}"
                                                    name="facebook_app_secret">
                                                    @if (getVendorSettings('facebook_app_secret'))
                                                        <x-slot name="prependText">
                                                            <i class="fa fa-check text-success"></i>
                                                        </x-slot>
                                                    @else
                                                        <x-slot name="prependText">
                                                            <i class="fa fa-times text-danger"></i>
                                                        </x-slot>
                                                    @endif
                                                </x-lw.input-field>
                                                <div class="form-group mt-3 col">
                                                    <!-- Update Button -->
                                                    <button type="submit" class="btn btn-primary lw-btn-block-mobile">
                                                        <?= __tr('Save') ?>
                                                    </button>
                                                    <!-- /Update Button -->
                                                </div>
                                                <div class="text-orange my-4">
                                                    {{  __tr('Once you submit app id and app secret webhook will be created automatically') }}
                                                </div>
                                            </div>
                                            <button x-show="fbAppIdExists"
                                                @click.prevent="fbAppIdExists = !fbAppIdExists,openForUpdate=true" type="button"
                                                class="btn btn-warning">{{ __tr('Click Here to Update') }}</button>
                                        </div>
                                    </form>
                                    <!-- / whatsapp cloud api setup form -->
                                </div>
                                <div class="badge badge-success py-1 mt-2" x-show="fbAppIdExists"><i class="fa fa-2x fa-check-square"></i>
                                    <span class="lw-configured-badge">{{ __tr('Configured') }}</span>
                                </div>
                                <div class="badge badge-danger py-1 mt-2" x-show="!fbAppIdExists && !openForUpdate">
                                    <i class="fas fa-exclamation-circle fa-2x"></i> 
                                    <span class="lw-configured-badge">{{ __tr('Not Configured') }}</span>
                                </div>
                                <div x-show="isWebhookVerified">
                                    <div class="badge badge-success py-1 mt-2">
                                        <i class="fa fa-2x fa-check-square"></i> <span class="lw-configured-badge">{{ __tr('Webhook Configured') }}</span>
                                    </div>
                                    @if(!$embeddedSignupDoneAt)
                                    <a x-show="fbAppIdExists" href="{{ route('vendor.webhook.disconnect.write') }}" data-method="post" class="btn btn-danger btn-sm lw-ajax-link-action">{{  __tr('Disconnect Webhook') }}</a>
                                    @endif
                                </div>
                                <div x-show="!isWebhookVerified">
                                    <div class="badge badge-danger py-1 mt-2" >
                                        <i class="fas fa-exclamation-circle fa-2x"></i> <span class="lw-configured-badge">{{ __tr('Webhook Not Configured') }}</span>
                                    </div>
                                    @if(!$embeddedSignupDoneAt)
                                    <a x-show="fbAppIdExists" href="{{ route('vendor.webhook.connect.write') }}" data-method="post" class="btn btn-success btn-sm lw-ajax-link-action">{{  __tr('Connect Webhook') }}</a>
                                    @endif
                                </div>
                            </fieldset>
                        </div>
                    </div>
                @endif

                <!-- Step 3: WhatsApp Token Setup -->
                @if (getAppSettings('enable_whatsapp_manual_signup') && !$embeddedSignupDoneAt)
                    <div class="setup-wizard-container mb-4" x-show="selectedMethod === 'manual' || selectedMethod === 'none' || {{ getAppSettings('enable_embedded_signup') ? 'false' : 'true' }}">
                        <div class="p-4">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-key fa-2x text-warning mr-3"></i>
                                <div>
                                    <h5 class="mb-0">{{ __tr('Paso 3: Configurar Token de Acceso') }}</h5>
                                    <small class="text-muted">{{ __tr('Genera tu Access Token desde Meta') }}</small>
                                </div>
                                @if (getVendorSettings('whatsapp_access_token') and !getVendorSettings('whatsapp_access_token_expired'))
                                    <span class="ml-auto badge badge-success">{{ __tr('✓ Configurado') }}</span>
                                @elseif (getVendorSettings('whatsapp_access_token_expired'))
                                    <span class="ml-auto badge badge-danger">{{ __tr('⚠ Expirado') }}</span>
                                @else
                                    <span class="ml-auto badge badge-warning">{{ __tr('Pendiente') }}</span>
                                @endif
                            </div>

                            <div x-data="{openForUpdate:false,whatsAppSettings:{{ (getVendorSettings('whatsapp_access_token') and !getVendorSettings('whatsapp_access_token_expired')) ? 1 : 0 }}}">
                                <form x-show="!whatsAppSettings" id="lwWhatsAppSetupBusinessForm" class="lw-ajax-form lw-form" name="whatsapp_setup_business_form" method="post"
                                    action="<?= route('vendor.settings.write.update') ?>">
                                    <input type="hidden" name="pageType" value="whatsapp_cloud_api_setup">
                                    <input type="hidden" name="form_type" value="whatsapp_setup_business_form" />
                                    <div x-data="{newAccessToken:''}">

                                        @if (getVendorSettings('whatsapp_access_token_expired'))
                                            <div class="alert alert-warning border-warning mb-3">
                                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                                {{ __tr('Tu token ha expirado. Genera un nuevo token (preferiblemente permanente).') }}
                                            </div>
                                        @endif

                                        <div class="row">
                                            <div class="col-md-8">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">{{ __tr('Access Token') }} <i class="fas fa-info-circle text-muted" data-toggle="tooltip" title="{{ __tr('Token temporal (24h) o permanente. Se recomienda el permanente.') }}"></i></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">
                                                                @if(getVendorSettings('whatsapp_access_token') and !getVendorSettings('whatsapp_access_token_expired'))
                                                                    <i class="fa fa-check text-success"></i>
                                                                @else
                                                                    <i class="fa fa-times text-danger"></i>
                                                                @endif
                                                            </span>
                                                        </div>
                                                        <input type="text" class="form-control"
                                                            placeholder="{{ getVendorSettings('whatsapp_access_token') ? __tr('Token existe, ingresa uno nuevo para actualizar') : __tr('Tu Access Token') }}"
                                                            name="whatsapp_access_token" x-model="newAccessToken">
                                                        <div class="input-group-append">
                                                            <a target="_blank" x-bind:href="'https://developers.facebook.com/tools/debug/accesstoken/?access_token='+newAccessToken" x-bind:class="!newAccessToken ? 'disabled btn-light' : 'btn-light'" class="btn">
                                                                <i class="fas fa-external-link-alt"></i>
                                                            </a>
                                                        </div>
                                                    </div>
                                                    <small class="form-text text-muted">{{ __tr('Usa un token permanente para evitar problemas de expiración.') }}</small>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">{{ __tr('Business Account ID') }}</label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">
                                                                @if(getVendorSettings('whatsapp_business_account_id'))
                                                                    <i class="fa fa-check text-success"></i>
                                                                @else
                                                                    <i class="fa fa-times text-danger"></i>
                                                                @endif
                                                            </span>
                                                        </div>
                                                        <input type="text" class="form-control"
                                                            placeholder="{{ getVendorSettings('whatsapp_business_account_id') ? __tr('ID existe') : __tr('Tu Business Account ID') }}"
                                                            name="whatsapp_business_account_id" x-model="newWhatsAppBusinessAccountId">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mt-3">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save mr-2"></i>{{ __tr('Guardar') }}
                                            </button>
                                        </div>
                                    </div>
                                </form>
                                <button x-show="whatsAppSettings" @click.prevent="whatsAppSettings = !whatsAppSettings, openForUpdate = true" type="button" class="btn btn-warning">
                                    <i class="fas fa-edit mr-2"></i>{{ __tr('Actualizar credenciales') }}
                                </button>
                            </div>

                            <!-- Help Section -->
                            <details class="mt-3">
                                <summary class="cursor-pointer text-primary">
                                    <i class="fas fa-question-circle mr-1"></i>
                                    <strong>{{ __tr('¿Cómo obtener el Access Token?') }}</strong>
                                </summary>
                                <div class="mt-3 pl-3 border-left border-warning" style="font-size: 14px;">
                                    <ol class="mb-0">
                                        <li class="mb-1">{{ __tr('Ve a') }} <a href="https://developers.facebook.com/apps" target="_blank">
                                            <strong>developers.facebook.com/apps</strong></a></li>
                                        <li class="mb-1">{{ __tr('Selecciona tu App > WhatsApp > API Setup') }}</li>
                                        <li class="mb-1">{{ __tr('Haz clic en "Generate Token"') }}</li>
                                        <li class="mb-1">{{ __tr('Selecciona el WhatsApp Business Account') }}</li>
                                        <li>{{ __tr('Copia el token generado (recomendado: token permanente)') }}</li>
                                    </ol>
                                </div>
                            </details>
                        </div>
                    </div>
                @endif

                <!-- Original WhatsApp Integration Setup (keep for backwards compatibility) -->
                @if (getAppSettings('enable_whatsapp_manual_signup') && !$embeddedSignupDoneAt)
                    <div x-show="false" style="display: none !important;">
                        <fieldset class="lw-fieldset my-4"
                            x-data="{openForUpdate:false,whatsAppSettings:{{ (getVendorSettings('whatsapp_access_token') and !getVendorSettings('whatsapp_access_token_expired')) ? 1 : 0 }},lwWhatsAppHelpBlockOpened:false}">
                            <legend data-toggle="collapse" data-target="#lwWhatsAppSettingsBlock" aria-expanded="false"
                                aria-controls="lwWhatsAppSettingsBlock">{!! __tr('WhatsApp Integration Setup') !!} 
                                <small  class="text-muted">{{ __tr('Click to expand/collapse') }}</small>
                            </legend>
                            <div class="collapse" :class="(!enableStep2) ? 'lw-disabled-block-content' : ''"
                                id="lwWhatsAppSettingsBlock" data-parent="#whatsAppSetupSettingsBlock">
                                <div class="border-danger rounded">
                                    {{  __tr('You should have whatsapp_business_management and whatsapp_business_messaging permission') }}
                                </div>
                                <div class="col-12 mb-4">
                                    <button class="btn btn-dark btn-sm" type="button" @click="lwWhatsAppHelpBlockOpened = !lwWhatsAppHelpBlockOpened">{{  __tr('Quick Help') }}</button>
                                </div>
                                <div x-show="lwWhatsAppHelpBlockOpened" >
                                    <p>{{ __tr('Once you created your app you now need to choose WhatsApp from list click on the setup as shown in the below screenshot') }}
                                        <div class="col-12 col-md-3 col-xl-2">
                                            <img class="img-fluid" src="https://i.imgur.com/aeDwghR.png"
                                                alt="{{ __tr('WhatsApp Integration') }}">
                                        </div>
                                    </p>
                                    <p>
                                        {{ __tr('You may need to select or setup Meta Business Account, once done go to API setup from sidebar under the WhatsApp menu item as shown in the below screenshot') }}
                                        <div class="col-12 col-md-3 col-xl-2">
                                            <img class="img-fluid" src="https://i.imgur.com/G4fMiT9.png"
                                                alt="{{ __tr('WhatsApp API Setup') }}">
                                        </div>
                                    </p>
                                </div>
                                <div>
                                    <!-- whatsapp cloud api setup form -->
                                    <form x-show="!whatsAppSettings" id="lwWhatsAppSetupBusinessForm"
                                        class="lw-ajax-form lw-form" name="whatsapp_setup_business_form" method="post"
                                        action="<?= route('vendor.settings.write.update') ?>">
                                        <input type="hidden" name="pageType" value="whatsapp_cloud_api_setup">
                                        <!-- set hidden input field with form type -->
                                        <input type="hidden" name="form_type" value="whatsapp_setup_business_form" />
                                        <div x-data="{newAccessToken:''}">
                                            <div class="float-right">
                                                <a target="_blank"
                                                    href="https://developers.facebook.com/docs/whatsapp/business-management-api/get-started#1--acquire-an-access-token-using-a-system-user-or-facebook-login"
                                                    class="">{!! __tr('Help & More Information') !!} <i
                                                        class="fas fa-external-link-alt"></i></a> | <a target="_blank"
                                                    href="https://www.cloudperitus.com/blog/whatsapp-cloud-api-integration-generating-permanent-access-token"
                                                    class="">{!! __tr('External Help') !!} <i
                                                        class="fas fa-external-link-alt"></i></a>
                                            </div>
                                            {{-- Access Token --}}
                                            @if (getVendorSettings('whatsapp_access_token_expired'))
                                                <div class="alert alert-white border-danger text-danger my-3">
                                                    {{ __tr('Your token seems to be expired, Generate new token, prefer creating
                                                    permanent token') }}
                                                </div>
                                            @endif
                                            <x-lw.input-field
                                                placeholder="{{ getVendorSettings('whatsapp_access_token') ? __tr('Token exists, add new to update') : __tr('Your Access Token') }}"
                                                type="text" id="lwAccessToken" data-form-group-class="col-md-12 col-lg-8"
                                                :label="__tr('Access Token')" name="whatsapp_access_token" 
                                                x-model="newAccessToken" :helpText="__tr('You can either use Temporary access token or Permanent Access token, as the Temporary token expires in 24 hours its strongly recommended that you should create Permanent token.',)" >
                                                @if(getVendorSettings('whatsapp_access_token') and !getVendorSettings('whatsapp_access_token_expired'))
                                                    <x-slot name="prependText">
                                                        <i class="fa fa-check text-success"></i>
                                                    </x-slot>
                                                @else
                                                    <x-slot name="prependText">
                                                        <i class="fa fa-times text-danger"></i>
                                                    </x-slot>
                                                @endif
                                                <x-slot name="append">
                                                    <a target="_blank" x-bind:href="'https://developers.facebook.com/tools/debug/accesstoken/?access_token='+newAccessToken" x-bind:class="!newAccessToken ? 'disabled' : ''" class="btn btn-light">{{  __tr('Debug Token') }} <i class="fas fa-external-link-alt"></i></a>
                                                </x-slot>
                                            </x-lw.input-field>
                                            {{-- /Access Token ID --}}
                                        </div>
                                        <div class="col-md-12 col-lg-4">
                                            {{-- WhatsApp Business Account ID --}}
                                            <x-lw.input-field
                                                placeholder="{{ getVendorSettings('whatsapp_business_account_id') ? __tr('ID exists, add new to update') : __tr('Your Business Account ID') }}"
                                                type="text" id="lwBusinessAccountId" data-form-group-class=""
                                                :label="__tr('WhatsApp Business Account ID')"
                                                name="whatsapp_business_account_id" x-model="newWhatsAppBusinessAccountId" >
                                                @if(getVendorSettings('whatsapp_business_account_id'))
                                                    <x-slot name="prependText">
                                                        <i class="fa fa-check text-success"></i>
                                                    </x-slot>
                                                @else
                                                    <x-slot name="prependText">
                                                        <i class="fa fa-times text-danger"></i>
                                                    </x-slot>
                                                @endif
                                            </x-lw.input-field>
                                            {{-- /WhatsApp Business Account ID --}}
                                        </div>
                                        <div class="form-group mt-3 col">
                                            <!-- Update Button -->
                                            <button type="submit" class="btn btn-primary lw-btn-block-mobile">
                                                <?= __tr('Save') ?>
                                            </button>
                                            <!-- /Update Button -->
                                        </div>
                                    </form>
                                    <button x-show="whatsAppSettings" @click.prevent="whatsAppSettings = !whatsAppSettings, openForUpdate = true" type="button" class="btn btn-warning">{{ __tr('Click here to Update') }}</button>
                                </div>
                            </div>
                            <div class="badge badge-success py-1 mt-2" x-show="whatsAppSettings"><i
                                    class="fa fa-2x fa-check-square"></i> <span class="lw-configured-badge">{{ __tr('Configured') }}</span></div>
                            <div class="badge badge-danger py-1 mt-2" x-show="!whatsAppSettings && !openForUpdate">
                                <i  class="fas fa-exclamation-circle fa-2x"></i> <span class="lw-configured-badge">{{ __tr('Not Configured') }}</span>
                            </div>
                        </fieldset>
                    </div>
                    
                @endif

                <!-- WhatsApp Token Info -->
                @if (getVendorSettings('whatsapp_token_info_data'))
                    <fieldset>
                        <legend>{{  __tr('Access Token Information') }}</legend>
                        @if (isDemo() and isDemoVendorAccount())
                            <div class="alert alert-dark">
                                {{ __tr('Information Hidden for Demo Account') }}
                            </div>
                        @else
                        <dl>
                            <dt>{{  __tr('Permission scopes') }}</dt>
                            <dd>{{ implode(', ', getVendorSettings('whatsapp_token_info_data', 'scopes')) }}</dd>
                            <dt>{{  __tr('Issued at') }}</dt>
                            <dd>{{ getVendorSettings('whatsapp_token_info_data', 'issued_at') ? formatDateTime(getVendorSettings('whatsapp_token_info_data', 'issued_at')) : __tr('N/A') }}</dd>
                            <dt>{{  __tr('Expiry at') }}</dt>
                            @if (getVendorSettings('whatsapp_token_info_data', 'expires_at'))
                                <dd>{{ formatDateTime(getVendorSettings('whatsapp_token_info_data', 'expires_at')) }} 
                                    <small class="text-muted">({{ formatDiffForHumans(getVendorSettings('whatsapp_token_info_data', 'expires_at'), 5) }})</small>
                                    @if(\Carbon\Carbon::parse(getVendorSettings('whatsapp_token_info_data', 'expires_at')) < now())
                                        <small class="text-danger"> - {{  __tr('Expired') }}</small>
                                    @endif
                                </dd>
                            @else
                                <dd>{{ __tr('N/A') }}</dd>
                            @endif
                            <dd>
                                <hr>
                                <a target="_blank" href="https://developers.facebook.com/tools/debug/accesstoken/?access_token={{ getVendorSettings('whatsapp_access_token') }}" class="btn btn-light btn-sm">{{  __tr('Debug Token') }} <i class="fas fa-external-link-alt"></i></a>
                            </dd>
                        </dl>
                        @endif
                    </fieldset>
                @endif
                @if (getVendorSettings('whatsapp_business_account_id'))
                    <fieldset>
                        <legend>{{  __tr('Default Phone Number') }}</legend>
                        <div :class="(newWhatsAppBusinessAccountId) ? 'lw-disabled-block-content' : ''" class="col-md-12 col-lg-4">
                            <form id="lwWhatsAppSetupBusinessForm" class="lw-ajax-form lw-form" name="whatsapp_setup_business_form" method="post"
                                    action="<?= route('vendor.settings.write.update') ?>">
                                <input type="hidden" name="pageType" value="whatsapp_cloud_api_setup">
                                <input type="hidden" name="whatsapp_access_token" value="">
                                {{-- From Phone Number ID --}}
                                <x-lw.input-field type="selectize" data-form-group-class="" name="current_phone_number_id" :label="__tr('Select Default Phone Number')" data-selected="{{ getVendorSettings('current_phone_number_id') }}">
                                    <x-slot name="selectOptions">
                                        @if(!empty(getVendorSettings('whatsapp_phone_numbers')))
                                            @foreach (getVendorSettings('whatsapp_phone_numbers') as $whatsappPhoneNumber)
                                                <option value="{{ $whatsappPhoneNumber['id'] }}">{{ $whatsappPhoneNumber['display_phone_number'] }}</option>
                                            @endforeach
                                        @elseif(getVendorSettings('current_phone_number_id'))
                                            <option value="{{ getVendorSettings('current_phone_number_id') }}">{{ getVendorSettings('current_phone_number_number') }}</option>
                                        @endif
                                    </x-slot>
                                </x-lw.input-field>
                                {{-- /From Phone Number ID --}}
                                <div class="form-group mt-3">
                                    <!-- Update Button -->
                                    <button type="submit" class="btn btn-primary lw-btn-block-mobile">
                                        <?= __tr('Save') ?>
                                    </button>
                                    <!-- /Update Button -->
                                </div>
                            </form>
                        </div>
                    </fieldset>
                @endif
                <fieldset class="lw-fieldset mb-3"
                    x-data="{openForUpdate:false,testContactExists: {{ getVendorSettings('test_recipient_contact') ? 1 : 0 }}}">
                    <legend data-toggle="collapse" data-target="#lwWhatsAppTestContactBlock" aria-expanded="false"
                        aria-controls="lwWhatsAppTestContactBlock">{!! __tr('Test Contact for Campaign') !!} <small
                            class="text-muted">{{ __tr('Click to expand/collapse') }}</small>
                    </legend>
                    <div class="collapse" :class="(!enableStep3) ? 'lw-disabled-block-content' : ''" id="lwWhatsAppTestContactBlock" data-parent="#whatsAppSetupSettingsBlock">
                        <!-- whatsapp cloud api setup form -->
                        <form id="lwWhatsAppTestContact" class="lw-ajax-form lw-form" name="whatsapp_setup_test_contact"
                            method="post" action="<?= route('vendor.settings.write.update') ?>">
                            <input type="hidden" name="pageType" value="whatsapp_cloud_api_setup">
                            <!-- set hidden input field with form type -->
                            <input type="hidden" name="form_type" value="whatsapp_setup_test_contact" />
                            <div class="row">
                                <div class="col-md-12 col-lg-6">
                                    <x-lw.input-field type="number" data-form-group-class=""  name="test_recipient_contact" :label="__tr('Test Contact Number')"
                                        value="{{ $configurationData['testContact'] ?? '' }}" :helpText="__tr('WhatsApp number to test, It should be with country code without 0 or +')"  />
                                </div>
                            </div>
                            <div class="form-group mt-3 col p-0">
                                <!-- Update Button -->
                                <button type="submit" class="btn btn-primary lw-btn-block-mobile">
                                    <?= __tr('Save') ?>
                                </button>
                                <!-- /Update Button -->
                            </div>
                        </form>
                    </div>
                    <div class="badge badge-success py-1 mt-2" x-show="testContactExists">
                        <i class="fa fa-2x fa-check-square"></i> 
                        <span class="lw-configured-badge">{{ __tr('Configured') }}</span>
                    </div>
                    <div class="badge badge-danger py-1 mt-2" x-show="!testContactExists">
                        <i class="fas fa-exclamation-circle fa-2x"></i> 
                        <span class="lw-configured-badge">{{ __tr('Not Configured') }}</span>
                    </div>
                </fieldset>
                <div class="alert mb-3" :class="(!enableStep3) ? 'lw-disabled-block-content' : ''">
                    <legend>{!! __tr('It\'s ready') !!}</legend>
                    <div>
                        {{ __tr('In order to send template message you should have created and approved templates for WhatsApp Business.') }}
                        <div class="my-3">
                            <a class="lw-btn btn btn-light" href="{{ route('vendor.whatsapp_service.templates.read.list_view') }}">
                                {{ __tr('Manage Templates') }}</a>
                            <a class="lw-btn btn btn-light" href="{{ route('vendor.contact.read.list_view') }}">
                                {{ __tr('Manage Contacts') }}</a>
                            <a class="lw-btn btn btn-default" href="{{ route('vendor.campaign.new.view') }}">{{ __tr('Create New Campaign') }}</a>
                            <a data-confirm="#lwDisconnectAccount-template" href="{{ route('vendor.account.disconnect.write') }}" data-method="post" class="btn btn-danger lw-ajax-link-action">{{  __tr('Disconnect Account') }}</a>
                            <script type="text/template" id="lwDisconnectAccount-template">
                                <h2>{{ __tr('Are You Sure!') }}</h2>
                                <p>{{ __tr('Do you want to disconnect WhatsApp, you won\'t be able to send and receive messages') }}</p>
                            </script>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
    <div class="col-md-4">
        <!-- Simplified Status Sidebar -->
        <div x-data="initializedWhatsAppData" class="sticky-top" style="top: 20px;">
            <!-- Status Summary Card -->
            <div class="status-summary-card">
                <h5 class="mb-3"><i class="fab fa-whatsapp text-success mr-2"></i>{{ __tr('Estado de Conexión') }}</h5>
                <div class="status-item">
                    <div class="status-icon @if (getVendorSettings('facebook_app_id'))success @else pending @endif">
                        <i class="fas fa-@if (getVendorSettings('facebook_app_id'))check @else times @endif"></i>
                    </div>
                    <div class="status-label">
                        {{ __tr('Facebook App') }}
                        <div class="small text-muted">@if (getVendorSettings('facebook_app_id')){{ __tr('Conectado') }}@else {{ __tr('Pendiente') }}@endif</div>
                    </div>
                </div>

                <div class="status-item">
                    <div class="status-icon @if (getVendorSettings('webhook_verified_at'))success @else pending @endif">
                        <i class="fas fa-@if (getVendorSettings('webhook_verified_at'))check @else times @endif"></i>
                    </div>
                    <div class="status-label">
                        {{ __tr('Webhook') }}
                        <div class="small text-muted">@if (getVendorSettings('webhook_verified_at')){{ __tr('Configurado') }}@else {{ __tr('Pendiente') }}@endif</div>
                    </div>
                </div>

                <div class="status-item">
                    <div class="status-icon @if (getVendorSettings('whatsapp_access_token'))success @else pending @endif">
                        <i class="fas fa-@if (getVendorSettings('whatsapp_access_token'))check @else times @endif"></i>
                    </div>
                    <div class="status-label">
                        {{ __tr('Access Token') }}
                        <div class="small text-muted">@if (getVendorSettings('whatsapp_access_token')){{ __tr('Configurado') }}@else {{ __tr('Pendiente') }}@endif</div>
                    </div>
                </div>

                <div class="status-item">
                    <div class="status-icon @if (getVendorSettings('whatsapp_business_account_id'))success @else pending @endif">
                        <i class="fas fa-@if (getVendorSettings('whatsapp_business_account_id'))check @else times @endif"></i>
                    </div>
                    <div class="status-label">
                        {{ __tr('Business Account') }}
                        <div class="small text-muted">@if (getVendorSettings('whatsapp_business_account_id')){{ __tr('Conectado') }}@else {{ __tr('Pendiente') }}@endif</div>
                    </div>
                </div>
            </div>

            <!-- Phone Numbers Card (Simplified) -->
            @if (!isDemo() or !isDemoVendorAccount())
            <div class="status-summary-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="fas fa-phone text-primary mr-2"></i>{{ __tr('Números Teléfonicos') }}</h5>
                    <a href="{{ route('vendor.whatsapp.sync_phone_numbers') }}" class="btn btn-sm btn-outline-primary lw-ajax-link-action {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}" data-method="post" title="{{ __tr('Actualizar') }}">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                </div>

                <template x-for="whatsAppPhoneNumber in whatsAppPhoneNumbers">
                    <div class="border rounded p-2 mb-2" style="background: #f8f9fa;">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="font-weight-bold" x-text="whatsAppPhoneNumber.display_phone_number"></div>
                                <div class="small text-muted" x-text="whatsAppPhoneNumber.verified_name"></div>
                            </div>
                            <span class="badge" x-bind:class="whatsAppPhoneNumber.quality_rating === 'GREEN' ? 'badge-success' : (whatsAppPhoneNumber.quality_rating === 'YELLOW' ? 'badge-warning' : 'badge-danger')" x-text="phoneNumbersQualityRatings[whatsAppPhoneNumber.quality_rating]"></span>
                        </div>
                        <div class="mt-2 small">
                            <a target="_blank" href="https://business.facebook.com/wa/manage/phone-numbers/?waba_id={{ getVendorSettings('whatsapp_business_account_id') }}" class="text-primary {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}">
                                <i class="fas fa-external-link-alt"></i> {{ __tr('Administrar') }}
                            </a>
                        </div>
                    </div>
                </template>

                <template x-if="!whatsAppPhoneNumbers || whatsAppPhoneNumbers.length === 0">
                    <div class="text-center text-muted py-3">
                        <i class="fas fa-phone-slash fa-2x mb-2"></i>
                        <div>{{ __tr('No hay números configurados') }}</div>
                    </div>
                </template>
            </div>
            @endif

            <!-- Quick Actions -->
            <div class="status-summary-card">
                <h5 class="mb-3"><i class="fas fa-bolt text-warning mr-2"></i>{{ __tr('Acciones Rápidas') }}</h5>
                <div class="d-grid gap-2">
                    <a href="{{ route('vendor.whatsapp_service.templates.read.list_view') }}" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-file-alt mr-1"></i> {{ __tr('Gestionar Plantillas') }}
                    </a>
                    <a href="{{ route('vendor.contact.read.list_view') }}" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-users mr-1"></i> {{ __tr('Gestionar Contactos') }}
                    </a>
                    @if(!$isOnboardedViaEmbeddedSignup)
                    <a target="_blank" href="https://business.facebook.com/latest/whatsapp_manager/overview/?nav_ref=whatsapp_manager&asset_id={{ getVendorSettings('whatsapp_business_account_id') }}" class="btn btn-outline-dark btn-sm {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}">
                        <i class="fas fa-external-link-alt mr-1"></i> {{ __tr('WhatsApp Manager') }}
                    </a>
                    @endif
                </div>
            </div>

            <!-- Detailed Info (Collapsible) -->
            <details class="status-summary-card">
                <summary class="cursor-pointer text-primary">
                    <strong><i class="fas fa-info-circle mr-1"></i>{{ __tr('Información Detallada') }}</strong>
                </summary>
                <div class="mt-3">
                    <fieldset x-data="initializedWhatsAppData">
                        @if (isDemo() and isDemoVendorAccount())
                        <div class="alert alert-dark small">
                            {{ __tr('Information Hidden for Demo Account') }}
                        </div>
                        @else
                        <div class="mb-3">
                            <small class="text-muted">{{ __tr('WhatsApp Business ID') }}</small>
                            <div class="font-weight-bold" x-text="healthStatusData?.whatsapp_business_account_id"></div>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted">{{ __tr('Estado de Salud') }}</small>
                            <div class="font-weight-bold" x-text="healthStatusData?.health_data?.health_status.can_send_message"></div>
                        </div>

                        <template x-for="healthEntity in healthStatusData?.health_data?.health_status.entities">
                            <div class="border-top pt-2 mt-2">
                                <div class="small text-muted"><span x-text="healthEntity.entity_type"></span></div>
                                <template x-if="healthEntity.errors && healthEntity.errors.length > 0">
                                    <div class="alert alert-warning small p-2 mt-1">
                                        <template x-for="errorItem in healthEntity.errors">
                                            <div class="text-danger" x-text="errorItem.error_description"></div>
                                            <div class="text-success small" x-text="errorItem.possible_solution"></div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <a href="{{ route('vendor.whatsapp.health.status') }}" class="btn btn-sm btn-outline-primary lw-ajax-link-action {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}" data-method="post">
                            <i class="fas fa-sync-alt mr-1"></i> {{ __tr('Actualizar Estado') }}
                        </a>
                        @endif
                    </fieldset>
                </div>
            </details>
        </div>
    </div>

    <!-- Original Sidebar (Hidden for compatibility) -->
    <div style="display: none !important;">
        <fieldset x-data="initializedWhatsAppData">
            <legend>{{ __tr('WhatsApp Business Info') }}</legend>
                @if (isDemo() and isDemoVendorAccount())
                    <div class="alert alert-dark">
                        {{ __tr('Information Hidden for Demo Account') }}
                    </div>
                @else
                    <div>
                        <fieldset>
                            <legend>{{  __tr('Phone Numbers') }}</legend>
                            <div class="card shadow-none border-0">
                                <template x-for="whatsAppPhoneNumber in whatsAppPhoneNumbers">
                                    <div class="card-header">
                                        <dl>
                                            <dt>{{ __tr('Phone Number ID') }}</dt>
                                            <dd x-text="whatsAppPhoneNumber.id"></dd>
                                            <dt>{{ __tr('Verified Name') }}</dt>
                                            <dd x-text="whatsAppPhoneNumber.verified_name"></dd>
                                        {{--    <dt>{{ __tr('Code Verification Status') }}</dt>
                                            <dd x-text="whatsAppPhoneNumber.code_verification_status"></dd> --}}
                                            <dt>{{ __tr('Display Phone Number') }}</dt>
                                            <dd x-text="whatsAppPhoneNumber.display_phone_number"></dd>
                                            <dt>{{ __tr('Quality Rating') }} <a class="btn btn-sm btn-link" href="https://www.facebook.com/business/help/896873687365001" target="_blank" rel="noopener noreferrer"><i class="fa fa-external-link-alt"></i></a></dt>
                                            <dd x-bind:class="'text-' + whatsAppPhoneNumber.quality_rating.toLowerCase()" x-text="phoneNumbersQualityRatings[whatsAppPhoneNumber.quality_rating]"></dd>
                                            <dt x-show="whatsAppPhoneNumber?.name_status">{{ __tr('Name Status') }}</dt>
                                            <dd x-show="whatsAppPhoneNumber?.name_status" x-text="whatsAppPhoneNumber?.name_status"></dd>
                                            <dt x-show="whatsAppPhoneNumber?.new_name_status">{{ __tr('New Name Status') }}</dt>
                                            <dd x-show="whatsAppPhoneNumber?.new_name_status" x-text="whatsAppPhoneNumber?.new_name_status"></dd>
                                            @if (!$isWhatsAppBusinessMobileAppOnboarded)
                                            <dd>
                                                <a data-pre-callback="appFuncs.clearContainer" title="{{  __tr('Update Display Name') }}" class="lw-btn btn btn-sm btn-outline-default lw-ajax-link-action" data-response-template="#lwDisplayNameUpdateBody" x-bind:href="__Utils.apiURL('{{ route('vendor.whatsapp.display_name.read', [ 'phoneNUmberId']) }}', {'phoneNUmberId': whatsAppPhoneNumber.id})"  data-toggle="modal" data-target="#lwDisplayNameUpdate"><i class="fa fa-edit"></i> {{  __tr('Update Display Name') }}</a>
                                                <a data-pre-callback="appFuncs.clearContainer" title="{{  __tr('Update Business Profile') }}" class="lw-btn btn btn-sm btn-outline-default lw-ajax-link-action" data-response-template="#lwBusinessProfileUpdateBody" x-bind:href="__Utils.apiURL('{{ route('vendor.whatsapp.business_profile.read', [ 'phoneNUmberId']) }}', {'phoneNUmberId': whatsAppPhoneNumber.id})"  data-toggle="modal" data-target="#lwBusinessProfileUpdate"><i class="fa fa-edit"></i> {{  __tr('Update Business Profile') }}</a>
                                                <a data-pre-callback="appFuncs.clearContainer" data-response-template="#lwTwoSepVerificationCodeBody" x-bind:href="__Utils.apiURL('{{ route('vendor.whatsapp.business_profile.read', [ 'phoneNUmberId']) }}', {'phoneNUmberId': whatsAppPhoneNumber.id})"  title="{{  __tr('Two-Step Verification Code') }}" class="lw-btn btn btn-sm btn-outline-default lw-ajax-link-action" data-toggle="modal" data-target="#lwTwoSepVerificationCode"><i class="fa fa-edit"></i> {{  __tr('Update Two-Step Verification Code') }}</a>
                                            </dd>
                                            @endif
                                        </dl>
                                    </div>
                                </template>
                            </div>
                            <div class="mt-4">
                                <a href="{{ route('vendor.whatsapp.sync_phone_numbers') }}" class="btn btn-primary btn-sm lw-ajax-link-action {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}"
                                data-method="post">{{ __tr('Re-sync Phone Numbers') }}</a>
                                @if (!$isWhatsAppBusinessMobileAppOnboarded)
                                    <a target="_blank" href="https://business.facebook.com/wa/manage/phone-numbers/?waba_id={{ getVendorSettings('whatsapp_business_account_id') }}"
                                    class="btn btn-dark btn-sm {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}" data-method="post">{{ __tr('Manage Phone Numbers') }} <i class="fas fa-external-link-alt"></i></a>
                                    <a target="_blank" href="https://business.facebook.com/latest/whatsapp_manager/overview/?nav_ref=whatsapp_manager&asset_id={{ getVendorSettings('whatsapp_business_account_id') }}"
                                    class="btn btn-dark btn-sm {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}" data-method="post">{{ __tr('WhatsApp Manager') }} <i class="fas fa-external-link-alt"></i></a>
                                @endif
                                <a target="_blank" href="https://business.facebook.com/billing_hub/accounts/details?asset_id={{ getVendorSettings('whatsapp_business_account_id') }}&account_type=whatsapp-business-account"
                                class="btn btn-dark btn-sm {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}" data-method="post">{{ __tr('Manage Payments') }} <i class="fas fa-external-link-alt"></i></a>
                            </div>  
                        </fieldset>
                        <fieldset>
                            <legend>{{  __tr('Overall Health') }}</legend>
                            <dl>
                                <dt>{{ __tr('WhatsApp Business ID') }}</dt>
                                <dd x-text="healthStatusData?.whatsapp_business_account_id"></dd>
                                <dt>{{ __tr('Status as at') }}</dt>
                                <dd x-text="healthStatusData?.health_status_updated_at_formatted"></dd>
                                <dt>{{ __tr('Overall Health') }}</dt>
                                <dd x-text="healthStatusData?.health_data?.health_status.can_send_message"></dd>
                            </dl>
                        </fieldset>
                        <template x-for="healthEntity in healthStatusData?.health_data?.health_status.entities">
                            <fieldset>
                                <legend> <span x-text="healthEntity.entity_type"></span>
                                    @if ($embeddedSignupDoneAt)
                                        <template x-if="healthEntity.entity_type != 'APP'"> - 
                                            <span x-text="healthEntity.id"></span> 
                                        </template> 
                                    @else 
                                        - <span x-text="healthEntity.id"></span> 
                                    @endif 
                                </legend>
                                <dl>
                                    <dt>{{ __tr('Can Send Message') }}</dt>
                                    <dd x-text="healthEntity.can_send_message"></dd>
                                    <template x-if="healthEntity.additional_info ?? ''">
                                        <div class="alert alert-dark">
                                            <strong>{{ __tr('Additional Info from Meta') }}</strong>
                                            <p x-text="healthEntity.additional_info ?? ''"></p>
                                        </div>
                                    </template>
                                    <template x-for="errorItem in healthEntity.errors">
                                        <dl>
                                            <dt>{{ __tr('Error Description') }}</dt>
                                            <dd class="text-danger"
                                                x-text="' (' + errorItem.error_code + ') ' + errorItem.error_description">
                                            </dd>
                                            <dt>{{ __tr('Possible Solution') }}</dt>
                                            <dd class="text-success" x-text="errorItem.possible_solution"></dd>
                                        </dl>
                                    </template>
                                    @if (!$isOnboardedViaEmbeddedSignup)
                                        <template x-if="healthEntity.entity_type == 'BUSINESS'"> 
                                            <div>
                                                <a target="_blank" :href="'https://business.facebook.com/latest/settings/security_center/?business_id=' + healthEntity.id"
                                                    class="btn btn-success btn-sm {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}" data-method="post">{{ __tr('Business Verification') }} 
                                                    <i class="fas fa-external-link-alt"></i>
                                                </a> 
                                            </div> 
                                        </template>
                                    @endif
                                    @if (!$isOnboardedViaEmbeddedSignup)
                                        <template x-if="healthEntity.entity_type == 'APP'">
                                            <a target="_blank" :href="'https://developers.facebook.com/apps/'+healthEntity.id+'/whatsapp-business/wa-dev-console'"
                                            class="btn btn-dark btn-sm {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}" data-method="post">{{ __tr('Go to WhatsApp FB App') }} <i class="fas fa-external-link-alt"></i></a>
                                        </template>
                                    @endif
                                </dl>
                            </fieldset>
                        </template>
                            
                            <a href="{{ route('vendor.whatsapp.health.status') }}" class="btn btn-primary mt-4 btn-sm lw-ajax-link-action {{ !getVendorSettings('whatsapp_access_token') ? 'disabled' : '' }}"
                                data-method="post">{{ __tr('Refresh Status') }}
                            </a>
                    
                    </div>
                @endif
        </fieldset>
    </div>
</div>







@if(getAppSettings('enable_embedded_signup'))
    <script>
        (function() {
                'use strict';
                window.fbAsyncInit = function() {
                    FB.init({
                    appId            : '{{ getAppSettings('embedded_signup_app_id') }}',
                    autoLogAppEvents : true,
                    xfbml:    true, // parse social plugins on this page
                    version          : 'v23.0'
                    });
                };
        })();
    </script>
    <script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js"></script>
    <script>
        (function() {
        'use strict';
            // Facebook Login with JavaScript SDK
            window.launchWhatsAppSignup = function() {
                __DataRequest.updateModels({isSetupInProcess:true});
                // Conversion tracking code
                // fbq && fbq('trackCustom', 'WhatsAppOnboardingStart', {appId: 'your-facebook-app-id', feature: 'whatsapp_embedded_signup'});
                var tempAccessCode = '',
                    phoneNumberId = '',
                    waBaId = '',
                    isAppOnboarding = false;
                    // Launch Facebook login
                    FB.login(function (response) {
                    if (response.authResponse) {
                        //Use this token to call the debug_token API and get the shared WABA's ID
                        // const accessToken = response.authResponse.accessToken;
                        tempAccessCode = response.authResponse.code;
                        if(tempAccessCode) {
                            __DataRequest.post('{{ route('vendor.whatsapp_setup.embedded_signup.write') }}', {
                                'request_code' : tempAccessCode,
                                'waba_id' : waBaId,
                                'phone_number_id' : phoneNumberId,
                                'is_app_onboarding' : isAppOnboarding
                            }, function() {
                                __DataRequest.updateModels({isSetupInProcess:false});
                            }, {
                                eventStreamUpdate: true
                            });
                        } else {
                            __DataRequest.updateModels({isSetupInProcess:false});
                        }
                    } else {
                        alert('User cancelled login or did not fully authorize.');
                        __DataRequest.updateModels({isSetupInProcess:false});
                    }
                    }, {
                    config_id: '{{ getAppSettings('embedded_signup_config_id') }}', // configuration ID obtained in the previous step goes here
                    response_type: 'code',     // must be set to 'code' for System User access token
                    override_default_response_type: true,
                    extras: {
                        setup: {
                        //   ... // Prefilled data can go here
                        },
                        featureType: '{{ getAppSettings('enable_business_app_onboarding') ? 'whatsapp_business_app_onboarding' : '' }}',
                        sessionInfoVersion: '3'
                    }
                    });
                    const sessionInfoListener = (event) => {
                        // console.log(event);
                        if (event.origin !== "https://www.facebook.com") return;
                        try {
                            const data = JSON.parse(event.data);
                            // console.log(data);
                            if (data.type === 'WA_EMBEDDED_SIGNUP') {
                                // if user finishes the Embedded Signup flow
                                if ((data.event === 'FINISH') || (data.event === 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING')) {
                                    const {phone_number_id, waba_id} = data.data;
                                    phoneNumberId = phone_number_id;
                                    waBaId = waba_id;
                                    @if(getAppSettings('enable_business_app_onboarding'))
                                    if(data.event === 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING') {
                                        isAppOnboarding = 'YES';
                                    }
                                    @endif
                                }
                                // if user cancels the Embedded Signup flow
                                else {
                                const{current_step} = data.data;
                                }
                            }
                        } catch {
                            // Don’t parse info that’s not a JSON
                            // console.log('Non JSON Response', event.data);
                        }
                    };

                    window.addEventListener('message', sessionInfoListener);
            }
        })();
    </script>
@endif

<script>
    (function() {
        'use strict';

        // Function to show WhatsApp connection error (persistent)
        window.showWhatsAppError = function(message) {
            const alertBox = document.getElementById('whatsappConnectionAlert');
            const alertMessage = document.getElementById('whatsappConnectionAlertMessage');

            if (alertBox && alertMessage) {
                // Format the error message for display
                let formattedMessage = message;

                // If it's a Facebook OAuth error, extract relevant info
                if (message.includes('OAuthException') || message.includes('Error validating application')) {
                    formattedMessage = '{{ __tr('Facebook API Error: Unable to validate your application credentials.') }}\n\n';
                    formattedMessage += '{{ __tr('Please check:') }}\n';
                    formattedMessage += '1. {{ __tr('Facebook App ID is correct') }}\n';
                    formattedMessage += '2. {{ __tr('Facebook App Secret is correct') }}\n';
                    formattedMessage += '3. {{ __tr('WhatsApp API is configured in your Facebook app') }}\n';
                    formattedMessage += '\n{{ __tr('Go to') }}: https://developers.facebook.com/apps/';
                }

                alertMessage.innerText = formattedMessage;
                alertBox.classList.remove('d-none');

                // Scroll to the alert
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

                // NO auto-hide - stays visible until user dismisses or page reloads
                // Add a close button
                if (!alertBox.querySelector('.close-alert-btn')) {
                    const closeBtn = document.createElement('button');
                    closeBtn.type = 'button';
                    closeBtn.className = 'close close-alert-btn';
                    closeBtn.innerHTML = '&times;';
                    closeBtn.style.marginLeft = '10px';
                    closeBtn.onclick = function() {
                        alertBox.classList.add('d-none');
                    };
                    alertBox.querySelector('h5').appendChild(closeBtn);
                }
            }
        };

        // Intercept the response BEFORE lw-ajax-form shows it
        $(document).ready(function() {
            // Override the dataRequest response handler
            var originalDataRequest = window.__DataRequest;

            if (originalDataRequest) {
                // Wrap the updateModels method
                var originalUpdateModels = originalDataRequest.updateModels;
                originalDataRequest.updateModels = function(data, callback, options) {
                    // Check if this is an error response for WhatsApp setup
                    if (data && data.reaction === 2 && data.message) {
                        // Show the error in our alert box
                        window.showWhatsAppError(data.message);
                        // Don't show the raw JSON
                        return;
                    }
                    // Call original method for normal responses
                    return originalUpdateModels.call(this, data, callback, options);
                };
            }

            // Listen for AJAX complete to catch errors
            $(document).ajaxComplete(function(event, xhr, settings) {
                if (settings.url && settings.url.indexOf('whatsapp_cloud_api_setup') !== -1) {
                    try {
                        const response = JSON.parse(xhr.responseText);

                        // If reaction is 2 (error), show in alert box and hide JSON
                        if (response.reaction === 2 && response.message) {
                            window.showWhatsAppError(response.message);
                            // Prevent showing raw JSON by hiding the page content temporarily
                            $('body').on('ajaxErrorDisplay', function() {
                                return false;
                            });
                        }
                    } catch (e) {
                        // Not JSON - check if it contains error info
                        if (xhr.responseText && xhr.responseText.includes('"reaction":2')) {
                            window.showWhatsAppError('{{ __tr('Connection failed. Please check your credentials.') }}');
                        }
                    }
                }
            });
        });
    })();

    // Copy to clipboard function for webhook configuration
    function copyToClipboard(elementId) {
        const inputElement = document.getElementById(elementId);
        if (!inputElement) {
            alert('{{ __tr("Element not found") }}');
            return;
        }

        // Select the text
        inputElement.select();
        inputElement.setSelectionRange(0, 99999); // For mobile devices

        // Copy to clipboard
        try {
            navigator.clipboard.writeText(inputElement.value).then(function() {
                // Show success feedback
                const button = inputElement.parentElement.querySelector('button');
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-check"></i> {{ __tr("Copied!") }}';
                button.classList.add('btn-success');
                button.classList.remove('btn-outline-secondary', 'btn-outline-primary', 'btn-outline-success');

                setTimeout(function() {
                    button.innerHTML = originalHTML;
                    button.classList.remove('btn-success');
                    button.classList.add('btn-outline-secondary', 'btn-outline-primary', 'btn-outline-success');
                }, 2000);
            }).catch(function(err) {
                // Fallback for older browsers
                document.execCommand('copy');
                const button = inputElement.parentElement.querySelector('button');
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-check"></i> {{ __tr("Copied!") }}';
                button.classList.add('btn-success');
                button.classList.remove('btn-outline-secondary', 'btn-outline-primary', 'btn-outline-success');
                setTimeout(function() {
                    button.innerHTML = originalHTML;
                    button.classList.remove('btn-success');
                    button.classList.add('btn-outline-secondary', 'btn-outline-primary', 'btn-outline-success');
                }, 2000);
            });
        } catch (err) {
            alert('{{ __tr("Failed to copy. Please select and copy manually.") }}');
        }
    }
</script>
                    </div>
                    <!-- /card body -->
                </div>
                <!-- card start -->
            </div>
        </div>
    </div>

    {{-- Business Profile Update --}}
    @include('vendor.settings.business-profile-partial')
    @include('vendor.settings.display-name')
@endsection