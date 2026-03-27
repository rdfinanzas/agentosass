# Aclaración: Google Sheets como Fuente de Datos Alternativa

## Concepto Clave

Google Sheets **NO es una herramienta separada**. Es una **fuente de datos** que las herramientas pueden usar.

```
┌─────────────────────────────────────────────────────────────────────┐
│                        HERRAMIENTA                                   │
│                     "Buscar Producto"                                │
│                                                                     │
│  ┌───────────────────────────────────────────────────────────────┐ │
│  │                    FUENTES DE DATOS                            │ │
│  │  (con fallback por prioridad)                                 │ │
│  ├───────────────────────────────────────────────────────────────┤ │
│  │                                                               │ │
│  │  Prioridad 1:  External API                                   │ │
│  │     https://api.sistema.com/productos/buscar                 │ │
│  │         │                                                     │ │
│  │         │ Si falla o no está configurada...                   │ │
│  │         ▼                                                     │ │
│  │  Prioridad 2:  Google Sheets  ←── Alternativa rápida         │ │
│  │     Hoja de cálculo con productos                            │ │
│  │         │                                                     │ │
│  │         │ Si falla...                                         │ │
│  │         ▼                                                     │ │
│  │  Prioridad 3:  BD Interna                                     │ │
│  │     Tabla products en la base de datos                       │ │
│  │                                                               │ │
│  └───────────────────────────────────────────────────────────────┘ │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 1. Flujo Real del Usuario

### Escenario: Farmacia sin sistema propio

```
┌─────────────────────────────────────────────────────────────────────┐
│  USUARIO: Dueño de farmacia, NO tiene sistema de gestión          │
└─────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────────┐
│  PASO 1: Crea su tabla en Google Sheets                            │
│                                                                     │
│  | A              | B          | C      | D           | E          │
│  |----------------|------------|--------|-------------|-------------│
│  | Nombre         | Presentación| Precio | Stock       | Laboratorio │
│  | Ibuprofeno     | 600mg 30    | 3500   | 50          | Bayer       │
│  | Paracetamol    | 500mg 20    | 1200   | 100         | Genérico    │
│  | Amoxicilina    | 500mg 21    | 4500   | 25          | Roemmers    │
│  | ...            | ...        | ...    | ...         | ...         │
│                                                                     │
│  ID del spreadsheet: 1BxiMVs0XRA5nFMdKbBdB_123abc...               │
└─────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────────┐
│  PASO 2: Configura el agente en el admin                            │
│                                                                     │
│  ┌───────────────────────────────────────────────────────────────┐ │
│  │ Herramienta: 📦 Buscar Producto                               │ │
│  ├───────────────────────────────────────────────────────────────┤ │
│  │                                                               │ │
│  │  ¿Cómo quieres consultar los productos?                       │ │
│  │  ○ API Externa (tiene sistema propio)                         │ │
│  │  ● Google Sheets (recomendado si no tenés sistema)            │ │
│  │  ○ Base de datos interna                                     │ │
│  │                                                               │ │
│  │  Configuración de Google Sheets:                              │ │
│  │  ┌─────────────────────────────────────────────────────────┐  │ │
│  │  │ Spreadsheet ID:                                         │  │ │
│  │  │ [1BxiMVs0XRA5nFMdKbBdB_123abc...             ]          │  │ │
│  │  │                                                         │  │ │
│  │  │ Nombre de la hoja:                                       │  │ │
│  │  │ [Productos                                   ]          │  │ │
│  │  │                                                         │  │ │
│  │  │ Archivo de credenciales JSON:                            │  │ │
│  │  │ [Seleccionar archivo...]                         │  │ │
│  │  │                                                         │  │ │
│  │  │ Columna donde buscar:                                    │  │ │
│  │  │ [A (Nombre)                                   ▼]          │  │ │
│  │  │                                                         │  │ │
│  │  │             [Probar Conexión]                           │  │ │
│  │  └─────────────────────────────────────────────────────────┘  │ │
│  │                                                               │ │
│  │  ✓ Conexión exitosa! Se encontraron 127 productos.           │ │
│  └───────────────────────────────────────────────────────────────┘ │
│                                                                     │
│  [Guardar]                                                          │
└─────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────────┐
│  PASO 3: El agente funciona automáticamente                         │
│                                                                     │
│  CLIENTE: "¿Tenés ibuprofeno?"                                      │
│      │                                                               │
│      ▼                                                               │
│  AGENTE: Detecta que debe usar "Buscar Producto"                    │
│      │                                                               │
│      ▼                                                               │
│  SISTEMA: Intenta Priority 1 (API) → No configurada                 │
│      │                                                               │
│      ▼                                                               │
│  SISTEMA: Intenta Priority 2 (Google Sheets) → ✓ Configurada        │
│      │                                                               │
│      ▼                                                               │
│  GOOGLE SHEETS: Busca "ibuprofeno" en columna A                     │
│      │                                                               │
│      ▼                                                               │
│  RESULTADO: Encuentra fila 2                                        │
│  │                                                                   │
│  ▼                                                                   │
│  AGENTE RESPONDE:                                                   │
│  "Sí, tenemos Ibuprofeno 600mg de 30 comprimidos de Bayer.          │
│   Precio: $3.500. Stock disponible: 50 unidades.                    │
│   ¿Necesitás algo más?"                                             │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 2. JSON - Definición de la Herramienta con Múltiples Fuentes

