@extends('layouts.app')

@section('title', __tr('Editar Agente') . ' - ' . ($agent->name ?? 'Agente'))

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

                    <!-- SECCIÓN 1: Datos Básicos -->
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white cursor-pointer" onclick="toggleSection('section-basic')">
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
                                <input type="text" class="form-control" value="{{ $industryTypes[$agent->industry_type] ?? $agent->industry_type }}" disabled>
                                <small class="form-text text-muted">{{ __tr('El tipo de industria no se puede cambiar después de crear el agente.') }}</small>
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
                        <div class="card-header bg-info text-white cursor-pointer" onclick="toggleSection('section-business')">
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
                                    value="{{ $agent->business_hours }}" placeholder="{{ __tr('Ej: Lunes a Viernes 9:00 - 18:00') }}">
                            </div>

                            <div class="form-group mt-3">
                                <label for="businessLocation">{{ __tr('Ubicación') }}</label>
                                <input type="text" id="businessLocation" class="form-control" 
                                    value="{{ $agent->business_location }}" placeholder="{{ __tr('Dirección del negocio') }}">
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
                        <div class="card-header bg-success text-white cursor-pointer" onclick="toggleSection('section-tools')">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-tools"></i> {{ __tr('Herramientas') }}
                                    <span class="badge badge-light ml-2" id="toolsCount">0</span>
                                </h5>
                                <i class="fas fa-chevron-down" id="icon-section-tools"></i>
                            </div>
                        </div>
                        <div class="card-body d-none" id="section-tools">
                            <div id="toolsList" class="row">
                                <!-- Las herramientas se cargan vía AJAX -->
                                <div class="col-12 text-center py-4">
                                    <i class="fas fa-spinner fa-spin"></i> {{ __tr('Cargando herramientas...') }}
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="text-center">
                                <button type="button" class="btn btn-primary" onclick="openAddToolModal()">
                                    <i class="fas fa-plus"></i> {{ __tr('Agregar Herramienta') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 4: Flujo de Conversación -->
                    <div class="card mb-3">
                        <div class="card-header bg-warning text-dark cursor-pointer" onclick="toggleSection('section-flow')">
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
                                <textarea id="systemPrompt" class="form-control" rows="10">{{ $agent->system_prompt }}</textarea>
                                <small class="form-text text-muted">
                                    {{ __tr('Este es el prompt principal que define el comportamiento del agente.') }}
                                </small>
                            </div>

                            @if($agent->custom_instructions_optimized)
                                <div class="mt-3">
                                    <label>{{ __tr('Instrucciones Optimizadas') }}</label>
                                    <div class="bg-light p-3 rounded">
                                        <pre class="mb-0" style="white-space: pre-wrap;">{{ $agent->custom_instructions_optimized }}</pre>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- SECCIÓN 5: Configuración Avanzada -->
                    <div class="card mb-3">
                        <div class="card-header bg-secondary text-white cursor-pointer" onclick="toggleSection('section-advanced')">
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
                                        <small class="form-text text-muted">{{ __tr('0 = Más preciso, 10 = Más creativo') }}</small>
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
                                    <option value="deepseek-chat" {{ $agent->model == 'deepseek-chat' ? 'selected' : '' }}>DeepSeek Chat</option>
                                    <option value="gpt-4" {{ $agent->model == 'gpt-4' ? 'selected' : '' }}>GPT-4</option>
                                    <option value="gpt-3.5-turbo" {{ $agent->model == 'gpt-3.5-turbo' ? 'selected' : '' }}>GPT-3.5 Turbo</option>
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
            success: function(response) {
                if (response.success && response.data) {
                    renderTools(response.data);
                }
            },
            error: function(xhr) {
                console.error('Error cargando herramientas:', xhr);
                $('#toolsList').html(`
                    <div class="col-12 text-center text-danger py-4">
                        <i class="fas fa-exclamation-triangle"></i> 
                        {{ __tr('Error al cargar herramientas') }}
                    </div>
                `);
            }
        });
    }

    function renderTools(tools) {
        $('#toolsCount').text(tools.length);
        
        if (tools.length === 0) {
            $('#toolsList').html(`
                <div class="col-12 text-center text-muted py-4">
                    <i class="fas fa-info-circle"></i> 
                    {{ __tr('No hay herramientas configuradas') }}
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
                                    <a class="dropdown-item" href="#" onclick="editTool(${tool.id})">
                                        <i class="fas fa-edit"></i> {{ __tr('Editar') }}
                                    </a>
                                    <a class="dropdown-item text-danger" href="#" onclick="deleteTool(${tool.id})">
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

        $('#toolsList').html(html);
    }

    function getToolTypeLabel(type) {
        const labels = {
            'external_api': 'API Externa',
            'google_sheets': 'Google Sheets',
            'excel_local': 'Excel Local',
            'database_query': 'Base de Datos',
            'internal_function': 'Función Interna'
        };
        return labels[type] || type;
    }

    // ============================================
    // GUARDAR CAMBIOS
    // ============================================
    function saveAgentChanges() {
        const agentId = $('#agentId').val();
        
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
        };

        $.ajax({
            url: `{{ url('vendor-console/ai-agents') }}/${agentId}`,
            method: 'PUT',
            data: data,
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(response) {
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
            error: function(xhr) {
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
                    success: function(response) {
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
                    error: function(xhr) {
                        Swal.fire('{{ __tr('Error') }}', xhr.responseJSON?.message || '{{ __tr('Error al eliminar') }}', 'error');
                    }
                });
            }
        });
    }

    // ============================================
    // INICIALIZACIÓN
    // ============================================
    $(document).ready(function() {
        // Cargar herramientas del agente
        loadAgentTools();
        
        // Expandir primera sección por defecto
        toggleSection('section-basic');
    });
</script>
@endpush
