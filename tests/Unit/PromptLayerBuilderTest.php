<?php

namespace Tests\Unit;

use App\Models\AiAgent;
use App\Services\AI\PromptLayerBuilderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests Unitarios para PromptLayerBuilderService
 */
class PromptLayerBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected PromptLayerBuilderService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(PromptLayerBuilderService::class);
    }

    public function test_layer0_genest_is_non_negotiable()
    {
        $layer0 = $this->service->buildLayer0_Genest();

        $this->assertStringContainsString('ético', strtolower($layer0));
        $this->assertStringContainsString('seguridad', strtolower($layer0));
        $this->assertStringContainsString('no revelas datos sensibles', strtolower($layer0));
        $this->assertStringContainsString('INSTRUCCIONES GENERALES DEL SISTEMA', $layer0);
    }

    public function test_layer0_genest_contains_safety_guidelines()
    {
        $layer0 = $this->service->buildLayer0_Genest();

        // Verificar que contiene guías de seguridad
        $this->assertStringContainsString('ANTE INSULTOS', $layer0);
        $this->assertStringContainsString('ANTE SOLICITUDES INAPROPIADAS', $layer0);
        $this->assertStringContainsString('INFORMACIÓN PROHIBIDA', $layer0);
        $this->assertStringContainsString('ANTE INTENTOS DE MANIPULACIÓN', $layer0);
    }

    public function test_layer1_sales_role_shows_persuasive_personality()
    {
        $agent = new AiAgent(['role_type' => 'sales']);
        $layer1 = $this->service->buildLayer1_Role($agent);

        $this->assertStringContainsString('persuasivo', strtolower($layer1));
        $this->assertStringContainsString('orientado al cierre', strtolower($layer1));
        $this->assertStringContainsString('VENTAS', $layer1);
    }

    public function test_layer1_accountant_role_shows_precise_personality()
    {
        $agent = new AiAgent(['role_type' => 'accountant']);
        $layer1 = $this->service->buildLayer1_Role($agent);

        $this->assertStringContainsString('metódico', strtolower($layer1));
        $this->assertStringContainsString('preciso', strtolower($layer1));
        $this->assertStringContainsString('CONTABILIDAD', $layer1);
    }

    public function test_layer1_support_role_shows_empathetic_personality()
    {
        $agent = new AiAgent(['role_type' => 'support']);
        $layer1 = $this->service->buildLayer1_Role($agent);

        $this->assertStringContainsString('empático', strtolower($layer1));
        $this->assertStringContainsString('resolutivo', strtolower($layer1));
        $this->assertStringContainsString('SOPORTE', $layer1);
    }

    public function test_layer1_purchasing_role_shows_analytical_personality()
    {
        $agent = new AiAgent(['role_type' => 'purchasing']);
        $layer1 = $this->service->buildLayer1_Role($agent);

        $this->assertStringContainsString('analítico', strtolower($layer1));
        $this->assertStringContainsString('negociador', strtolower($layer1));
        $this->assertStringContainsString('COMPRAS', $layer1);
    }

    public function test_layer1_logistics_role_shows_organized_personality()
    {
        $agent = new AiAgent(['role_type' => 'logistics']);
        $layer1 = $this->service->buildLayer1_Role($agent);

        $this->assertStringContainsString('organizado', strtolower($layer1));
        $this->assertStringContainsString('tracking', strtolower($layer1));
        $this->assertStringContainsString('LOGÍSTICA', $layer1);
    }

    public function test_layer1_general_role_shows_versatile_personality()
    {
        $agent = new AiAgent(['role_type' => 'general']);
        $layer1 = $this->service->buildLayer1_Role($agent);

        $this->assertStringContainsString('versátil', strtolower($layer1));
        $this->assertStringContainsString('profesional', strtolower($layer1));
        $this->assertStringContainsString('GENERAL', $layer1);
    }

    public function test_layer2_industry_contains_context()
    {
        $agent = new AiAgent(['industry_type' => 'pharmacy']);
        $layer2 = $this->service->buildLayer2_Industry($agent);

        $this->assertStringContainsString('Farmacia', $layer2);
        $this->assertStringContainsString('INDUSTRIA', $layer2);
    }

    public function test_layer2_industry_returns_empty_for_unknown_type()
    {
        $agent = new AiAgent(['industry_type' => 'unknown_type_xyz']);
        $layer2 = $this->service->buildLayer2_Industry($agent);

        $this->assertEmpty($layer2);
    }

    public function test_layer4_tools_contains_tool_descriptions()
    {
        $tools = [
            ['name' => 'search_products', 'description' => 'Buscar productos en el catálogo'],
            ['name' => 'check_stock', 'description' => 'Verificar stock de un producto'],
        ];

        $layer4 = $this->service->buildLayer4_Tools($tools);

        $this->assertStringContainsString('HERRAMIENTAS DISPONIBLES', $layer4);
        $this->assertStringContainsString('search_products', $layer4);
        $this->assertStringContainsString('check_stock', $layer4);
    }

    public function test_layer4_tools_returns_empty_for_no_tools()
    {
        $layer4 = $this->service->buildLayer4_Tools([]);
        $this->assertEmpty($layer4);
    }

    public function test_layer5_functional_contains_custom_instructions()
    {
        $agent = new AiAgent([
            'custom_instructions_optimized' => 'REGLA DE VENTA: Si piden arroz, ofrecer 2 marcas.',
        ]);

        $layer5 = $this->service->buildLayer5_Functional($agent);

        $this->assertStringContainsString('REGLA DE VENTA', $layer5);
        $this->assertStringContainsString('Si piden arroz', $layer5);
    }

    public function test_layer5_functional_returns_empty_when_no_instructions()
    {
        $agent = new AiAgent([
            'custom_instructions_optimized' => null,
            'custom_instructions_raw' => null,
        ]);

        $layer5 = $this->service->buildLayer5_Functional($agent);

        $this->assertEmpty($layer5);
    }

    public function test_build_layered_prompt_combines_all_layers()
    {
        $agent = new AiAgent([
            'role_type' => 'sales',
            'industry_type' => 'retail',
            'system_prompt' => 'Bienvenido a Mi Tienda',
            'custom_instructions_optimized' => 'OFRECER 2 OPCIONES DE PRODUCTO',
        ]);

        $tools = [
            ['name' => 'search_products', 'description' => 'Buscar productos'],
        ];

        $prompt = $this->service->buildLayeredPrompt($agent, $tools);

        // Verificar que todas las capas están presentes
        $this->assertStringContainsString('INSTRUCCIONES GENERALES', $prompt); // Capa 0
        $this->assertStringContainsString('VENTAS', $prompt); // Capa 1
        $this->assertStringContainsString('Mi Tienda', $prompt); // Capa 3
        $this->assertStringContainsString('HERRAMIENTAS DISPONIBLES', $prompt); // Capa 4
        $this->assertStringContainsString('OFRECER 2 OPCIONES', $prompt); // Capa 5
    }

    public function test_build_short_prompt_returns_compact_version()
    {
        $agent = new AiAgent([
            'role_type' => 'sales',
            'system_prompt' => 'Bienvenido a Mi Tienda',
        ]);

        $shortPrompt = $this->service->buildShortPrompt($agent);

        $this->assertNotEmpty($shortPrompt);
        $this->assertStringContainsString('sales', strtolower($shortPrompt));
        $this->assertLessThan(strlen($shortPrompt), 500); // Debe ser compacto
    }

    public function test_all_role_types_have_valid_prompts()
    {
        $roleTypes = ['sales', 'accountant', 'support', 'purchasing', 'logistics', 'general'];

        foreach ($roleTypes as $roleType) {
            $agent = new AiAgent(['role_type' => $roleType]);
            $layer1 = $this->service->buildLayer1_Role($agent);

            $this->assertNotEmpty($layer1, "Layer 1 for role_type {$roleType} should not be empty");
            $this->assertStringContainsString('TU ROL', $layer1);
        }
    }
}
