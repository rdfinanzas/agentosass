@extends('layouts.app', ['title' => __tr('Editar')])

@section('title', __tr('Editar Agente') . ' - ' . ($agent->name ?? 'Agente'))

@push('styles')
    <style>
        .tool-card-native {
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid #dee2e6;
        }

        .tool-card-native:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .tool-card-native.active {
            border-color: #28a745;
            background: #f0fff4;
        }

        .tool-icon {
            font-size: 2.5rem;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-1">
                            <a href="{{ route('vendor.ai-agent.setup') }}" class="text-decoration-none text-muted mr-2">
                                <i class="fas fa-arrow-left"></i>
                            </a>
                            <i class="fas fa-robot text-primary"></i>
                            {{ __tr('Editar Agente') }}: {{ $agent->name }}
                        </h1>
                        <p class="text-muted mb-0">
                            {{ __tr('Modifica la configuración de tu asistente virtual.') }}
                        </p>
                    </div>
                    <div>
                        <span class="badge badge-{{ $agent->is_active ? 'success' : 'secondary' }}">
                            {{ $agent->is_active ? __tr('Activo') : __tr('Inactivo') }}
                        </span>
                    </div>
                </div>

                <!-- Formulario de Edición -->
                <form id="editAgentForm">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="agentId" value="{{ $agent->id }}">
                    <input type="hidden" id="agentIndustryType" value="{{ $agent->industry_type }}">

                    <!-- SECCIÓN 1: Datos Básicos -->
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white cursor-pointer"
                            onclick="toggleSection('section-basic')">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-user"></i> {{ __tr('Datos Básicos') }}
                                </h5>
                                <i class="fas fa-chevron-down" id="icon-section-basic"></i>
                            </div>
                        </div>
                        <div class="card-body" id="section-basic">
                            <div class="form-group">
                                <label for="agentName">{{ __tr('Nombre del Asistente') }} *</label>
                                <input type="text" id="agentName" class="form-control form-control-lg" required
                                    value="{{ $agent->name }}" placeholder="{{ __tr('Ej: Farmacia San Martín') }}">
                                <small class="form-text text-muted">{{ __tr('Este nombre verán tus clientes.') }}</small>
                            </div>

                            <div class="form-group mt-4">
                                <label>{{ __tr('Tipo de Negocio') }}</label>
                                <input type="text" class="form-control"
                                    value="{{ $industryTypes[$agent->industry_type] ?? $agent->industry_type }}" disabled>
                                <small
                                    class="form-text text-muted">{{ __tr('El tipo de industria no se puede cambiar después de crear el agente.') }}</small>
                            </div>

                            <div class="form-group mt-4">
                                <label>{{ __tr('Rol del Agente') }}</label>
                                <select id="roleType" class="form-control">
                                    @foreach($availableRoles as $key => $role)
                                        <option value="{{ $key }}" {{ $agent->role_type == $key ? 'selected' : '' }}>
                                            {{ $role['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 2: Configuración del Negocio -->
                    <div class="card mb-3">
                        <div class="card-header bg-info text-white cursor-pointer"
                            onclick="toggleSection('section-business')">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-store"></i> {{ __tr('Configuración del Negocio') }}
                                </h5>
                                <i class="fas fa-chevron-down" id="icon-section-business"></i>
                            </div>
                        </div>
                        <div class="card-body d-none" id="section-business">
                            <div class="form-group">
                                <label for="businessDescription">{{ __tr('Descripción del Negocio') }}</label>
                                <textarea id="businessDescription" class="form-control" rows="4"
                                    placeholder="{{ __tr('Describe tu negocio, productos, servicios...') }}">{{ $agent->business_description }}</textarea>
                            </div>

                            <div class="form-group mt-3">
                                <label for="businessHours">{{ __tr('Horarios de Atención') }}</label>
                                <input type="text" id="businessHours" class="form-control"
                                    value="{{ $agent->business_hours }}"
                                    placeholder="{{ __tr('Ej: Lunes a Viernes 9:00 - 18:00') }}">
                            </div>

                            <div class="form-group mt-3">
                                <label for="businessLocation">{{ __tr('Ubicación') }}</label>
                                <input type="text" id="businessLocation" class="form-control"
                                    value="{{ $agent->business_location }}"
                                    placeholder="{{ __tr('Dirección del negocio') }}">
                            </div>

                            <div class="form-group mt-3">
                                <label for="paymentMethods">{{ __tr('Métodos de Pago') }}</label>
                                <input type="text" id="paymentMethods" class="form-control"
                                    value="{{ is_array($agent->payment_methods) ? implode(', ', $agent->payment_methods) : $agent->payment_methods }}"
                                    placeholder="{{ __tr('Ej: Efectivo, Tarjeta, Transferencia') }}">
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 3: Herramientas -->
                    <div class="card mb-3">
                        <div class="card-header bg-success text-white cursor-pointer"
                            onclick="toggleSection('section-tools')">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-tools"></i> {{ __tr('Herramientas') }}
                                    <span class="badge badge-light ml-2" id="toolsCount">0</span>
                                </h5>
                                <i class="fas fa-chevron-down" id="icon-section-tools"></i>
                            </div>
                        </div>
                        <div class="card-body d-none" id="section-tools">

                            @if(!empty($roleTools))
                                <!-- Herramientas por Rol -->
                                <div class="role-tools-section mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-robot"></i>
                                        {{ __tr('Herramientas para :role', ['role' => $availableRoles[$agent->role_type]['name'] ?? 'General']) }}
                                    </h5>
                                    <p class="text-muted small mb-3">
                                        {{ __tr('Selecciona las herramientas que quieres habilitar para tu asistente.') }}
                                    </p>

                                    <div class="row">
                                        @foreach($roleTools as $toolGroupKey => $toolGroup)
                                            <div class="col-md-6 mb-4">
                                                <div class="card h-100 tool-card-native" id="tool-group-{{ $toolGroupKey }}">
                                                    <div class="card-header bg-light">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <h6 class="mb-0">
                                                                {{ $toolGroup['icon'] ?? '📦' }} {{ $toolGroup['name'] }}
                                                            </h6>
                                                            <button type="button" class="btn btn-sm btn-success"
                                                                id="btn-activate-{{ $toolGroupKey }}"
                                                                onclick="activateToolGroup('{{ $toolGroupKey }}')">
                                                                <i class="fas fa-toggle-on"></i> {{ __tr('Activar') }}
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="card-body">
                                                        <p class="small text-muted">{{ $toolGroup['description'] }}</p>

                                                        <div class="functions-list mt-3">
                                                            @foreach($toolGroup['functions'] as $funcKey => $func)
                                                                <div class="form-check mb-2">
                                                                    <input class="form-check-input function-check" type="checkbox"
                                                                        id="func_{{ $funcKey }}" data-group="{{ $toolGroupKey }}"
                                                                        data-function="{{ $funcKey }}" disabled>
                                                                    <label class="form-check-label" for="func_{{ $funcKey }}">
                                                                        <strong>{{ $func['name'] }}</strong>
                                                                    </label>
                                                                    <small class="d-block text-muted">{{ $func['description'] }}</small>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Panel de Gestión de Productos (visible cuando se activa la herramienta productos) -->
                                <div id="productosPanel" class="productos-panel d-none mt-4">
                                    <div class="card border-success">
                                        <div
                                            class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                                            <h5 class="mb-0">
                                                <i class="fas fa-box"></i> {{ __tr('Gestión de Productos') }}
                                            </h5>
                                            <a href="{{ route('vendor.ai-agent.products') }}" class="btn btn-sm btn-light">
                                                <i class="fas fa-external-link-alt"></i> {{ __tr('Abrir Panel Completo') }}
                                            </a>
                                        </div>
                                        <div class="card-body text-center">
                                            <p class="text-muted">
                                                {{ __tr('Desde aquí puedes agregar, modificar, eliminar e importar productos.') }}
                                            </p>
                                            <div>
                                                <a href="{{ route('vendor.ai-agent.products') }}" class="btn btn-success">
                                                    <i class="fas fa-box"></i> {{ __tr('Ir a Gestión de Productos') }}
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    {{ __tr('No hay herramientas configuradas para este rol.') }}
                                </div>
                            @endif

                            <hr class="my-4">

                            <!-- Herramientas Personalizadas -->
                            <div class="custom-tools-section">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-plug"></i> {{ __tr('Herramientas Personalizadas') }}
                                </h5>
                                <p class="text-muted small mb-3">
                                    {{ __tr('Conecta tus propios sistemas: APIs externas, etc.') }}
                                </p>

                                <div id="customToolsList" class="row mb-3">
                                </div>

                                <div class="text-center">
                                    <button type="button" class="btn btn-primary" onclick="openAddToolModal()">
                                        <i class="fas fa-plus"></i> {{ __tr('Agregar Herramienta') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 4: Flujo de Conversación -->
                    <div class="card mb-3">
                        <div class="card-header bg-warning text-dark cursor-pointer"
                            onclick="toggleSection('section-flow')">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-comments"></i> {{ __tr('Flujo de Conversación') }}
                                </h5>
                                <i class="fas fa-chevron-down" id="icon-section-flow"></i>
                            </div>
                        </div>
                        <div class="card-body d-none" id="section-flow">
                            <div class="form-group">
                                <label for="systemPrompt">{{ __tr('Prompt del Sistema') }}</label>
                                <textarea id="systemPrompt" class="form-control"
                                    rows="10">{{ $agent->system_prompt }}</textarea>
                                <small class="form-text text-muted">
                                    {{ __tr('Este es el prompt principal que define el comportamiento del agente.') }}
                                </small>
                            </div>

                            @if($agent->custom_instructions_optimized)
                                <div class="mt-3">
                                    <label>{{ __tr('Instrucciones Optimizadas') }}</label>
                                    <div class="bg-light p-3 rounded">
                                        <pre class="mb-0"
                                            style="white-space: pre-wrap;">{{ $agent->custom_instructions_optimized }}</pre>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- SECCIÓN 5: Configuración Avanzada -->
                    <div class="card mb-3">
                        <div class="card-header bg-secondary text-white cursor-pointer"
                            onclick="toggleSection('section-advanced')">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-cogs"></i> {{ __tr('Configuración Avanzada') }}
                                </h5>
                                <i class="fas fa-chevron-down" id="icon-section-advanced"></i>
                            </div>
                        </div>
                        <div class="card-body d-none" id="section-advanced">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="temperature">{{ __tr('Temperatura') }}</label>
                                        <input type="number" id="temperature" class="form-control"
                                            value="{{ $agent->temperature }}" min="0" max="10">
                                        <small
                                            class="form-text text-muted">{{ __tr('0 = Más preciso, 10 = Más creativo') }}</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="maxTokens">{{ __tr('Máximo de Tokens') }}</label>
                                        <input type="number" id="maxTokens" class="form-control"
                                            value="{{ $agent->max_tokens_per_request }}" min="100" max="32000">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mt-3">
                                <label for="model">{{ __tr('Modelo de IA') }}</label>
                                <select id="model" class="form-control">
                                    <option value="deepseek-chat" {{ $agent->model == 'deepseek-chat' ? 'selected' : '' }}>
                                        DeepSeek Chat</option>
                                    <option value="gpt-4" {{ $agent->model == 'gpt-4' ? 'selected' : '' }}>GPT-4</option>
                                    <option value="gpt-3.5-turbo" {{ $agent->model == 'gpt-3.5-turbo' ? 'selected' : '' }}>
                                        GPT-3.5 Turbo</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <a href="{{ route('vendor.ai-agent.setup') }}" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left"></i> {{ __tr('Volver') }}
                                </a>
                                <div>
                                    <button type="button" class="btn btn-outline-danger mr-2" onclick="deleteAgent()">
                                        <i class="fas fa-trash"></i> {{ __tr('Eliminar') }}
                                    </button>
                                    <button type="button" class="btn btn-primary" onclick="saveAgentChanges()">
                                        <i class="fas fa-save"></i> {{ __tr('Guardar Cambios') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @include('vendor.ai-agents.partials.tool-modals')
@endsection



@push('scripts')
    <script>
        // ============================================
        // FUNCIONES DE UI - Accordion
        // ============================================
        function toggleSection(sectionId) {
            const section = document.getElementById(sectionId);
            const icon = document.getElementById('icon-' + sectionId);

            if (section.classList.contains('d-none')) {
                // Mostrar
                section.classList.remove('d-none');
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
            } else {
                // Ocultar
                section.classList.add('d-none');
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
            }
        }

        // ============================================
        // CARGAR HERRAMIENTAS
        // ============================================
        function loadAgentTools() {
            const agentId = $('#agentId').val();

            $.ajax({
                url: `{{ url('vendor-console/ai-agents') }}/${agentId}/tools`,
                method: 'GET',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    if (response.success && response.data) {
                        renderCustomTools(response.data);
                    }
                },
                error: function (xhr) {
                    console.error('Error cargando herramientas:', xhr);
                }
            });
        }

        function getToolTypeLabel(toolType) {
            const labels = {
                'api': '{{ __tr("API Personalizada") }}',
                'google_sheets': '{{ __tr("Google Sheets") }}',
                'excel': '{{ __tr("Excel") }}',
                'tiendanube': '{{ __tr("TiendaNube") }}',
                'shopify': '{{ __tr("Shopify") }}',
                'woocommerce': '{{ __tr("WooCommerce") }}',
            };
            return labels[toolType] || toolType;
        }

        function renderCustomTools(tools) {
            customTools = tools;
            $('#toolsCount').text(tools.length);

            if (tools.length === 0) {
                $('#customToolsList').html(`
                    <div class="col-12 text-center text-muted py-4">
                        <i class="fas fa-info-circle"></i> 
                        {{ __tr('No hay herramientas personalizadas') }}
                    </div>
                `);
                return;
            }

            const html = tools.map(tool => `
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1">${tool.display_name || tool.name}</h6>
                                    <small class="text-muted">${getToolTypeLabel(tool.tool_type)}</small>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-link" type="button" data-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item text-danger" href="#" onclick="deleteCustomTool(${tool.id})">
                                            <i class="fas fa-trash"></i> {{ __tr('Eliminar') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">${tool.description || ''}</p>
                        </div>
                    </div>
                </div>
            `).join('');

            $('#customToolsList').html(html);
        }

        function deleteCustomTool(toolId) {
            Swal.fire({
                title: '{{ __tr("¿Eliminar herramienta?") }}',
                text: '{{ __tr("Esta acción no se puede deshacer.") }}',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '{{ __tr("Sí, eliminar") }}',
                cancelButtonText: '{{ __tr("Cancelar") }}',
                confirmButtonColor: '#dc3545'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ url('vendor-console/ai-agents/custom-tools') }}/${toolId}`,
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function (response) {
                            if (response.success) {
                                loadAgentTools();
                                Swal.fire('{{ __tr("Eliminado") }}', '{{ __tr("Herramienta eliminada.") }}', 'success');
                            }
                        },
                        error: function (xhr) {
                            Swal.fire('{{ __tr("Error") }}', xhr.responseJSON?.message || '{{ __tr("Error al eliminar") }}', 'error');
                        }
                    });
                }
            });
        }

        // ============================================
        // GUARDAR CAMBIOS
        // ============================================
        function saveAgentChanges() {
            const agentId = $('#agentId').val();

            // Recopilar herramientas habilitadas desde la nueva UI de roles
            const enabledRoleTools = [];
            $('.function-check:checked').each(function () {
                enabledRoleTools.push($(this).data('function'));
            });

            const data = {
                name: $('#agentName').val(),
                role_type: $('#roleType').val(),
                business_description: $('#businessDescription').val(),
                business_hours: $('#businessHours').val(),
                business_location: $('#businessLocation').val(),
                payment_methods: $('#paymentMethods').val().split(',').map(s => s.trim()),
                system_prompt: $('#systemPrompt').val(),
                temperature: parseInt($('#temperature').val()),
                max_tokens_per_request: parseInt($('#maxTokens').val()),
                model: $('#model').val(),
                enabled_tools: enabledRoleTools
            };

            $.ajax({
                url: `{{ url('vendor-console/ai-agents') }}/${agentId}`,
                method: 'PUT',
                data: data,
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: '{{ __tr('¡Guardado!') }}',
                            text: '{{ __tr('Los cambios han sido guardados correctamente.') }}',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire('{{ __tr('Error') }}', response.message, 'error');
                    }
                },
                error: function (xhr) {
                    Swal.fire('{{ __tr('Error') }}', xhr.responseJSON?.message || '{{ __tr('Error al guardar') }}', 'error');
                }
            });
        }

        // ============================================
        // ELIMINAR AGENTE
        // ============================================
        function deleteAgent() {
            Swal.fire({
                title: '{{ __tr('¿Eliminar agente?') }}',
                text: '{{ __tr('Esta acción no se puede deshacer. Se eliminarán también todas las herramientas asociadas.') }}',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '{{ __tr('Sí, eliminar') }}',
                cancelButtonText: '{{ __tr('Cancelar') }}',
                confirmButtonColor: '#dc3545'
            }).then((result) => {
                if (result.isConfirmed) {
                    const agentId = $('#agentId').val();

                    $.ajax({
                        url: `{{ url('vendor-console/ai-agents') }}/${agentId}`,
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function (response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: '{{ __tr('Eliminado') }}',
                                    text: '{{ __tr('El agente ha sido eliminado.') }}',
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.href = '{{ route('vendor.ai-agent.setup') }}';
                                });
                            }
                        },
                        error: function (xhr) {
                            Swal.fire('{{ __tr('Error') }}', xhr.responseJSON?.message || '{{ __tr('Error al eliminar') }}', 'error');
                        }
                    });
                }
            });
        }

        // ============================================
        // INICIALIZACIÓN
        // ============================================
        $(document).ready(function () {
            // Cargar herramientas del agente
            loadAgentTools();

            // Expandir primera sección por defecto
            toggleSection('section-basic');
        });

        // ============================================
        // AGREGAR HERRAMIENTAS
        // ============================================
        let customTools = [];

        function openAddToolModal() {
            $('#toolTypeModal').modal('show');
        }

        function selectToolType(type) {
            $('#toolTypeModal').modal('hide');

            switch (type) {
                case 'api':
                    $('#apiConfigModal').modal('show');
                    break;
                case 'sheets':
                    $('#sheetsConfigModal').modal('show');
                    break;
                case 'excel':
                    $('#excelConfigModal').modal('show');
                    break;
                case 'integrations':
                    $('#integrationsCatalogModal').modal('show');
                    break;
            }
        }

        function saveApiTool() {
            const name = $('#apiToolId').val().trim();
            const displayName = $('#apiToolName').val().trim();
            const description = $('#apiToolDescription').val().trim();

            if (!name || !displayName) {
                Swal.fire('{{ __tr("Campos requeridos") }}', '{{ __tr("Por favor completa todos los campos obligatorios.") }}', 'warning');
                return;
            }

            const agentId = $('#agentId').val();

            $.ajax({
                url: `{{ url('vendor-console/ai-agents') }}/${agentId}/custom-tools`,
                method: 'POST',
                data: {
                    name: '@' + name,
                    display_name: displayName,
                    description: description,
                    tool_type: 'api',
                    config: {
                        endpoint: $('#apiEndpoint').val(),
                        method: $('#apiMethod').val()
                    }
                },
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    if (response.success) {
                        loadAgentTools();
                        $('#apiConfigModal').modal('hide');
                        $('#apiConfigForm')[0].reset();
                        Swal.fire('{{ __tr("Éxito") }}', '{{ __tr("Herramienta agregada correctamente.") }}', 'success');
                    } else {
                        Swal.fire('{{ __tr("Error") }}', response.message, 'error');
                    }
                },
                error: function (xhr) {
                    Swal.fire('{{ __tr("Error") }}', xhr.responseJSON?.message || '{{ __tr("Error al guardar") }}', 'error');
                }
            });
        }

        function saveSheetTool() {
            const name = $('#sheetToolId').val().trim();
            const displayName = $('#sheetToolName').val().trim();

            if (!name || !displayName) {
                Swal.fire('{{ __tr("Campos requeridos") }}', '{{ __tr("Por favor completa todos los campos obligatorios.") }}', 'warning');
                return;
            }

            const agentId = $('#agentId').val();

            $.ajax({
                url: `{{ url('vendor-console/ai-agents') }}/${agentId}/custom-tools`,
                method: 'POST',
                data: {
                    name: '@' + name,
                    display_name: displayName,
                    description: 'Google Sheets: ' + $('#sheetName').val(),
                    tool_type: 'google_sheets',
                    config: {
                        url: $('#sheetUrl').val(),
                        sheet_name: $('#sheetName').val()
                    }
                },
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    if (response.success) {
                        loadAgentTools();
                        $('#sheetsConfigModal').modal('hide');
                        Swal.fire('{{ __tr("Éxito") }}', '{{ __tr("Herramienta agregada correctamente.") }}', 'success');
                    } else {
                        Swal.fire('{{ __tr("Error") }}', response.message, 'error');
                    }
                },
                error: function (xhr) {
                    Swal.fire('{{ __tr("Error") }}', xhr.responseJSON?.message || '{{ __tr("Error al guardar") }}', 'error');
                }
            });
        }

        function saveExcelTool() {
            const name = $('#excelToolId').val().trim();
            const displayName = $('#excelToolName').val().trim();
            const fileInput = $('#excelFile')[0];

            if (!name || !displayName || !fileInput.files.length) {
                Swal.fire('{{ __tr("Campos requeridos") }}', '{{ __tr("Por favor completa todos los campos y selecciona un archivo.") }}', 'warning');
                return;
            }

            Swal.fire('{{ __tr("Subiendo archivo...") }}', '{{ __tr("El archivo se procesará en segundo plano.") }}', 'info');
            $('#excelConfigModal').modal('hide');
        }

        function selectIntegration(provider) {
            $('#integrationsCatalogModal').modal('hide');
            Swal.fire('{{ __tr("Próximamente") }}', '{{ __tr("Esta integración estará disponible pronto.") }}', 'info');
        }

        // ============================================
        // HERRAMIENTAS POR ROL
        // ============================================

        // Activar grupo de herramientas
        function activateToolGroup(groupKey) {
            const btn = $('#btn-activate-' + groupKey);
            const card = $('#tool-group-' + groupKey);

            // Habilitar los checkboxes de las funciones
            $('.function-check[data-group="' + groupKey + '"]').each(function () {
                $(this).prop('disabled', false);
                $(this).prop('checked', true);
            });

            // Actualizar estilo visual
            card.addClass('active');
            card.find('.card-header').removeClass('bg-light').addClass('bg-success text-white');

            // Cambiar botón
            btn.removeClass('btn-success').addClass('btn-secondary');
            btn.html('<i class="fas fa-check"></i> {{ __tr("Activado") }}');

            // Mostrar panel de productos si corresponde
            if (groupKey === 'productos') {
                $('#productosPanel').removeClass('d-none');
            }

            // Guardar cambios automáticamente
            saveAgentChanges();
        }

        function toggleToolGroup(groupKey) {
            const groupCheckbox = $('#group_' + groupKey);
            const isChecked = groupCheckbox.prop('checked');

            // Marcar/desmarcar todas las funciones del grupo
            $('.function-check[data-group="' + groupKey + '"]').each(function () {
                $(this).prop('checked', isChecked);
            });

            // Actualizar clase visual de la card
            const card = $('#tool-group-' + groupKey);
            if (isChecked) {
                card.addClass('active');
            } else {
                card.removeClass('active');
            }

            // Mostrar/ocultar panel de gestión de productos
            if (groupKey === 'productos') {
                if (isChecked) {
                    $('#productosPanel').removeClass('d-none');
                } else {
                    $('#productosPanel').addClass('d-none');
                }
            }

            updateToolsCount();
        }

        function updateToolsCount() {
            let count = 0;
            $('.function-check:checked').each(function () {
                count++;
            });
            $('#toolsCount').text(count);
        }

        function importFromExcel(groupKey) {
            // Abrir modal de importación Excel
            Swal.fire({
                title: '{{ __tr("Importar desde Excel") }}',
                text: '{{ __tr("Sube un archivo Excel con tus productos.") }}',
                input: 'file',
                inputAttributes: {
                    accept: '.xlsx,.xls',
                    'aria-label': '{{ __tr("Selecciona archivo Excel") }}'
                },
                showCancelButton: true,
                confirmButtonText: '{{ __tr("Importar") }}',
                cancelButtonText: '{{ __tr("Cancelar") }}',
                preConfirm: function (file) {
                    if (!file) {
                        Swal.showValidationMessage('{{ __tr("Por favor selecciona un archivo") }}');
                        return false;
                    }

                    const formData = new FormData();
                    formData.append('file', file);
                    formData.append('group', groupKey);

                    return fetch('{{ url("vendor-console/ai-agents") }}/' + $('#agentId').val() + '/import-products', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        body: formData
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('{{ __tr("Éxito") }}', data.message || '{{ __tr("Productos importados correctamente") }}', 'success');
                            } else {
                                throw new Error(data.message || '{{ __tr("Error al importar") }}');
                            }
                        })
                        .catch(error => {
                            Swal.showValidationMessage(error.message);
                        });
                }
            });
        }

        function importFromSheets(groupKey) {
            // Abrir modal para Google Sheets con URL y credenciales
            Swal.fire({
                title: '{{ __tr("Importar desde Google Sheets") }}',
                html: '<p class="mb-3">{{ __tr("Ingresa la URL de tu Google Sheet y las credenciales del Service Account") }}</p>' +
                    '<div class="text-left">' +
                    '<label class="d-block mb-1">{{ __tr("URL del Google Sheet:") }}</label>' +
                    '<input type="text" id="sheetsUrl" class="swal2-input" placeholder="{{ __tr("https://docs.google.com/spreadsheets/d/...") }}">' +
                    '<label class="d-block mb-1 mt-2">{{ __tr("Credenciales JSON del Service Account:") }}</label>' +
                    '<textarea id="sheetsCredentials" class="swal2-textarea" rows="5" placeholder="{{ __tr("Pega aquí el contenido del archivo JSON de credenciales") }}"></textarea>' +
                    '</div>',
                showCancelButton: true,
                confirmButtonText: '{{ __tr("Importar") }}',
                cancelButtonText: '{{ __tr("Cancelar") }}',
                preConfirm: () => {
                    const url = $('#sheetsUrl').val();
                    const credentials = $('#sheetsCredentials').val();

                    if (!url) {
                        Swal.showValidationMessage('{{ __tr("Por favor ingresa la URL") }}');
                        return false;
                    }
                    if (!credentials) {
                        Swal.showValidationMessage('{{ __tr("Por favor ingresa las credenciales") }}');
                        return false;
                    }

                    return fetch('{{ url("vendor-console/ai-agents") }}/' + $('#agentId').val() + '/import-products-sheets', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ url: url, credentials: credentials, group: groupKey })
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('{{ __tr("Éxito") }}', data.message || '{{ __tr("Productos importados correctamente") }}', 'success');
                            } else {
                                throw new Error(data.message || '{{ __tr("Error al importar") }}');
                            }
                        })
                        .catch(error => {
                            Swal.showValidationMessage(error.message);
                        });
                }
            });
        }

        // Inicializar estado de las tools desde enabled_tools del agente
        $(document).ready(function () {
            const enabledTools = @json($agent->enabled_tools ?? []);

            // Si hay tools guardadas, reconstruir el estado
            if (enabledTools.length > 0) {
                // Obtener grupos únicos de las tools habilitadas
                const groupsWithTools = {};

                enabledTools.forEach(function (toolName) {
                    const checkbox = $('#func_' + toolName);
                    if (checkbox.length) {
                        const group = checkbox.data('group');
                        groupsWithTools[group] = true;

                        // Habilitar y marcar el checkbox
                        checkbox.prop('disabled', false);
                        checkbox.prop('checked', true);

                        // Actualizar estilo de la card
                        const card = $('#tool-group-' + group);
                        card.addClass('active');
                        card.find('.card-header').removeClass('bg-light').addClass('bg-success text-white');

                        // Cambiar botón
                        const btn = $('#btn-activate-' + group);
                        btn.removeClass('btn-success').addClass('btn-secondary');
                        btn.html('<i class="fas fa-check"></i> {{ __tr("Activado") }}');
                    }
                });

                // Si hay grupo productos activo, mostrar el panel
                if (groupsWithTools['productos']) {
                    $('#productosPanel').removeClass('d-none');
                }

                updateToolsCount();
            }
        });
    </script>
@endpush