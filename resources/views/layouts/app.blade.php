@php
$currentAppTheme = getUserAppTheme();

$hasVendorAccess = hasVendorAccess() || hasVendorUserAccess();
$hasMessagingAccess = $hasVendorAccess && hasVendorAccess('messaging');
$isRestrictedVendorUser = hasVendorUserAccess() && hasVendorAccess('assigned_chats_only');

@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $CURRENT_LOCALE_DIRECTION }}">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) && $title ? $title : __tr('Welcome') }} - {{ getAppSettings('name') }}</title>

    <link href="{{ getAppSettings('favicon_image_url') }}" rel="icon">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Lato:ital,wght@0,100;0,300;0,400;0,700;0,900;1,100;1,300;1,400;1,700;1,900&family=Nunito+Sans:ital,opsz,wght@0,6..12,200..1000;1,6..12,200..1000&family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap" rel="stylesheet">
    @stack('head')
    {!! __yesset([
        'static-assets/packages/fontawesome/css/all.css',
        'dist/css/common-vendorlibs.css',
        'dist/css/vendorlibs.css',
        'argon/css/argon.min.css',
        'dist/css/app.css',
    ]) !!}
    
    @if($currentAppTheme == 'dark')
        <link rel="stylesheet" href="{{ __yesset('dist/css/dark-theme.css') }}">
        <link href="{{ getAppSettings('dark_theme_favicon_image_url') }}" rel="icon" media="(prefers-color-scheme: dark)">
    @elseif($currentAppTheme == 'system_default')
        <link rel="stylesheet" href="{{ __yesset('dist/css/dark-theme.css') }}" media="(prefers-color-scheme: dark)">
    @endif

    <link href="{{ route('app.load_custom_style') }}" rel="stylesheet" />
    @if(getAppSettings('page_head_code'))
        {!! getAppSettings('page_head_code') !!}
    @endif
    <style>[x-cloak] { display: none !important; }</style>
    
    @stack('css')
</head>

