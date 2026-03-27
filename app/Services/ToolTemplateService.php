<?php

namespace App\Services;

use App\Models\AiAgentToolTemplate;
use App\Models\AiAgentTool;
use App\Models\AiAgent;
use App\Models\VendorThirdPartyIntegration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

/**
 * Tool Template Service
 *
 * Servicio para gestionar plantillas de herramientas de IA.
 * Permite crear, actualizar, eliminar y buscar plantillas de herramientas.
 *
 * @package App\Services
 */
class ToolTemplateService
{
    /**
     * Crear una nueva plantilla de herramienta.
     *
     * @param array $data Datos de la plantilla
     * @param int $vendorId ID del vendor (opcional, si es null es del sistema)
     * @return AiAgentToolTemplate
     * @throws \Exception
     */
    public function createTemplate(array $data, ?int $vendorId = null): AiAgentToolTemplate
    {
        // Validar datos
        $this->validateTemplateData($data);

        // Generar slug si no se proporciona
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateUniqueSlug($data['name']);
        }

        // Crear la plantilla
        $template = AiAgentToolTemplate::create([
            'vendors__id' => $vendorId,
            'uid' => $data['uid'] ?? \YesSecurity::generateUid(),
            'slug' => $data['slug'],
            'name' => $data['name'],
            'display_name' => $data['display_name'],
            'template_type' => $vendorId ? 'user_custom' : 'system',
            'category' => $data['category'] ?? 'custom',
            'tags' => $data['tags'] ?? [],
            'description' => $data['description'],
            'user_description_template' => $data['user_description_template'] ?? null,
            'data_source_type' => $data['data_source_type'] ?? 'external_api',
            'integration_provider' => $data['integration_provider'] ?? null,
            'external_api_url_template' => $data['external_api_url_template'] ?? null,
            'external_api_method' => $data['external_api_method'] ?? 'GET',
            'external_api_headers_template' => $data['external_api_headers_template'] ?? null,
            'external_api_body_template' => $data['external_api_body_template'] ?? null,
            'external_api_mapping' => $data['external_api_mapping'] ?? null,
            'parameters_schema' => $data['parameters_schema'] ?? null,
            'parameters_ui_config' => $data['parameters_ui_config'] ?? null,
            'operation_type' => $data['operation_type'] ?? 'read',
            'cache_ttl' => $data['cache_ttl'] ?? 300,
            'cache_key_prefix' => $data['cache_key_prefix'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'is_public' => $data['is_public'] ?? false,
            'metadata' => $data['metadata'] ?? [],
        ]);

        Log::info('Tool template created', [
            'template_id' => $template->id,
            'slug' => $template->slug,
            'vendor_id' => $vendorId,
        ]);

        return $template->fresh();
    }

    /**
     * Actualizar una plantilla existente.
     *
     * @param int $templateId ID de la plantilla
     * @param array $data Datos a actualizar
     * @return AiAgentToolTemplate
     * @throws \Exception
     */
    public function updateTemplate(int $templateId, array $data): AiAgentToolTemplate
    {
        $template = AiAgentToolTemplate::findOrFail($templateId);

        // Validar que el usuario tenga permiso (solo el dueño puede modificar)
        $vendorId = getVendorId(); // Asumiendo que existe esta función
        if ($template->vendors__id !== null && $template->vendors__id !== $vendorId) {
            throw new \Exception('No tienes permiso para modificar esta plantilla');
        }

        // Validar datos
        $this->validateTemplateData($data, true);

        // Actualizar campos permitidos
        $updatable = [
            'display_name', 'category', 'tags', 'description',
            'user_description_template', 'data_source_type', 'integration_provider',
            'external_api_url_template', 'external_api_method',
            'external_api_headers_template', 'external_api_body_template',
            'external_api_mapping', 'parameters_schema', 'parameters_ui_config',
            'operation_type', 'cache_ttl', 'cache_key_prefix', 'is_active',
            'is_public', 'metadata',
        ];

        foreach ($updatable as $field) {
            if (isset($data[$field])) {
                $template->$field = $data[$field];
            }
        }

        $template->save();

        Log::info('Tool template updated', [
            'template_id' => $template->id,
            'slug' => $template->slug,
        ]);

        return $template->fresh();
    }

    /**
     * Eliminar una plantilla.
     *
     * @param int $templateId ID de la plantilla
     * @return bool
     * @throws \Exception
     */
    public function deleteTemplate(int $templateId): bool
    {
        $template = AiAgentToolTemplate::findOrFail($templateId);

        // Verificar permisos
        $vendorId = getVendorId();
        if ($template->vendors__id !== null && $template->vendors__id !== $vendorId) {
            throw new \Exception('No tienes permiso para eliminar esta plantilla');
        }

        // Verificar que no esté en uso
        if ($template->tools()->count() > 0) {
            throw new \Exception('No se puede eliminar una plantilla que está en uso');
        }

        $template->delete();

        Log::info('Tool template deleted', [
            'template_id' => $templateId,
            'slug' => $template->slug,
        ]);

        return true;
    }

