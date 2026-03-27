{{-- Sidebar Central - Super Admin Menu --}}
<li class="nav-item">
    <a class="nav-link {{ markAsActiveLink('central.console') }}" href="{{ route('central.console') }}">
        <i class="fa fa-tachometer-alt"></i> {{ __tr('Dashboard') }}
    </a>
</li>

<li class="nav-item {{ markAsActiveLink('central.vendors') }}">
    <a class="nav-link" href="{{ route('central.vendors') }}">
        <i class="fa fa-store"></i> {{ __tr('Vendors') }}
    </a>
</li>

<li class="nav-item {{ markAsActiveLink('central.simulator') }}">
    <a class="nav-link" href="{{ route('central.simulator') }}">
        <i class="fas fa-robot"></i> {{ __tr('AI Simulator') }}
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="#lwSubscriptionSubMenu" data-toggle="collapse" role="button"
        aria-expanded="true" aria-controls="lwSubscriptionSubMenu">
        <i class="fa fa-user-tag text-dark"></i>
        <span class="nav-link-text">{{ __tr('Subscriptions') }}</span>
    </a>
    <div class="collapse show lw-expandable-nav" id="lwSubscriptionSubMenu">
        <ul class="nav nav-sm flex-column">
            <li class="nav-item {{ markAsActiveLink('central.subscriptions') }}">
                <a class="nav-link" href="{{ route('central.subscriptions') }}">
                    <i class="fa fa-sync-alt"></i> {{ __tr('Auto') }}
                </a>
            </li>
            <li
                class="nav-item {{ markAsActiveLink('central.subscription.manual_subscription.read.list_view') }}">
                <a class="nav-link"
                    href="{{ route('central.subscription.manual_subscription.read.list_view') }}">
                    <i class="fa fa-user-tag"></i> {{ __tr('Manual/Prepaid') }}
                    @if(getPendingSubscriptionCount())<span class="badge badge-danger ml-2">{{
                    getPendingSubscriptionCount() }}</span> @endif
                </a>
            </li>
        </ul>
    </div>
</li>

<li class="nav-item">
    <a class="nav-link {{ markAsActiveLink('manage.translations.languages') }}"
        href="{{ route('manage.translations.languages') }}">
        <i class="fa fa-language"></i> {{ __tr('Translations') }}
    </a>
</li>
<li class="nav-item ">
    <a class="nav-link {{ markAsActiveLink('page.list') }}" href="{{ route('page.list') }}">
        <i class="fas fa-file"></i> {{ __tr('Pages') }}
    </a>
</li>
<li class="nav-item">
    <a class="nav-link" href="#configurationMenu" data-toggle="collapse" role="button"
        aria-expanded="true" aria-controls="configurationMenu">
        <i class="fa fa-cogs text-dark"></i>
        <span class="nav-link-text">{{ __tr('Configurations') }}</span>
    </a>

    <div class="collapse show lw-expandable-nav" id="configurationMenu">
        <ul class="nav nav-sm flex-column">
            <li class="nav-item">
                <a class="nav-link {{ request('pageType') == 'general' ? 'active' : '' }}"
                    href="{{ route('manage.configuration.read', ['pageType' => 'general']) }}">
                    <i class="fa fa-cog"></i>
                    {{ __tr('General') }}
                </a>
            </li>
            <li class="nav-item {{ request('pageType') == 'user' ? 'active' : '' }}">
                <a class="nav-link"
                    href="{{ route('manage.configuration.read', ['pageType' => 'user']) }}">
                    <i class="fa fa-user"></i>
                    {!! __tr('User & Vendor') !!}
                </a>
            </li>
            <li class="nav-item {{ request('pageType') == 'currency' ? 'active' : '' }}">
                <a class="nav-link"
                    href="{{ route('manage.configuration.read', ['pageType' => 'currency']) }}">
                    <i class="fa fa-money-check-alt"></i>
                    {{ __tr('Currency') }}
                </a>
            </li>
            <li class="nav-item {{ markAsActiveLink('manage.configuration.payment') }}">
                <a class="nav-link <?= (isset($pageType) and $pageType == 'payment') ? 'active' : '' ?>"
                    href="<?= route('manage.configuration.read', ['pageType' => 'payment']) ?>">
                    <i class="fa fa-money-check-alt"></i>
                    {{ __tr('Payment Gateways') }}
                </a>
            </li>
            <li class="nav-item {{ markAsActiveLink('manage.configuration.subscription-plans') }}">
                <a class="nav-link" href="{{ route('manage.configuration.subscription-plans') }}">
                    <i class="fa fa-user"></i>
                    {{ __tr('Subscription Plans') }}
                </a>
            </li>
            <li class="nav-item {{ request('pageType') == 'email' ? 'active' : '' }}">
                <a class="nav-link"
                    href="{{ route('manage.configuration.read', ['pageType' => 'email']) }}">
                    <i class="fa fa-at"></i>
                    {{ __tr('Email') }}
                </a>
            </li>
            <li class="nav-item {{ request('pageType') == 'social-login' ? 'active' : '' }}">
                <a class="nav-link"
                    href="{{ route('manage.configuration.read', ['pageType' => 'social-login']) }}">
                    <i class="fas fa-user-plus"></i>
                    {{ __tr('Social Login') }}
                </a>
            </li>
            <li class="nav-item {{ request('pageType') == 'other' ? 'active' : '' }}">
                <a class="nav-link"
                    href="{{ route('manage.configuration.read', ['pageType' => 'other']) }}">
                    <i class="fa fa-cog"></i>
                    {!! __tr('Setup & Integrations') !!}
                </a>
            </li>
            <li class="nav-item {{ request('pageType') == 'misc' ? 'active' : '' }}">
                <a class="nav-link"
                    href="{{ route('manage.configuration.read', ['pageType' => 'misc']) }}">
                    <i class=" fa fa-cogs"></i>
                    {!! __tr('Misc') !!}
                </a>
            </li>
            <li class="nav-item {{ request('pageType') == 'whatsapp-onboarding' ? 'active' : '' }}">
                <a class="nav-link"
                    href="{{ route('manage.configuration.read', ['pageType' => 'whatsapp-onboarding']) }}">
                    <i class="fab fa-facebook text-blue"></i>
                    {!! __tr('WhatsApp Onboarding') !!}
                </a>
            </li>
            <li class="nav-item {{ markAsActiveLink('admin.industries.index') }}">
                <a class="nav-link" href="{{ route('admin.industries.index') }}">
                    <i class="fas fa-industry text-info"></i>
                    {!! __tr('Industrias') !!}
                </a>
            </li>
            <li class="nav-item {{ markAsActiveLink('admin.ai-prompts.index') }}">
                <a class="nav-link" href="{{ route('admin.ai-prompts.index') }}">
                    <i class="fas fa-robot text-primary"></i>
                    {!! __tr('AI Prompts') !!}
                </a>
            </li>
            <li class="nav-item {{ markAsActiveLink('admin.ai-config.index') }}">
                <a class="nav-link" href="{{ route('admin.ai-config.index') }}">
                    <i class="fas fa-sliders-h text-success"></i>
                    {!! __tr('AI Config') !!}
                </a>
            </li>
            @stack('centralSidebarSettingsLinks')
        </ul>
    </div>
</li>
