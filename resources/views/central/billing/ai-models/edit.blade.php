@extends('layouts.app')

@section('content')
<div class="container-fluid">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">{{ __tr('ai_models.edit_title') }}</h1>
            <p class="text-muted mb-0">{{ __tr('ai_models.edit_subtitle', ['name' => $aiModel->name]) }}</p>
        </div>
        <a href="{{ route('central.billing.ai-models.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> {{ __tr('common.back') }}
        </a>
    </div>

    @include('central.billing.ai-models.form')

</div>
@endsection
