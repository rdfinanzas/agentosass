<?php

namespace App\Services;

use App\Models\AiAgentTool;
use App\Models\AiAgentToolTemplate;

/**
 * Tool Description Generator
 *
 * Genera descripciones optimizadas para que la IA entienda
 * cómo usar las herramientas personalizadas.
 *
 * @package App\Services
 */
class ToolDescriptionGenerator
{
    /**
     * Genera una descripción para la IA basada en la configuración de la herramienta.
     *
     * @param AiAgentTool $tool
     * @return string
     */
    public function generateForAi(AiAgentTool $tool): string
    {
        // Si la herramienta tiene una plantilla, usar la descripción generada
        if ($tool->hasTemplate()) {
            return $this->generateFromTemplate($tool);
        }

        // Método legacy para herramientas sin plantilla
        return $this->generateLegacy($tool);
    }

    /**
     * Genera descripción desde una plantilla.
     *
     * @param AiAgentTool $tool
     * @return string
     */
    protected function generateFromTemplate(AiAgentTool $tool): string
    {
        $template = $tool->getTemplate();
        if (!$template) {
            return $this->generateLegacy($tool);
        }

        $parts = [];

        // 1. Descripción base de la herramienta
        $parts[] = "**{$template->display_name}**";
        $parts[] = $template->description;

        // 2. Tipo de operación
        $parts[] = $this->getOperationInstructions($tool->operation_type);

        // 3. Contexto de la fuente de datos
        $parts[] = $this->getDataSourceContext($tool, $template);

        // 4. Instrucciones de parámetros
        if (!empty($template->parameters_schema)) {
            $parts[] = $this->formatParametersForAi($template->parameters_schema);
        }

        // 5. Si es integración de tercero, agregar contexto específico
        if ($tool->hasThirdPartyIntegration()) {
            $parts[] = $this->getProviderContext($tool->thirdPartyIntegration->provider);
        }

        // 6. Descripción personalizada del usuario (si existe)
        if (!empty($tool->user_description)) {
            $parts[] = "**Instrucciones específicas del usuario:**";
            $parts[] = $tool->user_description;
        }

        return implode("\n\n", $parts);
    }

    /**
     * Genera descripción para herramientas legacy (sin plantilla).
     *
     * @param AiAgentTool $tool
     * @return string
     */
    protected function generateLegacy(AiAgentTool $tool): string
    {
        $parts = [];

        $parts[] = "**{$tool->display_name ?? $tool->name}**";
        $parts[] = $tool->description ?? 'Herramienta para realizar operaciones específicas.';

        $parts[] = $this->getOperationInstructions($tool->operation_type);

        if (!empty($tool->user_description)) {
            $parts[] = "**Instrucciones específicas:**";
            $parts[] = $tool->user_description;
        }

        return implode("\n\n", $parts);
    }

    /**
     * Genera una descripción amigable para el usuario.
     *
     * @param AiAgentTool $tool
     * @return string
     */
    public function generateForUser(AiAgentTool $tool): string
    {
        $template = $tool->getTemplate();
        $dataSource = $tool->tool_type;

        $operation = $this->getOperationDescription($tool->operation_type);
        $sourceName = $this->getDataSourceName($dataSource);
        $capability = $this->getCapabilityDescription($tool);

        if ($template) {
            $provider = $template->integration_provider ? " con {$template->integration_provider}" : '';
            return "Esta herramienta permite {$operation} usando {$sourceName}{$provider}. {$capability}";
        }

        return "Esta herramienta permite {$operation} usando {$sourceName}. {$capability}";
    }

    /**
     * Obtiene las instrucciones según el tipo de operación.
     *
     * @param string $operationType
     * @return string
     */
    protected function getOperationInstructions(string $operationType): string
    {
        return match ($operationType) {
            'read' => "⚠️ **IMPORTANTE:** Esta herramienta es **SOLO LECTURA**. No intentes modificar datos.",
            'write' => "⚠️ **IMPORTANTE:** Esta herramienta **MODIFICA datos**. Úsala solo cuando el usuario confirme explícitamente que desea realizar cambios.",
            'both' => "⚠️ **IMPORTANTE:** Esta herramienta puede **leer y modificar datos**. Pregunta confirmación al usuario antes de realizar cambios.",
            default => "",
        };
    }

    /**
     * Obtiene el contexto de la fuente de datos.
     *
     * @param AiAgentTool $tool
     * @param AiAgentToolTemplate $template
     * @return string
     */
    protected function getDataSourceContext(AiAgentTool $tool, AiAgentToolTemplate $template): string
    {
        $dataSource = $tool->tool_type;

        $context = match ($dataSource) {
            'external_api' => "Esta herramienta se conecta a una **API externa**.",
            'google_sheets' => "Esta herramienta consulta una **hoja de cálculo de Google Sheets**.",
            'excel_local' => "Esta herramienta consulta un **archivo Excel local**.",
            'third_party_integration' => "Esta herramienta se conecta a **{$template->integration_provider}**.",
            default => "Fuente de datos: {$dataSource}",
        };

        // Agregar detalles específicos
        if ($dataSource === 'google_sheets' && !empty($tool->external_api_config['sheet_name'])) {
            $context .= " Hoja: {$tool->external_api_config['sheet_name']}";
        }

        if ($dataSource === 'external_api' && !empty($tool->external_api_url)) {
            $context .= " Endpoint: {$tool->external_api_url}";
        }

        return $context;
    }

