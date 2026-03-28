@extends('layouts.app', ['class' => 'main-content-has-bg'])

@section('content')
@include('layouts.headers.guest')
<div class="container lw-guest-page-container-block pb-2" id="pageTop">
    <!-- Table -->
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card lw-form-card-box shadow border-0">
                <h1 class="card-header text-center text-dark">
                    <div class="my-3">
                        <i class="fa fa-user-plus fa-2x text-success"></i>
                    </div>
                    {{ __tr('Completa tu registro') }}
                </h1>
                <div class="card-body">
                    @if(session('social_user'))
                        @php
                            $socialUser = session('social_user');
                        @endphp

                        <!-- Social User Info -->
                        <div class="text-center mb-4">
                            @if($socialUser['avatar'])
                                <img src="{{ $socialUser['avatar'] }}" alt="Avatar" class="rounded-circle mb-3" style="width: 80px; height: 80px;">
                            @endif
                            <h5 class="text-dark">{{ $socialUser['name'] }}</h5>
                            <p class="text-muted">{{ $socialUser['email'] }}</p>
                            <p class="small text-success">
                                <i class="fab fa-{{ $socialUser['provider'] }}"></i>
                                Registrado con {{ ucfirst($socialUser['provider']) }}
                            </p>
                        </div>

                        <x-lw.form :action="route('auth.social.complete.post')" data-secured="false">
                            @csrf

                            <!-- Vendor Name -->
                            <div class="form-group">
                                <div class="input-group input-group-alternative mb-1">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-store"></i></span>
                                    </div>
                                    <input class="form-control" placeholder="{{ __tr('Vendor/Company Name') }}" type="text"
                                        name="vendor_title" value="{{ old('vendor_title') }}" required autofocus>
                                </div>
                            </div>

                            <!-- Username -->
                            <div class="form-group">
                                <div class="input-group input-group-alternative mb-1">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-id-card"></i></span>
                                    </div>
                                    <input class="form-control" placeholder="{{ __tr('Username') }}" type="text"
                                        name="username" value="{{ old('username') }}" required autofocus>
                                </div>
                                <small class="text-light">{{ __tr('Choose a unique username for your account') }}</small>
                            </div>

                            <!-- Mobile Number -->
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

                            <!-- Credit Info -->
                            <div class="alert alert-info">
                                <i class="fas fa-gift"></i>
                                {{ __tr('Recibirás $5 de crédito gratuito para comenzar a usar la plataforma') }}
                            </div>

                            <!-- create account action -->
                            <div class="text-center">
                                <button type="submit" class="btn btn-success btn-lg btn-block mt-3">{{ __tr('Complete Registration') }}</button>
                            </div>
                        </x-lw.form>
                    @else
                        <div class="text-center">
                            <p class="text-danger">{{ __tr('Session expired. Please try again.') }}</p>
                            <a href="{{ route('auth.login') }}" class="btn btn-primary">{{ __tr('Back to Login') }}</a>
                        </div>
                    @endif
                </div>
                <div class="card-footer text-center">
                    <a href="{{ route('auth.login') }}" class="btn btn-lg btn-warning">
                        {{ __tr('Cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
