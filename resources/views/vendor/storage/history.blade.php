@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-2">Historial de Almacenamiento</h1>
            <p class="text-muted">Detalles de tu suscripción de almacenamiento</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pt-4">
                    <a href="{{ route('vendor.storage.show') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Volver
                    </a>
                </div>
                <div class="card-body">
                    @if($subscription)
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <h5 class="text-muted mb-3">Suscripción Actual</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="text-muted">Plan:</td>
                                    <td class="text-end fw-bold">{{ $subscription->storage_gb }} GB</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Precio:</td>
                                    <td class="text-end fw-bold">${{ number_format($subscription->price, 2) }}/mes</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Estado:</td>
                                    <td class="text-end">
                                        @if($subscription->isActive())
                                        <span class="badge bg-success">Activo</span>
                                        @elseif($subscription->isPastDue())
                                        <span class="badge bg-warning">Pago Pendiente</span>
                                        @else
                                        <span class="badge bg-secondary">Cancelado</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Inicio:</td>
                                    <td class="text-end">{{ $subscription->billing_cycle_start->format('d/m/Y') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Próxima renovación:</td>
                                    <td class="text-end">{{ $subscription->billing_cycle_end->format('d/m/Y') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Días restantes:</td>
                                    <td class="text-end">{{ $subscription->getDaysUntilRenewal() }} días</td>
                                </tr>
                            </table>
                        </div>

                        <div class="col-md-6 mb-4">
                            <h5 class="text-muted mb-3">Uso de Almacenamiento</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="text-muted">Límite Total:</td>
                                    <td class="text-end fw-bold">{{ $stats['limit_gb'] }} GB</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Usado:</td>
                                    <td class="text-end">{{ $stats['used_gb'] }} GB</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Disponible:</td>
                                    <td class="text-end {{ $stats['available_gb'] < 1 ? 'text-danger fw-bold' : '' }}">
                                        {{ number_format($stats['available_gb'], 2) }} GB
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Porcentaje usado:</td>
                                    <td class="text-end">{{ $stats['usage_percentage'] }}%</td>
                                </tr>
                            </table>

                            @if($stats['is_high'])
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Estás usando más del 80% de tu almacenamiento.
                            </div>
                            @endif
                        </div>
                    </div>
                    @else
                    <div class="text-center py-5">
                        <i class="fas fa-hdd fa-3x text-muted mb-3"></i>
                        <h5>No tienes una suscripción de almacenamiento</h5>
                        <p class="text-muted">Estás usando el plan gratuito de 1 GB</p>
                        <a href="{{ route('vendor.storage.show') }}" class="btn btn-primary">Ver Planes</a>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pt-4">
                    <h5 class="mb-0">Acciones</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('vendor.storage.show') }}" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-up me-2"></i>Cambiar Plan
                        </a>

                        @if($subscription)
                        <hr>

                        <form action="{{ route('vendor.storage.cancel') }}" method="POST" 
                              onsubmit="return confirm('¿Estás seguro de que deseas cancelar tu suscripción? Perderás el almacenamiento adicional al final del período actual.');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="fas fa-times me-2"></i>Cancelar Suscripción
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