    /**
     * Formatea los parámetros para la IA.
     *
     * @param array $schema
     * @return string
     */
    protected function formatParametersForAi(array $schema): string
    {
        if (empty($schema['properties'])) {
            return '';
        }

        $parts = ["**Parámetros requeridos:**"];
        $required = $schema['required'] ?? [];

        foreach ($schema['properties'] as $name => $prop) {
            $isRequired = in_array($name, $required);
            $type = $prop['type'] ?? 'string';
            $description = $prop['description'] ?? '';

            $line = "- `{$name}` ({$type})" . ($isRequired ? ' ** requerido**' : '');
            if ($description) {
                $line .= ": {$description}";
            }

            $parts[] = $line;
        }

        return implode("\n", $parts);
    }

    /**
     * Obtiene el contexto específico de un proveedor.
     *
     * @param string $provider
     * @return string
     */
    protected function getProviderContext(string $provider): string
    {
        $contexts = [
            'shopify' => "**Shopify:** Los productos tienen `inventory_quantity` para stock, `price` para precio, y `title` para nombre. Las variantes se acceden mediante `variants[0]`.",
            'woocommerce' => "**WooCommerce:** Usa `stock_quantity` para stock, `regular_price` para precio, y `name` para nombre del producto.",
            'mercadolibre' => "**MercadoLibre:** Busca en `available_quantity` para stock, `price` para precio, y `title` para nombre.",
            'tiendanube' => "**TiendaNube:** Consulta `stock` para disponibilidad, `price` para precio, y `name_es` para nombre en español.",
            'stripe' => "**Stripe:** Usa `amount` (en centavos) para montos, `currency` para moneda, y `status` para estado del pago.",
            'mercado_pago' => "**Mercado Pago:** Consulta `transaction_amount` para monto, `status` para estado, y `payment_method_id` para medio de pago.",
        ];

        return $contexts[$provider] ?? "**{$provider}:** Integración con {$provider}.";
    }

    /**
     * Obtiene la descripción del tipo de operación.
     *
     * @param string $operationType
     * @return string
     */
    protected function getOperationDescription(string $operationType): string
    {
        return match ($operationType) {
            'read' => 'consultar información',
            'write' => 'modificar datos',
            'both' => 'consultar y modificar datos',
            default => 'realizar operaciones',
        };
    }

    /**
     * Obtiene el nombre de la fuente de datos.
     *
     * @param string $dataSource
     * @return string
     */
    protected function getDataSourceName(string $dataSource): string
    {
        return match ($dataSource) {
            'external_api' => 'API externa',
            'google_sheets' => 'Google Sheets',
            'excel_local' => 'Excel local',
            'third_party_integration' => 'integración con terceros',
            'database_query' => 'base de datos',
            'internal_function' => 'función interna',
            default => $dataSource,
        };
    }

    /**
     * Obtiene la descripción de capacidades.
     *
     * @param AiAgentTool $tool
     * @return string
     */
    protected function getCapabilityDescription(AiAgentTool $tool): string
    {
        $capabilities = [];

        if ($tool->canRead()) {
            $capabilities[] = 'consultar datos';
        }

        if ($tool->canWrite()) {
            $capabilities[] = 'modificar datos';
        }

        return 'Puede ' . implode(' y ', $capabilities) . '.';
    }

    /**
     * Genera una descripción corta para mostrar en listados.
     *
     * @param AiAgentTool $tool
     * @return string
     */
    public function generateShortDescription(AiAgentTool $tool): string
    {
        $template = $tool->getTemplate();

        if ($template) {
            return $template->display_name . ' - ' . $this->getDataSourceName($tool->tool_type);
        }

        return $tool->display_name ?? $tool->name;
    }

    /**
     * Genera el JSON Schema para OpenAI Function Calling.
     *
     * @param AiAgentTool $tool
     * @return array
     */
    public function generateFunctionSchema(AiAgentTool $tool): array
    {
        $template = $tool->getTemplate();

        $parametersSchema = $template?->parameters_schema ?? $tool->parameters_schema ?? [
            'type' => 'object',
            'properties' => (object) [],
            'required' => [],
        ];

        return [
            'type' => 'function',
            'function' => [
                'name' => $tool->name,
                'description' => $this->generateForAi($tool),
                'parameters' => $parametersSchema,
            ],
        ];
    }
}
