@extends('layouts.app', ['title' => __tr('Canales - ') . ($agent->name ?? 'Agente')])

@section('title', __tr('Canales - ') . ($agent->name ?? 'Agente'))

@section('content')
<!-- Page Header -->
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">
            <i class="fas fa-plug text-primary"></i>
            {{ __tr('Configuración de Canales') }}
        </h4>
        <p class="text-muted small mb-0">{{ $agent->name ?? 'Agente' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('vendor.ai-agent.setup') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> {{ __tr('Volver') }}
        </a>
        <a href="{{ route('vendor.ai-agents.analytics', $agent->id) }}" class="btn btn-outline-primary">
            <i class="fas fa-chart-line"></i> {{ __tr('Analytics') }}
        </a>
    </div>
</div>

<!-- Agent Info Card -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-auto">
                <div class="bot-avatar" style="background: #f0f0f0;">
                    {{ $industryIcon ?? '🤖' }}
                </div>
            </div>
            <div class="col">
                <h5 class="mb-1">{{ $agent->name }}</h5>
                <p class="text-muted small mb-0">{{ $industryLabel ?? 'Personalizado' }}</p>
            </div>
            <div class="col-auto">
                <span class="badge badge-{{ $agent->is_active ? 'success' : 'secondary' }}">
                    {{ $agent->is_active ? __tr('Activo') : __tr('Inactivo') }}
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Channels Component -->
@include('vendor.settings.partials.ai-agent-channels')

@endsection