```json
{
  "tools": [
    {
      "id": "buscar_producto_farmacia",
      "name": "Buscar Producto",
      "description": "Busca medicamentos por nombre, marca o principio activo",
      "icon": "📦",
      "optional": true,

      "data_sources": [
        {
          "type": "external_api",
          "priority": 1,
          "enabled": false,
          "config": {
            "endpoint": "/productos/buscar",
            "method": "GET"
          }
        },
        {
          "type": "google_sheets",
          "priority": 2,
          "enabled": true,
          "config": {
            "spreadsheet_id": "1BxiMVs0XRA5nFMdKbBdB_123abc...",
            "sheet_name": "Productos",
            "search_column": "A",
            "data_mapping": {
              "name": "A",
              "presentation": "B",
              "price": "C",
              "stock": "D",
              "laboratory": "E"
            }
          }
        },
        {
          "type": "internal_db",
          "priority": 3,
          "enabled": false,
          "config": {
            "table": "products"
          }
        }
      ],

      "ai_instructions": [
        {
          "step": 1,
          "action": "understand_request",
          "prompt": "Identificá qué producto busca el cliente"
        },
        {
          "step": 2,
          "action": "search_product",
          "prompt": "Ejecuta la búsqueda del producto",
          "requires_data": true
        },
        {
          "step": 3,
          "action": "present_results",
          "condition": "products_found",
          "prompt": "Presentá los productos encontrados con nombre, precio y stock"
        }
      ]
    }
  ]
}
```

---

## 3. Servicio que Maneja el Fallback de Fuentes

