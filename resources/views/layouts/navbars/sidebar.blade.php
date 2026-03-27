@php
    //user current theme
    $currentAppTheme = getUserAppTheme();
    //check if WhatsApp business account is ready
    $isWhatsAppReady = isWhatsAppBusinessAccountReady();
@endphp

<nav class="navbar navbar-vertical fixed-left navbar-expand-md navbar-light bg-white lw-sidebar-container"
    id="sidenav-main">
    <div class="container-fluid">
        {{-- Brand/Logo --}}
        @include('layouts.navbars.sidebar-brand')

        {{-- Mobile User Menu --}}
        @include('layouts.navbars.sidebar-mobile')

        {{-- Collapse --}}
        <div class="collapse navbar-collapse" id="sidenav-collapse-main">
            {{-- Collapse header --}}
            <div class="navbar-collapse-header d-md-none">
                <div class="row">
                    <div class="col-6 collapse-brand">
                        <a href="{{ url('/') }}">

                            <!-- App Theme Change -->
                            @if($currentAppTheme == 'dark')

                                <!-- dark theme logo  -->
                                <img src="{{ getAppSettings('dark_theme_logo_image_url') }}" class="dark-theme-logo "
                                    alt="{{ getAppSettings('name') }}">

                                <!-- /dark theme -->
                            @elseif($currentAppTheme == 'system_default')

                                <!-- dark theme logo  -->
                                <img src="{{ getAppSettings('dark_theme_logo_image_url') }}"
                                    class="dark-theme-logo system-theme-dark-logo" alt="{{ getAppSettings('name') }}">
                                <!-- light theme logo  -->
                                <img src="{{ getAppSettings('logo_image_url') }}"
                                    class="light-theme-logo system-theme-light-logo" alt="{{ getAppSettings('name') }}">


                            @else

                                <!-- light theme logo  -->
                                <img src="{{ getAppSettings('logo_image_url') }}" class="light-theme-logo "
                                    alt="{{ getAppSettings('name') }}">
                                <!-- /light theme -->

                            @endif
                            <!-- /App Theme Change -->


                        </a>
                    </div>
                    <div class="col-6 collapse-close">
                        <button type="button" class="navbar-toggler" data-toggle="collapse"
                            data-target="#sidenav-collapse-main" aria-controls="sidenav-main" aria-expanded="false"
                            aria-label="Toggle sidenav">
                            <span></span>
                            <span></span>
                        </button>
                    </div>
                </div>
            </div>
            {{-- /Collapse header --}}

            {{-- Navigation --}}
            <ul class="navbar-nav">
                {{-- Central (Super Admin) Menu --}}
                @if (hasCentralAccess())
                    @include('layouts.navbars.sidebar-central')
                @endif

                {{-- Vendor (Client) Menu --}}
                @if (hasVendorAccess() or hasVendorUserAccess())
                    @include('layouts.navbars.sidebar-vendor')
                @endif
            </ul>
        </div>
    </div>
</nav>