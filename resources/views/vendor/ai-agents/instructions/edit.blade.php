@extends('layouts.app')

@section('title', "Optimizar Instrucciones - {$agent->name ?? 'Agente IA'}")

@section('content')
<div class="container-fluid" x-data="instructionOptimizer()">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Optimizar Instrucciones del Agente</h1>
                <a href="{{ route('vendor.ai-agent.edit', $agent->id) }}"
                   class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Agente
                </a>
            </div>
        </div>
    </div>

    <!-- Alertas -->
    <div x-show="alert.show" class="alert mb-4"
         :class="{
             'alert-success': alert.type === 'success',
             'alert-danger': alert.type === 'error',
             'alert-warning': alert.type === 'warning',
             'alert-info': alert.type === 'info'
         }" x-text="alert.message">
    </div>

    <!-- Información del Agente -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="card-title">{{ $agent->name ?? 'Agente IA' }}</h5>
                    <p class="text-muted mb-0">
                        <strong>Tipo:</strong> {{ $agent->role_type ? ucfirst($agent->role_type) : 'General' }} |
                        <strong>Industria:</strong> {{ $agent->industry_type ? ucfirst($agent->industry_type) : 'Personalizada' }}
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <span class="badge bg-secondary">
                        Versión de optimización: {{ $agent->optimization_version ?? 0 }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario de Optimización -->
    <div class="row">
        <!-- Columna Izquierda: Editor de Instrucciones -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs">
                        <li class="nav-item">
                            <button class="nav-link active"
                                    :class="{ 'active': tab === 'raw' }"
                                    @click="tab = 'raw'">
                                <i class="fas fa-edit"></i> Instrucciones Originales
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link"
                                    :class="{ 'active': tab === 'optimized' }"
                                    @click="tab = 'optimized'"
                                    :disabled="!optimizedInstructions">
                                <i class="fas fa-magic"></i> Optimizadas
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <!-- Editor de Instrucciones Crudas -->
                    <div x-show="tab === 'raw'">
                        <label class="form-label">
                            Escribe las instrucciones en lenguaje natural
                        </label>
                        <textarea x-model="rawInstructions"
                                  class="form-control"
                                  rows="15"
                                  placeholder="Escribe aquí las instrucciones que deseas que tu agente IA siga...

Ejemplo:
Cuando un cliente pregunte por precios, ofrécele un descuento del 10% si es su primera compra.
Si no tenemos stock de un producto, sugiere alternativas similares.
Para quejas, muestra empatía y ofrece una solución inmediata."
                                  :disabled="isOptimizing"></textarea>

                        <div class="mt-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <span x-text="rawInstructions.length"></span> caracteres
                                </small>
                                <button @click="optimizeInstructions()"
                                        class="btn btn-primary"
                                        :disabled="isOptimizing || rawInstructions.length < 10">
                                    <i class="fas fa-magic"></i>
                                    <span x-text="isOptimizing ? 'Optimizando...' : 'Optimizar con IA'"></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Editor de Instrucciones Optimizadas -->
                    <div x-show="tab === 'optimized'" x-cloak>
                        <label class="form-label">
                            Instrucciones Optimizadas por IA
                        </label>
                        <div x-show="optimizedInstructions" class="position-relative">
                            <textarea x-model="optimizedInstructions"
                                      class="form-control"
                                      rows="15"
                                      style="font-family: monospace; font-size: 13px;"></textarea>

                            <!-- Confianza y Score -->
                            <div x-show="confidenceScore > 0" class="mt-3">
                                <div class="d-flex align-items-center">
                                    <span class="me-2">Confianza:</span>
                                    <div class="progress flex-grow-1" style="height: 8px;">
                                        <div class="progress-bar"
                                             :class="{
                                                 'bg-success': confidenceScore >= 80,
                                                 'bg-warning': confidenceScore >= 50 && confidenceScore < 80,
                                                 'bg-danger': confidenceScore < 50
                                             }"
                                             :style="'width: ' + confidenceScore + '%'"></div>
                                    </div>
                                    <span class="ms-2" x-text="confidenceScore + '%'"></span>
                                </div>
                            </div>
                        </div>

                        <div x-show="!optimizedInstructions" class="text-center text-muted py-5">
                            <i class="fas fa-magic fa-3x mb-3"></i>
                            <p>Aún no has optimizado las instrucciones.</p>
                            <p>Haz clic en "Optimizar con IA" para comenzar.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Columna Derecha: Preview y Análisis -->
        <div class="col-lg-6 mb-4">
            <!-- Tabs de Análisis -->
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs">
                        <li class="nav-item">
                            <button class="nav-link active"
                                    :class="{ 'active': analysisTab === 'preview' }"
                                    @click="analysisTab = 'preview'">
                                <i class="fas fa-eye"></i> Preview
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link"
                                    :class="{ 'active': analysisTab === 'suggestions' }"
                                    @click="analysisTab = 'suggestions'"
                                    :disabled="!suggestions.length">
                                <i class="fas fa-lightbulb"></i> Sugerencias
                                <span x-show="suggestions.length" class="badge bg-secondary ms-1" x-text="suggestions.length"></span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link"
                                    :class="{ 'active': analysisTab === 'intents' }"
                                    @click="analysisTab = 'intents'"
                                    :disabled="!detectedIntents.length">
                                <i class="fas fa-brain"></i> Intenciones
                                <span x-show="detectedIntents.length" class="badge bg-secondary ms-1" x-text="detectedIntents.length"></span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link"
                                    :class="{ 'active': analysisTab === 'tools' }"
                                    @click="analysisTab = 'tools'"
                                    :disabled="!toolRecommendations.length">
                                <i class="fas fa-tools"></i> Herramientas
                                <span x-show="toolRecommendations.length" class="badge bg-secondary ms-1" x-text="toolRecommendations.length"></span>
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <!-- Preview Antes/Después -->
                    <div x-show="analysisTab === 'preview'">
                        <div x-show="!previewRaw && !previewOptimized" class="text-center text-muted py-5">
                            <i class="fas fa-eye fa-3x mb-3"></i>
                            <p>El preview aparecerá después de optimizar las instrucciones.</p>
                        </div>

                        <div x-show="previewRaw || previewOptimized">
                            <div class="mb-3">
                                <h6 class="text-muted text-uppercase small">Antes</h6>
                                <div class="card bg-light">
                                    <div class="card-body p-3">
                                        <pre class="mb-0" style="white-space: pre-wrap; font-size: 13px;" x-text="previewRaw"></pre>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <h6 class="text-muted text-uppercase small">Después</h6>
                                <div class="card bg-success bg-opacity-10">
                                    <div class="card-body p-3">
                                        <pre class="mb-0" style="white-space: pre-wrap; font-size: 13px;" x-text="previewOptimized"></pre>
                                    </div>
                                </div>
                            </div>

                            <div x-show="optimizationMetadata" class="small text-muted">
                                <i class="fas fa-info-circle"></i>
                                Modelo: <span x-text="optimizationMetadata.model"></span> |
                                Tokens: <span x-text="optimizationMetadata.tokens || 0"></span> |
                                <span x-text="optimizationMetadata.timestamp"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Sugerencias -->
                    <div x-show="analysisTab === 'suggestions'">
                        <div x-show="!suggestions.length" class="text-center text-muted py-5">
                            <i class="fas fa-lightbulb fa-3x mb-3"></i>
                            <p>No hay sugerencias disponibles aún.</p>
                        </div>

                        <ul class="list-group" x-show="suggestions.length">
                            <template x-for="suggestion in suggestions" :key="suggestion">
                                <li class="list-group-item">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <span x-text="suggestion"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <!-- Intenciones Detectadas -->
                    <div x-show="analysisTab === 'intents'">
                        <div x-show="!detectedIntents.length" class="text-center text-muted py-5">
                            <i class="fas fa-brain fa-3x mb-3"></i>
                            <p>No se han detectado intenciones aún.</p>
                        </div>

                        <div class="row" x-show="detectedIntents.length">
                            <template x-for="intent in detectedIntents" :key="intent">
                                <div class="col-md-6 mb-3">
                                    <div class="card">
                                        <div class="card-body p-3">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-bullseye text-primary me-2"></i>
                                                <strong x-text="intent"></strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Herramientas Recomendadas -->
                    <div x-show="analysisTab === 'tools'">
                        <div x-show="!toolRecommendations.length" class="text-center text-muted py-5">
                            <i class="fas fa-tools fa-3x mb-3"></i>
                            <p>No hay herramientas recomendadas aún.</p>
                        </div>

                        <ul class="list-group" x-show="toolRecommendations.length">
                            <template x-for="tool in toolRecommendations" :key="tool">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-toolbox text-primary me-2"></i>
                                        <strong x-text="tool"></strong>
                                    </div>
                                    <span class="badge bg-primary">Recomendada</span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>

                <!-- Acciones -->
                <div class="card-footer">
                    <div class="d-flex justify-content-between">
                        <button @click="discardOptimized()"
                                class="btn btn-outline-danger"
                                :disabled="!optimizedInstructions || isSaving">
                            <i class="fas fa-trash"></i> Descartar
                        </button>
                        <button @click="saveOptimized()"
                                class="btn btn-success"
                                :disabled="!optimizedInstructions || isSaving">
                            <i class="fas fa-save"></i>
                            <span x-text="isSaving ? 'Guardando...' : 'Guardar Optimización'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function instructionOptimizer() {
    return {
        tab: 'raw',
        analysisTab: 'preview',
        rawInstructions: @js($agent->custom_instructions_raw ?? ''),
        optimizedInstructions: '',
        previewRaw: '',
        previewOptimized: '',
        confidenceScore: 0,
        suggestions: [],
        detectedIntents: [],
        toolRecommendations: [],
        optimizationMetadata: null,
        isOptimizing: false,
        isSaving: false,
        alert: {
            show: false,
            type: 'info',
            message: ''
        },

        showAlert(type, message) {
            this.alert = { show: true, type, message };
            setTimeout(() => this.alert.show = false, 5000);
        },

        async optimizeInstructions() {
            if (this.rawInstructions.length < 10) {
                this.showAlert('warning', 'Las instrucciones deben tener al menos 10 caracteres.');
                return;
            }

            this.isOptimizing = true;

            try {
                const response = await fetch('{{ route('vendor.ai-agent-instructions.optimize', $agent->uid) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        raw_instructions: this.rawInstructions,
                        role_type: '{{ $agent->role_type ?? 'general' }}'
                    })
                });

                const data = await response.json();

                if (data.success) {
                    this.optimizedInstructions = data.data.optimized;
                    this.confidenceScore = data.data.confidence_score || 0;
                    this.suggestions = data.data.suggestions || [];
                    this.detectedIntents = data.data.detected_intents || [];
                    this.toolRecommendations = data.data.tool_recommendations || [];
                    this.optimizationMetadata = data.data.metadata || {};

                    if (data.data.preview) {
                        this.previewRaw = data.data.preview.raw || '';
                        this.previewOptimized = data.data.preview.optimized || '';
                    }

                    this.tab = 'optimized';
                    this.showAlert('success', 'Instrucciones optimizadas correctamente.');
                } else {
                    this.showAlert('error', data.error || 'Error al optimizar.');
                }
            } catch (error) {
                console.error(error);
                this.showAlert('error', 'Error de conexión al optimizar.');
            } finally {
                this.isOptimizing = false;
            }
        },

        async saveOptimized() {
            if (!this.optimizedInstructions) {
                this.showAlert('warning', 'No hay instrucciones optimizadas para guardar.');
                return;
            }

            this.isSaving = true;

            try {
                const response = await fetch('{{ route('vendor.ai-agent-instructions.save', $agent->uid) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        raw_instructions: this.rawInstructions,
                        optimized_instructions: this.optimizedInstructions,
                        metadata: this.optimizationMetadata
                    })
                });

                const data = await response.json();

                if (data.success) {
                    this.showAlert('success', 'Instrucciones guardadas correctamente.');
                } else {
                    this.showAlert('error', data.error || 'Error al guardar.');
                }
            } catch (error) {
                console.error(error);
                this.showAlert('error', 'Error de conexión al guardar.');
            } finally {
                this.isSaving = false;
            }
        },

        async discardOptimized() {
            if (!confirm('¿Estás seguro de descartar las instrucciones optimizadas?')) {
                return;
            }

            try {
                const response = await fetch('{{ route('vendor.ai-agent-instructions.discard', $agent->uid) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    this.optimizedInstructions = '';
                    this.previewRaw = '';
                    this.previewOptimized = '';
                    this.confidenceScore = 0;
                    this.suggestions = [];
                    this.detectedIntents = [];
                    this.toolRecommendations = [];
                    this.optimizationMetadata = null;
                    this.tab = 'raw';
                    this.showAlert('info', 'Instrucciones descartadas.');
                } else {
                    this.showAlert('error', data.error || 'Error al descartar.');
                }
            } catch (error) {
                console.error(error);
                this.showAlert('error', 'Error de conexión al descartar.');
            }
        }
    };
}
</script>
@endpush
@endsection