```php
// app/Services/ToolDataSourceService.php

<?php

namespace App\Services;

use App\Models\AiAgentTool;
use App\Models\AiAgent;
use App\Services\GoogleSheetsService;

class ToolDataSourceService
{
    /**
     * Ejecuta una herramienta intentando múltiples fuentes de datos
     */
    public function executeTool(
        AiAgentTool $tool,
        array $parameters,
        AiAgent $agent
    ): array {

        // Obtener las fuentes de datos configuradas para esta herramienta
        $dataSources = $this->getConfiguredDataSources($tool, $agent);

        if (empty($dataSources)) {
            return [
                'success' => false,
                'error' => 'No hay fuentes de datos configuradas para esta herramienta',
                'tool_name' => $tool->name
            ];
        }

        // Ordenar por prioridad
        usort($dataSources, function($a, $b) {
            return $a['priority'] <=> $b['priority'];
        });

        // Intentar cada fuente en orden de prioridad
        $lastError = null;

        foreach ($dataSources as $source) {
            try {
                $result = $this->executeDataSource($source, $parameters, $tool);

                if ($result['success']) {
                    return $result;
                }

                // Guardar error para intentar próxima fuente
                $lastError = $result['error'] ?? 'Error desconocido';

            } catch (\Exception $e) {
                $lastError = $e->getMessage();
                // Continuar con la siguiente fuente
                continue;
            }
        }

        // Todas las fuentes fallaron
        return [
            'success' => false,
            'error' => 'No se pudieron obtener datos. Último error: ' . $lastError,
            'attempted_sources' => count($dataSources)
        ];
    }

    /**
     * Ejecuta una fuente de datos específica
     */
    protected function executeDataSource(
        array $source,
        array $parameters,
        AiAgentTool $tool
    ): array {

        switch ($source['type']) {
            case 'external_api':
                return $this->executeExternalApi($source, $parameters, $tool);

            case 'google_sheets':
                return $this->executeGoogleSheets($source, $parameters, $tool);

            case 'internal_db':
                return $this->executeInternalDb($source, $parameters, $tool);

            default:
                return [
                    'success' => false,
                    'error' => "Tipo de fuente no soportado: {$source['type']}"
                ];
        }
    }

    /**
     * Ejecuta consulta a Google Sheets
     */
    protected function executeGoogleSheets(
        array $source,
        array $parameters,
        AiAgentTool $tool
    ): array {

        $config = $source['config'];

        try {
            // Crear servicio de Google Sheets
            $sheetsService = new GoogleSheetsService($config['credentials']);

            // Determinar qué buscar
            $query = $parameters['query'] ?? '';

            if (empty($query)) {
                return [
                    'success' => false,
                    'error' => 'No se proporcionó término de búsqueda'
                ];
            }

            // Buscar en la hoja
            $results = $sheetsService->search(
                $config['spreadsheet_id'],
                $config['sheet_name'],
                $query,
                $config['search_column'] ?? 'A'
            );

            if (empty($results)) {
                return [
                    'success' => false,
                    'error' => 'No se encontraron resultados'
                ];
            }

            // Mapear resultados según configuración
            $mappedResults = [];
            foreach ($results as $row) {
                $mappedResults[] = $this->mapSheetRow($row, $config['data_mapping']);
            }

            return [
                'success' => true,
                'data' => $mappedResults,
                'count' => count($mappedResults),
                'source' => 'google_sheets'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error en Google Sheets: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Ejecuta consulta a API externa
     */
    protected function executeExternalApi(
        array $source,
        array $parameters,
        AiAgentTool $tool
    ): array {

        $config = $source['config'];

        try {
            $url = $config['base_url'] . $config['endpoint'];

            $response = Http::withToken($config['api_token'] ?? '')
                ->timeout(10)
                ->get($url, $parameters);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                    'source' => 'external_api'
                ];
            }

            return [
                'success' => false,
                'error' => "HTTP {$response->status()}: {$response->body()}"
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error en API externa: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Mapea una fila de Sheet según el mapeo configurado
     */
    protected function mapSheetRow(array $row, array $mapping): array
    {
        $mapped = [];

        foreach ($mapping as $field => $column) {
            $mapped[$field] = $row[$column] ?? null;
        }

        return $mapped;
    }

    /**
     * Obtiene las fuentes de datos configuradas para una herramienta
     */
    protected function getConfiguredDataSources(
        AiAgentTool $tool,
        AiAgent $agent
    ): array {

        // Obtener configuración guardada por el usuario
        $toolConfig = $agent->getToolConfig($tool->name);

        if (!$toolConfig) {
            return [];
        }

        // Decodificar el JSON de configuración
        $config = json_decode($toolConfig->data_sources_config, true);

        return $config['data_sources'] ?? [];
    }
}
```

---

## 4. Google Sheets Service (Optimizado)

