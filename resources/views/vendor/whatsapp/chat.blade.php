@extends('layouts.app', ['title' => __tr('WhatsApp Chat')])
@section('content')
@include('vendor.user.partials.header', [
// 'title' => __tr('WhatsApp Chat'),
'description' => '',
// 'class' => 'col-lg-7'
])
@push('head')
{!! __yesset('dist/css/whatsapp-chat.css', true) !!}
<link href="{{ asset('dist/emojionearea/emojionearea.min.css') }}" rel="stylesheet">
@endpush
@if (!getVendorSettings('current_phone_number_number'))
<div class="container-fluid mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fab fa-whatsapp fa-5x text-success"></i>
                    </div>
                    <h3 class="card-title mb-3">{{ __tr('Configure WhatsApp') }}</h3>
                    <p class="card-text text-muted mb-4">
                        {{ __tr('You need to configure your WhatsApp Business account before using the chat feature.') }}
                    </p>
                    <a href="{{ route('vendor.settings.whatsapp') }}" class="btn btn-success btn-lg">
                        <i class="fas fa-cog mr-2"></i>
                        {{ __tr('Configure WhatsApp') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div id="lwWhatsAppChatContainer" data-contact-uid="{{ $contact->_uid ?? '' }}">
    <div class="container-fluid" id="lwWhatsAppChatState">
        <div class="">
            <div class="card lw-whatsapp-chat-block-container">
                <div id="lwWhatsAppChatWindow"
                    class="card-body lw-whatsapp-chat-window p-sm-4"
                    data-paginate-page="1"
                    data-contact-uid="{{ $contact->_uid ?? '' }}">
                    <div class="row" id="lwChatMainRow">
                        <!-- Contact List Block -->
                        <div class="col-sm-12 col-md-3 col-lg-3 col-xl-3 mb-4 lw-contact-list-block" id="lwContactListBlock" style="display: none;">
                            <h1>{{  __tr('WhatsApp Chat') }}</h1>
                            <hr class="my-2">
                            <h2 class="lw-contacts-header">
                                <span class="btn btn-light btn-sm float-right d-md-none" id="lwCloseContactList"><i class="fa fa-arrow-left"></i></span>
                                <abbr class="float-right" title="{{  __tr('Once you get the response by the contact, they will be come in the chat list of this chat window, alternatively you can click on chat button of the contact list to chat with the contact.') }}">?</abbr>
                            </h2>
                            <div class="form-group m-0">
                                <label for="lwShowUnreadOnlyContacts">
                                    <input data-lw-plugin="lwSwitchery" data-color="orange" data-size="small" class="custom-checkbox" id="lwShowUnreadOnlyContacts" type="checkbox" name="unread_only_contacts">
                                    <span id="lwShowAllText">{{  __tr('Show all') }}</span>
                                    <span id="lwShowUnreadOnlyText" style="display: none;">{{  __tr('Show unread only') }}</span>
                                </label>
                            </div>
                            <nav>
                                <div class="nav nav-tabs" id="nav-tab" role="tablist">
                                    @if (isVendorAdmin(getVendorId()) or !hasVendorAccess('assigned_chats_only'))
                                    <a class="nav-link {{ ($assigned ?? null) ? '' : 'active' }}" href="{{ route('vendor.chat_message.contact.view') }}" id="lw-all-contacts-tab" data-target="#lwAllContactsTab" type="button" role="tab" aria-controls="lwAllContactsTab" aria-selected="true">{{  __tr('All') }} <span class="badge bg-yellow text-dark badge-white rounded-pill ml-1" id="lwUnreadMessagesCount" style="display: none;">0</span></a>
                                    @endif
                                    <a href="{{ route('vendor.chat_message.contact.view', ['assigned' => 'to-me']) }}" class="nav-link {{ (($assigned ?? null) == 'to-me') ? 'active' : '' }}" id="lw-to-me-tab" data-target="#lwAssignedToMeTab" type="button" role="tab" aria-controls="lwAssignedToMeTab" aria-selected="false">{{  __tr('Mine') }} <span class="badge bg-yellow text-dark badge-white rounded-pill ml-1" id="lwMyAssignedUnreadCount" style="display: none;">0</span></a>
                                    @if (isVendorAdmin(getVendorId()) or !hasVendorAccess('assigned_chats_only'))
                                    <a href="{{ route('vendor.chat_message.contact.view', ['assigned' => 'unassigned']) }}" class="nav-link {{ ($assigned ?? null) == 'unassigned' ? 'active' : '' }}" id="lw-unassigned-tab" data-target="#lwUnassignedTab" type="button" role="tab" aria-controls="lwUnassignedTab" aria-selected="false">{{  __tr('Unassigned') }} <span class="badge bg-yellow text-dark badge-white rounded-pill ml-1" id="lwMyUnassignedUnreadCount" style="display: none;">0</span></a>
                                    @if(!__isEmpty($vendorMessagingUsers) and ($vendorMessagingUsers->count() > 1))
                                    @foreach ($vendorMessagingUsers as $vendorMessagingUser)
                                    @if($vendorMessagingUser->_uid != getUserUID())
                                    @if ((($assigned ?? null) == $vendorMessagingUser->_id) or ($vendorMessagingUsers->count() == 2))
                                    <a href="{{ route('vendor.chat_message.contact.view', ['assigned' => $vendorMessagingUser->_id]) }}" class="nav-link {{ ($assigned ?? null) == $vendorMessagingUser->_id ? 'active' : '' }}"> {{ $vendorMessagingUser->first_name . ' ' . $vendorMessagingUser->last_name }} <span class="badge bg-yellow text-dark badge-white rounded-pill ml-1" id="lwUserUnread_{{ $vendorMessagingUser->_uid }}" style="display: none;">0</span></a>
                                    @break
                                    @endif
                                    @endif
                                    @endforeach
                                    @if ($vendorMessagingUsers->count() > 2)
                                    <li class="nav-item dropdown">
                                        <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#" role="button" aria-expanded="false">{{  __tr('Others') }}</a>
                                        <div class="dropdown-menu dropdown-menu-right">
                                            @foreach ($vendorMessagingUsers as $vendorMessagingUser)
                                            @if($vendorMessagingUser->_uid != getUserUID())
                                            @if (($assigned ?? null) == $vendorMessagingUser->_id)
                                            @continue
                                            @endif
                                            <a href="{{ route('vendor.chat_message.contact.view', ['assigned' => $vendorMessagingUser->_id]) }}" class="dropdown-item {{ ($assigned ?? null) == $vendorMessagingUser->_id ? 'active' : '' }}" id="lw-unassigned-tab" data-target="#lwUnassignedTab" type="button" role="tab" aria-controls="lwUnassignedTab" aria-selected="false"> {{ $vendorMessagingUser->first_name . ' ' . $vendorMessagingUser->last_name }} <span class="badge bg-yellow text-dark badge-white rounded-pill ml-1" id="lwOtherUserUnread_{{ $vendorMessagingUser->_uid }}" style="display: none;">0</span></a>
                                            @endif
                                            @endforeach
                                        </div>
                                    </li>
                                    @endif
                                    @endif
                                    @endif
                                </div>
                            </nav>
                            <div class="tab-content lw-contact-list-header" id="nav-tabContent">
                                <div class="tab-pane fade show active" id="lwAllContactsTab" role="tabpanel" aria-labelledby="lw-all-contacts-tab">
                                    <fieldset class="py-0">
                                        <legend class="py-0"><small>
                                            {{  __tr('Filter by labels') }}
                                            <sup>
                                                <a href="#" id="lwExpandLabels">{{  __tr('Expand') }}</a>
                                                <a href="#" id="lwCollapseLabels" style="display: none;">{{  __tr('Collapse') }}</a>
                                            </sup>
                                        </small>
                                        </legend>
                                        @if (isset($allLabels) && count($allLabels) > 0)
                                        <div class="btn-group-toggle my-3 lw-labels-selector-box" id="lwLabelsSelectorBox">
                                            <label class="btn btn-outline-light btn-sm active">
                                            <input class="lw-search-labels" type="radio" checked name="selected_label" value="" autocomplete="off"> <i class="fa fa-times ml-0"></i>
                                          </label>
                                            @foreach($allLabels as $label)
                                            <label style="border-color: {{ $label['text_color'] }}!important;background: {{ $label['bg_color'] }}!important;color: {{ $label['text_color'] }}!important;" class="btn btn-outline-warning btn-sm my-1 lw-contact-list-label-tag">
                                              <input class="lw-search-labels" type="radio" name="selected_label" value="{{ $label['_id'] }}" autocomplete="off"> {{ $label['title'] }}
                                            </label>
                                             @endforeach
                                        </div>
                                        @endif
                                    </fieldset>
                                    <div class="form-group">
                                        <input id="lwContactSearchInput" placeholder="{{ __tr('type to search') }}" type="search" class="form-control">
                                    </div>

                                    <div class="list-group lw-contact-list shadow-lg list-group-flush" id="lwContactList">
                                        <!-- Contact items will be rendered here -->
                                    </div>
                                    <div class="p-4" id="lwLoadMoreContacts" style="display: none;">
                                        <button class="btn btn-sm btn-block btn-secondary" id="lwLoadMoreContactsBtn"><i class="fa fa-download"></i> {{  __tr('Load More') }}</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Chat Container -->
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
                                                    <div class="avatar d-none d-md-inline bg-primary text-white text-center align-content-center">
                                                        <span id="lwContactNameInitials">{{ $contact->name_initials ?? '' }}</span>
                                                    </div>
                                                    <div class="name">
                                                        <span>
                                                            <span id="lwContactFullName">{{ $contact->full_name ?? '' }}</span>
                                                            <small> - <a target="_blank" id="lwContactWaLink" href="https://api.whatsapp.com/send?phone={{ $contact->wa_id ?? '' }}">{{ $contact->wa_id ?? '' }}</a></small>
                                                        </span>
                                                        <span class="status text-success" id="lwDirectMessageStatus" style="display: none;"></span>
                                                        <span class="status text-yellow" title="{{ __tr("As you may not received any response in last 24 hours, your direct message may not get delivered. However you can send template messages.") }}" id="lwCantReplyStatus">{{  __tr('You can\'t reply, they needs to reply back to start conversion.') }}</span>
                                                    </div>
                                                    <div class="actions more lw-user-new-actions" id="lwUserActions">
                                                        <a href="#" class="lw-whatsapp-bar-icon-btn" data-toggle="dropdown" aria-expanded="false">
                                                            <i class="fas fa-ellipsis-v text-white"></i>
                                                        </a>
                                                        <div class="dropdown-menu dropdown-menu-right">
                                                            <a id="lwSendTemplateLink" class="dropdown-item"><i class="fas fa-paper-plane"></i> {{ __tr('Send Template Message') }}</a>
                                                            <a id="lwClearChatLink" class="dropdown-item text-danger" href="javascript:void(0)" onclick="handleClearChat(event)"><i class="fas fa-eraser"></i> {{ __tr('Clear Chat History') }}</a>
                                                            <script type="text/template" id="lwClearChatHistoryWarning">
                                                                <h3>{{  __tr('Are you sure you want to clear chat history for this contact?') }}</h3>
                                                                    <p class="text-warning">{{  __tr('Only chat history will be deleted permanently, it won\'t delete campaign messages.') }}</p>
                                                            </script>
                                                            <span id="lwBlockContainer" style="display: none;">
                                                                <span id="lwBlockLinkWrapper">
                                                                    <a id="lwBlockLink" class="dropdown-item lw-ajax-link-action-via-confirm" aria-disabled="true"><i class="fa fa-ban"></i> {{ __tr('Block') }}</a>
                                                                </span>
                                                            </span>
                                                            <span id="lwUnblockContainer" style="display: none;">
                                                                <a id="lwUnblockLink" class="dropdown-item lw-ajax-link-action-via-confirm" aria-disabled="true"><i class="fa fa-ban"></i> {{ __tr('Unblock') }}</a>
                                                            </span>
                                                        </div>
                                                        <span class="lw-whatsapp-bar-icon-btn ml-3 d-md-none" id="lwOpenCrmBlock"><i class="fa fa-user-tie"></i></span>
                                                    </div>
                                                </div>
                                                <div class="conversation">
                                                    <div class="conversation-container" id="lwConversionChatContainer">
                                                        <div class="w-100" id="lwEndOfChats">&shy;</div>
                                                        <div id="lwMessagesContainer">
                                                            <!-- Messages will be rendered here -->
                                                        </div>
                                                        <div class="w-100 px-4" id="lwEndOfChatsBottom">&shy; <button id="lwLoadEarlierMessages" class="btn btn-sm btn-block btn-secondary" style="display: none;"><i class="fa fa-download"></i> {{  __tr('Load earlier messages') }}</button></div>
                                                    </div>
                                                    <div id="lwBlockedAlert" style="display: none;">
                                                        <div class="alert alert-light text-center align-content-center">
                                                            <strong class="text-danger" title="{{ __tr('Unblock') }}">{{  __tr('This contact is blocked, ') }}
                                                                <a id="lwUnblockInAlert" class="lw-ajax-link-action-via-confirm"><i class="fa fa-ban"></i> {{  __tr('Click here to unblock.') }}</a></strong>
                                                        </div>
                                                    </div>
                                                    <span id="lwMessageFormContainer">
                                                    <x-lw.form data-event-stream-update="true" data-callback="appFuncs.resetForm" id="whatsAppMessengerForm"
                                                        class="conversation-compose" data-show-processing="false"
                                                        action="{{ route('vendor.chat_message.send.process') }}">
                                                        <input type="hidden" name="contact_uid" id="lwContactUidInput" value="{{ $contact->_uid ?? '' }}">
                                                        <div class="emoji">
                                                        </div>
                                                        <textarea name="message_body" required class="input-msg lw-input-emoji" placeholder="{{ __tr('Type a message') }}" autocomplete="off" autofocus></textarea>
                                                        <div class="photo dropup">
                                                            <a href="#" class="lw-whatsapp-bar-icon-btn" data-toggle="dropdown" aria-expanded="false">
                                                                <i class=" fa fa-paperclip text-muted"></i>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-right">
                                                                <a title="{{ __tr('Quick Bot Reply') }}" class="lw-ajax-link-action dropdown-item" data-response-template="#lwQuickReplyContentBody" id="lwQuickReplyLink" data-toggle="modal" data-target="#lwQuickReply"><i class="fa fa-bolt text-muted"></i> {{ __tr('Quick Bot Reply') }}</a>
                                                                <a title="{{ __tr('Send Document') }}" class="lw-ajax-link-action dropdown-item" data-toggle="modal" data-response-template="#lwWhatsappAttachment" data-target="#lwMediaUploadAndSend" data-callback="appFuncs.prepareUpload" href="{{ route('vendor.chat_message_media.upload.prepare', ['mediaType' => 'document']) }}"><i class="fa fa-file text-muted"></i> {{ __tr('Send Document') }}</a>
                                                                <a title="{{ __tr('Send Image') }}" class="lw-ajax-link-action dropdown-item" data-toggle="modal" data-response-template="#lwWhatsappAttachment" data-target="#lwMediaUploadAndSend" data-callback="appFuncs.prepareUpload" href="{{ route('vendor.chat_message_media.upload.prepare', ['mediaType' => 'image']) }}"><i class="fa fa-image text-muted"></i> {{ __tr('Send Image') }}</a>
                                                                <a title="{{ __tr('Send Video') }}" class="lw-ajax-link-action dropdown-item" data-toggle="modal" data-response-template="#lwWhatsappAttachment" data-target="#lwMediaUploadAndSend" data-callback="appFuncs.prepareUpload" href="{{ route('vendor.chat_message_media.upload.prepare', ['mediaType' => 'video']) }}"><i class="fa fa-video text-muted"></i> {{ __tr('Send Video') }}</a>
                                                                <a title="{{ __tr('Send Audio') }}" class="lw-ajax-link-action dropdown-item" data-toggle="modal" data-response-template="#lwWhatsappAttachment" data-target="#lwMediaUploadAndSend" data-callback="appFuncs.prepareUpload" href="{{ route('vendor.chat_message_media.upload.prepare', ['mediaType' => 'audio']) }}"><i class="fa fa-headphones text-muted"></i> {{ __tr('Send Audio') }}</a>
                                                            </div>
                                                        </div>
                                                        <button class="send" type="submit">
                                                            <div class="circle pl-2">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 24 24">
                                                                    <path fill="currentColor" d="M2.01 21L23 12L2.01 3L2 10l15 2l-15 2z" />
                                                                </svg>
                                                            </div>
                                                        </button>
                                                    </x-lw.form>
                                                    <div data-form-id="#whatsAppMessengerForm" class="lw-error-container-message_body p-2"></div>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @else
                            <!-- Chat HTML oculto cuando no hay contacto seleccionado -->
                            <div class="marvel-device nexus5" style="display: none;" id="lwChatDevice">
                                <div class="screen">
                                    <div class="screen-container">
                                        <div class="chat" id="lwChatWindowBox">
                                            <div>
                                                <div class="user-bar" id="lwUserBar">
                                                    <div class="back d-md-none" id="lwOpenContactList">
                                                        <i class="fa fa-users"></i>
                                                    </div>
                                                    <div class="avatar d-none d-md-inline bg-primary text-white text-center align-content-center">
                                                        <span id="lwContactNameInitials"></span>
                                                    </div>
                                                    <div class="name">
                                                        <span>
                                                            <span id="lwContactFullName"></span>
                                                            <small> - <a target="_blank" id="lwContactWaLink" href=""></a></small>
                                                        </span>
                                                        <span class="status text-success" id="lwDirectMessageStatus" style="display: none;"></span>
                                                        <span class="status text-yellow" id="lwCantReplyStatus">{{  __tr('You can\'t reply, they needs to reply back to start conversion.') }}</span>
                                                    </div>
                                                    <div class="actions more lw-user-new-actions" id="lwUserActions">
                                                        <a href="#" class="lw-whatsapp-bar-icon-btn" data-toggle="dropdown" aria-expanded="false">
                                                            <i class="fas fa-ellipsis-v text-white"></i>
                                                        </a>
                                                        <div class="dropdown-menu dropdown-menu-right">
                                                            <a id="lwSendTemplateLink" class="dropdown-item"><i class="fas fa-paper-plane"></i> {{ __tr('Send Template Message') }}</a>
                                                            <a id="lwClearChatLink" class="dropdown-item text-danger" href="javascript:void(0)" onclick="handleClearChat(event)"><i class="fas fa-eraser"></i> {{ __tr('Clear Chat History') }}</a>
                                                            <script type="text/template" id="lwClearChatHistoryWarning">
                                                                <h3>{{  __tr('Are you sure you want to clear chat history for this contact?') }}</h3>
                                                                    <p class="text-warning">{{  __tr('Only chat history will be deleted permanently, it won\'t delete campaign messages.') }}</p>
                                                            </script>
                                                            <span id="lwBlockContainer" style="display: none;">
                                                                <span id="lwBlockLinkWrapper">
                                                                    <a id="lwBlockLink" class="dropdown-item lw-ajax-link-action-via-confirm" aria-disabled="true"><i class="fa fa-ban"></i> {{ __tr('Block') }}</a>
                                                                </span>
                                                            </span>
                                                            <span id="lwUnblockContainer" style="display: none;">
                                                                <a id="lwUnblockLink" class="dropdown-item lw-ajax-link-action-via-confirm" aria-disabled="true"><i class="fa fa-ban"></i> {{ __tr('Unblock') }}</a>
                                                            </span>
                                                        </div>
                                                        <span class="lw-whatsapp-bar-icon-btn ml-3 d-md-none" id="lwOpenCrmBlock"><i class="fa fa-user-tie"></i></span>
                                                    </div>
                                                </div>
                                                <div class="conversation">
                                                    <div class="conversation-container" id="lwConversionChatContainer">
                                                        <div class="w-100" id="lwEndOfChats">&shy;</div>
                                                        <div id="lwMessagesContainer">
                                                            <!-- Messages will be rendered here -->
                                                        </div>
                                                        <div class="w-100 px-4" id="lwEndOfChatsBottom">&shy; <button id="lwLoadEarlierMessages" class="btn btn-sm btn-block btn-secondary" style="display: none;"><i class="fa fa-download"></i> {{  __tr('Load earlier messages') }}</button></div>
                                                    </div>
                                                    <div id="lwBlockedAlert" style="display: none;">
                                                        <div class="alert alert-light text-center align-content-center">
                                                            <strong class="text-danger">{{  __tr('This contact is blocked, ') }}
                                                                <a id="lwUnblockInAlert" class="lw-ajax-link-action-via-confirm"><i class="fa fa-ban"></i> {{  __tr('Click here to unblock.') }}</a></strong>
                                                        </div>
                                                    </div>
                                                    <span id="lwMessageFormContainer">
                                                    <x-lw.form data-event-stream-update="true" data-callback="appFuncs.resetForm" id="whatsAppMessengerForm"
                                                        class="conversation-compose" data-show-processing="false"
                                                        action="{{ route('vendor.chat_message.send.process') }}">
                                                        <input type="hidden" name="contact_uid" id="lwContactUidInput" value="">
                                                        <div class="emoji">
                                                        </div>
                                                        <textarea name="message_body" required class="input-msg lw-input-emoji" placeholder="{{ __tr('Type a message') }}" autocomplete="off" autofocus></textarea>
                                                        <div class="photo dropup">
                                                            <a href="#" class="lw-whatsapp-bar-icon-btn" data-toggle="dropdown" aria-expanded="false">
                                                                <i class=" fa fa-paperclip text-muted"></i>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-right">
                                                                <a title="{{ __tr('Quick Bot Reply') }}" class="lw-ajax-link-action dropdown-item" data-response-template="#lwQuickReplyContentBody" id="lwQuickReplyLink" data-toggle="modal" data-target="#lwQuickReply"><i class="fa fa-bolt text-muted"></i> {{ __tr('Quick Bot Reply') }}</a>
                                                                <a title="{{ __tr('Send Document') }}" class="lw-ajax-link-action dropdown-item" data-toggle="modal" data-response-template="#lwWhatsappAttachment" data-target="#lwMediaUploadAndSend" data-callback="appFuncs.prepareUpload" href="{{ route('vendor.chat_message_media.upload.prepare', ['mediaType' => 'document']) }}"><i class="fa fa-file text-muted"></i> {{ __tr('Send Document') }}</a>
                                                                <a title="{{ __tr('Send Image') }}" class="lw-ajax-link-action dropdown-item" data-toggle="modal" data-response-template="#lwWhatsappAttachment" data-target="#lwMediaUploadAndSend" data-callback="appFuncs.prepareUpload" href="{{ route('vendor.chat_message_media.upload.prepare', ['mediaType' => 'image']) }}"><i class="fa fa-image text-muted"></i> {{ __tr('Send Image') }}</a>
                                                                <a title="{{ __tr('Send Video') }}" class="lw-ajax-link-action dropdown-item" data-toggle="modal" data-response-template="#lwWhatsappAttachment" data-target="#lwMediaUploadAndSend" data-callback="appFuncs.prepareUpload" href="{{ route('vendor.chat_message_media.upload.prepare', ['mediaType' => 'video']) }}"><i class="fa fa-video text-muted"></i> {{ __tr('Send Video') }}</a>
                                                                <a title="{{ __tr('Send Audio') }}" class="lw-ajax-link-action dropdown-item" data-toggle="modal" data-response-template="#lwWhatsappAttachment" data-target="#lwMediaUploadAndSend" data-callback="appFuncs.prepareUpload" href="{{ route('vendor.chat_message_media.upload.prepare', ['mediaType' => 'audio']) }}"><i class="fa fa-headphones text-muted"></i> {{ __tr('Send Audio') }}</a>
                                                            </div>
                                                        </div>
                                                        <button class="send" type="submit">
                                                            <div class="circle pl-2">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 24 24">
                                                                    <path fill="currentColor" d="M2.01 21L23 12L2.01 3L2 10l15 2l-15 2z" />
                                                                </svg>
                                                            </div>
                                                        </button>
                                                    </x-lw.form>
                                                    <div data-form-id="#whatsAppMessengerForm" class="lw-error-container-message_body p-2"></div>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Mensaje cuando no hay contacto -->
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

                        <!-- CRM Block -->
                        <div class="col-sm-12 col-md-3 col-lg-3 col-xl-3 mb-4 lw-contact-crm-block" id="lwCrmBlock" style="display: none;">
                            <div class="row">
                                <div class="col-12 text-right">
                                    <span class="btn btn-light btn-sm float-right d-md-none" id="lwCloseCrmBlock"><i class="fa fa-arrow-left"></i></span>
                                </div>
                                @if ($contact)
                                <fieldset class="col-12 p-2 mt-0" id="lwContactInfoFieldset">
                                    <legend>{{  __tr('Contact Info') }}</legend>
                                    @if (hasVendorAccess('manage_contacts'))
                                    <div class="text-right mt--3">
                                        <a data-pre-callback="appFuncs.clearContainer" title="{{  __tr('Edit') }}" class="lw-btn btn btn-sm btn-light lw-ajax-link-action" data-response-template="#lwEditContactBody" id="lwEditContactLink" data-toggle="modal" data-target="#lwEditContact"><i class="fa fa-user-edit"></i> {{  __tr('Edit Contact') }}</a>
                                    </div>
                                    @endif
                                    <dl class="px-2">
                                        <dt>{{  __tr('Name') }}</dt>
                                        <dd id="lwCrmContactName">{{ $contact->full_name ?? '' }}</dd>
                                        <dt>{{  __tr('Phone') }}</dt>
                                        <dd id="lwCrmContactPhone">{{ $contact->wa_id ?? '' }}</dd>
                                        <dt>{{  __tr('Email') }}</dt>
                                        <dd id="lwCrmContactEmail">{{ $contact->email ?? '-' }}</dd>
                                        <dt>{{  __tr('Language') }}</dt>
                                        <dd id="lwCrmContactLanguage">{{ $contact->language_code ?? '-' }}</dd>
                                    </dl>
                                </fieldset>
                                @else
                                <fieldset class="col-12 p-2 mt-0" id="lwNoContactInfoFieldset" style="display: none;">
                                    <legend>{{  __tr('Contact Info') }}</legend>
                                    <dl class="px-2">
                                        <dt>{{  __tr('Name') }}</dt>
                                        <dd id="lwCrmContactNameDynamic"></dd>
                                        <dt>{{  __tr('Phone') }}</dt>
                                        <dd id="lwCrmContactPhoneDynamic"></dd>
                                        <dt>{{  __tr('Email') }}</dt>
                                        <dd id="lwCrmContactEmailDynamic"></dd>
                                        <dt>{{  __tr('Language') }}</dt>
                                        <dd id="lwCrmContactLanguageDynamic"></dd>
                                    </dl>
                                </fieldset>
                                @endif
                                <div class="col-12 p-0">
                                    <x-lw.form id="lwAssignSystemUserForm" action="{{ route('vendor.chat.assign_user.process') }}" data-callback="window.assignTeamMember">
                                        <input type="hidden" name="contactIdOrUid" id="lwAssignContactUid" value="{{ $contact->_uid ?? '' }}">
                                        <fieldset class="col-12 p-2">
                                            <legend>{{  __tr('Assign Team Member') }}</legend>
                                            <div class="my-3">
                                                @if(isAiBotAvailable())
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox" id="lwEnableAiBot" value="1">
                                                    <label class="form-check-label" for="lwEnableAiBot">{{ __tr('Enable AI Bot') }}</label>
                                                    <input type="hidden" name="enable_ai_bot" id="lwEnableAiBotHidden" value="">
                                                </div>
                                                @endif
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox" id="lwEnableReplyBot" value="1">
                                                    <label class="form-check-label" for="lwEnableReplyBot">{{ __tr('Enable Reply Bot') }}</label>
                                                    <input type="hidden" name="enable_reply_bot" id="lwEnableReplyBotHidden" value="">
                                                </div>
                                            </div>
                                            <x-lw.input-field id="lwCurrentlyAssignedUserUid" type="selectize" data-form-group-class="mt--4" name="assigned_users_uid" class="custom-select" data-selected="{{ $currentlyAssignedUserUid ?? '' }}">
                                            <x-slot name="selectOptions">
                                                <option value="">{{  __tr('Unassigned') }}</option>
                                                <option value="no_one">{{  __tr('Unassigned') }}</option>
                                                @foreach ($vendorMessagingUsers as $vendorMessagingUser)
                                                <option value="{{ $vendorMessagingUser->_uid }}">{{ $vendorMessagingUser->first_name . ' ' . $vendorMessagingUser->last_name }} @if($vendorMessagingUser->_uid == getUserUID()) ({{  __tr('You') }}) @endif</option>
                                                @endforeach
                                            </x-slot>
                                            </x-lw.input-field>
                                            <div class="">
                                                <button type="submit" class="btn btn-dark btn-sm mt--1 float-right">{{  __tr('Save') }}</button>
                                            </div>
                                        </fieldset>
                                    </x-lw.form>
                                </div>
                                @if ($contact)
                                <fieldset class="col-12 p-2" id="lwLabelsFieldset">
                                    <legend class="pb-0 pt-1">{{  __tr('Labels/Tags') }} <a data-pre-callback="appFuncs.clearContainer" title="{{  __tr('Manage Labels') }}" class="lw-btn btn btn-sm btn-link lw-ajax-link-action float-right pt-1" data-response-template="#lwManageContactLabelsBody" id="lwManageLabelsLink" data-toggle="modal" data-target="#lwManageContactLabels"><i class="fa fa-cog"></i></a></legend>
                                    <x-lw.form data-callback="onUpdateLabels" id="lwAssignContactLabelsForm" action="{{ route('vendor.chat.assign_labels.process') }}">
                                        <input type="hidden" name="contactUid" id="lwAssignContactUidForLabels" value="{{ $contact->_uid }}" />
                                        <div id="lwLabelsElement"></div>
                                        <select class="border-0 lw-borderers-selectize" id="lwAssignLabelsField" data-form-group-class="" data-selected="{{ json_encode($assignedLabelIds ?? []) }}" name="contact_labels[]" multiple>
                                            <option value="">{{ __tr('Select Labels') }}</option>
                                            @foreach($allLabels as $label)
                                            <option value="{{ $label['_id'] }}">{{ $label['title'] }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-dark btn-sm float-right">{{  __tr('Update') }}</button>
                                    </x-lw.form>
                                </fieldset>
                                @else
                                <fieldset class="col-12 p-2" id="lwLabelsFieldsetDynamic" style="display: none;">
                                    <legend class="pb-0 pt-1">{{  __tr('Labels/Tags') }} <a data-pre-callback="appFuncs.clearContainer" title="{{  __tr('Manage Labels') }}" class="lw-btn btn btn-sm btn-link lw-ajax-link-action float-right pt-1" data-response-template="#lwManageContactLabelsBody" id="lwManageLabelsLinkDynamic" data-toggle="modal" data-target="#lwManageContactLabels"><i class="fa fa-cog"></i></a></legend>
                                    <x-lw.form data-callback="onUpdateLabels" id="lwAssignContactLabelsFormDynamic" action="{{ route('vendor.chat.assign_labels.process') }}">
                                        <input type="hidden" name="contactUid" id="lwAssignContactUidForLabelsDynamic" value="" />
                                        <div id="lwLabelsElementDynamic"></div>
                                        <select class="border-0 lw-borderers-selectize" id="lwAssignLabelsFieldDynamic" data-form-group-class="" data-selected="[]" name="contact_labels[]" multiple>
                                            <option value="">{{ __tr('Select Labels') }}</option>
                                            @foreach($allLabels as $label)
                                            <option value="{{ $label['_id'] }}">{{ $label['title'] }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-dark btn-sm float-right">{{  __tr('Update') }}</button>
                                    </x-lw.form>
                                </fieldset>
                                @endif
                                @if ($contact)
                                <fieldset class="col-12 p-2" id="lwNotesFieldset">
                                    <legend class="pb-0 pt-1" for="lwContactNotes">{{  __tr('Notes') }} <button class="btn btn-link btn-sm float-right pt-1" id="lwEditNotesBtn"><i class="fas fa-edit"></i></button></legend>
                                    <div id="lwNotesDisplay" class="lw-ws-pre-line px-2 pb-4">{{ $contact->__data['contact_notes'] ?? '' }}</div>
                                    <x-lw.form id="lwNotesForm" action="{{ route('vendor.chat.update_notes.process') }}" style="display: none;">
                                        <input type="hidden" name="contactIdOrUid" id="lwNotesContactUid" value="{{ $contact->_uid }}">
                                        <div class="form-group mt-0">
                                            <textarea name="contact_notes" id="lwContactNotes" class="form-control" rows="5">{{ $contact->__data['contact_notes'] ?? '' }}</textarea>
                                        </div>
                                        <div class="form-group">
                                            <button type="submit" class="btn btn-dark btn-sm mt--2" id="lwSaveNotesBtn">{!! __tr('Save & Close') !!}</button>
                                        </div>
                                    </x-lw.form>
                                </fieldset>
                                @else
                                <fieldset class="col-12 p-2" id="lwNotesFieldsetDynamic" style="display: none;">
                                    <legend class="pb-0 pt-1" for="lwContactNotesDynamic">{{  __tr('Notes') }} <button class="btn btn-link btn-sm float-right pt-1" id="lwEditNotesBtnDynamic"><i class="fas fa-edit"></i></button></legend>
                                    <div id="lwNotesDisplayDynamic" class="lw-ws-pre-line px-2 pb-4"></div>
                                    <x-lw.form id="lwNotesFormDynamic" action="{{ route('vendor.chat.update_notes.process') }}" style="display: none;">
                                        <input type="hidden" name="contactIdOrUid" id="lwNotesContactUidDynamic" value="">
                                        <div class="form-group mt-0">
                                            <textarea name="contact_notes" id="lwContactNotesDynamic" class="form-control" rows="5"></textarea>
                                        </div>
                                        <div class="form-group">
                                            <button type="submit" class="btn btn-dark btn-sm mt--2" id="lwSaveNotesBtnDynamic">{!! __tr('Save & Close') !!}</button>
                                        </div>
                                    </x-lw.form>
                                </fieldset>
                                @endif
                                @if ($__env->yieldPushContent('chatRightSidebarAdditionalLinksAndButtons'))
                                <fieldset class="col-12 p-2">
                                    <legend>{{  __tr('Links and buttons') }}</legend>
                                    @stack('chatRightSidebarAdditionalLinksAndButtons')
                                </fieldset>
                                @endif
                                @stack('chatRightSidebarFooter')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<x-lw.modal id="lwMediaUploadAndSend" :header="__tr('Send Media')" :hasForm="true" data-pre-callback="clearModelContainer">
    <x-lw.form id="lwMediaUploadAndSendForm" action="{{ route('vendor.chat_message_media.send.process') }}" data-callback="appFuncs.modelSuccessCallback" :data-callback-params="['modalId' => '#lwMediaUploadAndSend']">
        <input type="hidden" name="contact_uid" id="lwMediaContactUid" value="{{ $contact->_uid ?? '' }}">
        <div id="lwWhatsappAttachment" class="lw-form-modal-body"></div>
        <script type="text/template" id="lwWhatsappAttachment-template">
            <% if(__tData.mediaType == 'document') { %>
            <div class="form-group col-sm-12">
                <input id="lwDocumentMediaFilepond" type="file" data-allow-revert="true" data-label-idle="{{ __tr('Select Document') }}" class="lw-file-uploader" data-instant-upload="true" data-action="{{ route('media.upload_temp_media', 'whatsapp_document') }}" id="lwDocumentField" data-file-input-element="#lwDocumentMedia" data-raw-upload-data-element="#lwRawDocumentMedia" data-allowed-media='{{ getMediaRestriction('whatsapp_document') }}' />
                <input id="lwDocumentMedia" type="hidden" value="" name="uploaded_media_file_name" />
                <input type="hidden" value="document" name="media_type" />
            </div>
            <% } else if(__tData.mediaType == 'image') { %>
                <div class="form-group col-sm-12">
                    <input id="lwImageMediaFilepond" type="file" data-allow-revert="true" data-label-idle="{{ __tr('Select Image') }}" class="lw-file-uploader" data-instant-upload="true" data-action="{{ route('media.upload_temp_media', 'whatsapp_image') }}" id="lwImageField" data-file-input-element="#lwImageMedia" data-raw-upload-data-element="#lwRawDocumentMedia" data-allowed-media='{{ getMediaRestriction('whatsapp_image') }}' />
                    <input id="lwImageMedia" type="hidden" value="" name="uploaded_media_file_name" />
                    <input type="hidden" value="image" name="media_type" />
                </div>
                <% } else if(__tData.mediaType == 'video') { %>
                    <div class="form-group col-sm-12">
                        <input id="lwVideoMediaFilepond" type="file" data-allow-revert="true" data-label-idle="{{ __tr('Select Video') }}" class="lw-file-uploader" data-instant-upload="true" data-action="{{ route('media.upload_temp_media', 'whatsapp_video') }}" id="lwVideoField" data-file-input-element="#lwVideoMedia" data-raw-upload-data-element="#lwRawDocumentMedia" data-allowed-media='{{ getMediaRestriction('whatsapp_video') }}' />
                        <input id="lwVideoMedia" type="hidden" value="" name="uploaded_media_file_name" />
                        <input type="hidden" value="video" name="media_type" />
                    </div>
                <% } else if(__tData.mediaType == 'audio') { %>
                    <div class="form-group col-sm-12">
                        <input id="lwAudioMediaFilepond" type="file" data-allow-revert="true" data-label-idle="{{ __tr('Select Audio') }}" class="lw-file-uploader" data-instant-upload="true" data-action="{{ route('media.upload_temp_media', 'whatsapp_audio') }}" id="lwAudioField" data-file-input-element="#lwAudioMedia" data-raw-upload-data-element="#lwRawDocumentMedia" data-allowed-media='{{ getMediaRestriction('whatsapp_audio') }}' />
                        <input id="lwAudioMedia" type="hidden" value="" name="uploaded_media_file_name" />
                        <input type="hidden" value="audio" name="media_type" />
                    </div>
                <% } %>
                <input id="lwRawDocumentMedia" type="hidden" value="" name="raw_upload_data"/>
                <% if(__tData.mediaType != 'audio') { %>
                <div>
                    <label for="lwMediaCaptionText">{{  __tr('Caption/Text') }}</label>
                    <textarea name="caption" id="lwCaptionField" class="form-control" rows="2"></textarea>
                </div>
                <% } %>
        </script>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">{{ __tr('Send') }}</button>
            <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __tr('Cancel') }}</button>
        </div>
    </x-lw.form>
</x-lw.modal>
@include('contact.contact-edit-modal-partial')
@include('whatsapp.quick-reply-modal')
<x-lw.modal id="lwManageContactLabels" :header="__tr('Manage Labels')" :hasForm="true">
    <div id="lwManageContactLabelsBody" class="lw-form-modal-body"></div>
    <script type="text/template" id="lwManageContactLabelsBody-template">
        <fieldset class="pb-4 my-4">
            <x-lw.form data-callback="onNewLabelCreated" id="lwManageContactLabelsForm" action="{{ route('vendor.chat.label.create.write') }}">
                <div class="row">
                    <x-lw.input-field type="text" id="lwLabelFieldTitle" data-form-group-class="col-12" :label="__tr('New Label')" name="title" required="true">
                        <x-slot name="append">
                            <input type="color" name="text_color" value="#ffffff" style="height: 50px;" title="{{ __tr('Label Text Color') }}" class="lw-color-field">
                            <input type="color" name="bg_color" value="#000000" style="height: 50px;" title="{{ __tr('Label BG Color') }}" class="lw-color-field">
                            <button type="submit" class="btn btn-primary">{{ __tr('Create') }}</button>
                        </x-slot>
                    </x-lw.input-field>
                </div>
            </x-lw.form>
        </fieldset>
        <fieldset>
            <legend>{{  __tr('Labels') }}</legend>
            <ul class="list-group" id="lwLabelsList">
                <!-- Labels will be rendered here -->
            </ul>
        </fieldset>
    </script>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __tr('Close') }}</button>
    </div>
