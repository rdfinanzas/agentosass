@extends('layouts.app', ['class' => 'main-content-has-bg'])

@section('content')
@include('layouts.headers.guest')
<div class="container lw-guest-page-container-block pb-2" id="pageTop">
    <!-- Table -->
    <div class="row justify-content-center">
        <div class="col-lg-8">
            @if(getAppSettings('enable_vendor_registration'))
            <div class="card lw-form-card-box shadow border-0">
                <h1 class="card-header text-center text-dark">
                    <div class="my-3">
                        <i class="fa fa-store fa-2x text-success"></i>
                    </div>
                    {{  __tr('Register as Vendor/Company') }}
                </h1>
                <div class="card-body ">
                    @php
                    $formSignUpRoute = route('auth.register.process');
                    if (getAppSettings('activation_required_for_new_user')) {
                    $formSignUpRoute = route('activation_required.auth.register.process');
                    }
                    @endphp
                    <x-lw.form :action="$formSignUpRoute" data-secured="false">
                        <!-- Vendor Name -->
                        <div class="form-group">
                            <div class="input-group input-group-alternative mb-1">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fa fa-user-alt"></i></span>
                                </div>
                                <input class="form-control" placeholder="{{ __tr('Vendor/Company Name') }}" type="text"
                                    name="vendor_title" value="{{ old('vendor_title') }}" required autofocus>
                            </div>
                        </div>
                        <div class="text-center text-white my-4">
                            {{ __tr('Admin User Details') }}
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
                                        name="first_name" value="{{ old('first_name') }}" required>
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
                                    name="last_name" value="{{ old('last_name') }}" required>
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
                                <input class="form-control" placeholder="{{ __tr('Mobile Number') }}" type="text"
                                    name="mobile_number" value="{{ old('mobile_number') }}" required autofocus>
                            </div>
                        </div>
                        <h5><span class="text-light">{{__tr("Mobile number should be with country code without 0 or +")}}</span></h5>
                        
                              <!-- /mobile no -->
                        <!-- Email address -->
                        <div class="form-group">
                            <div class="input-group input-group-alternative mb-1">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fa fa-at"></i></span>
                                </div>
                                <input class="form-control" placeholder="{{ __tr('Email') }}" type="email" name="email"
                                    value="{{ old('email') }}" required>
                            </div>
                        </div>
                        <!-- Password -->
                        <div class="form-group">
                            <div class="input-group input-group-alternative mb-1">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fa fa-key"></i></span>
                                </div>
                                <input class="form-control" placeholder="{{ __tr('Password') }}" type="password"
                                    name="password" required>
                            </div>
                        </div>
                        <!-- Confirm Password -->
                        <div class="form-group">
                            <div class="input-group input-group-alternative mb-1">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fa fa-key"></i> <sup><i
                                                class="fa fa-check"></i></sup></span>
                                </div>
                                <input class="form-control" placeholder="{{ __tr('Confirm Password') }}" type="password"
                                    name="password_confirmation" required>
                            </div>
                        </div>
                        <!-- Plan Selection -->
                        <div class="my-4">
                            <h5 class="text-white text-center mb-3">{{ __('Plan Reference') }}</h5>
                            <p class="text-white text-center small mb-3">
                                <i class="fas fa-info-circle"></i>
                                {{ __('Your account will start with $5 credit. You can add more credit anytime.') }}
                            </p>
                            <div class="row">
                                @foreach($plans as $planId => $plan)
                                <div class="col-md-4 mb-3">
                                    <div class="card plan-card @if($planId === 'plan_1') border-primary @endif"
                                         style="cursor: pointer; @if($planId === 'plan_1') border-width: 2px; @endif">
                                        <div class="card-body text-center p-2">
                                            @if(($plan['popular'] ?? false))
                                            <span class="badge badge-primary mb-1">{{ __('Recommended') }}</span>
                                            @endif
                                            <h6 class="font-weight-bold">{{ $plan['title'] }}</h6>
                                            <p class="mb-1">
                                                @if($planId === 'free')
                                                    <strong class="text-success">{{ __('FREE') }}</strong>
                                                @else
                                                    <strong class="text-primary">${{ $plan['charges']['monthly']['charge'] ?? 0 }}/mes</strong>
                                                @endif
                                            </p>
                                            @if($planId !== 'free')
                                            <p class="small text-success mb-2">
                                                <i class="fas fa-gift"></i> 30 días gratis
                                            </p>
                                            @endif
                                            <ul class="text-left small pl-3 mb-2">
                                                <li><i class="fas fa-check text-success"></i> {{ $plan['features']['conversations_monthly']['limit'] === -1 ? __('Unlimited') : number_format($plan['features']['conversations_monthly']['limit']) }} {{ __('conversations/mo') }}</li>
                                                <li><i class="fas fa-check text-success"></i> {{ number_format($plan['features']['tokens_monthly']['limit']) }} {{ __('tokens IA') }}</li>
                                                <li><i class="fas fa-check text-success"></i> {{ $plan['features']['external_api_tools']['limit'] ? __('APIs enabled') : __('Basic responses') }}</li>
                                            </ul>
                                            <div class="radio-wrapper">
                                                <input type="radio" name="plan" value="{{ $planId }}"
                                                       id="plan_{{ $planId }}"
                                                       class="custom-control-input"
                                                       @if($planId === 'free') checked @endif>
                                                <label class="small" for="plan_{{ $planId }}" style="cursor: pointer;">
                                                    {{ __('Select') }}
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        <style>
                            .plan-card { transition: all 0.2s; }
                            .plan-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
                            .plan-card:has(input:checked) { background: #e7f5ff; border-color: #007bff !important; }
                            .plan-card:has(input:checked).border-primary { background: #e7f5ff; }
                            @if($planId === 'plan_1')
                            .plan-card.border-primary { background: #e7f5ff; }
                            @endif
                        </style>
                        <script>
                            // Ensure radio is checked when clicking the card
                            document.querySelectorAll('.plan-card').forEach(card => {
                                card.addEventListener('click', function(e) {
                                    if (e.target.tagName !== 'INPUT') {
                                        const radio = this.querySelector('input[type="radio"]');
                                        if (radio) {
                                            // Uncheck all other radios
                                            document.querySelectorAll('input[name="plan"]').forEach(r => r.checked = false);
                                            radio.checked = true;
                                        }
                                    }
                                });
                            });
                        </script>
                        <!-- privacy policy -->
                        @if (getAppSettings('user_terms') or getAppSettings('vendor_terms') or getAppSettings('privacy_policy'))
                        <div class="row my-4">
                            <div class="col-12">
                                <div class="custom-control custom-control-alternative custom-checkbox">
                                    <input class="custom-control-input" name="terms_and_conditions" id="itemsAccept"
                                        type="checkbox">
                                    <label class="custom-control-label" for="itemsAccept">
                                        <span class="text-white">{{ __tr('I agree with the') }}
                                            @if (getAppSettings('user_terms'))
                                            <a class="text-success" href="{{ route('app.terms_and_policies', [
                                                'contentName' => 'user_terms'
                                            ]) }}">{{ __tr('User Terms And Conditions') }}</a>,
                                            @endif
                                            @if (getAppSettings('vendor_terms'))
                                            <a class="text-success" href="{{ route('app.terms_and_policies', [
                                                'contentName' => 'vendor_terms'
                                            ]) }}">{{ __tr('Vendor Terms And Conditions') }}</a>,
                                            @endif
                                            @if (getAppSettings('privacy_policy'))
                                            <a class="text-success" href="{{ route('app.terms_and_policies', [
                                                'contentName' => 'privacy_policy'
                                            ]) }}">{{
                                                __tr('Privacy Policy')
                                                }}</a>
                                            @endif
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        @endif
                        <!-- create account action -->
                        <div class="text-center">
                            <button  type="submit" class="btn btn-success btn-lg btn-block mt-5">{{ __tr('Create Account') }}</button>
                        </div>
                    </x-lw.form>
                </div>
                <hr class="m-0">
                <div class="card-footer text-center">
                    <!-- social login links -->
                    <div class="mb-3">
                        <p class="text-muted">{{ __tr('Or register with') }}</p>
                    </div>
                    <a href="{{ route('login.google') }}" class="btn btn-google btn-user btn-block mb-2">
                        <i class="fab fa-google fa-fw"></i> {{ __tr('Continue with Google') }}
                    </a>
                    <a href="{{ route('login.facebook') }}" class="btn btn-facebook btn-user btn-block mb-3">
                        <i class="fab fa-facebook-f fa-fw"></i> {{ __tr('Continue with Facebook') }}
                    </a>
                    <hr class="my-3">
                    <div class="mb-3">
                        {{ __tr('Already have an Account?') }}
                    </div>
                    <a href="{{ route('auth.login') }}" class="btn btn-lg btn-warning">
                        {{ __tr('Click here to login') }}
                    </a>
                </div>
            </div>
            @else
            <div class="card lw-form-card-box shadow border-0">
                <div class="card-header text-center">
                    @if (getAppSettings('message_for_disabled_registration'))
                    {!! getAppSettings('message_for_disabled_registration') !!}
                @else
                {{ __tr('Vendor Registrations are closed now.') }}
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection