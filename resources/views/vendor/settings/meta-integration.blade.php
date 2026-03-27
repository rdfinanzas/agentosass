@php
    $configurationData = $configurationData ?? [];

    // Verificar estado de configuración de Meta
    $metaAppId = getVendorSettings('meta_app_id');
    $metaAccessToken = getVendorSettings('meta_access_token');
    $igBusinessAccountId = getVendorSettings('instagram_business_account_id');
    $facebookPageId = getVendorSettings('facebook_page_id');
    $webhookVerifiedAt = getVendorSettings('meta_webhook_verified_at');

    // Calcular progreso de configuración
    $setupProgress = 0;
    $setupSteps = [];

    if ($metaAppId) {
        $setupProgress += 20;
        $setupSteps['app'] = true;
    }
    if ($metaAccessToken) {
        $setupProgress += 20;
        $setupSteps['token'] = true;
    }
    if ($webhookVerifiedAt) {
        $setupProgress += 20;
        $setupSteps['webhook'] = true;
    }
    if ($igBusinessAccountId) {
        $setupProgress += 20;
        $setupSteps['instagram'] = true;
    }
    if ($facebookPageId) {
        $setupProgress += 20;
        $setupSteps['messenger'] = true;
    }

    $isFullyConfigured = $setupProgress === 100;
@endphp

@extends('layouts.app', ['title' => __tr('Configuración de Meta API')])

@section('content')
    @include('vendor.user.partials.header', [
        'title' => __tr('Configuración de Meta API'),
        'description' => __tr('Configure Instagram and Messenger integration'),
        'class' => 'col-lg-12'
    ])
<style>
    .meta-setup-container {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 24px;
    }
    .setup-progress-header {
        background: linear-gradient(135deg, #1877F2 0%, #42A5F5 100%);
        color: white;
        padding: 24px;
        border-radius: 12px 12px 0 0;
        text-align: center;
        margin: -24px -24px 24px -24px;
    }
    .setup-progress-bar {
        height: 10px;
        background: rgba(255,255,255,0.3);
        border-radius: 5px;
        overflow: hidden;
        margin-top: 16px;
    }
    .setup-progress-fill {
        height: 100%;
        background: white;
        border-radius: 5px;
        transition: width 0.5s ease;
        width: {{ $setupProgress }}%;
    }
    .setup-steps {
        display: flex;
        justify-content: space-around;
        margin-top: 20px;
    }
    .setup-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        font-size: 11px;
        opacity: {{ isset($setupSteps['app']) ? '1' : '0.5' }};
        transition: opacity 0.3s;
    }
    .setup-step.completed {
        opacity: 1;
    }
    .setup-step-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: rgba(255,255,255,0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 8px;
        font-size: 16px;
    }
    .setup-step.completed .setup-step-icon {
        background: white;
        color: #1877F2;
    }
    .config-section {
        background: white;
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .config-section h5 {
        color: #1877F2;
        margin-bottom: 16px;
        font-weight: 600;
    }
    .meta-icon {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, #1877F2 0%, #42A5F5 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
        margin-bottom: 16px;
    }
    .info-box {
        background: #E3F2FD;
        border-left: 4px solid #1877F2;
        padding: 16px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    .info-box h6 {
        color: #1877F2;
        margin-bottom: 8px;
    }
    .info-box ol {
        margin-bottom: 0;
        padding-left: 20px;
    }
    .info-box li {
        margin-bottom: 8px;
    }
    .info-box li:last-child {
        margin-bottom: 0;
    }
    .channel-status {
        display: flex;
        align-items: center;
        padding: 12px 16px;
        background: #f8f9fa;
        border-radius: 8px;
        margin-bottom: 12px;
    }
    .channel-status.active {
        background: #E8F5E9;
        border-left: 4px solid #4CAF50;
    }
    .channel-status.inactive {
        background: #FFEBEE;
        border-left: 4px solid #F44336;
    }
    .channel-status-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        font-size: 14px;
    }
    .channel-status.active .channel-status-icon {
        background: #4CAF50;
        color: white;
    }
    .channel-status.inactive .channel-status-icon {
        background: #F44336;
        color: white;
    }
 </style>

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-12">
            <!-- card start -->
            <div class="card">
                <!-- card body -->
                <div class="card-body">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1 class="h3 mb-1">
                                <i class="fab fa-facebook text-primary"></i>
                                {{ __tr('Configuración de Meta API') }}
                            </h1>
                            <p class="text-muted mb-0">{{ __tr('Configura Instagram Messaging y Messenger para atender clientes desde Facebook.') }}</p>
                        </div>
                        @if($isFullyConfigured)
                    <span class="badge badge-success badge-pill px-3 py-2">
                        <i class="fas fa-check-circle"></i> {{ __tr('Configurado') }}
                    </span>
                @else
                    <span class="badge badge-warning badge-pill px-3 py-2">
                        <i class="fas fa-exclamation-circle"></i> {{ __tr('Pendiente') }} ({{ $setupProgress }}%)
                    </span>
                @endif
                    </div>

                    <div class="meta-setup-container">
                <!-- Progress Header -->
                <div class="setup-progress-header">
                    @if($isFullyConfigured)
                        <h4 class="mb-0"><i class="fas fa-check-circle"></i> {{ __tr('¡Configuración Completada!') }}</h4>
                    @else
                        <h4 class="mb-0">{{ __tr('Progreso de Configuración') }}</h4>
                    @endif
                    <div class="setup-progress-bar">
                        <div class="setup-progress-fill"></div>
                    </div>
                    <div class="setup-steps">
                        <div class="setup-step {{ isset($setupSteps['app']) ? 'completed' : '' }}">
                            <div class="setup-step-icon">
                                @if(isset($setupSteps['app'])) <i class="fas fa-check"></i> @else <i class="fab fa-facebook"></i> @endif
                            </div>
                            <span>{{ __tr('App') }}</span>
                        </div>
                        <div class="setup-step {{ isset($setupSteps['token']) ? 'completed' : '' }}">
                            <div class="setup-step-icon">
                                @if(isset($setupSteps['token'])) <i class="fas fa-check"></i> @else <i class="fas fa-key"></i> @endif
                            </div>
                            <span>{{ __tr('Token') }}</span>
                        </div>
                        <div class="setup-step {{ isset($setupSteps['webhook']) ? 'completed' : '' }}">
                            <div class="setup-step-icon">
                                @if(isset($setupSteps['webhook'])) <i class="fas fa-check"></i> @else <i class="fas fa-webhook"></i> @endif
                            </div>
                            <span>{{ __tr('Webhook') }}</span>
                        </div>
                        <div class="setup-step {{ isset($setupSteps['instagram']) ? 'completed' : '' }}">
                            <div class="setup-step-icon">
                                @if(isset($setupSteps['instagram'])) <i class="fas fa-check"></i> @else <i class="fab fa-instagram"></i> @endif
                            </div>
                            <span>{{ __tr('Instagram') }}</span>
                        </div>
                        <div class="setup-step {{ isset($setupSteps['messenger']) ? 'completed' : '' }}">
                            <div class="setup-step-icon">
                                @if(isset($setupSteps['messenger'])) <i class="fas fa-comment-dots"></i> @else <i class="fas fa-comment-dots"></i> @endif
                            </div>
                            <span>{{ __tr('Messenger') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Configuration Form -->
                <form id="metaConfigForm" method="POST" action="{{ route('vendor.settings.saveMeta') }}">
                    @csrf

                    <!-- App Credentials Section -->
                    <div class="config-section">
                        <h5><i class="fab fa-facebook"></i> {{ __tr('Credenciales de Meta App') }}</h5>

                        <div class="info-box">
                            <h6><i class="fas fa-info-circle"></i> {{ __tr('¿Cómo obtener estos datos?') }}</h6>
                            <ol>
                                <li>{{ __tr('Ve a') }} <a href="https://developers.facebook.com/apps" target="_blank">{{ __tr('Meta for Developers') }}</a></li>
                                <li>{{ __tr('Crea una nueva App o selecciona una existente') }}</li>
                                <li>{{ __tr('En Settings > Basic, copia el App ID y App Secret') }}</li>
                                <li>{{ __tr('Genera un Access Token con los permisos necesarios') }}</li>
                            </ol>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="meta_app_id">{{ __tr('Meta App ID') }} *</label>
                                    <input type="text" class="form-control" id="meta_app_id" name="meta_app_id"
                                           value="{{ $metaAppId ?? '' }}"
                                           placeholder="{{ __tr('Ej: 1234567890123456') }}"
                                           required>
                                    <small class="form-text text-muted">{{ __tr('ID de tu aplicación en Meta Developers') }}</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="meta_app_secret">{{ __tr('Meta App Secret') }} *</label>
                                    <input type="password" class="form-control" id="meta_app_secret" name="meta_app_secret"
                                           value="{{ getVendorSettings('meta_app_secret') ?? '' }}"
                                           placeholder="{{ __tr('App Secret de Meta') }}"
                                           required>
                                    <small class="form-text text-muted">{{ __tr('Guardado de forma segura') }}</small>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="meta_access_token">{{ __tr('Access Token') }} *</label>
                            <input type="password" class="form-control" id="meta_access_token" name="meta_access_token"
                                   value="{{ $metaAccessToken ?? '' }}"
                                   placeholder="{{ __tr('EAAAAZxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx') }}"
                                   required>
                            <small class="form-text text-muted">{{ __tr('Token de acceso con permisos para Instagram y Messenger') }}</small>
                        </div>
                    </div>

                    <!-- Instagram Section -->
                    <div class="config-section">
                        <h5><i class="fab fa-instagram"></i> {{ __tr('Instagram Messaging') }}</h5>

                        <div class="channel-status {{ $igBusinessAccountId ? 'active' : 'inactive' }}">
                            <div class="channel-status-icon">
                                @if($igBusinessAccountId) <i class="fas fa-check"></i> @else <i class="fas fa-times"></i> @endif
                            </div>
                            <div>
                                <strong>{{ $igBusinessAccountId ? __tr('Configurado') : __tr('No Configurado') }}</strong>
                                @if($igBusinessAccountId)
                                    <br><small class="text-muted">{{ __tr('Instagram Business Account ID') }}: {{ $igBusinessAccountId }}</small>
                                @else
                                    <br><small class="text-muted">{{ __tr('Configura tu cuenta de Instagram Business') }}</small>
                                @endif
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="instagram_business_account_id">{{ __tr('Instagram Business Account ID') }}</label>
                            <input type="text" class="form-control" id="instagram_business_account_id" name="instagram_business_account_id"
                                   value="{{ $igBusinessAccountId ?? '' }}"
                                   placeholder="{{ __tr('Ej: 17841454567890123') }}">
                            <small class="form-text text-muted">
                                {{ __tr('ID de tu cuenta de Instagram Business. Encuéntralo en') }}
                                <a href="https://business.facebook.com/settings/instagram" target="_blank">{{ __tr('Business Manager') }}</a>
                            </small>
                        </div>

                        <div class="info-box" style="background: #FFF3E0; border-left-color: #FF9800;">
                            <h6 style="color: #FF9800;"><i class="fab fa-instagram"></i> {{ __tr('Para configurar Instagram:') }}</h6>
                            <ol>
                                <li>{{ __tr('En Meta Developers, agrega el producto "Instagram"') }}</li>
                                <li>{{ __tr('Selecciona "Instagram Messaging"') }}</li>
                                <li>{{ __tr('Conecta tu cuenta de Instagram Business') }}</li>
                                <li>{{ __tr('Copia el Instagram Business Account ID') }}</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Messenger Section -->
                    <div class="config-section">
                        <h5><i class="fas fa-comment-dots"></i> {{ __tr('Messenger') }}</h5>

                        <div class="channel-status {{ $facebookPageId ? 'active' : 'inactive' }}">
                            <div class="channel-status-icon">
                                @if($facebookPageId) <i class="fas fa-check"></i> @else <i class="fas fa-times"></i> @endif
                            </div>
                            <div>
                                <strong>{{ $facebookPageId ? __tr('Configurado') : __tr('No Configurado') }}</strong>
                                @if($facebookPageId)
                                    <br><small class="text-muted">{{ __tr('Facebook Page ID') }}: {{ $facebookPageId }}</small>
                                @else
                                    <br><small class="text-muted">{{ __tr('Configura tu Página de Facebook') }}</small>
                                @endif
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="facebook_page_id">{{ __tr('Facebook Page ID') }}</label>
                            <input type="text" class="form-control" id="facebook_page_id" name="facebook_page_id"
                                   value="{{ $facebookPageId ?? '' }}"
                                   placeholder="{{ __tr('Ej: 1234567890123456') }}">
                            <small class="form-text text-muted">
                                {{ __tr('ID de tu Página de Facebook. Encuéntralo en') }}
                                <a href="https://business.facebook.com/settings/pages" target="_blank">{{ __tr('Business Settings > Pages') }}</a>
                            </small>
                        </div>

                        <div class="info-box" style="background: #E3F2FD; border-left-color: #2196F3;">
                            <h6 style="color: #2196F3;"><i class="fas fa-comment-dots"></i> {{ __tr('Para configurar Messenger:') }}</h6>
                            <ol>
                                <li>{{ __tr('En Meta Developers, agrega el producto "Messenger"') }}</li>
                                <li>{{ __tr('Selecciona tu Página de Facebook') }}</li>
                                <li>{{ __tr('Genera un token para la página') }}</li>
                                <li>{{ __tr('Configura los webhooks de Messenger') }}</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Webhook Configuration Section -->
                    <div class="config-section">
                        <h5><i class="fas fa-webhook"></i> {{ __tr('Configuración de Webhooks') }}</h5>

                        <div class="channel-status {{ $webhookVerifiedAt ? 'active' : 'inactive' }}">
                            <div class="channel-status-icon">
                                @if($webhookVerifiedAt) <i class="fas fa-check"></i> @else <i class="fas fa-times"></i> @endif
                            </div>
                            <div>
                                <strong>{{ $webhookVerifiedAt ? __tr('Verificado') : __tr('No Verificado') }}</strong>
                                @if($webhookVerifiedAt)
                                    <br><small class="text-muted">{{ __tr('Verificado el') }}: {{ formatDateTime($webhookVerifiedAt, 'd/m/Y H:i') }}</small>
                                @else
                                    <br><small class="text-muted">{{ __tr('Verifica los webhooks para recibir mensajes') }}</small>
                                @endif
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __tr('Instagram Webhook URL') }}</label>
                                    <input type="text" class="form-control bg-light" readonly
                                           value="{{ url('/webhooks/instagram', [], true) }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __tr('Messenger Webhook URL') }}</label>
                                    <input type="text" class="form-control bg-light" readonly
                                           value="{{ url('/webhooks/messenger', [], true) }}">
                                </div>
                            </div>
                        </div>

                        <div class="info-box" style="background: #F3E5F5; border-left-color: #9C27B0;">
                            <h6 style="color: #9C27B0;"><i class="fas fa-cog"></i> {{ __tr('Para configurar los webhooks:') }}</h6>
                            <ol>
                                <li>{{ __tr('En Meta Developers, ve a Webhooks') }}</li>
                                <li>{{ __tr('Crea un nuevo webhook con las URLs de arriba') }}</li>
                                <li>{{ __tr('Usa el Verify Token que configuraste en .env') }}</li>
                                <li>{{ __tr('Suscríbete a los campos: messages, messaging_postbacks') }}</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="row">
                        <div class="col-md-6">
                            <button type="button" class="btn btn-outline-primary btn-block" onclick="testMetaConfiguration()">
                                <i class="fas fa-plug"></i> {{ __tr('Probar Configuración') }}
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-save"></i> {{ __tr('Guardar Configuración') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
function testMetaConfiguration() {
    Swal.fire({
        icon: 'info',
        title: '{{ __tr("Probar Configuración") }}',
        text: '{{ __tr("Esta funcionalidad verificará que tus credenciales sean válidas.") }}',
        confirmButtonColor: '#1877F2'
    });

    // TODO: Implementar prueba de configuración
    // Llamar al endpoint para probar conexión con Meta API
}

// Auto-guardado de campos
$('input').on('blur', function() {
    // Implementar autosave si es necesario
});
</script>
@endpush
                </div>
                </div>
                <!-- /card body -->
            </div>
            <!-- /card -->
        </div>
    </div>
</div>
@endsection
