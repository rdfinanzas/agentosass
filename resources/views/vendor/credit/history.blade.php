@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-2">Historial de Transacciones</h1>
            <p class="text-muted">Todas tus transacciones de crédito</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0 pt-4">
            <a href="{{ route('vendor.credit.show') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-2"></i>Volver
            </a>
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
                            <td>
                                <div>{{ $transaction->created_at->format('d/m/Y') }}</div>
                                <div class="small text-muted">{{ $transaction->created_at->format('H:i') }}</div>
                            </td>
                            <td>
                                @if($transaction->type === 'credit_added')
                                    <span class="badge bg-success"><i class="fas fa-plus me-1"></i>Crédito</span>
                                @elseif($transaction->type === 'token_consumed')
                                    <span class="badge bg-info"><i class="fas fa-minus me-1"></i>Consumo</span>
                                @elseif($transaction->type === 'refund')
                                    <span class="badge bg-warning"><i class="fas fa-undo me-1"></i>Reembolso</span>
                                @elseif($transaction->type === 'storage_charge')
                                    <span class="badge bg-secondary"><i class="fas fa-hdd me-1"></i>Almacenamiento</span>
                                @else
                                    <span class="badge bg-secondary">{{ $transaction->type }}</span>
                                @endif
                            </td>
                            <td>
                                <div>{{ $transaction->description }}</div>
                                @if(isset($transaction->metadata['model']))
                                <div class="small text-muted">Modelo: {{ $transaction->metadata['model'] }}</div>
                                @endif
                            </td>
                            <td>
                                @if($transaction->token_count)
                                    {{ number_format($transaction->token_count) }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <span class="fw-bold {{ $transaction->amount >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $transaction->formatted_amount }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <p>No hay transacciones registradas</p>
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
