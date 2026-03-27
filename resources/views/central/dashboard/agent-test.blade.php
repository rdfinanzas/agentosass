@extends('layouts.app', ['title' => 'Test AI Agent'])

@section('no-plan-alert')
@endsection

@section('content')



    <div class="lw-agent-test-wrapper" style="padding-top: 3rem;">
        <!-- Header -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h3 class="mb-0">
                            <i class="fas fa-robot text-primary"></i> Test AI Agent
                            <span class="badge bg-primary ml-2">Direct Chat</span>
                        </h3>
                        <p class="text-muted mb-0 mt-2">
                            Chatea directamente con tu AI Agent para probarlo antes de conectar WhatsApp, Messenger o
                            Instagram.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Layout -->
        <div class="lw-test-layout">
            <!-- Left Sidebar: Credits Info -->
            <div class="lw-test-sidebar">
                <div class="lw-credits-card">
                    <div class="lw-credits-title">
                        <i class="fas fa-coins text-warning"></i> Tu Plan
                    </div>
                    <div class="lw-credits-value">
                        {{ $creditsInfo['plan_name'] ?? 'Start' }}
                    </div>
                    <small class="text-muted">Créditos del simulador</small>
                </div>

                <!-- Tokens de la Sesión Actual (Tiempo Real) -->
                <div class="lw-credits-card"
                    style="border: 2px solid #667eea; background: linear-gradient(135deg, #f8f9ff 0%, #fff 100%);">
                    <div class="lw-credits-title">
                        <i class="fas fa-bolt text-primary"></i> Esta Sesión
                        <span class="badge badge-primary ml-1" id="sessionMessageCount">0 msgs</span>
                    </div>
                    <div class="lw-credits-value text-primary" id="sessionTokensUsed">
                        0
                        <small class="text-muted">tokens</small>
                    </div>
                    <div class="lw-progress-bar">
                        <div class="lw-progress-fill" id="sessionProgressFill" style="width: 0%"></div>
                    </div>
                    <small class="text-muted d-block mt-2">
                        <i class="fas fa-info-circle"></i> Se actualiza en tiempo real
                    </small>
                </div>

                <div class="lw-credits-card">
                    <div class="lw-credits-title">Límite Mensual</div>
                    <div class="lw-credits-value">
                        {{ $creditsInfo['limit'] === -1 ? 'Ilimitado' : number_format($creditsInfo['limit']) }}
                        <small class="text-muted">tokens</small>
                    </div>
                </div>

                <div class="lw-credits-card">
                    <div class="lw-credits-title">Usados este mes</div>
                    <div class="lw-credits-value">
                        <span id="monthlyUsed">{{ number_format($creditsInfo['used']) }}</span>
                        <small class="text-muted">tokens</small>
                    </div>
                </div>

                <div class="lw-credits-card">
                    <div class="lw-credits-title">Restantes</div>
                    <div class="lw-credits-value {{ $creditsInfo['is_exhausted'] ? 'text-danger' : ($creditsInfo['is_near_limit'] ? 'text-warning' : 'text-success') }}"
                        id="remainingCredits">
                        {{ $creditsInfo['remaining'] === -1 ? 'Ilimitado' : number_format($creditsInfo['remaining']) }}
                        <small class="text-muted">tokens</small>
                    </div>
                    <div class="lw-progress-bar">
                        <div class="lw-progress-fill" id="monthlyProgressFill"
                            style="width: {{ min($creditsInfo['percentage'], 100) }}%"></div>
                    </div>
                    @if($creditsInfo['is_exhausted'])
                        <div class="text-danger small mt-2">
                            <i class="fas fa-exclamation-triangle"></i> ¡Créditos agotados! Actualiza tu plan.
                        </div>
                    @endif
                </div>

                <!-- Indicador de Estado -->
                <div class="lw-credits-card" id="statusCard" style="display: none;">
                    <div class="lw-credits-title">
                        <i class="fas fa-circle-notch fa-spin text-primary"></i> Procesando...
                    </div>
                    <div class="lw-credits-value" id="processingTokens">
                        <small class="text-muted">Consumiendo tokens...</small>
                    </div>
                </div>
            </div>

            <!-- Right: Chat Area -->
            <div class="lw-test-chat">
                <!-- Chat Header -->
                <div class="lw-test-chat-header">
                    <div>
                        <span class="font-weight-bold">
                            <i class="fas fa-robot"></i> {{ $agents->first()?->name ?? 'Tu AI Agent' }}
                        </span>
                        <small class="d-block text-white-50">Testing mode - Direct connection</small>
                    </div>
                    <button class="btn btn-outline-light btn-sm" id="btnClear">
                        <i class="fas fa-eraser"></i> Limpiar
                    </button>
                </div>

                <!-- Chat Messages -->
                <div class="lw-test-chat-messages" id="chatMessages">
                    <div class="lw-empty-state">
                        <i class="fas fa-comments"></i>
                        <p>¡Escribe un mensaje para probar tu AI Agent!</p>
                        <small>Tu respuesta será generada directamente por la IA</small>
                    </div>
                </div>

                <!-- Typing Indicator -->
                <div id="typingIndicator" class="lw-typing-indicator" style="display: none;">
                    <div class="lw-message-bubble lw-message-agent">
                        <div class="lw-typing-indicator">
                            <div class="lw-typing-dot"></div>
                            <div class="lw-typing-dot"></div>
                            <div class="lw-typing-dot"></div>
                        </div>
                    </div>
                </div>

                <!-- Chat Input -->
                <div class="lw-test-chat-input">
                    <input type="text" class="lw-test-input" id="messageInput" placeholder="Escribe tu mensaje aquí..."
                        autocomplete="off">
                    <button class="lw-test-send-btn" id="btnSend">
                        <i class="fas fa-paper-plane"></i> Enviar
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('head')
    <style>
        .lw-agent-test-wrapper {
            padding: 20px;
            min-height: calc(100vh - 100px);
        }

        .lw-agent-test-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .lw-test-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 1rem;
            height: calc(100vh - 200px);
        }

        .lw-test-sidebar {
            background: #f8f9fa;
            border-radius: 8px;
            overflow-y: auto;
            padding: 16px;
        }

        .lw-test-chat {
            background: #fff;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #dee2e6;
        }

        .lw-test-chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .lw-test-chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #f5f7fb;
        }

        .lw-test-chat-input {
            background: #fff;
            padding: 16px;
            display: flex;
            gap: 12px;
            border-top: 1px solid #dee2e6;
        }

        .lw-test-input {
            flex: 1;
            border: 1px solid #ced4da;
            border-radius: 8px;
            padding: 12px 16px;
            outline: none;
            font-size: 14px;
        }

        .lw-test-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .lw-test-send-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .lw-test-send-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .lw-test-send-btn:disabled {
            background: #adb5bd;
            cursor: not-allowed;
        }

        .lw-message-bubble {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 16px;
            margin-bottom: 12px;
            word-wrap: break-word;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .lw-message-user {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 4px;
        }

        .lw-message-agent {
            background: white;
            color: #333;
            border: 1px solid #e9ecef;
            border-bottom-left-radius: 4px;
        }

        .lw-message-meta {
            font-size: 11px;
            margin-top: 4px;
            opacity: 0.7;
        }

        .lw-typing-indicator {
            display: flex;
            gap: 4px;
            padding: 12px 16px;
        }

        .lw-typing-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #adb5bd;
            animation: bounce 1.4s infinite ease-in-out;
        }

        .lw-typing-dot:nth-child(1) {
            animation-delay: -0.32s;
        }

        .lw-typing-dot:nth-child(2) {
            animation-delay: -0.16s;
        }

        @keyframes bounce {

            0%,
            80%,
            100% {
                transform: scale(0.8);
                opacity: 0.5;
            }

            40% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .lw-credits-card {
            background: white;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
            border: 1px solid #e9ecef;
        }

        .lw-credits-title {
            font-size: 12px;
            color: #6c757d;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .lw-credits-value {
            font-size: 24px;
            font-weight: 700;
            color: #495057;
        }

        .lw-progress-bar {
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 8px;
        }

        .lw-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            transition: width 0.3s ease;
        }

        .lw-empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .lw-empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
    </style>
