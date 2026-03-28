@extends('layouts.app', ['class' => 'main-content-has-bg'])

@section('content')
@include('layouts.headers.guest')
<div class="container lw-guest-page-container-block pb-2" id="pageTop">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            @if(getAppSettings('enable_vendor_registration'))
            <div class="card lw-form-card-box shadow border-0">
                <h1 class="card-header text-center text-dark">
                    <div class="my-3">
                        <i class="fa fa-user-plus fa-2x text-success"></i>
                    </div>
                    {{ __tr('Crea tu cuenta') }}
                </h1>
                <div class="card-body">
                    <!-- Social Login First -->
                    <div class="mb-4">
                        <p class="text-center text-muted mb-3">{{ __tr('Regístrate rápidamente con') }}</p>
                        <a href="{{ route('login.google') }}" class="btn btn-google btn-user btn-block mb-2">
                            <i class="fab fa-google fa-fw"></i> {{ __tr('Continuar con Google') }}
                        </a>
                        <a href="{{ route('login.facebook') }}" class="btn btn-facebook btn-user btn-block mb-3">
                            <i class="fab fa-facebook-f fa-fw"></i> {{ __tr('Continuar con Facebook') }}
                        </a>
                        <div class="text-center my-3">
                            <span class="px-3 bg-white text-muted">{{ __tr('O') }}</span>
                        </div>
                    </div>

                    @php
                    $formSignUpRoute = route('auth.register.simple');
                    @endphp
                    <x-lw.form :action="$formSignUpRoute" data-secured="false">
                        @csrf
                        <!-- Email address -->
                        <div class="form-group">
                            <div class="input-group input-group-alternative mb-1">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fa fa-at"></i></span>
                                </div>
                                <input class="form-control" placeholder="{{ __tr('Correo electrónico') }}" type="email" name="email"
                                    value="{{ old('email') }}" required autofocus>
                            </div>
                        </div>
                        <!-- Password -->
                        <div class="form-group">
                            <div class="input-group input-group-alternative mb-1">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fa fa-key"></i></span>
                                </div>
                                <input class="form-control" placeholder="{{ __tr('Contraseña') }}" type="password"
                                    name="password" id="password" required>
                                <div class="input-group-append">
                                    <span class="input-group-text" style="cursor: pointer;" onclick="togglePassword('password', this)">
                                        <i class="fa fa-eye"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <!-- Confirm Password -->
                        <div class="form-group">
                            <div class="input-group input-group-alternative mb-1">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fa fa-key"></i> <sup><i
                                                class="fa fa-check"></i></sup></span>
                                </div>
                                <input class="form-control" placeholder="{{ __tr('Confirmar contraseña') }}" type="password"
                                    name="password_confirmation" id="password_confirmation" required>
                                <div class="input-group-append">
                                    <span class="input-group-text" style="cursor: pointer;" onclick="togglePassword('password_confirmation', this)">
                                        <i class="fa fa-eye"></i>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <p class="small text-muted text-center">
                            {{ __tr('Al continuar, aceptas nuestros Términos de Servicio y Política de Privacidad') }}
                        </p>

                        <!-- create account action -->
                        <div class="text-center">
                            <button type="submit" class="btn btn-success btn-lg btn-block mt-3">{{ __tr('Crear cuenta') }}</button>
                        </div>
                    </x-lw.form>
                </div>
                <hr class="m-0">
                <div class="card-footer text-center">
                    <div class="mb-2">
                        {{ __tr('¿Ya tienes una cuenta?') }}
                    </div>
                    <a href="{{ route('auth.login') }}" class="btn btn-lg btn-warning">
                        {{ __tr('Inicia sesión aquí') }}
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
<script>
function togglePassword(inputId, spanElement) {
    const passwordInput = document.getElementById(inputId);
    const icon = spanElement.querySelector('i');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>
@endsection
