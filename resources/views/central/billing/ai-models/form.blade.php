@extends('layouts.app')

@section('content')
<div class="container-fluid">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">{{ isset($aiModel) ? __tr('ai_models.edit_title') : __tr('ai_models.create_title') }}</h1>
            <p class="text-muted mb-0">{{ __tr('ai_models.form_subtitle') }}</p>
        </div>
        <a href="{{ route('central.billing.ai-models.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> {{ __tr('common.back') }}
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ isset($aiModel) ? route('central.billing.ai-models.update', $aiModel) : route('central.billing.ai-models.store') }}" 
          method="POST">
        @csrf
        @if(isset($aiModel))
            @method('PUT')
        @endif

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __tr('ai_models.basic_info') }}</h5>
                    </div>
                    
                    <div class="card-body">
                        <div class="form-group">
                            <label for="name">{{ __tr('ai_models.name') }} *</label>
                            <input type="text" 
                                   class="form-control @error('name') is-invalid @enderror" 
                                   id="name" 
                                   name="name" 
                                   value="{{ old('name', $aiModel->name ?? '') }}"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="provider">{{ __tr('ai_models.provider') }} *</label>
                                    <select class="form-control @error('provider') is-invalid @enderror" 
                                            id="provider" 
                                            name="provider"
                                            required>
                                        <option value="">{{ __tr('common.select') }}</option>
                                        @foreach($providers as $key => $label)
                                            <option value="{{ $key }}" {{ old('provider', $aiModel->provider ?? '') == $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('provider')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="type">{{ __tr('ai_models.type') }} *</label>
                                    <select class="form-control @error('type') is-invalid @enderror" 
                                            id="type" 
                                            name="type"
                                            required>
                                        @foreach($types as $key => $label)
                                            <option value="{{ $key }}" {{ old('type', $aiModel->type ?? 'text') == $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="model_id">{{ __tr('ai_models.model_id') }} *</label>
                            <input type="text" 
                                   class="form-control @error('model_id') is-invalid @enderror" 
                                   id="model_id" 
                                   name="model_id" 
                                   value="{{ old('model_id', $aiModel->model_id ?? '') }}"
                                   placeholder="gpt-4o, claude-3-5-sonnet, deepseek-chat"
                                   required>
                            <small class="form-text text-muted">{{ __tr('ai_models.model_id_help') }}</small>
                            @error('model_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="description">{{ __tr('ai_models.description') }}</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                      id="description" 
                                      name="description" 
                                      rows="3">{{ old('description', $aiModel->description ?? '') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __tr('ai_models.pricing') }}</h5>
                    </div>
                    
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="input_price_per_1k">{{ __tr('ai_models.input_price') }} ($/1K tokens) *</label>
                                    <input type="number" 
                                           class="form-control @error('input_price_per_1k') is-invalid @enderror" 
                                           id="input_price_per_1k" 
                                           name="input_price_per_1k" 
                                           value="{{ old('input_price_per_1k', $aiModel->input_price_per_1k ?? 0) }}"
                                           step="0.000001"
                                           min="0"
                                           required>
                                    <small class="form-text text-muted">{{ __tr('ai_models.price_help') }}</small>
                                    @error('input_price_per_1k')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="output_price_per_1k">{{ __tr('ai_models.output_price') }} ($/1K tokens) *</label>
                                    <input type="number" 
                                           class="form-control @error('output_price_per_1k') is-invalid @enderror" 
                                           id="output_price_per_1k" 
                                           name="output_price_per_1k" 
                                           value="{{ old('output_price_per_1k', $aiModel->output_price_per_1k ?? 0) }}"
                                           step="0.000001"
                                           min="0"
                                           required>
                                    @error('output_price_per_1k')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <strong>{{ __tr('ai_models.profit_margin_note') }}:</strong>
                            {{ __tr('ai_models.profit_margin_calculation', ['percent' => config('pricing.profit_margin_percent')]) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __tr('ai_models.settings') }}</h5>
                    </div>
                    
                    <div class="card-body">
                        <div class="form-group">
                            <label for="max_tokens">{{ __tr('ai_models.max_tokens') }} *</label>
                            <input type="number" 
                                   class="form-control @error('max_tokens') is-invalid @enderror" 
                                   id="max_tokens" 
                                   name="max_tokens" 
                                   value="{{ old('max_tokens', $aiModel->max_tokens ?? 4096) }}"
                                   min="1"
                                   required>
                            @error('max_tokens')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="display_order">{{ __tr('ai_models.display_order') }}</label>
                            <input type="number" 
                                   class="form-control @error('display_order') is-invalid @enderror" 
                                   id="display_order" 
                                   name="display_order" 
                                   value="{{ old('display_order', $aiModel->display_order ?? 0) }}"
                                   min="0">
                            @error('display_order')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="base_url">{{ __tr('ai_models.base_url') }}</label>
                            <input type="url" 
                                   class="form-control @error('base_url') is-invalid @enderror" 
                                   id="base_url" 
                                   name="base_url" 
                                   value="{{ old('base_url', $aiModel->base_url ?? '') }}"
                                   placeholder="https://api.example.com/v1">
                            <small class="form-text text-muted">{{ __tr('ai_models.base_url_help') }}</small>
                            @error('base_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="api_key_config_key">{{ __tr('ai_models.api_key_config') }}</label>
                            <input type="text" 
                                   class="form-control @error('api_key_config_key') is-invalid @enderror" 
                                   id="api_key_config_key" 
                                   name="api_key_config_key" 
                                   value="{{ old('api_key_config_key', $aiModel->api_key_config_key ?? '') }}"
                                   placeholder="services.openai.key">
                            <small class="form-text text-muted">{{ __tr('ai_models.api_key_help') }}</small>
                            @error('api_key_config_key')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr>

                        <div class="form-check mb-3">
                            <input type="checkbox" 
                                   class="form-check-input" 
                                   id="is_active" 
                                   name="is_active" 
                                   value="1"
                                   {{ old('is_active', $aiModel->is_active ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">
                                {{ __tr('ai_models.is_active') }}
                            </label>
                        </div>

                        <div class="form-check">
                            <input type="checkbox" 
                                   class="form-check-input" 
                                   id="is_default" 
                                   name="is_default" 
                                   value="1"
                                   {{ old('is_default', $aiModel->is_default ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_default">
                                {{ __tr('ai_models.is_default') }}
                            </label>
                            <small class="form-text text-muted">{{ __tr('ai_models.is_default_help') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i>
                {{ isset($aiModel) ? __tr('common.update') : __tr('common.create') }}
            </button>
            
            <a href="{{ route('central.billing.ai-models.index') }}" class="btn btn-outline-secondary">
                {{ __tr('common.cancel') }}
            </a>
        </div>
    </form>

</div>
@endsection
