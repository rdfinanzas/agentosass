@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="container-fluid" id="industriesApp">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">
                            <i class="fas fa-industry text-primary"></i>
                            Gestión de Industrias
                        </h3>
                        <div>
                            <button id="btnClearCache" class="btn btn-warning btn-sm mr-2">
                                <i class="fas fa-sync"></i> Limpiar Cache
                            </button>
                            <button id="btnCreateIndustry" class="btn btn-success btn-sm">
                                <i class="fas fa-plus"></i> Nueva Industria
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Alertas -->
                        <div id="alertBox" class="alert mb-3" style="display: none;">
                            <span id="alertMessage"></span>
                        </div>

                        <p class="text-muted mb-4">
                            Administra las industrias disponibles para los agentes AI. 
                            Cada industria puede tener un prompt específico que guíe el comportamiento de la IA.
                        </p>

                        <div id="industriesLoading" class="text-center py-5">
                            <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                            <p class="text-muted mt-2">Cargando industrias...</p>
                        </div>

                        <div class="row" id="industriesList"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Industry -->
<div class="modal fade" id="industryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="industryModalTitle">Crear Industria</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="industryForm">
                    <input type="hidden" id="industryMode" value="create">
                    <div class="mb-3">
                        <label>Key (identificador único)</label>
                        <input type="text" class="form-control" id="industryKey" required pattern="[a-z0-9_]+" placeholder="ej: farmacia">
                        <small class="text-muted">Solo minúsculas, números y guiones bajos. No se puede cambiar después.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label>Nombre</label>
                                <input type="text" class="form-control" id="industryName" required placeholder="ej: Farmacia">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label>Icono (emoji)</label>
                                <input type="text" class="form-control" id="industryIcon" maxlength="10" value="🔧">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Descripción</label>
                        <textarea class="form-control" id="industryDescription" rows="2" required placeholder="Descripción de la industria..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Prompt del Sistema</label>
                        <textarea class="form-control" id="industryPrompt" rows="8" placeholder="Instrucciones específicas para la IA sobre esta industria...

