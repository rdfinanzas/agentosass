@extends('layouts.app', ['title' => 'AI Simulator'])

@section('content')

@push('head')
<style>
.lw-simulator-wrapper {
    padding: 100px;
    min-height: calc(100vh - 100px);
}

.lw-simulator-container {
    max-width: 1400px;
    margin: 0 auto;
}

.lw-simulator-layout {
    display: grid;
    grid-template-columns: 280px 1fr 320px;
    gap: 1rem;
    height: calc(100vh - 300px);
}

.lw-simulator-sidebar {
    background: #f0f2f5;
    border-radius: 8px;
    overflow-y: auto;
}

.lw-simulator-chat {
    background: #efeae2;
    border-radius: 8px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.lw-simulator-chat-header {
    background: #075e54;
    color: white;
    padding: 12px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.lw-simulator-chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 16px;
    background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect fill="%23efeae2" width="100" height="100"/></svg>');
}

.lw-simulator-chat-input {
    background: #f0f2f5;
    padding: 12px;
    display: flex;
    gap: 8px;
}

.lw-simulator-input {
    flex: 1;
    border: none;
    border-radius: 8px;
    padding: 10px 16px;
    outline: none;
}

.lw-simulator-send-btn {
    background: #075e54;
    color: white;
    border: none;
    border-radius: 50%;
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.2s;
}

.lw-simulator-send-btn:hover:not(:disabled) {
    background: #128c7e;
}

.lw-simulator-send-btn:disabled {
    background: #ccc;
    cursor: not-allowed;
}

.lw-message-bubble {
    max-width: 65%;
    padding: 8px 12px;
    border-radius: 8px;
    margin-bottom: 8px;
    word-wrap: break-word;
}

.lw-message-incoming {
    background: white;
    align-self: flex-start;
    border-top-left-radius: 0;
}

.lw-message-outgoing {
    background: #dcf8c6;
    margin-left: auto;
    border-top-right-radius: 0;
}

.lw-message-time {
    font-size: 11px;
    color: #999;
    text-align: right;
    margin-top: 4px;
}

.lw-debug-panel {
    background: #1e1e1e;
    color: #d4d4d4;
    border-radius: 8px;
    padding: 12px;
    overflow-y: auto;
    font-family: 'Consolas', 'Monaco', monospace;
    font-size: 12px;
}

.lw-debug-section {
    margin-bottom: 16px;
}

.lw-debug-section h4 {
    color: #4ec9b0;
    font-size: 14px;
    margin-bottom: 8px;
}

.lw-debug-item {
    background: #2d2d2d;
    padding: 8px;
    border-radius: 4px;
    margin-bottom: 4px;
}

.lw-tool-badge {
    display: inline-block;
    background: #007acc;
    color: white;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    margin: 2px;
}

.lw-api-badge {
    display: inline-block;
    background: #4ec9b0;
    color: #1e1e1e;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    margin: 2px;
}

.lw-vendor-card {
    background: white;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 8px;
    cursor: pointer;
    transition: all 0.2s;
    border: 2px solid transparent;
}

.lw-vendor-card:hover {
    background: #f5f5f5;
}

.lw-vendor-card.selected {
    border-color: #075e54;
    background: #e8f5f3;
}

.lw-typing-indicator {
    display: flex;
    gap: 4px;
    padding: 8px;
}

.lw-typing-dot {
    width: 8px;
    height: 8px;
    background: #999;
    border-radius: 50%;
    animation: typing 1.4s infinite;
}

.lw-typing-dot:nth-child(2) {
    animation-delay: 0.2s;
}

.lw-typing-dot:nth-child(3) {
    animation-delay: 0.4s;
}

@keyframes typing {
    0%, 60%, 100% { transform: translateY(0); }
    30% { transform: translateY(-10px); }
}

.lw-status-indicator {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
    margin-right: 4px;
}

.lw-status-online { background: #25D366; }
.lw-status-processing { background: #FFA500; }
.lw-status-offline { background: #ccc; }

.lw-customer-info {
    background: #fff;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 16px;
}

.lw-customer-info label {
    font-size: 12px;
    font-weight: 600;
    color: #666;
    margin-bottom: 4px;
    display: block;
}

.lw-customer-info input {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    box-sizing: border-box;
}

.lw-customer-info input:focus {
    outline: none;
    border-color: #075e54;
}

.lw-customer-info input:disabled {
    background: #f5f5f5;
    cursor: not-allowed;
}

.lw-customer-info .hint {
    font-size: 11px;
    color: #999;
    margin-top: 4px;
}

.lw-hidden { display: none !important; }
</style>
@endpush

<div class="lw-simulator-wrapper">
    <!-- Header -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h3 class="mb-0">
                        <i class="fas fa-robot text-success"></i> AI Agent Simulator
                        <span class="badge bg-success ml-2 lw-hidden" id="statusActive">Activo</span>
                        <span class="badge bg-secondary ml-2" id="statusInactive">Inactivo</span>
                    </h3>
                    <p class="text-muted mb-0 mt-2">
                        Prueba los Agentes de IA con simulación de conversación en tiempo real. Los mensajes se procesan a través del mismo pipeline que WhatsApp.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Simulator Layout -->
    <div class="lw-simulator-layout">
        <!-- Left Sidebar: Customer Info & Vendor Selection -->
        <div class="lw-simulator-sidebar">
            <!-- Customer Info -->
            <div class="p-3 border-bottom">
                <h5 class="mb-3">
                    <i class="fas fa-user"></i> Información del Cliente
                </h5>
                <div class="lw-customer-info">
                    <div class="mb-3">
                        <label>Número de WhatsApp</label>
                        <input type="text" id="customerPhone" value="5493511111111" placeholder="5493511234567">
                        <div class="hint">Sin + ni espacios, ej: 5493511234567</div>
                    </div>
                    <div class="mb-3">
                        <label>Nombre</label>
                        <input type="text" id="customerName" value="Juan Pérez" placeholder="Juan Pérez">
                        <div class="hint">El nombre del cliente para que el agente lo reconozca</div>
                    </div>
                    <div id="customerInfoHint" class="text-muted small lw-hidden">
                        <i class="fas fa-info-circle"></i> Cambia estos datos y termina la sesión para simular otro cliente
                    </div>
                </div>
            </div>

            <!-- Vendor Selection / Credits -->
            <h5 class="p-3 mb-0 border-bottom">
                <i class="fas fa-chart-bar"></i> Tu Plan
            </h5>

            <!-- Credits Display -->
            <div class="p-2" id="vendorList">
                <div class="text-center p-4 text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                    <p>Cargando información...</p>
                </div>
            </div>
        </div>

        <!-- Center: Chat Area -->
        <div class="lw-simulator-chat">
            <!-- Chat Header -->
            <div class="lw-simulator-chat-header">
                <div>
                    <span class="font-weight-bold" id="headerVendorName">Selecciona un Vendor</span>
                    <small class="d-block text-white-50 lw-hidden" id="headerCustomerInfo">
                        <i class="fas fa-user"></i> <span id="headerCustomerName"></span> |
                        <i class="fas fa-phone"></i> <span id="headerCustomerPhone"></span>
                    </small>
                </div>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-light" id="btnClearChat" disabled title="Limpiar Chat">
                        <i class="fas fa-eraser"></i>
                    </button>
                    <button class="btn btn-outline-light" id="btnEndSession" disabled title="Terminar Sesión">
                        <i class="fas fa-stop"></i>
                    </button>
                </div>
            </div>

            <!-- Chat Messages -->
            <div class="lw-simulator-chat-messages" id="chatMessages">
                <div class="text-center text-muted py-5">
                    <i class="fas fa-comments fa-3x mb-3"></i>
                    <p>Selecciona un vendor y comienza a chatear!</p>
                    <small>El AI Agent responderá usando el mismo pipeline que WhatsApp</small>
                </div>
            </div>

            <!-- Typing Indicator (hidden by default) -->
            <div id="typingIndicator" class="lw-hidden" style="padding: 16px;">
                <div class="lw-message-bubble lw-message-outgoing" style="margin-left: auto;">
                    <div class="lw-typing-indicator">
                        <div class="lw-typing-dot"></div>
                        <div class="lw-typing-dot"></div>
                        <div class="lw-typing-dot"></div>
                    </div>
                </div>
            </div>

            <!-- Chat Input -->
            <div class="lw-simulator-chat-input">
                <input
                    type="text"
                    class="lw-simulator-input"
                    id="messageInput"
                    placeholder="Escribe un mensaje..."
                    disabled
                >
                <button class="lw-simulator-send-btn" id="btnSend" disabled>
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>

        <!-- Right: Debug Panel -->
        <div class="lw-simulator-sidebar lw-debug-panel" id="debugPanel">
            <h5 class="mb-3">
                <i class="fas fa-bug"></i> Panel de Debug
            </h5>
            <div id="debugContent">
                <div class="text-muted">
                    <small>Envía un mensaje para ver info de debug...</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// ============================================
// AI SIMULATOR - VANILLA JAVASCRIPT
// ============================================

(function() {
    'use strict';

    // State
    const state = {
        vendorData: null,
        selectedVendor: null,
        customerPhone: '5493511111111',
        customerName: 'Juan Pérez',
        messages: [],
        isSessionActive: false,
        isReady: false,
        sessionId: null,
        lastMessageId: null
    };

    // DOM Elements
    const elements = {
        customerPhone: document.getElementById('customerPhone'),
        customerName: document.getElementById('customerName'),
        customerInfoHint: document.getElementById('customerInfoHint'),
        vendorList: document.getElementById('vendorList'),
        statusActive: document.getElementById('statusActive'),
        statusInactive: document.getElementById('statusInactive'),
        headerVendorName: document.getElementById('headerVendorName'),
        headerCustomerInfo: document.getElementById('headerCustomerInfo'),
        headerCustomerName: document.getElementById('headerCustomerName'),
        headerCustomerPhone: document.getElementById('headerCustomerPhone'),
        btnClearChat: document.getElementById('btnClearChat'),
        btnEndSession: document.getElementById('btnEndSession'),
        chatMessages: document.getElementById('chatMessages'),
        typingIndicator: document.getElementById('typingIndicator'),
        messageInput: document.getElementById('messageInput'),
        btnSend: document.getElementById('btnSend'),
        debugContent: document.getElementById('debugContent')
    };

    // Routes
    const routes = {
        vendors: '{{ route('vendor.simulator.vendors') }}',
        credits: '{{ route('vendor.simulator.credits') }}',
        createSession: '{{ route('vendor.simulator.session.create') }}',
        send: '{{ route('vendor.simulator.send') }}',
        clear: '{{ route('vendor.simulator.clear') }}',
        end: '{{ route('vendor.simulator.end') }}',
        poll: '{{ route('vendor.simulator.poll') }}'
    };

    // Credits info from backend
    const creditsInfo = {{ \Illuminate\Support\Facades\Json::encode($creditsInfo ?? []) }};

    const csrfToken = '{{ csrf_token() }}';

    // ============================================
    // UTILITY FUNCTIONS
    // ============================================

    function formatMessage(content) {
        return content.replace(/\n/g, '<br>');
    }

    function formatTime(isoString) {
        const date = new Date(isoString);
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ============================================
    // API CALLS
    // ============================================

    async function apiCall(url, data = null) {
        const options = {
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        };

        if (data) {
            options.method = 'POST';
            options.body = JSON.stringify(data);
        }

        const response = await fetch(url, options);
        return await response.json();
    }

    // ============================================
    // VENDORS (AI Agents para vendor-console)
    // ============================================

    async function loadVendors() {
        try {
            const data = await apiCall(routes.vendors);
            if (data.success) {
                // Para vendor-console, data.data contiene agents del vendor actual
                state.vendorData = data.data;
                state.selectedVendor = { id: data.data.vendors__id };
                renderCredits();
                initializeWithCurrentVendor();
            }
        } catch (error) {
            console.error('Failed to load vendor data:', error);
            elements.vendorList.innerHTML = `
                <div class="text-center p-4 text-danger">
                    <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                    <p>Error al cargar datos</p>
                </div>
            `;
        }
    }

    function renderCredits() {
        const info = creditsInfo;
        const remainingClass = info.is_exhausted ? 'text-danger' : (info.is_near_limit ? 'text-warning' : 'text-success');

        elements.vendorList.innerHTML = `
            <div class="p-3">
                <h6 class="mb-3">
                    <i class="fas fa-coins text-warning"></i> Créditos del Simulador
                </h6>
                <div class="mb-2">
                    <small class="text-muted">Plan: <strong>${info.plan_name || 'Free'}</strong></small>
                </div>
                <div class="mb-2">
                    <small class="text-muted">Límite mensual:</small>
                    <div class="font-weight-bold">${info.limit === -1 ? 'Ilimitado' : info.limit.toLocaleString()} tokens</div>
                </div>
                <div class="mb-2">
                    <small class="text-muted">Usados este mes:</small>
                    <div class="font-weight-bold">${info.used.toLocaleString()} tokens</div>
                </div>
                <div class="mb-2">
                    <small class="text-muted">Restantes:</small>
                    <div class="font-weight-bold ${remainingClass}">${info.remaining === -1 ? 'Ilimitado' : info.remaining.toLocaleString()} tokens</div>
                </div>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar ${info.is_exhausted ? 'bg-danger' : (info.is_near_limit ? 'bg-warning' : 'bg-success')}"
                         style="width: ${Math.min(info.percentage, 100)}%"></div>
                </div>
                ${info.is_exhausted ? '<div class="text-danger small mt-2"><i class="fas fa-exclamation-triangle"></i> Has agotado tus créditos. ¡Actualiza tu plan!</div>' : ''}
            </div>
        `;
    }

    function initializeWithCurrentVendor() {
        // Automatically select current vendor and enable start
        elements.headerVendorName.textContent = 'Tu Vendor';
        elements.customerPhone.disabled = false;
        elements.customerName.disabled = false;

        // Enable create session button
        state.isReady = true;
        updateUIState();
    }

    // ============================================
    // SESSION
    // ============================================

    async function createSession() {
        if (!state.isReady) return;

        state.customerPhone = elements.customerPhone.value.trim();
        state.customerName = elements.customerName.value.trim();

        if (!state.customerPhone || !state.customerName) {
            alert('Por favor ingresa el número de teléfono y nombre del cliente');
            return;
        }

        console.log('Creating session:', {
            phone: state.customerPhone,
            customer_name: state.customerName
        });

        try {
            // No enviamos vendor_id, el backend usa el vendor actual
            const data = await apiCall(routes.createSession, {
                phone: state.customerPhone,
                customer_name: state.customerName
            });

            console.log('Session created:', data);

            if (data.success) {
                state.sessionId = data.data.session_id;
                state.isSessionActive = true;
                state.messages = [];
                lastMessageId = null;

                // Update credits display if returned
                if (data.data.credits_remaining !== undefined) {
                    creditsInfo.remaining = data.data.credits_remaining;
                    renderCredits();
                }

                updateUIState();
                clearChatMessages();
                startPolling();
            } else {
                alert('Error: ' + (data.message || 'Failed to create session'));
            }
        } catch (error) {
            console.error('Failed to create session:', error);
            alert('Error al crear la sesión: ' + error.message);
        }
    }

    async function endSession() {
        if (!state.sessionId) return;

        console.log('Ending session:', state.sessionId);

        stopPolling();

        try {
            await apiCall(routes.end, { session_id: state.sessionId });

            state.isSessionActive = false;
            state.isReady = true;
            state.sessionId = null;
            state.messages = [];
            lastMessageId = null;

            updateUIState();
            // Re-render credits to refresh usage
            renderCredits();
        } catch (error) {
            console.error('Failed to end session:', error);
        }
    }

    async function clearChat() {
        if (!state.sessionId) return;

        try {
            await apiCall(routes.clear, { session_id: state.sessionId });
            state.messages = [];
            clearChatMessages();
        } catch (error) {
            console.error('Failed to clear chat:', error);
        }
    }

    // ============================================
    // POLLING
    // ============================================

    let pollingInterval = null;
    let lastMessageId = null;

    function startPolling() {
        if (pollingInterval) return;

        pollingInterval = setInterval(async () => {
            if (!state.sessionId) {
                stopPolling();
                return;
            }

            try {
                const url = new URL(routes.poll, window.location.origin);
                url.searchParams.append('session_id', state.sessionId);
                if (lastMessageId) {
                    url.searchParams.append('last_message_id', lastMessageId);
                }

                const response = await fetch(url, {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                const data = await response.json();

                if (data.success && data.data.messages && data.data.messages.length > 0) {
                    data.data.messages.forEach(msg => {
                        // Check if message already exists
                        const exists = state.messages.find(m => m.id === msg.id);
                        if (!exists) {
                            state.messages.push(msg);
                            if (msg.direction === 'outgoing') {
                                updateDebugPanel(msg);
                            }
                            lastMessageId = msg.id;
                        }
                    });
                    renderMessages();
                }
            } catch (error) {
                console.error('Polling error:', error);
            }
        }, 2000);
    }

    function stopPolling() {
        if (pollingInterval) {
            clearInterval(pollingInterval);
            pollingInterval = null;
        }
    }

    // ============================================
    // MESSAGES
    // ============================================

    async function sendMessage() {
        const content = elements.messageInput.value.trim();
        if (!content || !state.isSessionActive) return;

        elements.messageInput.value = '';
        elements.messageInput.disabled = true;
        elements.btnSend.disabled = true;
        showTypingIndicator(true);

        console.log('Sending message:', { session_id: state.sessionId, message: content });

        try {
            const data = await apiCall(routes.send, {
                session_id: state.sessionId,
                message: content
            });

            console.log('Response:', data);

            if (data.success && data.data.messages) {
                console.log('Messages received:', data.data.messages.length);

                // Clear existing messages and replace with fresh data from server
                state.messages = [];
                data.data.messages.forEach(msg => {
                    state.messages.push(msg);
                    if (msg.direction === 'outgoing') {
                        updateDebugPanel(msg);
                    }
                    if (!lastMessageId || msg.id > lastMessageId) {
                        lastMessageId = msg.id;
                    }
                });
                renderMessages();
            } else {
                console.error('Error response:', data);
                alert('Error: ' + (data.message || 'Failed to get response'));
            }
        } catch (error) {
            console.error('Failed to send message:', error);
            alert('Error de conexión: ' + error.message);
        } finally {
            elements.messageInput.disabled = false;
            elements.btnSend.disabled = false;
            showTypingIndicator(false);
            elements.messageInput.focus();
        }
    }

    function renderMessages() {
        if (state.messages.length === 0) {
            clearChatMessages();
            return;
        }

        elements.chatMessages.innerHTML = state.messages.map(msg => {
            if (!msg || !msg.content) return '';

            const isIncoming = msg.direction === 'incoming';
            const bubbleClass = isIncoming ? 'lw-message-incoming' : 'lw-message-outgoing';
            const checkIcon = !isIncoming ? '<i class="fas fa-check-double text-primary ml-1"></i>' : '';

            return `
                <div class="d-flex">
                    <div class="lw-message-bubble ${bubbleClass}">
                        <div>${formatMessage(escapeHtml(msg.content))}</div>
                        ${msg.created_at ? `
                            <div class="lw-message-time">
                                ${formatTime(msg.created_at)}${checkIcon}
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;
        }).join('');

        scrollToBottom();
    }

    function clearChatMessages() {
        elements.chatMessages.innerHTML = `
            <div class="text-center text-muted py-5">
                <i class="fas fa-comments fa-3x mb-3"></i>
                <p>${state.isSessionActive ? '¡Envía un mensaje para comenzar!' : 'Ingresa los datos del cliente y presiona Enter para iniciar la simulación'}</p>
                <small>El AI Agent responderá usando el mismo pipeline que WhatsApp</small>
            </div>
        `;
    }

    function showTypingIndicator(show) {
        if (show) {
            elements.typingIndicator.classList.remove('lw-hidden');
        } else {
            elements.typingIndicator.classList.add('lw-hidden');
        }
    }

    function scrollToBottom() {
        elements.chatMessages.scrollTop = elements.chatMessages.scrollHeight;
    }

    // ============================================
    // DEBUG PANEL
    // ============================================

    function updateDebugPanel(message) {
        if (!message) {
            elements.debugContent.innerHTML = `
                <div class="text-muted">
                    <small>Envía un mensaje para ver info de debug...</small>
                </div>
            `;
            return;
        }

        let html = '';

        // Response Info
        if (message.debug_info) {
            const debug = message.debug_info;
            html += `
                <div class="lw-debug-section">
                    <h4><i class="fas fa-info-circle"></i> Última Respuesta</h4>
                    <div class="lw-debug-item">
                        <small>Tokens Usados: <span class="json-number">${debug.tokens_used || 'N/A'}</span></small>
                    </div>
                    <div class="lw-debug-item">
                        <small>Tiempo de Procesamiento: <span class="json-number">${(debug.processing_time || 0) + 'ms'}</span></small>
                    </div>
                </div>
            `;
        }

        // Tools
        if (message.tools_executed && message.tools_executed.length > 0) {
            html += `
                <div class="lw-debug-section">
                    <h4><i class="fas fa-cogs"></i> Tools Ejecutadas</h4>
                    ${message.tools_executed.map(tool => `<span class="lw-tool-badge">${escapeHtml(tool)}</span>`).join('')}
                </div>
            `;
        }

        // API Calls
        if (message.api_calls && message.api_calls.length > 0) {
            html += `
                <div class="lw-debug-section">
                    <h4><i class="fas fa-exchange-alt"></i> Llamadas API</h4>
                    ${message.api_calls.map(api => `
                        <div class="lw-debug-item">
                            <span class="lw-api-badge">${api.method || 'GET'}</span>
                            <small class="text-white-50">${escapeHtml(api.endpoint)}</small>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        // Intention
        if (message.intention_detected) {
            html += `
                <div class="lw-debug-section">
                    <h4><i class="fas fa-brain"></i> Intención</h4>
                    <div class="lw-debug-item">
                        <span class="badge bg-primary">${escapeHtml(message.intention_detected)}</span>
                    </div>
                </div>
            `;
        }

        elements.debugContent.innerHTML = html || `
            <div class="text-muted">
                <small>No hay información de debug disponible</small>
            </div>
        `;
    }

    // ============================================
    // UI STATE
    // ============================================

    function updateUIState() {
        // Status badges
        if (state.isSessionActive) {
            elements.statusActive.classList.remove('lw-hidden');
            elements.statusInactive.classList.add('lw-hidden');
        } else {
            elements.statusActive.classList.add('lw-hidden');
            elements.statusInactive.classList.remove('lw-hidden');
        }

        // Customer info hint
        if (state.isSessionActive) {
            elements.customerInfoHint.classList.remove('lw-hidden');
            elements.customerPhone.disabled = true;
            elements.customerName.disabled = true;
        } else {
            elements.customerInfoHint.classList.add('lw-hidden');
            elements.customerPhone.disabled = !state.isReady;
            elements.customerName.disabled = !state.isReady;
        }

        // Header - always show vendor info for vendor-console
        elements.headerVendorName.textContent = 'AI Agent Simulator';
        if (state.isSessionActive || state.isReady) {
            elements.headerCustomerInfo.classList.remove('lw-hidden');
            elements.headerCustomerName.textContent = state.customerName;
            elements.headerCustomerPhone.textContent = state.customerPhone;
        } else {
            elements.headerCustomerInfo.classList.add('lw-hidden');
        }

        // Buttons
        elements.btnClearChat.disabled = !state.isSessionActive;
        elements.btnEndSession.disabled = !state.isSessionActive;
        elements.messageInput.disabled = !state.isSessionActive;
        elements.btnSend.disabled = !state.isSessionActive;
    }

    // ============================================
    // EVENT LISTENERS
    // ============================================

    function initEventListeners() {
        // Customer info
        elements.customerPhone.addEventListener('change', (e) => {
            state.customerPhone = e.target.value.trim();
        });

        elements.customerName.addEventListener('change', (e) => {
            state.customerName = e.target.value.trim();
        });

        // Chat input
        elements.messageInput.addEventListener('keyup', (e) => {
            if (e.key === 'Enter' && !elements.messageInput.disabled) {
                sendMessage();
            }
        });

        elements.btnSend.addEventListener('click', sendMessage);

        // Session buttons
        elements.btnClearChat.addEventListener('click', clearChat);
        elements.btnEndSession.addEventListener('click', endSession);
    }

    // ============================================
    // INITIALIZATION
    // ============================================

    function init() {
        console.log('Simulator init');
        initEventListeners();
        loadVendors();
        updateUIState();
    }

    // Start
    init();

})();
</script>

@endsection