    /**
     * Obtener plantillas por categoría.
     *
     * @param string $category Categoría (ecommerce, pharmacy, etc.)
     * @param bool $includeSystem Incluir plantillas del sistema
     * @param int|null $vendorId ID del vendor para incluir plantillas personalizadas
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getTemplatesByCategory(string $category, bool $includeSystem = true, ?int $vendorId = null)
    {
        $query = AiAgentToolTemplate::active()
            ->byCategory($category);

        if ($includeSystem) {
            $query->system();
        }

        if ($vendorId) {
            $query->orWhere(function ($q) use ($vendorId) {
                $q->where('vendors__id', $vendorId)
                    ->where('is_public', false);
            });
        }

        return $query->orderBy('template_type')->get();
    }

    /**
     * Obtener todas las plantillas del sistema.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getSystemTemplates(): \Illuminate\Database\Eloquent\Collection
    {
        return AiAgentToolTemplate::active()
            ->system()
            ->orderBy('category')
            ->orderBy('name')
            ->get();
    }

    /**
     * Obtener plantillas personalizadas de un vendor.
     *
     * @param int $vendorId ID del vendor
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserTemplates(int $vendorId): \Illuminate\Database\Eloquent\Collection
    {
        return AiAgentToolTemplate::active()
            ->custom()
            ->where('vendors__id', $vendorId)
            ->orderBy('category')
            ->orderBy('name')
            ->get();
    }

    /**
     * Buscar plantillas.
     *
     * @param string $query Término de búsqueda
     * @param array $filters Filtros adicionales (category, data_source_type, etc.)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function searchTemplates(string $query, array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        $q = AiAgentToolTemplate::active()->search($query);

        // Aplicar filtros
        if (!empty($filters['category'])) {
            $q->byCategory($filters['category']);
        }

        if (!empty($filters['data_source_type'])) {
            $q->byDataSourceType($filters['data_source_type']);
        }

        if (!empty($filters['integration_provider'])) {
            $q->byProvider($filters['integration_provider']);
        }

        if (!empty($filters['template_type'])) {
            if ($filters['template_type'] === 'system') {
                $q->system();
            } else {
                $q->custom();
            }
        }

        return $q->orderBy('category')->get();
    }

    /**
     * Clonar una plantilla del sistema para personalizarla.
     *
     * @param int $templateId ID de la plantilla a clonar
     * @param int $vendorId ID del vendor que la clona
     * @return AiAgentToolTemplate
     * @throws \Exception
     */
    public function cloneSystemTemplate(int $templateId, int $vendorId): AiAgentToolTemplate
    {
        $original = AiAgentToolTemplate::findOrFail($templateId);

        if (!$original->isSystemTemplate()) {
            throw new \Exception('Solo se pueden clonar plantillas del sistema');
        }

        // Crear copia
        $clonedData = $original->toArray();
        unset($clonedData['id'], $clonedData['uid'], $clonedData['slug']);
        unset($clonedData['created_at'], $clonedData['updated_at'], $clonedData['deleted_at']);

        // Modificar para que sea personalizada
        $clonedData['vendors__id'] = $vendorId;
        $clonedData['slug'] = $this->generateUniqueSlug($original->name . '-custom');
        $clonedData['template_type'] = 'user_custom';
        $clonedData['display_name'] = $original->display_name . ' (Personalizado)';
        $clonedData['is_public'] = false;
        $clonedData['usage_count'] = 0;

        $cloned = $this->createTemplate($clonedData, $vendorId);

        Log::info('Tool template cloned', [
            'original_id' => $templateId,
            'cloned_id' => $cloned->id,
            'vendor_id' => $vendorId,
        ]);

        return $cloned;
    }

