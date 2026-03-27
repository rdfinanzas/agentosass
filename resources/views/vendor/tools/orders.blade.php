@extends('layouts.app')

@section('title', __tr('Pedidos'))

@section('no-plan-alert')
@endsection

@section('content')
<div class="header bg-warning pb-6 pt-5 pt-lg-6">
    <div class="container-fluid">
        <div class="header-body">
            <div class="row align-items-center py-4">
                <div class="col-lg-6 col-7">
                    <h6 class="h2 text-white d-inline-block mb-0">{{ __tr('Pedidos') }}</h6>
                    <nav aria-label="breadcrumb" class="d-none d-md-inline-block ml-md-4">
                        <ol class="breadcrumb breadcrumb-links breadcrumb-dark">
                            <li class="breadcrumb-item"><a href="{{ route('vendor.console') }}"><i class="fas fa-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('vendor.ai-agent.setup') }}">{{ __tr('Agente') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __tr('Pedidos') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt--7">
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header border-0">
                    <div class="row align-items-center">
                        <div class="col">
                            <h3 class="mb-0">{{ __tr('Listado de Pedidos') }}</h3>
                        </div>
                        <div class="col text-right">
                            <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#addOrderModal">
                                <i class="fas fa-plus"></i> {{ __tr('Nuevo Pedido') }}
                            </button>
                            <select id="filterStatus" class="form-control form-control-sm d-inline-block ml-2">
                                <option value="">{{ __tr('Todos los estados') }}</option>
                                <option value="pending">{{ __tr('Pendientes') }}</option>
                                <option value="confirmed">{{ __tr('Confirmados') }}</option>
                                <option value="in_process">{{ __tr('En proceso') }}</option>
                                <option value="delivered">{{ __tr('Entregados') }}</option>
                                <option value="cancelled">{{ __tr('Cancelados') }}</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-items-center table-flush">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __tr('Fecha') }}</th>
                                <th>{{ __tr('Cliente') }}</th>
                                <th>{{ __tr('Total') }}</th>
                                <th>{{ __tr('Estado') }}</th>
                                <th class="text-right">{{ __tr('Acciones') }}</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody">
                            <tr><td colspan="5" class="text-center">{{ __tr('Cargando...') }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Crear Pedido -->
<div class="modal fade" id="addOrderModal" tabindex="-1">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __tr('Crear Nuevo Pedido') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="addOrderForm">
                <div class="modal-body">
                    <h6 class="mb-3">{{ __tr('Información del Cliente') }}</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="orderClientName">{{ __tr('Nombre del Cliente') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="orderClientName" name="client_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="orderClientPhone">{{ __tr('Teléfono') }} <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="orderClientPhone" name="client_phone" placeholder="+54 9 11 1234 5678" required>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h6 class="mb-3">{{ __tr('Productos') }}</h6>
                    <div id="orderItemsContainer">
                        <div class="order-item row mb-2">
                            <div class="col-md-5">
                                <input type="text" class="form-control form-control-sm item-name" placeholder="{{ __tr('Nombre del producto') }}" required>
                            </div>
                            <div class="col-md-2">
                                <input type="number" class="form-control form-control-sm item-qty" placeholder="{{ __tr('Cant.') }}" min="1" value="1" required>
                            </div>
                            <div class="col-md-3">
                                <input type="number" class="form-control form-control-sm item-price" placeholder="{{ __tr('Precio') }}" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeOrderItem(this)"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addOrderItem()">
                        <i class="fas fa-plus"></i> {{ __tr('Agregar Producto') }}
                    </button>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="orderDeliveryType">{{ __tr('Tipo de Entrega') }}</label>
                                <select class="form-control" id="orderDeliveryType" name="delivery_type">
                                    <option value="pickup">{{ __tr('Retiro en tienda') }}</option>
                                    <option value="delivery">{{ __tr('Delivery a domicilio') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="orderTotal">{{ __tr('Total') }}</label>
                                <input type="text" class="form-control" id="orderTotal" readonly value="$0.00">
                            </div>
                        </div>
                    </div>

                    <div class="form-group" id="deliveryAddressGroup" style="display: none;">
                        <label for="orderDeliveryAddress">{{ __tr('Dirección de Entrega') }}</label>
                        <textarea class="form-control" id="orderDeliveryAddress" name="delivery_address" rows="2"></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="orderDeliveryDate">{{ __tr('Fecha de Entrega') }}</label>
                                <input type="date" class="form-control" id="orderDeliveryDate" name="delivery_date">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="orderDeliveryTime">{{ __tr('Hora de Entrega') }}</label>
                                <input type="time" class="form-control" id="orderDeliveryTime" name="delivery_time">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="orderNotes">{{ __tr('Notas del Pedido') }}</label>
                        <textarea class="form-control" id="orderNotes" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __tr('Crear Pedido') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Detalle de Pedido -->
<div class="modal fade" id="orderDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __tr('Detalle del Pedido') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="orderDetailContent">{{ __tr('Cargando...') }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __tr('Cerrar') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function loadOrders(page = 1) {
    const status = $('#filterStatus').val();

    $.ajax({
        url: '{{ route("vendor.ai-agent.orders.list") }}',
        data: { page, status },
        success: function(response) {
            renderOrders(response.data.data);
        }
    });
}

function renderOrders(orders) {
    const tbody = $('#ordersTableBody');
    tbody.empty();

    if (orders.length === 0) {
        tbody.html('<tr><td colspan="5" class="text-center">{{ __tr("No hay pedidos") }}</td></tr>');
        return;
    }

    orders.forEach(order => {
        const statusColors = {
            pending: 'warning',
            confirmed: 'info',
            in_process: 'primary',
            delivered: 'success',
            cancelled: 'danger'
        };
        const statusLabels = {
            pending: '{{ __tr("Pendiente") }}',
            confirmed: '{{ __tr("Confirmado") }}',
            in_process: '{{ __tr("En proceso") }}',
            delivered: '{{ __tr("Entregado") }}',
            cancelled: '{{ __tr("Cancelado") }}'
        };

        const row = `
            <tr>
                <td>${order.created_at}</td>
                <td>
                    <div>${order.client_name || '-'}</div>
                    <small class="text-muted">${order.client_phone || ''}</small>
                </td>
                <td><strong>$${order.total_amount || '0.00'}</strong></td>
                <td><span class="badge badge-${statusColors[order.delivery_status]}">${statusLabels[order.delivery_status]}</span></td>
                <td class="text-right">
                    <button class="btn btn-sm btn-outline-primary" onclick="viewOrder(${order.id})">
                        <i class="fas fa-eye"></i> {{ __tr("Ver") }}
                    </button>
                </td>
            </tr>
        `;
        tbody.append(row);
    });
}

function viewOrder(id) {
    $.ajax({
        url: '{{ route("vendor.ai-agent.orders.show", "__ID__") }}'.replace('__ID__', id),
        success: function(response) {
            const order = response.data;
            const items = order.items || [];

            let itemsHtml = items.map(item => `
                <tr>
                    <td>${item.product_name || '-'}</td>
                    <td>${item.quantity || 0}</td>
                    <td>$${item.price || '0.00'}</td>
                </tr>
            `).join('');

            $('#orderDetailContent').html(`
                <div class="row">
                    <div class="col-md-6">
                        <h6>{{ __tr("Información del Pedido") }}</h6>
                        <p><strong>{{ __tr("Cliente:") }}</strong> ${order.client_name || '-'}</p>
                        <p><strong>{{ __tr("Teléfono:") }}</strong> ${order.client_phone || '-'}</p>
                        <p><strong>{{ __tr("Fecha:") }}</strong> ${order.created_at}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>{{ __tr("Entrega") }}</h6>
                        <p><strong>{{ __tr("Dirección:") }}</strong> ${order.delivery_address || '-'}</p>
                        <p><strong>{{ __tr("Fecha:") }}</strong> ${order.delivery_date || '-'}</p>
                        <p><strong>{{ __tr("Hora:") }}</strong> ${order.delivery_time || '-'}</p>
                    </div>
                </div>
                <hr>
                <h6>{{ __tr("Productos") }}</h6>
                <table class="table table-sm">
                    <thead><tr><th>{{ __tr("Producto") }}</th><th>{{ __tr("Cant.") }}</th><th>{{ __tr("Precio") }}</th></tr></thead>
                    <tbody>${itemsHtml}</tbody>
                </table>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <select id="updateDeliveryStatus" class="form-control">
                            <option value="pending" ${order.delivery_status === 'pending' ? 'selected' : ''}>{{ __tr("Pendiente") }}</option>
                            <option value="confirmed" ${order.delivery_status === 'confirmed' ? 'selected' : ''}>{{ __tr("Confirmado") }}</option>
                            <option value="in_process" ${order.delivery_status === 'in_process' ? 'selected' : ''}>{{ __tr("En proceso") }}</option>
                            <option value="delivered" ${order.delivery_status === 'delivered' ? 'selected' : ''}>{{ __tr("Entregado") }}</option>
                            <option value="cancelled" ${order.delivery_status === 'cancelled' ? 'selected' : ''}>{{ __tr("Cancelado") }}</option>
                        </select>
                    </div>
                    <div class="col-md-6 text-right">
                        <button class="btn btn-primary" onclick="updateOrderStatus(${order.id})">{{ __tr("Actualizar Estado") }}</button>
                    </div>
                </div>
            `);

            $('#orderDetailModal').modal('show');
        }
    });
}

function updateOrderStatus(id) {
    const status = $('#updateDeliveryStatus').val();

    $.ajax({
        url: '{{ route("vendor.ai-agent.orders.update-status", "__ID__") }}'.replace('__ID__', id),
        method: 'PUT',
        data: { delivery_status: status },
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function(response) {
            $('#orderDetailModal').modal('hide');
            Swal.fire('{{ __tr("Éxito") }}', response.message, 'success');
            loadOrders();
        }
    });
}

$(document).ready(function() {
    loadOrders();
    $('#filterStatus').on('change', () => loadOrders(1));

    // Mostrar/ocultar dirección según tipo de entrega
    $('#orderDeliveryType').on('change', function() {
        if ($(this).val() === 'delivery') {
            $('#deliveryAddressGroup').show();
        } else {
            $('#deliveryAddressGroup').hide();
        }
    });

    // Calcular total cuando cambian los items
    $(document).on('input', '.item-qty, .item-price', function() {
        calculateOrderTotal();
    });

    // Enviar formulario de nuevo pedido
    $('#addOrderForm').on('submit', function(e) {
        e.preventDefault();
        
        const items = [];
        $('.order-item').each(function() {
            const name = $(this).find('.item-name').val();
            const qty = parseInt($(this).find('.item-qty').val()) || 0;
            const price = parseFloat($(this).find('.item-price').val()) || 0;
            if (name && qty > 0) {
                items.push({ name, quantity: qty, price });
            }
        });

        if (items.length === 0) {
            Swal.fire('{{ __tr("Error") }}', '{{ __tr("Debes agregar al menos un producto") }}', 'error');
            return;
        }

        const formData = {
            client_name: $('#orderClientName').val(),
            client_phone: $('#orderClientPhone').val(),
            items: items,
            delivery_type: $('#orderDeliveryType').val(),
            delivery_address: $('#orderDeliveryAddress').val(),
            delivery_date: $('#orderDeliveryDate').val(),
            delivery_time: $('#orderDeliveryTime').val(),
            notes: $('#orderNotes').val(),
            total_amount: items.reduce((sum, item) => sum + (item.quantity * item.price), 0)
        };

        $.ajax({
            url: '{{ route("vendor.ai-agent.orders.store") }}',
            method: 'POST',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    $('#addOrderModal').modal('hide');
                    $('#addOrderForm')[0].reset();
                    $('.order-item:not(:first)').remove();
                    calculateOrderTotal();
                    Swal.fire('{{ __tr("Éxito") }}', '{{ __tr("Pedido creado correctamente") }}', 'success');
                    loadOrders();
                } else {
                    Swal.fire('{{ __tr("Error") }}', response.message || '{{ __tr("Error al crear pedido") }}', 'error');
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || '{{ __tr("Error al crear pedido") }}';
                Swal.fire('{{ __tr("Error") }}', message, 'error');
            }
        });
    });
});

function addOrderItem() {
    const itemHtml = `
        <div class="order-item row mb-2">
            <div class="col-md-5">
                <input type="text" class="form-control form-control-sm item-name" placeholder="{{ __tr('Nombre del producto') }}" required>
            </div>
            <div class="col-md-2">
                <input type="number" class="form-control form-control-sm item-qty" placeholder="{{ __tr('Cant.') }}" min="1" value="1" required>
            </div>
            <div class="col-md-3">
                <input type="number" class="form-control form-control-sm item-price" placeholder="{{ __tr('Precio') }}" step="0.01" min="0" required>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeOrderItem(this)"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    `;
    $('#orderItemsContainer').append(itemHtml);
}

function removeOrderItem(btn) {
    if ($('.order-item').length > 1) {
        $(btn).closest('.order-item').remove();
        calculateOrderTotal();
    }
}

function calculateOrderTotal() {
    let total = 0;
    $('.order-item').each(function() {
        const qty = parseInt($(this).find('.item-qty').val()) || 0;
        const price = parseFloat($(this).find('.item-price').val()) || 0;
        total += qty * price;
    });
    $('#orderTotal').val('$' + total.toFixed(2));
}
</script>
@endpush
