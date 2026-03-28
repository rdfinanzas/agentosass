<?php

namespace App\Services\AI;

use App\Models\AiAgent;
use App\Services\SystemAiConfigService;
use Illuminate\Support\Facades\Log;

/**
 * Native Tools Service
 *
 * Maneja las herramientas nativas del sistema (definidas en SystemAiConfiguration)
 * que están disponibles para los agentes según su rol_type y enabled_tools.
 *
 * @package App\Services\AI
 */
class NativeToolsService
{
    protected SystemAiConfigService $systemAiConfigService;

    public function __construct(SystemAiConfigService $systemAiConfigService)
    {
        $this->systemAiConfigService = $systemAiConfigService;
    }

    /**
     * Obtiene las herramientas nativas activas para un agente
     *
     * Basándose en:
     * - enabled_tools: array con funciones activas (ej: ['consultar_stock', 'consultar_precio'])
     * - role_type: rol del agente (ej: 'sales')
     * - SystemAiConfiguration: definición de herramientas por rol
     *
     * @param AiAgent $agent
     * @return array
     */
    public function getNativeToolsForAgent(AiAgent $agent): array
    {
        $enabledTools = $agent->enabled_tools ?? [];
        $roleType = $agent->role_type ?? 'general';

        // Si no hay herramientas habilitadas, devolver array vacío
        if (empty($enabledTools)) {
            return [];
        }

        // Obtener configuración de roles y sus herramientas
        $availableRoles = $this->systemAiConfigService->getAvailableRoles();
        $roleTools = $availableRoles[$roleType]['tools'] ?? [];

        $nativeTools = [];

        // Recorrer cada grupo de herramientas (productos, citas, etc.)
        foreach ($roleTools as $groupKey => $groupData) {
            $functions = $groupData['functions'] ?? [];

            // Recorrer cada función del grupo
            foreach ($functions as $functionKey => $functionDef) {
                // Si esta función está en enabled_tools, agregarla
                if (in_array($functionKey, $enabledTools)) {
                    $nativeTools[] = $this->formatNativeToolForAI($functionKey, $functionDef, $roleType);
                }
            }
        }

        Log::info('NativeToolsService::getNativeToolsForAgent', [
            'agent_id' => $agent->id,
            'agent_name' => $agent->name,
            'role_type' => $roleType,
            'enabled_tools_count' => count($enabledTools),
            'native_tools_count' => count($nativeTools),
        ]);

        return $nativeTools;
    }

    /**
     * Formatea una herramienta nativa para el agente IA
     * Convierte la definición del seeder a formato de función/tool
     *
     * @param string $functionKey Nombre de la función (ej: 'consultar_stock')
     * @param array $functionDef Definición de la función desde SystemAiConfiguration
     * @param string $roleType Tipo de rol del agente
     * @return array
     */
    public function formatNativeToolForAI(string $functionKey, array $functionDef, string $roleType): array
    {
        // Extraer información de la función
        $name = $functionKey;
        $description = $functionDef['description'] ?? "Herramienta: {$functionKey}";
        $parameters = $functionDef['parameters'] ?? '';

        // Parsear parámetros si están en formato string
        $parsedParameters = $this->parseParameters($parameters, $functionKey);

        return [
            'name' => $name,
            'display_name' => $functionDef['name'] ?? $name,
            'description' => $description,
            'parameters' => $parsedParameters,
            'type' => 'native', // Para diferenciar de personalizadas
            'role_type' => $roleType,
        ];
    }

    /**
     * Parsea la definición de parámetros desde formato string a schema JSON
     *
     * @param string $parametersString
     * @param string $functionKey
     * @return array
     */
    protected function parseParameters(string $parametersString, string $functionKey): array
    {
        // Si no hay parámetros definidos, usar schema por defecto
        if (empty($parametersString)) {
            return $this->getDefaultParametersSchema($functionKey);
        }

        // Intentar parsear el formato "param (tipo): descripción"
        $parameters = [];
        $lines = explode("\n", trim($parametersString));

        $properties = [];
        $required = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Formato esperado: "param_name (tipo): descripción"
            if (preg_match('/^(\w+)\s*\(([^)]+)\)\s*:\s*(.+)$/', $line, $matches)) {
                $paramName = $matches[1];
                $paramType = $this->mapParamType($matches[2]);
                $paramDescription = trim($matches[3]);

                $properties[$paramName] = [
                    'type' => $paramType,
                    'description' => $paramDescription,
                ];

                // Si no está marcado como opcional, es requerido
                if (!stripos($paramDescription, 'opcional') && !stripos($paramDescription, 'optional')) {
                    $required[] = $paramName;
                }
            }
        }

        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => $required,
        ];
    }

    /**
     * Mapea tipos de parámetros desde formato string a tipos JSON Schema
     *
     * @param string $typeString
     * @return string
     */
    protected function mapParamType(string $typeString): string
    {
        $typeString = strtolower(trim($typeString));

        return match ($typeString) {
            'string', 'str', 'texto' => 'string',
            'integer', 'int', 'number', 'numero', 'entero' => 'integer',
            'float', 'double', 'decimal' => 'number',
            'boolean', 'bool', 'booleano' => 'boolean',
            'array', 'lista', 'arreglo' => 'array',
            default => 'string',
        };
    }

    /**
     * Obtiene el schema de parámetros por defecto para una función
     *
     * @param string $functionKey
     * @return array
     */
    protected function getDefaultParametersSchema(string $functionKey): array
    {
        // Schema por defecto para funciones que no tienen parámetros definidos
        return [
            'type' => 'object',
            'properties' => [
                'query' => [
                    'type' => 'string',
                    'description' => 'Consulta o solicitud del usuario',
                ],
            ],
            'required' => ['query'],
        ];
    }

    /**
     * Obtiene todas las herramientas nativas disponibles para un rol
     * (sin filtrar por enabled_tools)
     *
     * @param string $roleType
     * @return array
     */
    public function getAllNativeToolsForRole(string $roleType): array
    {
        $availableRoles = $this->systemAiConfigService->getAvailableRoles();
        $roleTools = $availableRoles[$roleType]['tools'] ?? [];

        $allTools = [];

        foreach ($roleTools as $groupKey => $groupData) {
            $functions = $groupData['functions'] ?? [];

            foreach ($functions as $functionKey => $functionDef) {
                $allTools[$groupKey][$functionKey] = [
                    'name' => $functionDef['name'] ?? $functionKey,
                    'description' => $functionDef['description'] ?? '',
                    'example' => $functionDef['example'] ?? '',
                    'parameters' => $functionDef['parameters'] ?? '',
                ];
            }
        }

        return $allTools;
    }

    /**
     * Obtiene el grupo al que pertenece una función
     *
     * @param string $functionKey
     * @param string $roleType
     * @return string|null
     */
    public function getGroupForFunction(string $functionKey, string $roleType): ?string
    {
        $allTools = $this->getAllNativeToolsForRole($roleType);

        foreach ($allTools as $groupKey => $functions) {
            if (isset($functions[$functionKey])) {
                return $groupKey;
            }
        }

        return null;
    }
}
