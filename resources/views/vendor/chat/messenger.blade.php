@extends('layouts.app', ['title' => __tr('Messenger Chat')])
@section('content')
@include('vendor.user.partials.header', [
'description' => '',
])
@push('head')
{!! __yesset('dist/css/whatsapp-chat.css', true) !!}
<link href="{{ asset('dist/emojionearea/emojionearea.min.css') }}" rel="stylesheet">
@endpush
@if (!getVendorSettings('facebook_page_id'))
<div class="container-fluid mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fab fa-facebook-messenger fa-5x text-info"></i>
                    </div>
                    <h3 class="card-title mb-3">{{ __tr('Configure Facebook Messenger') }}</h3>
                    <p class="card-text text-muted mb-4">
                        {{ __tr('You need to configure your Facebook Page before using chat feature.') }}
                    </p>
                    <a href="{{ route('vendor.settings.meta-integration') }}" class="btn btn-info btn-lg">
                        <i class="fas fa-cog mr-2"></i>
                        {{ __tr('Configure Facebook Messenger') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div id="lwMessengerChatContainer" data-contact-uid="{{ $contact->_uid ?? '' }}">
    <div class="container-fluid" id="lwMessengerChatState">
        <div class="">
            <div class="card lw-messenger-chat-block-container">
                <div id="lwMessengerChatWindow"
                    class="card-body lw-messenger-chat-window p-sm-4"
                    data-contact-uid="{{ $contact->_uid ?? '' }}">
                    <div class="row" id="lwChatMainRow">
                        <div class="col-sm-12 col-md-3 col-lg-3 col-xl-3 mb-4 lw-contact-list-block" id="lwContactListBlock">
                            <h1>{{  __tr('Messenger Chat') }}</h1>
                            <hr class="my-2">
                            <h2 class="lw-contacts-header">
                                <span class="btn btn-light btn-sm float-right d-md-none" id="lwCloseContactList"><i class="fa fa-arrow-left"></i></span>
                                <abbr class="float-right" title="{{  __tr('Once you get the response by the contact, they will be come in the chat list of this chat window, alternatively you can click on chat button of the contact list to chat with the contact.') }}">?</abbr>
                            </h2>
                            <div class="form-group m-0">
                                <label for="lwShowUnreadOnlyContacts">
                                    <input data-lw-plugin="lwSwitchery" data-color="#0084ff" data-size="small" class="custom-checkbox" id="lwShowUnreadOnlyContacts" type="checkbox" name="unread_only_contacts">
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
                            @if ($contact)
                            <div class="marvel-device nexus5" id="lwChatDevice">
                                <div class="screen">
                                    <div class="screen-container">
                                        <div class="chat" id="lwChatWindowBox">
                                            <div>
                                                <div class="user-bar" id="lwUserBar">
                                                    <div class="back d-md-none" id="lwOpenContactList">
                                                        <i class="fa fa-users"></i>
                                                    </div>
                                                    <div class="avatar d-none d-md-inline" style="background: #0084ff;" class="text-white text-center align-content-center">
                                                        <span id="lwContactNameInitials">{{ $contact->name_initials ?? '' }}</span>
                                                    </div>
                                                    <div class="name">
                                                        <span>
                                                            <span id="lwContactFullName">{{ $contact->full_name ?? '' }}</span>
                                                            <small> - <a target="_blank" id="lwContactWaLink" href="#">{{ $contact->messenger_id ?? '' }}</a></small>
                                                        </span>
                                                        <span class="status text-success" id="lwDirectMessageStatus" style="display: none;"></span>
                                                    </div>
                                                    <div class="actions more lw-user-new-actions" id="lwUserActions">
                                                        <a href="#" class="lw-whatsapp-bar-icon-btn" data-toggle="dropdown" aria-expanded="false">
                                                            <i class="fas fa-ellipsis-v text-white"></i>
                                                        </a>
                                                        <div class="dropdown-menu dropdown-menu-right">
                                                            <a id="lwClearChatLink" class="dropdown-item text-danger lw-ajax-link-action"><i class="fas fa-eraser"></i> {{ __tr('Clear Chat History') }}</a>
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
                            <div class="row">
                                <div class="col-12 text-right">
                                    <span class="btn btn-light btn-sm float-right d-md-none" id="lwCloseCrmBlock"><i class="fa fa-arrow-left"></i></span>
                                </div>
                                @if ($contact)
                                <fieldset class="col-12 p-2 mt-0" id="lwContactInfoFieldset">
                                    <legend>{{  __tr('Contact Info') }}</legend>
                                    <dl class="px-2">
                                        <dt>{{  __tr('Name') }}</dt>
                                        <dd id="lwCrmContactName">{{ $contact->full_name ?? '' }}</dd>
                                        <dt>{{  __tr('Messenger ID') }}</dt>
                                        <dd id="lwCrmContactPhone">{{ $contact->messenger_id ?? '' }}</dd>
                                        <dt>{{  __tr('Email') }}</dt>
                                        <dd id="lwCrmContactEmail">{{ $contact->email ?? '-' }}</dd>
                                    </dl>
                                </fieldset>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.lw-messenger-chat-block-container .user-bar {
    background: #0084ff !important;
}
.lw-messenger-chat-block-container .message.sent {
    background-color: #0084ff !important;
}
.lw-messenger-chat-block-container .message.received {
    background-color: #e4e6eb !important;
}
.lw-messenger-chat-block-container .scroll-wrapper {
    background-color: #f0f2f5 !important;
}
.lw-messenger-chat-block-container .conversation {
    background-color: #f0f2f5 !important;
}
</style>
@endif
@endsection
