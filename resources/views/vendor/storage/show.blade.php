@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-2">Almacenamiento</h1>
            <p class="text-muted">Gestiona el espacio de almacenamiento para tus archivos</p>
        </div>
    </div>

    <!-- Storage Usage Card -->
    <div class="row mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Uso de Almacenamiento</h5>
                        <span class="badge {{ $stats['usage_percentage'] >= 80 ? 'bg-danger' : ($stats['usage_percentage'] >= 50 ? 'bg-warning' : 'bg-success') }}">
                            {{ $stats['usage_percentage'] }}% usado
                        </span>
                    </div>

                    <!-- Progress Bar -->
                    <div class="progress mb-3" style="height: 30px;">
                        <div class="progress-bar {{ $stats['usage_percentage'] >= 80 ? 'bg-danger' : ($stats['usage_percentage'] >= 50 ? 'bg-warning' : 'bg-success') }}" 
                             role="progressbar" 
                             style="width: {{ $stats['usage_percentage'] > 100 ? '100' : $stats['usage_percentage'] }}%"
                             aria-valuenow="{{ $stats['usage_percentage'] }}" 
                             aria-valuemin="0" 
                             aria-valuemax="100">
                            {{ $stats['used_gb'] }} GB
                        </div>
                    </div>

                    <div class="row text-center">
                        <div class="col-4">
                            <div class="text-muted small mb-1">Límite Total</div>
                            <div class="h5 mb-0">{{ $stats['limit_gb'] }} GB</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small mb-1">Usado</div>
                            <div class="h5 mb-0">{{ $stats['used_gb'] }} GB</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small mb-1">Disponible</div>
                            <div class="h5 mb-0 {{ $stats['available_gb'] < 1 ? 'text-danger' : '' }}">
                                {{ number_format($stats['available_gb'], 2) }} GB
                            </div>
                        </div>
                    </div>

                    @if($stats['is_high'])
                    <div class="alert alert-warning mt-3 mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Estás usando más del 80% de tu almacenamiento. 
                        <a href="#planes" class="alert-link">Considera aumentar tu plan</a>.
                    </div>
                    @endif

                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 text-center">
                    <div class="mb-3">
                        <i class="fas fa-hdd fa-3x text-primary"></i>
                    </div>

                    @if($subscription)
                    <h5 class="mb-2">Plan Activo</h5>
                    <p class="mb-3">
                        <strong>{{ $subscription->storage_gb }} GB</strong> adicionales
                        <br>
                        <span class="text-muted">${{ number_format($subscription->price, 2) }}/mes</span>
                    </p>
                    <p class="small text-muted mb-3">
                        Renovación: {{ $subscription->billing_cycle_end->format('d/m/Y') }}
                    </p>
                    <form action="{{ route('vendor.storage.cancel') }}" method="POST" onsubmit="return confirm('¿Estás seguro de cancelar tu suscripción de almacenamiento?');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger">
                            Cancelar Suscripción
                        </button>
                    </form>
                    @else
                    <h5 class="mb-2">Plan Gratuito</h5>
                    <p class="text-muted mb-3">1 GB incluido</p>
                    <a href="#planes" class="btn btn-primary">
                        Mejorar Plan
                    </a>
                    @endif

                </div>
            </div>
        </div>
    </div>

    <!-- Storage Plans -->
    <div class="row" id="planes">
        <div class="col-12">
            <h4 class="mb-4">Planes de Almacenamiento</h4>
        </div>

        @foreach($plans as $plan)
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 {{ $plan['price'] === 0 ? 'border-primary' : '' }}">
                @if($plan['price'] === 0)
                <div class="card-header bg-primary text-white text-center py-3">
                    <h5 class="mb-0">{{ $plan['name'] }}</h5>
                </div>
                @else
                <div class="card-header bg-light text-center py-3">
                    <h5 class="mb-0">{{ $plan['name'] }}</h5>
                </div>
                @endif

                <div class="card-body text-center">
                    <div class="mb-3">
                        <span class="display-5 fw-bold">{{ $plan['gb'] }}</span>
                        <span class="text-muted">GB</span>
                    </div>

                    <div class="mb-3">
                        @if($plan['price'] === 0)
                        <span class="h4 text-success">Gratis</span>
                        @else
                        <span class="h4">${{ $plan['price'] }}</span>
                        <span class="text-muted">/mes</span>
                        @endif
                    </div>

                    <p class="text-muted small">{{ $plan['description'] }}</p>

                </div>

                <div class="card-footer bg-transparent border-0 pb-4">
                    @if($plan['price'] === 0)
                    <button class="btn btn-outline-primary w-100" disabled>
                        @if(!$subscription)
                        Plan Actual
                        @else
                        Incluido
                        @endif
                    </button>
                    @else
                    <a href="{{ route('vendor.storage.subscribe.show', $plan['id']) }}" 
                       class="btn btn-primary w-100 {{ $subscription && $subscription->storage_gb == $plan['gb'] ? 'disabled' : '' }}">
                        @if($subscription && $subscription->storage_gb == $plan['gb'])
                        Plan Actual
                        @else
                        Contratar
                        @endif
                    </a>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Info Section -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5><i class="fas fa-info-circle me-2"></i>Información Importante</h5>
                    <ul class="mb-0">
                        <li>El almacenamiento gratuito de 1 GB está incluido en todos los planes</li>
                        <li>Los planes de almacenamiento adicional se facturan mensualmente</li>
                        <li>Puedes cancelar tu suscripción de almacenamiento en cualquier momento</li>
                        <li>Si excedes tu límite de almacenamiento, no podrás subir nuevos archivos</li>
                        <li>Los archivos existentes no se eliminarán si cancelas tu suscripción</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
