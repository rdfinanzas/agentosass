<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\AiAgent;
use App\Models\AiAgentToolLog;
use App\Models\VendorExcelFile;

/**
 * Tool Executor Service
 *
 * Servicio inteligente que ejecuta herramientas de IA con múltiples fuentes de datos.
 * Router que determina automáticamente qué fuente usar (API, Google Sheets, Excel).
 *
 * @package App\Services
 */
class ToolExecutorService
{
    /**
     * Tiempos de caché por tipo de operación
     */
    private const CACHE_TTL_READ = 300;      // 5 minutos para lecturas
    private const CACHE_TTL_WRITE = 0;        // No cachear escrituras

    /**
     * Máximo número de reintentos
     */
    private const MAX_RETRIES = 2;

    /**
     * Servicios de datos
     */
    protected ExternalApiService $externalApiService;
    protected ExcelProcessorService $excelProcessor;

    public function __construct(
        ExternalApiService $externalApiService,
        ExcelProcessorService $excelProcessor
    ) {
        $this->externalApiService = $externalApiService;
        $this->excelProcessor = $excelProcessor;
    }

    /**
     * Ejecutar una herramienta para un agente
     *
     * Este es el método principal que:
     * 1. Determina la fuente de datos configurada para el agente
     * 2. Ejecuta la operación en la fuente correcta
     * 3. Maneja errores y retries
     * 4. Loguea para debugging
     *
     * @param string $toolName Nombre de la herramienta
     * @param array $arguments Argumentos de la función
     * @param AiAgent $agent Agente que ejecuta
     * @param string $actualToolName Nombre real de la herramienta (por mapeo legacy)
     * @return array Respuesta con éxito/error
     */
    public function executeTool(
        string $toolName,
        array $arguments,
        AiAgent $agent,
        string $actualToolName = null
    ): array {
        $startTime = microtime(true);
        $vendorId = $agent->vendors__id;

        // Usar el nombre real si está mapeado
        $toolIdentifier = $actualToolName ?? $toolName;

        try {
            // 1. Determinar la fuente de datos configurada
            $dataSource = $this->determineDataSource($agent, $toolIdentifier);

            // 2. Validar compatibilidad de fuente de datos con operación
            $this->validateDataSourceCompatibility($dataSource, $toolIdentifier, $agent);

            // 3. Ejecutar según la fuente de datos
            $result = match ($dataSource) {
                'google_sheets' => $this->executeGoogleSheets($toolIdentifier, $arguments, $agent),
                'excel_local' => $this->executeExcel($toolIdentifier, $arguments, $agent),
                'external_api' => $this->executeExternalApi($toolIdentifier, $arguments, $agent),
                'third_party_integration' => $this->executeThirdPartyIntegration($toolIdentifier, $arguments, $agent),
                default => $this->executeDefault($toolIdentifier, $arguments, $agent),
            };

            $executionTime = (int) ((microtime(true) - $startTime) * 1000);

            // 4. Log exitoso
            $this->logExecution(
                $toolIdentifier,
                $vendorId,
                $arguments,
                $result,
                $dataSource,
                false,
                $startTime,
                null,
                null,
                $executionTime,
                true
            );

            return [
                'success' => true,
                'data' => $result['data'] ?? $result,
                'source' => $dataSource,
                'execution_time_ms' => $executionTime,
                'cached' => $result['cached'] ?? false,
            ];

        } catch (\Exception $e) {
            $executionTime = (int) ((microtime(true) - $startTime) * 1000);

            // Log de error
            $this->logExecution(
                $toolIdentifier,
                $vendorId,
                $arguments,
                null,
                $dataSource ?? 'unknown',
                false,
                $startTime,
                null,
                null,
                $executionTime,
                false,
                $e->getMessage()
            );

            Log::error('Tool execution failed', [
                'tool' => $toolIdentifier,
                'agent_id' => $agent->id,
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'source' => $dataSource ?? 'unknown',
                'execution_time_ms' => $executionTime,
            ];
        }
    }

    /**
     * Determinar la fuente de datos configurada para una herramienta
     *
     * Prioridad: Google Sheets > Excel Local > API Externa
     *
     * @param AiAgent $agent
     * @param string $toolName
     * @return string google_sheets|excel_local|external_api
     */
    protected function determineDataSource(AiAgent $agent, string $toolName): string
    {
        $toolApis = $agent->tool_apis ?? [];

        // Verificar si está configurado Google Sheets
        if (isset($toolApis["gs_{$toolName}_enabled"]) && $toolApis["gs_{$toolName}_enabled"] === '1') {
            return 'google_sheets';
        }

        // Verificar si está configurado Excel Local
        if (isset($toolApis["excel_{$toolName}_enabled"]) && $toolApis["excel_{$toolName}_enabled"] === '1') {
            return 'excel_local';
        }

        // Por defecto, usar API Externa
        return 'external_api';
    }

    /**
     * Validar que la fuente de datos sea compatible con el tipo de operación
     *
     * @param string $dataSource
     * @param string $toolName
     * @param AiAgent $agent
     * @throws \Exception
     */
    protected function validateDataSourceCompatibility(
        string $dataSource,
        string $toolName,
        AiAgent $agent
    ): void {
        $toolContextService = app(ToolContextService::class);

        // Obtener el tipo de operación de la herramienta
        $operationType = $this->getToolOperationType($toolName, $agent);

        // Excel Local es SOLO LECTURA
        if ($dataSource === 'excel_local' && $operationType === 'write') {
            throw new \Exception(
                "Excel Local no permite escritura. La herramienta '{$toolName}' requiere escritura. " .
                "Usa Google Sheets o API Externa."
            );
        }

        // Validar usando el ToolContextService
        try {
            $toolContextService->validateDataSourceForTool($dataSource, $operationType);
        } catch (\Exception $e) {
            throw new \Exception(
                "Fuente de datos '{$dataSource}' no compatible con la operación '{$operationType}' " .
                "para la herramienta '{$toolName}': {$e->getMessage()}"
            );
        }
    }

    /**
     * Obtener el tipo de operación de una herramienta
     */
    protected function getToolOperationType(string $toolName, AiAgent $agent): string
    {
        $industryToolService = app(IndustryToolService::class);
        $tools = $industryToolService->getToolsForIndustry($agent->industry_type);

        foreach ($tools as $tool) {
            if ($tool['name'] === $toolName || $tool['actual_name'] === $toolName) {
                return $tool['operation_type'] ?? 'read';
            }
        }

        return 'read'; // Por defecto
    }

    /**
     * Ejecutar herramienta en Google Sheets
     */
    protected function executeGoogleSheets(
        string $toolName,
        array $arguments,
        AiAgent $agent
    ): array {
        $toolApis = $agent->tool_apis ?? [];

        $spreadsheetId = $toolApis["gs_{$toolName}_spreadsheet_id"] ?? '';
        $sheetName = $toolApis["gs_{$toolName}_sheet_name"] ?? 'Hoja 1';
        $searchColumn = $toolApis["gs_{$toolName}_search_column"] ?? 'A';
        $credentialsJson = $toolApis["gs_{$toolName}_credentials"] ?? '{}';

        if (empty($spreadsheetId)) {
            throw new \Exception("Google Sheets no configurado para '{$toolName}'");
        }

        $credentials = json_decode($credentialsJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception("Credenciales de Google Sheets inválidas");
        }

        // Verificar tipo de operación
        $operationType = $this->getToolOperationType($toolName, $agent);

        // Crear servicio con permisos de escritura si es necesario
        $readOnly = ($operationType === 'read');
        $sheetsService = new GoogleSheetsService($credentials, $readOnly);

        // Verificar caché para lecturas
        if ($operationType === 'read') {
            $cacheKey = "gs:{$spreadsheetId}:{$sheetName}:" . md5(json_encode($arguments));
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return [
                    'data' => $cached,
                    'cached' => true,
                ];
            }
        }

        // Ejecutar búsqueda (operación de lectura)
        if ($operationType === 'read') {
            // Buscar un valor en los argumentos para la búsqueda
            $searchValue = $this->extractSearchValue($arguments);

            if (empty($searchValue)) {
                throw new \Exception("No se proporcionó valor para buscar en Google Sheets");
            }

            $results = $sheetsService->search(
                $spreadsheetId,
                $sheetName,
                $searchValue,
                $searchColumn
            );

            // Guardar en caché
            Cache::put($cacheKey, $results, self::CACHE_TTL_READ);

            return [
                'data' => $results,
                'cached' => false,
            ];
        }

        // Operación de escritura (agregar o actualizar filas)
        if ($operationType === 'write' || $operationType === 'both') {
            // Determinar si es una actualización o una inserción nueva
            $updateKey = $arguments['update_key'] ?? $arguments['id'] ?? null;

            if ($updateKey) {
                // Actualizar fila existente
                $result = $sheetsService->findAndUpdateRows(
                    $spreadsheetId,
                    $sheetName,
                    $searchColumn,
                    $updateKey,
                    $arguments
                );
            } else {
                // Agregar nueva fila
                $result = $sheetsService->appendRow(
                    $spreadsheetId,
                    $sheetName,
                    $arguments
                );
            }

            if (!$result['success']) {
                throw new \Exception($result['error'] ?? 'Error al escribir en Google Sheets');
            }

            return [
                'data' => [
                    'message' => $updateKey ? 'Fila actualizada correctamente' : 'Fila agregada correctamente',
                    'updated_range' => $result['updatedRange'] ?? null,
                    'matched_count' => $result['matched_count'] ?? null,
                    'updated_rows' => $result['updated_rows'] ?? null,
                ],
                'cached' => false,
            ];
        }

        throw new \Exception("Operación '{$operationType}' no soportada para Google Sheets");
    }

