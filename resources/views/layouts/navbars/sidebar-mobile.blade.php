{{-- Sidebar Mobile User Menu --}}
<!-- User -->
<ul class="nav align-items-center d-md-none">
    <!--theme change -->
    @if(getAppSettings('allow_to_change_theme'))
        <li class="nav-item">
            @include('layouts.navbars.app-theme')
        </li>
    @endif
    <!--theme change -->
    <li class="nav-item">
        @include('layouts.navbars.locale-menu')
    </li>
    <li class="nav-item dropdown">
        <a class="nav-link" href="#" role="button" data-toggle="dropdown" aria-haspopup="true"
            aria-expanded="false">
            <div class="media align-items-center">
                <span class="avatar avatar-sm rounded-circle">
                    <i class="fa fa-user"></i>
                </span>
            </div>
        </a>
        <div class="dropdown-menu dropdown-menu-arrow dropdown-menu-right">
            <div class=" dropdown-header noti-title">
                <h6 class="text-overflow m-0">{{ __tr('Welcome!') }}</h6>
            </div>
            <a href="{{ route('user.profile.edit') }}" class="dropdown-item">
                <i class="fa fa-user"></i>
                <span>{{ __tr('My profile') }}</span>
            </a>
            <div class="dropdown-divider"></div>
            <a data-method="post" href="{{ route('auth.logout') }}" class="dropdown-item lw-ajax-link-action">
                <i class="fas fa-sign-out-alt"></i>
                <span>{{ __tr('Logout') }}</span>
            </a>
        </div>
    </li>
</ul>
