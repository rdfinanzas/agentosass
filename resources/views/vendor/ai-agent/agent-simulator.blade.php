@extends('layouts.app')

@section('title', __('AI Agent Simulator'))

@push('head')
<style>
    /* Simulator Layout */
    .simulator-container {
        display: flex;
        gap: 1rem;
        height: calc(100vh - 180px);
        min-height: 600px;
    }

    /* Left Column - Configuration */
    .simulator-config {
        flex: 0 0 280px;
        background: #f8f9fa;
        border-radius: 8px;
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    /* Center Column - Chat */
    .simulator-chat {
        flex: 1;
        background: white;
        border-radius: 8px;
        display: flex;
        flex-direction: column;
        border: 1px solid #dee2e6;
        overflow: hidden;
    }

    /* Right Column - Debug */
    .simulator-debug {
        flex: 0 0 320px;
        background: #f8f9fa;
        border-radius: 8px;
        padding: 1.5rem;
        overflow-y: auto;
        font-size: 0.85rem;
    }

    /* Chat Area */
    .chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .chat-message {
        max-width: 80%;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        position: relative;
    }

    .chat-message.user {
        align-self: flex-end;
        background: #007bff;
        color: white;
    }

    .chat-message.assistant {
        align-self: flex-start;
        background: #e9ecef;
        color: #212529;
    }

    .chat-input-area {
        padding: 1rem;
        border-top: 1px solid #dee2e6;
        background: #f8f9fa;
    }

    /* Credits Display */
    .credits-display {
        background: white;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1rem;
    }

    .credits-bar {
        height: 8px;
        background: #e9ecef;
        border-radius: 4px;
        overflow: hidden;
        margin-top: 0.5rem;
    }

    .credits-bar-fill {
        height: 100%;
        background: linear-gradient(90deg, #28a745, #20c997);
        transition: width 0.3s ease;
    }

    .credits-bar-fill.warning {
        background: linear-gradient(90deg, #ffc107, #fd7e14);
    }

    .credits-bar-fill.danger {
        background: linear-gradient(90deg, #dc3545, #c82333);
    }

    /* Alert Banner */
    .credits-alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1rem;
    }

    .credits-alert.warning {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        color: #856404;
    }

    .credits-alert.danger {
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
    }

    /* Debug Panel */
    .debug-section {
        background: white;
        border-radius: 6px;
        padding: 0.75rem;
        margin-bottom: 0.75rem;
    }

    .debug-section h6 {
        margin-bottom: 0.5rem;
        color: #495057;
        font-weight: 600;
    }

    .debug-item {
        padding: 0.25rem 0;
        border-bottom: 1px solid #e9ecef;
    }

    .debug-item:last-child {
        border-bottom: none;
    }

    .debug-label {
        color: #6c757d;
        font-size: 0.8rem;
    }

    .debug-value {
        color: #212529;
        font-weight: 500;
    }

    /* Tool Call Badge */
    .tool-badge {
        display: inline-block;
        background: #17a2b8;
        color: white;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.75rem;
        margin: 0.25rem;
    }

    /* Session List */
    .session-item {
        background: white;
        border-radius: 6px;
        padding: 0.75rem;
        margin-bottom: 0.5rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .session-item:hover {
        background: #e9ecef;
    }

    .session-item.active {
        background: #007bff;
        color: white;
    }

    /* Typing Indicator */
    .typing-indicator {
        display: flex;
        gap: 0.25rem;
        padding: 0.5rem;
    }

    .typing-indicator span {
        width: 8px;
        height: 8px;
        background: #6c757d;
        border-radius: 50%;
        animation: typing 1.4s infinite;
    }

    .typing-indicator span:nth-child(2) {
        animation-delay: 0.2s;
    }

    .typing-indicator span:nth-child(3) {
        animation-delay: 0.4s;
    }

    @keyframes typing {
        0%, 60%, 100% {
            transform: translateY(0);
        }
        30% {
            transform: translateY(-10px);
        }
    }

    /* Stats Cards */
    .stat-card {
        background: white;
        border-radius: 6px;
        padding: 0.75rem;
        text-align: center;
        margin-bottom: 0.5rem;
    }

    .stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #007bff;
    }

    .stat-label {
        font-size: 0.75rem;
        color: #6c757d;
    }
</style>
@endpush

@section('content')
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4">{{ __('AI Agent Simulator') }}</h2>
            <p class="text-muted mb-0">{{ __('Test your AI agent in a safe sandbox environment') }}</p>
        </div>
        <button type="button" class="btn btn-outline-primary" onclick="location.reload()">
            <i class="fas fa-redo"></i> {{ __('New Session') }}
        </button>
    </div>

    @if($creditsInfo['is_exhausted'])
    <div class="credits-alert danger">
        <div class="d-flex align-items-start">
            <i class="fas fa-exclamation-triangle fa-lg mr-3 mt-1"></i>
            <div>
                <h6 class="font-weight-bold">{{ __('Monthly limit reached') }}</h6>
                <p class="mb-2">{{ __('You have used all your monthly simulator tokens.') }}</p>
                <p class="mb-0">
                    <strong>{{ __('Plan:') }} {{ $creditsInfo['plan_name'] }}</strong> |
                    {{ __('Limit:') }} {{ $creditsInfo['limit'] === -1 ? __('Unlimited') : number_format($creditsInfo['limit']) }}
                </p>
                <hr class="my-2">
                <a href="{{ route('vendor.subscription') }}" class="btn btn-danger btn-sm">
                    {{ __('Upgrade Plan') }}
                </a>
            </div>
        </div>
    </div>
    @elseif($creditsInfo['is_near_limit'])
    <div class="credits-alert warning">
        <div class="d-flex align-items-start">
            <i class="fas fa-exclamation-circle fa-lg mr-3 mt-1"></i>
            <div>
                <h6 class="font-weight-bold">{{ __('You are approaching your monthly limit') }}</h6>
                <p class="mb-2">
                    {{ __('Used:') }} {{ number_format($creditsInfo['used']) }}
                    / {{ number_format($creditsInfo['limit']) }}
                    ({{ number_format($creditsInfo['percentage'], 1) }}%)
                </p>
                <a href="{{ route('vendor.subscription') }}" class="btn btn-warning btn-sm">
                    {{ __('Upgrade Plan') }}
                </a>
            </div>
        </div>
    </div>
    @endif

    <div class="simulator-container">
        <!-- Left Column - Configuration -->
        <div class="simulator-config">
            <!-- Agent Selection -->
            <div>
                <label class="font-weight-bold">{{ __('AI Agent') }}</label>
                <select id="agentSelect" class="form-control mt-2">
                    <option value="">{{ __('Select an agent...') }}</option>
                    @foreach($agents as $agent)
                    <option value="{{ $agent->id }}" {{ $selectedAgentId == $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Mode Selection -->
            <div>
                <label class="font-weight-bold">{{ __('Mode') }}</label>
                <div class="mt-2">
                    <div class="custom-control custom-radio">
                        <input type="radio" id="modeSandbox" name="mode" value="sandbox" class="custom-control-input" checked>
                        <label class="custom-control-label" for="modeSandbox">
                            <strong>{{ __('Sandbox') }}</strong>
                            <small class="d-block text-muted">{{ __('No data saved') }}</small>
                        </label>
                    </div>
                    <div class="custom-control custom-radio mt-2">
                        <input type="radio" id="modePreview" name="mode" value="preview" class="custom-control-input">
                        <label class="custom-control-label" for="modePreview">
                            <strong>{{ __('Preview') }}</strong>
                            <small class="d-block text-muted">{{ __('Testing mode') }}</small>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Credits Display -->
            <div class="credits-display">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-weight-bold">{{ __('Credits') }}</span>
                    <small class="text-muted">{{ $creditsInfo['month'] }}</small>
                </div>
                <div class="credits-bar">
                    <div class="credits-bar-fill @if($creditsInfo['is_near_limit']) warning @elseif($creditsInfo['is_exhausted']) danger @endif"
                         style="width: {{ min(100, $creditsInfo['percentage']) }}%">
                    </div>
                </div>
                <div class="d-flex justify-content-between mt-1">
                    <small>
                        @if($creditsInfo['limit'] === -1)
                        {{ __('Unlimited') }}
                        @else
                        {{ number_format($creditsInfo['used']) }} / {{ number_format($creditsInfo['limit']) }}
                        @endif
                    </small>
                    <small>{{ number_format($creditsInfo['percentage'], 1) }}%</small>
                </div>
            </div>

            <!-- Session Stats -->
            <div class="stat-card">
                <div class="stat-value" id="messageCount">0</div>
                <div class="stat-label">{{ __('Messages') }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="tokenCount">0</div>
                <div class="stat-label">{{ __('Tokens') }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="toolCount">0</div>
                <div class="stat-label">{{ __('Tools') }}</div>
            </div>

            <!-- Active Sessions -->
            @if($activeSessions->count() > 0)
            <div class="mt-auto">
                <label class="font-weight-bold">{{ __('Recent Sessions') }}</label>
                <div class="mt-2" style="max-height: 200px; overflow-y: auto;">
                    @foreach($activeSessions as $s)
                    <div class="session-item" data-session="{{ $s->id }}">
                        <small class="d-block">{{ $s->aiAgent->name ?? 'Unknown' }}</small>
                        <small class="d-block text-muted">{{ $s->created_at->diffForHumans() }}</small>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <!-- Center Column - Chat -->
        <div class="simulator-chat">
            <!-- Chat Header -->
            <div class="p-3 border-bottom">
                <h6 class="mb-0">
                    <i class="fas fa-robot text-primary mr-2"></i>
                    <span id="chatAgentName">{{ __('Select an agent to start') }}</span>
                </h6>
            </div>

            <!-- Chat Messages -->
            <div class="chat-messages" id="chatMessages">
                <div class="text-center text-muted mt-5">
                    <i class="fas fa-comments fa-3x mb-3"></i>
                    <p>{{ __('Select an AI agent and start chatting') }}</p>
                </div>
            </div>

            <!-- Typing Indicator (hidden by default) -->
            <div class="px-3 pb-2" id="typingIndicator" style="display: none;">
                <div class="chat-message assistant typing-indicator">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>

            <!-- Chat Input -->
            <div class="chat-input-area">
                <div class="input-group">
                    <input type="text" class="form-control" id="messageInput"
                           placeholder="{{ __('Type your message...') }}"
                           disabled>
                    <div class="input-group-append">
                        <button class="btn btn-primary" id="sendButton" type="button" disabled>
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
                <small class="text-muted mt-1 d-block" id="sessionInfo"></small>
            </div>
        </div>

        <!-- Right Column - Debug Panel -->
        <div class="simulator-debug">
            <h6 class="font-weight-bold mb-3">
                <i class="fas fa-bug mr-2"></i>{{ __('Debug Panel') }}
            </h6>

            <div id="debugContent">
                <p class="text-muted text-center mt-5">
                    {{ __('Debug information will appear here') }}
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
    let currentSession = null;
    let currentAgentId = null;

    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        // Check if there's a selected agent from URL and auto-enable
        const selectedOption = $('#agentSelect').find('option:selected');
        if (selectedOption.val()) {
            currentAgentId = selectedOption.val();
            const agentName = selectedOption.text();
            $('#chatAgentName').text(agentName);
            $('#messageInput').prop('disabled', false);
            $('#sendButton').prop('disabled', false);
            createNewSession();
        }

        // Agent selection
        $('#agentSelect').on('change', function() {
            currentAgentId = $(this).val();
            if (currentAgentId) {
                const agentName = $(this).find('option:selected').text();
                $('#chatAgentName').text(agentName);
                $('#messageInput').prop('disabled', false);
                $('#sendButton').prop('disabled', false);
                createNewSession();
            }
        });

        // Send message
        $('#sendButton').on('click', sendMessage);
        $('#messageInput').on('keypress', function(e) {
            if (e.which === 13 && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
    });

    function createNewSession() {
        if (!currentAgentId) return;

        const mode = $('input[name="mode"]:checked').val();

        $.ajax({
            url: '{{ route("vendor.ai-agent-simulator.create-session") }}',
            method: 'POST',
            data: {
                agent_id: currentAgentId,
                mode: mode
            },
            success: function(response) {
                console.log('Session response:', response);
                if (response.success && response.session) {
                    currentSession = response.session;
                    $('#sessionInfo').text('Session: ' + currentSession.session_id);
                    $('#chatMessages').empty();
                    $('#debugContent').html('<p class="text-muted text-center mt-5">{{ __("Debug information will appear here") }}</p>');
                    resetStats();
                } else {
                    showAlert(response.error || '{{ __("Error creating session") }}', 'danger');
                }
            },
            error: function(xhr) {
                console.log('Session error:', xhr);
                showAlert(xhr.responseJSON?.error || '{{ __("Error creating session") }}', 'danger');
            }
        });
    }

    function sendMessage() {
        const message = $('#messageInput').val().trim();
        if (!message || !currentSession) return;

        // Add user message to chat
        addChatMessage('user', message);
        $('#messageInput').val('');

        // Show typing indicator
        $('#typingIndicator').show();
        scrollToBottom();

        $.ajax({
            url: '{{ route("vendor.ai-agent-simulator.send") }}',
            method: 'POST',
            data: {
                session_id: currentSession.id,
                message: message
            },
            success: function(response) {
                $('#typingIndicator').hide();

                // Add assistant message
                addChatMessage('assistant', response.response);

                // Update stats
                updateStats(response.tokens_used, response.tool_calls);

                // Update debug panel
                updateDebugPanel(response);

                // Update credits if provided
                if (response.credits_info) {
                    updateCreditsDisplay(response.credits_info);
                }
            },
            error: function(xhr) {
                $('#typingIndicator').hide();
                const errorMsg = xhr.responseJSON?.error || '{{ __("Error sending message") }}';
                addChatMessage('assistant', '❌ ' + errorMsg);
                showAlert(errorMsg, 'danger');
            }
        });
    }

    function addChatMessage(role, content) {
        const messageClass = role === 'user' ? 'user' : 'assistant';
        const messageHtml = `
            <div class="chat-message ${messageClass}">
                ${escapeHtml(content)}
            </div>
        `;
        $('#chatMessages').append(messageHtml);
        scrollToBottom();
    }

    function updateDebugPanel(response) {
        let html = '';

        // Model Info
        if (response.debug_info?.model) {
            html += `
                <div class="debug-section">
                    <h6>{{ __("Model") }}</h6>
                    <div class="debug-item">
                        <span class="debug-label">{{ __("Model:") }}</span>
                        <span class="debug-value">${response.debug_info.model}</span>
                    </div>
                </div>
            `;
        }

        // Tokens
        if (response.tokens_used) {
            html += `
                <div class="debug-section">
                    <h6>{{ __("Tokens") }}</h6>
                    <div class="debug-item">
                        <span class="debug-label">{{ __("Total:") }}</span>
                        <span class="debug-value">${response.tokens_used}</span>
                    </div>
                </div>
            `;
        }

        // Tool Calls
        if (response.tool_calls && response.tool_calls.length > 0) {
            html += `
                <div class="debug-section">
                    <h6>{{ __("Tools Executed") }}</h6>
            `;
            response.tool_calls.forEach(tool => {
                html += `<span class="tool-badge">${tool.name || 'unknown_tool'}</span>`;
            });
            html += `</div>`;
        }

        // Intention
        if (response.intention) {
            html += `
                <div class="debug-section">
                    <h6>{{ __("Intention") }}</h6>
                    <div class="debug-item">
                        <span class="debug-label">{{ __("Detected:") }}</span>
                        <span class="debug-value">${response.intention}</span>
                    </div>
                    ${response.confidence ? `
                    <div class="debug-item">
                        <span class="debug-label">{{ __("Confidence:") }}</span>
                        <span class="debug-value">${(response.confidence * 100).toFixed(1)}%</span>
                    </div>
                    ` : ''}
                </div>
            `;
        }

        if (!html) {
            html = '<p class="text-muted text-center">{{ __("No debug info available") }}</p>';
        }

        $('#debugContent').html(html);
    }

    function updateStats(tokens, toolCalls) {
        const messages = parseInt($('#messageCount').text()) + 2;
        const totalTokens = parseInt($('#tokenCount').text()) + tokens;
        const tools = parseInt($('#toolCount').text()) + (toolCalls && toolCalls.length > 0 ? 1 : 0);

        $('#messageCount').text(messages);
        $('#tokenCount').text(totalTokens);
        $('#toolCount').text(tools);
    }

    function resetStats() {
        $('#messageCount').text('0');
        $('#tokenCount').text('0');
        $('#toolCount').text('0');
    }

    function updateCreditsDisplay(creditsInfo) {
        const percentage = creditsInfo.percentage;
        const used = creditsInfo.used;
        const limit = creditsInfo.limit;

        $('.credits-bar-fill').css('width', percentage + '%');
        $('.credits-bar-fill').removeClass('warning danger');
        if (creditsInfo.is_near_limit) $('.credits-bar-fill').addClass('warning');
        if (creditsInfo.is_exhausted) $('.credits-bar-fill').addClass('danger');

        const text = limit === -1 ? '{{ __("Unlimited") }}' : `${used} / ${limit}`;
        $('.credits-display small:first').text(text);
        $('.credits-display small:last').text(percentage.toFixed(1) + '%');
    }

    function scrollToBottom() {
        const chatMessages = document.getElementById('chatMessages');
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML.replace(/\n/g, '<br>');
    }

    function showAlert(message, type) {
        // Use existing alert system if available
        if (typeof showAlert === 'function') {
            showAlert(message, type);
        } else {
            alert(message);
        }
    }
</script>
@endpush
