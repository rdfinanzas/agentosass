<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiAgentTool;
use App\Models\VendorExcelFile;
use App\Services\GoogleSheetsService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Industry Tool Service
 *
 * Ejecuta las tools especializadas por industria, haciendo llamadas a las APIs
 * externas configuradas y transformando las respuestas.
 *
 * @package App\Services
 */
class IndustryToolService
{
    /**
     * Ejecuta una tool específica
     *
     * @param string $toolName Nombre de la tool (ej: buscar_producto_farmacia)
     * @param array $parameters Parámetros para la tool
     * @param int $vendorId ID del vendor
     * @return array
     */
    public function executeTool(string $toolName, array $parameters, int $vendorId): array
    {
        try {
            $startTime = microtime(true);

            // 1. Buscar la tool (primero custom del vendor, luego system)
            $tool = $this->findTool($toolName, $vendorId);

            if (!$tool) {
                return [
                    'success' => false,
                    'error' => "Tool '{$toolName}' not found",
                    'tool_name' => $toolName,
                ];
            }

            if (!$tool->is_active) {
                return [
                    'success' => false,
                    'error' => "Tool '{$toolName}' is not active",
                    'tool_name' => $toolName,
                ];
            }

            // 2. Obtener configuración de la API del vendor
            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('is_active', true)
                ->first();

            if (!$agent) {
                return [
                    'success' => false,
                    'error' => 'No active AI Agent found for this vendor',
                    'tool_name' => $toolName,
                ];
            }

            // 3. Ejecutar según el tipo de tool
            $result = match ($tool->tool_type) {
                'external_api' => $this->executeExternalApiTool($tool, $parameters, $agent),
                'google_sheets' => $this->executeGoogleSheetsTool($tool, $parameters, $agent),
                'excel_local' => $this->executeExcelLocalTool($tool, $parameters, $agent),
                'database_query' => $this->executeDatabaseQueryTool($tool, $parameters),
                'internal_function' => $this->executeInternalFunctionTool($tool, $parameters),
                default => [
                    'success' => false,
                    'error' => "Unknown tool type: {$tool->tool_type}",
                ],
            };

        } catch (\Exception $e) {
            Log::error('Error executing industry tool', [
                'tool_name' => $toolName,
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'tool_name' => $toolName,
            ];
        }
    }

    /**
     * Ejecutar una herramienta específica de un agent (evita problema de múltiples agentes por vendor)
     *
     * @param string $toolName Nombre de la tool
     * @param array $parameters Parámetros para la tool
     * @param int $agentId ID del agente (no del vendor)
     * @param int $vendorId ID del vendor para logging
     * @return array
     */
    public function executeToolForAgent(string $toolName, array $parameters, int $agentId, int $vendorId): array
    {
        try {
            $startTime = microtime(true);

            // 1. Buscar la tool directamente por agent_id (evita subquery problemática)
            $tool = AiAgentTool::where('name', $toolName)
                ->where('ai_agents__id', $agentId)
                ->where('is_active', 1)
                ->first();

            if (!$tool) {
                Log::warning('Tool not found for agent', [
                    'tool_name' => $toolName,
                    'agent_id' => $agentId,
                    'vendor_id' => $vendorId,
                ]);
                return [
                    'success' => false,
                    'error' => "Tool '{$toolName}' not found for agent {$agentId}",
                    'tool_name' => $toolName,
                ];
            }

            // 2. Obtener el agente directamente por ID
            $agent = AiAgent::find($agentId);

            if (!$agent) {
                return [
                    'success' => false,
                    'error' => "Agent {$agentId} not found",
                    'tool_name' => $toolName,
                ];
            }

            // 3. Ejecutar según el tipo de tool
            $result = match ($tool->tool_type) {
                'external_api' => $this->executeExternalApiTool($tool, $parameters, $agent),
                'google_sheets' => $this->executeGoogleSheetsTool($tool, $parameters, $agent),
                'excel_local' => $this->executeExcelLocalTool($tool, $parameters, $agent),
                'database_query' => $this->executeDatabaseQueryTool($tool, $parameters),
                'internal_function' => $this->executeInternalFunctionTool($tool, $parameters),
                'composite' => $this->executeCompositeTool($tool, $parameters, $vendorId),
                default => [
                    'success' => false,
                    'error' => "Unknown tool type: {$tool->tool_type}",
                ],
            };

            // 4. FALLBACK ROUTING: Si la ejecución falló, intentar con DefaultToolsService
            if (($result['success'] ?? false) === false) {
                $fallbackResult = $this->tryFallbackTools($tool->name, $parameters, $agent);
                if ($fallbackResult['success'] ?? false) {
                    $result = $fallbackResult;
                    $result['fallback_used'] = true;
                }
            }

            $executionTime = (int) ((microtime(true) - $startTime) * 1000);

            // 5. Log de la ejecución
            $this->logToolExecution($tool, $parameters, $result, $executionTime);

            // 6. Agregar metadata
            $result['tool_name'] = $toolName;
            $result['execution_time_ms'] = $executionTime;

            return $result;

        } catch (\Exception $e) {
            Log::error('Error executing industry tool', [
                'tool_name' => $toolName,
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'tool_name' => $toolName,
            ];
        }
    }

    /**
     * Busca una tool por nombre, primero custom del vendor luego system
     */
    protected function findTool(string $toolName, int $vendorId): ?AiAgentTool
    {
        // Primero buscar tools personalizadas del vendor
        $customTool = AiAgentTool::where('name', $toolName)
            ->where('ai_agents__id', function ($query) use ($vendorId) {
                $query->select('id')
                    ->from('ai_agents')
                    ->where('vendors__id', $vendorId);
            })
            ->active()
            ->first();

        if ($customTool) {
            return $customTool;
        }

        // Si no hay custom, buscar system tools (ai_agents__id = null)
        return AiAgentTool::where('name', $toolName)
            ->whereNull('ai_agents__id')
            ->active()
            ->first();
    }

    /**
     * Ejecuta una tool de API externa
     *
     * NUEVA REGLA: Cada tool tiene su propia URL configurada
     * FASE 1B: Integración de AIUrlBuilderService para construcción inteligente de URLs
     */
    protected function executeExternalApiTool(AiAgentTool $tool, array $parameters, AiAgent $agent): array
    {
        // Usar la URL de la herramienta, no del agente
        $toolUrl = $tool->external_api_url;

        if (empty($toolUrl)) {
            return [
                'success' => false,
                'error' => 'No external API URL configured for this tool: ' . $tool->name,
            ];
        }

        Log::info('executeExternalApiTool - Calling API', [
            'tool_name' => $tool->name,
            'tool_url' => $toolUrl,
            'method' => $tool->external_api_method ?? 'GET',
            'parameters' => $parameters,
        ]);

        // 🔮 FASE 1B: Construir URL con IA si hay parámetros dinámicos
        $method = $tool->external_api_method ?? 'GET';
        $builtUrl = $toolUrl;

        if (strtoupper($method) === 'GET' && !empty($parameters)) {
            try {
                $urlBuilder = app(\App\Services\AI\AIUrlBuilderService::class);

                // Usar IA para construir la URL con parámetros
                $builtUrl = $urlBuilder->buildUrl(
                    baseUrl: $toolUrl,
                    parameters: $parameters,
                    schema: $tool->parameters_schema ?? [],
                    userQuery: $parameters['query'] ?? '',
                    httpMethod: $method
                );

                Log::info('🔮 AI-built URL', [
                    'tool_name' => $tool->name,
                    'original_url' => $toolUrl,
                    'built_url' => $builtUrl,
                ]);
            } catch (\Exception $e) {
                // Fallback a construcción manual si IA falla
                Log::warning('⚠️ AI URL building failed, using manual fallback', [
                    'error' => $e->getMessage(),
                ]);

                // Construcción manual (código original)
                foreach ($parameters as $key => $value) {
                    $builtUrl = str_replace('{' . $key . '}', $value, $builtUrl);
                }
                $separator = strpos($builtUrl, '?') !== false ? '&' : '?';
                $builtUrl .= $separator . http_build_query($parameters);
            }
        } else {
            // Para POST/PUT, mantener la URL original y procesar body
            foreach ($parameters as $key => $value) {
                $builtUrl = str_replace('{' . $key . '}', $value, $builtUrl);
            }
        }

        // Preparar headers desde la configuración de la tool
        $headers = [];

        // Headers configurados en la tool
        $toolHeaders = $tool->external_api_headers ?? [];
        if (is_string($toolHeaders)) {
            $toolHeaders = json_decode($toolHeaders, true) ?? [];
        }

        foreach ($toolHeaders as $key => $value) {
            $headers[$key] = $value;
        }

        // 🔮 FASE 1B: Construir body con IA para POST/PUT/PATCH
        $body = null;

        if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
            try {
                $urlBuilder = app(\App\Services\AI\AIUrlBuilderService::class);
                $builtBody = $urlBuilder->buildRequestBody(
                    parameters: $parameters,
                    schema: $tool->parameters_schema ?? [],
                    userQuery: $parameters['query'] ?? ''
                );

                $body = json_encode($builtBody);
                $headers['Content-Type'] = 'application/json';

                Log::info('🔮 AI-built body', [
                    'tool_name' => $tool->name,
                    'body' => $body,
                ]);
            } catch (\Exception $e) {
                // Fallback a body manual
                Log::warning('⚠️ AI body building failed, using manual fallback', [
                    'error' => $e->getMessage(),
                ]);
                $body = json_encode($parameters);
                $headers['Content-Type'] = 'application/json';
            }
        }

        try {
            // Usar la URL construida por IA
            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->send($method, $builtUrl, $method === 'GET' ? [] : [
                    'body' => $body
                ]);

            $statusCode = $response->status();

            Log::info('executeExternalApiTool - API Response', [
                'tool_name' => $tool->name,
                'status_code' => $statusCode,
                'success' => $statusCode >= 200 && $statusCode < 300,
            ]);

            if ($statusCode >= 200 && $statusCode < 300) {
                $rawData = $response->json();

                // Transformar respuesta según mapping (si existe)
                $transformedData = $this->transformResponse(
                    $rawData,
                    $tool->external_api_mapping ?? []
                );

                return [
                    'success' => true,
                    'data' => $transformedData,
                    'raw_response' => $rawData,
                ];
            } else {
                return [
                    'success' => false,
                    'error' => "HTTP Error: {$statusCode}",
                    'message' => $response->body(),
                ];
            }

        } catch (\Exception $e) {
            Log::error('executeExternalApiTool - Exception', [
                'tool_name' => $tool->name,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Error executing external API call',
            ];
        }
    }

    /**
     * Ejecuta una tool de Google Sheets
     * Soporta operaciones de lectura (search) y escritura (append, update)
     */
    protected function executeGoogleSheetsTool(AiAgentTool $tool, array $parameters, AiAgent $agent): array
    {
        try {
            $config = $tool->external_api_config ?? [];

            if (empty($config['spreadsheet_id']) || empty($config['sheet_name'])) {
                return [
                    'success' => false,
                    'error' => 'Google Sheets configuration incomplete: spreadsheet_id and sheet_name required',
                ];
            }

            if (empty($config['credentials'])) {
                return [
                    'success' => false,
                    'error' => 'Google Sheets credentials not configured',
                ];
            }

            $credentials = is_string($config['credentials'])
                ? json_decode($config['credentials'], true)
                : $config['credentials'];

            // Determinar si necesitamos permisos de escritura
            $requiresWrite = $tool->canWrite();
            $sheetsService = new GoogleSheetsService($credentials, !$requiresWrite);

            // Determinar la operación a ejecutar
            $operation = $parameters['operation'] ?? 'search';

            // READ: Operación de búsqueda
            if ($operation === 'search') {
                if (!$tool->canRead()) {
                    return [
                        'success' => false,
                        'error' => 'Tool does not support read operations',
                    ];
                }

                $query = $parameters['query'] ?? $parameters['search'] ?? '';

                if (empty($query)) {
                    return [
                        'success' => false,
                        'error' => 'No search query provided',
                    ];
                }

                $results = $sheetsService->search(
                    $config['spreadsheet_id'],
                    $config['sheet_name'],
                    $query,
                    $config['search_column'] ?? 'A'
                );

                if (empty($results)) {
                    return [
                        'success' => false,
                        'error' => 'No results found in Google Sheets',
                    ];
                }

                $mappedResults = [];
                $mapping = $config['data_mapping'] ?? [];

                foreach ($results as $row) {
                    if (!empty($mapping)) {
                        $mappedResults[] = $this->mapSheetRow($row, $mapping);
                    } else {
                        $mappedResults[] = $row;
                    }
                }

                return [
                    'success' => true,
                    'data' => $mappedResults,
                    'count' => count($mappedResults),
                    'source' => 'google_sheets',
                    'operation' => 'search',
                ];
            }

            // WRITE: Operación de agregar fila
            if ($operation === 'append') {
                if (!$tool->canWrite()) {
                    return [
                        'success' => false,
                        'error' => 'Tool does not support write operations',
                    ];
                }

                $rowData = $parameters['data'] ?? $parameters['row'] ?? [];

                if (empty($rowData)) {
                    return [
                        'success' => false,
                        'error' => 'No data provided to append',
                    ];
                }

                $result = $sheetsService->appendRow(
                    $config['spreadsheet_id'],
                    $config['sheet_name'],
                    $rowData
                );

                if (!$result['success']) {
                    return [
                        'success' => false,
                        'error' => $result['error'] ?? 'Failed to append row',
                    ];
                }

                return [
                    'success' => true,
                    'message' => 'Row appended successfully',
                    'updated_range' => $result['updated_range'] ?? null,
                    'source' => 'google_sheets',
                    'operation' => 'append',
                ];
            }

            // WRITE: Operación de actualizar fila
            if ($operation === 'update') {
                if (!$tool->canWrite()) {
                    return [
                        'success' => false,
                        'error' => 'Tool does not support write operations',
                    ];
                }

                $rowNumber = $parameters['row_number'] ?? $parameters['row'] ?? null;

                if (!$rowNumber) {
                    return [
                        'success' => false,
                        'error' => 'Row number is required for update operation',
                    ];
                }

                $rowData = $parameters['data'] ?? $parameters['row_data'] ?? [];

                if (empty($rowData)) {
                    return [
                        'success' => false,
                        'error' => 'No data provided to update',
                    ];
                }

                $result = $sheetsService->updateRow(
                    $config['spreadsheet_id'],
                    $config['sheet_name'],
                    $rowNumber,
                    $rowData
                );

                if (!$result['success']) {
                    return [
                        'success' => false,
                        'error' => $result['error'] ?? 'Failed to update row',
                    ];
                }

                return [
                    'success' => true,
                    'message' => 'Row updated successfully',
                    'updated_range' => $result['updated_range'] ?? null,
                    'source' => 'google_sheets',
                    'operation' => 'update',
                ];
            }

            // WRITE: Operación de buscar y actualizar
            if ($operation === 'find_and_update') {
                if (!$tool->canWrite()) {
                    return [
                        'success' => false,
                        'error' => 'Tool does not support write operations',
                    ];
                }

                $searchColumn = $parameters['search_column'] ?? $config['search_column'] ?? 'A';
                $searchValue = $parameters['search_value'] ?? $parameters['value'] ?? '';
                $updateData = $parameters['update_data'] ?? $parameters['data'] ?? [];

                if (empty($searchValue) || empty($updateData)) {
                    return [
                        'success' => false,
                        'error' => 'Search value and update data are required',
                    ];
                }

                $result = $sheetsService->findAndUpdateRows(
                    $config['spreadsheet_id'],
                    $config['sheet_name'],
                    $searchColumn,
                    $searchValue,
                    $updateData
                );

                if (!$result['success']) {
                    return [
                        'success' => false,
                        'error' => $result['error'] ?? 'Failed to find and update',
                    ];
                }

                return [
                    'success' => true,
                    'message' => 'Rows updated successfully',
                    'matched_count' => $result['matched_count'] ?? 0,
                    'updated_rows' => $result['updated_rows'] ?? 0,
                    'source' => 'google_sheets',
                    'operation' => 'find_and_update',
                ];
            }

            return [
                'success' => false,
                'error' => "Unknown operation: {$operation}",
            ];

        } catch (\Exception $e) {
            Log::error('Error executing Google Sheets tool', [
                'tool_name' => $tool->name,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Google Sheets error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Ejecuta una tool de Excel Local
     */
    protected function executeExcelLocalTool(AiAgentTool $tool, array $parameters, AiAgent $agent): array
    {
        try {
            $config = $tool->external_api_config ?? [];

            if (empty($config['excel_file_uid'])) {
                return [
                    'success' => false,
                    'error' => 'Excel file UID not configured',
                ];
            }

            // Buscar el archivo Excel
            $excelFile = VendorExcelFile::where('uid', $config['excel_file_uid'])
                ->where('vendors__id', $agent->vendors__id)
                ->active()
                ->first();

            if (!$excelFile) {
                return [
                    'success' => false,
                    'error' => 'Excel file not found or not active',
                ];
            }

            // Obtener datos del JSON
            $data = $excelFile->data;
            $headers = $data['headers'] ?? [];
            $rows = $data['rows'] ?? [];

            // Obtener query de búsqueda
            $query = $parameters['query'] ?? $parameters['search'] ?? '';

            if (empty($query)) {
                return [
                    'success' => false,
                    'error' => 'No search query provided',
                ];
            }

            // Determinar columna de búsqueda
            $searchColumn = $config['search_column'] ?? 'A';
            $columnIndex = $this->getColumnIndex($searchColumn, $headers);

            if ($columnIndex === null) {
                return [
                    'success' => false,
                    'error' => "Search column '{$searchColumn}' not found in Excel headers",
                ];
            }

            // Buscar coincidencias
            $results = [];
            $searchLower = strtolower($query);

            foreach ($rows as $row) {
                $rowValues = array_values($row);

                if (isset($rowValues[$columnIndex])) {
                    $cellValue = strtolower($rowValues[$columnIndex]);

                    if (strpos($cellValue, $searchLower) !== false) {
                        $results[] = $row;
                    }
                }
            }

            if (empty($results)) {
                return [
                    'success' => false,
                    'error' => 'No results found in Excel file',
                ];
            }

            // Mapear resultados según configuración
            $mappedResults = [];
            $mapping = $config['data_mapping'] ?? [];

            foreach ($results as $row) {
                if (!empty($mapping)) {
                    $mappedResults[] = $this->mapExcelRow($row, $mapping);
                } else {
                    $mappedResults[] = $row;
                }
            }

            // Marcar como usado
            $excelFile->markAsUsed();

            return [
                'success' => true,
                'data' => $mappedResults,
                'count' => count($mappedResults),
                'source' => 'excel_local',
                'file_name' => $excelFile->file_name,
            ];

        } catch (\Exception $e) {
            Log::error('Error executing Excel Local tool', [
                'tool_name' => $tool->name,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Excel Local error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get column index from column letter or header name
     */
    protected function getColumnIndex(string $column, array $headers): ?int
    {
        // Si es una letra (A, B, C...)
        if (preg_match('/^[A-Z]+$/', $column)) {
            $index = 0;
            for ($i = 0; $i < strlen($column); $i++) {
                $index = $index * 26 + (ord($column[$i]) - ord('A'));
            }
            return $index;
        }

        // Si es un nombre de header, buscarlo
        foreach ($headers as $index => $header) {
            if (strcasecmp($header, $column) === 0) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Mapea una fila de Excel según el mapeo configurado
     */
    protected function mapExcelRow(array $row, array $mapping): array
    {
        $mapped = [];

        foreach ($mapping as $field => $columnKey) {
            if (is_string($columnKey)) {
                $mapped[$field] = $row[$columnKey] ?? null;
            } elseif (is_array($columnKey)) {
                foreach ($columnKey as $col) {
                    if (isset($row[$col])) {
                        $mapped[$field] = $row[$col];
                        break;
                    }
                }
            }
        }

        return $mapped;
    }

    /**
     * Mapea una fila de Sheet según el mapeo configurado
     */
    protected function mapSheetRow(array $row, array $mapping): array
    {
        $mapped = [];

        foreach ($mapping as $field => $columnKey) {
            if (is_string($columnKey)) {
                $mapped[$field] = $row[$columnKey] ?? null;
            } elseif (is_array($columnKey)) {
                foreach ($columnKey as $col) {
                    if (isset($row[$col])) {
                        $mapped[$field] = $row[$col];
                        break;
                    }
                }
            }
        }

        return $mapped;
    }

    /**
     * Ejecuta una tool de consulta a base de datos
     *
     * Ejecuta queries SQL seguras (solo SELECT) configuradas en la herramienta.
     * Valida la query antes de ejecutar para prevenir SQL injection.
     *
     * @param AiAgentTool $tool La herramienta configurada
     * @param array $parameters Parámetros para la query
     * @return array Resultados de la query o error
     */
    protected function executeDatabaseQueryTool(AiAgentTool $tool, array $parameters): array
    {
        try {
            $config = $tool->external_api_config ?? [];

            // Validar que exista una query configurada
            if (empty($config['query'])) {
                return [
                    'success' => false,
                    'error' => 'Database query not configured in tool configuration',
                ];
            }

            $query = trim($config['query']);
            $maxRows = $config['max_rows'] ?? 100;
            $resultMapping = $config['result_mapping'] ?? [];

            // Validación de seguridad: Solo permitir SELECT
            if (!$this->isSafeSelectQuery($query)) {
                return [
                    'success' => false,
                    'error' => 'Only SELECT queries are allowed. INSERT, UPDATE, DELETE, DROP, etc. are prohibited for security reasons.',
                ];
            }

            // Validar que la herramienta tenga permisos de lectura
            if (!$tool->canRead()) {
                return [
                    'success' => false,
                    'error' => 'Tool does not support read operations',
                ];
            }

            // Preparar y ejecutar la query con parámetros
            $results = $this->executeSafeQuery($query, $parameters, $maxRows);

            if (empty($results)) {
                return [
                    'success' => true,
                    'data' => [],
                    'count' => 0,
                    'message' => 'Query executed successfully but returned no results',
                    'source' => 'database',
                ];
            }

            // Mapear resultados según la configuración
            $mappedResults = [];
            foreach ($results as $row) {
                if (!empty($resultMapping)) {
                    $mappedResults[] = $this->mapDatabaseRow($row, $resultMapping);
                } else {
                    $mappedResults[] = $row;
                }
            }

            return [
                'success' => true,
                'data' => $mappedResults,
                'count' => count($mappedResults),
                'source' => 'database',
            ];

        } catch (\Exception $e) {
            Log::error('Database query tool execution error', [
                'tool_id' => $tool->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Database query error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Valida que una query sea un SELECT seguro
     *
     * @param string $query La query SQL a validar
     * @return bool True si es segura, false si no
     */
    protected function isSafeSelectQuery(string $query): bool
    {
        $queryUpper = strtoupper(trim($query));

        // Debe empezar con SELECT
        if (!str_starts_with($queryUpper, 'SELECT')) {
            return false;
        }

        // Palabras peligrosas prohibidas
        $dangerousKeywords = [
            'DROP', 'DELETE', 'INSERT', 'UPDATE', 'ALTER',
            'CREATE', 'TRUNCATE', 'EXEC', 'EXECUTE', 'SCRIPT',
            '--', ';--', '/*', '*/', 'xp_', 'sp_'
        ];

        foreach ($dangerousKeywords as $keyword) {
            if (str_contains($queryUpper, $keyword)) {
                return false;
            }
        }

        // No permitir múltiples statements (punto y coma)
        if (str_contains($query, ';')) {
            return false;
        }

        return true;
    }

    /**
     * Ejecuta una query SQL de forma segura usando prepared statements
     *
     * @param string $query La query SQL con placeholders :param
     * @param array $parameters Parámetros para bindear
     * @param int $maxRows Máximo de filas a retornar
     * @return array Resultados de la query
     */
    protected function executeSafeQuery(string $query, array $parameters, int $maxRows): array
    {
        $connection = config('database.default', 'mysql');
        $db = \DB::connection($connection);

        // Agregar límite de filas si no está presente en la query
        if (!str_contains(strtoupper($query), 'LIMIT')) {
            $query .= " LIMIT {$maxRows}";
        }

        // Reemplazar placeholders :param por ?
        $query = preg_replace('/:(\w+)/', '?', $query);

        // Obtener valores de parámetros en orden
        $values = [];
        foreach ($parameters as $key => $value) {
            // Solo incluir parámetros que están en la query
            if (str_contains($query, '?')) {
                $values[] = $value;
            }
        }

        // Ejecutar la query usando prepared statement
        $results = $db->select($query, $values);

        return $results ?? [];
    }

    /**
     * Mapea una fila de resultados de BD según el schema de mapeo
     *
     * @param object|array $row La fila de resultados
     * @param array $mapping El schema de mapeo ['origen' => 'destino']
     * @return array La fila mapeada
     */
    protected function mapDatabaseRow($row, array $mapping): array
    {
        $mapped = [];

        foreach ($mapping as $sourceField => $destField) {
            // Soportar arrays anidados para el destino: 'data.name' => ['data', 'name']
            if (is_array($destField)) {
                $value = $this->getNestedValue($row, $sourceField);
                $this->setNestedValue($mapped, $destField, $value);
            } else {
                $mapped[$destField] = $this->getNestedValue($row, $sourceField);
            }
        }

        // Si no hay mapeo para un campo, incluirlo tal cual
        foreach ((array) $row as $key => $value) {
            if (!isset($mapped[$key])) {
                $mapped[$key] = $value;
            }
        }

        return $mapped;
    }

    /**
     * Obtiene un valor anidado de un array u objeto usando notación de puntos
     *
     * @param object|array $data
     * @param string $path 'user.profile.name'
     * @return mixed
     */
    protected function getNestedValue($data, string $path)
    {
        $keys = explode('.', $path);
        $value = $data;

        foreach ($keys as $key) {
            if (is_array($value)) {
                $value = $value[$key] ?? null;
            } elseif (is_object($value)) {
                $value = $value->$key ?? null;
            } else {
                return null;
            }
        }

        return $value;
    }

    /**
     * Establece un valor anidado en un array usando notación de puntos
     *
     * @param array &$array
     * @param array $path ['data', 'name']
     * @param mixed $value
     * @return void
     */
    protected function setNestedValue(array &$array, array $path, $value): void
    {
        $current = &$array;

        foreach ($path as $i => $key) {
            if ($i === count($path) - 1) {
                $current[$key] = $value;
            } else {
                if (!isset($current[$key]) || !is_array($current[$key])) {
                    $current[$key] = [];
                }
                $current = &$current[$key];
            }
        }
    }

    /**
     * Ejecuta una tool de función interna
     *
     * Ejecuta funciones PHP predefinidas del sistema usando el InternalFunctionToolExecutor.
     *
     * @param AiAgentTool $tool La herramienta configurada
     * @param array $parameters Parámetros para la función
     * @return array Resultado de la ejecución
     */
    protected function executeInternalFunctionTool(AiAgentTool $tool, array $parameters): array
    {
        try {
            $config = $tool->external_api_config ?? [];

            // Obtener el nombre de la función a ejecutar
            $functionName = $config['function_name'] ?? null;

            if (!$functionName) {
                return [
                    'success' => false,
                    'error' => 'No function name specified in tool configuration',
                ];
            }

            // Determinar tipo de función
            $functionType = $config['function_type'] ?? 'system';

            if ($functionType === 'system') {
                // Ejecutar función del sistema predefinida
                $executor = new \App\Services\InternalFunctionToolExecutor();
                $result = $executor->execute($functionName, $parameters);

                if (!$result['success']) {
                    return [
                        'success' => false,
                        'error' => $result['error'] ?? 'Unknown error executing function',
                    ];
                }

                return [
                    'success' => true,
                    'data' => $result['result'],
                    'function' => $functionName,
                    'source' => 'internal_function',
                ];

            } elseif ($functionType === 'custom') {
                // Función personalizada por vendor
                // TODO: Implementar ejecución de funciones custom
                return [
                    'success' => false,
                    'error' => 'Custom functions not implemented yet',
                ];

            } else {
                return [
                    'success' => false,
                    'error' => "Unknown function type: {$functionType}",
                ];
            }

        } catch (\Exception $e) {
            Log::error('Internal function tool execution error', [
                'tool_id' => $tool->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Internal function error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Ejecuta una tool compuesta (múltiples tools en secuencia)
     *
     * Ejecuta múltiples herramientas en secuencia, pasando resultados de una a la siguiente.
     *
     * @param AiAgentTool $tool La herramienta compuesta configurada
     * @param array $parameters Parámetros de entrada
     * @param int $vendorId ID del vendor
     * @return array Resultados combinados
     */
    protected function executeCompositeTool(AiAgentTool $tool, array $parameters, int $vendorId): array
    {
        try {
            $config = $tool->external_api_config ?? [];

            // Validar que existan los steps configurados
            if (empty($config['steps']) || !is_array($config['steps'])) {
                return [
                    'success' => false,
                    'error' => 'Composite tool configuration missing steps',
                ];
            }

            // Crear el executor de herramientas compuestas
            $executor = new \App\Services\CompositeToolExecutor($this);

            // Necesitamos obtener el agente para pasar al executor
            $agent = AiAgent::find($tool->ai_agents__id);

            if (!$agent) {
                return [
                    'success' => false,
                    'error' => 'Associated AI Agent not found',
                ];
            }

            // Ejecutar la herramienta compuesta
            $result = $executor->execute($tool, $parameters, $vendorId, $agent);

            return $result;

        } catch (\Exception $e) {
            Log::error('Composite tool execution error', [
                'tool_id' => $tool->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Composite tool error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Construye la URL reemplazando placeholders
     */
    protected function buildUrl(string $baseUrl, string $endpoint, array $parameters): string
    {
        $url = rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/');

        // Reemplazar placeholders en la URL {param}
        foreach ($parameters as $key => $value) {
            $url = str_replace('{' . $key . '}', $value, $url);
        }

        return $url;
    }

    /**
     * Construye los headers para la request
     */
    protected function buildHeaders(AiAgentTool $tool, AiAgent $agent): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        // Headers configurados en la tool
        if ($tool->external_api_headers) {
            $headers = array_merge($headers, $tool->external_api_headers);
        }

        // Authorization header desde el agent
        if (!empty($agent->external_api_token)) {
            $headers['Authorization'] = 'Bearer ' . $agent->external_api_token;
        }

        return $headers;
    }

    /**
     * Construye el body para POST/PUT
     */
    protected function buildBody(AiAgentTool $tool, array $parameters): array
    {
        // Si hay un template de body, usarlo
        if (!empty($tool->external_api_body_template)) {
            $body = $tool->external_api_body_template;

            // Reemplazar placeholders
            foreach ($parameters as $key => $value) {
                $body = str_replace('{' . $key . '}', $value, $body);
            }

            return json_decode($body, true) ?? [];
        }

        // Si no hay template, usar los parámetros directamente
        return $parameters;
    }

    /**
     * Transforma la respuesta de la API según el mapping configurado
     */
    protected function transformResponse(array $rawData, array $mapping): array
    {
        if (empty($mapping)) {
            return $rawData;
        }

        $transformed = [];

        foreach ($mapping as $targetKey => $sourcePath) {
            $value = $this->getNestedValue($rawData, $sourcePath);

            if ($value !== null) {
                $transformed[$targetKey] = $value;
            }
        }

        // Si no se pudo mapear nada, retornar data original
        if (empty($transformed)) {
            return $rawData;
        }

        return $transformed;
    }

    /**
     * Guarda el log de ejecución de la tool
     */
    protected function logToolExecution(AiAgentTool $tool, array $parameters, array $result, int $executionTime): void
    {
        // Obtener vendor_id desde el tool
        $agent = AiAgent::find($tool->ai_agents__id);
        $vendorId = $agent ? $agent->vendors__id : null;

        // Crear log en ai_agent_tool_logs con las columnas correctas
        try {
            \App\Models\AiAgentToolLog::create([
                'vendors__id' => $vendorId,
                'tool_name' => $tool->name,
                'data_source' => $tool->tool_type,
                'parameters' => json_encode($parameters),
                'response_body' => json_encode($result),
                'http_status_code' => $result['success'] ? 200 : 500,
                'execution_time_ms' => $executionTime,
                'success' => $result['success'] ? 1 : 0,
                'error_message' => $result['error'] ?? null,
                'was_cached' => 0,
                'executed_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Could not log tool execution', [
                'error' => $e->getMessage(),
                'tool_name' => $tool->name,
            ]);
        }

        // También log en Laravel
        Log::info('Tool executed', [
            'tool_name' => $tool->name,
            'success' => $result['success'],
            'execution_time_ms' => $executionTime,
        ]);
    }

    /**
     * Obtiene las tools disponibles para un agente
     *
     * NUEVA REGLA: TODAS las herramientas son personalizadas.
     * Cada industria solo tiene un prompt detallado, las tools las crea el usuario.
     */
    public function getToolsForAgent(AiAgent $agent): array
    {
        // SOLO buscar herramientas personalizadas del agente
        // Ya no hay herramientas "globales" por industria
        $customTools = AiAgentTool::where('ai_agents__id', $agent->id)
            ->where('is_active', 1)
            ->get();

        Log::info('IndustryToolService::getToolsForAgent - Custom tools loaded', [
            'agent_id' => $agent->id,
            'agent_name' => $agent->name,
            'tools_count' => $customTools->count(),
        ]);

        return $customTools->map(function ($tool) {
            // Usar descripción enriquecida por IA si está disponible y habilitada
            $toolDescription = $tool->description;
            if (!empty($tool->llm_description)
                && (!isset($tool->enrichment_enabled) || $tool->enrichment_enabled)
                && (!isset($tool->enrichment_confidence) || $tool->enrichment_confidence >= 0.5)
            ) {
                $toolDescription = $tool->llm_description;
            }

            return [
                'name' => $tool->name,
                'display_name' => $tool->display_name,
                'description' => $toolDescription,
                // Usar user_description si existe, tiene el detalle de cómo usar la tool
                'user_description' => $tool->user_description ?? $tool->description,
                'parameters' => $tool->parameters_schema ?? $this->getDefaultParametersSchema($tool),
                'tool_type' => $tool->tool_type,
                'external_api_url' => $tool->external_api_url,
                'external_api_method' => $tool->external_api_method ?? 'GET',
                // Agregar metadata de enriquecimiento para debug
                '_enriched' => !empty($tool->llm_description),
            ];
        })->toArray();
    }

    /**
     * Genera un schema de parámetros por defecto para tools que no tienen uno
     */
    protected function getDefaultParametersSchema(AiAgentTool $tool): array
    {
        // Para external_api, crear parámetros dinámicos según los headers
        if ($tool->tool_type === 'external_api') {
            return [
                'type' => 'object',
                'properties' => [
                    'query' => [
                        'type' => 'string',
                        'description' => 'Consulta o búsqueda del usuario',
                    ],
                ],
                'required' => ['query'],
            ];
        }

        // Para google_sheets
        if ($tool->tool_type === 'google_sheets') {
            $config = $tool->external_api_config ?? [];
            return [
                'type' => 'object',
                'properties' => [
                    'search_term' => [
                        'type' => 'string',
                        'description' => 'Término a buscar en la columna ' . ($config['search_column'] ?? 'A'),
                    ],
                ],
                'required' => ['search_term'],
            ];
        }

        // Para excel_local
        if ($tool->tool_type === 'excel_local') {
            $config = $tool->external_api_config ?? [];
            return [
                'type' => 'object',
                'properties' => [
                    'search_term' => [
                        'type' => 'string',
                        'description' => 'Término a buscar en la columna ' . ($config['search_column'] ?? 'A'),
                    ],
                ],
                'required' => ['search_term'],
            ];
        }

        return [
            'type' => 'object',
            'properties' => [
                'query' => [
                    'type' => 'string',
                    'description' => 'Consulta del usuario',
                ],
            ],
            'required' => ['query'],
        ];
    }

    /**
     * Obtiene los tools como formato Prism para Function Calling
     */
    public function getPrismToolsForAgent(AiAgent $agent): array
    {
        $tools = $this->getToolsForAgent($agent);

        return array_map(function ($tool) {
            return [
                'name' => $tool['name'],
                'description' => $tool['description'],
                'parameters' => $tool['parameters'],
            ];
        }, $tools);
    }

    /**
     * Obtiene las herramientas disponibles para una industria
     */
    public function getToolsForIndustry(string $industryType): array
    {
        // Legacy tool name mapping - maps old tool names to actual tool names in database
        $toolNameMapping = [
            'clinic' => [
                'agendar_turno' => 'reservar_turno',
                'consultar_disponibilidad' => 'buscar_turnos_disponibles',
                'confirmar_turno' => 'reservar_turno',
                'cancelar_turno' => 'cancelar_turno',
                'informar_horarios' => 'listar_profesionales',
                'consultar_especialidades' => 'listar_especialidades',
                'buscar_especialista' => 'listar_profesionales',
            ],
            'restaurant' => [
                'consultar_menu' => 'consultar_menu',
                'hacer_reserva' => 'reservar_mesa',
                'consultar_disponibilidad' => 'verificar_disponibilidad_restaurante',
            ],
            'retail' => [
                'buscar_producto' => 'buscar_producto_retail',
                'consultar_stock' => 'consultar_stock_retail',
                'consultar_precio' => 'consultar_precio_retail',
            ],
            'services' => [
                'agendar_cita' => 'agendar_cita',
                'consultar_disponibilidad' => 'consultar_disponibilidad_servicio',
                'consultar_servicios' => 'listar_servicios_disponibles',
            ],
            'pharmacy' => [
                'buscar_producto' => 'buscar_producto_retail',
                'consultar_stock' => 'consultar_stock_retail',
                'consultar_precio' => 'consultar_precio_retail',
                'verificar_obra_social' => 'verificar_obra_social_clinica',
            ],
            'distribuidora' => [
                'buscar_producto' => 'buscar_producto_retail',
                'consultar_stock' => 'consultar_stock_retail',
                'consultar_precio' => 'consultar_precio_retail',
            ],
        ];

        $mapping = $toolNameMapping[$industryType] ?? [];

        // Get all tool names we need to fetch
        $toolNamesToFetch = array_values(array_unique(array_filter($mapping)));

        if (empty($toolNamesToFetch)) {
            return [];
        }

        $tools = AiAgentTool::whereNull('ai_agents__id')
            ->active()
            ->whereIn('name', $toolNamesToFetch)
            ->get()
            ->keyBy('name'); // Key by name for easy lookup

        // Map back to original names and return
        $result = [];
        foreach ($mapping as $originalName => $actualName) {
            if (isset($tools[$actualName])) {
                $tool = $tools[$actualName];
                $result[$originalName] = [
                    'id' => $tool->id,
                    'uid' => $tool->uid,
                    'name' => $originalName, // Use original name for frontend compatibility
                    'actual_name' => $actualName, // Store actual name for reference
                    'display_name' => $tool->display_name,
                    'description' => $tool->description,
                    'tool_type' => $tool->tool_type,
                    'operation_type' => $tool->operation_type ?? 'read',
                    'is_active' => $tool->is_active,
                    'external_api_config' => $tool->external_api_config ?? [],
                    'external_api_url' => $tool->external_api_url,
                    'external_api_method' => $tool->external_api_method ?? 'GET',
                    'parameters_schema' => $tool->parameters_schema ?? [],
                ];
            }
        }

        return array_values($result); // Return indexed array instead of associative
    }

    /**
     * Obtener herramientas desde plantillas del sistema
     * Nuevo método para soportar el sistema de plantillas
     */
    public function getToolsFromTemplates(string $industryType): array
    {
        $templates = \App\Models\AiAgentToolTemplate::active()
            ->system()
            ->byCategory($industryType)
            ->orderBy('name')
            ->get();

        $result = [];
        foreach ($templates as $template) {
            $result[] = [
                'id' => $template->id,
                'uid' => $template->uid,
                'name' => $template->name,
                'actual_name' => $template->name,
                'display_name' => $template->display_name,
                'description' => $template->description,
                'tool_type' => $template->data_source_type,
                'operation_type' => $template->operation_type,
                'is_active' => $template->is_active,
                'external_api_url' => $template->external_api_url_template,
                'external_api_method' => $template->external_api_method,
                'parameters_schema' => $template->parameters_schema,
                'external_api_mapping' => $template->external_api_mapping,
                'integration_provider' => $template->integration_provider,
                'is_template' => true,
                'template_id' => $template->id,
            ];
        }

        return $result;
    }

    /**
     * Obtener todas las herramientas disponibles para una industria
     * Incluye tanto las herramientas legacy como las plantillas del sistema
     */
    public function getAllToolsForIndustry(string $industryType): array
    {
        // Obtener herramientas desde plantillas (nuevo)
        $templateTools = $this->getToolsFromTemplates($industryType);

        // Obtener herramientas legacy (existente)
        $legacyTools = $this->getToolsForIndustry($industryType);

        // Combinar, priorizando las plantillas
        $existingNames = array_column($templateTools, 'name');
        $combined = $templateTools;

        foreach ($legacyTools as $legacyTool) {
            if (!in_array($legacyTool['name'], $existingNames)) {
                $legacyTool['is_template'] = false;
                $combined[] = $legacyTool;
            }
        }

        return $combined;
    }

    /**
     * Crear una herramienta desde una plantilla para un agente
     */
    public function createToolFromTemplate(int $agentId, int $templateId, array $config = []): \App\Models\AiAgentTool
    {
        $template = \App\Models\AiAgentToolTemplate::active()->findOrFail($templateId);

        // Crear la herramienta
        $tool = \App\Models\AiAgentTool::create([
            'ai_agents__id' => $agentId,
            'uid' => \YesSecurity::generateUid(),
            'name' => $template->name,
            'display_name' => $template->display_name,
            'description' => $template->description,
            'tool_type' => $template->data_source_type,
            'operation_type' => $template->operation_type,
            'external_api_url' => $config['external_api_url'] ?? $template->external_api_url_template,
            'external_api_method' => $template->external_api_method,
            'external_api_headers' => $config['external_api_headers'] ?? $template->external_api_headers_template,
            'external_api_body_template' => $template->external_api_body_template,
            'external_api_mapping' => $template->external_api_mapping,
            'parameters_schema' => $template->parameters_schema,
            'cache_ttl' => $template->cache_ttl,
            'cache_key_prefix' => $template->cache_key_prefix,
            // Nuevos campos
            'tool_template_id' => $templateId,
            'is_custom' => true,
            'third_party_credentials' => $config['third_party_credentials'] ?? null,
            'third_party_integration_id' => $config['third_party_integration_id'] ?? null,
            'is_active' => true,
            'status' => 1,
        ]);

        // Actualizar el agente para incluir esta herramienta
        $agent = \App\Models\AiAgent::find($agentId);
        if ($agent) {
            $enabledTools = $agent->enabled_tools ?? [];
            if (!in_array($tool->name, $enabledTools)) {
                $enabledTools[] = $tool->name;
                $agent->enabled_tools = $enabledTools;
                $agent->save();
            }
        }

        return $tool->fresh();
    }

    /**
     * ============================================================
     * FALLBACK ROUTING - Herramientas por defecto
     * ============================================================
     */

    /**
     * Intentar ejecutar una herramienta de fallback cuando la original falla
     *
     * Fallback routing strategy:
     * 1. ¿Es una herramienta estándar de agendamiento? -> QuickSchedule
     * 2. ¿Es una herramienta estándar de pedidos? -> QuickOrder
     * 3. ¿Es una herramienta de búsqueda de conocimiento? -> InternalKnowledge
     *
     * @param string $toolName Nombre de la herramienta que falló
     * @param array $parameters Parámetros originales
     * @param AiAgent $agent El agente
     * @return array Resultado del fallback o error
     */
    protected function tryFallbackTools(string $toolName, array $parameters, AiAgent $agent): array
    {
        $defaultToolsService = app(DefaultToolsService::class);

        // Mapear nombres comunes de herramientas a tipos de fallback
        $fallbackMapping = [
            // Agendamiento / Citas / Turnos
            'agendar_turno' => 'quick_schedule',
            'reservar_turno' => 'quick_schedule',
            'schedule_appointment' => 'quick_schedule',
            'book_appointment' => 'quick_schedule',
            'agendar_cita' => 'quick_schedule',
            'reservar_mesa' => 'quick_schedule',
            'verificar_disponibilidad_restaurante' => 'quick_schedule',

            // Pedidos / Compras
            'quick_order' => 'quick_order',
            'registrar_pedido' => 'quick_order',
            'create_order' => 'quick_order',
            'take_order' => 'quick_order',

            // Búsqueda de conocimiento
            'internal_knowledge' => 'internal_knowledge',
            'search_knowledge' => 'internal_knowledge',
            'buscar_conocimiento' => 'internal_knowledge',
        ];

        // Verificar si la herramienta tiene un fallback configurado
        $fallbackType = $fallbackMapping[$toolName] ?? null;

        // Si no hay mapeo directo, verificar por patrones en el nombre
        if (!$fallbackType) {
            if (preg_match('/(agendar|reservar|turno|cita|mesa|disponibilidad)/i', $toolName)) {
                $fallbackType = 'quick_schedule';
            } elseif (preg_match('/(pedido|orden|compra|order)/i', $toolName)) {
                $fallbackType = 'quick_order';
            } elseif (preg_match('/(buscar|search|conocimiento|knowledge)/i', $toolName)) {
                $fallbackType = 'internal_knowledge';
            }
        }

        // Si no se determinó ningún tipo de fallback, retornar error
        if (!$fallbackType) {
            return [
                'success' => false,
                'error' => "Tool '{$toolName}' failed and no fallback available",
            ];
        }

        // Verificar si el agente tiene este fallback habilitado
        if (!$agent->hasFallbackTool($fallbackType)) {
            return [
                'success' => false,
                'error' => "Tool '{$toolName}' failed but fallback '{$fallbackType}' is not enabled for this agent",
            ];
        }

        // Ejecutar el fallback
        Log::info('IndustryToolService: Using fallback tool', [
            'original_tool' => $toolName,
            'fallback_type' => $fallbackType,
            'agent_id' => $agent->id,
        ]);

        return $defaultToolsService->executeFallback(
            $agent,
            $fallbackType,
            array_merge($parameters, [
                'vendor_id' => $agent->vendors__id,
                'agent_id' => $agent->id,
            ])
        );
    }

    /**
     * Verifica si una herramienta tiene disponible un fallback
     *
     * @param string $toolName Nombre de la herramienta
     * @param AiAgent $agent El agente
     * @return bool True si hay fallback disponible
     */
    public function hasFallbackAvailable(string $toolName, AiAgent $agent): bool
    {
        $fallbackMapping = [
            'agendar_turno' => 'quick_schedule',
            'reservar_turno' => 'quick_schedule',
            'schedule_appointment' => 'quick_schedule',
            'book_appointment' => 'quick_schedule',
            'agendar_cita' => 'quick_schedule',
            'reservar_mesa' => 'quick_schedule',
            'quick_order' => 'quick_order',
            'registrar_pedido' => 'quick_order',
            'create_order' => 'quick_order',
            'internal_knowledge' => 'internal_knowledge',
        ];

        $fallbackType = $fallbackMapping[$toolName] ?? null;

        if (!$fallbackType) {
            if (preg_match('/(agendar|reservar|turno|cita|mesa)/i', $toolName)) {
                $fallbackType = 'quick_schedule';
            } elseif (preg_match('/(pedido|orden|compra|order)/i', $toolName)) {
                $fallbackType = 'quick_order';
            } elseif (preg_match('/(buscar|search|conocimiento|knowledge)/i', $toolName)) {
                $fallbackType = 'internal_knowledge';
            }
        }

        return $fallbackType && $agent->hasFallbackTool($fallbackType);
    }
}
