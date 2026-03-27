@php
/**
* Component : WhatsApp
* Controller : WhatsAppServiceController
* File : whatsapp.simulator-conversations.blade.php
* ----------------------------------------------------------------------------- */
@endphp

@extends('layouts.app', ['title' => __tr('AI Simulator Conversations')])

@section('content')
@include('vendor.user.partials.header', [
'title' => __tr('AI Simulator Conversations'),
'description' => __tr('View and test your AI Agent conversations from the simulator'),
'class' => 'col-lg-7'
])

@push('head')
{!! __yesset('dist/css/whatsapp-chat.css', true) !!}
@endpush

<div class="container-fluid">
    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1">
                        <i class="fas fa-robot text-success"></i> {{ __tr('AI Simulator Conversations') }}
                    </h4>
                    <small class="text-muted">{{ __tr('Test conversations from the AI Simulator') }}</small>
                </div>
                <a href="{{ route('vendor.agent.test') }}" target="_blank" class="btn btn-outline-success">
                    <i class="fas fa-external-link-alt"></i> {{ __tr('Test AI Agent') }}
                </a>
            </div>

            @if($sessions->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-robot fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">{{ __tr('No Simulator Conversations') }}</h4>
                    <p class="text-muted">{{ __tr('Use the AI Simulator to test your bot and see conversations here.') }}</p>
                    <a href="{{ route('vendor.agent.test') }}" target="_blank" class="btn btn-success">
                        <i class="fas fa-play"></i> {{ __tr('Test AI Agent') }}
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __tr('Customer') }}</th>
                                <th>{{ __tr('Phone') }}</th>
                                <th>{{ __tr('Messages') }}</th>
                                <th>{{ __tr('Last Activity') }}</th>
                                <th>{{ __tr('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sessions as $session)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="lw-contact-avatar lw-avatar-circle mr-3">
                                            {{ substr($session->metadata['customer_name'] ?? 'Unknown', 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="font-weight-bold">{{ $session->metadata['customer_name'] ?? 'Unknown' }}</div>
                                            <small class="text-muted">
                                                <i class="fas fa-robot"></i> {{ __tr('Simulator') }}
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code class="bg-light">{{ $session->simulated_phone_number }}</code>
                                </td>
                                <td>
                                    <span class="badge badge-success">{{ $session->messages->count() }} {{ __tr('messages') }}</span>
                                </td>
                                <td>
                                    {{ $session->last_message_at ? $session->last_message_at->diffForHumans() : __tr('Never') }}
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-success lw-view-chat-btn"
                                            data-session-id="{{ $session->session_id }}"
                                            data-customer-name="{{ $session->metadata['customer_name'] ?? 'Customer' }}">
                                        <i class="fas fa-comments"></i> {{ __tr('View Chat') }}
                                    </button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Chat Modal -->
<x-lw.modal id="chatModal" :header="__tr('Simulator Chat')">
    <div id="chatModalBody" class="lw-form-modal-body p-0" style="max-height: 500px; overflow-y: auto;">
        <div id="chatMessages" style="background-color: #e5ddd5; padding: 20px;"></div>
    </div>
</x-lw.modal>

@endsection

@push('appScripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // View chat buttons
    document.querySelectorAll('.lw-view-chat-btn').forEach(function(button) {
        button.addEventListener('click', function() {
            const sessionId = this.getAttribute('data-session-id');
            const customerName = this.getAttribute('data-customer-name');

            // Update modal title
            document.querySelector('#chatModal .modal-title').innerHTML = '<i class="fas fa-comments mr-2"></i>' + customerName;

            // Show loading
            document.getElementById('chatMessages').innerHTML = '<div class="text-center py-5"><div class="spinner-border text-success" role="status"></div></div>';

            // Open modal
            $('#chatModal').modal('show');

            // Fetch chat messages
            fetch('{{ route('app_api.vendor.simulator.chat') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    session_id: sessionId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('chatMessages').innerHTML = data.data.messages;
                } else {
                    document.getElementById('chatMessages').innerHTML = '<div class="alert alert-danger">{{ __tr('Error loading chat') }}: ' + (data.message || 'Unknown') + '</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('chatMessages').innerHTML = '<div class="alert alert-danger">{{ __tr('Error loading chat') }}</div>';
            });
        });
    });
});
</script>
@endpush

@push('styles')
<style>
.lw-contact-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #075e54 0%, #128c7e 100%);
    color: white;
    font-weight: bold;
    font-size: 18px;
}

.lw-avatar-circle {
    border-radius: 50%;
}

/* Chat Messages - WhatsApp Style */
.chat-message {
    margin-bottom: 15px;
    display: flex;
}

.chat-message.incoming {
    justify-content: flex-start;
}

.chat-message.outgoing {
    justify-content: flex-end;
}

.chat-bubble {
    max-width: 70%;
    padding: 10px 15px;
    border-radius: 12px;
    word-wrap: break-word;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
}

.chat-message.incoming .chat-bubble {
    background-color: #ffffff;
    border-top-left-radius: 0;
}

.chat-message.outgoing .chat-bubble {
    background-color: #dcf8c6;
    border-top-right-radius: 0;
}

.chat-direction {
    font-size: 10px;
    color: #075e54;
    margin-top: 4px;
    font-weight: 600;
}

.chat-time {
    font-size: 11px;
    color: #999;
    margin-top: 4px;
}
</style>
@endpush
