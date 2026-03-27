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

                <!-- Progress Stepper -->
                <div class="stepper-wrapper">
                    <div class="stepper-item active" data-step="1">
                        <div class="step-counter">1</div>
                        <div class="step-name">{{ __tr('Datos Básicos') }}</div>
                    </div>
                    <div class="stepper-item" data-step="2">
                        <div class="step-counter">2</div>
                        <div class="step-name">{{ __tr('Base de Conocimiento') }}</div>
                    </div>
                    <div class="stepper-item" data-step="3">
                        <div class="step-counter">3</div>
                        <div class="step-name">{{ __tr('Herramientas') }}</div>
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

                    <!-- Paso 1:1 -->
                    <div id="step1" class="config-section">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h1 class="mb-0"><i class="fas fa-user"></i> {{ __tr('Datos Básicos') }}</h1>
                            </div>
                            <div class="card-body">
                                <p class="text-muted small mb-3">
                                    {{ __tr('Comencemos con la información básica de tu asistente.') }}
                                </p>

                                <div class="form-group">
                                    <label for="agentName">{{ __tr('Nombre del Asistente') }} *</label>
                                    <input type="text" id="agentName" class="form-control" required
                                        value="{{ $agent?->name }}" placeholder="{{ __tr('Ej: Farmacia San Martín') }}">
                                    <small
                                        class="form-text text-muted">{{ __tr('Este nombre verán tus clientes.') }}</small>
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

                                <button type="button" class="btn btn-primary btn-block" onclick="goToStep(2)">
                                    {{ __tr('Continuar') }} <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 2: Base de Conocimiento -->
                    <div id="step2" class="config-section" style="display:none;">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h1 class="mb-0"><i class="fas fa-brain"></i> {{ __tr('Base de Conocimiento') }}</h1>
                            </div>
                            <div class="card-body">
                                <p class="text-muted small mb-3">
                                    {{ __tr('Cuéntale a tu asistente sobre tu negocio para que pueda dar respuestas personalizadas.') }}
                                </p>

                                <div class="form-group">
                                    <label for="businessInfo">{{ __tr('Cuéntanos sobre tu negocio') }} *</label>
                                    <textarea id="businessInfo" class="form-control" rows="6" required
                                        placeholder="{{ __tr('Ej: Somos una farmacia con más de 20 años de experiencia...') }}">{{ $agent?->system_prompt }}</textarea>
                                    <small
                                        class="form-text text-muted">{{ __tr('Incluye: anos de experiencia, horarios de atencion, servicios principales, forma de pago, delivery, metodos de pago aceptados, politicas de devolucion, etc.') }}</small>
                                </div>

                                {{-- Custom Instructions Section --}}
                                <div class="form-group mt-4">
                                    <label for="custom_instructions_raw">
                                        <i class="fas fa-magic text-primary"></i> {{ __tr('Instrucciones Específicas (Opcional)') }}
                                    </label>
                                    <textarea id="custom_instructions_raw" class="form-control" rows="4"
                                        placeholder="{{ __tr('Ejemplo: Cuando pidan arroz, ofrezca dos marcas diferentes y luego pregunte si quiere envío a domicilio...') }}">{{ $agent?->custom_instructions_raw }}</textarea>
                                    <small class="form-text text-muted">
                                        {{ __tr('Describe en tus propias palabras qué quieres que haga tu agente. La IA optimizará tu texto para mejor rendimiento.') }}
                                    </small>
                                    <div class="mt-2">
                                        <button type="button" id="optimize_instructions_btn" class="btn btn-outline-primary btn-sm"
                                            data-agent-id="{{ $agent?->id }}">
                                            <i class="fas fa-wand-magic-sparkles"></i> {{ __tr('✨ Optimizar con IA') }}
                                        </button>
                                    </div>
                                </div>

                                {{-- Hidden field for optimized instructions --}}
                                <input type="hidden" id="custom_instructions_optimized" name="custom_instructions_optimized" value="{{ $agent?->custom_instructions_optimized }}">

                                <div class="row">
                                    <div class="col-md-6">
                                        <button type="button" class="btn btn-outline-secondary btn-block"
                                            onclick="goToStep(1)">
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

                    <!-- Paso 3: Herramientas -->
                    <div id="step3" class="config-section" style="display:none;">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h1 class="mb-0"><i class="fas fa-tools"></i>
                                    {{ __tr('Agregale superpoderes a tu Agente') }}</h1>
                            </div>
                            <div class="card-body">
                                <p class="text-muted small mb-4">
                                    {{ __tr('Agrega las herramientas que tu asistente podrá usar para consultar información en tiempo real, por Ejmplo, lista de precio, stock de productos, etc.') }}
                                </p>

                                <!-- Contenedor de herramientas agregadas -->
                                <div id="toolsList" class="row g-3 mb-4">
                                    <!-- Las herramientas se agregarán aquí dinámicamente -->
                                </div>

                                <!-- Botón grande para agregar herramientas -->
                                <div class="text-center">
                                    <button type="button" class="btn btn-outline-primary btn-lg rounded-circle p-4"
                                        onclick="openToolTypeModal()" style="width: 80px; height: 80px;">
                                        <i class="fas fa-plus fa-2x"></i>
                                    </button>
                                    <p class="text-muted mt-2 small">{{ __tr('Agregar Herramienta') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <button type="button" class="btn btn-outline-secondary btn-block" onclick="goToStep(2)">
                                    <i class="fas fa-arrow-left"></i> {{ __tr('Volver') }}
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button type="button" class="btn btn-primary btn-block" onclick="goToStep(4)">
                                    {{ __tr('Continuar') }} <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 4: Generar Agente (Resumen) -->
                    <div id="step4" class="config-section" style="display:none;">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-check-circle"></i> {{ __tr('Resumen de Configuración') }}
                                </h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted small mb-4">
                                    {{ __tr('Revisa la configuración de tu asistente antes de generarlo.') }}
                                </p>

                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="font-weight-bold">{{ __tr('Nombre del Asistente') }}</h6>
                                        <p id="summaryName" class="text-muted">-</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="font-weight-bold">{{ __tr('Tipo de Industria') }}</h6>
                                        <p id="summaryIndustry" class="text-muted">-</p>
                                    </div>
                                </div>

                                <hr>

                                <h6 class="font-weight-bold mb-3">{{ __tr('Herramientas Configuradas') }}</h6>
                                <div id="summaryTools">
                                    <!-- Se llena dinámicamente -->
                                </div>

                                <hr>

                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i>
                                    {{ __tr('Al hacer clic en "Generar Agente", tu asistente quedará activo y listo para atender a tus clientes.') }}
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <button type="button" class="btn btn-outline-secondary btn-block"
                                            onclick="goToStep(3)">
                                            <i class="fas fa-arrow-left"></i> {{ __tr('Volver') }}
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <button type="button" class="btn btn-success btn-block"
                                            onclick="saveConfiguration()">
                                            <i class="fas fa-magic"></i> {{ __tr('Generar Agente') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 5: Probar Agente (Éxito) -->
                    <div id="step5" class="config-section" style="display:none;">
                        <div class="card mb-4 text-center">
                            <div class="card-body py-5">
                                <div class="mb-4">
                                    <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
                                </div>
                                <h3 class="mb-3">{{ __tr('¡Agente Creado Exitosamente!') }}</h3>
                                <p class="text-muted mb-4">
                                    {{ __tr('Tu asistente ya está activo y listo para atender a tus clientes.') }}
                                </p>

                                <div class="row justify-content-center">
                                    <div class="col-md-5">
                                        <a href="{{ route('vendor.agent.test') }}"
                                            class="btn btn-primary btn-block mb-3">
                                            <i class="fas fa-vr-cardboard"></i> {{ __tr('Probar Agente') }}
                                        </a>
                                        <a href="{{ route('vendor.ai-agent.setup') }}"
                                            class="btn btn-outline-secondary btn-block">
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
    <!-- MODALES - Deben estar dentro de section('content') -->
    <!-- ============================================ -->

    <!-- Modal: Selección de Tipo de Herramienta -->
    <div class="modal fade" id="toolTypeModal" tabindex="-1" data-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle text-primary"></i>
                        {{ __tr('¿Qué tipo de herramienta deseas agregar?') }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <!-- API Personalizada -->
                        <div class="col-6">
                            <div class="card h-100 tool-type-card" onclick="selectToolType('api')"
                                style="cursor: pointer; transition: all 0.3s;">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-code fa-3x text-primary"></i>
                                    </div>
                                    <h5 class="card-title">{{ __tr('API Personalizada') }}</h5>
                                    <p class="card-text text-muted small">
                                        {{ __tr('Conecta cualquier API REST externa definiendo endpoint, método y parámetros.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <!-- Google Sheets -->
                        <div class="col-6">
                            <div class="card h-100 tool-type-card" onclick="selectToolType('sheets')"
                                style="cursor: pointer; transition: all 0.3s;">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-table fa-3x text-success"></i>
                                    </div>
                                    <h5 class="card-title">{{ __tr('Google Sheets') }}</h5>
                                    <p class="card-text text-muted small">
                                        {{ __tr('Consulta hojas de cálculo de Google Sheets en tiempo real.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <!-- Excel Local -->
                        <div class="col-6">
                            <div class="card h-100 tool-type-card" onclick="selectToolType('excel')"
                                style="cursor: pointer; transition: all 0.3s;">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-file-excel fa-3x text-success"></i>
                                    </div>
                                    <h5 class="card-title">{{ __tr('Excel Local') }}</h5>
                                    <p class="card-text text-muted small">
                                        {{ __tr('Sube archivos Excel con estructura de base de datos.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <!-- Integraciones -->
                        <div class="col-6">
                            <div class="card h-100 tool-type-card" onclick="selectToolType('integrations')"
                                style="cursor: pointer; transition: all 0.3s;">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-store fa-3x text-warning"></i>
                                    </div>
                                    <h5 class="card-title">{{ __tr('Integraciones') }}</h5>
                                    <p class="card-text text-muted small">
                                        {{ __tr('Conecta con plataformas como TiendaNube, Shopify, WooCommerce, etc.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Configuración de API Personalizada -->
    <div class="modal fade" id="apiConfigModal" tabindex="-1" data-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-code text-primary"></i>
                        {{ __tr('Configurar API Personalizada') }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="apiConfigForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="apiToolName">{{ __tr('Nombre de la herramienta') }} *</label>
                                    <input type="text" class="form-control" id="apiToolName" required
                                        placeholder="{{ __tr('Ej: Consultar Stock de Proveedores') }}">
                                    <small
                                        class="form-text text-muted">{{ __tr('Nombre descriptivo para identificar la herramienta') }}</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="apiToolId">{{ __tr('ID de la herramienta') }} *</label>
                                    <input type="text" class="form-control" id="apiToolId" required
                                        placeholder="{{ __tr('Ej: consultar_stock_proveedores') }}">
                                    <small
                                        class="form-text text-muted">{{ __tr('Sin espacios, en minúsculas y guiones bajos') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="apiToolDescription">{{ __tr('Descripción (para la IA)') }} *</label>
                            <textarea class="form-control" id="apiToolDescription" rows="2" required
                                placeholder="{{ __tr('Describe qué hace esta herramienta y qué datos devuelve...') }}"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="apiEndpoint">{{ __tr('URL del Endpoint') }} *</label>
                                    <input type="text" class="form-control" id="apiEndpoint" required
                                        placeholder="https://api.misistema.com/consultar/{parametro}">
                                    <small
                                        class="form-text text-muted">{{ __tr('Usa {parametro} para variables dinámicas en la URL') }}</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="apiMethod">{{ __tr('Método HTTP') }}</label>
                                    <select class="form-control" id="apiMethod">
                                        <option value="GET">GET (Consultar)</option>
                                        <option value="POST">POST (Crear)</option>
                                        <option value="PUT">PUT (Actualizar)</option>
                                        <option value="DELETE">DELETE (Eliminar)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __tr('Tipo de Autenticación') }}</label>
                                    <select class="form-control" id="apiAuthType" onchange="toggleApiAuthFields()">
                                        <option value="none">{{ __tr('Ninguna') }}</option>
                                        <option value="bearer">{{ __tr('Bearer Token') }}</option>
                                        <option value="basic">{{ __tr('Basic Auth') }}</option>
                                        <option value="api_key">{{ __tr('API Key en Header') }}</option>
                                    </select>
                                </div>
                            </div>

                        </div>

                        <div id="apiAuthFields" style="display:none;">
                            <div class="form-group">
                                <label>{{ __tr('Token/API Key') }}</label>
                                <input type="text" class="form-control" id="apiAuthToken"
                                    placeholder="{{ __tr('Tu token de autenticación') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Parámetros de la API') }}</label>
                            <div id="apiParametersList"></div>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addApiParameter()">
                                <i class="fas fa-plus"></i> {{ __tr('Agregar Parámetro') }}
                            </button>
                        </div>
                        <div class="form-group">
                            <label>{{ __tr('Mapeo de Respuesta (opcional)') }}</label>
                            <small
                                class="form-text text-muted">{{ __tr('Mapea los campos de la respuesta a nombres estándar') }}</small>
                            <div id="apiMappingList" class="mt-2"></div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addApiMappingField()">
                                <i class="fas fa-plus"></i> {{ __tr('Agregar Mapeo') }}
                            </button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                        data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                    <button type="button" class="btn btn-info" onclick="testApiConnection()">
                        <i class="fas fa-plug"></i> {{ __tr('Probar Conexión') }}
                    </button>
                    <button type="button" class="btn btn-primary" onclick="saveApiTool()">
                        <i class="fas fa-save"></i> {{ __tr('Guardar Herramienta') }}
                    </button>
                </div>
                <!-- Resultado de prueba de conexión -->
                <div id="testConnectionResult" class="px-4 pb-3" style="display:none;">
                    <div class="alert" id="testConnectionAlert"></div>
                    <pre id="testConnectionResponse" class="bg-light p-3 rounded" style="max-height: 200px; overflow-y: auto; font-size: 12px;"></pre>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Configuración de Google Sheets -->
    <div class="modal fade" id="sheetsConfigModal" tabindex="-1" data-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fab fa-google text-success"></i>
                        {{ __tr('Configurar Google Sheets') }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <!-- Paso 1: Credenciales -->
                    <div id="sheetsCredentialsConfig">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            {{ __tr('Estas credenciales se reutilizarán para todas las herramientas de Google Sheets.') }}
                        </div>
                        <div class="form-group">
                            <label for="gsServiceEmail">{{ __tr('Email de Servicio') }}</label>
                            <input type="email" class="form-control" id="gsServiceEmail"
                                placeholder="{{ __tr('cuenta-de-servicio@proyecto.iam.gserviceaccount.com') }}">
                            <small
                                class="form-text text-muted">{{ __tr('El email de tu cuenta de servicio de Google Cloud') }}</small>
                        </div>
                        <div class="form-group">
                            <label for="gsCredentials">{{ __tr('Clave Privada (JSON)') }}</label>
                            <textarea class="form-control" id="gsCredentials" rows="3"
                                placeholder="{{ __tr('Pega aquí el contenido del archivo JSON de la clave privada') }}"></textarea>
                        </div>
                        <button type="button" class="btn btn-primary" onclick="saveSheetsCredentials()">
                            {{ __tr('Guardar Credenciales') }}
                        </button>
                    </div>

                    <!-- Paso 2: Configurar hoja específica -->
                    <div id="sheetsToolConfig" style="display:none;">
                        <div class="form-group">
                            <label for="sheetToolId">{{ __tr('ID de la herramienta') }} *</label>
                            <input type="text" class="form-control" id="sheetToolId" required
                                placeholder="{{ __tr('Ej: consultar_precios') }}">
                        </div>
                        <div class="form-group">
                            <label for="sheetToolName">{{ __tr('Nombre de la herramienta') }} *</label>
                            <input type="text" class="form-control" id="sheetToolName" required
                                placeholder="{{ __tr('Ej: Consultar Lista de Precios') }}">
                        </div>
                        <div class="form-group">
                            <label for="sheetUrl">{{ __tr('URL de la Hoja de Cálculo') }} *</label>
                            <input type="url" class="form-control" id="sheetUrl" required
                                placeholder="https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/edit">
                            <small class="form-text text-muted">{{ __tr('Copia la URL desde tu navegador') }}</small>
                        </div>
                        <div class="form-group">
                            <label for="sheetName">{{ __tr('Nombre de la Hoja') }} *</label>
                            <input type="text" class="form-control" id="sheetName" required
                                placeholder="{{ __tr('Ej: Hoja 1') }}">
                        </div>
                        <div class="form-group">
                            <label for="sheetSearchColumn">{{ __tr('Columna de búsqueda') }} *</label>
                            <input type="text" class="form-control" id="sheetSearchColumn" required
                                placeholder="{{ __tr('Ej: A (para la primera columna)') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                        data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                    <button type="button" class="btn btn-primary" id="saveSheetToolBtn" onclick="saveSheetTool()"
                        style="display:none;">
                        <i class="fas fa-save"></i> {{ __tr('Guardar Herramienta') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Configuración de Excel Local -->
    <div class="modal fade" id="excelConfigModal" tabindex="-1" data-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-file-excel text-success"></i>
                        {{ __tr('Configurar Excel Local') }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="excelToolName">{{ __tr('Nombre de la herramienta') }} *</label>
                        <input type="text" class="form-control" id="excelToolName" required
                            placeholder="{{ __tr('Ej: Consultar Productos') }}">
                    </div>
                    <div class="form-group">
                        <label for="excelToolId">{{ __tr('ID de la herramienta') }} *</label>
                        <input type="text" class="form-control" id="excelToolId" required
                            placeholder="{{ __tr('Ej: consultar_productos') }}">
                    </div>
                    <div class="form-group">
                        <label for="excelFile">{{ __tr('Archivo Excel') }} *</label>
                        <input type="file" class="form-control" id="excelFile" accept=".xlsx,.xls" required>
                        <small
                            class="form-text text-muted">{{ __tr('El archivo se procesará y guardará como JSON para consultas rápidas') }}</small>
                    </div>
                    <div class="form-group">
                        <label for="excelSearchColumn">{{ __tr('Columna de búsqueda principal') }} *</label>
                        <input type="text" class="form-control" id="excelSearchColumn" required
                            placeholder="{{ __tr('Ej: A, B, C o nombre de columna') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                        data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                    <button type="button" class="btn btn-primary" onclick="saveExcelTool()">
                        <i class="fas fa-upload"></i> {{ __tr('Subir y Crear Herramienta') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Catálogo de Integraciones -->
    <div class="modal fade" id="integrationsCatalogModal" tabindex="-1" data-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-store text-warning"></i>
                        {{ __tr('Integraciones Disponibles') }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <input type="text" class="form-control" id="integrationSearch"
                            placeholder="{{ __tr('Buscar integraciones...') }}">
                    </div>
                    <div id="integrationsList" class="row g-3">
                        <!-- Las integraciones se cargarán dinámicamente -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Configuración de Integración Específica -->
    <div class="modal fade" id="integrationConfigModal" tabindex="-1" data-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plug"></i>
                        <span id="integrationConfigTitle">{{ __tr('Configurar Integración') }}</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="integrationConfigForm">
                        <!-- El formulario se genera dinámicamente según el proveedor -->
                    </div>
                    <div id="integrationToolsPreview" class="mt-4" style="display:none;">
                        <h6>{{ __tr('Herramientas que se crearán automáticamente:') }}</h6>
                        <ul id="integrationToolsList" class="list-unstyled"></ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                        data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                    <button type="button" class="btn btn-primary" onclick="saveIntegration()">
                        <i class="fas fa-save"></i> {{ __tr('Conectar y Crear Herramientas') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('js')
    <script>
        // Include all the tool configuration logic from the original modal
        var toolConnections = {};
        var selectedBotType = '{{ $industryType ?? 'pharmacy' }}';

        // Industry tools configuration
        var industryToolsConfig = {
            pharmacy: [
                {
                    id: 'productos',
                    name: 'Consulta de Productos',
                    description: 'Permite consultar stock, precios y buscar medicamentos.',
                    operation_type: 'read',
                    icon: '📦',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_productos', label: 'API de Productos (URL)', placeholder: 'https://api.tusistema.com/productos', type: 'url' }]
                },
                {
                    id: 'obra_social',
                    name: 'Consulta de Obra Social',
                    description: 'Verifica cobertura y beneficios de obras sociales.',
                    operation_type: 'read',
                    icon: '🏥',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_obra_social', label: 'API de Obra Social (URL)', placeholder: 'https://api.tusistema.com/obra-social', type: 'url' }]
                },
                {
                    id: 'sintomas',
                    name: 'Búsqueda por Síntoma',
                    description: 'Busca medicamentos según síntomas del paciente.',
                    operation_type: 'read',
                    icon: '💊',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_sintomas', label: 'API de Búsqueda (URL)', placeholder: 'https://api.tusistema.com/buscar-sintomas', type: 'url' }]
                }
            ],
            clinic: [
                {
                    id: 'turnos',
                    name: 'Gestión de Turnos',
                    description: 'Permite agendar, cancelar y consultar turnos.',
                    operation_type: 'both',
                    icon: '📅',
                    supported_data_sources: ['external_api', 'google_sheets'],
                    fields: [{ name: 'api_turnos', label: 'API de Turnos (URL)', placeholder: 'https://api.tusistema.com/turnos', type: 'url' }]
                },
                {
                    id: 'turnos_read',
                    name: 'Consulta de Turnos',
                    description: 'Solo consulta disponibilidad de turnos.',
                    operation_type: 'read',
                    icon: '🔍',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_turnos', label: 'API de Turnos (URL)', placeholder: 'https://api.tusistema.com/turnos', type: 'url' }]
                },
                {
                    id: 'especialistas',
                    name: 'Buscador de Especialistas',
                    description: 'Busca medicos por especialidad y disponibilidad.',
                    operation_type: 'read',
                    icon: '🩺',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_especialistas', label: 'API de Especialistas (URL)', placeholder: 'https://api.tusistema.com/especialistas', type: 'url' }]
                },
                {
                    id: 'disponibilidad',
                    name: 'Consulta de Disponibilidad',
                    description: 'Consulta horarios disponibles para agendar.',
                    operation_type: 'read',
                    icon: '🕐',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_disponibilidad', label: 'API de Disponibilidad (URL)', placeholder: 'https://api.tusistema.com/disponibilidad', type: 'url' }]
                }
            ],
            retail: [
                {
                    id: 'productos',
                    name: 'Consulta de Productos',
                    description: 'Permite consultar stock, precios y buscar productos.',
                    operation_type: 'read',
                    icon: '📦',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_productos', label: 'API de Productos (URL)', placeholder: 'https://api.tusistema.com/productos', type: 'url' }]
                },
                {
                    id: 'categorias',
                    name: 'Búsqueda por Categoría',
                    description: 'Busca productos por categoría.',
                    operation_type: 'read',
                    icon: '🔍',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_categorias', label: 'API de Categorías (URL)', placeholder: 'https://api.tusistema.com/categorias', type: 'url' }]
                },
                {
                    id: 'promociones',
                    name: 'Promociones y Ofertas',
                    description: 'Consulta promociones vigentes.',
                    operation_type: 'read',
                    icon: '🏷',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_promociones', label: 'API de Promociones (URL)', placeholder: 'https://api.tusistema.com/promociones', type: 'url' }]
                }
            ],
            restaurant: [
                {
                    id: 'menu',
                    name: 'Carta de Menú',
                    description: 'Muestra el menú completo con precios.',
                    operation_type: 'read',
                    icon: '🍜',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_menu', label: 'API de Menú (URL)', placeholder: 'https://api.tusistema.com/menu', type: 'url' }]
                },
                {
                    id: 'reservas',
                    name: 'Gestión de Reservas',
                    description: 'Permite hacer y consultar reservas.',
                    operation_type: 'both',
                    icon: '📅',
                    supported_data_sources: ['external_api', 'google_sheets'],
                    fields: [{ name: 'api_reservas', label: 'API de Reservas (URL)', placeholder: 'https://api.tusistema.com/reservas', type: 'url' }]
                },
                {
                    id: 'reservas_read',
                    name: 'Consulta de Reservas',
                    description: 'Solo consulta disponibilidad, sin reservar.',
                    operation_type: 'read',
                    icon: '🔍',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_reservas', label: 'API de Reservas (URL)', placeholder: 'https://api.tusistema.com/reservas', type: 'url' }]
                },
                {
                    id: 'mesas',
                    name: 'Disponibilidad de Mesas',
                    description: 'Consulta mesas disponibles por horario.',
                    operation_type: 'read',
                    icon: '🪑',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_mesas', label: 'API de Mesas (URL)', placeholder: 'https://api.tusistema.com/mesas', type: 'url' }]
                }
            ],
            logistics: [
                {
                    id: 'rastrear_envio',
                    name: 'Rastrear Envío',
                    description: 'Rastrea el estado de un envío.',
                    operation_type: 'read',
                    icon: '🚚',
                    supported_data_sources: ['external_api'],
                    fields: [{ name: 'api_rastreo', label: 'API de Rastreo (URL)', placeholder: 'https://api.tusistema.com/rastreo', type: 'url' }]
                },
                {
                    id: 'consultar_estados',
                    name: 'Consultar Estados',
                    description: 'Consulta estados de envío.',
                    operation_type: 'read',
                    icon: '📋',
                    supported_data_sources: ['external_api'],
                    fields: [{ name: 'api_estados', label: 'API de Estados (URL)', placeholder: 'https://api.tusistema.com/estados', type: 'url' }]
                },
                {
                    id: 'calcular_envio',
                    name: 'Calcular Envío',
                    description: 'Calcula costo de envío.',
                    operation_type: 'read',
                    icon: '💰',
                    supported_data_sources: ['external_api'],
                    fields: [{ name: 'api_calcular', label: 'API de Cálculo (URL)', placeholder: 'https://api.tusistema.com/calcular', type: 'url' }]
                }
            ],
            services: [
                {
                    id: 'citas',
                    name: 'Agenda de Citas',
                    description: 'Permite agendar y consultar citas.',
                    operation_type: 'both',
                    icon: '📅',
                    supported_data_sources: ['external_api', 'google_sheets'],
                    fields: [{ name: 'api_citas', label: 'API de Citas (URL)', placeholder: 'https://api.tusistema.com/citas', type: 'url' }]
                },
                {
                    id: 'citas_read',
                    name: 'Consulta de Citas',
                    description: 'Solo consulta disponibilidad, sin agendar.',
                    operation_type: 'read',
                    icon: '🔍',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_citas', label: 'API de Citas (URL)', placeholder: 'https://api.tusistema.com/citas', type: 'url' }]
                },
                {
                    id: 'servicios',
                    name: 'Catálogo de Servicios',
                    description: 'Muestra los servicios disponibles.',
                    operation_type: 'read',
                    icon: '📋',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_servicios', label: 'API de Servicios (URL)', placeholder: 'https://api.tusistema.com/servicios', type: 'url' }]
                },
                {
                    id: 'disponibilidad',
                    name: 'Consulta de Disponibilidad',
                    description: 'Consulta horarios disponibles.',
                    operation_type: 'read',
                    icon: '🕐',
                    supported_data_sources: ['external_api', 'google_sheets', 'excel_local'],
                    fields: [{ name: 'api_disponibilidad', label: 'API de Disponibilidad (URL)', placeholder: 'https://api.tusistema.com/disponibilidad', type: 'url' }]
                }
            ],
            custom: []
        };

        var aiAgentRoutes = {
            store: "{{ route('vendor.ai-agents.store') }}",
            update: "{{ route('vendor.ai-agents.update', ['id' => '__ID__']) }}",
            show: "{{ route('vendor.ai-agents.show', ['id' => '__ID__']) }}",
            tools: "{{ route('vendor.ai-agents.tools', ['industryType' => '__TYPE__']) }}",
            testConnection: "{{ route('vendor.ai-agents.test-connection') }}",
            detectSheets: "{{ route('vendor.ai-agents.detect-sheets') }}",
            testGsAccess: "{{ route('vendor.ai-agents.test-gs-access') }}",
            excelUpload: "{{ route('vendor.ai-agents.excel.upload') }}",
            excelList: "{{ route('vendor.ai-agents.excel.list') }}",
            excelShow: "{{ route('vendor.ai-agents.excel.show', ['uid' => '__UID__']) }}",
            draftSave: "{{ route('vendor.ai-agents.draft.save') }}",
            draftGet: "{{ route('vendor.ai-agents.draft.get') }}",
            draftDelete: "{{ route('vendor.ai-agents.draft.delete') }}",
        };

        let currentStep = 1;
        let loadedTools = false;

        // Industry type labels
        const industryLabels = {
            'pharmacy': '{{ __tr("Farmacia") }}',
            'clinic': '{{ __tr("Clínica / Consultorio") }}',
            'retail': '{{ __tr("Tienda / Retail") }}',
            'restaurant': '{{ __tr("Restaurante") }}',
            'logistics': '{{ __tr("Logística") }}',
            'services': '{{ __tr("Servicios") }}',
            'custom': '{{ __tr("Personalizado") }}'
        };

        // Actualizar el stepper visualmente
        function updateStepper(step) {
            $('.stepper-item').each(function () {
                const stepNum = $(this).data('step');
                $(this).removeClass('active completed');

                if (stepNum < step) {
                    $(this).addClass('completed');
                } else if (stepNum === step) {
                    $(this).addClass('active');
                }
            });
        }

        // Navegar entre pasos
        function goToStep(step) {
           
            // Validar paso 1 antes de continuar
            if (currentStep === 1 && step > 1) {
                const agentName = $('#agentName').val().trim();
                if (!agentName) {
                    Swal.fire({
                        icon: 'warning',
                        title: @json(__tr('Nombre requerido')),
                        text: @json(__tr('Por favor ingresa un nombre para tu asistente.')),
                        confirmButtonColor: '#3085d6'
                    });
                    return;
                }
            }

            // Validar paso 2 antes de continuar
            if (currentStep === 2 && step > 2) {
                const businessInfo = $('#businessInfo').val().trim();
                if (!businessInfo) {
                    Swal.fire({
                        icon: 'warning',
                        title: @json(__tr('Descripción requerida')),
                        text: @json(__tr('Por favor cuentanos sobre tu negocio.')),
                        confirmButtonColor: '#3085d6'
                    });
                    return;
                }
            }

            // Guardar draft antes de cambiar de paso
            saveDraft(function () {
                showStep(step);
            });
        }

        function showStep(step) {
            currentStep = step;
            $('.config-section').hide();
            $('#step' + step).show();

            // Actualizar stepper
            updateStepper(step);

            // Cargar herramientas al llegar al paso 3
            if (step === 3 && !loadedTools) {
                loadToolsForIndustryFromConfig();
                loadedTools = true;
            }

            // Actualizar resumen al llegar al paso 4
            if (step === 4) {
                updateSummary();
            }

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function updateSummary() {
            const name = $('#agentName').val() || '-';
            const industryType = $('#agentIndustryType').val() || 'pharmacy';
            const tools = industryToolsConfig[industryType] || [];

            $('#summaryName').text(name);
            $('#summaryIndustry').text(industryLabels[industryType] || industryType);

            // Generar lista de herramientas
            let toolsHtml = '<div class="row">';
            let configuredTools = 0;

            // Herramientas del sistema configuradas
            tools.forEach(function (tool) {
                const dataSource = $('input[name="datasource-' + tool.id + '"]:checked').val();

                // Solo mostrar si está configurada
                if (dataSource) {
                    configuredTools++;
                    let dataSourceLabel = '';
                    let dataSourceClass = '';

                    if (dataSource === 'api') {
                        dataSourceLabel = '<i class="fas fa-server"></i> API Externa';
                        dataSourceClass = 'text-primary';
                    } else if (dataSource === 'gs') {
                        dataSourceLabel = '<i class="fab fa-google"></i> Google Sheets';
                        dataSourceClass = 'text-success';
                    } else if (dataSource === 'excel') {
                        dataSourceLabel = '<i class="fas fa-file-excel"></i> Excel Local';
                        dataSourceClass = 'text-secondary';
                    }

                    toolsHtml += `
                                                                                <div class="col-md-6 mb-3">
                                                                                    <div class="card">
                                                                                        <div class="card-body py-2">
                                                                                            <div class="d-flex align-items-center">
                                                                                                <span class="mr-2" style="font-size: 1.5rem;">${tool.icon}</span>
                                                                                                <div>
                                                                                                    <h6 class="mb-0 small font-weight-bold">${tool.name}</h6>
                                                                                                    <small class="${dataSourceClass}">${dataSourceLabel}</small>
                                                                                                </div>
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            `;
                }
            });

            // Herramientas personalizadas (customTools)
            if (customTools && customTools.length > 0) {
                customTools.forEach(function (tool) {
                    configuredTools++;
                    let icon = 'fa-code';
                    let iconClass = 'text-primary';
                    let dataSourceLabel = '';

                    if (tool.tool_type === 'google_sheets') {
                        icon = 'fa-table';
                        iconClass = 'text-success';
                        dataSourceLabel = '<i class="fab fa-google"></i> Google Sheets';
                    } else if (tool.tool_type === 'excel_local') {
                        icon = 'fa-file-excel';
                        iconClass = 'text-success';
                        dataSourceLabel = '<i class="fas fa-file-excel"></i> Excel Local';
                    } else if (tool.tool_type === 'third_party_integration') {
                        icon = 'fa-store';
                        iconClass = 'text-warning';
                        dataSourceLabel = '<i class="fas fa-store"></i> ' + (tool.integration_provider || 'Integración');
                    } else {
                        // external_api
                        dataSourceLabel = '<i class="fas fa-server"></i> API Externa';
                    }

                    toolsHtml += `
                                                                                <div class="col-md-6 mb-3">
                                                                                    <div class="card border-primary">
                                                                                        <div class="card-body py-2">
                                                                                            <div class="d-flex align-items-center">
                                                                                                <span class="mr-2 ${iconClass}" style="font-size: 1.5rem;"><i class="fas ${icon}"></i></span>
                                                                                                <div>
                                                                                                    <h6 class="mb-0 small font-weight-bold">${tool.display_name || tool.name} <span class="badge badge-primary ml-1">Personalizado</span></h6>
                                                                                                    <small class="text-primary">${dataSourceLabel}</small>
                                                                                                </div>
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            `;
                });
            }

            toolsHtml += '</div>';

            if (configuredTools === 0) {
                toolsHtml = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> No hay herramientas configuradas. Volvé al paso 3 para configurar al menos una.</div>';
            }

            $('#summaryTools').html(toolsHtml);
        }

        // Guardar draft en el servidor
        function saveDraft(callback) {
            const industryType = $('#agentIndustryType').val() || 'pharmacy';
            const tools = industryToolsConfig[industryType] || [];

            const draft = {
                version: '1.0',
                timestamp: new Date().getTime(),
                step: currentStep,
                botType: selectedBotType,
                agentId: $('#agentId').val(),
                agentName: $('#agentName').val(),
                businessInfo: $('#businessInfo').val(),
                agentIndustryType: industryType,
                toolsData: {},
                // New fields for specialized agents
                role_type: $('input[name="role_type"]:checked').val() || 'general',
                custom_instructions_raw: $('#custom_instructions_raw').val() || '',
                custom_instructions_optimized: $('#custom_instructions_optimized').val() || '',
                fallback_config: {
                    quick_schedule: $('#fallback_quick_schedule').val() || 0,
                    quick_order: $('#fallback_quick_order').val() || 0,
                    internal_knowledge: $('#fallback_internal_knowledge').val() || 0
                }
            };

            // Recopilar datos de herramientas si ya están cargadas
            if (loadedTools) {
                tools.forEach(function (tool) {
                    const dataSource = $('input[name="datasource-' + tool.id + '"]:checked').val();

                    draft.toolsData[tool.id] = {
                        dataSource: dataSource,
                        userDescription: $('#user_description_' + tool.id).val()
                    };

                    if (dataSource === 'api') {
                        tool.fields.forEach(function (field) {
                            draft.toolsData[tool.id][field.name] = $('#' + field.name).val();
                        });
                    } else if (dataSource === 'gs') {
                        draft.toolsData[tool.id].spreadsheetId = $('#gs_' + tool.id + '_spreadsheet_id').val();
                        draft.toolsData[tool.id].sheetName = $('#gs_' + tool.id + '_sheet_name').val();
                        draft.toolsData[tool.id].searchColumn = $('#gs_' + tool.id + '_search_column').val();
                    } else if (dataSource === 'excel') {
                        draft.toolsData[tool.id].fileUid = $('#excel_' + tool.id + '_file_uid').val();
                        draft.toolsData[tool.id].searchColumn = $('#excel_' + tool.id + '_search_column').val();
                    }
                });
            }

            // IMPORTANTE: Incluir customTools y tool_apis
            draft.customTools = customTools || [];
            draft.tool_apis = {};

            // Obtener tool_apis del localStorage
            const localDraft = getDraftData();
            if (localDraft && localDraft.tool_apis) {
                draft.tool_apis = localDraft.tool_apis;
            }

            // Guardar también en localStorage
            saveDraftData(draft);

            $.ajax({
                url: aiAgentRoutes.draftSave,
                method: 'POST',
                data: { draft: draft },
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    console.log('[Autosave] Draft guardado en servidor - Paso:', currentStep);
                    if (callback) callback();
                },
                error: function (xhr) {
                    console.error('[Autosave] Error al guardar draft:', xhr.responseJSON?.message || 'Error desconocido');
                    if (callback) callback(); // Continuar aunque falle el guardado
                }
            });
        }

        // Cargar draft del servidor
        function loadDraft(callback) {
            $.ajax({
                url: aiAgentRoutes.draftGet,
                method: 'GET',
                success: function (response) {
                    if (response.success && response.data) {
                        console.log('[Autosave] Draft encontrado:', response.data);
                        callback(response.data);
                    } else {
                        console.log('[Autosave] No hay draft guardado');
                        callback(null);
                    }
                },
                error: function () {
                    console.error('[Autosave] Error al cargar draft');
                    callback(null);
                }
            });
        }

        // Restaurar draft en el formulario
        function restoreDraft(draft) {
            if (!draft) return false;

            console.log('[Autosave] Restaurando draft...', draft);

            // Paso 1 y 2: Restaurar nombre y descripción
            $('#agentName').val(draft.agentName || '');
            $('#businessInfo').val(draft.businessInfo || '');

            // Restore specialized agent fields
            if (draft.role_type) {
                $('input[name="role_type"][value="' + draft.role_type + '"]').prop('checked', true);
                // Trigger change to update description and fallbacks
                $('input[name="role_type"][value="' + draft.role_type + '"]').trigger('change');
            }
            $('#custom_instructions_raw').val(draft.custom_instructions_raw || '');
            $('#custom_instructions_optimized').val(draft.custom_instructions_optimized || '');
            if (draft.fallback_config) {
                $('#fallback_quick_schedule').val(draft.fallback_config.quick_schedule || 0);
                $('#fallback_quick_order').val(draft.fallback_config.quick_order || 0);
                $('#fallback_internal_knowledge').val(draft.fallback_config.internal_knowledge || 0);
            }

            // Guardar tool_apis en una variable global para las pruebas
            if (draft.tool_apis) {
                window.draftToolApis = draft.tool_apis;
            }

            // Si hay herramientas personalizadas, ir al paso 3 aunque el draft diga paso 2
            const hasCustomTools = draft.customTools && Array.isArray(draft.customTools) && draft.customTools.length > 0;

            // Determinar el paso correcto (convertir a número porque puede venir como string)
            let targetStep = parseInt(draft.step) || 1;
            if (hasCustomTools && targetStep < 3) {
                targetStep = 3;
                console.log('[Autosave] Detectadas herramientas personalizadas, llevando al paso 3');
            }

            // Si el draft está en el paso 3 o superior, cargar las herramientas
            if (targetStep >= 3) {
                console.log('[Autosave] Cargando herramientas para paso', targetStep, '...');
                const industryType = draft.agentIndustryType || 'pharmacy';

                // RECONSTRUIR existingApis y toolsData desde toolsData del draft
                const existingApis = {};
                const toolsData = {};

                if (draft.toolsData) {
                    Object.keys(draft.toolsData).forEach(function (toolId) {
                        const data = draft.toolsData[toolId];
                        console.log('[Autosave] Procesando herramienta:', toolId, data);

                        // Guardar user_description en toolsData
                        if (data.userDescription) {
                            toolsData[toolId] = { user_description: data.userDescription };
                        }

                        if (data.dataSource === 'api') {
                            // Para API, guardar los campos específicos en existingApis
                            Object.keys(data).forEach(function (key) {
                                if (key !== 'dataSource' && key !== 'userDescription' && key !== 'spreadsheetId' && key !== 'sheetName' && key !== 'searchColumn' && key !== 'fileUid') {
                                    existingApis[key] = data[key];
                                }
                            });
                        } else if (data.dataSource === 'gs') {
                            existingApis['gs_' + toolId + '_enabled'] = '1';
                            existingApis['gs_' + toolId + '_spreadsheet_id'] = data.spreadsheetId || '';
                            existingApis['gs_' + toolId + '_sheet_name'] = data.sheetName || '';
                            existingApis['gs_' + toolId + '_search_column'] = data.searchColumn || 'A';
                        } else if (data.dataSource === 'excel') {
                            existingApis['excel_' + toolId + '_enabled'] = '1';
                            existingApis['excel_' + toolId + '_file_uid'] = data.fileUid || '';
                            existingApis['excel_' + toolId + '_search_column'] = data.searchColumn || 'A';
                        }
                    });
                }

                console.log('[Autosave] existingApis reconstruido:', existingApis);
                console.log('[Autosave] toolsData reconstruido:', toolsData);

                // PRIMERO mostrar el paso 3 para que el contenedor sea visible
                showStep(3);

                // LUEGO cargar las herramientas CON los datos reconstruidos
                setTimeout(function () {
                    loadToolsForIndustry(industryType, existingApis, toolsData);
                    loadedTools = true;
                    console.log('[Autosave] Herramientas cargadas');

                    // CARGAR HERRAMIENTAS PERSONALIZADAS (customTools)
                    if (draft.customTools && Array.isArray(draft.customTools) && !customToolsLoaded) {
                        console.log('[Autosave] Cargando herramientas personalizadas:', draft.customTools.length);
                        customTools = draft.customTools || [];
                        draft.customTools.forEach(tool => {
                            addToolCard(tool);
                        });
                        customToolsLoaded = true;
                    }
                }, 50);

            } else {
                // Paso 1, 2 o cualquier otro paso
                showStep(targetStep);
            }

            return true;
        }

        // Cargar herramientas desde la configuración
        function loadToolsForIndustryFromConfig() {
            const industryType = $('#agentIndustryType').val() || 'pharmacy';
            const agentId = $('#agentId').val();

            if (agentId) {
                // Cargar agente existente
                $.ajax({
                    url: aiAgentRoutes.show.replace('__ID__', agentId),
                    method: 'GET',
                    success: function (response) {
                        if (response.success) {
                            loadToolsForIndustry(industryType, response.data.tool_apis || {}, response.data.tools || {});
                        }
                    },
                    error: function () {
                        loadToolsForIndustry(industryType, {}, {});
                    }
                });
            } else {
                // Nuevo agente
                loadToolsForIndustry(industryType, {}, {});
            }
        }

        // Cargar herramientas según industria (copia del original)
        function loadToolsForIndustry(industryType, existingApis = {}, toolsData = {}) {
            var tools = industryToolsConfig[industryType] || [];
            var container = $('#toolsContainer');
            container.empty();

            toolConnections = {};

            tools.forEach(function (tool) {
                var toolCard = $('<div class="tool-config-card" id="card-' + tool.id + '">');
                var toolId = tool.id;

                var hasGSheets = existingApis['gs_' + tool.id + '_enabled'] === '1';
                var hasExcel = existingApis['excel_' + tool.id + '_enabled'] === '1';
                var activeDataSource = hasGSheets ? 'gs' : (hasExcel ? 'excel' : 'api');

                var toolDbData = toolsData[tool.id] || {};

                var operationBadge = '';
                if (tool.operation_type === 'read') {
                    operationBadge = '<span class="badge badge-info"><i class="fas fa-eye"></i> Solo Lectura</span>';
                } else if (tool.operation_type === 'write') {
                    operationBadge = '<span class="badge badge-warning"><i class="fas fa-pen"></i> Solo Escritura</span>';
                } else if (tool.operation_type === 'both') {
                    operationBadge = '<span class="badge badge-success"><i class="fas fa-exchange-alt"></i> Lectura y Escritura</span>';
                }

                toolCard.html(`
                                                                                <div class="d-flex justify-content-between align-items-start">
                                                                                    <div class="flex-grow-1">
                                                                                        <div class="d-flex align-items-center">
                                                                                            <div class="tool-icon mr-2">${tool.icon}</div>
                                                                                            <div>
                                                                                                <h6 class="mb-1">${tool.name}</h6>
                                                                                                <p class="text-muted small mb-1">${tool.description}</p>
                                                                                                ${operationBadge}
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                    <span class="connection-status ${activeDataSource === 'api' ? '' : 'gs-connected'}" id="status-${toolId}">
                                                                                        ${activeDataSource === 'gs' ? '<i class="fas fa-table"></i> Google Sheets' : (activeDataSource === 'excel' ? '<i class="fas fa-file-excel"></i> Excel Local' : '<i class="fas fa-times-circle"></i> Sin conectar')}
                                                                                    </span>
                                                                                </div>
                                                                                <hr>

                                                                                <!-- Data Source Toggle -->
                                                                                <div class="data-source-toggle btn-group btn-group-toggle d-flex" data-toggle="buttons">
                                                                                    ${tool.supported_data_sources.includes('external_api') ? `
                                                                                    <label class="btn btn-outline-primary ${activeDataSource === 'api' ? 'active' : ''}" id="btn-api-${toolId}">
                                                                                        <input type="radio" name="datasource-${toolId}" value="api" ${activeDataSource === 'api' ? 'checked' : ''} onchange="toggleDataSource('${toolId}', 'api', '${tool.operation_type}')">
                                                                                        <i class="fas fa-server"></i> API Externa
                                                                                    </label>
                                                                                    ` : ''}
                                                                                    ${tool.supported_data_sources.includes('google_sheets') ? `
                                                                                    <label class="btn btn-outline-success ${activeDataSource === 'gs' ? 'active' : ''}" id="btn-gs-${toolId}">
                                                                                        <input type="radio" name="datasource-${toolId}" value="gs" ${activeDataSource === 'gs' ? 'checked' : ''} onchange="toggleDataSource('${toolId}', 'gs', '${tool.operation_type}')">
                                                                                        <i class="fab fa-google"></i> Google Sheets
                                                                                    </label>
                                                                                    ` : ''}
                                                                                    ${tool.supported_data_sources.includes('excel_local') ? `
                                                                                    <label class="btn btn-outline-secondary ${activeDataSource === 'excel' ? 'active' : ''}" id="btn-excel-${toolId}">
                                                                                        <input type="radio" name="datasource-${toolId}" value="excel" ${activeDataSource === 'excel' ? 'checked' : ''} onchange="toggleDataSource('${toolId}', 'excel', '${tool.operation_type}')">
                                                                                        <i class="fas fa-file-excel"></i> Excel Local
                                                                                    </label>
                                                                                    ` : ''}
                                                                                </div>

                                                                                <!-- Operation Type Warning Message -->
                                                                                <div class="operation-type-warning mt-2" id="warning-${toolId}" style="display:none;">
                                                                                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                                                                        <i class="fas fa-exclamation-triangle"></i>
                                                                                        <span id="warning-text-${toolId}"></span>
                                                                                    </div>
                                                                                </div>

                                                                                <!-- API Configuration -->
                                                                                ${tool.supported_data_sources.includes('external_api') ? `
                                                                                <div class="api-config-section mt-3" id="api-config-${toolId}" style="${activeDataSource !== 'api' ? 'display:none;' : ''}">
                                                                                    ${generateApiFields(tool, existingApis)}
                                                                                </div>
                                                                                ` : ''}

                                                                                <!-- Google Sheets Configuration -->
                                                                                <div class="gs-config-section mt-3" id="gs-config-${toolId}" style="${activeDataSource !== 'gs' ? 'display:none;' : ''}">
                                                                                    ${generateGsFields(tool, existingApis)}
                                                                                </div>

                                                                                <!-- Excel Local Configuration -->
                                                                                <div class="excel-config-section mt-3" id="excel-config-${toolId}" style="${activeDataSource !== 'excel' ? 'display:none;' : ''}">
                                                                                    ${generateExcelFields(tool, existingApis)}
                                                                                </div>

                                                                                <!-- User Description -->
                                                                                <div class="mt-3 pt-3 border-top">
                                                                                    <label class="font-weight-bold small">
                                                                                        <i class="fas fa-comment-alt"></i> {{ __tr("Descripción Personalizada (Opcional)") }}
                                                                                    </label>
                                                                                    <p class="text-muted small mb-2">{{ __tr("Agrega instrucciones específicas para que el IA use esta herramienta correctamente.") }}</p>
                                                                                    <textarea class="form-control form-control-sm" id="user_description_${tool.id}" rows="2"
                                                                                        placeholder="{{ __tr("Ej: Solo mencionar productos con cobertura si el cliente tiene obra social...") }}">${toolDbData.user_description || ''}</textarea>
                                                                                </div>
                                                                            `);

                container.append(toolCard);

                toolConnections[toolId] = {
                    connected: activeDataSource !== 'api',
                    testing: false,
                    dataSource: activeDataSource
                };

                // Mostrar advertencia si hay una configuración incompatible cargada
                if (activeDataSource === 'excel' && (tool.operation_type === 'write' || tool.operation_type === 'both')) {
                    setTimeout(function () {
                        showOperationTypeWarning(toolId, activeDataSource, tool.operation_type);
                    }, 100);
                }
            });

            // Configurar listeners de autosave para los campos de herramientas
            setupToolAutosaveListeners();
        }

        // Configurar listeners de autosave para campos de herramientas (guarda al perder el foco)
        function setupToolAutosaveListeners() {
            // API URLs y tokens - guardar al perder el foco
            $('input[id$="_url"], input[id$="_token"]').off('blur').on('blur', function () {
                console.log('[Autosave] Guardando draft por cambio en campo de herramienta...');
                saveDraft();
            });

            // Google Sheets fields - guardar al perder el foco
            $('input[id^="gs_"][id$="_spreadsheet_id"]').off('blur').on('blur', saveDraft);
            $('input[id^="gs_"][id$="_sheet_name"]').off('blur').on('blur', saveDraft);
            $('input[id^="gs_"][id$="_search_column"]').off('blur').on('blur', saveDraft);
            $('textarea[id^="gs_"][id$="_credentials"]').off('blur').on('blur', saveDraft);
            $('select[id^="gs_"][id$="_sheet"]').off('blur').on('blur', saveDraft);
            $('select[id^="gs_"][id$="_column"]').off('blur').on('blur', saveDraft);
            $('input[id^="gs_"][id$="_service_email"]').off('blur').on('blur', saveDraft);
            $('input[id^="gs_"][id$="_shared_check"]').off('change').on('change', saveDraft);

            // Excel fields - guardar al perder el foco
            $('input[id^="excel_"][id$="_file_uid"]').off('blur').on('blur', saveDraft);
            $('select[id^="excel_"][id$="_column"]').off('blur').on('blur', saveDraft);

            // User description fields - guardar al perder el foco
            $('textarea[id^="user_description_"]').off('blur').on('blur', saveDraft);

            // Data source toggle (radio buttons) - guardar inmediatamente
            $('input[name^="datasource-"]').off('change').on('change', function () {
                console.log('[Autosave] Data source cambiado, guardando draft...');
                saveDraft();
            });

            console.log('[Autosave] Listeners de herramientas configurados');
        }

        function generateApiFields(tool, existingApis) {
            var fieldsHtml = '';
            tool.fields.forEach(function (field) {
                var value = existingApis[field.name] || '';
                fieldsHtml += `
                                                                                <div class="form-group">
                                                                                    <label>${field.label}</label>
                                                                                    <div class="input-group">
                                                                                        <input type="${field.type}" id="${field.name}" class="form-control" placeholder="${field.placeholder}" value="${value}">
                                                                                        <div class="input-group-append">
                                                                                            <button type="button" class="btn btn-outline-primary" onclick="testToolConnection('${tool.id}', '${field.name}')">
                                                                                                <i class="fas fa-plug"></i> {{ __tr("Probar") }}
                                                                                            </button>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            `;
            });
            return fieldsHtml || '<p class="text-muted small">{{ __tr("Configura la URL de tu API externa.") }}</p>';
        }

        function generateGsFields(tool, existingApis) {
            return `
                                                                            <div class="form-group">
                                                                                <label>{{ __tr("Spreadsheet ID") }}</label>
                                                                                <input type="text" class="form-control" id="gs_${tool.id}_spreadsheet_id" placeholder="1AbCdEfGhIjKlMnOpQrStUvWxYz" value="${existingApis['gs_' + tool.id + '_spreadsheet_id'] || ''}">
                                                                            </div>
                                                                            <div class="form-group">
                                                                                <label>{{ __tr("Nombre de la Hoja") }}</label>
                                                                                <input type="text" class="form-control" id="gs_${tool.id}_sheet_name" placeholder="Hoja 1" value="${existingApis['gs_' + tool.id + '_sheet_name'] || ''}">
                                                                            </div>
                                                                            <div class="form-group">
                                                                                <label>{{ __tr("Columna de Búsqueda") }}</label>
                                                                                <input type="text" class="form-control" id="gs_${tool.id}_search_column" placeholder="A" value="${existingApis['gs_' + tool.id + '_search_column'] || 'A'}">
                                                                            </div>
                                                                            <button type="button" class="btn btn-sm btn-outline-success" onclick="testGsConnection('${tool.id}')">
                                                                                <i class="fas fa-plug"></i> {{ __tr("Probar Conexión") }}
                                                                            </button>
                                                                        `;
        }

        function generateExcelFields(tool, existingApis) {
            return `
                                                                            <div class="form-group">
                                                                                <label>{{ __tr("Archivo Excel") }}</label>
                                                                                <select class="form-control" id="excel_${tool.id}_file_uid" onchange="onExcelFileSelected('${tool.id}', this.value)">
                                                                                    <option value="">{{ __tr("-- Selecciona un archivo --") }}</option>
                                                                                </select>
                                                                            </div>
                                                                            <div class="form-group">
                                                                                <label>{{ __tr("Columna de Búsqueda") }}</label>
                                                                                <input type="text" class="form-control" id="excel_${tool.id}_search_column" placeholder="A" value="${existingApis['excel_' + tool.id + '_search_column'] || 'A'}">
                                                                            </div>
                                                                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadExcelFiles('${tool.id}')">
                                                                                <i class="fas fa-sync"></i> {{ __tr("Cargar Archivos") }}
                                                                            </button>
                                                                        `;
        }

        function toggleDataSource(toolId, source, operationType) {
            $('#api-config-' + toolId).hide();
            $('#gs-config-' + toolId).hide();
            $('#excel-config-' + toolId).hide();
            $('#warning-' + toolId).hide();

            if (source === 'api') {
                $('#api-config-' + toolId).show();
            } else if (source === 'gs') {
                $('#gs-config-' + toolId).show();
            } else if (source === 'excel') {
                $('#excel-config-' + toolId).show();

                // Validar compatibilidad: Excel Local SOLO para herramientas de lectura
                if (operationType === 'write' || operationType === 'both') {
                    showOperationTypeWarning(toolId, source, operationType);
                }
            }

            toolConnections[toolId].dataSource = source;
        }

        // Mostrar advertencia de incompatibilidad de tipo de operación
        function showOperationTypeWarning(toolId, source, operationType) {
            var warningText = '';

            if (source === 'excel' && (operationType === 'write' || operationType === 'both')) {
                warningText = '<strong>{{ __tr("⚠ Atencion:") }}</strong> {{ __tr("Excel Local es SOLO para consultas (lectura). Para agendar o actualizar datos con esta herramienta, usa Google Sheets o API Externa.") }}';
            }

            if (warningText) {
                $('#warning-text-' + toolId).html(warningText);
                $('#warning-' + toolId).show();
            }
        }

        function testToolConnection(toolId, fieldName) {
            var url = $('#' + fieldName).val();
            if (!url) {
                Swal.fire({
                    icon: 'warning',
                    title: @json(__tr('URL requerida')),
                    text: @json(__tr('Ingresa una URL para probar')),
                    confirmButtonColor: '#3085d6'
                });
                return;
            }

            $.ajax({
                url: aiAgentRoutes.testConnection,
                method: 'POST',
                data: { url: url },
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: @json(__tr('¡Exito!')),
                            text: @json(__tr('Conexion exitosa!')),
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                },
                error: function (xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: @json(__tr('Error de conexion')),
                        text: xhr.responseJSON?.message || @json(__tr('Error desconocido')),
                        confirmButtonColor: '#3085d6'
                    });
                }
            });
        }

        function testGsConnection(toolId) {
            Swal.fire({
                icon: 'info',
                title: @json(__tr('En desarrollo')),
                text: @json(__tr('Funcionalidad de Google Sheets en desarrollo')),
                confirmButtonColor: '#3085d6'
            });
        }

        function loadExcelFiles(toolId) {
            $.ajax({
                url: aiAgentRoutes.excelList,
                method: 'GET',
                success: function (response) {
                    if (response.success) {
                        var select = $('#excel_' + toolId + '_file_uid');
                        select.empty();
                        select.append('<option value="">' + @json(__tr('-- Selecciona un archivo --')) + '</option>');
                        response.data.forEach(function (file) {
                            select.append('<option value="' + file.uid + '">' + file.file_name + '</option>');
                        });
                    }
                }
            });
        }

        function onExcelFileSelected(toolId, fileUid) {
            if (fileUid) {
                $.ajax({
                    url: aiAgentRoutes.excelShow.replace('__UID__', fileUid),
                    method: 'GET',
                    success: function (response) {
                        if (response.success) {
                            $('#excel_' + toolId + '_search_column').val(response.data.headers[0] || 'A');
                        }
                    }
                });
            }
        }

        // Guardar configuración
        function saveConfiguration() {
            console.log("2")
            // Recopilar todas las configuraciones de herramientas
            const toolApis = {};
            const toolDescriptions = {};

            const industryType = $('#agentIndustryType').val() || 'pharmacy';
            const tools = industryToolsConfig[industryType] || [];

            tools.forEach(function (tool) {
                const dataSource = $('input[name="datasource-' + tool.id + '"]:checked').val();
                const userDesc = $('#user_description_' + tool.id).val();

                if (userDesc) {
                    toolDescriptions[tool.id] = userDesc;
                }

                if (dataSource === 'api') {
                    tool.fields.forEach(function (field) {
                        toolApis[field.name] = $('#' + field.name).val();
                    });
                } else if (dataSource === 'gs') {
                    toolApis['gs_' + tool.id + '_enabled'] = '1';
                    toolApis['gs_' + tool.id + '_spreadsheet_id'] = $('#gs_' + tool.id + '_spreadsheet_id').val();
                    toolApis['gs_' + tool.id + '_sheet_name'] = $('#gs_' + tool.id + '_sheet_name').val();
                    toolApis['gs_' + tool.id + '_search_column'] = $('#gs_' + tool.id + '_search_column').val();
                } else if (dataSource === 'excel') {
                    toolApis['excel_' + tool.id + '_enabled'] = '1';
                    toolApis['excel_' + tool.id + '_file_uid'] = $('#excel_' + tool.id + '_file_uid').val();
                    toolApis['excel_' + tool.id + '_search_column'] = $('#excel_' + tool.id + '_search_column').val();
                }
            });

            const formData = {
                name: $('#agentName').val(),
                system_prompt: $('#businessInfo').val(),
                industry_type: industryType,
                tool_apis: toolApis,
                tool_descriptions: toolDescriptions,
                is_active: 1,
                // New fields for specialized agents
                role_type: $('input[name="role_type"]:checked').val() || 'general',
                custom_instructions_raw: $('#custom_instructions_raw').val() || '',
                custom_instructions_optimized: $('#custom_instructions_optimized').val() || '',
                fallback_config: {
                    quick_schedule: $('#fallback_quick_schedule').val() || 0,
                    quick_order: $('#fallback_quick_order').val() || 0,
                    internal_knowledge: $('#fallback_internal_knowledge').val() || 0
                }
            };

            const agentId = $('#agentId').val();

            // Función para guardar el agente
            const saveAgent = function () {
                const url = agentId
                    ? aiAgentRoutes.update.replace('__ID__', agentId)
                    : aiAgentRoutes.store;

                // Usar PUT si estamos actualizando, POST si estamos creando
                const method = agentId ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    method: method,
                    data: formData,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function (response) {
                        if (response.success) {
                            // Actualizar agentId si es un nuevo agente
                            if (!agentId) {
                                $('#agentId').val(response.data.id);
                            }

                            // Borrar el draft después de guardar exitosamente
                            deleteDraft(function () {
                                // Mostrar paso 5 (éxito)
                                showStep(5);
                            });
                        }
                    },
                    error: function (xhr) {
                        const error = xhr.responseJSON?.message || @json(__tr('Error al guardar'));
                        Swal.fire({
                            icon: 'error',
                            title: @json(__tr('Error')),
                            text: error,
                            confirmButtonColor: '#3085d6'
                        });
                    }
                });
            };

            // Si no hay agentId, primero guardar el draft para crear el agente
            if (!agentId) {
                saveDraft(function () {
                    // El draft debería haber creado un agentId si se implementó correctamente
                    // Por ahora, creamos el agente directamente
                    saveAgent();
                });
            } else {
                saveAgent();
            }
        }

        // Borrar draft del servidor
        function deleteDraft(callback) {
            $.ajax({
                url: aiAgentRoutes.draftDelete,
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    console.log('[Autosave] Draft borrado del servidor');
                    if (callback) callback();
                },
                error: function (xhr) {
                    console.error('[Autosave] Error al borrar draft:', xhr.responseJSON?.message || 'Error desconocido');
                    if (callback) callback(); // Continuar aunque falle el borrado
                }
            });
        }

        // Cargar archivos de Excel al iniciar
        $(document).ready(function () {
            @if($restoreDraft ?? false)
                // El usuario viene desde "Continuar" en ai-agent-setup
                // Restaurar automáticamente sin preguntar
                console.log('[Restore] Restaurando draft automáticamente...');
                loadDraft(function (draft) {
                    if (draft) {
                        restoreDraft(draft);
                    }
                });
            @else
                // Verificar si hay un draft guardado (mostrar confirmación)
                loadDraft(function (draft) {
                    if (draft) {
                        Swal.fire({
                            title: @json(__tr('¿Continuar configuracion?')),
                            text: @json(__tr('Tienes una configuracion sin guardar. ¿Deseas continuar donde dejaste?')),
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: @json(__tr('Si, continuar')),
                            cancelButtonText: @json(__tr('No, empezar de nuevo')),
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            reverseButtons: true
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // Restaurar el draft
                                restoreDraft(draft);
                            } else {
                                // El usuario eligio no continuar, borrar el draft
                                deleteDraft();
                            }
                        });
                    }
                });
            @endif
                                                                    });

        // ============================================
        // SISTEMA DE HERRAMIENTAS AUTO-ADMINISTRABLE
        // ============================================

        // Almacenamiento local de herramientas agregadas
        let customTools = [];
        let googleSheetsCredentials = null;
        let currentIntegrationProvider = null;
        let customToolsLoaded = false; // Flag para evitar carga duplicada

        /**
         * Abrir modal de selección de tipo de herramienta
         */
        function openToolTypeModal() {
            $('#toolTypeModal').modal('show');
        }

        /**
         * Seleccionar tipo de herramienta y abrir modal correspondiente
         */
        function selectToolType(type) {
            $('#toolTypeModal').modal('hide');

            switch (type) {
                case 'api':
                    $('#apiConfigModal').modal('show');
                    break;
                case 'sheets':
                    openSheetsConfig();
                    break;
                case 'excel':
                    $('#excelConfigModal').modal('show');
                    break;
                case 'integrations':
                    openIntegrationsCatalog();
                    break;
            }
        }

        /**
         * Abrir configuración de Google Sheets
         */
        function openSheetsConfig() {
            if (googleSheetsCredentials) {
                // Ya hay credenciales, mostrar paso 2
                $('#sheetsCredentialsConfig').hide();
                $('#sheetsToolConfig').show();
                $('#saveSheetToolBtn').show();
            } else {
                // Mostrar paso 1 para configurar credenciales
                $('#sheetsCredentialsConfig').show();
                $('#sheetsToolConfig').hide();
                $('#saveSheetToolBtn').hide();
            }
            $('#sheetsConfigModal').modal('show');
        }

        /**
         * Guardar credenciales de Google Sheets
         */
        function saveSheetsCredentials() {
            const email = $('#gsServiceEmail').val();
            const credentials = $('#gsCredentials').val();

            if (!email || !credentials) {
                Swal.fire('Error', 'Completa todos los campos de credenciales', 'error');
                return;
            }

            googleSheetsCredentials = { email, credentials };

            // Guardar en el draft del agente
            const currentDraft = getDraftData() || {};
            if (!currentDraft.googleSheetsConfig) {
                currentDraft.googleSheetsConfig = {};
            }
            currentDraft.googleSheetsConfig.credentials = googleSheetsCredentials;
            saveDraftData(currentDraft);

            // Mostrar paso 2
            $('#sheetsCredentialsConfig').hide();
            $('#sheetsToolConfig').show();
            $('#saveSheetToolBtn').show();

            Swal.fire({
                icon: 'success',
                title: 'Credenciales Guardadas',
                text: 'Ahora configura tu hoja de cálculo',
                timer: 1500,
                showConfirmButton: false
            });
        }

        /**
         * Abrir catálogo de integraciones
         */
        function openIntegrationsCatalog() {
            $('#integrationsCatalogModal').modal('show');
            loadIntegrationsCatalog();
        }

        /**
         * Cargar catálogo de integraciones desde el servidor
         */
        function loadIntegrationsCatalog() {
            $.ajax({
                url: '/vendor-console/ai-agents/tools/catalog',
                method: 'GET',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    if (response.success) {
                        renderIntegrationsCatalog(response.data.providers);
                    }
                },
                error: function (xhr) {
                    console.error('Error loading integrations catalog:', xhr);
                }
            });
        }

        /**
         * Renderizar catálogo de integraciones
         */
        function renderIntegrationsCatalog(providers) {
            const container = $('#integrationsList');
            container.empty();

            const integrationIcons = {
                'tiendanube': 'fa-shopping-bag',
                'shopify': 'fa-store',
                'woocommerce': 'fa-wordpress',
                'mercadolibre': 'fa-hand-holding-dollar',
                'stripe': 'fa-credit-card',
                'mercado_pago': 'fa-credit-card'
            };

            providers.forEach(provider => {
                const icon = integrationIcons[provider.key] || 'fa-plug';
                const html = `
                                                                                <div class="col-md-6 col-lg-4">
                                                                                    <div class="card integration-card p-3" onclick="selectIntegration('${provider.key}')">
                                                                                        <div class="card-body">
                                                                                            <div class="d-flex align-items-center mb-2">
                                                                                                <i class="fas ${icon} fa-2x text-warning mr-3"></i>
                                                                                                <div>
                                                                                                    <h6 class="mb-0">${provider.name}</h6>
                                                                                                    <small class="text-muted">${provider.template_count} herramientas disponibles</small>
                                                                                                </div>
                                                                                            </div>
                                                                                            <p class="small text-muted mb-0">${provider.description}</p>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            `;
                container.append(html);
            });
        }

        /**
         * Seleccionar integración y abrir configuración
         */
        function selectIntegration(providerKey) {
            currentIntegrationProvider = providerKey;
            $('#integrationsCatalogModal').modal('hide');
            openIntegrationConfig(providerKey);
        }

        /**
         * Abrir configuración de integración específica
         */
        function openIntegrationConfig(providerKey) {
            $.ajax({
                url: `/vendor-console/tool-templates/catalog/providers`,
                method: 'GET',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    if (response.success && response.data[providerKey]) {
                        const provider = response.data[providerKey];
                        $('#integrationConfigTitle').text(`Configurar ${provider.name}`);
                        renderIntegrationConfigForm(providerKey, provider);
                        $('#integrationConfigModal').modal('show');
                    }
                },
                error: function (xhr) {
                    console.error('Error loading provider config:', xhr);
                }
            });
        }

        /**
         * Renderizar formulario de configuración de integración
         */
        function renderIntegrationConfigForm(providerKey, provider) {
            const container = $('#integrationConfigForm');
            container.empty();

            let formHtml = `<div class="form-group">
                                                                            <label>${provider.name} {{ __tr('URL / Store URL') }} *</label>
                                                                            <input type="text" class="form-control" id="integrationShopUrl"
                                                                                placeholder="https://mitienda.tiendanube.com">
                                                                        </div>`;

            if (provider.auth_type === 'api_key' || provider.auth_type === 'woocommerce') {
                formHtml += `
                                                                                <div class="form-group">
                                                                                    <label>{{ __tr('API Key / Consumer Key') }} *</label>
                                                                                    <input type="text" class="form-control" id="integrationApiKey">
                                                                                </div>
                                                                                <div class="form-group">
                                                                                    <label>{{ __tr('API Secret / Consumer Secret') }} *</label>
                                                                                    <input type="password" class="form-control" id="integrationApiSecret">
                                                                                </div>
                                                                            `;
            } else if (provider.auth_type === 'bearer_token') {
                formHtml += `
                                                                                <div class="form-group">
                                                                                    <label>{{ __tr('Access Token') }} *</label>
                                                                                    <input type="password" class="form-control" id="integrationAccessToken">
                                                                                </div>
                                                                            `;
            }

            container.html(formHtml);

            // Mostrar herramientas que se crearán
            showIntegrationToolsPreview(providerKey, provider);
        }

        /**
         * Mostrar preview de herramientas que se crearán
         */
        function showIntegrationToolsPreview(providerKey, provider) {
            const toolsList = $('#integrationToolsList');
            toolsList.empty();

            // Simular las herramientas que se crearán
            const tools = getProviderTools(providerKey);

            tools.forEach(tool => {
                toolsList.append(`<li><i class="fas fa-check text-success"></i> ${tool}</li>`);
            });

            $('#integrationToolsPreview').show();
        }

        /**
         * Obtener lista de herramientas de un proveedor
         */
        function getProviderTools(providerKey) {
            const toolsMap = {
                'tiendanube': [
                    'Listar Productos',
                    'Consultar Producto',
                    'Actualizar Stock',
                    'Consultar Pedidos',
                    'Consultar Cliente'
                ],
                'shopify': [
                    'Listar Productos',
                    'Consultar Producto',
                    'Actualizar Stock',
                    'Crear Pedido',
                    'Consultar Pedidos'
                ],
                'woocommerce': [
                    'Listar Productos',
                    'Consultar Producto',
                    'Actualizar Producto',
                    'Consultar Pedidos'
                ],
                'mercadolibre': [
                    'Consultar Publicación',
                    'Mis Publicaciones',
                    'Consultar Pedidos'
                ]
            };

            return toolsMap[providerKey] || ['Herramientas disponibles'];
        }

        /**
         * Guardar integración y crear herramientas automáticamente
         */
        function saveIntegration() {
            const shopUrl = $('#integrationShopUrl').val();
            const apiKey = $('#integrationApiKey').val();
            const apiSecret = $('#integrationApiSecret').val();
            const accessToken = $('#integrationAccessToken').val();

            if (!shopUrl) {
                Swal.fire('Error', 'Completa la URL de la tienda', 'error');
                return;
            }

            const credentials = {
                shop_url: shopUrl,
                api_key: apiKey,
                api_secret: apiSecret,
                access_token: accessToken
            };

            // Conectar la integración
            $.ajax({
                url: '/vendor-console/integrations/connect',
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                data: {
                    provider: currentIntegrationProvider,
                    ...credentials
                },
                success: function (response) {
                    if (response.success) {
                        const integrationId = response.data.id;

                        // Crear automáticamente todas las herramientas del proveedor
                        createProviderTools(currentIntegrationProvider, integrationId, shopUrl);

                        $('#integrationConfigModal').modal('hide');
                    }
                },
                error: function (xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Error al conectar la integración', 'error');
                }
            });
        }

        /**
         * Crear automáticamente todas las herramientas de un proveedor
         */
        function createProviderTools(providerKey, integrationId, shopUrl) {
            // Obtener las plantillas del proveedor
            $.ajax({
                url: `/vendor-console/ai-agents/tools/templates/by-provider?provider=${providerKey}`,
                method: 'GET',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (response) {
                    if (response.success) {
                        const templates = response.data;
                        const agentId = $('#agentId').val();

                        // Crear cada herramienta desde la plantilla
                        let createdCount = 0;
                        templates.forEach(template => {
                            createToolFromTemplate(agentId, template.id, {
                                third_party_integration_id: integrationId
                            }, function (success) {
                                if (success) createdCount++;

                                // Agregar a la lista visual
                                addToolCard({
                                    id: template.id,
                                    name: template.name,
                                    display_name: template.display_name,
                                    tool_type: 'third_party_integration',
                                    integration_provider: providerKey
                                });
                            });
                        });

                        Swal.fire({
                            icon: 'success',
                            title: 'Integración Exitosa',
                            text: `Se crearon ${templates.length} herramientas automáticamente`,
                            timer: 2000,
                            showConfirmButton: false
                        });

                        // Actualizar el draft con la nueva configuración
                        saveDraft();
                    }
                },
                error: function (xhr) {
                    console.error('Error loading provider templates:', xhr);
                }
            });
        }

        /**
         * Crear herramienta desde plantilla
         */
        function createToolFromTemplate(agentId, templateId, config, callback) {
            $.ajax({
                url: '/vendor-console/ai-agents/tools/from-template',
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                data: {
                    agent_id: agentId,
                    template_id: templateId,
                    ...config
                },
                success: function (response) {
                    if (callback) callback(true);
                },
                error: function (xhr) {
                    console.error('Error creating tool from template:', xhr);
                    if (callback) callback(false);
                }
            });
        }

        /**
         * Agregar tarjeta de herramienta a la lista visual
         */
        function addToolCard(tool) {
            const icons = {
                'external_api': 'fa-code text-primary',
                'google_sheets': 'fa-table text-success',
                'excel_local': 'fa-file-excel text-success',
                'third_party_integration': 'fa-store text-warning'
            };

            const icon = icons[tool.tool_type] || 'fa-tools';
            const providerBadge = tool.integration_provider ?
                `<span class="badge badge-warning ml-2">${tool.integration_provider}</span>` : '';

            // Botón de prueba solo para APIs externas
            const testButton = (tool.tool_type === 'external_api') ?
                `<button type="button" class="btn btn-sm btn-outline-info mr-1" onclick="testToolFromCard('${tool.id}')" title="Probar herramienta">
                    <i class="fas fa-plug"></i>
                </button>` : '';

            const html = `
                                                                            <div class="col-md-6 col-lg-4" id="tool-card-${tool.id}">
                                                                                <div class="card tool-card mb-0">
                                                                                    <div class="card-body">
                                                                                        <div class="d-flex justify-content-between align-items-start">
                                                                                            <div>
                                                                                                <h6 class="mb-1">
                                                                                                    <i class="fas ${icon}"></i>
                                                                                                    ${tool.display_name || tool.name}
                                                                                                    ${providerBadge}
                                                                                                </h6>
                                                                                                <small class="text-muted">${tool.description || ''}</small>
                                                                                            </div>
                                                                                            <div class="btn-group btn-group-sm">
                                                                                                ${testButton}
                                                                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeTool('${tool.id}')" title="Eliminar">
                                                                                                    <i class="fas fa-times"></i>
                                                                                                </button>
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        `;

            $('#toolsList').append(html);
            customTools.push(tool);
        }

        /**
         * Probar herramienta desde la tarjeta
         */
        async function testToolFromCard(toolId) {
            // Buscar la herramienta en customTools
            const tool = customTools.find(t => t.id === toolId);
            if (!tool) {
                Swal.fire('Error', 'Herramienta no encontrada', 'error');
                return;
            }

            // Obtener credenciales de autenticación del draft
            const draft = getDraftData() || {};
            const apiConfig = draft.tool_apis || {};
            const toolApiConfig = apiConfig[toolId] || {};

            const authType = toolApiConfig.auth_type || 'none';
            const authToken = toolApiConfig.auth_token || '';

            // Valores de prueba según parámetros en la URL
            let testUrl = tool.external_api_url;
            const params = testUrl.match(/\{([^}]+)\}/g) || [];

            params.forEach(param => {
                const paramName = param.replace(/[{}]/g, '');
                let testValue = '1';
                if (paramName.includes('query') || paramName.includes('search')) {
                    testValue = 'arroz';
                } else if (paramName.includes('id')) {
                    testValue = '1';
                } else if (paramName.includes('email')) {
                    testValue = 'test@example.com';
                } else if (paramName.includes('name')) {
                    testValue = 'test';
                }
                testUrl = testUrl.replace(param, testValue);
            });

            // Mostrar loading
            Swal.fire({
                title: 'Probando herramienta...',
                html: `<strong>${tool.display_name || tool.name}</strong><br><small>${testUrl}</small>`,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                // Construir headers
                const headers = {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                };

                // Agregar autenticación según el tipo
                if (authType === 'bearer' && authToken) {
                    headers['Authorization'] = `Bearer ${authToken}`;
                } else if (authType === 'api_key' && authToken) {
                    headers['X-API-Key'] = authToken;
                } else if (authType === 'basic' && authToken) {
                    headers['Authorization'] = `Basic ${btoa(authToken)}`;
                }

                // Hacer la petición
                const response = await fetch(testUrl, {
                    method: tool.external_api_method || 'GET',
                    headers: headers
                });

                const statusCode = response.status;
                let responseData;
                const contentType = response.headers.get('content-type');

                if (contentType && contentType.includes('application/json')) {
                    responseData = await response.json();
                } else {
                    responseData = await response.text();
                }

                // Cerrar loading
                Swal.close();

                // Formatear respuesta para mostrar
                let responseText = typeof responseData === 'object' ?
                    JSON.stringify(responseData, null, 2) :
                    responseData;

                // Mostrar resultado
                if (response.ok) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Conexión Exitosa!',
                        html: `
                            <strong>HTTP ${statusCode}</strong><br>
                            <small class="text-muted">${tool.display_name || tool.name}</small>
                        `,
                        width: 600,
                        confirmButtonText: 'Cerrar'
                    });

                    // Mostrar respuesta en consola o en un modal más detallado
                    console.log('Respuesta de la API:', responseData);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error en la conexión',
                        html: `
                            <strong>HTTP ${statusCode}</strong><br>
                            <pre class="text-left mt-3" style="max-height: 200px; overflow-y: auto; font-size: 11px;">${responseText.substring(0, 500)}${responseText.length > 500 ? '...' : ''}</pre>
                        `,
                        width: 600,
                        confirmButtonText: 'Cerrar'
                    });
                }

            } catch (error) {
                Swal.close();
                Swal.fire('Error de Conexión', error.message, 'error');
            }
        }

        /**
         * Eliminar herramienta
         */
        function removeTool(toolId) {
            Swal.fire({
                title: '¿Eliminar herramienta?',
                text: 'Esta acción no se puede deshacer',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $(`#tool-card-${toolId}`).remove();
                    customTools = customTools.filter(t => t.id != toolId);
                    saveDraft();
                }
            });
        }

        /**
         * Probar conexión a la API antes de guardar
         */
        async function testApiConnection() {
            const endpoint = $('#apiEndpoint').val();
            const method = $('#apiMethod').val();
            const authType = $('#apiAuthType').val();
            const authToken = $('#apiAuthToken').val();

            console.log('[TEST API] Datos del formulario:');
            console.log('  Endpoint:', endpoint);
            console.log('  Method:', method);
            console.log('  Auth Type:', authType);
            console.log('  Auth Token:', authToken);

            if (!endpoint) {
                Swal.fire('Error', 'Ingresa la URL del endpoint', 'error');
                return;
            }

            // Ocultar resultado anterior
            $('#testConnectionResult').hide();

            // Mostrar loading
            Swal.fire({
                title: 'Probando conexión...',
                text: 'Conectando a la API',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                // Construir headers
                const headers = {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                };

                // Agregar autenticación según el tipo
                if (authType === 'bearer' && authToken) {
                    headers['Authorization'] = `Bearer ${authToken}`;
                    console.log('[TEST API] Agregando header Authorization: Bearer ' + authToken);
                } else if (authType === 'api_key' && authToken) {
                    headers['X-API-Key'] = authToken;
                    console.log('[TEST API] Agregando header X-API-Key:', authToken);
                } else if (authType === 'basic' && authToken) {
                    headers['Authorization'] = `Basic ${btoa(authToken)}`;
                    console.log('[TEST API] Agregando header Authorization: Basic');
                } else {
                    console.log('[TEST API] Sin autenticación o token vacío');
                }

                console.log('[TEST API] Headers a enviar:', headers);

                // Reemplazar parámetros de la URL con valores de prueba
                let testUrl = endpoint;
                const params = testUrl.match(/\{([^}]+)\}/g) || [];

                // Para cada parámetro, usar un valor de prueba
                params.forEach(param => {
                    const paramName = param.replace(/[{}]/g, '');
                    // Valores de prueba según el nombre del parámetro
                    let testValue = '1';
                    if (paramName.includes('query') || paramName.includes('search')) {
                        testValue = 'arroz';
                    } else if (paramName.includes('id')) {
                        testValue = '1';
                    } else if (paramName.includes('email')) {
                        testValue = 'test@example.com';
                    } else if (paramName.includes('name')) {
                        testValue = 'test';
                    }
                    testUrl = testUrl.replace(param, testValue);
                });

                // Hacer la petición
                const response = await fetch(testUrl, {
                    method: method,
                    headers: headers
                });

                const statusCode = response.status;
                let responseData;
                const contentType = response.headers.get('content-type');

                if (contentType && contentType.includes('application/json')) {
                    responseData = await response.json();
                } else {
                    responseData = await response.text();
                }

                // Cerrar loading
                Swal.close();

                // Mostrar resultado
                const resultDiv = $('#testConnectionResult');
                const alertDiv = $('#testConnectionAlert');
                const responsePre = $('#testConnectionResponse');

                resultDiv.show();

                if (response.ok) {
                    alertDiv.removeClass('alert-danger').addClass('alert-success');
                    alertDiv.html(`<strong><i class="fas fa-check-circle"></i> Conexión Exitosa!</strong> HTTP ${statusCode}`);
                } else {
                    alertDiv.removeClass('alert-success').addClass('alert-danger');
                    alertDiv.html(`<strong><i class="fas fa-exclamation-triangle"></i> Error en la conexión</strong> HTTP ${statusCode}`);
                }

                responsePre.text(JSON.stringify(responseData, null, 2));

            } catch (error) {
                Swal.close();
                Swal.fire('Error de Conexión', error.message, 'error');
            }
        }

        /**
         * Guardar herramienta de API Personalizada en BASE DE DATOS
         */
        function saveApiTool() {
            const toolName = $('#apiToolId').val();
            const displayName = $('#apiToolName').val();
            const description = $('#apiToolDescription').val();
            const endpoint = $('#apiEndpoint').val();
            const method = $('#apiMethod').val();
            const authType = $('#apiAuthType').val();
            const authToken = $('#apiAuthToken').val();

            if (!toolName || !displayName || !endpoint) {
                Swal.fire('Error', 'Completa todos los campos requeridos', 'error');
                return;
            }

            // Obtener agentId - si no existe, crear el agente primero
            let agentId = $('#agentId').val();

            const saveToolToDB = function(agentId) {
                // Preparar headers según tipo de auth
                const headers = {};
                if (authType === 'bearer' && authToken) {
                    headers['Authorization'] = `Bearer ${authToken}`;
                } else if (authType === 'api_key' && authToken) {
                    headers['X-API-Key'] = authToken;
                } else if (authType === 'basic' && authToken) {
                    headers['Authorization'] = `Basic ${btoa(authToken)}`;
                }

                const requestData = {
                    name: toolName,
                    display_name: displayName,
                    description: description,
                    user_description: description,
                    tool_type: 'external_api',
                    operation_type: 'read',
                    data_source_config: {
                        url: endpoint,
                        method: method,
                        headers: headers
                    }
                };

                console.log('[SAVE API TOOL] Guardando en BD:', {
                    agentId: agentId,
                    requestData: requestData
                });

                // Mostrar indicador de carga con información sobre enriquecimiento IA
                Swal.fire({
                    title: '<div class="spinner-border text-primary mb-3" role="status"></div>',
                    html: '<b>Guardando herramienta...</b><br><small>Espere unos segundos mientras la IA enriquece la configuración...</small>',
                    allowOutsideClick: false,
                    showConfirmButton: false
                });

                $.ajax({
                    url: `/vendor-console/ai-agents/${agentId}/custom-tools`,
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: JSON.stringify(requestData),
                    contentType: 'application/json',
                    success: function(response) {
                        console.log('[SAVE API TOOL] Éxito:', response);
                        if (response.success) {
                            // Agregar a la lista visual
                            const tool = {
                                id: response.data.id,
                                uid: response.data.uid,
                                name: toolName,
                                display_name: displayName,
                                description: description,
                                tool_type: 'external_api'
                            };
                            addToolCard(tool);
                            $('#apiConfigModal').modal('hide');

                            // Preparar mensaje con información de enriquecimiento IA
                            const enrichment = response.data?.ai_enrichment || {};
                            let message = 'La herramienta se guardó correctamente';
                            let title = 'Herramienta Creada';
                            let icon = 'success';

                            if (enrichment.performed && enrichment.success) {
                                title = 'Herramienta Creada ✨';
                                message = `La herramienta se guardó correctamente y fue enriquecida con IA en ${enrichment.duration_seconds}s.`;

                                if (enrichment.suggestions && enrichment.suggestions.length > 0) {
                                    message += '<br><br><b>Sugerencias de la IA:</b><ul class="text-left small mt-2">';
                                    enrichment.suggestions.slice(0, 3).forEach(s => {
                                        message += `<li>• ${s}</li>`;
                                    });
                                    message += '</ul>';
                                }

                                Swal.fire({
                                    icon: icon,
                                    title: title,
                                    html: message,
                                    confirmButtonText: 'Entendido'
                                });
                            } else if (enrichment.performed && !enrichment.success) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Herramienta Creada (con advertencias)',
                                    html: 'La herramienta se guardó pero el enriquecimiento con IA falló.<br><small>La herramienta funcionará normalmente, pero sin las mejoras de IA.</small>',
                                    confirmButtonText: 'Entendido'
                                });
                            } else {
                                Swal.fire({
                                    icon: icon,
                                    title: title,
                                    text: 'La herramienta se guardó correctamente',
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                            }
                        }
                    },
                    error: function(xhr) {
                        console.error('[SAVE API TOOL] Error:', xhr);
                        Swal.fire('Error', xhr.responseJSON?.message || 'Error al guardar la herramienta', 'error');
                    }
                });
            };

            if (!agentId) {
                // Primero guardar el agente para obtener el ID
                const formData = {
                    name: $('#agentName').val() || 'Agente Temporal',
                    system_prompt: $('#businessInfo').val() || '',
                    industry_type: $('#agentIndustryType').val() || 'retail',
                    is_active: 0  // No activar hasta completar la configuración
                };

                $.ajax({
                    url: aiAgentRoutes.store,
                    method: 'POST',
                    data: formData,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(response) {
                        if (response.success) {
                            $('#agentId').val(response.data.id);
                            saveToolToDB(response.data.id);
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', 'No se pudo crear el agente', 'error');
                    }
                });
            } else {
                saveToolToDB(agentId);
            }
        }

        /**
         * Guardar herramienta de Google Sheets en BASE DE DATOS
         */
        function saveSheetTool() {
            const toolName = $('#sheetToolId').val();
            const displayName = $('#sheetToolName').val();
            const sheetUrl = $('#sheetUrl').val();
            const sheetName = $('#sheetName').val();
            const searchColumn = $('#sheetSearchColumn').val();

            if (!toolName || !displayName || !sheetUrl) {
                Swal.fire('Error', 'Completa todos los campos requeridos', 'error');
                return;
            }

            // Obtener agentId - si no existe, crear el agente primero
            let agentId = $('#agentId').val();

            const saveToolToDB = function(agentId) {
                const requestData = {
                    name: toolName,
                    display_name: displayName,
                    description: `Consulta datos de Google Sheets: ${sheetName}`,
                    user_description: `Consulta hoja "${sheetName}" del Google Sheet`,
                    tool_type: 'google_sheets',
                    operation_type: 'read',
                    data_source_config: {
                        spreadsheet_id: extractSpreadsheetId(sheetUrl),
                        sheet_name: sheetName,
                        credentials: googleSheetsCredentials || '',
                        search_column: searchColumn || 'A'
                    }
                };

                console.log('[SAVE SHEET TOOL] Guardando en BD:', {
                    agentId: agentId,
                    requestData: requestData
                });

                // Mostrar indicador de carga con información sobre enriquecimiento IA
                Swal.fire({
                    title: '<div class="spinner-border text-primary mb-3" role="status"></div>',
                    html: '<b>Guardando herramienta...</b><br><small>Espere unos segundos mientras la IA enriquece la configuración...</small>',
                    allowOutsideClick: false,
                    showConfirmButton: false
                });

                $.ajax({
                    url: `/vendor-console/ai-agents/${agentId}/custom-tools`,
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: JSON.stringify(requestData),
                    contentType: 'application/json',
                    success: function(response) {
                        console.log('[SAVE SHEET TOOL] Éxito:', response);
                        if (response.success) {
                            const tool = {
                                id: response.data.id,
                                uid: response.data.uid,
                                name: toolName,
                                display_name: displayName,
                                description: requestData.description,
                                tool_type: 'google_sheets'
                            };
                            addToolCard(tool);
                            $('#sheetsConfigModal').modal('hide');

                            // Preparar mensaje con información de enriquecimiento IA
                            const enrichment = response.data?.ai_enrichment || {};
                            let message = 'La herramienta se guardó correctamente';
                            let title = 'Herramienta Creada';
                            let icon = 'success';

                            if (enrichment.performed && enrichment.success) {
                                title = 'Herramienta Creada ✨';
                                message = `La herramienta se guardó correctamente y fue enriquecida con IA en ${enrichment.duration_seconds}s.`;

                                if (enrichment.suggestions && enrichment.suggestions.length > 0) {
                                    message += '<br><br><b>Sugerencias de la IA:</b><ul class="text-left small mt-2">';
                                    enrichment.suggestions.slice(0, 3).forEach(s => {
                                        message += `<li>• ${s}</li>`;
                                    });
                                    message += '</ul>';
                                }

                                Swal.fire({
                                    icon: icon,
                                    title: title,
                                    html: message,
                                    confirmButtonText: 'Entendido'
                                });
                            } else if (enrichment.performed && !enrichment.success) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Herramienta Creada (con advertencias)',
                                    html: 'La herramienta se guardó pero el enriquecimiento con IA falló.<br><small>La herramienta funcionará normalmente, pero sin las mejoras de IA.</small>',
                                    confirmButtonText: 'Entendido'
                                });
                            } else {
                                Swal.fire({
                                    icon: icon,
                                    title: title,
                                    text: 'La herramienta se guardó correctamente',
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                            }
                        }
                    },
                    error: function(xhr) {
                        console.error('[SAVE SHEET TOOL] Error:', xhr);
                        Swal.fire('Error', xhr.responseJSON?.message || 'Error al guardar la herramienta', 'error');
                    }
                });
            };

            if (!agentId) {
                // Primero guardar el agente para obtener el ID
                const formData = {
                    name: $('#agentName').val() || 'Agente Temporal',
                    system_prompt: $('#businessInfo').val() || '',
                    industry_type: $('#agentIndustryType').val() || 'retail',
                    is_active: 0,
                    // New fields for specialized agents
                    role_type: $('input[name="role_type"]:checked').val() || 'general',
                    custom_instructions_raw: $('#custom_instructions_raw').val() || '',
                    custom_instructions_optimized: $('#custom_instructions_optimized').val() || '',
                    fallback_config: {
                        quick_schedule: $('#fallback_quick_schedule').val() || 0,
                        quick_order: $('#fallback_quick_order').val() || 0,
                        internal_knowledge: $('#fallback_internal_knowledge').val() || 0
                    }
                };

                $.ajax({
                    url: aiAgentRoutes.store,
                    method: 'POST',
                    data: formData,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(response) {
                        if (response.success) {
                            $('#agentId').val(response.data.id);
                            saveToolToDB(response.data.id);
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', 'No se pudo crear el agente', 'error');
                    }
                });
            } else {
                saveToolToDB(agentId);
            }
        }

        // Helper para extraer spreadsheet ID de URL de Google Sheets
        function extractSpreadsheetId(url) {
            const match = url.match(/\/d\/([a-zA-Z0-9-_]+)/);
            return match ? match[1] : '';
        }

        /**
         * Guardar herramienta de Excel en BASE DE DATOS
         */
        function saveExcelTool() {
            const fileInput = $('#excelFile')[0];
            if (!fileInput.files.length) {
                Swal.fire('Error', 'Selecciona un archivo Excel', 'error');
                return;
            }

            const toolName = $('#excelToolId').val();
            const displayName = $('#excelToolName').val();
            const searchColumn = $('#excelSearchColumn').val();
            const file = fileInput.files[0];

            if (!toolName || !displayName) {
                Swal.fire('Error', 'Completa todos los campos requeridos', 'error');
                return;
            }

            // Obtener agentId - si no existe, crear el agente primero
            let agentId = $('#agentId').val();

            const saveToolToDB = function(agentId, excelFileUid) {
                const requestData = {
                    name: toolName,
                    display_name: displayName,
                    description: 'Consulta datos de archivo Excel local',
                    user_description: `Consulta archivo Excel "${file.name}"`,
                    tool_type: 'excel_local',
                    operation_type: 'read',
                    data_source_config: {
                        excel_file_uid: excelFileUid,
                        excel_file_name: file.name,
                        search_column: searchColumn || 'A'
                    }
                };

                console.log('[SAVE EXCEL TOOL] Guardando en BD:', {
                    agentId: agentId,
                    requestData: requestData
                });

                // Mostrar indicador de carga con información sobre enriquecimiento IA
                Swal.fire({
                    title: '<div class="spinner-border text-primary mb-3" role="status"></div>',
                    html: '<b>Guardando herramienta...</b><br><small>Espere unos segundos mientras la IA enriquece la configuración...</small>',
                    allowOutsideClick: false,
                    showConfirmButton: false
                });

                $.ajax({
                    url: `/vendor-console/ai-agents/${agentId}/custom-tools`,
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: JSON.stringify(requestData),
                    contentType: 'application/json',
                    success: function(response) {
                        console.log('[SAVE EXCEL TOOL] Éxito:', response);
                        if (response.success) {
                            const tool = {
                                id: response.data.id,
                                uid: response.data.uid,
                                name: toolName,
                                display_name: displayName,
                                description: requestData.description,
                                tool_type: 'excel_local'
                            };
                            addToolCard(tool);
                            $('#excelConfigModal').modal('hide');

                            // Preparar mensaje con información de enriquecimiento IA
                            const enrichment = response.data?.ai_enrichment || {};
                            let message = 'La herramienta se guardó correctamente';
                            let title = 'Herramienta Creada';
                            let icon = 'success';

                            if (enrichment.performed && enrichment.success) {
                                title = 'Herramienta Creada ✨';
                                message = `La herramienta se guardó correctamente y fue enriquecida con IA en ${enrichment.duration_seconds}s.`;

                                if (enrichment.suggestions && enrichment.suggestions.length > 0) {
                                    message += '<br><br><b>Sugerencias de la IA:</b><ul class="text-left small mt-2">';
                                    enrichment.suggestions.slice(0, 3).forEach(s => {
                                        message += `<li>• ${s}</li>`;
                                    });
                                    message += '</ul>';
                                }

                                Swal.fire({
                                    icon: icon,
                                    title: title,
                                    html: message,
                                    confirmButtonText: 'Entendido'
                                });
                            } else if (enrichment.performed && !enrichment.success) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Herramienta Creada (con advertencias)',
                                    html: 'La herramienta se guardó pero el enriquecimiento con IA falló.<br><small>La herramienta funcionará normalmente, pero sin las mejoras de IA.</small>',
                                    confirmButtonText: 'Entendido'
                                });
                            } else {
                                Swal.fire({
                                    icon: icon,
                                    title: title,
                                    text: 'La herramienta se guardó correctamente',
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                            }
                        }
                    },
                    error: function(xhr) {
                        console.error('[SAVE EXCEL TOOL] Error:', xhr);
                        Swal.fire('Error', xhr.responseJSON?.message || 'Error al guardar la herramienta', 'error');
                    }
                });
            };

            const uploadExcelAndCreateTool = function() {
                const formData = new FormData();
                formData.append('excel_file', file);

                console.log('[UPLOAD EXCEL] Subiendo archivo...');

                $.ajax({
                    url: '/vendor-console/ai-agents/excel/upload',
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        console.log('[UPLOAD EXCEL] Archivo subido:', response);
                        if (response.success) {
                            saveToolToDB(agentId, response.data.uid);
                        }
                    },
                    error: function(xhr) {
                        console.error('[UPLOAD EXCEL] Error:', xhr);
                        Swal.fire('Error', xhr.responseJSON?.message || 'Error al subir el archivo Excel', 'error');
                    }
                });
            };

            if (!agentId) {
                // Primero guardar el agente para obtener el ID
                const formData = {
                    name: $('#agentName').val() || 'Agente Temporal',
                    system_prompt: $('#businessInfo').val() || '',
                    industry_type: $('#agentIndustryType').val() || 'retail',
                    is_active: 0,
                    // New fields for specialized agents
                    role_type: $('input[name="role_type"]:checked').val() || 'general',
                    custom_instructions_raw: $('#custom_instructions_raw').val() || '',
                    custom_instructions_optimized: $('#custom_instructions_optimized').val() || '',
                    fallback_config: {
                        quick_schedule: $('#fallback_quick_schedule').val() || 0,
                        quick_order: $('#fallback_quick_order').val() || 0,
                        internal_knowledge: $('#fallback_internal_knowledge').val() || 0
                    }
                };

                $.ajax({
                    url: aiAgentRoutes.store,
                    method: 'POST',
                    data: formData,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(response) {
                        if (response.success) {
                            $('#agentId').val(response.data.id);
                            agentId = response.data.id;
                            uploadExcelAndCreateTool();
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', 'No se pudo crear el agente', 'error');
                    }
                });
            } else {
                uploadExcelAndCreateTool();
            }
        }

        /**
         * Funciones auxiliares para parámetros de API
         */
        function addApiParameter() {
            const html = `
                                                                            <div class="input-group mb-2">
                                                                                <input type="text" class="form-control" placeholder="Nombre del parámetro">
                                                                                <select class="form-control" style="max-width: 120px;">
                                                                                    <option value="string">Texto</option>
                                                                                    <option value="number">Número</option>
                                                                                </select>
                                                                                <button type="button" class="btn btn-outline-danger" onclick="$(this).closest('.input-group').remove()">
                                                                                    <i class="fas fa-times"></i>
                                                                                </button>
                                                                            </div>
                                                                        `;
            $('#apiParametersList').append(html);
        }

        function addApiMappingField() {
            const html = `
                                                                            <div class="input-group mb-2">
                                                                                <input type="text" class="form-control" placeholder="Campo respuesta (ej: stock)">
                                                                                <div class="input-group-append input-group-prepend">
                                                                                    <span class="input-group-text">→</span>
                                                                                </div>
                                                                                <input type="text" class="form-control" placeholder="Nombre estándar (ej: quantity)">
                                                                                <button type="button" class="btn btn-outline-danger" onclick="$(this).closest('.input-group').remove()">
                                                                                    <i class="fas fa-times"></i>
                                                                                </button>
                                                                            </div>
                                                                        `;
            $('#apiMappingList').append(html);
        }

        function toggleApiAuthFields() {
            const authType = $('#apiAuthType').val();
            if (authType === 'none') {
                $('#apiAuthFields').hide();
            } else {
                $('#apiAuthFields').show();
            }
        }

        /**
         * Guardar datos del draft extendido con herramientas personalizadas
         */
        function saveDraftData(data) {
            localStorage.setItem('aiAgentDraft', JSON.stringify(data));
        }

        /**
         * Obtener datos del draft extendido
         */
        function getDraftData() {
            const draft = localStorage.getItem('aiAgentDraft');
            return draft ? JSON.parse(draft) : null;
        }

        // Cargar herramientas guardadas al mostrar el paso 3
        const originalGoToStep = goToStep;
        goToStep = function (step) {
            originalGoToStep(step);

            if (step === 3) {
                loadCustomTools();
            }
        };

        /**
         * Cargar herramientas personalizadas desde el draft
         */
        function loadCustomTools() {
            // Evitar carga duplicada
            if (customToolsLoaded) return;

            const draft = getDraftData();
            if (draft && draft.customTools) {
                $('#toolsList').empty();
                customTools = [];
                draft.customTools.forEach(tool => {
                    addToolCard(tool);
                });
                customToolsLoaded = true;
            }
        }

        /**
         * Extender saveDraft para incluir herramientas personalizadas
         */
        const originalSaveDraft = saveDraft;
        saveDraft = function (callback) {
            // Llamar al saveDraft original con el callback
            originalSaveDraft(callback);

            // Agregar herramientas personalizadas
            const draft = getDraftData() || {};
            draft.customTools = customTools;

            // Guardar credenciales de Google Sheets si existen
            if (googleSheetsCredentials) {
                if (!draft.googleSheetsConfig) {
                    draft.googleSheetsConfig = {};
                }
                draft.googleSheetsConfig.credentials = googleSheetsCredentials;
            }

            saveDraftData(draft);
        };
    </script>
@endpush

@push('head')
    <style>
        /* Stepper Progress Indicator */
        .stepper-wrapper {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
            position: relative;
            padding: 0 1rem;
        }

        .stepper-item {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
        }

        .stepper-item::before {
            position: absolute;
            content: "";
            border-bottom: 2px solid #dee2e6;
            width: 100%;
            top: 20px;
            left: -50%;
            z-index: 2;
        }

        .stepper-item:first-child::before {
            display: none;
        }

        .stepper-item::after {
            position: absolute;
            content: "";
            border-bottom: 2px solid #dee2e6;
            width: 100%;
            top: 20px;
            left: 50%;
            z-index: 2;
        }

        .stepper-item:last-child::after {
            display: none;
        }

        .stepper-item.completed::after {
            border-bottom: 2px solid #28a745;
        }

        .stepper-item .step-counter {
            position: relative;
            z-index: 5;
            display: flex;
            justify-content: center;
            align-items: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #dee2e6;
            color: #6c757d;
            font-weight: bold;
            margin-bottom: 6px;
            transition: all 0.3s ease;
        }

        .stepper-item.active .step-counter {
            background: #28a745;
            color: #fff;
        }

        .stepper-item.completed .step-counter {
            background: #28a745;
            color: #fff;
        }

        .stepper-item.completed .step-counter::before {
            content: "✓";
            font-size: 1rem;
        }

        .step-name {
            font-size: 0.75rem;
            font-weight: 600;
            text-align: center;
            color: #6c757d;
            text-transform: uppercase;
        }

        .stepper-item.active .step-name {
            color: #28a745;
        }

        @media (max-width: 768px) {
            .stepper-wrapper {
                padding: 0 0.5rem;
            }

            .step-name {
                font-size: 0.65rem;
            }

            .stepper-item .step-counter {
                width: 32px;
                height: 32px;
                font-size: 0.9rem;
            }
        }

        /* Tool styles */
        .tool-config-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            background: #fff;
        }

        .tool-config-card .tool-icon {
            font-size: 2rem;
            margin-right: 0.5rem;
        }

        .data-source-toggle .btn {
            flex: 1;
            border-radius: 8px;
        }

        .data-source-toggle .btn.active {
            font-weight: 600;
        }

        .connection-status.gs-connected {
            color: #28a745;
        }

        .tool-type-card {
            border: 2px solid #dee2e6;
            transition: all 0.3s;
        }

        .tool-type-card:hover {
            border-color: #007bff;
            transform: translateY(-5px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .tool-card {
            transition: all 0.3s;
            cursor: pointer;
        }

        .tool-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .integration-card {
            border: 2px solid #dee2e6;
            transition: all 0.3s;
            cursor: pointer;
            height: 100%;
        }

        .integration-card:hover {
            border-color: #ffc107;
            transform: translateY(-5px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .integration-card.selected {
            border-color: #28a745;
            background-color: #f0fff4;
        }

        /* Modal fixes */
        .modal {
            background-color: transparent !important;
        }

        .modal .modal-dialog {
            background-color: transparent !important;
        }

        .modal .modal-content {
            background-color: #fff;
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.5);
        }
    </style>
@endpush
{{-- Instruction Optimizer Modal --}}
@include('vendor.ai-agents.partials.instruction-optimizer-modal')
