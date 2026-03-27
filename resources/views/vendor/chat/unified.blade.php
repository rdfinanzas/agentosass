@extends('layouts.app', ['title' => __tr('Messages')])
@push('head')
{!! __yesset('dist/css/whatsapp-chat.css', true) !!}
<link href="{{ asset('dist/emojionearea/emojionearea.min.css') }}" rel="stylesheet">
@endpush
@section('content')
@include('vendor.user.partials.header', [
'description' => '',
])
<div id="lwUnifiedChatContainer">
    <div class="container-fluid" id="lwWhatsAppChatState">
        <div class="">
            <div class="card lw-unified-chat-block-container">
                <div id="lwUnifiedChatWindow"
                    class="card-body lw-unified-chat-window p-sm-4"
                    data-contact-uid="{{ $unifiedContact->uid ?? '' }}">
                    <div class="row" id="lwChatMainRow">
                        <div class="col-sm-12 col-md-3 col-lg-3 col-xl-3 mb-4 lw-contact-list-block" id="lwContactListBlock">
                            <h1>{{  __tr('Unified Chat') }}</h1>
                            <hr class="my-2">
                            <h2 class="lw-contacts-header">
                                <span class="btn btn-light btn-sm float-right d-md-none" id="lwCloseContactList"><i class="fa fa-arrow-left"></i></span>
                                <abbr class="float-right" title="{{  __tr('All your conversations from different channels in one place') }}">?</abbr>
                            </h2>
                            <nav>
                                <div class="nav nav-tabs" id="nav-tab" role="tablist">
                                    <a class="nav-link active" data-channel="all" href="#" id="lw-all-contacts-tab">
                                        {{  __tr('All') }}
                                    </a>
                                    <a class="nav-link" data-channel="whatsapp" href="#">
                                        <i class="fab fa-whatsapp text-success"></i>
                                    </a>
                                    <a class="nav-link" data-channel="instagram" href="#">
                                        <i class="fab fa-instagram text-warning"></i>
                                    </a>
                                    <a class="nav-link" data-channel="messenger" href="#">
                                        <i class="fab fa-facebook-messenger text-primary"></i>
                                    </a>
                                </div>
                            </nav>
                            <div class="form-group m-0">
                                <label for="lwShowUnreadOnlyContacts">
                                    <input data-lw-plugin="lwSwitchery" data-color="purple" data-size="small" class="custom-checkbox" id="lwShowUnreadOnlyContacts" type="checkbox" name="unread_only_contacts">
                                    <span id="lwShowAllText">{{  __tr('Show all') }}</span>
                                    <span id="lwShowUnreadOnlyText" style="display: none;">{{  __tr('Show unread only') }}</span>
                                </label>
                            </div>
                            <div class="form-group">
                                <input id="lwContactSearchInput" placeholder="{{ __tr('type to search') }}" type="search" class="form-control">
                            </div>
                            <div class="list-group lw-contact-list shadow-lg list-group-flush" id="lwContactList">
                            </div>
                        </div>

                        <div class="page col-sm-12 col-md-6 col-lg-6 col-xl-6 mb-4" id="lwChatContainer">
                            @if ($unifiedContact)
                            <div class="marvel-device nexus5" id="lwChatDevice">
                                <div class="screen">
                                    <div class="screen-container">
                                        <div class="chat" id="lwChatWindowBox">
                                            <div>
                                                <div class="user-bar" id="lwUserBar">
                                                    <div class="back d-md-none" id="lwOpenContactList">
                                                        <i class="fa fa-users"></i>
                                                    </div>
                                                    <div class="avatar d-none d-md-inline" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);" class="text-white text-center align-content-center">
                                                        <span id="lwContactNameInitials">{{ $unifiedContact->name_initials ?? '' }}</span>
                                                    </div>
                                                    <div class="name">
                                                        <span id="lwContactFullName">{{ $unifiedContact->full_name ?? '' }}</span>
                                                        <small class="badge bg-info text-white rounded-pill ml-1 lw-channel-indicator">
                                                            <i class="fas fa-layer-group"></i> {{ count($unifiedContact->channels ?? []) }} {{  __tr('channels') }}
                                                        </small>
                                                    </div>
                                                    <div class="actions more lw-user-new-actions" id="lwUserActions">
                                                        <a href="#" class="lw-whatsapp-bar-icon-btn" data-toggle="dropdown" aria-expanded="false">
                                                            <i class="fas fa-ellipsis-v text-white"></i>
                                                        </a>
                                                        <div class="dropdown-menu dropdown-menu-right">
                                                            <a id="lwClearChatLink" class="dropdown-item text-danger"><i class="fas fa-eraser"></i> {{ __tr('Clear Chat History') }}</a>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="conversation">
                                                    <div class="conversation-container" id="lwConversionChatContainer">
                                                        <div class="w-100" id="lwEndOfChats">&shy;</div>
                                                        <div id="lwMessagesContainer">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @else
                            <div class="marvel-device nexus5 lw-disabled-block-content" id="lwNoContactMessage" style="display: none;">
                                <div class="screen">
                                    <div class="screen-container">
                                        <div class="chat">
                                            <div class="conversation-container text-center p-4">
                                                <p>{{ __tr('Select a contact to start chatting') }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>

                        <div class="col-sm-12 col-md-3 col-lg-3 col-xl-3 mb-4 lw-contact-crm-block" id="lwCrmBlock">
                            @if($unifiedContact)
                                <div class="row">
                                    <div class="col-12 text-right">
                                        <span class="btn btn-light btn-sm float-right d-md-none" id="lwCloseCrmBlock"><i class="fa fa-arrow-left"></i></span>
                                    </div>
                                    <fieldset class="col-12 p-2 mt-0" id="lwContactInfoFieldset">
                                        <legend>{{  __tr('Contact Info') }}</legend>
                                        <dl class="px-2">
                                            <dt>{{  __tr('Name') }}</dt>
                                            <dd id="lwCrmContactName">{{ $unifiedContact->full_name ?? '' }}</dd>
                                            <dt>{{  __tr('Email') }}</dt>
                                            <dd id="lwCrmContactEmail">{{ $unifiedContact->email ?? '-' }}</dd>
                                            <dt>{{  __tr('Phone') }}</dt>
                                            <dd id="lwCrmContactPhone">{{ $unifiedContact->phone_number ?? '-' }}</dd>
                                        </dl>
                                    </fieldset>
                                    <fieldset class="col-12 p-2" id="lwChannelsFieldset">
                                        <legend>{{  __tr('Connected Channels') }}</legend>
                                        <div class="mb-2">
                                            @if($unifiedContact->channels)
                                                @foreach($unifiedContact->channels as $channel)
                                                    <div class="channel-item mb-2 p-2 rounded bg-light d-flex align-items-center">
                                                        <span class="channel-badge mr-2" data-channel="{{ $channel->channel_type }}">
                                                            @if($channel->channel_type == 'whatsapp')<i class="fab fa-whatsapp text-success"></i>
                                                            @elseif($channel->channel_type == 'instagram')<i class="fab fa-instagram text-warning"></i>
                                                            @elseif($channel->channel_type == 'messenger')<i class="fab fa-facebook-messenger text-primary"></i>@endif
                                                        </span>
                                                        <span class="flex-grow-1">{{ ucfirst($channel->channel_type) }}</span>
                                                        @if($channel->is_primary)<span class="badge bg-success">{{  __tr('Primary') }}</span>@endif
                                                    </div>
                                                @endforeach
                                            @else
                                                <p class="text-muted small">{{ __tr('No channels connected') }}</p>
                                            @endif
                                        </div>
                                    </fieldset>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.lw-unified-chat-block-container .user-bar {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
}
.lw-unified-chat-block-container .message.sent {
    background-color: #667eea !important;
}
.lw-unified-chat-block-container .message.received {
    background-color: #e4e6eb !important;
}
.lw-unified-chat-block-container .scroll-wrapper {
    background-color: #f5f5f5 !important;
}
.lw-unified-chat-block-container .conversation {
    background-color: #f5f5f5 !important;
}
.nav-tabs .nav-link.active {
    border-bottom: 3px solid #764ba2;
    font-weight: bold;
}
.channel-item {
    background: #f0f2f5;
    border-radius: 12px;
}
.lw-channel-indicator {
    font-size: 10px;
    padding: 4px 8px;
}
</style>

<script>
    let currentChannel = 'all';
    let selectedUnifiedContact = null;
    let allContacts = [];

    const channelIcons = {
        whatsapp: '<i class="fab fa-whatsapp text-success"></i>',
        instagram: '<i class="fab fa-instagram text-warning"></i>',
        messenger: '<i class="fab fa-facebook-messenger text-primary"></i>'
    };

    document.querySelectorAll('[data-channel]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('[data-channel]').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentChannel = this.getAttribute('data-channel');
            loadContacts();
        });
    });

    document.getElementById('lwShowUnreadOnlyContacts')?.addEventListener('change', loadContacts);
    document.getElementById('lwContactSearchInput')?.addEventListener('input', loadContacts);

    function loadContacts() {
        const searchQuery = document.getElementById('lwContactSearchInput').value.toLowerCase();
        const unReadOnly = document.getElementById('lwShowUnreadOnlyContacts').checked;

        fetch('/vendor-console/api/messages/contacts?channel=' + currentChannel + '&search=' + searchQuery + '&unreadOnly=' + (unReadOnly ? '1' : '0'))
            .then(response => response.json())
            .then(data => {
                allContacts = data.contacts || [];
                renderContacts(allContacts);
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }

    function renderContacts(contacts) {
        const container = document.getElementById('lwContactList');
        container.innerHTML = '';

        contacts.forEach(contact => {
            const channels = contact.channels || [];
            const activeChannels = channels
                .filter(ch => ch.is_active)
                .map(ch => channelIcons[ch.channel_type] || '')
                .join(' ');

            const html = `
                <div class="list-group-item lw-contact-item cursor-pointer"
                     data-unified-contact-uid="${contact.uid}"
                     onclick="loadUnifiedChat('${contact.uid}')">
                    <div class="d-flex align-items-center">
                        <div class="lw-contact-avatar" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;" class="rounded-circle d-flex align-items-center justify-content-center mr-3"
                             style="width: 48px; height: 48px; font-size: 18px;">
                            ${contact.name_initials || '?'}
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-1">${contact.full_name || 'Unknown'}</h6>
                            <div class="small text-muted">
                                ${activeChannels}
                            </div>
                        </div>
                    </div>
                </div>
            `;

            container.insertAdjacentHTML('beforeend', html);
        });
    }

    function loadUnifiedChat(unifiedContactUid) {
        fetch(`/vendor-console/api/messages/conversation/${unifiedContactUid}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    selectedUnifiedContact = data.contact;
                    updateChatWindow(data.contact);
                    renderMessages(data.messages);
                } else {
                    alert(data.message || 'Error loading conversation');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error loading conversation');
            });
    }

    function updateChatWindow(contact) {
        document.getElementById('lwContactNameInitials').textContent = contact.name_initials || '';
        document.getElementById('lwContactFullName').textContent = contact.full_name || '';
        
        const chatDevice = document.getElementById('lwChatDevice');
        const noContactMessage = document.getElementById('lwNoContactMessage');
        
        if (chatDevice) chatDevice.style.display = 'block';
        if (noContactMessage) noContactMessage.style.display = 'none';
    }

    function renderMessages(messages) {
        const container = document.getElementById('lwMessagesContainer');
        container.innerHTML = '';

        messages.forEach(msg => {
            const channelIcon = channelIcons[msg.channel_type] || '';
            const isIncoming = msg.is_incoming || false;
            const timeAgo = msg.time_ago || '';

            const html = `
                <div class="message ${isIncoming ? 'received' : 'sent'}">
                    <div class="bubble">
                        <small class="message-channel">${channelIcon}</small>
                        <div class="message-text">${msg.message || ''}</div>
                        <small class="message-time">${timeAgo}</small>
                    </div>
                </div>
            `;

            container.insertAdjacentHTML('beforeend', html);
        });
    }

    loadContacts();
</script>
@endsection