Ejemplo:
Eres un asistente de farmacia. Tu objetivo es ayudar a los clientes con:
- Consulta de medicamentos y disponibilidad
- Información sobre obras sociales
- Precios y promociones
- Nunca des consejos médicos, siempre deriva al farmacéutico"></textarea>
                        <small class="text-muted">Este prompt se usará como contexto adicional para los agentes de esta industria.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Orden</label>
                                <input type="number" class="form-control" id="industrySortOrder" value="99">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3 pt-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="industryIsActive" checked>
                                    <label class="form-check-label">Activo (visible para vendors)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnSaveIndustry" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Delete -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Eliminación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>¿Eliminar la industria "<strong id="deleteItemName"></strong>"?</p>
                <p class="text-danger">Esta acción no se puede deshacer. Los agentes que usen esta industria no se verán afectados, pero no podrán seleccionarse esta industria para nuevos agentes.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnConfirmDelete" class="btn btn-danger">Eliminar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(function() {
    const app = {
        data: { industries: {} },
        isSaving: false,
        deleteTarget: null,

        init() {
            this.bindEvents();
            this.loadData();
        },

        bindEvents() {
            $('#btnClearCache').on('click', () => this.clearCache());
            $('#btnCreateIndustry').on('click', () => this.openCreateModal());
            $('#btnSaveIndustry').on('click', () => this.saveIndustry());
            $('#btnConfirmDelete').on('click', () => this.confirmDelete());
        },

        alert(type, msg) {
            $('#alertBox').removeClass('alert-success alert-danger alert-warning')
                .addClass(`alert-${type}`).show();
            $('#alertMessage').text(msg);
            setTimeout(() => $('#alertBox').fadeOut(), 5000);
        },

        async loadData() {
            try {
                $('#industriesLoading').show();
                $('#industriesList').empty();
                
                const res = await fetch('{{ route("admin.industries.list") }}');
                const json = await res.json();
                
                if (json.success) {
                    this.data.industries = json.data || {};
                    this.renderIndustries();
                }
            } catch (e) {
                this.alert('error', 'Error cargando datos');
            } finally {
                $('#industriesLoading').hide();
            }
        },

        renderIndustries() {
            const keys = Object.keys(this.data.industries);
            
            if (keys.length === 0) {
                $('#industriesList').html(`
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-industry fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No hay industrias configuradas</p>
                        <button class="btn btn-primary" onclick="$('#btnCreateIndustry').click()">
                            Crear primera industria
                        </button>
                    </div>
                `);
                return;
            }

            let html = '';
            keys.forEach(key => {
                const i = this.data.industries[key];
                const active = i.is_active ? 'checked' : '';
                const border = i.is_active ? 'border-success' : 'border-secondary';
                const opacity = !i.is_active ? 'opacity-50' : '';
                const hasPrompt = i.prompt ? '<span class="badge bg-info ms-2"><i class="fas fa-robot"></i> Prompt</span>' : '';
                const promptPreview = i.prompt ? `<small class="d-block text-truncate text-muted mt-1" style="max-width: 300px;">${i.prompt.substring(0, 50)}...</small>` : '';

                html += `
                <div class="col-md-6 mb-3">
                    <div class="card ${border} ${opacity} h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="d-flex">
                                    <div class="me-3" style="font-size:2.5rem">${i.icon}</div>
                                    <div>
                                        <h5 class="mb-1">${i.name} ${hasPrompt}</h5>
                                        <p class="small text-muted mb-1">${i.description}</p>
                                        ${promptPreview}
                                        <small class="text-muted">Key: <code>${key}</code></small>
                                    </div>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input toggle-industry" type="checkbox" data-key="${key}" ${active} title="Activar/Desactivar">
                                </div>
                            </div>
                            <hr class="my-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">Orden: ${i.sort_order || 99}</small>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary edit-industry" data-key="${key}">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger delete-industry" data-key="${key}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;
            });

            $('#industriesList').html(html);

            // Bind events
            $('.toggle-industry').on('change', (e) => {
                const key = $(e.currentTarget).data('key');
                this.toggleIndustry(key, e.currentTarget.checked);
            });
            $('.edit-industry').on('click', (e) => this.openEditModal($(e.currentTarget).data('key')));
            $('.delete-industry').on('click', (e) => this.openDeleteModal($(e.currentTarget).data('key')));
        },

        openCreateModal() {
            $('#industryModalTitle').text('Crear Industria');
            $('#industryMode').val('create');
            $('#industryKey').val('').prop('readonly', false);
            $('#industryName').val('');
            $('#industryDescription').val('');
            $('#industryIcon').val('🔧');
            $('#industryPrompt').val('');
            $('#industrySortOrder').val(99);
            $('#industryIsActive').prop('checked', true);
            $('#industryModal').modal('show');
        },

        openEditModal(key) {
            const i = this.data.industries[key];
            
            $('#industryModalTitle').text('Editar Industria: ' + i.name);
            $('#industryMode').val('edit');
            $('#industryKey').val(key).prop('readonly', true);
            $('#industryName').val(i.name);
            $('#industryDescription').val(i.description);
            $('#industryIcon').val(i.icon);
            $('#industryPrompt').val(i.prompt || '');
            $('#industrySortOrder').val(i.sort_order || 99);
            $('#industryIsActive').prop('checked', i.is_active);
            
            $('#industryModal').modal('show');
        },

        async saveIndustry() {
            if (this.isSaving) return;
            
            const mode = $('#industryMode').val();
            const key = $('#industryKey').val().trim();
            
            if (!key || !$('#industryName').val().trim() || !$('#industryDescription').val().trim()) {
                this.alert('error', 'Complete todos los campos requeridos');
                return;
            }
            
            const payload = {
                name: $('#industryName').val().trim(),
                description: $('#industryDescription').val().trim(),
                icon: $('#industryIcon').val().trim(),
                prompt: $('#industryPrompt').val().trim(),
                sort_order: parseInt($('#industrySortOrder').val()) || 99,
                is_active: $('#industryIsActive').is(':checked')
            };
            
            this.isSaving = true;
            $('#btnSaveIndustry').html('<i class="fas fa-spinner fa-spin"></i> Guardando...');
            
            try {
                let url, method;
                if (mode === 'create') {
                    url = '{{ route("admin.industries.create") }}';
                    method = 'POST';
                    payload.key = key;
                } else {
                    url = '{{ route("admin.industries.update", ["industry" => "__key__"]) }}'.replace('__key__', key);
                    method = 'PUT';
                }
                
                const res = await fetch(url, {
                    method,
                    headers: { 
                        'Content-Type': 'application/json', 
                        'X-CSRF-TOKEN': '{{ csrf_token() }}' 
                    },
                    body: JSON.stringify(payload)
                });
                
                const json = await res.json();
                
                if (json.success) {
                    this.alert('success', json.message);
                    $('#industryModal').modal('hide');
                    await this.loadData();
                } else {
                    this.alert('error', json.message);
                }
            } catch (e) { 
                this.alert('error', 'Error al guardar'); 
            } finally { 
                this.isSaving = false; 
                $('#btnSaveIndustry').html('Guardar'); 
            }
        },

        openDeleteModal(key) {
            this.deleteTarget = key;
            $('#deleteItemName').text(this.data.industries[key].name);
            $('#deleteModal').modal('show');
        },

        async confirmDelete() {
            if (!this.deleteTarget || this.isSaving) return;
            
            this.isSaving = true;
            $('#btnConfirmDelete').html('<i class="fas fa-spinner fa-spin"></i>');
            
            try {
                const res = await fetch('{{ route("admin.industries.delete", ["industry" => "__key__"]) }}'.replace('__key__', this.deleteTarget), {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                
                const json = await res.json();
                
                if (json.success) {
                    this.alert('success', json.message);
                    $('#deleteModal').modal('hide');
                    await this.loadData();
                } else {
                    this.alert('error', json.message);
                }
            } catch (e) { 
                this.alert('error', 'Error al eliminar'); 
            } finally { 
                this.isSaving = false; 
                $('#btnConfirmDelete').html('Eliminar'); 
                this.deleteTarget = null; 
            }
        },

        async toggleIndustry(key, isActive) {
            try {
                const res = await fetch('{{ route("admin.industries.toggle", ["industry" => "__key__"]) }}'.replace('__key__', key), {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}' 
                    },
                    body: JSON.stringify({ is_active: isActive })
                });
                
                const json = await res.json();
                
                if (json.success) {
                    this.alert('success', json.message);
                    this.data.industries[key].is_active = isActive;
                    this.renderIndustries();
                } else {
                    this.alert('error', json.message);
                    this.renderIndustries(); // Revertir cambio visual
                }
            } catch (e) {
                this.alert('error', 'Error al cambiar estado');
                this.renderIndustries();
            }
        },

        async clearCache() {
            try {
                const res = await fetch('{{ route("admin.ai-config.clear-cache") }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const json = await res.json();
                this.alert(json.success ? 'success' : 'error', json.message);
                if (json.success) await this.loadData();
            } catch (e) { 
                this.alert('error', 'Error al limpiar caché'); 
            }
        }
    };
    
    app.init();
});
</script>
@endpush
