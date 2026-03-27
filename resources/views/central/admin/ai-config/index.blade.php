@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="container-fluid" id="aiConfigApp">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-sliders-h text-success"></i>
                            Configuración del Sistema AI
                        </h3>
                        <div class="card-tools">
                            <button id="btnClearCache" class="btn btn-warning btn-sm">
                                <i class="fas fa-sync"></i> Limpiar Cache
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Alertas -->
                        <div id="alertBox" class="alert mb-3" style="display: none;">
                            <span id="alertMessage"></span>
                        </div>

                        <!-- Tabs -->
                        <ul class="nav nav-tabs mb-4" id="configTabs">
                            <li class="nav-item">
                                <a class="nav-link active" href="#" data-tab="roles"><i class="fas fa-user-tag"></i> Roles</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#" data-tab="industries"><i class="fas fa-industry"></i> Industrias</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#" data-tab="features"><i class="fas fa-star"></i> Features</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#" data-tab="plans"><i class="fas fa-credit-card"></i> Planes</a>
                            </li>
                        </ul>

                        <!-- Tab Roles -->
                        <div id="tab-roles" class="tab-content">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <p class="text-muted mb-0">Define qué roles de agentes AI están disponibles.</p>
                                <button id="btnCreateRole" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Crear Rol</button>
                            </div>
                            <div id="rolesLoading" class="text-center py-5">
                                <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                                <p class="text-muted mt-2">Cargando...</p>
                            </div>
                            <div class="row" id="rolesList"></div>
                            <div class="mt-3">
                                <button id="btnSaveRoles" class="btn btn-primary" disabled><i class="fas fa-save"></i> Guardar</button>
                            </div>
                        </div>

                        <!-- Tab Industries -->
                        <div id="tab-industries" class="tab-content" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <p class="text-muted mb-0">Define qué industrias están disponibles.</p>
                                <button id="btnCreateIndustry" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Crear Industria</button>
                            </div>
                            <div id="industriesLoading" class="text-center py-5">
                                <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                            </div>
                            <div class="row" id="industriesList"></div>
                        </div>

                        <!-- Tab Features -->
                        <div id="tab-features" class="tab-content" style="display: none;">
                            <p class="text-muted mb-3">Define qué características están disponibles.</p>
                            <div id="featuresLoading" class="text-center py-5">
                                <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                            </div>
                            <div class="row" id="featuresList"></div>
                            <div class="mt-3">
                                <button id="btnSaveFeatures" class="btn btn-primary" disabled><i class="fas fa-save"></i> Guardar</button>
                            </div>
                        </div>

                        <!-- Tab Plans -->
                        <div id="tab-plans" class="tab-content" style="display: none;">
                            <p class="text-muted mb-3">Define features disponibles según el plan. <code>-1</code> = ilimitado.</p>
                            <div id="plansLoading" class="text-center py-5">
                                <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                            </div>
                            <div class="row" id="plansList"></div>
                            <div class="mt-3">
                                <button id="btnSavePlans" class="btn btn-primary" disabled><i class="fas fa-save"></i> Guardar</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Role -->