```php
// app/Services/GoogleSheetsService.php

<?php

namespace App\Services;

use Google\Client;
use Google\Service\Sheets;

class GoogleSheetsService
{
    protected $client;
    protected $service;
    protected $spreadsheetId;
    protected $sheetName;

    public function __construct(array $credentials)
    {
        $this->client = new Client();
        $this->client->setAuthConfig($credentials);
        $this->client->addScope(Sheets::SPREADSHEETS_READONLY);
        $this->client->setScopes([Sheets::SPREADSHEETS_READONLY]);

        $this->service = new Sheets($this->client);
    }

    /**
     * Busca un término en una hoja específica
     */
    public function search(
        string $spreadsheetId,
        string $sheetName,
        string $searchQuery,
        string $searchColumn = 'A'
    ): array {

        // Obtener todos los datos de la hoja
        $range = "{$sheetName}!A:Z";
        $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();

        if (empty($values)) {
            return [];
        }

        // Obtener índice de la columna de búsqueda
        $headers = $values[0];
        $searchColIndex = $this->getColumnIndex($searchColumn);

        if ($searchColIndex === false) {
            throw new \Exception("Columna de búsqueda '{$searchColumn}' no encontrada");
        }

        // Buscar coincidencias
        $results = [];
        for ($i = 1; $i < count($values); $i++) {
            $row = $values[$i];

            if (isset($row[$searchColIndex])) {
                $cellValue = strtolower($row[$searchColIndex]);
                $searchTerm = strtolower($searchQuery);

                // Búsqueda parcial (contiene)
                if (strpos($cellValue, $searchTerm) !== false) {
                    // Combinar con headers como keys
                    $results[] = $this->combineRowWithHeaders($row, $headers);
                }
            }
        }

        return $results;
    }

    /**
     * Obtiene una fila específica por ID o número de fila
     */
    public function getRow(
        string $spreadsheetId,
        string $sheetName,
        int $rowNumber
    ): ?array {

        $range = "{$sheetName}!A{$rowNumber}:Z{$rowNumber}";
        $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();

        if (empty($values) || empty($values[0])) {
            return null;
        }

        return $values[0];
    }

    /**
     * Prueba la conexión y obtiene metadata
     */
    public function testConnection(string $spreadsheetId): array
    {
        try {
            $spreadsheet = $this->service->spreadsheets->get($spreadsheetId);

            $sheets = [];
            foreach ($spreadsheet->getSheets() as $sheet) {
                $sheets[] = [
                    'name' => $sheet->getProperties()->title,
                    'row_count' => $sheet->getProperties()->gridProperties->rowCount,
                    'column_count' => $sheet->getProperties()->gridProperties->columnCount
                ];
            }

            return [
                'success' => true,
                'spreadsheet_name' => $spreadsheet->getProperties()->title,
                'sheets' => $sheets
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene los headers de una hoja (primera fila)
     */
    public function getHeaders(
        string $spreadsheetId,
        string $sheetName
    ): array {

        $range = "{$sheetName}!1:1";
        $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();

        return $values[0] ?? [];
    }

    /**
     * Combina una fila con los headers como keys
     */
    protected function combineRowWithHeaders(array $row, array $headers): array
    {
        $combined = [];
        foreach ($headers as $index => $header) {
            $combined[$header] = $row[$index] ?? null;
        }
        return $combined;
    }

    /**
     * Convierte letra de columna a índice (A=0, B=1, etc)
     */
    protected function getColumnIndex(string $column): int
    {
        $column = strtoupper(trim($column));
        $index = 0;

        for ($i = 0; $i < strlen($column); $i++) {
            $index = $index * 26 + (ord($column[$i]) - ord('A'));
        }

        return $index;
    }
}
```

---

## 5. Vista Admin - Configuración de Fuente de Datos

