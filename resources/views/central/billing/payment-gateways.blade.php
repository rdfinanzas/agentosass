@extends('layouts.app', ['title' => __tr('Payment Gateways')])

@section('content')
    @include('vendor.user.partials.header', [
        'title' => __tr('Payment Gateways Configuration'),
        'description' => '',
        'class' => 'col-lg-7'
    ])

    <div class="container-fluid mt-lg--6">
        <div class="row">
            <div class="col-xl-12">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                <form method="POST" action="{{ route('central.billing.payment-gateways.save') }}">
                    @csrf

                    <!-- Stripe Configuration -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h3 class="mb-0"><i class="fab fa-stripe"></i> {{ __tr('Stripe') }}</h3>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="stripe_enabled"
                                    name="stripe_enabled" value="1"
                                    {{ $configurationData['stripe_enabled'] ? 'checked' : '' }}
                                    onchange="toggleGateway('stripe')">
                                <label class="custom-control-label"
                                    for="stripe_enabled">{{ __tr('Enabled') }}</label>
                            </div>
                        </div>
                        <div class="card-body" id="stripe_config"
                            style="{{ $configurationData['stripe_enabled'] ? '' : 'opacity: 0.5; pointer-events: none;' }}">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="stripe_publishable_key">{{ __tr('Publishable Key') }}</label>
                                        <input type="text" class="form-control" id="stripe_publishable_key"
                                            name="stripe_publishable_key"
                                            value="{{ $configurationData['stripe_publishable_key'] }}"
                                            placeholder="pk_live_...">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="stripe_currency">{{ __tr('Currency') }}</label>
                                        <select class="form-control" id="stripe_currency" name="stripe_currency">
                                            <option value="USD" {{ $configurationData['stripe_currency'] == 'USD' ? 'selected' : '' }}>USD - US Dollar</option>
                                            <option value="EUR" {{ $configurationData['stripe_currency'] == 'EUR' ? 'selected' : '' }}>EUR - Euro</option>
                                            <option value="GBP" {{ $configurationData['stripe_currency'] == 'GBP' ? 'selected' : '' }}>GBP - British Pound</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="stripe_secret_key">{{ __tr('Secret Key') }}</label>
                                        <input type="password" class="form-control" id="stripe_secret_key"
                                            name="stripe_secret_key"
                                            placeholder="sk_live_...">
                                        <small class="form-text text-muted">
                                            {{ __tr('Leave empty to keep current key') }}
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="stripe_webhook_secret">{{ __tr('Webhook Secret') }}</label>
                                        <input type="password" class="form-control" id="stripe_webhook_secret"
                                            name="stripe_webhook_secret"
                                            placeholder="whsec_...">
                                        <small class="form-text text-muted">
                                            {{ __tr('Leave empty to keep current secret') }}
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <strong>{{ __tr('Webhook URL:') }}</strong>
                                <code>{{ url('/webhooks/stripe/credit') }}</code>
                                <br>
                                <small>{{ __tr('Configure this URL in your Stripe Dashboard > Developers > Webhooks') }}</small>
                            </div>

                            <div class="alert alert-warning">
                                <strong>{{ __tr('Required Stripe Events:') }}</strong>
                                <ul class="mb-0">
                                    <li>checkout.session.completed</li>
                                    <li>invoice.payment_succeeded</li>
                                    <li>invoice.payment_failed</li>
                                    <li>customer.subscription.deleted</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- MercadoPago Configuration -->
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                            <h3 class="mb-0"><i class="fas fa-money-bill-wave"></i> {{ __tr('MercadoPago') }}</h3>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="mercadopago_enabled"
                                    name="mercadopago_enabled" value="1"
                                    {{ $configurationData['mercadopago_enabled'] ? 'checked' : '' }}
                                    onchange="toggleGateway('mercadopago')">
                                <label class="custom-control-label"
                                    for="mercadopago_enabled">{{ __tr('Enabled') }}</label>
                            </div>
                        </div>
                        <div class="card-body" id="mercadopago_config"
                            style="{{ $configurationData['mercadopago_enabled'] ? '' : 'opacity: 0.5; pointer-events: none;' }}">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                {{ __tr('MercadoPago is only available for vendors in Argentina') }}
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="mercadopago_public_key">{{ __tr('Public Key') }}</label>
                                        <input type="text" class="form-control" id="mercadopago_public_key"
                                            name="mercadopago_public_key"
                                            value="{{ $configurationData['mercadopago_public_key'] }}"
                                            placeholder="APP_USR-...">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="mercadopago_currency">{{ __tr('Currency') }}</label>
                                        <select class="form-control" id="mercadopago_currency" name="mercadopago_currency">
                                            <option value="ARS" {{ $configurationData['mercadopago_currency'] == 'ARS' ? 'selected' : '' }}>ARS - Argentine Peso</option>
                                        </select>
                                        <small class="form-text text-muted">
                                            {{ __tr('Currently only ARS is supported') }}
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="mercadopago_access_token">{{ __tr('Access Token') }}</label>
                                        <input type="password" class="form-control" id="mercadopago_access_token"
                                            name="mercadopago_access_token"
                                            placeholder="APP_USR-...">
                                        <small class="form-text text-muted">
                                            {{ __tr('Leave empty to keep current token') }}
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="mercadopago_webhook_secret">{{ __tr('Webhook Secret') }}</label>
                                        <input type="password" class="form-control" id="mercadopago_webhook_secret"
                                            name="mercadopago_webhook_secret"
                                            placeholder="...">
                                        <small class="form-text text-muted">
                                            {{ __tr('Leave empty to keep current secret') }}
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <strong>{{ __tr('Webhook URL:') }}</strong>
                                <code>{{ url('/webhooks/mercadopago/credit') }}</code>
                                <br>
                                <small>{{ __tr('Configure this URL in your MercadoPago Dashboard > Webhooks') }}</small>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> {{ __tr('Save Configuration') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        function toggleGateway(gateway) {
            const checkbox = document.getElementById(gateway + '_enabled');
            const config = document.getElementById(gateway + '_config');

            if (checkbox.checked) {
                config.style.opacity = '1';
                config.style.pointerEvents = 'auto';
            } else {
                config.style.opacity = '0.5';
                config.style.pointerEvents = 'none';
            }
        }
    </script>
@endsection
