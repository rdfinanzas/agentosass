@php
/**
 * Component     : AI Agent Channels Configuration
 * Description   : Configure WhatsApp, Instagram, and Messenger channels for AI agents
 * ----------------------------------------------------------------------------- */
@endphp

<style>
    .channel-card {
        border: 2px solid #e9ecef;
        border-radius: 12px;
        padding: 1.5rem;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    .channel-card:hover {
        border-color: #007bff;
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .channel-card.connected {
        border-color: #28a745;
        background-color: #f0fff4;
    }
    .channel-card.disconnected {
        border-color: #dc3545;
        opacity: 0.7;
    }
    .channel-card.pending {
        border-color: #ffc107;
    }
    .channel-card.error {
        border-color: #dc3545;
    }
    .channel-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
    }
    .channel-status-badge {
        position: absolute;
        top: 1rem;
        right: 1rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
    }
    .channel-status-badge.connected {
        background-color: #28a745;
        color: white;
    }
    .channel-status-badge.disconnected {
        background-color: #dc3545;
        color: white;
    }
    .channel-status-badge.pending {
        background-color: #ffc107;
        color: #212529;
    }
    .channel-status-badge.error {
        background-color: #dc3545;
        color: white;
    }
    .channel-config-form {
        background-color: #f8f9fa;
        border-radius: 12px;
        padding: 1.5rem;
    }
</style>

<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="fas fa-plug"></i> {{ __tr('Canales de Comunicación') }}</h5>
    </div>
    <div class="card-body">
        <p class="text-muted mb-4">
            {{ __tr('Conecta tu asistente a diferentes plataformas de mensajería. Los clientes podrán contactarte desde cualquier canal.') }}
        </p>

        <!-- Available Channels -->
        <div class="row">
            <!-- WhatsApp Channel -->
            <div class="col-md-4 mb-3">
                <div class="channel-card position-relative text-center"
                     data-channel-type="whatsapp"
                     onclick="openChannelConfig('whatsapp')">
                    <span class="channel-status-badge" id="whatsapp-status-badge" style="display: none;">
                        <i class="fas fa-circle"></i>
                    </span>
                    <div class="channel-icon" style="color: #25D366;">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <h5>WhatsApp</h5>
                    <p class="text-muted small mb-0">{{ __tr('Conectado más de 2 billones de usuarios') }}</p>
                </div>
            </div>

            <!-- Instagram Channel -->
            <div class="col-md-4 mb-3">
                <div class="channel-card position-relative text-center"
                     data-channel-type="instagram"
                     onclick="openChannelConfig('instagram')">
                    <span class="channel-status-badge" id="instagram-status-badge" style="display: none;">
                        <i class="fas fa-circle"></i>
                    </span>
                    <div class="channel-icon" style="color: #E1306C;">
                        <i class="fab fa-instagram"></i>
                    </div>
                    <h5>Instagram</h5>
                    <p class="text-muted small mb-0">{{ __tr('Mensajes directos y menciones en stories') }}</p>
                </div>
            </div>

            <!-- Messenger Channel -->
            <div class="col-md-4 mb-3">
                <div class="channel-card position-relative text-center"
                     data-channel-type="messenger"
                     onclick="openChannelConfig('messenger')">
                    <span class="channel-status-badge" id="messenger-status-badge" style="display: none;">
                        <i class="fas fa-circle"></i>
                    </span>
                    <div class="channel-icon" style="color: #0084FF;">
                        <i class="fab fa-facebook-messenger"></i>
                    </div>
                    <h5>Facebook Messenger</h5>
                    <p class="text-muted small mb-0">{{ __tr('Más de 1.3 billones de usuarios') }}</p>
                </div>
            </div>

            <!-- Evolution API Channel -->
            <div class="col-md-4 mb-3">
                <div class="channel-card position-relative text-center"
                     data-channel-type="evolution_api"
                     onclick="openChannelConfig('evolution_api')">
                    <span class="channel-status-badge" id="evolution_api-status-badge" style="display: none;">
                        <i class="fas fa-circle"></i>
                    </span>
                    <div class="channel-icon" style="color: #FF9800;">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <h5>Evolution API</h5>
                    <p class="text-muted small mb-0">{{ __tr('WhatsApp vía tu propio servidor') }}</p>
                </div>
            </div>
        </div>

        <!-- Connected Channels Info -->
        <div id="connectedChannelsInfo" class="mt-4">
            <h6 class="mb-3">{{ __tr('Canales Conectados') }}</h6>
            <div id="connectedChannelsList">
                <div class="text-center text-muted py-3">
                    <i class="fas fa-plug fa-2x mb-2"></i>
                    <p>{{ __tr('No hay canales conectados aún.') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Channel Configuration Modal -->
<div class="modal fade" id="channelConfigModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i id="modalChannelIcon"></i>
                    <span id="modalChannelTitle"></span>
                </h5>
                <button type="button" class="close" onclick="closeModal('channelConfigModal')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="channelConfigForm">
                    <input type="hidden" id="channelType" name="channel_type">

                    <!-- WhatsApp Config -->
                    <div id="whatsappConfig" class="channel-config-form d-none">
                        <h6 class="mb-3"><i class="fab fa-whatsapp text-success"></i> {{ __tr('Configuración de WhatsApp') }}</h6>
                        <div class="form-group">
                            <label>{{ __tr('WhatsApp Business API Phone Number ID') }} *</label>
                            <input type="text"
                                   class="form-control"
                                   name="phone_number_id"
                                   placeholder="123456789012345"
                                   required>
                            <small class="form-text text-muted">{{ __tr('ID del número de teléfono en Meta Business Suite') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Access Token') }} *</label>
                            <input type="password"
                                   class="form-control"
                                   name="access_token"
                                   placeholder="EAA..."
                                   required>
                            <small class="form-text text-muted">{{ __tr('Token de acceso de Meta Business Suite') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Webhook URL') }}</label>
                            <input type="text"
                                   class="form-control"
                                   name="webhook_url"
                                   readonly>
                            <small class="form-text text-muted">{{ __tr('URL para recibir webhooks de WhatsApp') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Webhook Secret') }}</label>
                            <input type="text"
                                   class="form-control"
                                   name="webhook_secret"
                                   placeholder="verify_token">
                            <small class="form-text text-muted">{{ __tr('Token para verificar la webhook URL') }}</small>
                        </div>
                    </div>

                    <!-- Instagram Config -->
                    <div id="instagramConfig" class="channel-config-form d-none">
                        <h6 class="mb-3"><i class="fab fa-instagram" style="color: #E1306C;"></i> {{ __tr('Configuración de Instagram') }}</h6>
                        <div class="form-group">
                            <label>{{ __tr('Instagram Business Account ID') }} *</label>
                            <input type="text"
                                   class="form-control"
                                   name="business_account_id"
                                   placeholder="17841456789012345"
                                   required>
                            <small class="form-text text-muted">{{ __tr('ID de la cuenta de negocio de Instagram') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Access Token') }} *</label>
                            <input type="password"
                                   class="form-control"
                                   name="access_token"
                                   placeholder="EAA..."
                                   required>
                            <small class="form-text text-muted">{{ __tr('Token de acceso con permisos de Instagram Messaging') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Webhook URL') }}</label>
                            <input type="text"
                                   class="form-control"
                                   name="webhook_url"
                                   readonly>
                            <small class="form-text text-muted">{{ __tr('URL para recibir webhooks de Instagram') }}</small>
                        </div>
                    </div>

                    <!-- Messenger Config -->
                    <div id="messengerConfig" class="channel-config-form d-none">
                        <h6 class="mb-3"><i class="fab fa-facebook-messenger" style="color: #0084FF;"></i> {{ __tr('Configuración de Messenger') }}</h6>
                        <div class="form-group">
                            <label>{{ __tr('Facebook Page ID') }} *</label>
                            <input type="text"
                                   class="form-control"
                                   name="page_id"
                                   placeholder="123456789012345"
                                   required>
                            <small class="form-text text-muted">{{ __tr('ID de la página de Facebook') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Access Token') }} *</label>
                            <input type="password"
                                   class="form-control"
                                   name="access_token"
                                   placeholder="EAA..."
                                   required>
                            <small class="form-text text-muted">{{ __tr('Page Access Token de Meta') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Webhook URL') }}</label>
                            <input type="text"
                                   class="form-control"
                                   name="webhook_url"
                                   readonly>
                            <small class="form-text text-muted">{{ __tr('URL para recibir webhooks de Messenger') }}</small>
                        </div>
                    </div>

                    <!-- Evolution API Config -->
                    <div id="evolution_apiConfig" class="channel-config-form d-none">
                        <h6 class="mb-3"><i class="fab fa-whatsapp text-warning"></i> {{ __tr('Configuración de Evolution API') }}</h6>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            {{ __tr('Configura tu servidor de Evolution API externo. El webhook se configurará automáticamente en tu instancia.') }}
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Evolution API URL') }} *</label>
                            <input type="url"
                                   class="form-control"
                                   name="api_url"
                                   placeholder="https://tu-servidor-evolution.com"
                                   required>
                            <small class="form-text text-muted">{{ __tr('URL de tu servidor de Evolution API') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('API Key') }} *</label>
                            <input type="password"
                                   class="form-control"
                                   name="api_key"
                                   placeholder="Evo-xxxxx-xxxxx"
                                   required>
                            <small class="form-text text-muted">{{ __tr('Tu API Key de Evolution') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Nombre de Instancia') }} *</label>
                            <input type="text"
                                   class="form-control"
                                   name="instance_name"
                                   placeholder="mi-agente"
                                   required>
                            <small class="form-text text-muted">{{ __tr('Nombre de la instancia en Evolution API') }}</small>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Webhook URL') }}</label>
                            <input type="text"
                                   class="form-control"
                                   name="webhook_url"
                                   readonly>
                            <small class="form-text text-muted">{{ __tr('Copia esta URL en tu Evolution API') }}</small>
                        </div>
                    </div>

                    <!-- Additional Config -->
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="is_active" checked>
                            {{ __tr('Activar canal inmediatamente') }}
                        </label>
                    </div>
                </form>

                <!-- Test Result -->
                <div id="channelTestResult" class="mt-3 d-none">
                    <div class="alert" id="channelTestAlert"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" onclick="closeModal('channelConfigModal')">
                    {{ __tr('Cancelar') }}
                </button>
                <button type="button" class="btn btn-outline-info" onclick="testChannelConnection()">
                    <i class="fas fa-plug"></i> {{ __tr('Probar Conexión') }}
                </button>
                <button type="button" class="btn btn-primary" onclick="saveChannelConfig()">
                    <i class="fas fa-save"></i> {{ __tr('Guardar') }}
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Disconnect Confirmation Modal -->
<div class="modal fade" id="disconnectChannelModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-unlink"></i>
                    {{ __tr('Desconectar Canal') }}
                </h5>
                <button type="button" class="close" onclick="closeModal('disconnectChannelModal')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="mb-3">{{ __tr('¿Estás seguro que deseas desconectar este canal?') }}</p>
                <p class="text-danger small mb-0">
                    <i class="fas fa-exclamation-triangle"></i>
                    {{ __tr('Tu asistente dejesará de recibir mensajes de este canal.') }}
                </p>
                <input type="hidden" id="disconnectChannelType">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" onclick="closeModal('disconnectChannelModal')">
                    {{ __tr('Cancelar') }}
                </button>
                <button type="button" class="btn btn-danger" onclick="confirmDisconnectChannel()">
                    <i class="fas fa-unlink"></i>
                    {{ __tr('Desconectar') }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
var currentAgentId = null;
var channelsListUrl = null;
var channelsConnectUrl = null;
var channelsTestUrlBase = null;
var channelsDisconnectUrlBase = null;

@if($activeAgent)
currentAgentId = {{ $activeAgent->id }};
channelsListUrl = "{{ route('vendor.ai-agents.channels', $activeAgent->id) }}";
channelsConnectUrl = "{{ route('vendor.ai-agents.channels.connect', $activeAgent->id) }}";
channelsTestUrlBase = "{{ route('vendor.ai-agents.channels.test', ['id' => $activeAgent->id, 'channel' => 'PLACEHOLDER']) }}";
channelsDisconnectUrlBase = "{{ route('vendor.ai-agents.channels.disconnect', ['id' => $activeAgent->id, 'channel' => 'PLACEHOLDER']) }}";
@endif

// Helper to replace placeholder in URL
function getTestChannelUrl(channelType) {
    return channelsTestUrlBase ? channelsTestUrlBase.replace('PLACEHOLDER', channelType) : null;
}

function getDisconnectChannelUrl(channelType) {
    return channelsDisconnectUrlBase ? channelsDisconnectUrlBase.replace('PLACEHOLDER', channelType) : null;
}

// Load channels on page load
document.addEventListener('DOMContentLoaded', function() {
    if (currentAgentId) {
        loadAgentChannels();
    }
});

function loadAgentChannels() {
    if (!channelsListUrl) return;
    fetch(channelsListUrl)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateChannelStatus(data.data.connected_channels);
                displayConnectedChannels(data.data.connected_channels);
            }
        })
        .catch(error => {
            console.error('Error loading channels:', error);
        });
}

function updateChannelStatus(channels) {
    const channelTypes = ['whatsapp', 'instagram', 'messenger'];

    channelTypes.forEach(type => {
        const card = document.querySelector(`[data-channel-type="${type}"]`);
        const badge = document.getElementById(`${type}-status-badge`);

        const channel = channels.find(c => c.type === type);

        if (channel) {
            card.classList.add(channel.connection_status);
            if (badge) {
                badge.style.display = 'inline-block';
                badge.className = `channel-status-badge ${channel.connection_status}`;
                badge.innerHTML = `<i class="fas fa-circle"></i> ${channel.connection_status_label}`;
            }
        } else {
            card.classList.remove('connected', 'disconnected', 'pending', 'error');
            if (badge) {
                badge.style.display = 'none';
            }
        }
    });
}

function displayConnectedChannels(channels) {
    const container = document.getElementById('connectedChannelsList');

    if (channels.length === 0) {
        container.innerHTML = `
            <div class="text-center text-muted py-3">
                <i class="fas fa-plug fa-2x mb-2"></i>
                <p>{{ __tr('No hay canales conectados aún.') }}</p>
            </div>
        `;
        return;
    }

    container.innerHTML = channels.map(function(channel) {
        var iconClass = 'fa-comments';
        if (channel.type === 'whatsapp') iconClass = 'fa-whatsapp';
        else if (channel.type === 'instagram') iconClass = 'fa-instagram';
        else if (channel.type === 'messenger') iconClass = 'fa-facebook-messenger';
        
        var badgeClass = 'secondary';
        if (channel.connection_status === 'connected') badgeClass = 'success';
        else if (channel.connection_status === 'disconnected' || channel.connection_status === 'error') badgeClass = 'danger';
        else if (channel.connection_status === 'pending') badgeClass = 'warning';
        
        var connectedAt = channel.connected_at || 'N/A';
        var statusLabel = channel.connection_status_label || channel.connection_status;
        var typeLabel = channel.type_label || channel.type;
        
        return '<div class="card mb-2 channel-card ' + channel.connection_status + '">' +
            '<div class="card-body d-flex justify-content-between align-items-center">' +
                '<div>' +
                    '<h6 class="mb-1">' +
                        '<i class="fab ' + iconClass + '"></i> ' +
                        typeLabel +
                    '</h6>' +
                    '<small class="text-muted">' +
                        '{{ __tr("Conectado") }}: ' + connectedAt +
                    '</small>' +
                '</div>' +
                '<div>' +
                    '<span class="badge badge-' + badgeClass + '">' +
                        statusLabel +
                    '</span>' +
                    '<button class="btn btn-sm btn-outline-danger ml-2" onclick="openDisconnectModal(\'' + channel.type + '\')">' +
                        '<i class="fas fa-unlink"></i>' +
                    '</button>' +
                '</div>' +
            '</div>' +
        '</div>';
    }).join('');
}

function getChannelIcon(type) {
    var icons = {
        'whatsapp': 'whatsapp',
        'instagram': 'instagram',
        'messenger': 'facebook-messenger',
        'evolution_api': 'whatsapp'
    };
    return icons[type] || 'comments';
}

function getStatusBadgeClass(status) {
    const classes = {
        'connected': 'success',
        'disconnected': 'danger',
        'error': 'danger',
        'pending': 'warning'
    };
    return classes[status] || 'secondary';
}

function openChannelConfig(channelType) {
    const channelInfo = {
        'whatsapp': {
            icon: 'fab fa-whatsapp text-success',
            title: 'WhatsApp',
            webhookUrl: '{{ url('/webhooks/whatsapp') }}'
        },
        'instagram': {
            icon: 'fab fa-instagram',
            title: 'Instagram',
            webhookUrl: '{{ url('/webhooks/instagram') }}'
        },
        'messenger': {
            icon: 'fab fa-facebook-messenger',
            title: 'Facebook Messenger',
            webhookUrl: '{{ url('/webhooks/messenger') }}'
        },
        'evolution_api': {
            icon: 'fab fa-whatsapp text-warning',
            title: 'Evolution API',
            webhookUrl: '{{ url('/webhooks/evolution') }}'
        }
    };

    const info = channelInfo[channelType];
    document.getElementById('modalChannelIcon').className = info.icon;
    document.getElementById('modalChannelTitle').textContent = info.title;
    document.getElementById('channelType').value = channelType;

    // Show corresponding config form
    document.querySelectorAll('.channel-config-form').forEach(form => {
        form.classList.add('d-none');
    });
    document.getElementById(`${channelType}Config`).classList.remove('d-none');

    // Set webhook URL
    var webhookInput = document.querySelector('#' + channelType + 'Config input[name="webhook_url"]');
    if (webhookInput) {
        if (channelType === 'evolution_api') {
            var instanceName = document.querySelector('#evolution_apiConfig input[name="instance_name"]');
            if (instanceName && instanceName.value) {
                webhookInput.value = '{{ url("/webhooks/evolution") }}/' + instanceName.value;
            } else {
                webhookInput.value = '{{ url("/webhooks/evolution") }}/TU_INSTANCIA';
            }
        } else {
            webhookInput.value = info.webhookUrl;
        }
    }

    // Update webhook URL when instance name changes for evolution_api
    if (channelType === 'evolution_api') {
        var instanceInput = document.querySelector('#evolution_apiConfig input[name="instance_name"]');
        if (instanceInput) {
            instanceInput.addEventListener('input', function() {
                var webhookInput = document.querySelector('#evolution_apiConfig input[name="webhook_url"]');
                if (webhookInput && this.value) {
                    webhookInput.value = '{{ url("/webhooks/evolution") }}/' + this.value;
                }
            });
        }
    }

    // Clear test result
    document.getElementById('channelTestResult').classList.add('d-none');

    // Open modal
    var modal = document.getElementById('channelConfigModal');
    if (modal) {
        modal.classList.add('show');
        modal.style.display = 'block';
        document.body.classList.add('modal-open');
        var backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        document.body.appendChild(backdrop);
    }
}

function saveChannelConfig() {
    var form = document.getElementById('channelConfigForm');
    var formData = new FormData(form);
    var data = Object.fromEntries(formData.entries());

    var platformConfig = {};
    if (data.phone_number_id) {
        platformConfig.phone_number_id = data.phone_number_id;
    }
    if (data.business_account_id) {
        platformConfig.business_account_id = data.business_account_id;
    }
    if (data.page_id) {
        platformConfig.page_id = data.page_id;
    }
    if (data.api_url) {
        platformConfig.api_url = data.api_url;
    }
    if (data.api_key) {
        platformConfig.api_key = data.api_key;
    }
    if (data.instance_name) {
        platformConfig.instance_name = data.instance_name;
    }

    var payload = {
        channel_type: data.channel_type,
        access_token: data.access_token,
        platform_config: platformConfig,
        webhook_url: data.webhook_url,
        webhook_secret: data.webhook_secret,
        is_active: data.is_active === 'on'
    };

    fetch(channelsConnectUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            alert('{{ __tr('Canal conectado exitosamente') }}');
            closeModal('channelConfigModal');
            loadAgentChannels();
        } else {
            alert('{{ __tr('Error') }}: ' + (result.error || 'Unknown error'));
        }
    })
    .catch(error => {
        alert('{{ __tr('Error') }}: ' + error.message);
    });
}

function testChannelConnection() {
    const channelType = document.getElementById('channelType').value;
    const resultDiv = document.getElementById('channelTestResult');
    const alertDiv = document.getElementById('channelTestAlert');

    resultDiv.classList.remove('d-none');
    alertDiv.className = 'alert alert-info';
    alertDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> {{ __tr('Probando conexión...') }}';

    fetch(getTestChannelUrl(channelType), {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            alertDiv.className = 'alert alert-success';
            alertDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + (result.message || '{{ __tr('Conexión exitosa') }}');
        } else {
            alertDiv.className = 'alert alert-danger';
            alertDiv.innerHTML = '<i class="fas fa-times-circle"></i> ' + (result.error || '{{ __tr('Error de conexión') }}');
        }
    })
    .catch(error => {
        alertDiv.className = 'alert alert-danger';
        alertDiv.innerHTML = '<i class="fas fa-times-circle"></i> {{ __tr('Error') }}: ' + error.message;
    });
}

function openDisconnectModal(channelType) {
    document.getElementById('disconnectChannelType').value = channelType;
    var modal = document.getElementById('disconnectChannelModal');
    if (modal) {
        modal.classList.add('show');
        modal.style.display = 'block';
        document.body.classList.add('modal-open');
        var backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        document.body.appendChild(backdrop);
    }
}

function confirmDisconnectChannel() {
    const channelType = document.getElementById('disconnectChannelType').value;

    fetch(getDisconnectChannelUrl(channelType), {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ channel_type: channelType })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            alert('{{ __tr('Canal desconectado exitosamente') }}');
            closeModal('disconnectChannelModal');
            loadAgentChannels();
        } else {
            alert('{{ __tr('Error') }}: ' + (result.error || 'Unknown error'));
        }
    })
    .catch(error => {
        alert('{{ __tr('Error') }}: ' + error.message);
    });
}

function closeModal(modalId) {
    var modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
        document.body.classList.remove('modal-open');
        var backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) {
            backdrop.remove();
        }
    }
}
</script>