    /**
     * Ejecutar herramienta en Excel Local
     */
    protected function executeExcel(
        string $toolName,
        array $arguments,
        AiAgent $agent
    ): array {
        $toolApis = $agent->tool_apis ?? [];

        $excelFileUid = $toolApis["excel_{$toolName}_file_uid"] ?? '';
        $searchColumn = $toolApis["excel_{$toolName}_search_column"] ?? 'A';

        if (empty($excelFileUid)) {
            throw new \Exception("Excel Local no configurado para '{$toolName}'");
        }

        // Buscar un valor en los argumentos para la búsqueda
        $searchValue = $this->extractSearchValue($arguments);

        if (empty($searchValue)) {
            throw new \Exception("No se proporcionó valor para buscar en Excel");
        }

        // Buscar en el archivo Excel
        $results = $this->excelProcessor->searchInExcel(
            $excelFileUid,
            $searchValue,
            $searchColumn,
            $agent->vendors__id
        );

        return [
            'data' => $results,
            'cached' => false,
        ];
    }

    /**
     * Ejecutar herramienta en API Externa
     */
    protected function executeExternalApi(
        string $toolName,
        array $arguments,
        AiAgent $agent
    ): array {
        // Buscar la herramienta global
        $industryToolService = app(IndustryToolService::class);
        $tools = $industryToolService->getToolsForIndustry($agent->industry_type);

        $toolData = null;
        foreach ($tools as $tool) {
            if ($tool['name'] === $toolName || $tool['actual_name'] === $toolName) {
                $toolData = $tool;
                break;
            }
        }

        if (!$toolData) {
            throw new \Exception("Herramienta '{$toolName}' no encontrada");
        }

        // Crear un objeto AiAgentTool temporal con la configuración
        $tool = new \App\Models\AiAgentTool();
        $tool->name = $toolName;
        $tool->id = $toolData['id'];
        $tool->external_api_url = $toolData['external_api_url'] ?? null;
        $tool->external_api_method = $toolData['external_api_method'] ?? 'GET';
        $tool->external_api_headers = $toolData['external_api_headers'] ?? [];
        $tool->parameters_schema = $toolData['parameters_schema'] ?? [];
        $tool->cache_ttl = self::CACHE_TTL_READ;
        $tool->cache_key_prefix = "external_api:{$agent->vendors__id}";

        // Ejecutar usando ExternalApiService
        return $this->externalApiService->execute($tool, $arguments, $agent->vendors__id);
    }

