@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-2">Contratar Almacenamiento</h1>
            <p class="text-muted">Completa tu suscripción de almacenamiento adicional</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-primary text-white text-center py-4">
                    <h4 class="mb-0">{{ $selectedPlan['name'] }}</h4>
                </div>
                <div class="card-body p-5 text-center">
                    
                    <div class="mb-4">
                        <span class="display-3 fw-bold">{{ $selectedPlan['gb'] }}</span>
                        <span class="h3">GB</span>
                    </div>

                    <div class="mb-4">
                        <span class="h2">${{ $selectedPlan['price'] }}</span>
                        <span class="text-muted">/mes</span>
                    </div>

                    <p class="text-muted mb-4">{{ $selectedPlan['description'] }}</p>

                    <hr class="my-4">

                    <h5 class="mb-3">Resumen</h5>
                    <ul class="list-unstyled text-start">
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>{{ $selectedPlan['gb'] }} GB de almacenamiento</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>1 GB gratuito incluido</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Total: {{ $selectedPlan['gb'] + 1 }} GB</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Facturación mensual</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Cancela cuando quieras</li>
                    </ul>

                    <form action="{{ route('vendor.storage.subscribe') }}" method="POST" class="mt-4">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $selectedPlan['id'] }}">

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-lock me-2"></i>Suscribirme por ${{ $selectedPlan['price'] }}/mes
                            </button>
                            
                            <a href="{{ route('vendor.storage.show') }}" class="btn btn-outline-secondary">
                                Cancelar
                            </a>
                        </div>
                    </form>

                </div>
            </div>

            <!-- Info Box -->
            <div class="alert alert-info mt-4">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Nota:</strong> Serás redirigido a Stripe para completar el pago de forma segura.
            </div>

        </div>
    </div>

</div>
@endsection