<body class="{{ $hasVendorAccess ? 'lw-minimized-menu' : '' }} pb-5 {{ isLoggedIn() ? 'lw-authenticated-page' : 'lw-guest-page' }} {{ $class ?? '' }}"
    x-cloak
    x-data="{disableSoundForMessageNotification:{{ getVendorSettings('is_disabled_message_sound_notification') ? 1 : 0 }},unreadMessagesCount:null}">
    @auth()
        @include('layouts.navbars.sidebar')
    @endauth

    <div class="main-content">
        @include('layouts.navbars.navbar')
       
        @if(hasVendorAccess() && !View::hasSection('no-plan-alert'))
            @php
            $vendorPlanDetails = vendorPlanDetails(null, null, getVendorId());
            @endphp
            @if(!$vendorPlanDetails->hasActivePlan())
                <div class="container mt-5 pt-5">
                    <div class="alert alert-danger text-center">{{ $vendorPlanDetails->message }}</div>
                </div>
            @elseif($vendorPlanDetails->is_expiring)
                <div class="container mt-5 pt-5">
                    <div class="alert alert-warning text-center">
                        {{ __tr('Your subscription plan is expiring on __endAt__', ['__endAt__' => formatDate($vendorPlanDetails->ends_at)]) }}
                    </div>
                </div>
            @endif
        @endif
        
        @yield('content')
    </div>
    
    @guest()
        @include('layouts.footers.guest')
    @endguest
    
    <?= __yesset(['dist/js/common-vendorlibs.js','dist/js/vendorlibs.js', 'argon/bootstrap/dist/js/bootstrap.bundle.min.js', 'argon/js/argon.js', 'dist/push-js/push.min.js'], true) ?>
    @stack('js')
    @stack('scripts')
    
    @if($hasVendorAccess)
        <x-lw.modal id="lwScanMeDialog" :header="__tr('Scan QR Code to Start Chat')">
            @if(getVendorSettings('current_phone_number_number'))
                <div class="alert alert-dark text-center text-success">
                    {{ __tr('You can use following QR Codes to invite people to get connect with you on this platform.') }}
                </div>
                @if(!empty(getVendorSettings('whatsapp_phone_numbers')))
                    @foreach(getVendorSettings('whatsapp_phone_numbers') as $whatsappPhoneNumber)
                        <fieldset class="text-center">
                            <legend class="text-center">{{ $whatsappPhoneNumber['verified_name'] }} ({{ $whatsappPhoneNumber['display_phone_number'] }})</legend>
                            <div class="text-center">
                                <img class="lw-qr-image" src="{{ route('vendor.whatsapp_qr', ['vendorUid' => getVendorUid(), 'phoneNumber' => cleanDisplayPhoneNumber($whatsappPhoneNumber['display_phone_number'])]) }}">
                            </div>
                            <div class="form-group">
                                <h3 class="text-muted">{{ __tr('Phone Number') }}</h3>
                                <h3 class="text-success">{{ $whatsappPhoneNumber['display_phone_number'] }}</h3>
                                <label>{{ __tr('URL for QR Image') }}</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" readonly value="{{ route('vendor.whatsapp_qr', ['vendorUid' => getVendorUid(), 'phoneNumber' => cleanDisplayPhoneNumber($whatsappPhoneNumber['display_phone_number'])]) }}">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-light" type="button" onclick="lwCopyToClipboard(this)">
                                            <?= __tr('Copy') ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <h3 class="text-muted">{{ __tr('WhatsApp URL') }}</h3>
                                <div class="input-group">
                                    <input type="text" class="form-control" readonly value="https://wa.me/{{ cleanDisplayPhoneNumber($whatsappPhoneNumber['display_phone_number']) }}">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-light" type="button" onclick="lwCopyToClipboard(this)">
                                            <?= __tr('Copy') ?>
                                        </button>
                                        <a class="btn btn-outline-success" target="_blank" href="https://api.whatsapp.com/send?phone={{ cleanDisplayPhoneNumber($whatsappPhoneNumber['display_phone_number']) }}">
                                            <i class="fab fa-whatsapp"></i> {{ __tr('WhatsApp Now') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </fieldset>
                    @endforeach
                @else
                    <div class="alert alert-info">{{ __tr('Please resync phone numbers.') }}</div>
                @endif
            @else
                <div class="text-danger">{{ __tr('Phone number does not configured yet.') }}</div>
            @endif
        </x-lw.modal>
        
        <template x-if="!disableSoundForMessageNotification">
            <audio id="lwMessageAlertTone">
                <source src="{{ asset('/static-assets/audio/whatsapp-notification-tone.mp3') }}" type="audio/mpeg">
            </audio>
        </template>
    @endif
    
    <script>
        window.appConfig = {
            debug: "{{ config('app.debug') }}",
            csrf_token: "{{ csrf_token() }}",
            locale: '{{ app()->getLocale() }}',
            vendorUid: '{{ getVendorUid() }}',
            broadcast_connection_driver: "{{ getAppSettings('broadcast_connection_driver') }}",
            pusher: {
                key: "{{ config('broadcasting.connections.pusher.key') }}",
                cluster: "{{ config('broadcasting.connections.pusher.options.cluster') }}",
                host: "{{ config('broadcasting.connections.pusher.options.host') }}",
                port: "{{ config('broadcasting.connections.pusher.options.port') }}",
                useTLS: "{{ config('broadcasting.connections.pusher.options.useTLS') }}",
                encrypted: "{{ config('broadcasting.connections.pusher.options.encrypted') }}",
                authEndpoint: "{{ url('/broadcasting/auth') }}",
                timeout: 5000,
                auth: {
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                }
            },
        };
    </script>
    
    <?= __yesset(['dist/js/jsware.js', 'dist/js/app.js', 'dist/js/alpinejs.min.js'], true) ?>
    
    @if($hasVendorAccess)
        {!! __yesset('dist/js/bootstrap.js', true) !!}
    @endif
    
    @stack('vendorLibs')
    <script src="{{ route('vendor.load_server_compiled_js') }}"></script>
    <script src="{{ asset('dist/js/memory-optimizer.js') }}"></script>
    @stack('footer')
    @stack('appScripts')
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var hasVendorAccess = {{ $hasVendorAccess ? 'true' : 'false' }};
            var hasMessagingAccess = {{ $hasMessagingAccess ? 'true' : 'false' }};
            var isRestrictedVendorUser = {{ $isRestrictedVendorUser ? 'true' : 'false' }};
            var loggedInUserId = '{{ getUserId() }}';
            
            @if(session('alertMessage'))
                showAlert("{{ session('alertMessage') }}", "{{ session('alertMessageType') ?? 'info' }}");
                @php session()->forget('alertMessage'); session()->forget('alertMessageType'); @endphp
            @endif
            
            __Utils.setTranslation({
                'processing': "{{ __tr('processing') }}",
                'uploader_default_text': "<span class=\"filepond--label-action\">{{ __tr('Drag & Drop Files or Browse') }}</span>",
                "confirmation_yes": "{{ __tr('Yes') }}",
                "confirmation_no": "{{ __tr('No') }}"
            });
            
            if (typeof Push !== 'undefined' && !Push.Permission.has()) {
                Push.Permission.request();
            }
            
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register("{{ asset('dist/push-js/serviceWorker.min.js') }}");
            }
            
            var isWindowTabActive = true;
            $(window).on('blur focus', function(e) {
                var prevType = $(this).data('prevType');
                if (prevType != e.type) {
                    switch (e.type) {
                        case 'blur':
                            isWindowTabActive = false;
                            break;
                        case 'focus':
                            isWindowTabActive = true;
                            break;
                    }
                }
                $(this).data('prevType', e.type);
            });
            
            if (hasVendorAccess) {
                var broadcastActionDebounce, campaignActionDebounce, lastEventData, lastCampaignStatus, demoNumbers, vendorEchoChannel;
                
                if (window.Echo && window.appConfig.vendorUid) {
                    vendorEchoChannel = window.Echo.private('vendor-channel.' + window.appConfig.vendorUid).listen('.VendorChannelBroadcast', function(data) {
                        var currentEventData = JSON.stringify({
                            contactUid: data.contactUid,
                            campaignUid: data.campaignUid,
                            assignedUserId: data.assignedUserId,
                            isNewIncomingMessage: data.isNewIncomingMessage
                        });
                        
                        if (lastEventData === currentEventData) {
                            return true;
                        }
                        
                        if (!data.campaignUid && (!isRestrictedVendorUser || (isRestrictedVendorUser && (data.assignedUserId == loggedInUserId)))) {
                            if (isWindowTabActive && data.contactUid && $('[data-contact-uid=' + data.contactUid + ']').length) {
                                __DataRequest.get(__Utils.apiURL("{{ route('vendor.chat_message.data.read', ['contactUid', 'way']) }}{{ (isset($assigned) and $assigned) ? '?assigned=to-me' : '' }}", {'contactUid': data.contactUid, 'way': 'prepend'}), {}, function(responseData) {
                                    __DataRequest.updateModels({
                                        '@whatsappMessageLogs': 'append',
                                        'whatsappMessageLogs': responseData.client_models.whatsappMessageLogs
                                    });
                                    window.lwScrollTo('#lwEndOfChats', true);
                                });
                            } else if (!isRestrictedVendorUser || (isRestrictedVendorUser && (data.assignedUserId == loggedInUserId))) {
                                if (data.isNewIncomingMessage && $('#lwMessageAlertTone').length) {
                                    $('#lwMessageAlertTone')[0].play();
                                    if (!isWindowTabActive && typeof Push !== 'undefined') {
                                        Push.create("{{ getAppSettings('name') }} - {{ __tr('New Message') }}", {
                                            body: data.contactDescription,
                                            icon: "{{ getAppSettings('small_logo_image_url') }}",
                                            onClick: function() {
                                                window.focus();
                                                this.close();
                                            }
                                        });
                                    }
                                }
                            }
                        }
                        
                        lastEventData = currentEventData;
                        
                        clearTimeout(broadcastActionDebounce);
                        broadcastActionDebounce = setTimeout(function() {
                            if (data.eventModelUpdate) {
                                __DataRequest.updateModels(data.eventModelUpdate);
                            }
                            
                            if (hasMessagingAccess && !data.campaignUid && (!isRestrictedVendorUser || (isRestrictedVendorUser && (data.assignedUserId == loggedInUserId)))) {
                                if (data.isNewIncomingMessage) {
                                    // Ruta no implementada: __DataRequest.get("{{ route('vendor.chat_message.read.unread_count') }}", {}, function() {});
                                }
                                if ($('.lw-whatsapp-chat-window').length) {
                                    __DataRequest.get('{{ url("vendor-console/contacts/data") }}?contactUid=' + data.contactUid, {}, function() {});
                                }
                            }
                        }, 1000);
                        
                        if (hasMessagingAccess) {
                            clearTimeout(campaignActionDebounce);
                            campaignActionDebounce = setTimeout(function() {
                                if (data.campaignUid && $('.lw-campaign-window-' + data.campaignUid).length) {
                                    var campaignStatusUrl = '{{ url("vendor-console/whatsapp/campaign/status") }}/' + data.campaignUid + '/data';
                                    __DataRequest.get(campaignStatusUrl, {}, function(responseData) {
                                        if (responseData.data.campaignStatus != lastCampaignStatus) {
                                            window.reloadDT('#lwCampaignQueueLog');
                                        }
                                        lastCampaignStatus = responseData.data.campaignStatus;
                                    });
                                }
                            }, 10000);
                        }
                    });
                }
                
                // La ruta vendor.chat_message.read.unread_count no está implementada
                // if (hasMessagingAccess) {
                //     __DataRequest.get("{{ route('vendor.chat_message.read.unread_count') }}", {}, function() {});
                // }
                
                window.addEventListener('beforeunload', function() {
                    if (broadcastActionDebounce) {
                        clearTimeout(broadcastActionDebounce);
                    }
                    if (campaignActionDebounce) {
                        clearTimeout(campaignActionDebounce);
                    }
                    if (vendorEchoChannel) {
                        window.Echo.leave('vendor-channel.' + window.appConfig.vendorUid);
                    }
                    lastEventData = null;
                    lastCampaignStatus = null;
                });
            }
            
            window.lwCopyToClipboard = function(btn) {
                var input = btn.closest('.input-group').querySelector('input');
                if (input) {
                    input.select();
                    document.execCommand('copy');
                    showAlert('{{ __tr("Copied!") }}', 'success');
                }
            };
        });
        
        {!! getAppSettings('page_footer_code_all') !!}
        
        @if(isLoggedIn())
            {!! getAppSettings('page_footer_code_logged_user_only') !!}
        @endif
    </script>
</body>
</html>