    /**
     * Ejecutar herramienta en integración de terceros
     */
    protected function executeThirdPartyIntegration(
        string $toolName,
        array $arguments,
        AiAgent $agent
    ): array {
        // Buscar la herramienta del agente que tiene integración de terceros
        $tool = \App\Models\AiAgentTool::where('ai_agents__id', $agent->id)
            ->where('name', $toolName)
            ->whereHas('thirdPartyIntegration')
            ->with('thirdPartyIntegration')
            ->first();

        if (!$tool) {
            // Si no encuentra, buscar en las herramientas definidas por industria
            $industryToolService = app(IndustryToolService::class);
            $tools = $industryToolService->getToolsForIndustry($agent->industry_type);

            foreach ($tools as $toolData) {
                if (($toolData['name'] === $toolName || $toolData['actual_name'] === $toolName)
                    && isset($toolData['integration_id'])) {
                    // Encontró, crear objeto temporal
                    $integration = \App\Models\VendorThirdPartyIntegration::find($toolData['integration_id']);
                    if (!$integration) {
                        throw new \Exception("Integración no encontrada para '{$toolName}'");
                    }

                    $tool = new \App\Models\AiAgentTool();
                    $tool->name = $toolName;
                    $tool->id = $toolData['id'];
                    $tool->third_party_integration_id = $integration->id;
                    $tool->setRelation('thirdPartyIntegration', $integration);
                    break;
                }
            }
        }

        if (!$tool || !$tool->thirdPartyIntegration) {
            throw new \Exception("Herramienta '{$toolName}' con integración de terceros no encontrada");
        }

        $integration = $tool->thirdPartyIntegration;

        // Verificar que la integración esté activa y verificada
        if (!$integration->is_active) {
            throw new \Exception("La integración con {$integration->provider} no está activa");
        }

        if (!$integration->is_verified) {
            throw new \Exception("La integración con {$integration->provider} no está verificada");
        }

        // Obtener configuración del proveedor
        $providerConfig = $integration->getProviderCatalogConfig();
        if (!$providerConfig) {
            throw new \Exception("Configuración no encontrada para el proveedor: {$integration->provider}");
        }

        // Obtener el endpoint específico de la herramienta
        $endpointPath = $tool->external_api_url ?? $tool->external_api_body_template ?? null;

        // Si no está en la herramienta, buscar en los endpoints del proveedor
        if (!$endpointPath && isset($providerConfig['available_endpoints'][$toolName])) {
            $endpointConfig = $providerConfig['available_endpoints'][$toolName];
            $endpointPath = $endpointConfig['path'];
        }

        if (!$endpointPath) {
            throw new \Exception("Endpoint no configurado para '{$toolName}'");
        }

        // Reemplazar placeholders en el endpoint
        foreach ($arguments as $key => $value) {
            $endpointPath = str_replace('{' . $key . '}', $value, $endpointPath);
        }

        // Usar ThirdPartyIntegrationService para ejecutar
        $integrationService = app(ThirdPartyIntegrationService::class);

        $method = $tool->external_api_method ?? 'GET';

        $result = $integrationService->executeRequest(
            $integration->id,
            $endpointPath,
            $arguments,
            $method
        );

        // Aplicar mapeo de respuesta si existe
        if (!empty($tool->external_api_mapping) && isset($result['data'])) {
            $result['data'] = $this->mapResponse($result['data'], $tool->external_api_mapping);
        }

        return [
            'data' => $result['data'],
            'cached' => false,
        ];
    }