<div class="modal fade" id="roleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="roleModalTitle">Crear Rol</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="roleForm">
                    <input type="hidden" id="roleMode" value="create">
                    <div class="mb-3">
                        <label>Key (identificador único)</label>
                        <input type="text" class="form-control" id="roleKey" required pattern="[a-z0-9_]+">
                        <small class="text-muted">Solo minúsculas, números y guiones bajos</small>
                    </div>
                    <div class="mb-3">
                        <label>Nombre</label>
                        <input type="text" class="form-control" id="roleName" required>
                    </div>
                    <div class="mb-3">
                        <label>Descripción (corta - para tarjetas)</label>
                        <textarea class="form-control" id="roleDescription" rows="2" required></textarea>
                        <small class="text-muted">Descripción breve que se muestra en las tarjetas de selección</small>
                    </div>
                    <div class="mb-3">
                        <label>Descripción Detallada (para el panel del vendor)</label>
                        <textarea class="form-control" id="roleDetailedDescription" rows="3" placeholder="Descripción más extensa que se muestra al seleccionar el rol..."></textarea>
                        <small class="text-muted">Descripción completa que ve el vendor al seleccionar el rol</small>
                    </div>
                    <div class="mb-3">
                        <label>Icono (emoji)</label>
                        <input type="text" class="form-control" id="roleIcon" maxlength="10" value="🤖">
                    </div>
                    <div class="mb-3">
                        <label>Color</label>
                        <input type="color" class="form-control form-control-color" id="roleColor" value="#6b7280">
                    </div>
                    <div class="mb-3">
                        <label>Prompt del Sistema (opcional)</label>
                        <textarea class="form-control" id="rolePrompt" rows="4" placeholder="Instrucciones específicas para la IA sobre este rol..."></textarea>
                        <small class="text-muted">Este prompt define la personalidad y comportamiento del agente.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Orden</label>
                                <input type="number" class="form-control" id="roleSortOrder" value="99">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3 pt-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="roleIsActive" checked>
                                    <label class="form-check-label">Activo</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnSaveRole" class="btn btn-primary">Guardar</button>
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
                        <input type="text" class="form-control" id="industryKey" required pattern="[a-z0-9_]+">
                        <small class="text-muted">Solo minúsculas, números y guiones bajos</small>
                    </div>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label>Nombre</label>
                                <input type="text" class="form-control" id="industryName" required>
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
                        <textarea class="form-control" id="industryDescription" rows="2" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Prompt del Sistema (opcional)</label>
                        <textarea class="form-control" id="industryPrompt" rows="6" placeholder="Instrucciones específicas para la IA sobre esta industria..."></textarea>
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
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="industryIsActive" checked>
                                    <label class="form-check-label">Activo</label>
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
                <p>¿Eliminar <span id="deleteType">el rol</span> "<strong id="deleteItemName"></strong>"?</p>
                <p class="text-danger">Esta acción no se puede deshacer.</p>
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
        data: { roles: {}, industries: {}, features: {}, plans: {} },
        isSaving: false,
        deleteTarget: null,

        init() {
            this.bindEvents();
            this.loadData();
        },

        bindEvents() {
            $('#configTabs .nav-link').on('click', (e) => {
                e.preventDefault();
                const tab = $(e.currentTarget).data('tab');
                this.switchTab(tab);
            });

            $('#btnClearCache').on('click', () => this.clearCache());
            $('#btnCreateRole').on('click', () => this.openRoleModal());
            $('#btnSaveRole').on('click', () => this.saveRole());
            $('#btnSaveRoles').on('click', () => this.saveRoles());
            $('#btnCreateIndustry').on('click', () => this.openIndustryModal());
            $('#btnSaveIndustry').on('click', () => this.saveIndustry());
            $('#btnSaveFeatures').on('click', () => this.saveFeatures());
            $('#btnSavePlans').on('click', () => this.savePlans());
            $('#btnConfirmDelete').on('click', () => this.confirmDelete());
        },

        switchTab(tab) {
            $('#configTabs .nav-link').removeClass('active');
            $(`#configTabs .nav-link[data-tab="${tab}"]`).addClass('active');
            $('.tab-content').hide();
            $(`#tab-${tab}`).show();
        },

        deleteTarget: null,
        deleteType: null,

        alert(type, msg) {
            $('#alertBox').removeClass('alert-success alert-danger alert-warning')
                .addClass(`alert-${type}`).show();
            $('#alertMessage').text(msg);
            setTimeout(() => $('#alertBox').fadeOut(), 5000);
        },

        async loadData() {
            try {
                const res = await fetch('{{ route("admin.ai-config.get") }}');
                const json = await res.json();
                if (json.success) {
                    this.data.roles = json.data.roles || {};
                    this.data.industries = json.data.industries || {};
                    this.data.features = json.data.features || {};
                    this.data.plans = json.data.plans || {};
                    this.renderAll();
                }
            } catch (e) {
                this.alert('error', 'Error cargando datos');
            }
        },

        renderAll() {
            this.renderRoles();
            this.renderIndustries();
            this.renderFeatures();
            this.renderPlans();
        },

        renderRoles() {
            $('#rolesLoading').hide();
            const keys = Object.keys(this.data.roles);
            if (keys.length === 0) {
                $('#rolesList').html('<div class="col-12 text-center"><p class="text-muted">No hay roles</p></div>');
                return;
            }

            let html = '';
            keys.forEach(key => {
                const r = this.data.roles[key];
                const active = r.is_active ? 'checked' : '';
                const border = r.is_active ? 'border-success' : '';
                const opacity = !r.is_active ? 'opacity-50' : '';
                const hasPrompt = r.prompt ? '<span class="badge bg-info ms-1">Prompt</span>' : '';

                html += `<div class="col-md-6 mb-3">
                    <div class="card ${border} ${opacity}">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="me-3" style="font-size:2rem">${r.icon}</div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6>${r.name} ${hasPrompt}</h6>
                                            <p class="small text-muted">${r.description}</p>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-outline-primary edit-role" data-key="${key}"><i class="fas fa-edit"></i></button>
                                            <button class="btn btn-sm btn-outline-danger delete-role" data-key="${key}"><i class="fas fa-trash"></i></button>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input toggle-role" type="checkbox" data-key="${key}" ${active}>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-6">
                                            <input type="number" class="form-control form-control-sm sort-role" data-key="${key}" value="${r.sort_order||99}" placeholder="Orden">
                                        </div>
                                        <div class="col-6">
                                            <input type="color" class="form-control form-control-color color-role" data-key="${key}" value="${r.color||'#6b7280'}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;
            });

            $('#rolesList').html(html);
            $('#btnSaveRoles').prop('disabled', false);

            $('.edit-role').on('click', (e) => this.openEditRole($(e.currentTarget).data('key')));
            $('.delete-role').on('click', (e) => this.openDeleteRole($(e.currentTarget).data('key')));
            $('.toggle-role').on('change', (e) => {
                const key = $(e.currentTarget).data('key');
                this.data.roles[key].is_active = e.currentTarget.checked;
                this.renderRoles();
            });
            $('.sort-role').on('change', (e) => {
                const key = $(e.currentTarget).data('key');
                this.data.roles[key].sort_order = parseInt(e.currentTarget.value);
            });
            $('.color-role').on('change', (e) => {
                const key = $(e.currentTarget).data('key');
                this.data.roles[key].color = e.currentTarget.value;
                this.renderRoles();
            });
        },

        renderIndustries() {
            $('#industriesLoading').hide();
            const keys = Object.keys(this.data.industries);
            if (keys.length === 0) {
                $('#industriesList').html('<div class="col-12 text-center"><p class="text-muted">No hay industrias</p></div>');
                return;
            }

            let html = '';
            keys.forEach(key => {
                const i = this.data.industries[key];
                const active = i.is_active ? 'checked' : '';
                const border = i.is_active ? 'border-success' : '';
                const opacity = !i.is_active ? 'opacity-50' : '';
                const hasPrompt = i.prompt ? '<span class="badge bg-info ms-1">Prompt</span>' : '';

                html += `<div class="col-md-6 mb-3">
                    <div class="card ${border} ${opacity}">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="me-3" style="font-size:2rem">${i.icon}</div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6>${i.name} ${hasPrompt}</h6>
                                            <p class="small text-muted">${i.description}</p>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-outline-primary edit-industry" data-key="${key}"><i class="fas fa-edit"></i></button>
                                            <button class="btn btn-sm btn-outline-danger delete-industry" data-key="${key}"><i class="fas fa-trash"></i></button>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input toggle-industry" type="checkbox" data-key="${key}" ${active}>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-6">
                                            <input type="number" class="form-control form-control-sm sort-industry" data-key="${key}" value="${i.sort_order||99}" placeholder="Orden">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;
            });

            $('#industriesList').html(html);

            $('.edit-industry').on('click', (e) => this.openEditIndustry($(e.currentTarget).data('key')));
            $('.delete-industry').on('click', (e) => this.openDeleteIndustry($(e.currentTarget).data('key')));
            $('.toggle-industry').on('change', (e) => {
                const key = $(e.currentTarget).data('key');
                this.data.industries[key].is_active = e.currentTarget.checked;
                this.renderIndustries();
            });
            $('.sort-industry').on('change', (e) => {
                const key = $(e.currentTarget).data('key');
                this.data.industries[key].sort_order = parseInt(e.currentTarget.value);
            });
        },

        renderFeatures() {
            $('#featuresLoading').hide();
            const keys = Object.keys(this.data.features);
            let html = '';
            keys.forEach(key => {
                const f = this.data.features[key];
                const active = f.is_active ? 'checked' : '';
                html += `<div class="col-md-6 mb-3">
                    <div class="card ${f.is_active?'border-success':''} ${!f.is_active?'opacity-50':''}">
                        <div class="card-body d-flex justify-content-between">
                            <div><strong>${f.name}</strong><p class="small text-muted mb-0">${f.description}</p></div>
                            <div class="form-check form-switch">
                                <input class="form-check-input toggle-feature" type="checkbox" data-key="${key}" ${active}>
                            </div>
                        </div>
                    </div>
                </div>`;
            });
            $('#featuresList').html(html);
            $('#btnSaveFeatures').prop('disabled', keys.length === 0);
            $('.toggle-feature').on('change', (e) => {
                this.data.features[$(e.currentTarget).data('key')].is_active = e.currentTarget.checked;
                this.renderFeatures();
            });
        },

        renderPlans() {
            $('#plansLoading').hide();
            const plans = this.data.plans;
            let html = '';
            Object.keys(plans).forEach(planKey => {
                const p = plans[planKey];
                let feats = '';
                Object.keys(p).forEach(fk => {
                    if (fk === 'max_agents') return;
                    const checked = p[fk] ? 'checked' : '';
                    feats += `<label class="d-block"><input type="checkbox" class="plan-feat" data-plan="${planKey}" data-feat="${fk}" ${checked}> ${fk.replace(/_/g,' ')}</label>`;
                });
                html += `<div class="col-md-4 mb-3">
                    <div class="card border-primary">
                        <div class="card-header bg-primary text-white text-uppercase">${planKey}</div>
                        <div class="card-body">
                            <label>Max Agentes</label>
                            <input type="number" class="form-control plan-max" data-plan="${planKey}" value="${p.max_agents}">
                            <hr>
                            ${feats}
                        </div>
                    </div>
                </div>`;
            });
            $('#plansList').html(html);
            $('#btnSavePlans').prop('disabled', Object.keys(plans).length === 0);
            $('.plan-max').on('change', (e) => { plans[$(e.currentTarget).data('plan')].max_agents = parseInt(e.currentTarget.value); });
            $('.plan-feat').on('change', (e) => { plans[$(e.currentTarget).data('plan')][$(e.currentTarget).data('feat')] = e.currentTarget.checked; });
        },

        async saveRoles() {
            if (this.isSaving) return;
            this.isSaving = true;
            $('#btnSaveRoles').html('<i class="fas fa-spinner fa-spin"></i>');
            try {
                const res = await fetch('{{ route("admin.ai-config.roles.update") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ roles: this.data.roles })
                });
                const json = await res.json();
                this.alert(json.success ? 'success' : 'error', json.message);
            } catch (e) { this.alert('error', 'Error guardando'); }
            finally { this.isSaving = false; $('#btnSaveRoles').html('<i class="fas fa-save"></i> Guardar'); }
        },

        async saveIndustries() {
            if (this.isSaving) return;
            this.isSaving = true;
            $('#btnSaveIndustries').html('<i class="fas fa-spinner fa-spin"></i>');
            try {
                const res = await fetch('{{ route("admin.ai-config.industries.update") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ industries: this.data.industries })
                });
                const json = await res.json();
                this.alert(json.success ? 'success' : 'error', json.message);
            } catch (e) { this.alert('error', 'Error guardando'); }
            finally { this.isSaving = false; $('#btnSaveIndustries').html('<i class="fas fa-save"></i> Guardar'); }
        },

        async saveFeatures() {
            if (this.isSaving) return;
            this.isSaving = true;
            $('#btnSaveFeatures').html('<i class="fas fa-spinner fa-spin"></i>');
            try {
                const res = await fetch('{{ route("admin.ai-config.features.update") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ features: this.data.features })
                });
                const json = await res.json();
                this.alert(json.success ? 'success' : 'error', json.message);
            } catch (e) { this.alert('error', 'Error guardando'); }
            finally { this.isSaving = false; $('#btnSaveFeatures').html('<i class="fas fa-save"></i> Guardar'); }
        },

        async savePlans() {
            if (this.isSaving) return;
            this.isSaving = true;
            $('#btnSavePlans').html('<i class="fas fa-spinner fa-spin"></i>');
            try {
                const res = await fetch('{{ route("admin.ai-config.plans.update") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ plans: this.data.plans })
                });
                const json = await res.json();
                this.alert(json.success ? 'success' : 'error', json.message);
            } catch (e) { this.alert('error', 'Error guardando'); }
            finally { this.isSaving = false; $('#btnSavePlans').html('<i class="fas fa-save"></i> Guardar'); }
        },

        async clearCache() {
            try {
                const res = await fetch('{{ route("admin.ai-config.clear-cache") }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const json = await res.json();
                this.alert(json.success ? 'success' : 'error', json.message);
            } catch (e) { this.alert('error', 'Error'); }
        },

        openRoleModal() {
            $('#roleModalTitle').text('Crear Rol');
            $('#roleMode').val('create');
            $('#roleKey').val('').prop('readonly', false);
            $('#roleName').val('');
            $('#roleDescription').val('');
            $('#roleIcon').val('🤖');
            $('#roleColor').val('#6b7280');
            $('#rolePrompt').val('');
            $('#roleSortOrder').val(99);
            $('#roleIsActive').prop('checked', true);
            $('#roleModal').modal('show');
        },

        openEditRole(key) {
            const r = this.data.roles[key];
            $('#roleModalTitle').text('Editar Rol');
            $('#roleMode').val('edit');
            $('#roleKey').val(key).prop('readonly', true);
            $('#roleName').val(r.name);
            $('#roleDescription').val(r.description);
            $('#roleDetailedDescription').val(r.detailed_description || '');
            $('#roleIcon').val(r.icon);
            $('#roleColor').val(r.color);
            $('#rolePrompt').val(r.prompt || '');
            $('#roleSortOrder').val(r.sort_order || 99);
            $('#roleIsActive').prop('checked', r.is_active);
            $('#roleModal').modal('show');
        },

        async saveRole() {
            if (this.isSaving) return;
            const mode = $('#roleMode').val();
            const key = $('#roleKey').val().trim();
            const payload = {
                key,
                name: $('#roleName').val().trim(),
                description: $('#roleDescription').val().trim(),
                detailed_description: $('#roleDetailedDescription').val().trim(),
                icon: $('#roleIcon').val().trim(),
                color: $('#roleColor').val(),
                prompt: $('#rolePrompt').val().trim(),
                sort_order: parseInt($('#roleSortOrder').val()),
                is_active: $('#roleIsActive').is(':checked')
            };
            if (!key || !payload.name || !payload.description) {
                this.alert('error', 'Complete todos los campos'); return;
            }
            this.isSaving = true;
            $('#btnSaveRole').html('<i class="fas fa-spinner fa-spin"></i>');
            try {
                let url = mode === 'create' ? '{{ route("admin.ai-config.roles.create") }}' : '{{ route("admin.ai-config.roles.update.single", "__key__") }}'.replace('__key__', key);
                let method = mode === 'create' ? 'POST' : 'PUT';
                const res = await fetch(url, {
                    method,
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (json.success) {
                    this.alert('success', json.message);
                    $('#roleModal').modal('hide');
                    await this.loadData();
                } else { this.alert('error', json.message); }
            } catch (e) { this.alert('error', 'Error'); }
            finally { this.isSaving = false; $('#btnSaveRole').text('Guardar'); }
        },

        openDeleteRole(key) {
            this.deleteTarget = key;
            this.deleteType = 'role';
            $('#deleteType').text('el rol');
            $('#deleteItemName').text(this.data.roles[key].name);
            $('#deleteModal').modal('show');
        },

        openIndustryModal() {
            $('#industryModalTitle').text('Crear Industria');
            $('#industryMode').val('create');
            $('#industryKey').val('').prop('readonly', false);
            $('#industryName').val('');
            $('#industryDescription').val('');
            $('#industryIcon').val('🔧');
            $('#industryPrompt').val('');
            $('#industrySortOrder').val(99);
            $('#industryIsActive').prop('checked', true);
            // Asegurar que el modal esté limpio antes de mostrarlo
            $('#industryForm')[0].reset();
            $('#industryPrompt').val('');
            $('#industryModal').modal('show');
        },

        openEditIndustry(key) {
            const i = this.data.industries[key];
            $('#industryModalTitle').text('Editar Industria');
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
            const payload = {
                key, name: $('#industryName').val().trim(),
                description: $('#industryDescription').val().trim(),
                icon: $('#industryIcon').val().trim(),
                prompt: $('#industryPrompt').val().trim(),
                sort_order: parseInt($('#industrySortOrder').val()),
                is_active: $('#industryIsActive').is(':checked')
            };
            if (!key || !payload.name || !payload.description) {
                this.alert('error', 'Complete todos los campos requeridos'); return;
            }
            this.isSaving = true;
            $('#btnSaveIndustry').html('<i class="fas fa-spinner fa-spin"></i>');
            try {
                let url = mode === 'create' ? '{{ route("admin.ai-config.industries.create") }}' : '{{ route("admin.ai-config.industries.update.single", "__key__") }}'.replace('__key__', key);
                let method = mode === 'create' ? 'POST' : 'PUT';
                const res = await fetch(url, {
                    method,
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (json.success) {
                    this.alert('success', json.message);
                    $('#industryModal').modal('hide');
                    await this.loadData();
                } else { this.alert('error', json.message); }
            } catch (e) { this.alert('error', 'Error'); }
            finally { this.isSaving = false; $('#btnSaveIndustry').text('Guardar'); }
        },

        openDeleteIndustry(key) {
            this.deleteTarget = key;
            this.deleteType = 'industry';
            $('#deleteType').text('la industria');
            $('#deleteItemName').text(this.data.industries[key].name);
            $('#deleteModal').modal('show');
        },

        async confirmDelete() {
            if (!this.deleteTarget || !this.deleteType || this.isSaving) return;
            this.isSaving = true;
            $('#btnConfirmDelete').html('<i class="fas fa-spinner fa-spin"></i>');
            try {
                let url, method;
                if (this.deleteType === 'role') {
                    url = '{{ route("admin.ai-config.roles.delete", "__key__") }}'.replace('__key__', this.deleteTarget);
                } else {
                    url = '{{ route("admin.ai-config.industries.delete", "__key__") }}'.replace('__key__', this.deleteTarget);
                }
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const json = await res.json();
                if (json.success) {
                    this.alert('success', json.message);
                    $('#deleteModal').modal('hide');
                    await this.loadData();
                } else { this.alert('error', json.message); }
            } catch (e) { this.alert('error', 'Error'); }
            finally { this.isSaving = false; $('#btnConfirmDelete').text('Eliminar'); this.deleteTarget = null; this.deleteType = null; }
        }
    };
    app.init();
});
</script>
@endpush
