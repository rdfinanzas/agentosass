@extends('layouts.app', ['title' => __tr('Credit Pricing')])

@section('content')
    @include('vendor.user.partials.header', [
        'title' => __tr('Credit Pricing Configuration'),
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

                <div class="card">
                    <div class="card-header">
                        <h3 class="mb-0">{{ __tr('Configure Credit Pricing') }}</h3>
                        <p class="text-muted mb-0">{{ __tr('Set token prices and profit margins') }}</p>
                    </div>
                    
                    <div class="card-body">
                        <form method="POST" action="{{ route('central.billing.credit-pricing.save') }}">
                            @csrf

                            <!-- Profit Margin -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="profit_margin_percent">{{ __tr('Profit Margin (%)') }}</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="profit_margin_percent"
                                                name="profit_margin_percent"
                                                value="{{ $configurationData['profit_margin_percent'] ?? 20 }}" min="0"
                                                max="200" step="1" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">
                                            {{ __tr('Simple: 20 means 20% profit. If cost is $1, charge is $1.20') }}
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="low_balance_threshold">{{ __tr('Low Balance Alert Threshold ($)') }}</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">$</span>
                                            </div>
                                            <input type="number" class="form-control" id="low_balance_threshold"
                                                name="low_balance_threshold"
                                                value="{{ $configurationData['low_balance_threshold'] }}" min="0"
                                                max="100" step="0.01" required>
                                        </div>
                                        <small class="form-text text-muted">
                                            {{ __tr('Alert vendors when balance falls below this amount') }}
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Token Prices -->
                            <h4 class="mb-3">{{ __tr('Token Prices per 1K Tokens') }}</h4>
                            <p class="text-muted mb-3">{{ __tr('Configure prices for each AI model. Prices are per 1,000 tokens.') }}</p>

                            @forelse($aiModels as $model)
                                <div class="card bg-light mb-4">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="card-title mb-0">
                                                {{ $model->name }}
                                                <span class="badge badge-info ml-2">{{ ucfirst($model->provider) }}</span>
                                                <span class="badge badge-secondary ml-1">{{ __tr('ai_model.type_' . $model->type) }}</span>
                                                @if($model->is_default)
                                                    <span class="badge badge-success ml-1">{{ __tr('ai_models.default') }}</span>
                                                @endif
                                            </h5>
                                            <small class="text-muted">{{ $model->model_id }}</small>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="model_price_{{ $model->id }}_input">{{ __tr('Input Tokens Price ($/1K)') }}</label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">$</span>
                                                        </div>
                                                        <input type="number" class="form-control model-price-input"
                                                            id="model_price_{{ $model->id }}_input"
                                                            name="model_prices[{{ $model->id }}][input]"
                                                            value="{{ $model->input_price_per_1k }}"
                                                            min="0" max="1" step="0.000001" required
                                                            data-model="{{ $model->model_id }}"
                                                            data-type="input">
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="model_price_{{ $model->id }}_output">{{ __tr('Output Tokens Price ($/1K)') }}</label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">$</span>
                                                        </div>
                                                        <input type="number" class="form-control model-price-input"
                                                            id="model_price_{{ $model->id }}_output"
                                                            name="model_prices[{{ $model->id }}][output]"
                                                            value="{{ $model->output_price_per_1k }}"
                                                            min="0" max="1" step="0.000001" required
                                                            data-model="{{ $model->model_id }}"
                                                            data-type="output">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="alert alert-warning">
                                    {{ __tr('No AI models configured. Please add models in AI Models section.') }}
                                    <a href="{{ route('central.billing.ai-models.index') }}" class="alert-link">
                                        {{ __tr('Go to AI Models') }}
                                    </a>
                                </div>
                            @endforelse

                            <hr class="my-4">

                            <!-- Credit Amounts -->
                            <div class="form-group">
                                <label for="credit_amounts">{{ __tr('Available Credit Amounts') }}</label>
                                <input type="text" class="form-control" id="credit_amounts" name="credit_amounts"
                                    value="{{ $configurationData['credit_amounts'] }}" required>
                                <small class="form-text text-muted">
                                    {{ __tr('Comma-separated values (e.g., 5,10,20,50,100)') }}
                                </small>
                            </div>

                            <!-- Price Preview -->
                            <div class="card border-primary mt-4">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0">{{ __tr('Price Preview') }}</h5>
                                </div>
                                <div class="card-body">
                                    <p class="text-muted">{{ __tr('Shows final price to vendor including profit margin') }}</p>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>{{ __tr('Model') }}</th>
                                                    <th>{{ __tr('Type') }}</th>
                                                    <th>{{ __tr('Cost Price') }}</th>
                                                    <th>{{ __tr('Sale Price') }}</th>
                                                    <th>{{ __tr('Profit') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody id="pricePreview">
                                                <!-- JavaScript will populate this -->
                                            </tbody>
                                        </table>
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
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        function updatePricePreview() {
            // Nuevo sistema: profit_margin_percent es el % directo (20 = 20% ganancia)
            const marginPercent = parseFloat(document.getElementById('profit_margin_percent').value) || 20;
            const multiplier = 1 + (marginPercent / 100);

            // Obtener todos los modelos con sus precios
            const models = [];
            document.querySelectorAll('.model-price-input').forEach(input => {
                const modelId = input.dataset.model;
                const type = input.dataset.type;
                const price = parseFloat(input.value) || 0;
                
                // Encontrar o crear entrada del modelo
                let model = models.find(m => m.id === modelId);
                if (!model) {
                    // Buscar el nombre del modelo en el DOM
                    const card = input.closest('.card');
                    const title = card.querySelector('.card-title').textContent.trim();
                    const modelName = title.split('\n')[0].trim();
                    
                    model = {
                        id: modelId,
                        name: modelName,
                        input: 0,
                        output: 0
                    };
                    models.push(model);
                }
                
                model[type] = price;
            });

            let html = '';
            models.forEach(model => {
                const inputSale = (model.input * multiplier).toFixed(6);
                const outputSale = (model.output * multiplier).toFixed(6);
                const inputProfit = (inputSale - model.input).toFixed(6);
                const outputProfit = (outputSale - model.output).toFixed(6);

                html += `
                    <tr>
                        <td rowspan="2">${model.name}</td>
                        <td>Input</td>
                        <td>$${model.input.toFixed(6)}</td>
                        <td>$${inputSale}</td>
                        <td class="text-success">$${inputProfit}</td>
                    </tr>
                    <tr>
                        <td>Output</td>
                        <td>$${model.output.toFixed(6)}</td>
                        <td>$${outputSale}</td>
                        <td class="text-success">$${outputProfit}</td>
                    </tr>
                `;
            });

            document.getElementById('pricePreview').innerHTML = html || '<tr><td colspan="5" class="text-center">No models configured</td></tr>';
        }

        // Update on load and on change
        document.addEventListener('DOMContentLoaded', updatePricePreview);
        document.querySelectorAll('input[type="number"]').forEach(input => {
            input.addEventListener('input', updatePricePreview);
        });
    </script>
@endsection