    /**
     * Aplicar mapeo a la respuesta de la API
     */
    protected function mapResponse(array $data, array $mapping): array
    {
        $mapped = [];

        foreach ($mapping as $targetKey => $sourcePath) {
            // Soportar notación de puntos (ej: variants.0.inventory_quantity)
            $value = $this->getNestedValue($data, $sourcePath);
            if ($value !== null) {
                $mapped[$targetKey] = $value;
            }
        }

        // Incluir datos no mapeados también
        return array_merge($data, $mapped);
    }

    /**
     * Obtener valor anidado usando notación de puntos
     */
    protected function getNestedValue(array $data, string $path)
    {
        $keys = explode('.', $path);
        $value = $data;

        foreach ($keys as $key) {
            if (!is_array($value) || !isset($value[$key])) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }

    /**
     * Ejecutar con comportamiento por defecto
     */
    protected function executeDefault(
        string $toolName,
        array $arguments,
        AiAgent $agent
    ): array {
        return [
            'data' => [
                'message' => "Herramienta '{$toolName}' ejecutada (simulación)",
                'arguments' => $arguments,
            ],
            'cached' => false,
        ];
    }

    /**
     * Extraer el valor a buscar de los argumentos
     * Busca campos comunes como 'query', 'search', 'nombre', 'producto', etc.
     */
    protected function extractSearchValue(array $arguments): string
    {
        $searchFields = ['query', 'search', 'q', 'nombre', 'name', 'producto', 'product', 'obra_social'];

        foreach ($searchFields as $field) {
            if (isset($arguments[$field]) && !empty($arguments[$field])) {
                return (string) $arguments[$field];
            }
        }

        // Si no hay campo específico, usar el primer valor string
        foreach ($arguments as $value) {
            if (is_string($value) && !empty($value)) {
                return $value;
            }
        }

        return '';
    }

    /**
     * Registrar la ejecución en el log
     */
    protected function logExecution(
        string $toolName,
        int $vendorId,
        array $parameters,
        $result,
        string $dataSource,
        bool $wasCached,
        float $startTime,
        ?int $httpStatusCode = null,
        ?string $responseBody = null,
        ?int $executionTime = null,
        bool $success = true,
        ?string $errorMessage = null
    ): void {
        // Actualizar last_used_at del Excel si corresponde
        if ($dataSource === 'excel_local' && $success) {
            $this->updateExcelLastUsed($toolName, $vendorId, $parameters);
        }

        // Crear log de ejecución
        AiAgentToolLog::create([
            'ai_agent_tools__id' => null, // Herramienta global, no tiene ID específico
            'ai_agents__id' => null,      // Misma razón
            'vendors__id' => $vendorId,
            'tool_name' => $toolName,     // Agregar campo manual
            'data_source' => $dataSource, // Agregar campo manual
            'parameters' => $parameters,
            'response_body' => $success ? json_encode($result) : $responseBody,
            'http_status_code' => $httpStatusCode,
            'execution_time_ms' => $executionTime ?? (int) ((microtime(true) - $startTime) * 1000),
            'success' => $success,
            'error_message' => $errorMessage,
            'was_cached' => $wasCached,
            'executed_at' => now(),
        ]);
    }

    /**
     * Actualizar last_used_at del archivo Excel
     */
    protected function updateExcelLastUsed(string $toolName, int $vendorId, array $parameters): void
    {
        try {
            $agent = AiAgent::where('vendors__id', $vendorId)->first();
            if (!$agent) return;

            $toolApis = $agent->tool_apis ?? [];
            $excelFileUid = $toolApis["excel_{$toolName}_file_uid"] ?? null;

            if ($excelFileUid) {
                $excelFile = VendorExcelFile::where('uid', $excelFileUid)
                    ->where('vendors__id', $vendorId)
                    ->first();

                if ($excelFile) {
                    $excelFile->update(['last_used_at' => now()]);
                }
            }
        } catch (\Exception $e) {
            // No fallar si no se puede actualizar
            Log::warning('Failed to update Excel last_used_at', [
                'tool' => $toolName,
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
