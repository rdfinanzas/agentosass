{{-- Sidebar Brand/Logo --}}
<span>
    <!-- Toggler -->
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#sidenav-collapse-main"
        aria-controls="sidenav-main" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span><span class="fa fa-bars d-none"></span>
    </button>
    <!-- Brand -->
    <a class="navbar-brand pt-0 d-none d-sm-inline" href="{{ url('/') }}">
        <!-- App Theme Change -->
        @if($currentAppTheme == 'dark')
            <!-- dark theme -->
            <img src="{{ getAppSettings('dark_theme_logo_image_url') }}"
                class="navbar-brand-img lw-sidebar-logo-normal dark-theme-logo text-dark"
                alt="{{ getAppSettings('name') }}">
            <img src="{{ getAppSettings('dark_theme_small_logo_image_url') }}"
                class="navbar-brand-img lw-sidebar-logo-small dark-theme-small-logo text-dark"
                alt="{{ getAppSettings('name') }}">
            <!-- /dark theme -->
        @elseif($currentAppTheme == 'system_default')
            <!-- dark theme -->
            <img src="{{ getAppSettings('dark_theme_logo_image_url') }}"
                class="navbar-brand-img lw-sidebar-logo-normal dark-theme-logo system-theme-dark-logo text-dark"
                alt="{{ getAppSettings('name') }}" media="(prefers-color-scheme: dark)">
            <img src="{{ getAppSettings('dark_theme_small_logo_image_url') }}"
                class="navbar-brand-img lw-sidebar-logo-small dark-theme-small-logo system-theme-dark-small-logo text-dark"
                alt="{{ getAppSettings('name') }}">
            <!-- /dark theme -->
            <!-- light theme -->
            <img src="{{ getAppSettings('logo_image_url') }}"
                class="navbar-brand-img lw-sidebar-logo-normal light-theme-logo system-theme-light-logo"
                alt="{{ getAppSettings('name') }}">
            <img src="{{ getAppSettings('small_logo_image_url') }}"
                class="navbar-brand-img lw-sidebar-logo-small light-theme-small-logo system-theme-light-small-logo text-dark"
                alt="{{ getAppSettings('name') }}">

        @else
            <!-- light theme -->
            <img src="{{ getAppSettings('logo_image_url') }}"
                class="navbar-brand-img lw-sidebar-logo-normal light-theme-logo" alt="{{ getAppSettings('name') }}">
            <img src="{{ getAppSettings('small_logo_image_url') }}"
                class="navbar-brand-img lw-sidebar-logo-small light-theme-small-logo text-dark"
                alt="{{ getAppSettings('name') }}">
            <!-- /light theme -->

        @endif
        <!-- /App Theme Change -->


    </a>
</span>