</x-lw.modal>
</div>

<!-- Chat state inicial (antes de jQuery) -->
<script>
// Definir variables globales que se necesitan antes de cargar jQuery
window.chatStateInitial = {
    contact: @js($contact ?? null),
    whatsappMessageLogs: @js($whatsappMessageLogs ?? []),
    filteredContacts: @js($contacts ?? []),
    unreadMessagesCount: @js($unreadMessagesCount ?? 0),
    allLabels: @js($allLabels ?? []),
    assignedLabelIds: @js($assignedLabelIds ?? []),
    currentlyAssignedUserUid: @js($currentlyAssignedUserUid ?? ''),
    isAiChatBotEnabled: @js(isset($contact) && !$contact->disable_ai_bot),
    isReplyBotEnable: @js($contact->enable_reply_bot ?? false),
    isDirectMessageDeliveryWindowOpened: @js($isDirectMessageDeliveryWindowOpened ?? false),
    directMessageDeliveryWindowOpenedTillMessage: @js($directMessageDeliveryWindowOpenedTillMessage ?? ''),
    contactUid: '{{ $contact->_uid ?? '' }}',
    assigned: '{{ $assigned ?? '' }}'
};
</script>

@push('appScripts')
<script>
$(document).ready(function() {
    'use strict';

    // CSRF Token para formularios
    var csrfToken = '{{ csrf_token() }}';

    // Rutas de Laravel para usar en JS
    var routes = {
        chatView: '{{ route('vendor.chat_message.contact.view', ['contactUid', 'assigned' => ($assigned ?? '')]) }}',
        pollMessages: '{{ route('vendor.chat_message.contact.view', ['contactUid', 'way' => 'prepend', 'page', 'assigned' => ($assigned ?? '')]) }}',
        contactsData: '{{ route('vendor.contacts.data.read', ['contactUid', 'page' => '', 'way' => '', 'search' => '', 'selected_labels' => '', 'unread_only' => '', 'assigned' => ($assigned ?? '')]) }}',
        templateMessage: '{{ route('vendor.template_message.contact.view', ['contactIdOrUid']) }}',
        deleteChat: '{{ route('vendor.chat_message.delete.process', ['contactIdOrUid']) }}',
        botReply: '{{ route('vendor.bot_reply.read.all.active.bots', ['contactIdOrUid']) }}',
        editContact: '{{ route('vendor.contact.read.update.data', ['contactIdOrUid']) }}',
        contactLabels: '{{ route('vendor.chat.contact_labels.read', ['contactUid']) }}',
        blockContact: '{{ route('vendor.contact.write.block', ['contactIdOrUid']) }}',
        unblockContact: '{{ route('vendor.contact.write.unblock', ['contactIdOrUid']) }}',
        labelUpdate: '{{ route('vendor.chat.label.update.write') }}',
        labelDelete: '{{ route('vendor.chat.label.delete.write', ['labelUid']) }}'
    };

    // ========== UTILITY FUNCTIONS ==========
    // Escapar HTML para prevenir XSS
    function escapeHtml(unsafe) {
        if (typeof unsafe !== 'string') return unsafe;
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // URL builder para rutas de Laravel
    function buildUrl(urlTemplate, params) {
        var url = urlTemplate;
        for (var key in params) {
            // Laravel codifica { como %7B y } como %7D, intentamos ambos formatos
            var patterns = [
                new RegExp('{' + key + '}', 'g'),        // {contactUid}
                new RegExp('%7B' + key + '%7D', 'g'),  // %7BcontactUid%7D
                new RegExp(key, 'g')                     // contactUid (como fallback)
            ];

            for (var i = 0; i < patterns.length; i++) {
                if (url.match(patterns[i])) {
                    url = url.replace(patterns[i], params[key]);
                    break; // Solo reemplazar una vez
                }
            }
        }

        // Limpiar parámetros vacíos (?assigned=, &assigned=, etc)
        url = url.replace(/\?assigned=$/, '');
        url = url.replace(/&assigned=$/, '');
        url = url.replace(/assigned=&/g, '');

        return url;
    }

    // ========== GLOBAL STATE ==========
    var initial = window.chatStateInitial || {};
    var chatState = {
        myAssignedUnreadMessagesCount: null,
        myUnassignedUnreadMessagesCount: null,
        showUnreadContactsOnly: false,
        usersUnreadMessagesCounts: {},
        isContactListOpened: false,
        isContactCrmBlockOpened: false,
        isExpandedLabels: false,
        search: '',
        messagePaginatePage: 0,
        contactsPaginatePage: 0,
        contact: initial.contact || null,
        whatsappMessageLogs: initial.whatsappMessageLogs || [],
        filteredContacts: initial.filteredContacts || [],
        unreadMessagesCount: initial.unreadMessagesCount || 0,
        allLabels: initial.allLabels || [],
        assignedLabelIds: initial.assignedLabelIds || [],
        currentlyAssignedUserUid: initial.currentlyAssignedUserUid || '',
        isAiChatBotEnabled: initial.isAiChatBotEnabled || false,
        isReplyBotEnable: initial.isReplyBotEnable || false,
        isDirectMessageDeliveryWindowOpened: initial.isDirectMessageDeliveryWindowOpened || false,
        directMessageDeliveryWindowOpenedTillMessage: initial.directMessageDeliveryWindowOpenedTillMessage || ''
    };

    // Variables globales para el sistema
    var pollingTimeout = null;
    var assigned = initial.assigned || '';
    var lastMessageCount = initial.whatsappMessageLogs ? initial.whatsappMessageLogs.length : 0;
    var lastContactsCount = 0;

    // ========== UTILITY FUNCTIONS ==========

    // ========== RENDER FUNCTIONS ==========
    // Hacer renderContactList accesible globalmente para callbacks AJAX
    window.renderContactList = function() {
        var $container = $('#lwContactList');
        // Limpiar de forma segura
        try {
            $container.empty();
        } catch (e) {
            // Si ya fue limpiado por otro proceso, ignorar
            console.warn('Container already cleared:', e.message);
        }

        var contacts = chatState.filteredContacts;

        if (!contacts || contacts.length === 0) {
            return;
        }

        contacts.forEach(function(contactItem) {
            var showContact = (!chatState.contact || chatState.contact._uid != contactItem._uid) &&
                             (!chatState.showUnreadContactsOnly || contactItem.unread_messages_count > 0 || !chatState.showUnreadContactsOnly);

            if (!showContact) return;

            var isSelected = chatState.contact && chatState.contact._uid === contactItem._uid;
            var href = buildUrl(routes.chatView, { 'contactUid': contactItem._uid });

            // Debug: mostrar URL completa y la ruta original
            console.log('routes.chatView:', routes.chatView);
            console.log('Contact href:', href);
            console.log('For contact:', contactItem._uid);
            console.log('URL contains placeholder?', href.indexOf('{contactUid}') > -1 || href.indexOf('%7BcontactUid%7D') > -1);

            // Build labels HTML
            var labelsHtml = '';
            if (contactItem.labels && contactItem.labels.length > 0) {
                labelsHtml = contactItem.labels.map(function(label) {
                    return `<span class="mr-2"><small title="${escapeHtml(label.title)}"><i class="fa fa-tag" style="color:${escapeHtml(label.bg_color)};"></i></small> <small>${escapeHtml(label.title)}</small></span>`;
                }).join('');
            }

            var lastMessage = contactItem.last_message;
            var html = `
<a data-messaged-at="${lastMessage ? escapeHtml(lastMessage.messaged_at) : ''}"
   data-contact-uid="${escapeHtml(contactItem._uid)}"
   href="${escapeHtml(href)}"
   class="list-group-item list-group-item-action lw-contact lw-ajax-link-action lw-action-change-url ${isSelected ? 'lw-contact-list-item-selected' : ''}"
   data-callback="updateContactData">
    <div class="ms-2 me-auto w-100 mt-1">
        <div class="float-left">
            <div class="lw-contact-avatar bg-primary text-white text-center align-content-center">
                <span>${escapeHtml(contactItem.name_initials)}</span>
            </div>
        </div>
        <div class="mt-2">
            <h3>
                <span>${escapeHtml(contactItem.full_name)}</span>
                ${contactItem.full_name ? '<span> - </span>' : ''}
                <span>${escapeHtml(contactItem.wa_id)}</span>
            </h3>
        </div>
    </div>
    <div class="mt-0 p-2">${labelsHtml}</div>
    <hr class="my-0">
    <div class="text-right w-100 mb-2 px-2 small">
        <small class="text-muted lw-last-message-at small">${lastMessage ? escapeHtml(lastMessage.formatted_message_ago_time) : ''}</small>
        ${contactItem.unread_messages_count ? `<span class="badge bg-success rounded-pill">${contactItem.unread_messages_count}</span>` : ''}
    </div>
</a>`;

            $container.append(html);
        });
    }

    // Hacer renderMessages accesible globalmente
    window.renderMessages = function() {
        var $container = $('#lwMessagesContainer');
        $container.empty();

        // Los mensajes vienen en orden DESC (más reciente primero)
        // Para mostrarlos correctamente con flex-direction: column-reverse,
        // necesitamos invertir el array para que el más antiguo aparezca primero
        var messagesToRender = [...chatState.whatsappMessageLogs].reverse();

        messagesToRender.forEach(function(msg) {
            var html = '';

            if (msg.is_incoming_message && !msg.is_system_message) {
                // Incoming message
                var repliedTo = msg.replied_to_whatsapp_message_logs__uid
                    ? `<a href="#" onclick="lwScrollTo('#${escapeHtml(msg.replied_to_whatsapp_message_logs__uid)}')" class="badge d-flex text-muted justify-content-end"><i class="fa fa-link"></i> {{ __tr("Replied to") }}</a>`
                    : '';

                var templateMsg = msg.template_message
                    ? `<div class="lw-template-message">${msg.template_message}</div>`
                    : '';

                var plainMsg = (msg.message && !msg.__data?.interaction_message_data)
                    ? `<span class="lw-plain-message-text">${escapeHtml(msg.message)}</span>`
                    : '';

                var errorMsg = msg.whatsapp_message_error
                    ? `<div class="p-1 mt-2"><small class="text-danger"> <i class="fas fa-exclamation-circle text-danger text-shadow"></i> <em>${escapeHtml(msg.whatsapp_message_error)}</em></small></div>`
                    : '';

                html = `
<div class="lw-chat-message-item" id="${escapeHtml(msg._uid)}">
    <div class="message received">
        ${repliedTo}
        ${templateMsg}
        ${plainMsg}
        ${errorMsg}
        <span class="metadata"><span class="time">${escapeHtml(msg.formatted_message_time)}</span></span>
    </div>
</div>`;

            } else if (!msg.is_incoming_message && !msg.is_system_message) {
                // Outgoing message
                var botReply = '';
                if (msg.__data?.options?.bot_reply) {
                    var botTitle = msg.__data.options.ai_bot_reply ? '{{ __tr("AI Bot Reply") }}' : '{{ __tr("Bot Reply") }}';
                    var aiBadge = msg.__data.options.ai_bot_reply ? '<span class="mr-1 text-warning">AI</span>' : '';
                    botReply = `<span class="badge d-flex text-muted justify-content-end" title="${botTitle}">${aiBadge}<i class="fas fa-robot text-muted"></i></span>`;
                }

                var campaignBadge = msg.campaigns__id
                    ? `<span class="badge d-flex justify-content-end" title="{{ __tr("Campaign Message") }}"><i class="fas fa-bullhorn text-info"></i></span>`
                    : '';

                var templateMsg = msg.template_message
                    ? `<div class="lw-template-message">${msg.template_message}</div>`
                    : '';

                var plainMsg = (msg.message && !msg.__data?.interaction_message_data)
                    ? `<div class="lw-template-message"><span class="lw-plain-message-text">${escapeHtml(msg.message)}</span></div>`
                    : '';

                var errorMsg = msg.whatsapp_message_error
                    ? `<div class="p-1 mt-2"><small class="text-danger"> <i class="fas fa-exclamation-circle text-danger text-shadow"></i> <em>${escapeHtml(msg.whatsapp_message_error)}</em></small></div>`
                    : '';

                // Status icons
                var statusIcon = '';
                switch (msg.status) {
                    case 'read':
                        statusIcon = '<img src="{{ __yesset("imgs/icons/icon-read.svg") }}" title="{{ __tr("Read") }}" width="16" height="16">';
                        break;
                    case 'delivered':
                        statusIcon = '<img src="{{ __yesset("imgs/icons/icon-delivered.svg") }}" title="{{ __tr("Delivered") }}" width="16" height="16">';
                        break;
                    case 'sent':
                        statusIcon = '<img src="{{ __yesset("imgs/icons/icon-sent.svg") }}" title="{{ __tr("Sent") }}" width="16" height="16">';
                        break;
                    case 'failed':
                        statusIcon = '<i title="{{ __tr("Failed") }}" class="fas fa-exclamation-circle text-danger"></i>';
                        break;
                    case 'accepted':
                        statusIcon = '<i title="{{ __tr("Accepted") }}" class="far fa-clock text-muted"></i>';
                        break;
                }

                html = `
<div class="lw-chat-message-item" id="${escapeHtml(msg._uid)}">
    <div class="message sent">
        ${botReply}
        ${campaignBadge}
        ${templateMsg}
        ${plainMsg}
        ${errorMsg}
        <span class="metadata">
            <span class="time">${escapeHtml(msg.formatted_message_time)}</span>
            <span class="tick">${statusIcon}</span>
        </span>
    </div>
</div>`;

            } else if (msg.is_system_message) {
                // System message
                html = `
<div>
    <div class="text-center align-content-center lw-system-message-container">
        <span class="badge rounded-pill text-bg-secondary text-capitalize">${escapeHtml(msg.formatted_updated_time)}</span>
    </div>
    <div class="alert text-center align-content-center lw-chat-history-container">
        <div class="lw-chat-history-message">${escapeHtml(msg.message)}</div>
    </div>
</div>`;
            }

            $container.append(html);
        });

        // Scroll to bottom
        var container = document.getElementById('lwConversionChatContainer');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    }

    function renderLabelsList() {
        var $container = $('#lwLabelsList');
        $container.empty();

        chatState.allLabels.forEach(function(labelItem) {
            var deleteUrl = buildUrl(routes.labelDelete, { 'labelUid': labelItem._uid });

            var html = `
<li class="lw-contact-label-${escapeHtml(labelItem._uid)} list-group-item lw-list-group-border">
    <form data-callback="onUpdateContactDetails" class="w-100" action="${routes.labelUpdate}" method="POST">
        <input type="hidden" name="_token" value="${csrfToken}">
        <div class="row">
            <input type="hidden" name="labelUid" value="${escapeHtml(labelItem._uid)}">
            <div class="col-12">
                <label>{{ __tr("Edit Label") }}</label>
                <input type="text" class="form-control" name="title" value="${escapeHtml(labelItem.title)}" required="true">
                <div class="mt-2">
                    <input type="color" name="text_color" value="${escapeHtml(labelItem.text_color)}" style="height: 50px;" title="{{ __tr("Label Text Color") }}" class="lw-color-field">
                    <input type="color" name="bg_color" value="${escapeHtml(labelItem.bg_color)}" style="height: 50px;" title="{{ __tr("Label BG Color") }}" class="lw-color-field">
                    <button type="submit" class="btn btn-primary">{{ __tr("Save") }}</button>
                    <a class="btn btn-outline-danger lw-ajax-link-action" data-confirm="{{ __tr("Are you sure you want to delete this label?") }}" data-callback="updateManageLabelsList" data-method="post" href="${escapeHtml(deleteUrl)}"><i class="fa fa-trash"></i></a>
                </div>
            </div>
        </div>
    </form>
</li>`;
            $container.append(html);
        });
    }

    // Hacer updateContactDisplay accesible globalmente
    window.updateContactDisplay = function() {
        var contact = chatState.contact;

        if (contact) {
            // Update chat header
            $('#lwContactNameInitials').text(contact.name_initials || '');
            $('#lwContactFullName').text(contact.full_name || '');
            $('#lwContactWaLink').attr('href', 'https://api.whatsapp.com/send?phone=' + (contact.wa_id || '')).text(contact.wa_id || '');
            $('#lwContactUidInput').val(contact._uid || '');
            $('#lwMediaContactUid').val(contact._uid || '');
            $('#lwAssignContactUid').val(contact._uid || '');
            $('#lwAssignContactUidForLabels').val(contact._uid || '');
            $('#lwNotesContactUid').val(contact._uid || '');

            // Update template links con rutas centralizadas
            $('#lwSendTemplateLink').attr('href', buildUrl(routes.templateMessage, { 'contactIdOrUid': contact._uid }));
            $('#lwClearChatLink').data('clear-url', buildUrl(routes.deleteChat, { 'contactIdOrUid': contact._uid }));
            $('#lwQuickReplyLink').attr('href', buildUrl(routes.botReply, { 'contactIdOrUid': contact._uid }));
            $('#lwEditContactLink').attr('href', buildUrl(routes.editContact, { 'contactIdOrUid': contact._uid }));
            $('#lwManageLabelsLink').attr('href', buildUrl(routes.contactLabels, { 'contactUid': contact._uid }));

            // Update blocked status
            if (contact.wa_blocked_at) {
                $('#lwBlockContainer').hide();
                $('#lwUnblockContainer').show();
                var unblockUrl = buildUrl(routes.unblockContact, { 'contactIdOrUid': contact._uid });
                $('#lwUnblockLink').attr('href', unblockUrl);
                $('#lwBlockedAlert').show();
                $('#lwUnblockInAlert').attr('href', unblockUrl);
                $('#lwMessageFormContainer').hide();
            } else {
                $('#lwBlockContainer').show();
                $('#lwUnblockContainer').hide();
                $('#lwBlockedAlert').hide();
                $('#lwMessageFormContainer').show();

                if (chatState.isDirectMessageDeliveryWindowOpened) {
                    $('#lwDirectMessageStatus').show().text(chatState.directMessageDeliveryWindowOpenedTillMessage);
                    $('#lwCantReplyStatus').hide();
                    $('#lwBlockLinkWrapper').find('a').removeClass('disabled').attr('href', buildUrl(routes.blockContact, { 'contactIdOrUid': contact._uid }));
                } else {
                    $('#lwDirectMessageStatus').hide();
                    $('#lwCantReplyStatus').show();
                    $('#lwBlockLinkWrapper').find('a').addClass('disabled').attr('href', 'javascript:void(0)').attr('title', '{{ __tr("Blocking is not allowed as no response has been received within the past 24 hours") }}');
                }
            }

            // Update CRM info
            $('#lwCrmContactName').text(contact.full_name || '');
            $('#lwCrmContactPhone').text(contact.wa_id || '');
            $('#lwCrmContactEmail').text(contact.email || '-');
            $('#lwCrmContactLanguage').text(contact.language_code || '-');

            // Update notes
            $('#lwNotesDisplay').text(contact.__data?.contact_notes || '');
            $('#lwContactNotes').val(contact.__data?.contact_notes || '');

            // Show/hide chat container disabled state
            $('#lwChatContainer').removeClass('lw-disabled-block-content');
            $('#lwCrmBlock').removeClass('lw-disabled-block-content');

            // Mostrar HTML del chat, ocultar mensaje "no contact"
            $('#lwChatDevice').show();
            $('#lwNoContactMessage').hide();

            // Re-inicializar emojioneArea para el textarea del chat
            if (typeof $.fn.emojioneArea === 'function' && $('.lw-input-emoji').length && !$('.lw-input-emoji').data('emojioneArea')) {
                $('.lw-input-emoji').emojioneArea({
                    useInternalCDN: true,
                    pickerPosition: "top",
                    searchPlaceholder: "{{ __tr('Search') }}",
                    buttonTitle: "{{ __tr('Use the TAB key to insert emoji faster') }}",
                    events: {
                        'emojibtn.click': function (editor, event) {
                            editor.hidePicker();
                        },
                        keyUp: function (editor, event) {
                            if (event && event.which == 13 && !event.shiftKey && $.trim(editor.getText())) {
                                $('.lw-input-emoji').val(editor.getText());
                                $('#whatsAppMessengerForm').submit();
                                editor.hidePicker();
                                if (typeof appFuncs !== 'undefined' && typeof appFuncs.resetForm === 'function') {
                                    appFuncs.resetForm();
                                }
                            }
                        }
                    }
                });
            }
        } else {
            // No contact selected
            $('#lwChatContainer').addClass('lw-disabled-block-content');
            $('#lwCrmBlock').addClass('lw-disabled-block-content');

            // Ocultar HTML del chat, mostrar mensaje "no contact"
            $('#lwChatDevice').hide();
            $('#lwNoContactMessage').show();
        }

        // Update checkboxes
        $('#lwEnableAiBot').prop('checked', chatState.isAiChatBotEnabled);
        $('#lwEnableAiBotHidden').val(chatState.isAiChatBotEnabled ? '1' : '');
        $('#lwEnableReplyBot').prop('checked', chatState.isReplyBotEnable);
        $('#lwEnableReplyBotHidden').val(chatState.isReplyBotEnable ? '1' : '');

        // Update selectize
        if ($('#lwCurrentlyAssignedUserUid')[0] && $('#lwCurrentlyAssignedUserUid')[0].selectize) {
            $('#lwCurrentlyAssignedUserUid')[0].selectize.setValue(chatState.currentlyAssignedUserUid || '');
        }

        // Update labels selectize
        if ($('#lwAssignLabelsField')[0] && $('#lwAssignLabelsField')[0].selectize) {
            $('#lwAssignLabelsField')[0].selectize.setValue(chatState.assignedLabelIds || []);
        }
    }

    function updateUnreadCounts() {
        if (chatState.unreadMessagesCount > 0) {
            $('#lwUnreadMessagesCount').text(chatState.unreadMessagesCount).show();
        } else {
            $('#lwUnreadMessagesCount').hide();
        }

        if (chatState.myAssignedUnreadMessagesCount > 0) {
            $('#lwMyAssignedUnreadCount').text(chatState.myAssignedUnreadMessagesCount).show();
        } else {
            $('#lwMyAssignedUnreadCount').hide();
        }

        if (chatState.myUnassignedUnreadMessagesCount > 0) {
            $('#lwMyUnassignedUnreadCount').text(chatState.myUnassignedUnreadMessagesCount).show();
        } else {
            $('#lwMyUnassignedUnreadCount').hide();
        }

        for (var uid in chatState.usersUnreadMessagesCounts) {
            var count = chatState.usersUnreadMessagesCounts[uid];
            var $el = $('#lwUserUnread_' + uid);
            if ($el.length) {
                if (count > 0) {
                    $el.text(count).show();
                } else {
                    $el.hide();
                }
            }
        }
    }

    // ========== POLLING INTELIGENTE (uno solo para todo) ==========
    function smartPoll() {
        // Si no hay contacto seleccionado, solo consultar contactos
        var currentContactUid = chatState.contact ? chatState.contact._uid : null;

        if (currentContactUid) {
            // Hay contacto seleccionado: traer mensajes Y contactos
            var url = buildUrl(routes.chatView, { 'contactUid': currentContactUid });
            url += '?way=append&page=1';
            if (assigned) url += '&assigned=' + assigned;

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function(response) {
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    return response.json();
                })
                .then(function(data) {
                    if (data.success && data.data) {
                        // Actualizar mensajes si cambiaron
                        if (data.data.whatsappMessageLogs) {
                            var newCount = data.data.whatsappMessageLogs.length;
                            if (newCount !== lastMessageCount) {
                                lastMessageCount = newCount;
                                chatState.whatsappMessageLogs = data.data.whatsappMessageLogs;
                                if (typeof window.renderMessages === 'function') {
                                    window.renderMessages();
                                }
                            }
                        }

                        // Actualizar contactos si cambiaron
                        if (data.data.contacts) {
                            var newContactsCount = Object.keys(data.data.contacts).length;
                            if (newContactsCount !== lastContactsCount) {
                                lastContactsCount = newContactsCount;
                                var contactsArray = Object.values(data.data.contacts);
                                contactsArray.sort(function(a, b) {
                                    var dateA = a.last_message ? a.last_message.messaged_at : '1970-01-01';
                                    var dateB = b.last_message ? b.last_message.messaged_at : '1970-01-01';
                                    return new Date(dateB) - new Date(dateA);
                                });
                                chatState.filteredContacts = contactsArray;
                                if (typeof window.renderContactList === 'function') {
                                    window.renderContactList();
                                }
                            }
                        }

                        // Actualizar contadores
                        if (data.data.unreadMessagesCount !== undefined) {
                            chatState.unreadMessagesCount = data.data.unreadMessagesCount;
                            if (typeof window.updateUnreadCounts === 'function') {
                                window.updateUnreadCounts();
                            }
                        }
                    }
                })
                .catch(function(error) {
                    console.warn('Polling warning:', error.message);
                })
                .finally(function() {
                    pollingTimeout = setTimeout(smartPoll, 3000);
                });
        } else {
            // No hay contacto: solo consultar contactos
            __DataRequest.get(__Utils.apiURL("{!! route('vendor.contacts.data.read', ['contactUid', 'page' => '', 'way' => '', 'search' => '','selected_labels' => '', 'unread_only' => '', 'assigned' => ($assigned ?? '')]) !!}", {
                'contactUid': '',
                'page': 'page=1&',
                'search': 'search=',
                'selected_labels': 'selected_labels=',
                'unread_only': 'unread_only=0&'
            }), {}, function(response) {
                if (response && response.data && response.data.contacts) {
                    var newContactsCount = Object.keys(response.data.contacts).length;
                    if (newContactsCount !== lastContactsCount) {
                        lastContactsCount = newContactsCount;
                        var contactsArray = Object.values(response.data.contacts);
                        contactsArray.sort(function(a, b) {
                            var dateA = a.last_message ? a.last_message.messaged_at : '1970-01-01';
                            var dateB = b.last_message ? b.last_message.messaged_at : '1970-01-01';
                            return new Date(dateB) - new Date(dateA);
                        });
                        chatState.filteredContacts = contactsArray;
                        if (typeof window.renderContactList === 'function') {
                            window.renderContactList();
                        }
                    }
                    if (response.data.unreadMessagesCount !== undefined) {
                        chatState.unreadMessagesCount = response.data.unreadMessagesCount;
                        if (typeof window.updateUnreadCounts === 'function') {
                            window.updateUnreadCounts();
                        }
                    }
                }
                // Programar siguiente polling (siempre ejecutar, sin finally)
                pollingTimeout = setTimeout(smartPoll, 5000);
            });
        }
    }

    // ========== EVENT HANDLERS ==========
    function bindEvents() {
        // Show/hide contact list
        $('#lwCloseContactList').on('click', function(e) {
            e.preventDefault();
            $('#lwContactListBlock').hide();
        });

        $('#lwOpenContactList').on('click', function(e) {
            e.preventDefault();
            $('#lwContactListBlock').show();
        });

        // Show/hide CRM block
        $('#lwOpenCrmBlock').on('click', function(e) {
            e.preventDefault();
            $('#lwCrmBlock').show();
        });

        $('#lwCloseCrmBlock').on('click', function(e) {
            e.preventDefault();
            $('#lwCrmBlock').hide();
        });

        // Unread contacts toggle
        $('#lwShowUnreadOnlyContacts').on('change', function() {
            chatState.showUnreadContactsOnly = $(this).is(':checked');
            $('#lwShowAllText').toggle(!chatState.showUnreadContactsOnly);
            $('#lwShowUnreadOnlyText').toggle(chatState.showUnreadContactsOnly);
            window.showUnreadContactsOnly = chatState.showUnreadContactsOnly ? 1 : 0;
            window.searchContacts();
        });

        // Labels expand/collapse
        $('#lwExpandLabels').on('click', function(e) {
            e.preventDefault();
            $(this).hide();
            $('#lwCollapseLabels').show();
            $('#lwLabelsSelectorBox').addClass('lw-expanded-labels');
        });

        $('#lwCollapseLabels').on('click', function(e) {
            e.preventDefault();
            $(this).hide();
            $('#lwExpandLabels').show();
            $('#lwLabelsSelectorBox').removeClass('lw-expanded-labels');
        });

        // Search input
        $('#lwContactSearchInput').on('keyup', function() {
            var searchValue = $(this).val();
            chatState.search = searchValue;
            window.searchValue = searchValue;

            // Debounce
            clearTimeout(window.searchTimeout);
            window.searchTimeout = setTimeout(function() {
                window.searchContacts();
            }, 500);
        });

        // Labels radio buttons
        $('.lw-search-labels').on('change', function() {
            window.searchContacts();
        });

        // Load more contacts
        $('#lwLoadMoreContactsBtn').on('click', function() {
            window.loadMoreContacts();
        });

        // Load earlier messages
        $('#lwLoadEarlierMessages').on('click', function() {
            window.loadEarlierMessages();
        });

        // Block link click handler
        $(document).on('click', '#lwBlockLink', function(e) {
            if (!chatState.isDirectMessageDeliveryWindowOpened) {
                e.preventDefault();
                return false;
            }
        });

        // Notes edit
        $('#lwEditNotesBtn').on('click', function() {
            $('#lwNotesDisplay').hide();
            $('#lwNotesForm').show();
        });

        $('#lwSaveNotesBtn').on('click', function() {
            if (!chatState.contact['__data']) {
                chatState.contact['__data'] = {};
            }
            chatState.contact['__data']['contact_notes'] = $('#lwContactNotes').val();
            $('#lwNotesDisplay').text($('#lwContactNotes').val()).show();
            $('#lwNotesForm').hide();
        });

        // AI Bot enable/disable
        $('#lwEnableAiBot').on('change', function() {
            chatState.isAiChatBotEnabled = $(this).is(':checked');
            $('#lwEnableAiBotHidden').val(chatState.isAiChatBotEnabled ? '1' : '');
        });

        // Reply Bot enable/disable
        $('#lwEnableReplyBot').on('change', function() {
            chatState.isReplyBotEnable = $(this).is(':checked');
            $('#lwEnableReplyBotHidden').val(chatState.isReplyBotEnable ? '1' : '');
        });

        // Track contact changes when clicking on contact list items
        $(document).on('click', '.lw-contact', function(e) {
            e.preventDefault();

            var newContactUid = $(this).attr('data-contact-uid');
            var href = $(this).attr('href');
            var currentUid = chatState.contact ? chatState.contact._uid : null;

            console.log('Contact clicked:', newContactUid, 'href:', href);

            if (!newContactUid || !href) {
                console.warn('No contact UID or href found');
                return;
            }

            if (newContactUid === currentUid) {
                console.log('Same contact, skipping');
                return;
            }

            // Resetear contador cuando cambia el contacto
            lastMessageCount = 0;

            // Hacer la llamada AJAX para cargar los datos del contacto
            $.ajax({
                url: href,
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    console.log('AJAX response received:', response);
                    if (response.success && response.data) {
                        // Llamar al callback updateContactData
                        if (typeof window.updateContactData === 'function') {
                            window.updateContactData(response);
                        }
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading contact:', error);
                }
            });
        });
    }

    // ========== INITIALIZATION ==========
    function init() {
        bindEvents();
        // NO renderizar contactos aquí - el sistema AJAX los carga
        // renderContactList();
        // NO renderizar mensajes aquí - se cargarán vía AJAX
        // renderMessages();
        renderLabelsList();
        updateContactDisplay();
        updateUnreadCounts();

        // Show/hide load more buttons
        if (chatState.contactsPaginatePage > 0) {
            $('#lwLoadMoreContacts').show();
        }

        if (chatState.messagePaginatePage > 0) {
            $('#lwLoadEarlierMessages').show();
        }

        // Start smart polling (uno solo para todo)
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                pollingTimeout = setTimeout(smartPoll, 3000);
            });
        } else {
            pollingTimeout = setTimeout(smartPoll, 3000);
        }

        // Store state for external access
        window.chatState = chatState;
    }

    init();
});
</script>