```blade
<!-- resources/views/vendors/settings/partials/tool-data-source-config.blade.php -->

<div class="card mb-3">
    <div class="card-header">
        <h6 class="mb-0">
            <span class="tool-icon">{{ $tool->icon }}</span>
            {{ $tool->name }}
        </h6>
    </div>
    <div class="card-body">
        <p class="text-muted small">{{ $tool->description }}</p>

        <label class="font-weight-semibold">Selecciona la fuente de datos:</label>

        <div class="row mt-3">
            <!-- Opción 1: API Externa -->
            <div class="col-md-4 mb-3">
                <div class="data-source-card" onclick="selectDataSource('{{ $tool->id }}', 'external_api')">
                    <div class="card h-100 {{ $config['type'] === 'external_api' ? 'border-primary' : '' }}">
                        <div class="card-body text-center">
                            <i class="fas fa-server fa-2x text-primary"></i>
                            <h6 class="mt-2">API Externa</h6>
                            <p class="text-muted small">
                                Si tu sistema tiene API REST
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Opción 2: Google Sheets -->
            <div class="col-md-4 mb-3">
                <div class="data-source-card" onclick="selectDataSource('{{ $tool->id }}', 'google_sheets')">
                    <div class="card h-100 {{ $config['type'] === 'google_sheets' ? 'border-success' : '' }}">
                        <div class="card-body text-center">
                            <i class="fas fa-table fa-2x text-success"></i>
                            <h6 class="mt-2">Google Sheets</h6>
                            <p class="text-muted small">
                                Usá una hoja de cálculo como base de datos
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Opción 3: BD Interna -->
            <div class="col-md-4 mb-3">
                <div class="data-source-card" onclick="selectDataSource('{{ $tool->id }}', 'internal_db')">
                    <div class="card h-100 {{ $config['type'] === 'internal_db' ? 'border-info' : '' }}">
                        <div class="card-body text-center">
                            <i class="fas fa-database fa-2x text-info"></i>
                            <h6 class="mt-2">BD Interna</h6>
                            <p class="text-muted small">
                                Usar tablas propias del sistema
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Configuración específica de Google Sheets -->
        <div id="gs_config_{{ $tool->id }}" class="google-sheets-config {{ $config['type'] !== 'google_sheets' ? 'd-none' : '' }}">
            <hr>
            <h6 class="mb-3">Configuración de Google Sheets</h6>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Spreadsheet ID *</label>
                        <input type="text"
                               class="form-control"
                               name="data_sources[{{ $tool->id }}][google_sheets][spreadsheet_id]"
                               placeholder="1BxiMVs0XRA5nFMdKbBdB_123abc..."
                               value="{{ $config['google_sheets']['spreadsheet_id'] ?? '' }}">
                        <small class="form-text text-muted">
                            El ID está en la URL de tu hoja: /d/<b>SPREADSHEET_ID</b>/edit
                        </small>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label>Nombre de la hoja *</label>
                        <input type="text"
                               class="form-control"
                               name="data_sources[{{ $tool->id }}][google_sheets][sheet_name]"
                               placeholder="Productos"
                               value="{{ $config['google_sheets']['sheet_name'] ?? '' }}">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Columna donde buscar *</label>
                        <select class="form-control"
                                name="data_sources[{{ $tool->id }}][google_sheets][search_column]">
                            <option value="A" {{ ($config['google_sheets']['search_column'] ?? 'A') === 'A' ? 'selected' : '' }}>
                                A (Primera columna)
                            </option>
                            <option value="B" {{ ($config['google_sheets']['search_column'] ?? '') === 'B' ? 'selected' : '' }}>
                                B (Segunda columna)
                            </option>
                            <option value="C" {{ ($config['google_sheets']['search_column'] ?? '') === 'C' ? 'selected' : '' }}>
                                C (Tercera columna)
                            </option>
                            <option value="D" {{ ($config['google_sheets']['search_column'] ?? '') === 'D' ? 'selected' : '' }}>
                                D (Cuarta columna)
                            </option>
                        </select>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label>Archivo de credenciales JSON *</label>
                        <input type="file"
                               class="form-control-file"
                               accept=".json"
                               onchange="handleCredentialsFile(this, '{{ $tool->id }}')">
                        <input type="hidden"
                               name="data_sources[{{ $tool->id }}][google_sheets][credentials]"
                               value="{{ $config['google_sheets']['credentials'] ?? '' }}">
                        <small class="form-text text-muted">
                            Descargado desde Google Cloud Console
                        </small>
                    </div>
                </div>
            </div>

            <button type="button"
                    class="btn btn-outline-success"
                    onclick="testGoogleSheetsConnection('{{ $tool->id }}')">
                <i class="fas fa-plug"></i> Probar Conexión
            </button>

            <div id="gs_status_{{ $tool->id }}" class="mt-2"></div>
        </div>
    </div>
</div>

<script>
function selectDataSource(toolId, type) {
    // Ocultar todas las configs
    document.querySelectorAll(`[id^="gs_config_${toolId}"]`).forEach(el => {
        el.classList.add('d-none');
    });

    // Mostrar config correspondiente
    if (type === 'google_sheets') {
        document.getElementById(`gs_config_${toolId}`).classList.remove('d-none');
    }
}

function testGoogleSheetsConnection(toolId) {
    const spreadsheetId = document.querySelector(
        `[name="data_sources[${toolId}][google_sheets][spreadsheet_id]"]`
    ).value;

    const sheetName = document.querySelector(
        `[name="data_sources[${toolId}][google_sheets][sheet_name]"]`
    ).value;

    const credentials = document.querySelector(
        `[name="data_sources[${toolId}][google_sheets][credentials]"]`
    ).value;

    if (!spreadsheetId || !sheetName || !credentials) {
        alert('Completá todos los campos antes de probar');
        return;
    }

    const statusDiv = document.getElementById(`gs_status_${toolId}`);
    statusDiv.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> Conectando...</div>';

    fetch('{{ route('vendor.ai-agents.test-google-sheets') }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            spreadsheet_id: spreadsheetId,
            sheet_name: sheetName,
            credentials: credentials
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            statusDiv.innerHTML = `
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> ¡Conexión exitosa!
                    <br><small>Hoja: ${data.spreadsheet_name}</small>
                </div>
            `;
        } else {
            statusDiv.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-times-circle"></i> Error: ${data.error}
                </div>
            `;
        }
    })
    .catch(error => {
        statusDiv.innerHTML = `
            <div class="alert alert-danger">
                Error al conectar: ${error.message}
            </div>
        `;
    });
}

