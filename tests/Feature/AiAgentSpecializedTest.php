<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\Appointment;
use App\Models\Vendor;
use App\Services\AI\PromptLayerBuilderService;
use App\Services\AI\AiInstructionOptimizerService;
use App\Services\AI\DefaultToolsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests de Integración para Agentes Especializados
 */
class AiAgentSpecializedTest extends TestCase
{
    use RefreshDatabase;

    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        // Crear vendor de prueba
        $this->vendor = Vendor::factory()->create();
    }

    public function test_sales_agent_has_persuasive_personality()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
            'industry_type' => 'retail',
        ]);

        $layerBuilder = app(PromptLayerBuilderService::class);
        $prompt = $layerBuilder->buildLayeredPrompt($agent, []);

        $this->assertStringContainsString('persuasivo', strtolower($prompt));
        $this->assertStringContainsString('aumentar ticket promedio', strtolower($prompt));
        $this->assertStringContainsString('VENTAS', $prompt);
    }

    public function test_accountant_agent_has_precise_personality()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'accountant',
            'industry_type' => 'retail',
        ]);

        $layerBuilder = app(PromptLayerBuilderService::class);
        $prompt = $layerBuilder->buildLayeredPrompt($agent, []);

        $this->assertStringContainsString('metódico', strtolower($prompt));
        $this->assertStringContainsString('preciso', strtolower($prompt));
        $this->assertStringContainsString('CONTABILIDAD', $prompt);
    }

    public function test_support_agent_has_empathetic_personality()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'support',
            'industry_type' => 'retail',
        ]);

        $layerBuilder = app(PromptLayerBuilderService::class);
        $prompt = $layerBuilder->buildLayeredPrompt($agent, []);

        $this->assertStringContainsString('empático', strtolower($prompt));
        $this->assertStringContainsString('resolutivo', strtolower($prompt));
        $this->assertStringContainsString('SOPORTE', $prompt);
    }

    public function test_instruction_optimizer_creates_structured_rules()
    {
        $optimizer = app(AiInstructionOptimizerService::class);
        $result = $optimizer->optimizeInstructions(
            rawInstructions: 'Cuando pidan arroz ofrezca dos marcas',
            roleType: 'sales',
            industryType: 'retail'
        );

        $this->assertArrayHasKey('optimized_instructions', $result);
        $this->assertArrayHasKey('confidence_score', $result);
        $this->assertArrayHasKey('suggestions', $result);
        $this->assertArrayHasKey('detected_intents', $result);
        $this->assertArrayHasKey('tool_recommendations', $result);

        // Verificar que las instrucciones optimizadas contienen palabras clave
        $this->assertNotEmpty($result['optimized_instructions']);
    }

    public function test_instruction_optimizer_detects_sale_intent()
    {
        $optimizer = app(AiInstructionOptimizerService::class);
        $result = $optimizer->optimizeInstructions(
            rawInstructions: 'Vender productos con upselling',
            roleType: 'sales',
            industryType: 'retail'
        );

        $this->assertNotEmpty($result['detected_intents']);
        $this->assertContains('venta', $result['detected_intents']);
    }

    public function test_fallback_schedule_tool_creates_appointment()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'general',
            'fallback_config' => ['quick_schedule' => true, 'quick_order' => false, 'internal_knowledge' => false],
        ]);

        $fallbackService = app(DefaultToolsService::class);
        $result = $fallbackService->quickSchedule([
            'vendor_id' => $agent->vendors__id,
            'agent_id' => $agent->id,
            'appointment_time' => now()->addDays(2)->format('Y-m-d H:i'),
            'contact_name' => 'Juan Pérez',
        ]);

        $this->assertTrue($result['success']);
        $this->assertDatabaseHas('appointments', [
            'vendors__id' => $agent->vendors__id,
            'status' => 'pending',
        ]);
    }

    public function test_fallback_order_tool_works()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
            'fallback_config' => ['quick_schedule' => false, 'quick_order' => true, 'internal_knowledge' => false],
        ]);

        $fallbackService = app(DefaultToolsService::class);
        $result = $fallbackService->quickOrder([
            'vendor_id' => $agent->vendors__id,
            'agent_id' => $agent->id,
            'items' => [
                ['name' => 'Arroz', 'quantity' => 2, 'price' => 500],
            ],
        ]);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('order', $result);
        $this->assertArrayHasKey('uid', $result['order']);
    }

    public function test_layered_prompt_contains_all_layers()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'accountant',
            'custom_instructions_optimized' => 'Verificar cada dato dos veces',
        ]);

        $layerBuilder = app(PromptLayerBuilderService::class);
        $prompt = $layerBuilder->buildLayeredPrompt($agent, []);

        // Verificar que contiene elementos de cada capa
        $this->assertStringContainsString('INSTRUCCIONES GENERALES', $prompt); // Capa 0
        $this->assertStringContainsString('metódico', strtolower($prompt)); // Capa 1
        $this->assertStringContainsString('Verificar cada dato', $prompt); // Capa 5
    }

    public function test_agent_requires_optimization_when_raw_exists_but_no_optimized()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
            'custom_instructions_raw' => 'Cuando pidan arroz ofrezca dos marcas',
            'custom_instructions_optimized' => null,
        ]);

        $this->assertTrue($agent->requiresOptimization());
    }

    public function test_agent_does_not_require_optimization_when_optimized_exists()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
            'custom_instructions_raw' => 'Cuando pidan arroz ofrezca dos marcas',
            'custom_instructions_optimized' => 'REGLA DE VENTA DE ARROZ: 1. DETECTAR: Intención de compra',
        ]);

        $this->assertFalse($agent->requiresOptimization());
    }

    public function test_agent_gets_correct_fallback_tools()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
            'fallback_config' => [
                'quick_schedule' => true,
                'quick_order' => false,
                'internal_knowledge' => false,
            ],
        ]);

        $fallbackTools = $agent->getFallbackTools();

        $this->assertContains('quick_schedule', $fallbackTools);
        $this->assertNotContains('quick_order', $fallbackTools);
    }

    public function test_agent_has_correct_role_label()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
        ]);

        $this->assertEquals('Ventas', $agent->role_type_label);
    }

    public function test_agent_is_specialized_when_role_is_not_general()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
        ]);

        $this->assertTrue($agent->isSpecialized());
    }

    public function test_agent_is_not_specialized_when_role_is_general()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'general',
        ]);

        $this->assertFalse($agent->isSpecialized());
    }

    public function test_agent_increment_optimization_version()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
            'optimization_version' => 0,
        ]);

        $agent->incrementOptimizationVersion();
        $agent->refresh();

        $this->assertEquals(1, $agent->optimization_version);
    }

    public function test_fallback_tools_not_included_in_prompt_when_not_configured()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
            'fallback_config' => [
                'quick_schedule' => false,
                'quick_order' => false,
                'internal_knowledge' => false,
            ],
        ]);

        $fallbackTools = $agent->getFallbackTools();

        $this->assertEmpty($fallbackTools);
    }

    public function test_short_prompt_returns_compact_version()
    {
        $agent = AiAgent::factory()->create([
            'vendors__id' => $this->vendor->id,
            'role_type' => 'sales',
            'custom_instructions_raw' => 'Vender con upselling',
        ]);

        $layerBuilder = app(PromptLayerBuilderService::class);
        $shortPrompt = $layerBuilder->buildShortPrompt($agent);

        // El prompt corto debe ser más corto que el completo
        $fullPrompt = $layerBuilder->buildLayeredPrompt($agent, []);

        $this->assertLessThan(strlen($shortPrompt), strlen($fullPrompt));
        $this->assertStringContainsString('sales', strtolower($shortPrompt));
    }
}