    /**
     * Validar los datos de una plantilla.
     *
     * @param array $data Datos a validar
     * @param bool $isUpdate Si es una actualización
     * @throws ValidationException
     */
    protected function validateTemplateData(array $data, bool $isUpdate = false): void
    {
        // Validaciones básicas
        if (!$isUpdate && empty($data['name'])) {
            throw ValidationException::withMessages(['name' => 'El nombre es requerido']);
        }

        if (!$isUpdate && empty($data['display_name'])) {
            throw ValidationException::withMessages(['display_name' => 'El nombre visible es requerido']);
        }

        if (empty($data['description'])) {
            throw ValidationException::withMessages(['description' => 'La descripción es requerida']);
        }

        // Validar tipo de fuente de datos
        $validDataSources = ['external_api', 'google_sheets', 'excel_local', 'third_party_integration'];
        if (isset($data['data_source_type']) && !in_array($data['data_source_type'], $validDataSources)) {
            throw ValidationException::withMessages([
                'data_source_type' => 'Tipo de fuente de datos inválido'
            ]);
        }

        // Validar que si es third_party_integration, tenga provider
        if (isset($data['data_source_type']) && $data['data_source_type'] === 'third_party_integration') {
            if (empty($data['integration_provider'])) {
                throw ValidationException::withMessages([
                    'integration_provider' => 'El proveedor es requerido para integraciones de terceros'
                ]);
            }
        }

        // Validar operación type
        $validOperations = ['read', 'write', 'both'];
        if (isset($data['operation_type']) && !in_array($data['operation_type'], $validOperations)) {
            throw ValidationException::withMessages(['operation_type' => 'Tipo de operación inválido']);
        }

        // Validar JSON Schema si se proporciona
        if (!empty($data['parameters_schema'])) {
            $this->validateJsonSchema($data['parameters_schema']);
        }
    }

    /**
     * Validar un JSON Schema.
     *
     * @param mixed $schema
     * @throws ValidationException
     */
    protected function validateJsonSchema($schema): void
    {
        if (!is_array($schema)) {
            throw ValidationException::withMessages(['parameters_schema' => 'El JSON Schema debe ser un array']);
        }

        // Validar estructura básica de JSON Schema
        if (isset($schema['type']) && $schema['type'] !== 'object') {
            throw ValidationException::withMessages(['parameters_schema' => 'El tipo debe ser "object"']);
        }

        if (isset($schema['properties']) && !is_array($schema['properties'])) {
            throw ValidationException::withMessages(['parameters_schema' => 'Las propiedades deben ser un array']);
        }
    }

    /**
     * Generar un slug único.
     *
     * @param string $name Nombre base
     * @return string
     */
    protected function generateUniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $count = 1;

        while (AiAgentToolTemplate::withTrashed()->where('slug', $slug)->exists()) {
            $slug = Str::slug($name) . '-' . $count++;
        }

        return $slug;
    }

    /**
     * Crear una herramienta desde una plantilla para un agente.
     *
     * @param int $agentId ID del agente
     * @param int $templateId ID de la plantilla
     * @param array $config Configuración específica (credenciales, etc.)
     * @return AiAgentTool
     * @throws \Exception
     */
    public function createToolFromTemplate(int $agentId, int $templateId, array $config = []): AiAgentTool
    {
        $template = AiAgentToolTemplate::active()->findOrFail($templateId);
        $agent = AiAgent::findOrFail($agentId);

        // Crear la herramienta
        $tool = AiAgentTool::create([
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

        // Incrementar contador de uso de la plantilla
        $template->incrementUsage();

        // Actualizar el agente para incluir esta herramienta en enabled_tools
        $enabledTools = $agent->enabled_tools ?? [];
        if (!in_array($tool->name, $enabledTools)) {
            $enabledTools[] = $tool->name;
            $agent->enabled_tools = $enabledTools;
            $agent->save();
        }

        Log::info('Tool created from template', [
            'tool_id' => $tool->id,
            'template_id' => $templateId,
            'agent_id' => $agentId,
        ]);

        return $tool->fresh();
    }

    /**
     * Obtener plantillas disponibles para integraciones de terceros.
     *
     * @param string $provider Proveedor (shopify, woocommerce, etc.)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getTemplatesByProvider(string $provider): \Illuminate\Database\Eloquent\Collection
    {
        return AiAgentToolTemplate::active()
            ->byDataSourceType('third_party_integration')
            ->byProvider($provider)
            ->orderBy('name')
            ->get();
    }

    /**
     * Obtener catálogo de proveedores con sus plantillas.
     *
     * @return array
     */
    public function getProvidersCatalog(): array
    {
        $catalog = config('integrations_catalog.providers', []);
        $providers = [];

        foreach ($catalog as $providerKey => $providerConfig) {
            $templateCount = AiAgentToolTemplate::active()
                ->byDataSourceType('third_party_integration')
                ->byProvider($providerKey)
                ->count();

            $providers[$providerKey] = [
                'name' => $providerConfig['name'],
                'icon' => $providerConfig['icon'],
                'category' => $providerConfig['category'],
                'description' => $providerConfig['description'],
                'available_endpoints' => count($providerConfig['available_endpoints'] ?? []),
                'template_count' => $templateCount,
            ];
        }

        return $providers;
    }
}