function handleCredentialsFile(input, toolId) {
    const file = input.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        document.querySelector(
            `[name="data_sources[${toolId}][google_sheets][credentials]"]`
        ).value = e.target.result;
    };
    reader.readAsText(file);
}
</script>
```

---

## 6. Resumen del Concepto

| Pregunta | Respuesta |
|----------|-----------|
| **¿Google Sheets es una herramienta?** | NO, es una fuente de datos |
| **¿Cuántas fuentes puede tener una herramienta?** | Múltiples, con fallback por prioridad |
| **¿Cómo funciona el fallback?** | Priority 1 → falla → Priority 2 → falla → Priority 3 |
| **¿El usuario nota el cambio?** | NO, es transparente |
| **¿Qué pasa si ninguna funciona?** | La IA responde que no pudo obtener datos |
| **¿Se pueden mezclar fuentes?** | Sí: API para productos, Sheets para stock, BD para precios |

---

## 7. Ejemplo Real Completo

```
Cliente pregunta: "¿Tenés ibuprofeno y cuánto cuesta?"
       │
       ▼
Agente detecta: Necesito usar herramienta "Buscar Producto"
       │
       ▼
Sistema verifica:
├─ Priority 1: API Externa
│  └─ Estado: No configurada
│
├─ Priority 2: Google Sheets ←── USA ESTA
│  ├─ Spreadsheet: "1BxiMVs0X..."
│  ├─ Hoja: "Productos"
│  ├─ Busca en columna A: "ibuprofeno"
│  └─ ✓ Encuentra 3 resultados
│
└─ Priority 3: BD Interna
   └─ No se ejecuta (Priority 2 funcionó)

       │
       ▼
Datos obtenidos desde Google Sheets:
[
  {name: "Ibuprofeno 600", price: 3500, stock: 50},
  {name: "Ibuprofeno 400", price: 2800, stock: 100},
  {name: "Ibuprofeno 600 Genérico", price: 2200, stock: 30}
]

       │
       ▼
IA genera respuesta:
"Sí, tenemos ibuprofeno en 3 presentaciones:

1. Ibuprofeno 600mg x30 - Bayer - $3.500 (50 unidades)
2. Ibuprofeno 400mg x40 - Bayer - $2.800 (100 unidades)
3. Ibuprofeno 600mg x30 - Genérico - $2.200 (30 unidades)

¿Te interesa alguna?"
```

---

**Fin de la aclaración**
