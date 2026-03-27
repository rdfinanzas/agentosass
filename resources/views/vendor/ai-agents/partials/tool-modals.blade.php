{{-- Modal: Selección de Tipo de Herramienta --}}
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
                    <div class="col-6 mb-3">
                        <div class="card h-100 tool-type-card" onclick="selectToolType('api')"
                            style="cursor: pointer; transition: all 0.3s;">
                            <div class="card-body text-center p-4">
                                <div class="mb-3">
                                    <i class="fas fa-code fa-3x text-primary"></i>
                                </div>
                                <h5 class="card-title">{{ __tr('API Personalizada') }}</h5>
                                <p class="card-text text-muted small">
                                    {{ __tr('Conecta cualquier API REST externa.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <!-- Google Sheets -->
                    <div class="col-6 mb-3">
                        <div class="card h-100 tool-type-card" onclick="selectToolType('sheets')"
                            style="cursor: pointer; transition: all 0.3s;">
                            <div class="card-body text-center p-4">
                                <div class="mb-3">
                                    <i class="fas fa-table fa-3x text-success"></i>
                                </div>
                                <h5 class="card-title">{{ __tr('Google Sheets') }}</h5>
                                <p class="card-text text-muted small">
                                    {{ __tr('Consulta hojas de cálculo de Google Sheets.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <!-- Excel Local -->
                    <div class="col-6 mb-3">
                        <div class="card h-100 tool-type-card" onclick="selectToolType('excel')"
                            style="cursor: pointer; transition: all 0.3s;">
                            <div class="card-body text-center p-4">
                                <div class="mb-3">
                                    <i class="fas fa-file-excel fa-3x text-success"></i>
                                </div>
                                <h5 class="card-title">{{ __tr('Excel Local') }}</h5>
                                <p class="card-text text-muted small">
                                    {{ __tr('Sube archivos Excel con datos.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <!-- Integraciones -->
                    <div class="col-6 mb-3">
                        <div class="card h-100 tool-type-card" onclick="selectToolType('integrations')"
                            style="cursor: pointer; transition: all 0.3s;">
                            <div class="card-body text-center p-4">
                                <div class="mb-3">
                                    <i class="fas fa-store fa-3x text-warning"></i>
                                </div>
                                <h5 class="card-title">{{ __tr('Integraciones') }}</h5>
                                <p class="card-text text-muted small">
                                    {{ __tr('TiendaNube, Shopify, WooCommerce, etc.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Configuración de API Personalizada --}}
<div class="modal fade" id="apiConfigModal" tabindex="-1" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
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
                    <div class="form-group">
                        <label for="apiToolName">{{ __tr('Nombre de la herramienta') }} *</label>
                        <input type="text" class="form-control" id="apiToolName" required
                            placeholder="{{ __tr('Ej: Consultar Stock') }}">
                        <small class="form-text text-muted">{{ __tr('Nombre descriptivo para identificar la herramienta') }}</small>
                    </div>
                    <div class="form-group">
                        <label for="apiToolId">{{ __tr('ID de la herramienta') }} *</label>
                        <input type="text" class="form-control" id="apiToolId" required
                            placeholder="{{ __tr('Ej: consultar_stock') }}">
                        <small class="form-text text-muted">{{ __tr('Sin espacios, en minúsculas y guiones bajos') }}</small>
                    </div>
                    <div class="form-group">
                        <label for="apiToolDescription">{{ __tr('Descripción (para la IA)') }} *</label>
                        <textarea class="form-control" id="apiToolDescription" rows="2" required
                            placeholder="{{ __tr('Describe qué hace esta herramienta...') }}"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="apiEndpoint">{{ __tr('URL del Endpoint') }} *</label>
                        <input type="url" class="form-control" id="apiEndpoint" required
                            placeholder="https://api.misistema.com/consultar">
                    </div>
                    <div class="form-group">
                        <label for="apiMethod">{{ __tr('Método HTTP') }}</label>
                        <select class="form-control" id="apiMethod">
                            <option value="GET">GET (Consultar)</option>
                            <option value="POST">POST (Crear)</option>
                            <option value="PUT">PUT (Actualizar)</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                <button type="button" class="btn btn-primary" onclick="saveApiTool()">
                    <i class="fas fa-save"></i> {{ __tr('Guardar Herramienta') }}
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Configuración de Google Sheets --}}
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
                <div class="form-group">
                    <label for="sheetToolName">{{ __tr('Nombre de la herramienta') }} *</label>
                    <input type="text" class="form-control" id="sheetToolName" required
                        placeholder="{{ __tr('Ej: Consultar Precios') }}">
                </div>
                <div class="form-group">
                    <label for="sheetToolId">{{ __tr('ID de la herramienta') }} *</label>
                    <input type="text" class="form-control" id="sheetToolId" required
                        placeholder="{{ __tr('Ej: consultar_precios') }}">
                </div>
                <div class="form-group">
                    <label for="sheetUrl">{{ __tr('URL de la Hoja de Cálculo') }} *</label>
                    <input type="url" class="form-control" id="sheetUrl" required
                        placeholder="https://docs.google.com/spreadsheets/d/...">
                </div>
                <div class="form-group">
                    <label for="sheetName">{{ __tr('Nombre de la Hoja') }} *</label>
                    <input type="text" class="form-control" id="sheetName" required
                        placeholder="{{ __tr('Ej: Hoja 1') }}">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                <button type="button" class="btn btn-primary" onclick="saveSheetTool()">
                    <i class="fas fa-save"></i> {{ __tr('Guardar') }}
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Configuración de Excel --}}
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
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                <button type="button" class="btn btn-primary" onclick="saveExcelTool()">
                    <i class="fas fa-upload"></i> {{ __tr('Subir y Guardar') }}
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Catálogo de Integraciones --}}
<div class="modal fade" id="integrationsCatalogModal" tabindex="-1" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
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
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card integration-card" onclick="selectIntegration('tiendanube')" style="cursor: pointer;">
                            <div class="card-body text-center">
                                <i class="fas fa-shopping-bag fa-3x text-warning mb-3"></i>
                                <h6>TiendaNube</h6>
                                <small class="text-muted">Tienda online</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card integration-card" onclick="selectIntegration('shopify')" style="cursor: pointer;">
                            <div class="card-body text-center">
                                <i class="fas fa-store fa-3x text-success mb-3"></i>
                                <h6>Shopify</h6>
                                <small class="text-muted">E-commerce</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card integration-card" onclick="selectIntegration('woocommerce')" style="cursor: pointer;">
                            <div class="card-body text-center">
                                <i class="fab fa-wordpress fa-3x text-primary mb-3"></i>
                                <h6>WooCommerce</h6>
                                <small class="text-muted">WordPress</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card integration-card" onclick="selectIntegration('mercadolibre')" style="cursor: pointer;">
                            <div class="card-body text-center">
                                <i class="fas fa-hand-holding-dollar fa-3x text-info mb-3"></i>
                                <h6>MercadoLibre</h6>
                                <small class="text-muted">Marketplace</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