@endpush
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        'use strict';

        const state = {
            isProcessing: false,
            conversationHistory: [],
            sessionTokensUsed: 0,
            sessionMessageCount: 0,
            monthlyUsed: {{ json_encode($creditsInfo['used'] ?? 0) }},
            monthlyRemaining: {{ json_encode($creditsInfo['remaining'] ?? 0) }},
            monthlyLimit: {{ json_encode($creditsInfo['limit'] ?? 0) }}
        };

        const elements = {
            chatMessages: document.getElementById('chatMessages'),
            messageInput: document.getElementById('messageInput'),
            btnSend: document.getElementById('btnSend'),
            btnClear: document.getElementById('btnClear'),
            typingIndicator: document.getElementById('typingIndicator'),
            sessionTokensUsed: document.getElementById('sessionTokensUsed'),
            sessionMessageCount: document.getElementById('sessionMessageCount'),
            sessionProgressFill: document.getElementById('sessionProgressFill'),
            monthlyUsed: document.getElementById('monthlyUsed'),
            monthlyProgressFill: document.getElementById('monthlyProgressFill'),
            remainingCredits: document.getElementById('remainingCredits'),
            statusCard: document.getElementById('statusCard'),
            processingTokens: document.getElementById('processingTokens')
        };

        const routes = {
            send: '{{ route('vendor.agent.test.send') }}',
            clear: '{{ route('vendor.agent.test.clear') }}'
        };

        const csrfToken = '{{ csrf_token() }}';

        // Actualizar tokens en tiempo real
        function updateTokensDisplay(tokensUsedThisMessage) {
            state.sessionTokensUsed += tokensUsedThisMessage;
            state.sessionMessageCount++;
            state.monthlyUsed += tokensUsedThisMessage;
            if (state.monthlyRemaining > 0) {
                state.monthlyRemaining -= tokensUsedThisMessage;
            }

            // Actualizar sesión
            elements.sessionTokensUsed.innerHTML = `${state.sessionTokensUsed.toLocaleString()}<small class="text-muted">tokens</small>`;
            elements.sessionMessageCount.textContent = `${state.sessionMessageCount} msgs`;

            // Barra de progreso de sesión (escala visual: 0-5000 tokens para llenar)
            const sessionProgress = Math.min((state.sessionTokensUsed / 5000) * 100, 100);
            elements.sessionProgressFill.style.width = sessionProgress + '%';

            // Actualizar mensual
            if (elements.monthlyUsed) {
                elements.monthlyUsed.textContent = state.monthlyUsed.toLocaleString();
            }

            // Calcular porcentaje mensual
            let monthlyProgress = 0;
            if (state.monthlyLimit > 0) {
                monthlyProgress = (state.monthlyUsed / state.monthlyLimit) * 100;
            }
            elements.monthlyProgressFill.style.width = Math.min(monthlyProgress, 100) + '%';

            // Actualizar restantes
            if (state.monthlyRemaining !== -1) {
                elements.remainingCredits.innerHTML = `${state.monthlyRemaining.toLocaleString()}<small class="text-muted">tokens</small>`;
                // Cambiar color según lo que quede
                const percentage = (state.monthlyRemaining / state.monthlyLimit) * 100;
                elements.remainingCredits.className = 'lw-credits-value ' +
                    (percentage < 10 ? 'text-danger' : (percentage < 25 ? 'text-warning' : 'text-success'));
            }
        }

        // Mostrar indicador de procesamiento con animación
        function showProcessingIndicator(show, estimatedTokens = 0) {
            elements.statusCard.style.display = show ? 'block' : 'none';
            if (show && estimatedTokens > 0) {
                elements.processingTokens.innerHTML = `<small class="text-muted">~${estimatedTokens} tokens estimados</small>`;
            }
        }

        // Animación de conteo de tokens mientras se procesa
        function animateTokenCount(targetTokens) {
            if (targetTokens <= 0) return;

            let current = state.sessionTokensUsed;
            const increment = Math.ceil(targetTokens / 20); // 20 pasos
            const interval = setInterval(() => {
                current += increment;
                if (current >= state.sessionTokensUsed + targetTokens) {
                    current = state.sessionTokensUsed + targetTokens;
                    clearInterval(interval);
                }
                elements.sessionTokensUsed.innerHTML = `${current.toLocaleString()}<small class="text-muted">tokens</small>`;
            }, 100);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatMessage(content) {
            return content.replace(/\n/g, '<br>');
        }

        function scrollToBottom() {
            elements.chatMessages.scrollTop = elements.chatMessages.scrollHeight;
        }

        function addMessage(content, isUser, tokensUsed = 0) {
            const bubble = document.createElement('div');
            bubble.className = 'lw-message-bubble ' + (isUser ? 'lw-message-user' : 'lw-message-agent');

            // Animación de entrada
            bubble.style.opacity = '0';
            bubble.style.transform = 'translateY(10px)';

            bubble.innerHTML = `
            ${formatMessage(escapeHtml(content))}
            ${tokensUsed > 0 ? `<div class="lw-message-meta"><i class="fas fa-bolt"></i> ${tokensUsed.toLocaleString()} tokens</div>` : ''}
        `;
            elements.chatMessages.appendChild(bubble);

            // Animar entrada
            requestAnimationFrame(() => {
                bubble.style.transition = 'opacity 0.3s, transform 0.3s';
                bubble.style.opacity = '1';
                bubble.style.transform = 'translateY(0)';
            });

            scrollToBottom();
        }

        function showTyping(show) {
            elements.typingIndicator.style.display = show ? 'block' : 'none';
            if (show) scrollToBottom();
        }

        function setProcessing(processing) {
            state.isProcessing = processing;
            elements.messageInput.disabled = processing;
            elements.btnSend.disabled = processing;
            showProcessingIndicator(processing);
        }

        async function sendMessage() {
            const message = elements.messageInput.value.trim();
            if (!message || state.isProcessing) return;

            // Estimar tokens del mensaje (aprox 4 caracteres = 1 token)
            const estimatedTokens = Math.ceil(message.length / 4);

            // Remove empty state if exists
            const emptyState = elements.chatMessages.querySelector('.lw-empty-state');
            if (emptyState) emptyState.remove();

            // Add user message to history and UI
            state.conversationHistory.push({ role: 'user', content: message });
            addMessage(message, true);
            elements.messageInput.value = '';

            // Show typing and disable input
            showTyping(true);
            setProcessing(true);

            // Mostrar estimación de tokens mientras se procesa
            showProcessingIndicator(true, estimatedTokens);

            try {
                const response = await fetch(routes.send, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        message: message,
                        history: state.conversationHistory
                    })
                });

                const data = await response.json();

                if (data.success) {
                    // Add agent response to history and UI
                    const agentResponse = data.data.agent_response;
                    const tokensUsed = data.data.tokens_used || 0;
                    state.conversationHistory.push({ role: 'assistant', content: agentResponse });

                    // Actualizar display de tokens
                    updateTokensDisplay(tokensUsed);

                    addMessage(
                        agentResponse,
                        false,
                        tokensUsed
                    );
                } else {
                    addMessage('Error: ' + (data.error || 'No se pudo procesar el mensaje'), false);
                }
            } catch (error) {
                console.error('Error:', error);
                addMessage('Error de conexión: ' + error.message, false);
            } finally {
                showTyping(false);
                setProcessing(false);
                showProcessingIndicator(false);
                elements.messageInput.focus();
            }
        }

        async function clearChat() {
            // Limpiar historial y estado
            state.conversationHistory = [];

            elements.chatMessages.innerHTML = `
            <div class="lw-empty-state">
                <i class="fas fa-comments"></i>
                <p>¡Escribe un mensaje para probar tu AI Agent!</p>
                <small>El agente recordará el contexto de la conversación</small>
            </div>
        `;
        }

        // Event listeners - verificar que los elementos existan
        if (elements.messageInput) {
            elements.messageInput.addEventListener('keyup', (e) => {
                if (e.key === 'Enter') sendMessage();
            });
        }
        if (elements.btnSend) {
            elements.btnSend.addEventListener('click', sendMessage);
        }
        if (elements.btnClear) {
            elements.btnClear.addEventListener('click', clearChat);
        }

        // Focus input on load
        if (elements.messageInput) {
            elements.messageInput.focus();
        }

        // Actualizar créditos restantes cada 30 segundos (por si se usan en otra pestaña)
        setInterval(() => {
            fetch('{{ route('vendor.agent.test.credits') }}', {
                headers: {
                    'Accept': 'application/json'
                }
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data) {
                        state.monthlyRemaining = data.data.remaining;
                        state.monthlyUsed = data.data.used;
                        if (elements.monthlyUsed) {
                            elements.monthlyUsed.textContent = state.monthlyUsed.toLocaleString();
                        }
                        elements.remainingCredits.innerHTML = `${state.monthlyRemaining.toLocaleString()}<small class="text-muted">tokens</small>`;
                    }
                })
                .catch(err => console.log('Error actualizando créditos:', err));
        }, 30000);
    });
</script>
@endpush