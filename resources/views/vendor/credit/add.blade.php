@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-2">Cargar Crédito</h1>
            <p class="text-muted">Selecciona el monto y método de pago</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-5">
                    
                    <form action="{{ route('vendor.credit.add') }}" method="POST">
                        @csrf

                        <!-- Amount Selection -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Selecciona el monto</label>
                            <div class="row g-3">
                                @foreach($availableAmounts as $amount)
                                <div class="col-6 col-md-4">
                                    <div class="form-check card h-100">
                                        <input class="form-check-input position-absolute m-3" type="radio" 
                                               name="amount" id="amount_{{ $amount }}" value="{{ $amount }}"
                                               {{ request('amount') == $amount ? 'checked' : '' }}
                                               required>
                                        <label class="form-check-label card-body text-center" for="amount_{{ $amount }}">
                                            <div class="h4 mb-0">${{ $amount }}</div>
                                        </label>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Custom Amount -->
                        <div class="mb-4">
                            <label class="form-label">O ingresa un monto personalizado</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" name="custom_amount" 
                                       placeholder="Monto mínimo $5" min="5" max="1000" step="0.01"
                                       onchange="document.querySelectorAll('input[name=amount]').forEach(r => r.checked = false)">
                            </div>
                            <div class="form-text">Monto mínimo: $5 | Máximo: $1000</div>
                        </div>

                        <!-- Payment Method -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Método de Pago</label>
                            <div class="row g-3">
                                @if(in_array('stripe', $paymentMethods))
                                <div class="col-md-6">
                                    <div class="form-check card">
                                        <input class="form-check-input position-absolute m-3" type="radio" 
                                               name="payment_method" id="stripe" value="stripe" required>
                                        <label class="form-check-label card-body" for="stripe">
                                            <div class="d-flex align-items-center">
                                                <i class="fab fa-cc-stripe fa-2x me-3 text-primary"></i>
                                                <div>
                                                    <div class="fw-bold">Tarjeta de Crédito/Débito</div>
                                                    <div class="small text-muted">Visa, Mastercard, Amex</div>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                @endif

                                @if(in_array('mercadopago', $paymentMethods))
                                <div class="col-md-6">
                                    <div class="form-check card">
                                        <input class="form-check-input position-absolute m-3" type="radio" 
                                               name="payment_method" id="mercadopago" value="mercadopago" required>
                                        <label class="form-check-label card-body" for="mercadopago">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-money-bill-wave fa-2x me-3 text-success"></i>
                                                <div>
                                                    <div class="fw-bold">MercadoPago</div>
                                                    <div class="small text-muted">Argentina</div>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-lock me-2"></i>Continuar al Pago
                            </button>
                        </div>

                    </form>

                </div>
            </div>

            <!-- Info Box -->
            <div class="alert alert-info mt-4">
                <i class="fas fa-info-circle me-2"></i>
                <strong>¿Cómo funciona?</strong> 
                Tu crédito se descontará automáticamente por cada conversación con tus clientes. 
                El costo se calcula según los tokens utilizados por el modelo de AI.
            </div>

        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
// Handle custom amount selection
document.querySelectorAll('input[name="amount"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.querySelector('input[name="custom_amount"]').value = '';
    });
});

// Validate form before submit
document.querySelector('form').addEventListener('submit', function(e) {
    const amountRadio = document.querySelector('input[name="amount"]:checked');
    const customAmount = document.querySelector('input[name="custom_amount"]').value;
    
    if (!amountRadio && !customAmount) {
        e.preventDefault();
        alert('Por favor selecciona o ingresa un monto');
        return false;
    }
    
    // If custom amount is set, update the amount field
    if (customAmount) {
        const hiddenAmount = document.createElement('input');
        hiddenAmount.type = 'hidden';
        hiddenAmount.name = 'amount';
        hiddenAmount.value = customAmount;
        this.appendChild(hiddenAmount);
    }
});
</script>
@endsection
