@extends('layouts.app', ['class' => 'main-content-has-bg'])

@section('content')
@include('layouts.headers.guest')
<div class="container lw-guest-page-container-block pb-2" id="pageTop">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card lw-form-card-box shadow border-0">
                <h1 class="card-header text-center text-dark">
                    <div class="my-3">
                        <i class="fa fa-store fa-2x text-success"></i>
                    </div>
                    {{ __tr('Complete your profile') }}
                </h1>
                <div class="card-body">
                    @if(session('social_user'))
                        @php
                            $socialUser = session('social_user');
                        @endphp
                        <div class="alert alert-info">
                            <div class="d-flex align-items-center">
                                @if($socialUser['avatar'])
                                    <img src="{{ $socialUser['avatar'] }}" alt="Avatar" class="rounded-circle mr-3" style="width: 50px; height: 50px;">
                                @endif
                                <div>
                                    <strong>{{ $socialUser['name'] }}</strong><br>
                                    <small>{{ $socialUser['email'] }}</small><br>
                                    <small class="text-success">
                                        <i class="fab fa-{{ $socialUser['provider'] }}"></i>
                                        {{ __('Registered with') }} {{ ucfirst($socialUser['provider']) }}
                                    </small>
                                </div>
                            </div>
                        </div>
                    @elseif(session('registration_email'))
                        <div class="alert alert-info">
                            <i class="fas fa-envelope"></i>
                            {{ __tr('Completing registration for') }}: <strong>{{ session('registration_email') }}</strong>
                        </div>
                    @endif

                    @php
                    $formSignUpRoute = route('auth.register.complete');
                    @endphp
                    <x-lw.form :action="$formSignUpRoute" data-secured="false">
                        @csrf

                        <!-- Section: Vendor Info -->
                        <div class="mb-4">
                            <h6 class="text-white text-center mb-3">
                                <i class="fas fa-building"></i> {{ __tr('Your Business') }}
                            </h6>
                            <!-- Vendor Name -->
                            <div class="form-group">
                                <div class="input-group input-group-alternative mb-1">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-store"></i></span>
                                    </div>
                                    <input class="form-control" placeholder="{{ __tr('Business/Company Name') }}" type="text"
                                        name="vendor_title" value="{{ old('vendor_title') }}" required autofocus>
                                </div>
                            </div>
                        </div>

                        <!-- Section: Personal Info -->
                        <div class="mb-4">
                            <h6 class="text-white text-center mb-3">
                                <i class="fas fa-user"></i> {{ __tr('Your Information') }}
                            </h6>

                            <!-- Username -->
                            <div class="form-group">
                                <div class="input-group input-group-alternative mb-1">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-id-card"></i></span>
                                    </div>
                                    <input class="form-control" placeholder="{{ __tr('Username') }}" type="text"
                                        name="username" value="{{ old('username') }}" required>
                                </div>
                                <small class="text-white">{{ __tr('Choose a unique username for your account') }}</small>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <!-- First Name -->
                                    <div class="form-group">
                                        <div class="input-group input-group-alternative mb-1">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                            </div>
                                            <input class="form-control" placeholder="{{ __tr('First Name') }}" type="text"
                                            name="first_name" value="{{ old('first_name', session('social_user.first_name') ?? '') }}" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- Last Name -->
                                    <div class="form-group">
                                        <div class="input-group input-group-alternative mb-1">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                            </div>
                                            <input class="form-control" placeholder="{{ __tr('Last Name') }}" type="text"
                                                name="last_name" value="{{ old('last_name', session('social_user.last_name') ?? '') }}" required>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- mobile no -->
                            <div class="form-group">
                                <div class="input-group input-group-alternative mb-1">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-mobile-alt"></i></span>
                                    </div>
                                    <input class="form-control" placeholder="{{ __tr('Mobile Number (optional)') }}" type="text"
                                        name="mobile_number" value="{{ old('mobile_number') }}">
                                </div>
                                <h5><span class="text-light">{{__tr("Mobile number should be with country code without 0 or +")}}</span></h5>
                            </div>
                        </div>

                        <!-- Credit Info -->
                        <div class="alert alert-success">
                            <i class="fas fa-gift"></i>
                            <strong>{{ __tr('Welcome Bonus') }}:</strong>
                            {{ __tr('You will receive $5 free credit to start using the platform!') }}
                        </div>

                        <!-- create account action -->
                        <div class="text-center">
                            <button type="submit" class="btn btn-success btn-lg btn-block mt-3">{{ __tr('Complete Registration') }}</button>
                        </div>
                    </x-lw.form>
                </div>
                <div class="card-footer text-center">
                    <a href="{{ route('auth.register') }}" class="btn btn-lg btn-secondary">
                        {{ __tr('Back') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
