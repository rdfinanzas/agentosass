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

                @php
                    $showBusinessConfigStep = !$businessConfigComplete;
                    $currentStepNum = $showBusinessConfigStep ? 0 : 1;
                @endphp

                <!-- Progress Stepper - CON PASO 0 si es necesario -->
                <div class="stepper-wrapper">
                    @if($showBusinessConfigStep)
                        <div class="stepper-item active" data-step="0">
                            <div class="stp-count" style="border: none !important; outline: none !important; box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.5) !important; background: #ffc107 !important; color: white !important;">0</div>
                            <div class="step-name">{{ __tr('Tu Negocio') }}</div>
                        </div>
                    @endif
                    <div class="stepper-item {{ $showBusinessConfigStep ? '' : 'active' }}" data-step="1">
                        <div class="stp-count" style="border: none !important; outline: none !important; box-shadow: {{ $showBusinessConfigStep ? 'none' : '0 0 0 3px rgba(0, 123, 255, 0.25)' }} !important;">{{ $showBusinessConfigStep ? '' : '' }}1</div>
                        <div class="step-name">{{ __tr('Datos Básicos') }}</div>
                    </div>
                    <div class="stepper-item" data-step="2">
                        <div class="stp-count" style="border: none !important; outline: none !important; box-shadow: none !important;">2</div>
                        <div class="step-name">{{ __tr('Herramientas') }}</div>
                    </div>
                    <div class="stepper-item" data-step="3">
                        <div class="stp-count" style="border: none !important; outline: none !important; box-shadow: none !important;">3</div>
                        <div class="step-name">{{ __tr('Flujo de Conversación') }}</div>
                    </div>
                    <div class="stepper-item" data-step="4">
                        <div class="stp-count" style="border: none !important; outline: none !important; box-shadow: none !important;">4</div>
                        <div class="step-name">{{ __tr('Generar Agente') }}</div>
                    </div>
                    <div class="stepper-item" data-step="5">
                        <div class="stp-count" style="border: none !important; outline: none !important; box-shadow: none !important;">5</div>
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
                    <input type="hidden" id="currentDraftId" value="">
                    <input type="hidden" id="businessConfigRequired" value="{{ $showBusinessConfigStep ? '1' : '0' }}">

                    @if($showBusinessConfigStep)
                    <!-- ============================================ -->
                    <!-- PASO 0: CONFIGURACIÓN DEL NEGOCIO (REQUERIDO) -->
                    <!-- ============================================ -->
                    <div id="step0" class="config-section">
                        <div class="card mb-4" style="border: 2px solid #ffc107;">
                            <div class="card-header bg-warning text-dark">
                                <h4 class="mb-0">
                                    <i class="fas fa-store mr-2"></i>
                                    {{ __tr('Configuremos tu Negocio') }}
                                    <span class="badge badge-danger ml-2">{{ __tr('Requerido') }}</span>
                                </h4>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    <strong>{{ __tr('Solo una vez') }}</strong>: {{ __tr('Esta información se usará para TODOS tus agentes. Solo la completas ahora.') }}
                                </div>

                                <!-- Progress de completitud -->
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small class="text-muted">{{ __tr('Completitud de datos requeridos') }}</small>
                                        <small class="font-weight-bold" id="requiredProgressText">{{ number_format($businessCompletion['required_percentage'] ?? 0) }}%</small>
                                    </div>
                                    <div class="progress" style="height: 25px;">
                                        <div class="progress-bar bg-{{ ($businessCompletion['required_percentage'] ?? 0) >= 100 ? 'success' : 'warning' }}"
                                             id="requiredProgressBar"
                                             style="width: {{ $businessCompletion['required_percentage'] ?? 0 }}%">
                                            {{ number_format($businessCompletion['required_percentage'] ?? 0) }}%
                                        </div>
                                    </div>
                                </div>

                                <!-- Industry Type -->
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">
                                        {{ __tr('Tipo de Negocio') }} *
                                        <span class="badge badge-danger">{{ __tr('Requerido') }}</span>
                                    </label>
                                    <select class="form-control form-control-lg" name="vendor_industry_type" id="vendorIndustryType" required>
                                        <option value="">{{ __tr('Selecciona tu tipo de negocio...') }}</option>
                                        @foreach($industryTypes as $key => $industry)
                                            <option value="{{ $key }}"
                                                {{ ($vendor->industry_type ?? '') === $key ? 'selected' : '' }}>
                                                {{ $industry }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">{{ __tr('Selecciona la industria que mejor describe tu negocio.') }}</small>
                                </div>

                                <!-- Business Description -->
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">
                                        {{ __tr('Describe tu Negocio') }} *
                                        <span class="badge badge-danger">{{ __tr('Requerido') }}</span>
                                        <span class="badge badge-info">{{ __tr('Mínimo 50 caracteres') }}</span>
                                    </label>
                                    <textarea class="form-control" name="vendor_business_description"
                                              id="vendorBusinessDescription" rows="5" required minlength="50"
                                              placeholder="{{ __tr('Describe qué vendes, qué servicios ofreces, horarios de atención, etc.') }}">{{ $vendor->business_description ?? '' }}</textarea>
                                    <small class="form-text text-muted">
                                        {{ __tr('Ejemplo: Somos una farmacia con atención de 8:00 a 20:00. Vendemos medicamentos y productos de higiene. Contamos con servicio de delivery en el centro.') }}
                                    </small>
                                    <div class="text-right mt-1">
                                        <small id="businessDescCharCount" class="{{ strlen($vendor->business_description ?? '') >= 50 ? 'text-success' : 'text-danger' }}">
                                            {{ strlen($vendor->business_description ?? '') }}/50 {{ __tr('caracteres') }}
                                        </small>
                                    </div>
                                </div>

                                <hr>

                                <!-- Optional Fields -->
                                <h6 class="text-muted mb-3">{{ __tr('Información adicional (opcional)') }}</h6>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>{{ __tr('Horarios de Atención') }}</label>
                                        <input type="text" class="form-control" name="vendor_business_hours"
                                               id="vendorBusinessHours"
                                               value="{{ $vendor->business_hours ?? '' }}"
                                               placeholder="{{ __tr('Lun-Vie 9:00-18:00, Sáb 9:00-13:00') }}">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>{{ __tr('Ubicación para Clientes') }}</label>
                                        <input type="text" class="form-control" name="vendor_business_location"
                                               id="vendorBusinessLocation"
                                               value="{{ $vendor->business_location ?? '' }}"
                                               placeholder="{{ __tr('Av. Principal 123, Centro') }}">
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label>{{ __tr('Métodos de Pago Aceptados') }}</label>
                                    <input type="text" class="form-control" name="vendor_payment_methods"
                                           id="vendorPaymentMethods"
                                           value="{{ $vendor->payment_methods ?? '' }}"
                                           placeholder="{{ __tr('Efectivo, Tarjeta, MercadoPago, Transferencia') }}">
                                </div>

                                <div class="alert alert-secondary">
                                    <i class="fas fa-lightbulb mr-2"></i>
                                    <small>{{ __tr('Puedes modificar esta información más tarde en Configuración General.') }}</small>
                                </div>

                                <button type="button" class="btn btn-warning btn-lg btn-block" onclick="saveBusinessConfigAndContinue()">
                                    <i class="fas fa-save mr-2"></i>
                                    {{ __tr('Guardar y Continuar') }} <i class="fas fa-arrow-right ml-2"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- ============================================ -->
                    <!-- PASO 1: DATOS BÁSICOS -->
                    <!-- ============================================ -->
                    <div id="step1" class="config-section" @if($showBusinessConfigStep) style="display:none;" @endif>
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
                                    'showEditNote' => false,
                                    'availableRoles' => $availableRoles
                                ])

                                {{-- Fallback Config Hidden Fields - 4 Herramientas Nativas --}}
                                <input type="hidden" id="fallback_appointments" name="fallback_config[appointments]" value="{{ $agent?->fallback_config['appointments'] ?? 0 }}">
                                <input type="hidden" id="fallback_products" name="fallback_config[products]" value="{{ $agent?->fallback_config['products'] ?? 0 }}">
                                <input type="hidden" id="fallback_orders" name="fallback_config[orders]" value="{{ $agent?->fallback_config['orders'] ?? 0 }}">
                                <input type="hidden" id="fallback_customers" name="fallback_config[customers]" value="{{ $agent?->fallback_config['customers'] ?? 0 }}">

                                {{-- Campos ocultos para compatibilidad con drafts --}}
                                <input type="hidden" id="businessDescription" value="">
                                <input type="hidden" id="businessHours" value="">
                                <input type="hidden" id="businessLocation" value="">
                                <input type="hidden" id="paymentMethods" value="">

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
                                 <hr class="my-4">
                                <!-- SECCIÓN 2.1: Herramientas Nativas por Rol -->
                                <div class="native-tools-section mb-5">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="text-primary mb-0">
                                            <i class="fas fa-star"></i> {{ __tr('Herramientas Nativas del Sistema') }}
                                        </h5>
                                        @if($agent && ($agent->fallback_config['appointments'] ?? false || $agent->fallback_config['products'] ?? false || $agent->fallback_config['orders'] ?? false || $agent->fallback_config['customers'] ?? false))
                                        <a href="{{ route('vendor.ai-agent.tools.index') }}" class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="fas fa-external-link-alt"></i> {{ __tr('Ir al Panel de Herramientas') }}
                                        </a>
                                        @endif
                                    </div>
                                    <p class="text-muted small mb-2">
                                        {{ __tr('Estas herramientas funcionan sin configuración adicional. Haz clic en "Activar" para expandir y seleccionar las funciones que deseas usar.') }}
                                    </p>
                                    <p class="text-warning small mb-3">
                                        <i class="fas fa-exclamation-triangle"></i> {{ __tr('Primero selecciona un rol en el paso 1 para ver las herramientas disponibles.') }}
                                    </p>

                                    <!-- Contenedor para herramientas por rol (se llena dinámicamente) -->
                                    <div id="roleToolsContainer" class="row">
                                        <!-- Loading state -->
                                        <div class="col-12 text-center py-5" id="roleToolsLoading">
                                            <div class="text-muted">
                                                <i class="fas fa-spinner fa-spin fa-2x mb-3"></i>
                                                <p>{{ __tr('Cargando herramientas disponibles...') }}</p>
                                            </div>
                                        </div>

                                        <!-- Empty state (cuando no hay rol seleccionado) -->
                                        <div class="col-12 text-center py-5" id="roleToolsEmpty" style="display:none;">
                                            <div class="text-muted">
                                                <i class="fas fa-arrow-up fa-2x mb-3"></i>
                                                <p>{{ __tr('Selecciona un rol en el Paso 1 para ver las herramientas disponibles.') }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Info box -->
                                    <div class="alert alert-info mt-3">
                                        <i class="fas fa-info-circle"></i>
                                        <strong>{{ __tr('Cómo funciona') }}:</strong>
                                        {{ __tr('1) Haz clic en "Activar" para expandir un grupo de herramientas. 2) Selecciona las funciones específicas que deseas usar. 3) Las funciones seleccionadas se pasarán al agente IA como tools disponibles.') }}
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
                                    <h2 class="text-muted">
                                        <i class="fas fa-info-circle"></i> 
                                        {{ __tr('Herramientas disponibles para usar en tu flujo:') }}
                                    </h2>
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

                                <!-- 🎯 MODO 2: Prompt Mejorado -->
                                <div id="flowVisualizationMode" style="display:none;">
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle"></i>
                                        {{ __tr('¡Prompt mejorado por DeepSeek!') }}
                                    </div>

                                    <!-- Prompt mejorado por DeepSeek -->
                                    <div class="card mb-4">
                                        <div class="card-header bg-light" data-toggle="collapse" data-target="#promptCollapse" style="cursor:pointer;">
                                            <h6 class="mb-0">
                                                <i class="fas fa-magic"></i>
                                                {{ __tr('Prompt mejorado por DeepSeek') }}
                                                <i class="fas fa-chevron-down float-right"></i>
                                            </h6>
                                        </div>
                                        <div id="promptCollapse" class="collapse show">
                                            <div class="card-body">
                                                <small class="text-muted d-block mb-2">
                                                    <i class="fas fa-info-circle"></i>
                                                    {{ __tr('DeepSeek mejoró tu descripción para que la IA entienda mejor lo que necesitas.') }}
                                                </small>
                                                <pre id="promptUsadoContainer" class="bg-dark text-light p-3 rounded" style="max-height: 400px; overflow: auto;"><code></code></pre>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Sugerencias (si hay) -->
                                    <div id="suggestionsContainer" class="card mb-4" style="display:none;">
                                        <div class="card-header bg-warning">
                                            <h6 class="mb-0">
                                                <i class="fas fa-lightbulb"></i> {{ __tr('Sugerencias para mejorar') }}
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <ul id="suggestionsList" class="mb-0"></ul>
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

    @php
        $vendor = \App\Models\Vendor::where('_id', getVendorId())->first();
        $businessConfigComplete = $vendor ? $vendor->hasCompleteBusinessConfig() : false;
        $businessCompletion = $vendor ? $vendor->getBusinessConfigCompletion() : [];
    @endphp

    @include('vendor.ai-agents.partials.tool-modals')

@endsection

@push('css')
<style>
    /* Stepper Styles - Versión Ultra-Específica */
    .stepper-wrapper {
        display: flex !important;
        flex-direction: row !important;
        justify-content: space-between !important;
        margin-bottom: 30px !important;
        padding: 20px !important;
        background: #f8f9fa !important;
        border-radius: 10px !important;
        width: 100% !important;
        border: none !important;
        box-shadow: none !important;
    }

    .stepper-wrapper > .stepper-item {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        flex: 1 !important;
        position: relative !important;
        text-align: center !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .stepper-item:not(:last-child)::after {
        content: '' !important;
        position: absolute !important;
        top: 15px !important;
        left: 50% !important;
        width: calc(100% - 30px) !important;
        height: 2px !important;
        background: #dee2e6 !important;
        z-index: 0 !important;
        transform: translateX(15px) !important;
        border: none !important;
        border-radius: 0 !important;
    }

    .stepper-item.completed:not(:last-child)::after {
        background: #28a745 !important;
    }

    .stepper-item .stp-count {
        width: 30px !important;
        height: 30px !important;
        border-radius: 50% !important;
        background: #dee2e6 !important;
        color: #666 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-weight: bold !important;
        margin-bottom: 8px !important;
        z-index: 1 !important;
        font-size: 14px !important;
        position: relative !important;
        border: none !important;
        box-shadow: none !important;
    }

    .stepper-item.active .stp-count {
        background: #007bff !important;
        color: white !important;
        border-radius: 50% !important;
        border: none !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25) !important;
    }
    
    /* FIX ESPECÍFICO PARA STEP ACTIVO - Prevenir borde cuadrado violeta */
    .stepper-item.active .stp-count,
    .stepper-item.active .stp-count:focus,
    .stepper-item.active .stp-count:active,
    .stepper-item.active .stp-count:hover,
    .stepper-item.active .stp-count:visited {
        border: none !important;
        border-color: transparent !important;
        border-width: 0 !important;
        border-style: none !important;
        outline: none !important;
        outline-offset: 0 !important;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25) !important;
        border-radius: 50% !important;
        -webkit-border-radius: 50% !important;
        -moz-border-radius: 50% !important;
    }

    .stepper-item.completed .stp-count {
        background: #28a745 !important;
        color: white !important;
        border-radius: 50% !important;
    }

    .stepper-item .step-name {
        font-size: 11px !important;
        color: #666 !important;
        text-align: center !important;
        white-space: nowrap !important;
        background: transparent !important;
        border: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .stepper-item.active .step-name {
        color: #007bff !important;
        font-weight: bold !important;
    }

    /* Fix: Prevenir interferencias del tema Argon/Bootstrap */
    .stepper-wrapper *,
    .stepper-wrapper *::before,
    .stepper-wrapper *::after {
        box-sizing: border-box !important;
    }
    
    .stepper-wrapper .stp-count,
    .stepper-item .stp-count {
        border: 2px solid transparent !important;
        outline: none !important;
        box-shadow: none !important;
    }
    
    .stepper-item.active .stp-count {
        border-color: #0056b3 !important;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25) !important;
    }
    
    /* Prevenir colores púrpura/violeta del tema */
    .stepper-wrapper .stp-count,
    .stepper-item .stp-count,
    .stepper-item.active .stp-count,
    .stepper-item.completed .stp-count {
        background-color: #dee2e6 !important;
        color: #666 !important;
    }
    
    .stepper-item.active .stp-count {
        background-color: #007bff !important;
        color: white !important;
    }
    
    .stepper-item.completed .stp-count {
        background-color: #28a745 !important;
        color: white !important;
    }
    
    /* Prevenir clases de color del tema Argon */
    .stepper-wrapper [class*="bg-"],
    .stepper-wrapper [class*="text-"],
    .stepper-wrapper [class*="border-"],
    .stepper-wrapper [class*="btn-"] {
        background-color: transparent !important;
        color: inherit !important;
        border-color: transparent !important;
    }
    
    .stepper-wrapper .stp-count[class*="bg-"],
    .stepper-wrapper .stp-count[class*="btn-"] {
        background-color: #dee2e6 !important;
    }
    
    .stepper-item.active .stp-count[class*="bg-"],
    .stepper-item.active .stp-count[class*="btn-"] {
        background-color: #007bff !important;
        color: white !important;
    }
    
    .stepper-item.completed .stp-count[class*="bg-"],
    .stepper-item.completed .stp-count[class*="btn-"] {
        background-color: #28a745 !important;
        color: white !important;
    }
    
    /* FIX: Remover TODOS los bordes y outlines en estado activo */
    .stepper-item.active .stp-count,
    .stepper-item.active .stp-count * {
        border: 0 !important;
        border-color: transparent !important;
        border-width: 0 !important;
        border-style: none !important;
        outline: 0 !important;
        outline-offset: 0 !important;
    }
    
    /* Prevenir clases específicas del tema Argon en el activo */
    .stepper-item.active .stp-count.bg-purple,
    .stepper-item.active .stp-count.badge-purple,
    .stepper-item.active .stp-count.btn-purple,
    .stepper-item.active .stp-count.bg-primary,
    .stepper-item.active .stp-count.badge-primary,
    .stepper-item.active .stp-count.btn-primary {
        background-color: #007bff !important;
        border: none !important;
        outline: none !important;
    }
    
    /* FIX EXTREMO: Eliminar cualquier borde que pueda venir de estilos inline o clases */
    .stp-count[style],
    .stepper-item.active .stp-count[style] {
        border: none !important;
        border-color: transparent !important;
        outline: none !important;
    }
    
    /* Reset completo para el stp-count */
    .stp-count {
        all: initial !important;
        width: 30px !important;
        height: 30px !important;
        border-radius: 50% !important;
        background: #dee2e6 !important;
        color: #666 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-weight: bold !important;
        font-size: 14px !important;
        position: relative !important;
        z-index: 1 !important;
        margin-bottom: 8px !important;
    }
    
    .stepper-item.active .stp-count {
        background: #007bff !important;
        color: white !important;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25) !important;
    }
    
    .stepper-item.completed .stp-count {
        background: #28a745 !important;
        color: white !important;
    }
    
    /* FIX: Prevenir borde/outline cuadrado al finalizar carga */
    .stepper-wrapper .stp-count,
    .stepper-wrapper .stp-count:focus,
    .stepper-wrapper .stp-count:active,
    .stepper-wrapper .stp-count:hover,
    .stepper-item .stp-count,
    .stepper-item .stp-count:focus,
    .stepper-item .stp-count:active,
    .stepper-item .stp-count:hover {
        outline: none !important;
        box-shadow: none !important;
        border: 2px solid transparent !important;
        border-radius: 50% !important;
    }
    
    .stepper-item.active .stp-count,
    .stepper-item.active .stp-count:focus,
    .stepper-item.active .stp-count:active {
        border-color: #0056b3 !important;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25) !important;
    }
    
    /* Prevenir cualquier transformación después de cargar */
    .stepper-wrapper,
    .stepper-wrapper *,
    .stepper-item,
    .stp-count,
    .step-name {
        transition: none !important;
        animation: none !important;
    }
    
    /* FIX EXTREMO: Forzar border-radius en todos los estados posibles */
    .stp-count,
    .stp-count:not([class]),
    .stp-count[class=""],
    .stp-count[style*="border-radius"],
    div.stp-count {
        border-radius: 50% !important;
        -webkit-border-radius: 50% !important;
        -moz-border-radius: 50% !important;
    }
    
    /* ELIMINAR BORDE VIOLETA DEL TEMA */
    .stp-count,
    .stepper-item .stp-count,
    .stepper-wrapper .stp-count,
    .stepper-item.active .stp-count,
    .stepper-item.completed .stp-count {
        border: none !important;
        border-color: transparent !important;
        border-width: 0 !important;
        border-style: none !important;
        outline: none !important;
        box-shadow: none !important;
    }
    
    /* Prevenir cualquier borde púrpura/violeta específicamente */
    .stp-count[style*="border"],
    .stp-count[style*="purple"],
    .stp-count[style*="#8965e0"],
    .stp-count[class*="border"],
    .stp-count[class*="purple"] {
        border: none !important;
        border-color: transparent !important;
    }
    
    /* Deshabilitar TODAS las clases de color del tema en stp-count */
    .stp-count[class*="bg-"],
    .stp-count[class*="badge-"],
    .stp-count[class*="alert-"],
    .stp-count[class*="btn-"] {
        background-color: #dee2e6 !important;
        border: none !important;
        outline: none !important;
    }
    
    .stepper-item.active .stp-count[class*="bg-"],
    .stepper-item.active .stp-count[class*="badge-"],
    .stepper-item.active .stp-count[class*="alert-"],
    .stepper-item.active .stp-count[class*="btn-"] {
        background-color: #007bff !important;
    }
    
    .stepper-item.completed .stp-count[class*="bg-"],
    .stepper-item.completed .stp-count[class*="badge-"],
    .stepper-item.completed .stp-count[class*="alert-"],
    .stepper-item.completed .stp-count[class*="btn-"] {
        background-color: #28a745 !important;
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
    // PROTECCIÓN INMEDIATA (antes de que cargue el tema)
    (function() {
        const style = document.createElement('style');
        style.textContent = `
            .stp-count { 
                border: none !important; 
                outline: none !important; 
                border-radius: 50% !important; 
            }
            .stepper-item.active .stp-count { 
                box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25) !important; 
            }
        `;
        document.head.appendChild(style);
    })();

    // PROTECCIÓN: Aplicar estilos al stepper después de cargar
    // FIX: Eliminado MutationObserver que causaba loop infinito
    $(document).ready(function() {
        setTimeout(function() {
            $('.stp-count').each(function() {
                const $el = $(this);
                const isActive = $el.closest('.stepper-item').hasClass('active');
                
                $el.css({
                    'border-radius': '50%',
                    'border': 'none',
                    'outline': 'none',
                    'box-shadow': isActive ? '0 0 0 3px rgba(0, 123, 255, 0.25)' : 'none'
                });
                
                // Remover clases problemáticas del tema
                $el.removeClass('bg-purple bg-blue bg-indigo bg-pink bg-red bg-orange bg-yellow bg-green bg-teal bg-cyan badge-purple badge-primary badge-secondary btn-purple btn-primary btn-outline-primary border border-primary border-purple');
            });
        }, 500);
    });

    // Variables globales
    const businessConfigRequired = {{ $showBusinessConfigStep ? 'true' : 'false' }};
    let currentStep = businessConfigRequired ? 0 : 1;
    let customTools = [];
    let generatedFlow = null;
    let draftAutoSaveTimer = null;
    let isRestoringDraft = false;
    let currentRoleTools = {}; // Almacena las herramientas disponibles del rol actual
    let selectedNativeFunctions = []; // Almacena las funciones seleccionadas

    /**
     * Guardar inicialmente datos del vendor si existen
     * Esta función se llama solo cuando NO hay drafts activos
     */
    function saveInitialVendorData() {
        const businessDesc = $('#businessDescription').val();
        const businessHours = $('#businessHours').val();
        const businessLoc = $('#businessLocation').val();
        const paymentMethods = $('#paymentMethods').val();

        // Solo guardar si hay datos pre-cargados
        if (businessDesc || businessHours || businessLoc || paymentMethods) {
            console.log('💾 [INICIAL] Guardando datos pre-cargados del vendor...', {
                businessDesc: businessDesc ? '✓' : '-',
                businessHours: businessHours ? '✓' : '-',
                businessLoc: businessLoc ? '✓' : '-',
                paymentMethods: paymentMethods ? '✓' : '-'
            });
            scheduleAutoSave();
        } else {
            console.log('ℹ️ [INICIAL] No hay datos del vendor para guardar');
        }
    }

    // ============================================
    // HERRAMIENTAS NATIVAS POR ROL (NUEVO)
    // ============================================

    /**
     * Cargar las herramientas disponibles según el rol seleccionado
     */
    function loadRoleTools(roleType) {
        if (!roleType) {
            $('#roleToolsLoading').hide();
            $('#roleToolsEmpty').show();
            $('#roleToolsContainer').find('.tool-card-native').remove();
            return;
        }

        $('#roleToolsLoading').show();
        $('#roleToolsEmpty').hide();

        $.get(`/vendor-console/ai-agents/role-tools/${roleType}`, function(response) {
            if (response.success) {
                currentRoleTools = response.data;
                renderRoleTools(currentRoleTools);
                $('#roleToolsLoading').hide();
            } else {
                console.error('Error al cargar herramientas:', response.message);
                $('#roleToolsLoading').hide();
                $('#roleToolsEmpty').show();
            }
        }).fail(function() {
            console.error('Error al cargar herramientas del rol');
            $('#roleToolsLoading').hide();
            $('#roleToolsEmpty').show();
        });
    }

    /**
     * Renderizar las herramientas del rol
     */
    function renderRoleTools(roleTools) {
        const container = $('#roleToolsContainer');
        // Mantener los elementos de loading y empty, eliminar las cards de herramientas
        container.find('.tool-card-native').remove();

        // Mapeo de iconos por grupo
        const groupIcons = {
            'productos': '📦',
            'citas': '📅',
            'pedidos': '🛒',
            'clientes': '👥',
            'reservas': '🕐',
            'notificaciones': '🔔'
        };

        Object.entries(roleTools).forEach(([groupKey, groupData]) => {
            const groupIcon = groupIcons[groupKey] || '🔧';
            const groupName = groupData.name || groupKey;
            const groupDescription = groupData.description || '';
            const functions = groupData.functions || {};

            // Crear card del grupo
            const cardHtml = `
                <div class="col-md-6 mb-3">
                    <div class="card h-100 tool-card-native" id="tool-group-${groupKey}">
                        <div class="card-header bg-light">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">
                                    <span class="mr-2">${groupIcon}</span>
                                    ${groupName}
                                </h6>
                                <button type="button" class="btn btn-sm btn-success btn-activate-tool-group"
                                        id="btn-activate-${groupKey}"
                                        onclick="activateToolGroup('${groupKey}')">
                                    <i class="fas fa-toggle-on"></i> {!! __tr('Activar') !!}
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="small text-muted">${groupDescription}</p>
                            <div class="functions-list mt-3" id="functions-list-${groupKey}">
                                ${Object.entries(functions).map(([funcKey, funcData]) => `
                                    <div class="form-check mb-2">
                                        <input class="form-check-input function-check"
                                               type="checkbox"
                                               id="func_${funcKey}"
                                               data-group="${groupKey}"
                                               data-function="${funcKey}"
                                               disabled>
                                        <label class="form-check-label" for="func_${funcKey}">
                                            <strong>${funcData.name || funcKey}</strong>
                                        </label>
                                        ${funcData.description ? `<small class="d-block text-muted">${funcData.description}</small>` : ''}
                                        ${funcData.example ? `<small class="d-block text-info"><i class="fas fa-lightbulb"></i> Ej: ${funcData.example}</small>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </div>
                </div>
            `;

            container.append(cardHtml);
        });
    }

    /**
     * Activar un grupo de herramientas nativas
     */
    function activateToolGroup(groupKey) {
        const btn = $(`#btn-activate-${groupKey}`);
        const card = $(`#tool-group-${groupKey}`);

        // Verificar si ya está activo
        const isActive = btn.hasClass('btn-secondary');

        if (isActive) {
            // Desactivar: desmarcar todas las funciones
            $(`.function-check[data-group="${groupKey}"]`).each(function() {
                $(this).prop('disabled', true).prop('checked', false);
            });

            // Actualizar estilo visual
            card.removeClass('active');
            card.find('.card-header').removeClass('bg-success text-white').addClass('bg-light');

            // Cambiar botón
            btn.removeClass('btn-secondary').addClass('btn-success');
            btn.html('<i class="fas fa-toggle-on"></i> {!! __tr('Activar') !!}');
        } else {
            // Activar: marcar todas las funciones
            $(`.function-check[data-group="${groupKey}"]`).each(function() {
                $(this).prop('disabled', false).prop('checked', true);
            });

            // Actualizar estilo visual
            card.addClass('active');
            card.find('.card-header').removeClass('bg-light').addClass('bg-success text-white');

            // Cambiar botón
            btn.removeClass('btn-success').addClass('btn-secondary');
            btn.html('<i class="fas fa-check"></i> {!! __tr('Activado') !!}');
        }

        // Actualizar lista de funciones seleccionadas
        updateSelectedNativeFunctions();
    }

    /**
     * Actualizar la lista de funciones nativas seleccionadas
     */
    function updateSelectedNativeFunctions() {
        selectedNativeFunctions = [];
        $('.function-check:checked').each(function() {
            selectedNativeFunctions.push($(this).data('function'));
        });

        // Actualizar contador visual
        const count = selectedNativeFunctions.length;
        $('#selectedToolsCount').text(count);
    }

    /**
     * Obtener las funciones nativas seleccionadas
     */
    function getSelectedNativeFunctions() {
        return selectedNativeFunctions;
    }

    // Listener para cambios en checkboxes de funciones
    $(document).on('change', '.function-check', function() {
        updateSelectedNativeFunctions();
    });

    /**
     * Limpiar los campos de configuración del negocio
     * Permite al usuario empezar desde cero si no quiere usar los valores pre-cargados
     */
    function clearBusinessFields() {
        if (confirm('{{ __tr("¿Estás seguro de que quieres limpiar todos los campos de configuración del negocio?") }}')) {
            $('#businessDescription').val('');
            $('#businessHours').val('');
            $('#businessLocation').val('');
            $('#paymentMethods').val('');
            scheduleAutoSave();
        }
    }

    // ============================================
    // SISTEMA DE DRAFTS (AUTOSAVE)
    // ============================================
    // SISTEMA DE DRAFTS (AUTOSAVE)
    // ============================================

    /**
     * Guardar el progreso actual como draft en la base de datos
     */
    function saveDraftToAPI() {
        if (isRestoringDraft) return; // No guardar mientras estamos restaurando

        console.log('🔄 [DRAFT] Iniciando guardado de draft...');
        console.log('📊 [DRAFT] Estado actual de customTools:', customTools);
        console.log('📊 [DRAFT] Estado actual de generatedFlow:', generatedFlow);

        // 🔧 Limpiar bot_flow de generatedFlow si existe (ya no se usa)
        let cleanedGeneratedFlow = null;
        if (generatedFlow) {
            cleanedGeneratedFlow = { ...generatedFlow };
            delete cleanedGeneratedFlow.bot_flow;
            console.log('🧼 [DRAFT] generatedFlow limpiado (bot_flow eliminado)');
        }

        const draftData = {
            step: currentStep,
            timestamp: Date.now(),
            agentName: $('#agentName').val(),
            agentIndustryType: $('#agentIndustryType').val(),
            agentRoleType: $('input[name="role_type"]:checked').val(),
            // Configuración del negocio
            businessDescription: $('#businessDescription').val(),
            businessHours: $('#businessHours').val(),
            businessLocation: $('#businessLocation').val(),
            paymentMethods: $('#paymentMethods').val(),
            // 📝 Descripción del flujo (antes de generar)
            flowDescription: $('#flowDescription').val(),
            // Guardar estado de herramientas nativas - Solo las 4 operativas
            tools: {
                appointments: $('#tool_appointments').is(':checked'),
                products: $('#tool_products').is(':checked'),
                orders: $('#tool_orders').is(':checked'),
                customers: $('#tool_customers').is(':checked')
            },
            // Guardar fallback_config (herramientas específicas por módulo)
            fallback_config: {
                appointments: parseInt($('#fallback_appointments').val() || 0),
                products: parseInt($('#fallback_products').val() || 0),
                orders: parseInt($('#fallback_orders').val() || 0),
                customers: parseInt($('#fallback_customers').val() || 0)
            },
            // Guardar herramientas personalizadas
            customTools: customTools,
            // Guardar flujo generado si existe (limpio, sin bot_flow)
            generatedFlow: cleanedGeneratedFlow
        };

        console.log('📤 [DRAFT] Enviando datos al servidor:', {
            customToolsCount: customTools.length,
            hasGeneratedFlow: !!cleanedGeneratedFlow,
            hasPromptMejorado: !!(cleanedGeneratedFlow?.prompt_mejorado),
            currentStep: currentStep
        });

        $.ajax({
            url: '{{ route("vendor.ai-agents.draft.save") }}',
            method: 'POST',
            data: { draft: draftData },
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(response) {
                console.log('✅ [DRAFT] Draft guardado exitosamente:', response);
            },
            error: function(xhr) {
                console.error('❌ [DRAFT] Error al guardar draft:', xhr.responseJSON?.message || xhr.statusText);
            }
        });
    }

    /**
     * Obtener draft de la base de datos
     */
    function loadDraftFromAPI() {
        return $.ajax({
            url: '{{ route("vendor.ai-agents.draft.get") }}',
            method: 'GET',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });
    }



    /**
     * Mostrar selector cuando hay máltiples drafts
     */
    function showDraftSelector(drafts) {
        const options = drafts.map((draft, index) => {
            const hoursOld = (Date.now() - draft.timestamp) / (1000 * 60 * 60);
            const timeText = hoursOld < 1
                ? {!! json_encode(__tr('hace unos minutos')) !!}
                : hoursOld < 24
                    ? {!! json_encode(__tr('hace')) !!} + ' ' + Math.floor(hoursOld) + ' ' + {!! json_encode(__tr('horas')) !!}
                    : {!! json_encode(__tr('hace')) !!} + ' ' + Math.floor(hoursOld / 24) + ' ' + {!! json_encode(__tr('días')) !!};
            
            const stepName = ['', {!! json_encode(__tr('Datos Básicos')) !!}, {!! json_encode(__tr('Herramientas')) !!}, {!! json_encode(__tr('Flujo')) !!}, {!! json_encode(__tr('Generar')) !!}][draft.step] || {!! json_encode(__tr('Desconocido')) !!};
            
            return '<option value="' + index + '">' + (draft.agentName || {!! json_encode(__tr('Sin nombre')) !!}) + ' - ' + stepName + ' (' + timeText + ')</option>';
        }).join('');

        Swal.fire({
            title: {!! json_encode(__tr('¿Qué agente deseas continuar?')) !!},
            html: `<select id="draftSelector" class="form-control">${options}</select>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: {!! json_encode(__tr('Continuar')) !!},
            cancelButtonText: {!! json_encode(__tr('Empezar nuevo')) !!},
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            preConfirm: () => {
                return document.getElementById('draftSelector').value;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const selectedDraft = drafts[result.value];
                askRestoreDraft(selectedDraft);
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                // Eliminar todos los drafts y empezar de nuevo
                deleteAllDrafts();
            }
        });
    }

    /**
     * Preguntar si restaurar un draft específico
     */
    function askRestoreDraft(draft) {
        const hoursOld = (Date.now() - draft.timestamp) / (1000 * 60 * 60);
        const timeText = hoursOld < 1
            ? '{{ __tr("hace unos minutos") }}'
            : hoursOld < 24
                ? `{{ __tr("hace") }} ${Math.floor(hoursOld)} {{ __tr("horas") }}`
                : `{{ __tr("hace") }} ${Math.floor(hoursOld / 24)} {{ __tr("días") }}`;

        Swal.fire({
            title: {!! json_encode(__tr('¿Continuar creación?')) !!},
            html: '<strong>' + (draft.agentName || {!! json_encode(__tr('Agente sin nombre')) !!}) + '</strong><br>' + {!! json_encode(__tr('Guardado')) !!} + ' ' + timeText + '<br>' + {!! json_encode(__tr('Paso')) !!} + ': ' + (draft.step || 1),
            icon: 'question',
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: {!! json_encode(__tr('Sí, continuar')) !!},
            denyButtonText: {!! json_encode(__tr('Eliminar')) !!},
            cancelButtonText: {!! json_encode(__tr('Volver')) !!},
            confirmButtonColor: '#28a745',
            denyButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d'
        }).then((result) => {
            if (result.isConfirmed) {
                // Restaurar este draft
                restoreDraftFromData(draft);
            } else if (result.isDenied) {
                // Eliminar este draft específico
                deleteDraftById(draft.id);
            }
            // Si cancela, volver al selector si había múltiples
        });
    }

    /**
     * Eliminar draft específico por ID
     */
    function deleteDraftById(draftId) {
        $.ajax({
            url: `{{ url('vendor-console/ai-agents/draft') }}/${draftId}`,
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(response) {
                console.log('✅ Draft eliminado:', response);
                Swal.fire({!! json_encode(__tr('Eliminado')) !!}, {!! json_encode(__tr('El draft ha sido eliminado.')) !!}, 'success');
            },
            error: function(xhr) {
                console.error('❌ Error al eliminar draft:', xhr.responseJSON?.message || xhr.statusText);
            }
        });
    }

    /**
     * Eliminar todos los drafts
     */
    function deleteAllDrafts() {
        $.ajax({
            url: '{{ route("vendor.ai-agents.draft.delete") }}',
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(response) {
                console.log('✅ Todos los drafts eliminados:', response);
            },
            error: function(xhr) {
                console.error('❌ Error al eliminar drafts:', xhr.responseJSON?.message || xhr.statusText);
            }
        });
    }

    /**
     * Eliminar draft de la base de datos
     * Si hay un currentDraftId, elimina ese específico
     * Si no, elimina todos los drafts del vendor
     */
    function deleteDraftFromAPI() {
        const draftId = $('#currentDraftId').val();
        
        if (draftId) {
            // Eliminar draft específico
            console.log('🗑️ [DRAFT] Eliminando draft específico ID:', draftId);
            return $.ajax({
                url: `{{ url('vendor-console/ai-agents/draft') }}/${draftId}`,
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    console.log('✅ [DRAFT] Draft eliminado:', response);
                    $('#currentDraftId').val('');
                },
                error: function(xhr) {
                    console.error('❌ [DRAFT] Error al eliminar draft:', xhr.responseJSON?.message || xhr.statusText);
                }
            });
        } else {
            // Eliminar todos los drafts (compatibilidad hacia atrás)
            console.log('🗑️ [DRAFT] Eliminando todos los drafts');
            return $.ajax({
                url: '{{ route("vendor.ai-agents.draft.delete") }}',
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    console.log('✅ [DRAFT] Todos los drafts eliminados:', response);
                },
                error: function(xhr) {
                    console.error('❌ [DRAFT] Error al eliminar drafts:', xhr.responseJSON?.message || xhr.statusText);
                }
            });
        }
    }

    /**
     * Restaurar draft desde el objeto de datos
     */
    function restoreDraftFromData(draft) {
        if (!draft) return;

        isRestoringDraft = true;

        try {
            // Guardar ID del draft actual para poder eliminarlo después
            if (draft.id) {
                $('#currentDraftId').val(draft.id);
                console.log('📋 [DRAFT] Draft seleccionado ID:', draft.id);
            }

            // Restaurar campos básicos
            $('#agentName').val(draft.agentName || '');
            $('#agentIndustryType').val(draft.agentIndustryType || 'retail');

            // Restaurar configuración del negocio
            // Solo sobrescribir si el draft tiene un valor no vacío
            // Esto preserva los datos pre-cargados del vendor
            if (draft.businessDescription && draft.businessDescription.trim() !== '') {
                $('#businessDescription').val(draft.businessDescription);
            }
            if (draft.businessHours && draft.businessHours.trim() !== '') {
                $('#businessHours').val(draft.businessHours);
            }
            if (draft.businessLocation && draft.businessLocation.trim() !== '') {
                $('#businessLocation').val(draft.businessLocation);
            }
            if (draft.paymentMethods && draft.paymentMethods.trim() !== '') {
                $('#paymentMethods').val(draft.paymentMethods);
            }

            // 📝 Restaurar descripción del flujo
            if (draft.flowDescription) {
                $('#flowDescription').val(draft.flowDescription);
            }

            // Restaurar rol seleccionado
            if (draft.agentRoleType) {
                $(`input[name="role_type"][value="${draft.agentRoleType}"]`).prop('checked', true);
                // Disparar evento change para actualizar descripción
                $(`input[name="role_type"][value="${draft.agentRoleType}"]`).trigger('change');
            }

            // Restaurar herramientas nativas
            if (draft.tools) {
                Object.keys(draft.tools).forEach(toolId => {
                    const isChecked = draft.tools[toolId];
                    $(`#tool_${toolId}`).prop('checked', isChecked);
                    $(`#fallback_${toolId}`).val(isChecked ? 1 : 0);
                    // Actualizar visual
                    $(`#tool_${toolId}`).closest('.tool-card-native').toggleClass('active', isChecked);
                });

                // Restaurar fallback_config si existe (tiene las herramientas específicas por módulo)
                if (draft.fallback_config) {
                    Object.keys(draft.fallback_config).forEach(toolId => {
                        $(`#fallback_${toolId}`).val(draft.fallback_config[toolId]);
                    });
                }
            }

            // Restaurar herramientas personalizadas
            if (draft.customTools && Array.isArray(draft.customTools)) {
                draft.customTools.forEach(tool => {
                    if (!customTools.find(t => t.id === tool.id)) {
                        customTools.push(tool);
                        addToolCard(tool);
                    }
                });
            }

            // Restaurar flujo generado
            if (draft.generatedFlow) {
                generatedFlow = draft.generatedFlow;

                // Mostrar el prompt MEJORADO si existe
                if (generatedFlow.prompt_mejorado) {
                    $('#promptUsadoContainer code').text(generatedFlow.prompt_mejorado);
                }

                // Mostrar sugerencias si existen
                if (generatedFlow.sugerencias && generatedFlow.sugerencias.length > 0) {
                    const suggestionsHtml = generatedFlow.sugerencias.map(s => `<li>${s}</li>`).join('');
                    $('#suggestionsList').html(suggestionsHtml);
                    $('#suggestionsContainer').show();
                }

                $('#continueToGenerateBtn').prop('disabled', false);

                // Si estábamos en el paso 3, mostrar la visualización
                if (draft.step >= 3) {
                    $('#flowInputMode').hide();
                    $('#flowVisualizationMode').show();
                }
            }

            // Ir al paso donde se quedó
            if (draft.step) {
                goToStep(draft.step);
            }

            Swal.fire({
                icon: 'success',
                title: {!! json_encode(__tr('¡Progreso restaurado!')) !!},
                text: {!! json_encode(__tr('Continuando desde donde te quedaste.')) !!},
                timer: 2000,
                showConfirmButton: false
            });

        } catch (error) {
            console.error('Error al restaurar draft:', error);
        } finally {
            isRestoringDraft = false;
        }
    }

    /**
     * Programar autosave con debounce
     */
    function scheduleAutoSave() {
        if (draftAutoSaveTimer) {
            clearTimeout(draftAutoSaveTimer);
        }
        // Guardar 2 segundos después del último cambio
        draftAutoSaveTimer = setTimeout(saveDraftToAPI, 2000);
    }

    // ============================================
    // PASO 0: CONFIGURACIÓN DEL NEGOCIO
    // ============================================
    function saveBusinessConfigAndContinue() {
        const industryType = $('#vendorIndustryType').val();
        const businessDescription = $('#vendorBusinessDescription').val();

        // Validar campos requeridos
        if (!industryType) {
            Swal.fire({
                icon: 'warning',
                title: '{{ __tr("Campo Requerido") }}',
                text: '{{ __tr("Por favor selecciona el tipo de negocio.") }}',
            });
            return;
        }

        if (!businessDescription || businessDescription.length < 50) {
            Swal.fire({
                icon: 'warning',
                title: '{{ __tr("Descripción muy corta") }}',
                text: '{{ __tr("La descripción debe tener al menos 50 caracteres.") }}',
            });
            return;
        }

        // Preparar datos
        const formData = {
            _token: $('meta[name="csrf-token"]').attr('content'),
            industry_type: industryType,
            business_description: businessDescription,
            business_hours: $('#vendorBusinessHours').val(),
            business_location: $('#vendorBusinessLocation').val(),
            payment_methods: $('#vendorPaymentMethods').val(),
        };

        // Guardar
        $.ajax({
            url: '{{ route("vendor.settings.business.update") }}',
            method: 'POST',
            data: formData,
            beforeSend: function() {
                $('button[onclick="saveBusinessConfigAndContinue()"]').prop('disabled', true)
                    .html('<i class="fas fa-spinner fa-spin mr-2"></i>{{ __tr("Guardando...") }}');
            },
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: '{{ __tr("¡Configuración Guardada!") }}',
                    text: '{{ __tr("Los datos de tu negocio han sido guardados correctamente.") }}',
                    timer: 1500,
                    showConfirmButton: false
                }).then(function() {
                    // Ocultar PASO 0
                    $('#step0').hide();

                    // Actualizar stepper: quitar paso 0, activar paso 1
                    $('.stepper-item[data-step="0"]').remove();
                    $('.stepper-item[data-step="1"]').addClass('active');

                    // Mostrar PASO 1
                    $('#step1').show();

                    // Actualizar paso actual
                    currentStep = 1;

                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: '{{ __tr("Error") }}',
                    text: xhr.responseJSON?.message || '{{ __tr("No se pudo guardar la configuración.") }}',
                });
            },
            complete: function() {
                $('button[onclick="saveBusinessConfigAndContinue()"]').prop('disabled', false)
                    .html('<i class="fas fa-save mr-2"></i>{{ __tr("Guardar y Continuar") }} <i class="fas fa-arrow-right ml-2"></i>');
            }
        });
    }

    // Contador de caracteres para descripción del negocio (PASO 0)
    $(document).ready(function() {
        if ($('#vendorBusinessDescription').length) {
            updateBusinessDescCharCount();
            $('#vendorBusinessDescription').on('input', updateBusinessDescCharCount);
        }

        function updateBusinessDescCharCount() {
            const length = $('#vendorBusinessDescription').val().length;
            const $counter = $('#businessDescCharCount');
            const $progressBar = $('#requiredProgressBar');
            const $progressText = $('#requiredProgressText');

            $counter.text(length + '/50 {{ __tr("caracteres") }}')
                .toggleClass('text-success', length >= 50)
                .toggleClass('text-danger', length < 50);

            // Actualizar barra de progreso (solo industria y descripción)
            let progress = 0;
            if ($('#vendorIndustryType').val()) progress += 50;
            if (length >= 50) progress += 50;

            $progressBar.css('width', progress + '%')
                .text(progress + '%')
                .toggleClass('bg-success', progress === 100)
                .toggleClass('bg-warning', progress < 100);

            $progressText.text(progress + '%');
        }

        $('#vendorIndustryType').on('change', updateBusinessDescCharCount);
    });

    // ============================================
    // NAVEGACIÓN ENTRE PASOS
    // ============================================
    function goToStep(step) {
        // Validaciones
        if (currentStep === 1 && step > 1) {
            if (!$('#agentName').val().trim()) {
                Swal.fire({!! json_encode(__tr('Nombre requerido')) !!}, {!! json_encode(__tr('Por favor ingresa un nombre para tu asistente.')) !!}, 'warning');
                return;
            }
        }

        if (currentStep === 2 && step > 2) {
            updateAvailableToolsBadges();
        }

        if (currentStep === 3 && step > 3) {
            if (!generatedFlow) {
                Swal.fire({!! json_encode(__tr('Flujo requerido')) !!}, {!! json_encode(__tr('Por favor genera el flujo de conversación primero.')) !!}, 'warning');
                return;
            }
        }

        if (step === 4) {
            updateSummary();
        }

        // Guardar draft ANTES de cambiar de paso (pero no al volver atrás)
        if (step > currentStep && currentStep < 5) {
            saveDraftToAPI();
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

        // Herramientas nativas - Solo las 4 operativas
        if ($('#tool_appointments').is(':checked')) {
            badges.push('<span class="tool-badge native">📅 @citas</span>');
        }
        if ($('#tool_products').is(':checked')) {
            badges.push('<span class="tool-badge native">💵 @precios</span>');
        }
        if ($('#tool_orders').is(':checked')) {
            badges.push('<span class="tool-badge native">🛒 @pedidos</span>');
        }
        if ($('#tool_customers').is(':checked')) {
            badges.push('<span class="tool-badge native">👥 @clientes</span>');
        }
        
        // Herramientas personalizadas
        customTools.forEach(tool => {
            badges.push(`<span class="tool-badge custom">${tool.name}</span>`);
        });

        $('#availableToolsBadges').html(badges.join(' ') || '<small class="text-muted">' + {!! json_encode(__tr('No hay herramientas activadas')) !!} + '</small>');
    }

    function generateFlowWithAI() {
        const description = $('#flowDescription').val().trim();
        const agentName = $('#agentName').val().trim() || 'Nuevo Agente';
        
        if (!description || description.length < 20) {
            Swal.fire({!! json_encode(__tr('Descripción muy corta')) !!}, {!! json_encode(__tr('Por favor describe tu flujo con más detalle (mínimo 20 caracteres).')) !!}, 'warning');
            return;
        }

        // Recopilar herramientas disponibles
        const tools = [];
        // Herramientas nativas - Solo las 4 operativas
        if ($('#tool_appointments').is(':checked')) tools.push('citas');
        if ($('#tool_products').is(':checked')) tools.push('precios');
        if ($('#tool_orders').is(':checked')) tools.push('pedidos');
        if ($('#tool_customers').is(':checked')) tools.push('clientes');
        // Herramientas personalizadas
        customTools.forEach(t => tools.push(t.name));

        // Mostrar loading
        const btn = $('#generateFlowBtn');
        const originalText = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> ' + {!! json_encode(__tr('Generando...')) !!});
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
                industry_type: $('#agentIndustryType').val() || 'retail',
                agent_name: agentName
            },
            success: function(response) {
                btn.html(originalText);
                btn.prop('disabled', false);

                if (response.success) {
                    generatedFlow = response.data;

                    // Mostrar el prompt mejorado por DeepSeek
                    if (response.data.prompt_mejorado) {
                        $('#promptUsadoContainer code').text(response.data.prompt_mejorado);
                    }

                    // Mostrar sugerencias si existen
                    if (response.data.sugerencias && response.data.sugerencias.length > 0) {
                        const suggestionsHtml = response.data.sugerencias.map(s => `<li>${s}</li>`).join('');
                        $('#suggestionsList').html(suggestionsHtml);
                        $('#suggestionsContainer').show();
                    } else {
                        $('#suggestionsContainer').hide();
                    }

                    $('#flowInputMode').hide();
                    $('#flowVisualizationMode').show();
                    $('#continueToGenerateBtn').prop('disabled', false);

                    // Guardar en hidden field
                    $('#generatedFlowData').val(JSON.stringify(response.data));

                    // Autosave después de generar el flujo
                    saveDraftToAPI();
                } else {
                    Swal.fire({!! json_encode(__tr('Error')) !!}, response.message || {!! json_encode(__tr('No se pudo generar el flujo')) !!}, 'error');
                }
            },
            error: function(xhr) {
                btn.html(originalText);
                btn.prop('disabled', false);
                Swal.fire({!! json_encode(__tr('Error')) !!}, xhr.responseJSON?.message || {!! json_encode(__tr('Error al generar el flujo')) !!}, 'error');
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
            'sales': {!! json_encode(__tr('Ventas')) !!},
            'support': {!! json_encode(__tr('Soporte')) !!},
            'accountant': {!! json_encode(__tr('Contabilidad')) !!},
            'purchasing': {!! json_encode(__tr('Compras')) !!},
            'logistics': {!! json_encode(__tr('Logística')) !!},
            'general': {!! json_encode(__tr('General')) !!}
        };
        $('#summaryRole').text(roleLabels[roleType]);
        
        // Herramientas
        const toolsHtml = [];
        // Herramientas nativas - Solo las 4 operativas
        if ($('#tool_appointments').is(':checked')) {
            toolsHtml.push('<span class="tool-badge native">📅 ' + {!! json_encode(__tr('Agenda de Citas')) !!} + '</span>');
        }
        if ($('#tool_products').is(':checked')) {
            toolsHtml.push('<span class="tool-badge native">💵 ' + {!! json_encode(__tr('Precios y Stock')) !!} + '</span>');
        }
        if ($('#tool_orders').is(':checked')) {
            toolsHtml.push('<span class="tool-badge native">🛒 ' + {!! json_encode(__tr('Pedidos')) !!} + '</span>');
        }
        if ($('#tool_customers').is(':checked')) {
            toolsHtml.push('<span class="tool-badge native">👥 ' + {!! json_encode(__tr('Base de Clientes')) !!} + '</span>');
        }
        // Herramientas personalizadas
        customTools.forEach(tool => {
            toolsHtml.push(`<span class="tool-badge custom">${tool.display_name || tool.name}</span>`);
        });
        
        $('#summaryTools').html(toolsHtml.join(' ') || '<small class="text-muted">' + {!! json_encode(__tr('Sin herramientas')) !!} + '</small>');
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
            { pct: '20%', text: {!! json_encode(__tr('Analizando herramientas...')) !!} },
            { pct: '40%', text: {!! json_encode(__tr('Generando instrucciones con DeepSeek...')) !!} },
            { pct: '60%', text: {!! json_encode(__tr('Configurando flujo de conversación...')) !!} },
            { pct: '80%', text: {!! json_encode(__tr('Optimizando prompts...')) !!} },
            { pct: '100%', text: {!! json_encode(__tr('Finalizando...')) !!} }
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
        console.log('🔄 [AGENT] Iniciando guardado final del agente...');
        console.log('📊 [AGENT] customTools a guardar:', customTools);
        console.log('📊 [AGENT] generatedFlow:', generatedFlow);
        console.log('📊 [AGENT] selectedNativeFunctions:', selectedNativeFunctions);

        // 🔧 Limpiar bot_flow de generatedFlow si existe (ya no se usa)
        let cleanedGeneratedFlow = null;
        if (generatedFlow) {
            cleanedGeneratedFlow = { ...generatedFlow };
            delete cleanedGeneratedFlow.bot_flow;
            console.log('🧼 [AGENT] generatedFlow limpiado (bot_flow eliminado)');
        }

        // 🔧 Construir fallback_config desde las funciones seleccionadas
        const fallbackConfig = {
            appointments: 0,
            products: 0,
            orders: 0,
            customers: 0
        };

        // Mapeo de funciones a grupos
        const functionToGroup = {
            'agendar_turno': 'appointments',
            'cancelar_turno': 'appointments',
            'consultar_disponibilidad': 'appointments',
            'buscar_producto': 'products',
            'consultar_stock': 'products',
            'consultar_precio': 'products',
            'agregar_producto': 'products',
            'modificar_producto': 'products',
            'eliminar_producto': 'products',
            'importar_productos': 'products',
            'tomar_pedido': 'orders',
            'consultar_pedido': 'orders',
            'cancelar_pedido': 'orders',
            'registrar_cliente': 'customers',
            'consultar_cliente': 'customers',
            'actualizar_cliente': 'customers'
        };

        // Actualizar fallback_config según las funciones seleccionadas
        selectedNativeFunctions.forEach(functionKey => {
            const group = functionToGroup[key] || functionToGroup[functionKey];
            if (group && fallbackConfig[group] !== undefined) {
                fallbackConfig[group] = 1;
            }
        });

        // Preparar datos
        const formData = {
            name: $('#agentName').val(),
            industry_type: $('#agentIndustryType').val() || 'retail',
            role_type: $('input[name="role_type"]:checked').val() || 'general',
            // Configuración del negocio
            business_description: $('#businessDescription').val(),
            business_hours: $('#businessHours').val(),
            business_location: $('#businessLocation').val(),
            payment_methods: $('#paymentMethods').val(),
            // Enviar funciones nativas seleccionadas directamente
            enabled_tools: selectedNativeFunctions,
            fallback_config: fallbackConfig,
            flow_data: cleanedGeneratedFlow,
            custom_tools: customTools,
            is_active: 1
        };

        console.log('📤 [AGENT] Enviando datos al servidor:', {
            name: formData.name,
            customToolsCount: customTools.length,
            enabledToolsCount: selectedNativeFunctions.length,
            hasFlowData: !!cleanedGeneratedFlow,
            hasPromptMejorado: !!(cleanedGeneratedFlow?.prompt_mejorado)
        });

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
                console.log('✅ [AGENT] Respuesta del servidor:', response);
                if (response.success) {
                    console.log('✅ [AGENT] Agente guardado exitosamente. ID:', response.data.id);
                    $('#agentId').val(response.data.id);

                    // Eliminar draft al completar exitosamente el agente
                    deleteDraftFromAPI();

                    goToStep(5);
                } else {
                    console.error('❌ [AGENT] Error en respuesta:', response.message);
                    Swal.fire({!! json_encode(__tr('Error')) !!}, response.message, 'error');
                    resetGenerationView();
                }
            },
            error: function(xhr) {
                console.error('❌ [AGENT] Error AJAX:', xhr.responseJSON?.message || xhr.statusText);
                Swal.fire({!! json_encode(__tr('Error')) !!}, xhr.responseJSON?.message || {!! json_encode(__tr('Error al guardar')) !!}, 'error');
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
    // HERRAMIENTAS PERSONALIZADAS
    // ============================================
    function openToolTypeModal() {
        $('#toolTypeModal').modal('show');
    }

    function selectToolType(type) {
        $('#toolTypeModal').modal('hide');
        
        switch(type) {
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
            Swal.fire({!! json_encode(__tr('Campos requeridos')) !!}, {!! json_encode(__tr('Por favor completa todos los campos obligatorios.')) !!}, 'warning');
            return;
        }

        const tool = {
            id: 'custom_' + Date.now(),
            name: '@' + name,
            display_name: displayName,
            description: description,
            type: 'api',
            config: {
                endpoint: $('#apiEndpoint').val(),
                method: $('#apiMethod').val()
            }
        };

        customTools.push(tool);
        addToolCard(tool);
        $('#apiConfigModal').modal('hide');
        $('#apiConfigForm')[0].reset();

        // Autosave
        scheduleAutoSave();

        Swal.fire({!! json_encode(__tr('Éxito')) !!}, {!! json_encode(__tr('Herramienta agregada correctamente.')) !!}, 'success');
    }

    function saveSheetTool() {
        const name = $('#sheetToolId').val().trim();
        const displayName = $('#sheetToolName').val().trim();

        if (!name || !displayName) {
            Swal.fire('{{ __tr("Campos requeridos") }}', '{{ __tr("Por favor completa todos los campos obligatorios.") }}', 'warning');
            return;
        }

        const tool = {
            id: 'sheet_' + Date.now(),
            name: '@' + name,
            display_name: displayName,
            description: 'Google Sheets: ' + $('#sheetName').val(),
            type: 'google_sheets',
            config: {
                url: $('#sheetUrl').val(),
                sheet_name: $('#sheetName').val()
            }
        };

        customTools.push(tool);
        addToolCard(tool);
        $('#sheetsConfigModal').modal('hide');

        // Autosave
        scheduleAutoSave();

        Swal.fire('{{ __tr("Éxito") }}', '{{ __tr("Herramienta agregada correctamente.") }}', 'success');
    }

    function saveExcelTool() {
        const name = $('#excelToolId').val().trim();
        const displayName = $('#excelToolName').val().trim();
        const fileInput = $('#excelFile')[0];

        if (!name || !displayName || !fileInput.files.length) {
            Swal.fire({!! json_encode(__tr('Campos requeridos')) !!}, {!! json_encode(__tr('Por favor completa todos los campos y selecciona un archivo.')) !!}, 'warning');
            return;
        }

        // Simular carga de archivo
        const tool = {
            id: 'excel_' + Date.now(),
            name: '@' + name,
            display_name: displayName,
            description: 'Excel: ' + fileInput.files[0].name,
            type: 'excel',
            config: {
                file_name: fileInput.files[0].name
            }
        };

        customTools.push(tool);
        addToolCard(tool);
        $('#excelConfigModal').modal('hide');

        // Autosave
        scheduleAutoSave();

        Swal.fire({!! json_encode(__tr('Éxito')) !!}, {!! json_encode(__tr('Herramienta agregada correctamente. El archivo se procesará en segundo plano.')) !!}, 'success');
    }

    function selectIntegration(provider) {
        $('#integrationsCatalogModal').modal('hide');

        // Crear herramienta de integración
        const tool = {
            id: 'integration_' + Date.now(),
            name: '@' + provider,
            display_name: provider.charAt(0).toUpperCase() + provider.slice(1),
            description: 'Integración con ' + provider,
            type: 'integration',
            config: {
                provider: provider
            }
        };

        customTools.push(tool);
        addToolCard(tool);

        // Autosave
        scheduleAutoSave();
        Swal.fire({!! json_encode(__tr('Éxito')) !!}, {!! json_encode(__tr('Integración agregada. Configura los detalles en la sección de canales.')) !!}, 'success');
    }

    function addToolCard(tool) {
        const icons = {
            'api': 'fa-code',
            'google_sheets': 'fa-table',
            'excel': 'fa-file-excel',
            'integration': 'fa-plug'
        };
        
        const colors = {
            'api': 'primary',
            'google_sheets': 'success',
            'excel': 'success',
            'integration': 'warning'
        };
        
        const icon = icons[tool.type] || 'fa-cog';
        const color = colors[tool.type] || 'secondary';

        const cardHtml = `
            <div class="col-md-6 col-lg-4" id="tool-card-${tool.id}">
                <div class="card border-${color}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1">
                                    <i class="fas ${icon} text-${color}"></i>
                                    ${tool.display_name}
                                </h6>
                                <small class="text-muted">${tool.name}</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeTool('${tool.id}')">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('#toolsList').append(cardHtml);
    }

    function removeTool(toolId) {
        Swal.fire({
            title: {!! json_encode(__tr('¿Eliminar herramienta?')) !!},
            text: {!! json_encode(__tr('Esta acción no se puede deshacer.')) !!},
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: {!! json_encode(__tr('Sí, eliminar')) !!},
            cancelButtonText: {!! json_encode(__tr('Cancelar')) !!}
        }).then((result) => {
            if (result.isConfirmed) {
                $(`#tool-card-${toolId}`).remove();
                customTools = customTools.filter(t => t.id !== toolId);
            }
        });
    }

    // Inicialización - SOLO MODO CREACIÓN (con drafts)
    $(document).ready(function() {
        console.log('🔧 [CREACIÓN] Iniciando wizard de creación...');
        
        // Cargar estado inicial
        updateAvailableToolsBadges();
        
        // ============================================
        // Verificar si hay drafts para restaurar
        // ============================================
        loadDraftFromAPI().done(function(response) {
            if (response.success && response.data && response.data.length > 0) {
                const drafts = response.data;
                console.log('📦 [CREACIÓN] Drafts encontrados:', drafts.length);

                // Si hay más de un draft, mostrar selector
                if (drafts.length > 1) {
                    showDraftSelector(drafts);
                } else {
                    // Solo un draft, preguntar directamente
                    const draft = drafts[0];
                    askRestoreDraft(draft);
                }
            } else {
                console.log('ℹ️ [CREACIÓN] No hay drafts activos - Empezando desde cero');
                // Guardar inicialmente los datos del vendor si existen
                setTimeout(saveInitialVendorData, 500);
            }
        }).fail(function(xhr) {
            console.error('❌ [CREACIÓN] Error al verificar drafts:', xhr.responseJSON?.message || xhr.statusText);
        });

        // ============================================
        // AUTOSAVE - Detectar cambios en campos importantes
        // ============================================

        // Campos del paso 1
        $('#agentName').on('input', scheduleAutoSave);
        $('#agentIndustryType').on('change', scheduleAutoSave);
        $('input[name="role_type"]').on('change', function() {
            const selectedRole = $(this).val();
            loadRoleTools(selectedRole);
            scheduleAutoSave();
        });

        // Campos del negocio (Paso 1)
        $('#businessDescription').on('input', scheduleAutoSave);
        $('#businessHours').on('input', scheduleAutoSave);
        $('#businessLocation').on('input', scheduleAutoSave);
        $('#paymentMethods').on('input', scheduleAutoSave);

        // Checkboxes de herramientas nativas
        $('.native-tool-check').on('change', scheduleAutoSave);

        // 📝 Descripción del flujo (Paso 3)
        $('#flowDescription').on('input', scheduleAutoSave);

        // Eventos de custom tools
        $(document).on('click', '.remove-custom-tool', function() {
            const toolId = $(this).data('tool-id');
            customTools = customTools.filter(t => t.id !== toolId);
            $(this).closest('.custom-tool-card').remove();
            scheduleAutoSave();
        });
    });
</script>
@endpush
