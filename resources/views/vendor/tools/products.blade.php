@extends('layouts.app')

@section('title', __tr('Productos y Stock'))

@section('no-plan-alert')
@endsection

@section('content')
<div class="header bg-primary pb-6 pt-5 pt-lg-6">
    <div class="container-fluid">
        <div class="header-body">
            <div class="row align-items-center py-4">
                <div class="col-lg-6 col-7">
                    <h6 class="h2 text-white d-inline-block mb-0">{{ __tr('Productos y Stock') }}</h6>
                    <nav aria-label="breadcrumb" class="d-none d-md-inline-block ml-md-4">
                        <ol class="breadcrumb breadcrumb-links breadcrumb-dark">
                            <li class="breadcrumb-item"><a href="{{ route('vendor.console') }}"><i class="fas fa-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('vendor.ai-agent.setup') }}">{{ __tr('Agente') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __tr('Productos') }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-lg-6 col-5 text-right">
                    <button type="button" class="btn btn-neutral" onclick="openImportProductsModal()">
                        <i class="fas fa-file-import"></i> {{ __tr('Importar') }}
                    </button>
                    <button type="button" class="btn btn-neutral" onclick="openProductModal()">
                        <i class="fas fa-plus"></i> {{ __tr('Nuevo Producto') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt--7">
    <!-- Stats Cards -->
    <div class="row">
        <div class="col-xl-3 col-lg-6">
            <div class="card card-stats mb-4 mb-xl-0">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h5 class="card-title text-uppercase text-muted mb-0">{{ __tr('Total Productos') }}</h5>
                            <span class="h2 font-weight-bold mb-0">{{ $stats['total_products'] ?? 0 }}</span>
                        </div>
                        <div class="col-auto">
                            <div class="icon icon-shape bg-gradient-primary text-white rounded-circle shadow">
                                <i class="fas fa-box"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6">
            <div class="card card-stats mb-4 mb-xl-0">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h5 class="card-title text-uppercase text-muted mb-0">{{ __tr('En Stock') }}</h5>
                            <span class="h2 font-weight-bold mb-0 text-success">{{ $stats['in_stock'] ?? 0 }}</span>
                        </div>
                        <div class="col-auto">
                            <div class="icon icon-shape bg-gradient-success text-white rounded-circle shadow">
                                <i class="fas fa-check"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6">
            <div class="card card-stats mb-4 mb-xl-0">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h5 class="card-title text-uppercase text-muted mb-0">{{ __tr('Stock Bajo') }}</h5>
                            <span class="h2 font-weight-bold mb-0 text-warning">{{ $stats['low_stock'] ?? 0 }}</span>
                        </div>
                        <div class="col-auto">
                            <div class="icon icon-shape bg-gradient-warning text-white rounded-circle shadow">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6">
            <div class="card card-stats mb-4 mb-xl-0">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h5 class="card-title text-uppercase text-muted mb-0">{{ __tr('Agotados') }}</h5>
                            <span class="h2 font-weight-bold mb-0 text-danger">{{ $stats['out_of_stock'] ?? 0 }}</span>
                        </div>
                        <div class="col-auto">
                            <div class="icon icon-shape bg-gradient-danger text-white rounded-circle shadow">
                                <i class="fas fa-times"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Table -->
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header border-0">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h3 class="mb-0">{{ __tr('Listado de Productos') }}</h3>
                        </div>
                        <div class="col-md-4 text-right">
                            <input type="text" id="searchProducts" class="form-control form-control-sm d-inline-block w-auto" placeholder="{{ __tr('Buscar...') }}">
                            <select id="filterCategory" class="form-control form-control-sm d-inline-block w-auto ml-2">
                                <option value="">{{ __tr('Todas las categorías') }}</option>
                            </select>
                            <select id="filterStatus" class="form-control form-control-sm d-inline-block w-auto ml-2">
                                <option value="">{{ __tr('Todos los estados') }}</option>
                                <option value="in_stock">{{ __tr('En stock') }}</option>
                                <option value="low_stock">{{ __tr('Stock bajo') }}</option>
                                <option value="out_of_stock">{{ __tr('Agotados') }}</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-items-center table-flush">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __tr('Producto') }}</th>
                                <th>{{ __tr('Categoría') }}</th>
                                <th>{{ __tr('Precio') }}</th>
                                <th>{{ __tr('Stock') }}</th>
                                <th>{{ __tr('Estado') }}</th>
                                <th class="text-right">{{ __tr('Acciones') }}</th>
                            </tr>
                        </thead>
                        <tbody id="productsTableBody">
                            <tr>
                                <td colspan="6" class="text-center">{{ __tr('Cargando...') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer py-4">
                    <nav aria-label="...">
                        <ul class="pagination justify-content-end mb-0" id="productsPagination">
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Crear/Editar Producto -->
<div class="modal fade" id="productModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productModalTitle">{{ __tr('Nuevo Producto') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="productForm">
                    <input type="hidden" id="productId">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="productName">{{ __tr('Nombre') }} *</label>
                                <input type="text" class="form-control" id="productName" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="productSku">{{ __tr('SKU/Código') }}</label>
                                <input type="text" class="form-control" id="productSku">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="productCategory">{{ __tr('Categoría') }}</label>
                        <input type="text" class="form-control" id="productCategory" list="categoryList">
                        <datalist id="categoryList"></datalist>
                    </div>
                    <div class="form-group">
                        <label for="productDescription">{{ __tr('Descripción') }}</label>
                        <textarea class="form-control" id="productDescription" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="productPrice">{{ __tr('Precio') }} *</label>
                                <input type="number" class="form-control" id="productPrice" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="productStock">{{ __tr('Stock disponible') }} *</label>
                                <input type="number" class="form-control" id="productStock" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="productMinStock">{{ __tr('Stock mínimo') }} *</label>
                                <input type="number" class="form-control" id="productMinStock" min="0" value="5" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="productImageUrl">{{ __tr('URL de imagen') }}</label>
                        <input type="text" class="form-control" id="productImageUrl" placeholder="https://...">
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="productTrackStock" checked>
                        <label class="custom-control-label" for="productTrackStock">{{ __tr('Controlar stock') }}</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                <button type="button" class="btn btn-primary" onclick="saveProduct()">{{ __tr('Guardar') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Importar Productos -->
<div class="modal fade" id="importProductsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-file-import text-success"></i> {{ __tr('Importar Productos') }}
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" id="importTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="excel-tab" data-toggle="tab" href="#excelTab" role="tab">
                            <i class="fas fa-file-excel text-success"></i> {{ __tr('Excel/CSV') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="sheets-tab" data-toggle="tab" href="#sheetsTab" role="tab">
                            <i class="fas fa-table text-primary"></i> {{ __tr('Google Sheets') }}
                        </a>
                    </li>
                </ul>
                <div class="tab-content mt-3">
                    <!-- Excel Tab -->
                    <div class="tab-pane fade show active" id="excelTab" role="tabpanel">
                        <div class="form-group">
                            <label>{{ __tr('Seleccionar archivo Excel o CSV') }}</label>
                            <input type="file" class="form-control" id="importExcelFile" accept=".xlsx,.xls,.csv">
                            <small class="text-muted">{{ __tr('Columnas esperadas: Nombre, Descripción, SKU, Categoría, Precio, Stock') }}</small>
                        </div>
                        <div class="text-right">
                            <button type="button" class="btn btn-success" onclick="importFromExcel()">
                                <i class="fas fa-upload"></i> {{ __tr('Importar') }}
                            </button>
                        </div>
                    </div>
                    <!-- Google Sheets Tab -->
                    <div class="tab-pane fade" id="sheetsTab" role="tabpanel">
                        <div class="form-group">
                            <label>{{ __tr('URL del Google Sheet') }}</label>
                            <input type="text" class="form-control" id="importSheetsUrl" placeholder="https://docs.google.com/spreadsheets/d/...">
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Credenciales JSON del Service Account') }}</label>
                            <textarea class="form-control" id="importSheetsCredentials" rows="4" placeholder='{"type": "service_account", ...}'></textarea>
                            <small class="text-muted">{{ __tr('Pega el contenido del archivo JSON de credenciales de tu Service Account de Google') }}</small>
                        </div>
                        <div class="text-right">
                            <button type="button" class="btn btn-primary" onclick="importFromSheets()">
                                <i class="fas fa-download"></i> {{ __tr('Importar') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentPage = 1;

// Cargar productos
function loadProducts(page = 1) {
    currentPage = page;
    const search = $('#searchProducts').val();
    const category = $('#filterCategory').val();
    const status = $('#filterStatus').val();

    $.ajax({
        url: '{{ route("vendor.ai-agent.products.list") }}',
        data: { page, search, category, status },
        success: function(response) {
            renderProducts(response.data.data);
            renderPagination(response.data);
            loadCategories();
        }
    });
}

// Renderizar productos
function renderProducts(products) {
    const tbody = $('#productsTableBody');
    tbody.empty();

    if (products.length === 0) {
        tbody.html('<tr><td colspan="6" class="text-center">{{ __tr("No hay productos") }}</td></tr>');
        return;
    }

    products.forEach(product => {
        const stockClass = product.stock_status === 'in_stock' ? 'text-success' :
                          product.stock_status === 'low_stock' ? 'text-warning' : 'text-danger';
        const stockLabel = product.stock_label;

        const row = `
            <tr>
                <td>
                    <div class="media align-items-center">
                        ${product.image_url ? `<img src="${product.image_url}" class="avatar rounded-circle mr-3" style="width:40px;height:40px;object-fit:cover;">` : ''}
                        <div class="media-body">
                            <span class="mb-0 text-sm">${product.name}</span>
                            ${product.sku ? `<small class="d-block text-muted">SKU: ${product.sku}</small>` : ''}
                        </div>
                    </div>
                </td>
                <td>${product.category || '-'}</td>
                <td>$${product.formatted_price}</td>
                <td>${product.stock_available}</td>
                <td><span class="badge ${stockClass}">${stockLabel}</span></td>
                <td class="text-right">
                    <button class="btn btn-sm btn-icon btn-outline-primary" onclick="editProduct(${product.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-icon btn-outline-danger" onclick="deleteProduct(${product.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        tbody.append(row);
    });
}

// Renderizar paginación
function renderPagination(data) {
    const pagination = $('#productsPagination');
    pagination.empty();

    if (data.last_page <= 1) return;

    // Previous
    pagination.append(`
        <li class="page-item ${data.current_page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="loadProducts(${data.current_page - 1}); return false;">
                <i class="fas fa-angle-left"></i>
            </a>
        </li>
    `);

    // Pages
    for (let i = 1; i <= data.last_page; i++) {
        if (i === 1 || i === data.last_page || (i >= data.current_page - 1 && i <= data.current_page + 1)) {
            pagination.append(`
                <li class="page-item ${i === data.current_page ? 'active' : ''}">
                    <a class="page-link" href="#" onclick="loadProducts(${i}); return false;">${i}</a>
                </li>
            `);
        } else if (i === data.current_page - 2 || i === data.current_page + 2) {
            pagination.append('<li class="page-item disabled"><span class="page-link">...</span></li>');
        }
    }

    // Next
    pagination.append(`
        <li class="page-item ${data.current_page === data.last_page ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="loadProducts(${data.current_page + 1}); return false;">
                <i class="fas fa-angle-right"></i>
            </a>
        </li>
    `);
}

// Cargar categorías
function loadCategories() {
    $.ajax({
        url: '/api/vendor/products/categories',
        success: function(categories) {
            const select = $('#filterCategory');
            const currentVal = select.val();
            select.find('option:not(:first-child)').remove();
            categories.forEach(cat => {
                select.append(`<option value="${cat}">${cat}</option>`);
            });
            select.val(currentVal);

            // Update datalist
            const datalist = $('#categoryList');
            datalist.empty();
            categories.forEach(cat => {
                datalist.append(`<option value="${cat}">`);
            });
        }
    });
}

// Abrir modal de producto
function openProductModal(product = null) {
    $('#productForm')[0].reset();
    $('#productId').val('');

    if (product) {
        $('#productModalTitle').text('{{ __tr("Editar Producto") }}');
        $('#productId').val(product.id);
        $('#productName').val(product.name);
        $('#productSku').val(product.sku);
        $('#productCategory').val(product.category);
        $('#productDescription').val(product.description);
        $('#productPrice').val(product.price);
        $('#productStock').val(product.stock_available);
        $('#productMinStock').val(product.stock_minimum);
        $('#productImageUrl').val(product.image_url);
        $('#productTrackStock').prop('checked', product.track_stock);
    } else {
        $('#productModalTitle').text('{{ __tr("Nuevo Producto") }}');
    }

    $('#productModal').modal('show');
}

// Editar producto
function editProduct(id) {
    $.ajax({
        url: '/api/vendor/products/' + id,
        success: function(response) {
            openProductModal(response.data);
        }
    });
}

// Guardar producto
function saveProduct() {
    const id = $('#productId').val();
    const data = {
        name: $('#productName').val(),
        sku: $('#productSku').val(),
        category: $('#productCategory').val(),
        description: $('#productDescription').val(),
        price: $('#productPrice').val(),
        stock_available: $('#productStock').val(),
        stock_minimum: $('#productMinStock').val(),
        image_url: $('#productImageUrl').val(),
        track_stock: $('#productTrackStock').is(':checked') ? 1 : 0,
    };

    const url = id
        ? '{{ route("vendor.ai-agent.products.update", "__ID__") }}'.replace('__ID__', id)
        : '{{ route("vendor.ai-agent.products.store") }}';
    const method = id ? 'PUT' : 'POST';

    $.ajax({
        url,
        method,
        data,
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function(response) {
            $('#productModal').modal('hide');
            Swal.fire('{{ __tr("Éxito") }}', response.message, 'success');
            loadProducts(currentPage);
        },
        error: function(xhr) {
            Swal.fire('{{ __tr("Error") }}', xhr.responseJSON?.message || '{{ __tr("Error al guardar") }}', 'error');
        }
    });
}

// Eliminar producto
function deleteProduct(id) {
    Swal.fire({
        title: '{{ __tr("¿Eliminar producto?") }}',
        text: '{{ __tr("Esta acción no se puede deshacer.") }}',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: '{{ __tr("Sí, eliminar") }}',
        cancelButtonText: '{{ __tr("Cancelar") }}',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '{{ route("vendor.ai-agent.products.destroy", "__ID__") }}'.replace('__ID__', id),
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    Swal.fire('{{ __tr("Eliminado") }}', response.message, 'success');
                    loadProducts(currentPage);
                }
            });
        }
    });
}

// Event listeners
$(document).ready(function() {
    loadProducts();

    $('#searchProducts').on('input', debounce(function() {
        loadProducts(1);
    }, 500));

    $('#filterCategory, #filterStatus').on('change', function() {
        loadProducts(1);
    });
});

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Abrir modal de importación
function openImportProductsModal() {
    $('#importProductsModal').modal('show');
}

// Importar desde Excel
function importFromExcel() {
    const fileInput = document.getElementById('importExcelFile');
    const file = fileInput.files[0];
    
    if (!file) {
        Swal.fire('{{ __tr("Error") }}', '{{ __tr("Selecciona un archivo") }}', 'warning');
        return;
    }

    Swal.fire({
        title: '{{ __tr("Importando...") }}',
        text: '{{ __tr("Por favor espera") }}',
        allowOutsideClick: false,
        onBeforeOpen: () => {
            Swal.showLoading();
        }
    });

    const formData = new FormData();
    formData.append('file', file);

    fetch('{{ route("vendor.ai-agent.products.import-excel") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        Swal.close();
        if (data.success) {
            $('#importProductsModal').modal('hide');
            Swal.fire('{{ __tr("Éxito") }}', data.message, 'success');
            loadProducts();
        } else {
            Swal.fire('{{ __tr("Error") }}', data.message, 'error');
        }
    })
    .catch(error => {
        Swal.close();
        Swal.fire('{{ __tr("Error") }}', error.message, 'error');
    });
}

// Importar desde Google Sheets
function importFromSheets() {
    const url = $('#importSheetsUrl').val();
    const credentials = $('#importSheetsCredentials').val();

    if (!url || !credentials) {
        Swal.fire('{{ __tr("Error") }}', '{{ __tr("Completa todos los campos") }}', 'warning');
        return;
    }

    Swal.fire({
        title: '{{ __tr("Importando...") }}',
        text: '{{ __tr("Por favor espera") }}',
        allowOutsideClick: false,
        onBeforeOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('{{ route("vendor.ai-agent.products.import-sheets") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ url: url, credentials: credentials })
    })
    .then(response => response.json())
    .then(data => {
        Swal.close();
        if (data.success) {
            $('#importProductsModal').modal('hide');
            Swal.fire('{{ __tr("Éxito") }}', data.message, 'success');
            loadProducts();
        } else {
            Swal.fire('{{ __tr("Error") }}', data.message, 'error');
        }
    })
    .catch(error => {
        Swal.close();
        Swal.fire('{{ __tr("Error") }}', error.message, 'error');
    });
}
</script>
@endpush
