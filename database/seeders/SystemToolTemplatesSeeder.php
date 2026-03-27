<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\AiAgentToolTemplate;

/**
 * System Tool Templates Seeder
 *
 * Crea las plantillas de herramientas del sistema basándose en el catálogo de integraciones.
 * Estas plantillas son globales (vendors__id = NULL) y pueden ser usadas por cualquier vendor.
 *
 * @package Database\Seeders
 */
class SystemToolTemplatesSeeder extends Seeder
{
    /**
     * Mapping de categorías del catálogo a categorías de plantillas
     */
    private array $categoryMap = [
        'ecommerce' => 'ecommerce',
        'crm' => 'crm',
        'payment' => 'payment',
        'logistics' => 'logistics',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $catalog = config('integrations_catalog.providers');
        $templatesCreated = 0;

        foreach ($catalog as $providerKey => $provider) {
            $templatesCreated += $this->createTemplatesForProvider($providerKey, $provider);
        }

        $this->command->info("Created {$templatesCreated} system tool templates.");
    }

    /**
     * Crea plantillas para todos los endpoints de un proveedor
     */
    private function createTemplatesForProvider(string $providerKey, array $provider): int
    {
        $count = 0;

        if (!isset($provider['available_endpoints'])) {
            return 0;
        }

        foreach ($provider['available_endpoints'] as $endpointKey => $endpoint) {
            $this->createTemplateFromEndpoint(
                $providerKey,
                $provider,
                $endpointKey,
                $endpoint
            );
            $count++;
        }

        return $count;
    }

    /**
     * Crea una plantilla individual desde un endpoint
     */
    private function createTemplateFromEndpoint(
        string $providerKey,
        array $provider,
        string $endpointKey,
        array $endpoint
    ): void {
        $category = $this->categoryMap[$provider['category']] ?? 'custom';
        $operationType = $endpoint['operation_type'] ?? 'read';

        // Generar un slug único
        $slug = $this->generateSlug($providerKey, $endpointKey);
        $uid = $this->generateUid($providerKey, $endpointKey);

        // Construir descripción para la IA
        $description = $this->generateDescriptionForAI($provider, $endpoint);

        // Construir URL template
        $baseUrl = rtrim($provider['base_url_template'], '/');
        $path = ltrim($endpoint['path'], '/');
        $urlTemplate = $baseUrl . '/' . $path;

        // Construir headers template
        $headersTemplate = $this->buildHeadersTemplate($provider);

        // Construir schema de parámetros
        $parametersSchema = $this->buildParametersSchema($endpoint);

        // Construir UI config para parámetros
        $parametersUiConfig = $this->buildParametersUiConfig($endpoint);

        // Obtener mapeo de respuesta si existe
        $responseMapping = $endpoint['response_mapping'] ?? null;

        // Tags para búsqueda
        $tags = array_merge(
            [$providerKey],
            [$provider['category'] ?? 'custom'],
            $this->extractTagsFromEndpoint($endpoint)
        );

        AiAgentToolTemplate::updateOrCreate(
            [
                'slug' => $slug,
                'vendors__id' => null, // Plantilla del sistema
            ],
            [
                'uid' => $uid,
                'name' => $endpointKey,
                'display_name' => $endpoint['name'],
                'template_type' => 'system',
                'category' => $category,
                'tags' => $tags,
                'description' => $description,
                'data_source_type' => 'third_party_integration',
                'integration_provider' => $providerKey,
                'external_api_url_template' => $urlTemplate,
                'external_api_method' => $endpoint['method'] ?? 'GET',
                'external_api_headers_template' => $headersTemplate,
                'external_api_mapping' => $responseMapping,
                'parameters_schema' => $parametersSchema,
                'parameters_ui_config' => $parametersUiConfig,
                'operation_type' => $operationType,
                'cache_ttl' => config('integrations_catalog.defaults.cache_ttl', 300),
                'cache_key_prefix' => "{$providerKey}_{$endpointKey}",
                'is_active' => true,
                'is_public' => true,
                'metadata' => [
                    'provider_name' => $provider['name'],
                    'provider_website' => $provider['website'] ?? null,
                    'provider_icon' => $provider['icon'] ?? null,
                    'endpoint_key' => $endpointKey,
                ],
            ]
        );
    }

    /**
     * Genera un slug único para la plantilla
     */
    private function generateSlug(string $providerKey, string $endpointKey): string
    {
        return Str::slug("{$providerKey} {$endpointKey}");
    }