{!! __yesset('dist/emojionearea/emojionearea.min.js', true) !!}

<!-- Contact block template -->
<script type="text/template" id="lwBlockContact-template">
    <h2>{{ __tr('Are You Sure!') }}</h2>
    <p>{{ __tr('You want to block this Contact?') }}</p>
</script>

<!-- Contact unblock template -->
<script type="text/template" id="lwUnblockContact-template">
    <h2>{{ __tr('Are You Sure!') }}</h2>
    <p>{{ __tr('You want to unblock this Contact?') }}</p>
</script>

<script>
// Script de compatibilidad con el sistema (usa __DataRequest, __Utils, appFuncs)
(function($) {
    'use strict';
    window.isPageRefresh = false;
    window.messagePaginatePage = 1;
    window.searchValue = '';
    window.showUnreadContactsOnly = 0;
    window.loadEarlierMessages = function(responseData, callbackParams) {
        __DataRequest.get(__Utils.apiURL('{!! route('vendor.chat_message.contact.view', ['contactUid', 'way' => 'prepend', 'page', 'assigned' => ($assigned ?? '')]) !!}',{'contactUid': $('#lwWhatsAppChatWindow').attr('data-contact-uid'),'page':'page='+ window.messagePaginatePage}),{}, function() {});
        if(callbackParams) {
            appFuncs.modelSuccessCallback(responseData, callbackParams);
        }
    };
    window.onUpdateContactDetails = function(responseData, callbackParams) {
        __DataRequest.get(__Utils.apiURL('{!! route('vendor.chat_message.contact.view', ['contactUid', 'current_page', 'assigned' => ($assigned ?? '')]) !!}',{'contactUid': $('#lwWhatsAppChatWindow').attr('data-contact-uid'),'current_page':'current_page='+ window.messagePaginatePage}),{}, function() {});
        if(callbackParams) {
            appFuncs.modelSuccessCallback(responseData, callbackParams);
        }
    };
    window.contactsPaginatePage = 1;
    window.loadMoreContacts = function(responseData, callbackParams) {
        __DataRequest.get(__Utils.apiURL("{!! route('vendor.contacts.data.read', ['contactUid', 'page' => '', 'way' => 'append', 'search' => '', 'unread_only' => '', 'assigned' => ($assigned ?? '')]) !!}", {'contactUid': $('#lwWhatsAppChatWindow').attr('data-contact-uid'),'page':'page='+ window.contactsPaginatePage + '&', 'search':'search='+ window.searchValue + '&', 'unread_only':'unread_only='+ window.showUnreadContactsOnly + '&'}),{}, function() {});
    };
    window.searchContacts = function(responseData, callbackParams) {
        var selectedLabels = $('.lw-search-labels:checked').val();
        window.contactsPaginatePage = 1;
        __DataRequest.updateModels({
            contactsPaginatePage: 1,
        });
        __DataRequest.get(__Utils.apiURL("{!! route('vendor.contacts.data.read', ['contactUid', 'page' => '', 'way' => '', 'search' => '','selected_labels' => '', 'unread_only' => '', 'assigned' => ($assigned ?? '')]) !!}", {'contactUid': $('#lwWhatsAppChatWindow').attr('data-contact-uid'),'page':'page='+ window.contactsPaginatePage + '&', 'search':'search='+ window.searchValue + '&','selected_labels':'selected_labels='+ selectedLabels + '&', 'unread_only':'unread_only='+ window.showUnreadContactsOnly + '&'}),{}, function(response) {
            // Actualizar chatState cuando la respuesta llega
            if (response && response.data && response.data.contacts) {
                if (window.chatState) {
                    // Convertir objeto de contactos a array
                    var contactsArray = Object.values(response.data.contacts);
                    // Ordenar manualmente (sin underscore)
                    contactsArray.sort(function(a, b) {
                        var dateA = a.last_message ? a.last_message.messaged_at : '1970-01-01';
                        var dateB = b.last_message ? b.last_message.messaged_at : '1970-01-01';
                        return new Date(dateB) - new Date(dateA);
                    });
                    window.chatState.filteredContacts = contactsArray;
                    // Renderizar si la función existe
                    if (typeof window.renderContactList === 'function') {
                        window.renderContactList();
                    }
                }
            }
        });
    };
    window.updateContactList = function(responseData, callbackParams) {
        __DataRequest.get(__Utils.apiURL("{!! route('vendor.contacts.data.read', ['contactUid', 'page' => '', 'assigned' => ($assigned ?? '')]) !!}", {'contactUid': $('#lwWhatsAppChatWindow').attr('data-contact-uid'),'page':'page='+ window.contactsPaginatePage + '&'}),{}, function(response) {
            // Actualizar chatState cuando la respuesta llega
            if (response && response.data && response.data.contacts) {
                if (window.chatState) {
                    // Convertir objeto de contactos a array
                    var contactsArray = Object.values(response.data.contacts);
                    // Ordenar manualmente (sin underscore)
                    contactsArray.sort(function(a, b) {
                        var dateA = a.last_message ? a.last_message.messaged_at : '1970-01-01';
                        var dateB = b.last_message ? b.last_message.messaged_at : '1970-01-01';
                        return new Date(dateB) - new Date(dateA);
                    });
                    window.chatState.filteredContacts = contactsArray;
                    // Renderizar si la función existe
                    if (typeof window.renderContactList === 'function') {
                        window.renderContactList();
                    }
                }
            }
        });
    };
    window.updateContactInfo = function(responseData) {
        $('#lwCurrentlyAssignedUserUid')[0].selectize.setValue(responseData.data.currentlyAssignedUserUid);
    };
    // Callback al hacer clic en un contacto - actualiza todos los datos
    window.updateContactData = function(responseData) {
        console.log('=== UPDATE CONTACT DATA ===');
        console.log('Full response:', responseData);
        console.log('Debug info:', responseData.data ? responseData.data.debug : 'NO DATA');
        console.log('contactUid_received:', responseData.data && responseData.data.debug ? responseData.data.debug.contactUid_received : 'NO DEBUG');
        console.log('========================');

        if (!responseData || !responseData.data) {
            console.error('updateContactData - no data in response');
            return;
        }

        console.log('updateContactData - contact:', responseData.data.contact);
        console.log('updateContactData - messages count:', responseData.data.whatsappMessageLogs ? responseData.data.whatsappMessageLogs.length : 0);
        console.log('updateContactData - contacts count:', responseData.data.contacts ? responseData.data.contacts.length : 0);

        // Actualizar chatState con los nuevos datos
        if (responseData.data.contact && window.chatState) {
            window.chatState.contact = responseData.data.contact;
        }
        if (responseData.data.whatsappMessageLogs && window.chatState) {
            window.chatState.whatsappMessageLogs = responseData.data.whatsappMessageLogs;
        }
        if (responseData.data.contacts && window.chatState) {
            var contactsArray = Object.values(responseData.data.contacts);
            contactsArray.sort(function(a, b) {
                var dateA = a.last_message ? a.last_message.messaged_at : '1970-01-01';
                var dateB = b.last_message ? b.last_message.messaged_at : '1970-01-01';
                return new Date(dateB) - new Date(dateA);
            });
            window.chatState.filteredContacts = contactsArray;
        }

        // Renderizar todo
        if (window.chatState) {
            // Actualizar selectize
            if (responseData.data.currentlyAssignedUserUid) {
                $('#lwCurrentlyAssignedUserUid')[0].selectize.setValue(responseData.data.currentlyAssignedUserUid);
            }
            // Renderizar mensajes
            if (typeof window.renderMessages === 'function') {
                window.renderMessages();
            }
            // Renderizar contactos (para actualizar el seleccionado)
            if (typeof window.renderContactList === 'function') {
                window.renderContactList();
            }
            // Actualizar vista del contacto
            if (typeof window.updateContactDisplay === 'function') {
                window.updateContactDisplay();
            }
        }
    };
    window.onNewLabelCreated = function(responseData) {
        $('#lwLabelFieldTitle').val('');
    };
    window.updateManageLabelsList = function(responseData) {
        if(responseData.reaction == 1) {
            window.onUpdateContactDetails();
        }
    };
    window.onUpdateLabels = function(responseData) {
        if(responseData.reaction == 1) {
            window.updateContactList();
        }
    };
    // Cargar contactos vía AJAX (sistema original)
    window.updateContactList();
    window.onUpdateContactDetails();
    window.lwMessengerEmojiArea = $(".lw-input-emoji").emojioneArea({
    useInternalCDN: true,
    pickerPosition: "top",
    searchPlaceholder: "{{ __tr('Search') }}",
    buttonTitle: "{{ __tr('Use the TAB key to insert emoji faster') }}",
    events: {
        'emojibtn.click': function (editor, event) {
            this.hidePicker();
        },
        keyUp: function (editor, event) {
            if (event && event.which == 13 && !event.shiftKey && $.trim(this.getText())) {
                $('.lw-input-emoji').val(this.getText());
                $('#whatsAppMessengerForm').submit();
                this.hidePicker();
                appFuncs.resetForm();
            }
        }
    }
});
})(jQuery);
</script>

<script>
// Workaround: Handle Clear Chat Link with POST method
// Global function to handle the click event
function handleClearChat(event) {
    event.preventDefault();
    event.stopPropagation();

    var url = null;
    // Try to get URL from the first lwClearChatLink element that has data-clear-url
    $('#lwClearChatLink').each(function() {
        var dataUrl = $(this).data('clear-url');
        if (dataUrl) {
            url = dataUrl;
            return false; // break loop
        }
    });

    if (!url) {
        console.error('Clear chat URL not found');
        alert('{{ __tr('Error: Clear chat URL not found. Please try again.') }}');
        return false;
    }

    console.log('Clear chat URL:', url);

    // Show confirmation
    var confirmTitle = '{{ __tr('Are you sure you want to clear chat history for this contact?') }}';
    var confirmMessage = '{{ __tr('Only chat history will be deleted permanently, it won\'t delete campaign messages.') }}';

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: confirmTitle,
            text: confirmMessage,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '{{ __tr('Yes, clear it!') }}',
            cancelButtonText: '{{ __tr('Cancel') }}'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        console.log('Clear chat response:', response);
                        if (response.reaction == 1 || response.reaction === 1) {
                            // Recargar mensajes desde el servidor usando el mismo método que el sistema
                            var contactUid = $('#lwWhatsAppChatWindow').attr('data-contact-uid');
                            var reloadUrl = __Utils.apiURL('{!! route('vendor.chat_message.contact.view', ['contactUid', 'assigned' => ($assigned ?? '')]) !!}', {'contactUid': contactUid});

                            __DataRequest.get(reloadUrl, {}, function(reloadResponse) {
                                console.log('Messages reloaded:', reloadResponse);
                                // Usar la función updateContactData si existe, ya que actualiza correctamente el chatState local
                                if (typeof window.updateContactData === 'function') {
                                    window.updateContactData(reloadResponse);
                                }
                                Swal.fire(
                                    '{{ __tr('Cleared!') }}',
                                    '{{ __tr('Chat history has been cleared.') }}',
                                    'success'
                                );
                            });
                        } else {
                            Swal.fire(
                                '{{ __tr('Error!') }}',
                                response.message || '{{ __tr('Something went wrong.') }}',
                                'error'
                            );
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Clear chat error:', xhr.responseText);
                        Swal.fire(
                            '{{ __tr('Error!') }}',
                            '{{ __tr('Failed to clear chat history.') }}',
                            'error'
                        );
                    }
                });
            }
        });
    } else {
        if (confirm(confirmTitle + '\n' + confirmMessage)) {
            $.ajax({
                url: url,
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function(response) {
                    // Recargar la página completa en fallback
                    window.location.reload();
                },
                error: function(xhr) {
                    alert('{{ __tr('Failed to clear chat history.') }}');
                }
            });
        }
    }
    return false;
}
</script>
@endpush
@endif
@endsection
