{{-- Sidebar Vendor - Client Menu --}}
@php
    $classText = $isWhatsAppReady ? 'collapsed' : 'ext-warning';
    $status = !$isWhatsAppReady ? 'true' : 'false';

    // Obtener agente activo y sus herramientas
    $activeAgent = \App\Models\AiAgent::where('vendors__id', getVendorId())
        ->where('is_active', 1)
        ->orderBy('created_at', 'desc')
        ->first();
    $enabledTools = $activeAgent ? $activeAgent->getFallbackTools() : [];
@endphp

{{-- Dashboard --}}
<li class="nav-item">
    <a class="nav-link {{ markAsActiveLink('vendor.console') }}" href="{{ route('vendor.console') }}">
        <i class="fa fa-tachometer-alt"></i>
        {{ __tr('Dashboard') }}
    </a>
</li>
{{-- Agente --}}
@if (hasVendorAccess('administrative'))
    <li class="nav-item">
        <a class="nav-link {{$classText}}" href="#vendorAgentNav" data-toggle="collapse" role="button"
            aria-expanded="{{$status}}" aria-controls="vendorAgentNav">
            <i class="fas fa-robot"></i>
            <span class="">{{ __tr('Agente') }}</span>
        </a>
        <div class="collapse @if(!$isWhatsAppReady) show @endif lw-expandable-nav" id="vendorAgentNav">
            <ul class="nav nav-sm flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= request()->routeIs('vendor.ai-agent.setup') ? 'active' : '' ?>"
                        href="<?= route('vendor.ai-agent.setup') ?>">
                        <i class="fas fa-brain"></i> {!! __tr('Mi Agente') !!}
                    </a>
                </li>

                {{-- Herramientas del Agente - Solo si hay agente activo con herramientas --}}
                @if($activeAgent && !empty($enabledTools))
                    <li class="nav-item-divider mt-2"></li>
                    <li class="nav-item-header px-3">{{ __tr('Herramientas') }}</li>

                    {{-- Panel de Herramientas --}}
                    <li class="nav-item">
                        <a class="nav-link {{ markAsActiveLink('vendor.ai-agent.tools.index') }}"
                            href="<?= route('vendor.ai-agent.tools.index') ?>">
                            <i class="fas fa-tools text-primary"></i> {{ __tr('Herramientas') }}
                        </a>
                    </li>

                    @if(in_array('appointments', $enabledTools))
                    <li class="nav-item">
                        <a class="nav-link {{ markAsActiveLink('vendor.ai-agent.appointments') }}"
                            href="<?= route('vendor.ai-agent.appointments') ?>">
                            <i class="fas fa-calendar-check text-primary"></i> {{ __tr('Agenda') }}
                        </a>
                    </li>
                    @endif

                    @if(in_array('products', $enabledTools))
                    <li class="nav-item">
                        <a class="nav-link {{ markAsActiveLink('vendor.ai-agent.products') }}"
                            href="<?= route('vendor.ai-agent.products') ?>">
                            <i class="fas fa-tags text-success"></i> {{ __tr('Productos') }}
                        </a>
                    </li>
                    @endif

                    @if(in_array('orders', $enabledTools))
                    <li class="nav-item">
                        <a class="nav-link {{ markAsActiveLink('vendor.ai-agent.orders') }}"
                            href="<?= route('vendor.ai-agent.orders') ?>">
                            <i class="fas fa-shopping-cart text-warning"></i> {{ __tr('Pedidos') }}
                        </a>
                    </li>
                    @endif


                @endif
            </ul>
        </div>
    </li>
@endif
@if (hasVendorAccess('messaging'))
    {{-- WhatsApp (renombrado de Messaging) --}}
    <li class="nav-item">
        <a class="nav-link" href="#vendorMessagingSubmenuNav" data-toggle="collapse" role="button"
            aria-expanded="{{$status}}" aria-controls="vendorMessagingSubmenuNav">
            <i class="fab fa-whatsapp text-success"></i>
            <span class="">{{ __tr('WhatsApp') }}</span>
        </a>
        <div class="collapse @if(!$isWhatsAppReady) show @endif lw-expandable-nav" id="vendorMessagingSubmenuNav">
            <ul class="nav nav-sm flex-column">
                {{-- Chat WhatsApp --}}
                <li class="nav-item">
                    <a class="nav-link {{ markAsActiveLink('vendor.chat_message.contact.view') }}"
                        href="{{ route('vendor.chat_message.contact.view') }}">
                        <i class="fas fa-comments text-success"></i> {{ __tr('Chat') }}
                    </a>
                </li>
                {{-- Campaigns --}}
                @if (hasVendorAccess('manage_campaigns'))
                    <li class="nav-item">
                        <a class="nav-link {{ markAsActiveLink('vendor.campaign.read.list_view') }}"
                            href="{{ route('vendor.campaign.read.list_view') }}">
                            <i class="fa fa-bullhorn"></i> {{ __tr('Campaigns') }}
                        </a>
                    </li>
                @endif
                {{-- Templates --}}
                @if (hasVendorAccess('manage_templates'))
                    <li class="nav-item">
                        <a class="nav-link {{ markAsActiveLink('vendor.whatsapp_service.templates.read.list_view') }}"
                            href="{{ route('vendor.whatsapp_service.templates.read.list_view') }}">
                            <i class="fa fa-layer-group"></i> {{ __tr('Templates') }}
                        </a>
                    </li>
                @endif
                {{-- Contacts --}}
                @if (hasVendorAccess('manage_contacts'))
                    <li class="nav-item">
                        <a class="nav-link" href="#vendorContactSubmenuNav" data-toggle="collapse" role="button"
                            aria-expanded="false" aria-controls="vendorContactSubmenuNav">
                            <i class="fa fa-users text-dark"></i> {{ __tr('Contacts') }}
                        </a>
                        <div class="collapse lw-expandable-nav" id="vendorContactSubmenuNav">
                            <ul class="nav nav-sm flex-column">
                                <li class="nav-item">
                                    <a class="nav-link {{ markAsActiveLink('vendor.contact.read.list_view') }}"
                                        href="{{ route('vendor.contact.read.list_view') }}">
                                        <i class="fa fa-list"></i> {{ __tr('List') }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ markAsActiveLink('vendor.contact.group.read.list_view') }}"
                                        href="{{ route('vendor.contact.group.read.list_view') }}">
                                        <i class="fa fa-list-alt"></i> {{ __tr('Groups') }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ markAsActiveLink('vendor.contact.custom_field.read.list_view') }}"
                                        href="{{ route('vendor.contact.custom_field.read.list_view') }}">
                                        <i class="fa fa-stream"></i> {{ __tr('Custom Fields') }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                @endif
                {{-- QR Code --}}
                <li class="nav-item">
                    <a class="nav-link" href="#" data-toggle="modal" data-target="#lwScanMeDialog">
                        <i class="fa fa-qrcode text-dark"></i> {{ __tr('QR Code') }}
                    </a>
                </li>
                {{-- WhatsApp Setup --}}
                <li class="nav-item">
                    <a class="nav-link <?= request()->routeIs('vendor.settings.whatsapp') ? 'active' : '' ?>
                                    @if(!$isWhatsAppReady) text-warning @endif"
                        href="<?= route('vendor.settings.whatsapp') ?>">
                        <i class="fab fa-whatsapp"></i> {{ __tr('WhatsApp Setup') }}
                        @if(!$isWhatsAppReady)<i class="fas fa-exclamation-triangle ml-1"></i>@endif
                    </a>
                </li>
            </ul>
        </div>
    </li>

    {{-- Instagram (link individual) --}}
    <li class="nav-item">
        <a class="nav-link {{ markAsActiveLink('vendor.chat.unified') }}"
            href="{{ route('vendor.chat.unified', ['channel' => 'instagram']) }}">
            <i class="fab fa-instagram text-danger"></i> {{ __tr('Instagram') }}
        </a>
    </li>

    {{-- Messenger (link individual) --}}
    <li class="nav-item">
        <a class="nav-link {{ markAsActiveLink('vendor.chat.unified') }}"
            href="{{ route('vendor.chat.unified', ['channel' => 'messenger']) }}">
            <i class="fab fa-facebook-messenger text-info"></i> {{ __tr('Messenger') }}
        </a>
    </li>
@endif



{{-- Bot Replies --}}
@if (hasVendorAccess('manage_bot_replies'))
    <li class="nav-item">
        <a class="nav-link" href="#vendorAutomationSubmenuNav" data-toggle="collapse" role="button" aria-expanded="false"
            aria-controls="vendorAutomationSubmenuNav">
            <i class="fas fa-comment-dots text-dark"></i>
            <span class="">{{ __tr('Bot Replies') }}</span>
        </a>
        <div class="collapse lw-expandable-nav" id="vendorAutomationSubmenuNav">
            <ul class="nav nav-sm flex-column">
                <li class="nav-item">
                    <a class="nav-link {{ markAsActiveLink('vendor.bot_reply.read.list_view') }}"
                        href="{{ route('vendor.bot_reply.read.list_view') }}">
                        <i class="fas fa-list"></i> {{ __tr('List') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ markAsActiveLink('vendor.bot_reply.bot_flow.read.list_view') }}"
                        href="{{ route('vendor.bot_reply.bot_flow.read.list_view') }}">
                        <i class="fas fa-project-diagram"></i> {{ __tr('Flows') }}
                    </a>
                </li>
            </ul>
        </div>
    </li>
@endif

@if (hasVendorAccess('administrative'))
    {{-- Message Log --}}
    <li class="nav-item">
        <a class="nav-link {{ markAsActiveLink('vendor.whatsapp.message.log.view') }}"
            href="{{ route('vendor.whatsapp.message.log.view') }}">
            <i class="fas fa-history"></i> {{ __tr('Message Log') }}
        </a>
    </li>

    {{-- Settings --}}
    <li class="nav-item">
        <a class="nav-link {{$classText}}" href="#vendorSettingsNav" data-toggle="collapse" role="button"
            aria-expanded="{{$status}}" aria-controls="vendorSettingsNav">
            <i class="fa fa-cogs"></i>
            <span class="">{{ __tr('Settings') }}</span>
        </a>
        <div class="collapse @if(!$isWhatsAppReady) show @endif lw-expandable-nav" id="vendorSettingsNav">
            <ul class="nav nav-sm flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= request()->routeIs('vendor.settings.general') ? 'active' : '' ?>"
                        href="<?= route('vendor.settings.general') ?>">
                        <i class="fa fa-cog"></i> {{ __tr('General') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ markAsActiveLink('subscription.read.show') }}"
                        href="{{ route('subscription.read.show') }}">
                        <i class="fa fa-id-card"></i> {{ __tr('My Subscription') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ markAsActiveLink('vendor.user.read.list_view') }}"
                        href="{{ route('vendor.user.read.list_view') }}">
                        <i class="fa fa-users"></i> {{ __tr('Team Members') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= request()->routeIs('vendor.settings.ai-chat-bot') ? 'active' : '' ?>"
                        href="<?= route('vendor.settings.ai-chat-bot') ?>">
                        <i class="fa fa-brain"></i> {!! __tr('AI Bot & Bot Settings') !!}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= request()->routeIs('vendor.settings.api-access') ? 'active' : '' ?>"
                        href="<?= route('vendor.settings.api-access') ?>">
                        <i class="fa fa-terminal"></i> {!! __tr('API & Webhook') !!}
                    </a>
                </li>
                @stack('vendorSidebarSettingsLinks')
            </ul>
        </div>
    </li>
@endif