    /**
     * Genera un UID único
     */
    private function generateUid(string $providerKey, string $endpointKey): string
    {
        return strtoupper("{$providerKey}_{$endpointKey}_" . Str::random(8));
    }

    /**
     * Genera una descripción optimizada para la IA
     */
    private function generateDescriptionForAI(array $provider, array $endpoint): string
    {
        $description = $endpoint['description'] ?? $endpoint['name'];

        return "Esta herramienta permite interactuar con {$provider['name']}. " .
               "Operación: {$description}. " .
               "Método HTTP: {$endpoint['method']}. " .
               "Tipo de operación: {$endpoint['operation_type']}.";
    }

    /**
     * Construye el template de headers según el tipo de autenticación
     */
    private function buildHeadersTemplate(array $provider): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        $authType = $provider['auth_type'] ?? 'api_key';

        switch ($authType) {
            case 'bearer_token':
                $headers['Authorization'] = 'Bearer {access_token}';
                break;

            case 'api_key':
            case 'woocommerce':
                // Para Shopify y WooCommerce, la autenticación se maneja diferente
                // Shopify usa Basic Auth con API key y secret
                // WooCommerce usa Basic Auth con Consumer key y secret
                break;

            case 'oauth':
                $headers['Authorization'] = 'Bearer {access_token}';
                break;
        }

        return $headers;
    }

    /**
     * Construye el JSON Schema de parámetros
     */
    private function buildParametersSchema(array $endpoint): ?array
    {
        if (!isset($endpoint['parameters']) || empty($endpoint['parameters'])) {
            return null;
        }

        $properties = [];
        $required = [];

        foreach ($endpoint['parameters'] as $paramName => $paramConfig) {
            $properties[$paramName] = [
                'type' => $paramConfig['type'] ?? 'string',
                'description' => $paramConfig['description'] ?? $paramName,
            ];

            if (isset($paramConfig['default'])) {
                $properties[$paramName]['default'] = $paramConfig['default'];
            }

            if (isset($paramConfig['required']) && $paramConfig['required']) {
                $required[] = $paramName;
            }
        }

        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => $required,
        ];
    }

    /**
     * Construye la configuración UI de parámetros
     */
    private function buildParametersUiConfig(array $endpoint): ?array
    {
        if (!isset($endpoint['parameters']) || empty($endpoint['parameters'])) {
            return null;
        }

        $uiConfig = [];

        foreach ($endpoint['parameters'] as $paramName => $paramConfig) {
            $uiConfig[$paramName] = [
                'label' => Str::title(str_replace('_', ' ', $paramName)),
                'placeholder' => $paramConfig['placeholder'] ?? "Ingresa {$paramName}",
                'help_text' => $paramConfig['description'] ?? null,
                'type' => $this->mapInputType($paramConfig['type'] ?? 'string'),
                'required' => $paramConfig['required'] ?? false,
            ];

            if (isset($paramConfig['default'])) {
                $uiConfig[$paramName]['default'] = $paramConfig['default'];
            }

            // Para selects o enums
            if (isset($paramConfig['options'])) {
                $uiConfig[$paramName]['type'] = 'select';
                $uiConfig[$paramName]['options'] = $paramConfig['options'];
            }
        }

        return $uiConfig;
    }

    /**
     * Mapea tipos de datos a tipos de input HTML
     */
    private function mapInputType(string $type): string
    {
        return match ($type) {
            'integer', 'number' => 'number',
            'boolean' => 'checkbox',
            'email' => 'email',
            'url' => 'url',
            'object', 'array' => 'json',
            default => 'text',
        };
    }

    /**
     * Extrae tags del endpoint para mejorar la búsqueda
     */
    private function extractTagsFromEndpoint(array $endpoint): array
    {
        $tags = [];

        // Extraer palabras clave del nombre
        if (isset($endpoint['name'])) {
            $name = strtolower($endpoint['name']);
            if (str_contains($name, 'producto')) {
                $tags[] = 'products';
            }
            if (str_contains($name, 'pedido') || str_contains($name, 'orden')) {
                $tags[] = 'orders';
            }
            if (str_contains($name, 'cliente')) {
                $tags[] = 'customers';
            }
            if (str_contains($name, 'stock')) {
                $tags[] = 'stock';
            }
            if (str_contains($name, 'pago')) {
                $tags[] = 'payments';
            }
        }

        // Tags según tipo de operación
        $operationType = $endpoint['operation_type'] ?? 'read';
        $tags[] = $operationType;

        return $tags;
    }
}
