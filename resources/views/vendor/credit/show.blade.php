@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-2">Crédito y Facturación</h1>
            <p class="text-muted">Gestiona tu crédito prepago para usar los agentes AI</p>
        </div>
    </div>

    <!-- Low Balance Alert -->
    @if($hasLowBalance)
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <strong>¡Atención!</strong> Tu crédito está bajo (${{ number_format($balance, 2) }}). 
        <a href="{{ route('vendor.credit.add') }}" class="alert-link">Cargar crédito ahora</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="row">
        <!-- Balance Card -->
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-5">
                    <div class="mb-3">
                        <i class="fas fa-wallet fa-3x text-primary"></i>
                    </div>
                    <h5 class="card-title text-muted mb-2">Crédito Disponible</h5>
                    <h2 class="display-4 fw-bold text-primary mb-3">
                        ${{ number_format($balance, 2) }}
                    </h2>
                    <a href="{{ route('vendor.credit.add') }}" class="btn btn-primary btn-lg w-100">
                        <i class="fas fa-plus-circle me-2"></i>Cargar Crédito
                    </a>
                </div>
            </div>
        </div>

        <!-- Usage Stats Card -->
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pt-4">
                    <h5 class="mb-0">Uso (Últimos 30 días)</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="text-muted small mb-1">Crédito Cargado</div>
                            <div class="h4 text-success">+${{ number_format($usageStats['credit_added'], 2) }}</div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="text-muted small mb-1">Crédito Consumido</div>
                            <div class="h4 text-danger">-${{ number_format($usageStats['credit_consumed'], 2) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small mb-1">Total Tokens</div>
                            <div class="h4">{{ number_format($usageStats['total_tokens']) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small mb-1">Costo Promedio</div>
                            <div class="h4">${{ number_format($usageStats['average_cost_per_token'], 6) }}/token</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions Card -->
        <div class="col-xl-4 col-lg-12 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pt-4">
                    <h5 class="mb-0">Acciones Rápidas</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        @foreach($availableAmounts as $amount)
                        <a href="{{ route('vendor.credit.add') }}?amount={{ $amount }}" class="btn btn-outline-primary">
                            <i class="fas fa-plus me-2"></i>Cargar ${{ $amount }}
                        </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction History -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0 pt-4 d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Historial de Transacciones</h5>
            <a href="{{ route('vendor.credit.history') }}" class="btn btn-sm btn-outline-secondary">Ver Todo</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Descripción</th>
                            <th>Tokens</th>
                            <th class="text-end">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $transaction)
                        <tr>
                            <td>{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($transaction->type === 'credit_added')
                                    <span class="badge bg-success">Crédito</span>
                                @elseif($transaction->type === 'token_consumed')
                                    <span class="badge bg-info">Consumo</span>
                                @elseif($transaction->type === 'refund')
                                    <span class="badge bg-warning">Reembolso</span>
                                @else
                                    <span class="badge bg-secondary">{{ $transaction->type }}</span>
                                @endif
                            </td>
                            <td>{{ $transaction->description }}</td>
                            <td>
                                @if($transaction->token_count)
                                    {{ number_format($transaction->token_count) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end">
                                <span class="{{ $transaction->amount >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $transaction->formatted_amount }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                No hay transacciones registradas
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
