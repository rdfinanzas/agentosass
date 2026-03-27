@extends('layouts.app')

@section('title', $agent ? __tr('Editar Asistente') : __tr('Configurar Asistente'))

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
                            @if($agent)
                                {{ __tr('Editar Asistente') }}: {{ $agent->name }}
                            @else
                                {{ __tr('Configurar Asistente') }}
                            @endif
                        </h1>
                        <p class="text-muted mb-0">
                            {{ __tr('Configura tu bot para atender automáticamente a tus clientes.') }}
                        </p>
                    </div>
                </div>

                <!-- Progress Stepper - NUEVO ORDEN -->
                <div class="stepper-wrapper">
                    <div class="stepper-item active" data-step="1">
                        <div class="step-counter">1</div>
                        <div class="step-name">{{ __tr('Datos Básicos') }}</div>
                    </div>
                    <div class="stepper-item" data-step="2">
                        <div class="step-counter">2</div>
                        <div class="step-name">{{ __tr('Herramientas') }}</div>
                    </div>
                    <div class="stepper-item" data-step="3">
                        <div class="step-counter">3</div>
                        <div class="step-name">{{ __tr('Flujo de Conversación') }}</div>
                    </div>
                    <div class="stepper-item" data-step="4">
                        <div class="step-counter">4</div>
                        <div class="step-name">{{ __tr('Generar Agente') }}</div>
                    </div>
                    <div class="stepper-item" data-step="5">
                        <div class="step-counter">5</div>
                        <div class="step-name">{{ __tr('Probar Agente') }}</div>
                    </div>
                </div>

                <!-- Configuration Form -->
                <form id="configForm">
                    @csrf
                    @if($agent)
                        @method('PUT')
                    @endif

                    <input type="hidden" id="agentId" value="{{ $agent?->id }}">
                    <input type="hidden" id="agentIndustryType" value="{{ $industryType }}">
                    <input type="hidden" id="generatedFlowData" value="">

                    <!-- ============================================ -->
                    <!-- PASO 1: DATOS BÁSICOS -->
                    <!-- ============================================ -->
                    <div id="step1" class="config-section">
                        <div class="card mb-4">
                            <div class="card-header bg-primary text-white">
                                <h4 class="mb-0"><i class="fas fa-user"></i> {{ __tr('Datos Básicos') }}</h4>
                            </div>
                            <div class="card-body">
                                <p class="text-muted small mb-4">
                                    {{ __tr('Comencemos con la información básica de tu asistente.') }}
                                </p>

                                <div class="form-group">
                                    <label for="agentName">{{ __tr('Nombre del Asistente') }} *</label>
                                    <input type="text" id="agentName" class="form-control form-control-lg" required
                                        value="{{ $agent?->name }}" placeholder="{{ __tr('Ej: Farmacia San Martín') }}">
                                    <small class="form-text text-muted">{{ __tr('Este nombre verán tus clientes.') }}</small>
                                </div>

                                {{-- Role Type Selector --}}
                                @include('vendor.ai-agents.partials.role-type-selector', [
                                    'title' => __tr('¿Qué tipo de agente necesitas?'),
                                    'description' => __tr('Selecciona el rol principal de tu agente. Esto definirá su personalidad y comportamiento.'),
                                    'existingValue' => $agent?->role_type ?? 'general',
                                    'showEditNote' => false
                                ])

                                {{-- Fallback Config Hidden Fields --}}
                                <input type="hidden" id="fallback_quick_schedule" name="fallback_config[quick_schedule]" value="{{ $agent?->fallback_config['quick_schedule'] ?? 0 }}">
                                <input type="hidden" id="fallback_quick_order" name="fallback_config[quick_order]" value="{{ $agent?->fallback_config['quick_order'] ?? 0 }}">
                                <input type="hidden" id="fallback_internal_knowledge" name="fallback_config[internal_knowledge]" value="{{ $agent?->fallback_config['internal_knowledge'] ?? 0 }}">

                                <button type="button" class="btn btn-primary btn-lg btn-block mt-4" onclick="goToStep(2)">
                                    {{ __tr('Continuar') }} <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================ -->
                    <!-- PASO 2: HERRAMIENTAS -->
                    <!-- ============================================ -->
                    <div id="step2" class="config-section" style="display:none;">
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <h4 class="mb-0"><i class="fas fa-tools"></i> {{ __tr('Herramientas del Asistente') }}</h4>
                            </div>
                            <div class="card-body">
                                <p class="text-muted small mb-4">
                                    {{ __tr('Selecciona qué herramientas podrá usar tu asistente. Puedes usar las herramientas nativas del sistema o conectar tus propios sistemas.') }}
                                </p>

                                <!-- SECCIÓN 2.1: Herramientas Nativas -->
                                <div class="native-tools-section mb-5">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-star"></i> {{ __tr('Herramientas Nativas del Sistema') }}
                                    </h5>
                                    <p class="text-muted small mb-3">
                                        {{ __tr('Estas herramientas funcionan sin configuración adicional. Solo actívalas y listo.') }}
                                    </p>

                                    <div class="row">
                                        <!-- Tool: Agendar Citas -->
                                        <div class="col-md-4 mb-3">
                                            <div class="card h-100 tool-card-native {{ ($agent?->fallback_config['quick_schedule'] ?? false) ? 'active' : '' }}" 
                                                 onclick="toggleNativeTool('quick_schedule')">
                                                <div class="card-body text-center">
                                                    <div class="tool-icon mb-3">📅</div>
                                                    <h6 class="card-title">{{ __tr('Agendar Citas') }}</h6>
                                                    <p class="card-text small text-muted">
                                                        {{ __tr('El agente puede agendar turnos y citas directamente en el sistema.') }}
                                                    </p>
                                                    <div class="form-check mt-2">
                                                        <input class="form-check-input native-tool-check" type="checkbox" 
                                                               id="tool_quick_schedule" 
                                                               {{ ($agent?->fallback_config['quick_schedule'] ?? false) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="tool_quick_schedule">
                                                            {{ __tr('Activar') }}
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Tool: Tomar Pedidos -->
                                        <div class="col-md-4 mb-3">
                                            <div class="card h-100 tool-card-native {{ ($agent?->fallback_config['quick_order'] ?? false) ? 'active' : '' }}" 
                                                 onclick="toggleNativeTool('quick_order')">
                                                <div class="card-body text-center">
                                                    <div class="tool-icon mb-3">🛒</div>
                                                    <h6 class="card-title">{{ __tr('Tomar Pedidos') }}</h6>
                                                    <p class="card-text small text-muted">
                                                        {{ __tr('El agente puede registrar pedidos y notificarte por email.') }}
                                                    </p>
                                                    <div class="form-check mt-2">
                                                        <input class="form-check-input native-tool-check" type="checkbox" 
                                                               id="tool_quick_order"
                                                               {{ ($agent?->fallback_config['quick_order'] ?? false) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="tool_quick_order">
                                                            {{ __tr('Activar') }}
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Tool: Base de Conocimiento -->
                                        <div class="col-md-4 mb-3">
                                            <div class="card h-100 tool-card-native {{ ($agent?->fallback_config['internal_knowledge'] ?? false) ? 'active' : '' }}" 
                                                 onclick="toggleNativeTool('internal_knowledge')">
                                                <div class="card-body text-center">
                                                    <div class="tool-icon mb-3">🧠</div>
                                                    <h6 class="card-title">{{ __tr('Base de Conocimiento') }}</h6>
                                                    <p class="card-text small text-muted">
                                                        {{ __tr('El agente puede buscar información en la descripción de tu negocio.') }}
                                                    </p>
                                                    <div class="form-check mt-2">
                                                        <input class="form-check-input native-tool-check" type="checkbox" 
                                                               id="tool_internal_knowledge"
                                                               {{ ($agent?->fallback_config['internal_knowledge'] ?? false) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="tool_internal_knowledge">
                                                            {{ __tr('Activar') }}
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <!-- SECCIÓN 2.2: Herramientas Personalizadas -->
                                <div class="custom-tools-section">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-plug"></i> {{ __tr('Herramientas Personalizadas') }}
                                    </h5>
                                    <p class="text-muted small mb-3">
                                        {{ __tr('Conecta tus propios sistemas: APIs externas, Google Sheets, Excel, o plataformas de e-commerce.') }}
                                    </p>

                                    <!-- Lista de herramientas personalizadas agregadas -->
                                    <div id="toolsList" class="row g-3 mb-4">
                                        <!-- Las herramientas se agregarán aquí dinámicamente -->
                                    </div>

                                    <!-- Botón para agregar herramientas -->
                                    <div class="text-center">
                                        <button type="button" class="btn btn-outline-primary btn-lg rounded-circle" 
                                                onclick="openToolTypeModal()" style="width: 70px; height: 70px;">
                                            <i class="fas fa-plus fa-2x"></i>
                                        </button>
                                        <p class="text-muted mt-2 small">{{ __tr('Agregar Herramienta') }}</p>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <button type="button" class="btn btn-outline-secondary btn-block" onclick="goToStep(1)">
                                            <i class="fas fa-arrow-left"></i> {{ __tr('Volver') }}
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <button type="button" class="btn btn-primary btn-block" onclick="goToStep(3)">
                                            {{ __tr('Continuar') }} <i class="fas fa-arrow-right"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================ -->
                    <!-- PASO 3: FLUJO DE CONVERSACIÓN (NUEVO) -->
                    <!-- ============================================ -->
                    <div id="step3" class="config-section" style="display:none;">
                        <div class="card mb-4">
                            <div class="card-header bg-info text-white">
                                <h4 class="mb-0"><i class="fas fa-comments"></i> {{ __tr('Flujo de Conversación') }}</h4>
                            </div>
                            <div class="card-body">
                                
                                <!-- Herramientas disponibles para referenciar -->
                                <div class="available-tools-alert alert alert-light border mb-4">
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle"></i> 
                                        {{ __tr('Herramientas disponibles para usar en tu flujo:') }}
                                    </small>
                                    <div id="availableToolsBadges" class="mt-2">
                                        <!-- Se llenan dinámicamente -->
                                    </div>
                                </div>

                                <!-- MODO 1: Descripción en lenguaje natural -->
                                <div id="flowInputMode">
                                    <div class="form-group">
                                        <label for="flowDescription" class="h6">
                                            {{ __tr('¿Cómo quieres que atienda a tus clientes?') }}
                                        </label>
                                        <p class="text-muted small">
                                            {{ __tr('Descríbelo en tus palabras. Sé natural, como si le explicaras a un empleado nuevo cómo atender.') }}
                                        </p>
                                        
                                        <textarea id="flowDescription" class="form-control" rows="8" 
                                            placeholder="{{ __tr('Ejemplo: Cuando me pidan productos, les pregunto qué están buscando exactamente y reviso en mi lista de precios. Les muestro las opciones disponibles con fotos y precios. Si les gusta algo, les ofrezco envío a domicilio o retiro en tienda. Cuando deciden comprar, les tomo los datos y registro el pedido.') }}"></textarea>
                                    </div>

                                    <div class="text-center mt-4">
                                        <button type="button" id="generateFlowBtn" class="btn btn-info btn-lg" onclick="generateFlowWithAI()">
                                            <i class="fas fa-magic"></i> {{ __tr('Generar Flujo con IA') }}
                                        </button>
                                    </div>
                                </div>

                                <!-- MODO 2: Visualización de bloques (aparece después de generar) -->
                                <div id="flowVisualizationMode" style="display:none;">
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle"></i> 
                                        {{ __tr('¡DeepSeek ha generado tu flujo! Revisa y ajusta si es necesario.') }}
                                    </div>

                                    <!-- Canvas de bloques -->
                                    <div class="flow-canvas border rounded p-4 mb-4 bg-light">
                                        <h6 class="text-muted mb-3">{{ __tr('Flujo generado:') }}</h6>
                                        <div id="flowBlocksContainer" class="flow-blocks">
                                            <!-- Los bloques se generan dinámicamente -->
                                        </div>
                                    </div>

                                    <!-- Opciones de ajuste -->
                                    <div class="text-center">
                                        <button type="button" class="btn btn-outline-info" onclick="regenerateFlow()">
                                            <i class="fas fa-redo"></i> {{ __tr('Generar de nuevo') }}
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary ml-2" onclick="editFlowManually()">
                                            <i class="fas fa-edit"></i> {{ __tr('Editar descripción') }}
                                        </button>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <button type="button" class="btn btn-outline-secondary btn-block" onclick="goToStep(2)">
                                            <i class="fas fa-arrow-left"></i> {{ __tr('Volver') }}
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <button type="button" id="continueToGenerateBtn" class="btn btn-primary btn-block" onclick="goToStep(4)" disabled>
                                            {{ __tr('Continuar') }} <i class="fas fa-arrow-right"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================ -->
                    <!-- PASO 4: GENERAR AGENTE -->
                    <!-- ============================================ -->
                    <div id="step4" class="config-section" style="display:none;">
                        <div class="card mb-4">
                            <div class="card-header bg-warning text-dark">
                                <h4 class="mb-0"><i class="fas fa-check-circle"></i> {{ __tr('Resumen y Generación') }}</h4>
                            </div>
                            <div class="card-body">
                                
                                <!-- Resumen de configuración -->
                                <div id="generationSummary">
                                    <h6 class="text-muted mb-3">{{ __tr('Resumen de tu asistente:') }}</h6>
                                    
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="summary-item">
                                                <small class="text-muted">{{ __tr('Nombre:') }}</small>
                                                <p id="summaryName" class="font-weight-bold">-</p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="summary-item">
                                                <small class="text-muted">{{ __tr('Rol:') }}</small>
                                                <p id="summaryRole" class="font-weight-bold">-</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="summary-item mb-3">
                                        <small class="text-muted">{{ __tr('Herramientas activadas:') }}</small>
                                        <div id="summaryTools" class="mt-2">
                                            <!-- Se llena dinámicamente -->
                                        </div>
                                    </div>

                                    <div class="summary-item mb-3">
                                        <small class="text-muted">{{ __tr('Flujo de conversación:') }}</small>
                                        <p id="summaryFlow" class="mt-2 text-muted">
                                            {{ __tr('Se generará automáticamente con DeepSeek basado en tu descripción.') }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Botón de generación -->
                                <div class="text-center mt-4">
                                    <button type="button" id="generateAgentBtn" class="btn btn-success btn-lg" onclick="generateAgent()">
                                        <i class="fas fa-magic"></i> {{ __tr('Generar Mi Asistente') }}
                                    </button>
                                </div>

                                <!-- Loading state -->
                                <div id="generatingLoader" style="display:none;" class="text-center py-5">
                                    <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
                                    <h5>{{ __tr('DeepSeek está creando tu asistente...') }}</h5>
                                    <p class="text-muted">{{ __tr('Esto puede tomar unos segundos') }}</p>
                                    <div class="progress mt-3" style="max-width: 400px; margin: 0 auto;">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                             role="progressbar" style="width: 0%" id="generationProgress"></div>
                                    </div>
                                    <p class="small text-muted mt-2" id="generationStatus">{{ __tr('Analizando configuración...') }}</p>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <button type="button" class="btn btn-outline-secondary btn-block" onclick="goToStep(3)">
                                            <i class="fas fa-arrow-left"></i> {{ __tr('Volver') }}
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <!-- Espacio reservado para cuando se complete la generación -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================ -->
                    <!-- PASO 5: ÉXITO Y PROBAR -->
                    <!-- ============================================ -->
                    <div id="step5" class="config-section" style="display:none;">
                        <div class="card mb-4 text-center">
                            <div class="card-body py-5">
                                <div class="mb-4">
                                    <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
                                </div>
                                <h3 class="mb-3">{{ __tr('¡Agente Creado Exitosamente!') }}</h3>
                                <p class="text-muted mb-4">
                                    {{ __tr('Tu asistente ya está listo para atender a tus clientes. DeepSeek ha generado todo el sistema automáticamente.') }}
                                </p>

                                <div class="row justify-content-center">
                                    <div class="col-md-5">
                                        <a href="{{ route('vendor.agent.test') }}" class="btn btn-primary btn-block mb-3">
                                            <i class="fas fa-vr-cardboard"></i> {{ __tr('Probar Agente') }}
                                        </a>
                                        <a href="{{ route('vendor.ai-agent.setup') }}" class="btn btn-outline-secondary btn-block">
                                            <i class="fas fa-home"></i> {{ __tr('Volver al Dashboard') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- MODALES -->
    <!-- ============================================ -->
    @include('vendor.ai-agents.partials.tool-modals')

@endsection

@push('css')
<style>
    /* Stepper Styles */
    .stepper-wrapper {
        display: flex;
        justify-content: space-between;
        margin-bottom: 30px;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 10px;
    }

    .stepper-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        flex: 1;
        position: relative;
    }

    .stepper-item:not(:last-child):after {
        content: '';
        position: absolute;
        top: 15px;
        left: 50%;
        width: 100%;
        height: 2px;
        background: #dee2e6;
        z-index: 0;
    }

    .stepper-item.completed:not(:last-child):after {
        background: #28a745;
    }

    .step-counter {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #dee2e6;
        color: #666;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        margin-bottom: 5px;
        z-index: 1;
        font-size: 14px;
    }

    .stepper-item.active .step-counter {
        background: #007bff;
        color: white;
    }

    .stepper-item.completed .step-counter {
        background: #28a745;
        color: white;
    }

    .step-name {
        font-size: 12px;
        color: #666;
        text-align: center;
    }

    .stepper-item.active .step-name {
        color: #007bff;
        font-weight: bold;
    }

    /* Native Tools Cards */
    .tool-card-native {
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid #dee2e6;
    }

    .tool-card-native:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .tool-card-native.active {
        border-color: #28a745;
        background: #f0fff4;
    }

    .tool-icon {
        font-size: 2.5rem;
    }

    /* Flow Blocks */
    .flow-blocks {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .flow-block {
        display: flex;
        align-items: center;
        padding: 15px;
        background: white;
        border-radius: 8px;
        border-left: 4px solid #007bff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    .flow-block-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 15px;
        font-size: 1.2rem;
    }

    .flow-block-content {
        flex: 1;
    }

    .flow-block-type {
        font-size: 11px;
        text-transform: uppercase;
        color: #6c757d;
        font-weight: bold;
    }

    .flow-block-description {
        font-size: 14px;
        color: #333;
    }

    .flow-arrow {
        text-align: center;
        color: #adb5bd;
        font-size: 1.2rem;
        margin: 5px 0;
    }

    /* Tool Badges */
    .tool-badge {
        display: inline-block;
        padding: 4px 10px;
        margin: 2px;
        background: #e9ecef;
        border-radius: 15px;
        font-size: 12px;
        color: #495057;
    }

    .tool-badge.native {
        background: #d4edda;
        color: #155724;
    }

    .tool-badge.custom {
        background: #cce5ff;
        color: #004085;
    }
</style>
@endpush

@push('js')
<script>
    // Variables globales
    let currentStep = 1;
    let customTools = [];
    let generatedFlow = null;

    // ============================================
    // NAVEGACIÓN ENTRE PASOS
    // ============================================
    function goToStep(step) {
        // Validaciones
        if (currentStep === 1 && step > 1) {
            if (!$('#agentName').val().trim()) {
                Swal.fire('{{ __tr("Nombre requerido") }}', '{{ __tr("Por favor ingresa un nombre para tu asistente.") }}', 'warning');
                return;
            }
        }

        if (currentStep === 2 && step > 2) {
            updateAvailableToolsBadges();
        }

        if (currentStep === 3 && step > 3) {
            if (!generatedFlow) {
                Swal.fire('{{ __tr("Flujo requerido") }}', '{{ __tr("Por favor genera el flujo de conversación primero.") }}', 'warning');
                return;
            }
        }

        if (step === 4) {
            updateSummary();
        }

        // Transición
        currentStep = step;
        $('.config-section').hide();
        $('#step' + step).show();
        updateStepper(step);
        
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function updateStepper(step) {
        $('.stepper-item').each(function() {
            const stepNum = $(this).data('step');
            $(this).removeClass('active completed');
            
            if (stepNum < step) {
                $(this).addClass('completed');
            } else if (stepNum === step) {
                $(this).addClass('active');
            }
        });
    }

    // ============================================
    // PASO 2: HERRAMIENTAS NATIVAS
    // ============================================
    function toggleNativeTool(toolId) {
        const checkbox = $('#tool_' + toolId);
        checkbox.prop('checked', !checkbox.prop('checked'));
        
        // Actualizar hidden input
        $('#fallback_' + toolId).val(checkbox.prop('checked') ? 1 : 0);
        
        // Actualizar visual
        checkbox.closest('.tool-card-native').toggleClass('active', checkbox.prop('checked'));
    }

    // Sincronizar checkbox con card
    $('.native-tool-check').on('change', function() {
        const toolId = $(this).attr('id').replace('tool_', '');
        $('#fallback_' + toolId).val($(this).prop('checked') ? 1 : 0);
        $(this).closest('.tool-card-native').toggleClass('active', $(this).prop('checked'));
    });

    // ============================================
    // PASO 3: GENERAR FLUJO CON DEEPSEEK
    // ============================================
    function updateAvailableToolsBadges() {
        const badges = [];
        
        // Herramientas nativas
        if ($('#tool_quick_schedule').is(':checked')) {
            badges.push('<span class="tool-badge native">📅 @agendar_cita</span>');
        }
        if ($('#tool_quick_order').is(':checked')) {
            badges.push('<span class="tool-badge native">🛒 @tomar_pedido</span>');
        }
        if ($('#tool_internal_knowledge').is(':checked')) {
            badges.push('<span class="tool-badge native">🧠 @buscar_info</span>');
        }
        
        // Herramientas personalizadas
        customTools.forEach(tool => {
            badges.push(`<span class="tool-badge custom">${tool.name}</span>`);
        });
        
        $('#availableToolsBadges').html(badges.join(' ') || '<small class="text-muted">{{ __tr("No hay herramientas activadas") }}</small>');
    }

    function generateFlowWithAI() {
        const description = $('#flowDescription').val().trim();
        
        if (!description || description.length < 20) {
            Swal.fire('{{ __tr("Descripción muy corta") }}', '{{ __tr("Por favor describe tu flujo con más detalle (mínimo 20 caracteres).") }}', 'warning');
            return;
        }

        // Recopilar herramientas disponibles
        const tools = [];
        if ($('#tool_quick_schedule').is(':checked')) tools.push('agendar_cita');
        if ($('#tool_quick_order').is(':checked')) tools.push('tomar_pedido');
        if ($('#tool_internal_knowledge').is(':checked')) tools.push('buscar_info');
        customTools.forEach(t => tools.push(t.name));

        // Mostrar loading
        const btn = $('#generateFlowBtn');
        const originalText = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> {{ __tr("Generando...") }}');
        btn.prop('disabled', true);

        // Llamar a la API
        $.ajax({
            url: '{{ route("vendor.ai-agents.generate-flow") }}',
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: {
                description: description,
                tools: tools,
                role_type: $('input[name="role_type"]:checked').val() || 'general',
                industry_type: $('#agentIndustryType').val() || 'retail'
            },
            success: function(response) {
                btn.html(originalText);
                btn.prop('disabled', false);

                if (response.success) {
                    generatedFlow = response.data;
                    renderFlowBlocks(response.data.blocks);
                    
                    $('#flowInputMode').hide();
                    $('#flowVisualizationMode').show();
                    $('#continueToGenerateBtn').prop('disabled', false);
                    
                    // Guardar en hidden field
                    $('#generatedFlowData').val(JSON.stringify(response.data));
                } else {
                    Swal.fire('{{ __tr("Error") }}', response.message || '{{ __tr("No se pudo generar el flujo") }}', 'error');
                }
            },
            error: function(xhr) {
                btn.html(originalText);
                btn.prop('disabled', false);
                Swal.fire('{{ __tr("Error") }}', xhr.responseJSON?.message || '{{ __tr("Error al generar el flujo") }}', 'error');
            }
        });
    }

    function renderFlowBlocks(blocks) {
        const container = $('#flowBlocksContainer');
        container.empty();
        
        const icons = {
            'detector': '🗣️',
            'herramienta': '🔍',
            'condicion': '❓',
            'mensaje': '💬',
            'accion': '⚡',
            'finalizar': '🛑'
        };
        
        const colors = {
            'detector': '#28a745',
            'herramienta': '#007bff',
            'condicion': '#ffc107',
            'mensaje': '#17a2b8',
            'accion': '#dc3545',
            'finalizar': '#6c757d'
        };

        blocks.forEach((block, index) => {
            const icon = icons[block.tipo] || '⚪';
            const color = colors[block.tipo] || '#007bff';
            
            const blockHtml = `
                <div class="flow-block" style="border-left-color: ${color}">
                    <div class="flow-block-icon" style="background: ${color}20; color: ${color}">
                        ${icon}
                    </div>
                    <div class="flow-block-content">
                        <div class="flow-block-type">${block.tipo}</div>
                        <div class="flow-block-description">${block.descripcion}</div>
                    </div>
                </div>
            `;
            
            container.append(blockHtml);
            
            // Agregar flecha si no es el último
            if (index < blocks.length - 1) {
                container.append('<div class="flow-arrow"><i class="fas fa-arrow-down"></i></div>');
            }
        });
    }

    function regenerateFlow() {
        $('#flowVisualizationMode').hide();
        $('#flowInputMode').show();
        generatedFlow = null;
        $('#continueToGenerateBtn').prop('disabled', true);
        generateFlowWithAI();
    }

    function editFlowManually() {
        $('#flowVisualizationMode').hide();
        $('#flowInputMode').show();
        generatedFlow = null;
        $('#continueToGenerateBtn').prop('disabled', true);
    }

    // ============================================
    // PASO 4: GENERAR AGENTE
    // ============================================
    function updateSummary() {
        $('#summaryName').text($('#agentName').val());
        
        const roleType = $('input[name="role_type"]:checked').val() || 'general';
        const roleLabels = {
            'sales': '{{ __tr("Ventas") }}',
            'support': '{{ __tr("Soporte") }}',
            'accountant': '{{ __tr("Contabilidad") }}',
            'purchasing': '{{ __tr("Compras") }}',
            'logistics': '{{ __tr("Logística") }}',
            'general': '{{ __tr("General") }}'
        };
        $('#summaryRole').text(roleLabels[roleType]);
        
        // Herramientas
        const toolsHtml = [];
        if ($('#tool_quick_schedule').is(':checked')) {
            toolsHtml.push('<span class="tool-badge native">📅 {{ __tr("Agendar Citas") }}</span>');
        }
        if ($('#tool_quick_order').is(':checked')) {
            toolsHtml.push('<span class="tool-badge native">🛒 {{ __tr("Tomar Pedidos") }}</span>');
        }
        if ($('#tool_internal_knowledge').is(':checked')) {
            toolsHtml.push('<span class="tool-badge native">🧠 {{ __tr("Base de Conocimiento") }}</span>');
        }
        customTools.forEach(tool => {
            toolsHtml.push(`<span class="tool-badge custom">${tool.display_name || tool.name}</span>`);
        });
        
        $('#summaryTools').html(toolsHtml.join(' ') || '<small class="text-muted">{{ __tr("Sin herramientas") }}</small>');
    }

    function generateAgent() {
        // Mostrar loader
        $('#generationSummary').hide();
        $('#generateAgentBtn').hide();
        $('#generatingLoader').show();
        
        // Simular progreso
        const progressBar = $('#generationProgress');
        const statusText = $('#generationStatus');
        
        const steps = [
            { pct: '20%', text: '{{ __tr("Analizando herramientas...") }}' },
            { pct: '40%', text: '{{ __tr("Generando instrucciones con DeepSeek...") }}' },
            { pct: '60%', text: '{{ __tr("Configurando flujo de conversación...") }}' },
            { pct: '80%', text: '{{ __tr("Optimizando prompts...") }}' },
            { pct: '100%', text: '{{ __tr("Finalizando...") }}' }
        ];
        
        let stepIndex = 0;
        const interval = setInterval(() => {
            if (stepIndex < steps.length) {
                progressBar.css('width', steps[stepIndex].pct);
                statusText.text(steps[stepIndex].text);
                stepIndex++;
            } else {
                clearInterval(interval);
                saveAgentData();
            }
        }, 800);
    }

    function saveAgentData() {
        // Preparar datos
        const formData = {
            name: $('#agentName').val(),
            industry_type: $('#agentIndustryType').val() || 'retail',
            role_type: $('input[name="role_type"]:checked').val() || 'general',
            fallback_config: {
                quick_schedule: $('#tool_quick_schedule').is(':checked') ? 1 : 0,
                quick_order: $('#tool_quick_order').is(':checked') ? 1 : 0,
                internal_knowledge: $('#tool_internal_knowledge').is(':checked') ? 1 : 0
            },
            flow_data: generatedFlow,
            custom_tools: customTools,
            is_active: 1
        };

        const agentId = $('#agentId').val();
        const url = agentId 
            ? '{{ route("vendor.ai-agents.update", ["id" => "__ID__"]) }}'.replace('__ID__', agentId)
            : '{{ route("vendor.ai-agents.store") }}';
        const method = agentId ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            method: method,
            data: formData,
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(response) {
                if (response.success) {
                    $('#agentId').val(response.data.id);
                    goToStep(5);
                } else {
                    Swal.fire('{{ __tr("Error") }}', response.message, 'error');
                    resetGenerationView();
                }
            },
            error: function(xhr) {
                Swal.fire('{{ __tr("Error") }}', xhr.responseJSON?.message || '{{ __tr("Error al guardar") }}', 'error');
                resetGenerationView();
            }
        });
    }

    function resetGenerationView() {
        $('#generatingLoader').hide();
        $('#generationSummary').show();
        $('#generateAgentBtn').show();
    }

    // ============================================
    // HERRAMIENTAS PERSONALIZADAS (EXISTENTE)
    // ============================================
    function openToolTypeModal() {
        $('#toolTypeModal').modal('show');
    }

    function selectToolType(type) {
        $('#toolTypeModal').modal('hide');
        // ... resto del código existente para manejar tipos de herramientas
    }

    // Inicialización
    $(document).ready(function() {
        // Cargar estado inicial
        updateAvailableToolsBadges();
    });
</script>
@endpush
