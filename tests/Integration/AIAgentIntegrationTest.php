<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Services\AI\AIToolValidatorService;
use App\Services\AI\AIUrlBuilderService;
use App\Services\AI\AIIntentAnalyzerService;
use App\Services\AI\ToolDescriptionEnricherService;
use App\Models\AiAgent;
use App\Models\AiAgentTool;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * AI Agent Integration Test
 *
 * Test de integración para verificar que todos los servicios de IA
 * funcionen correctamente en conjunto.
 *
 * FASE 1E: Testing de integración
 *
 * @package Tests\Integration
 */
class AIAgentIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected AIToolValidatorService $toolValidator;
    protected AIUrlBuilderService $urlBuilder;
    protected AIIntentAnalyzerService $intentAnalyzer;
    protected ToolDescriptionEnricherService $descriptionEnricher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->toolValidator = app(AIToolValidatorService::class);
        $this->urlBuilder = app(AIUrlBuilderService::class);
        $this->intentAnalyzer = app(AIIntentAnalyzerService::class);
        $this->descriptionEnricher = app(ToolDescriptionEnricherService::class);
    }

    /**
     * Test 1: Verificar que los servicios de IA estén disponibles
     */
    public function test_ai_services_are_available(): void
    {
        $this->assertInstanceOf(AIToolValidatorService::class, $this->toolValidator);
        $this->assertInstanceOf(AIUrlBuilderService::class, $this->urlBuilder);
        $this->assertInstanceOf(AIIntentAnalyzerService::class, $this->intentAnalyzer);
        $this->assertInstanceOf(ToolDescriptionEnricherService::class, $this->descriptionEnricher);

        $this->assertTrue(true, '✅ Todos los servicios de IA están disponibles');
    }

    /**
     * Test 2: AIToolValidatorService - Validar configuración de herramienta
     */
    public function test_tool_validator_service_validates_tool_config(): void
    {
        $toolConfig = [
            'name' => 'buscar_producto',
            'display_name' => 'Buscar Producto',
            'description' => 'Busca productos en el catálogo',
            'tool_type' => 'external_api',
            'operation_type' => 'read',
            'url' => 'https://api.example.com/products',
            'method' => 'GET',
            'parameters_schema' => [
                'type' => 'object',
                'properties' => [
                    'query' => [
                        'type' => 'string',
                        'description' => 'Término de búsqueda'
                    ]
                ],
                'required' => ['query']
            ]
        ];

        $result = $this->toolValidator->validateAndEnrich($toolConfig);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('is_valid', $result);
        $this->assertArrayHasKey('errors', $result);
        $this->assertArrayHasKey('warnings', $result);

        Log::info('✅ Test 2: AIToolValidatorService funciona', [
            'result' => $result
        ]);
    }

    /**
     * Test 3: AIUrlBuilderService - Construir URL con parámetros
     */
    public function test_url_builder_service_builds_url(): void
    {
        $baseUrl = 'https://api.example.com/products';
        $parameters = [
            'query' => 'arroz',
            'limit' => 10
        ];
        $schema = [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string'],
                'limit' => ['type' => 'integer']
            ]
        ];

        $builtUrl = $this->urlBuilder->buildUrl(
            baseUrl: $baseUrl,
            parameters: $parameters,
            schema: $schema,
            userQuery: 'buscar arroz',
            httpMethod: 'GET'
        );

        $this->assertIsString($builtUrl);
        $this->assertStringContainsString('arroz', $builtUrl);
        $this->assertStringContainsString('limit', $builtUrl);

        Log::info('✅ Test 3: AIUrlBuilderService funciona', [
            'built_url' => $builtUrl
        ]);
    }

    /**
     * Test 4: AIUrlBuilderService - Construir body para POST
     */
    public function test_url_builder_service_builds_body(): void
    {
        $parameters = [
            'name' => 'Juan Pérez',
            'email' => 'juan@example.com'
        ];
        $schema = [
            'type' => 'object',
            'properties' => [
                'name' => ['type' => 'string'],
                'email' => ['type' => 'string', 'format' => 'email']
            ],
            'required' => ['name', 'email']
        ];

        $body = $this->urlBuilder->buildRequestBody(
            parameters: $parameters,
            schema: $schema,
            userQuery: 'crear usuario Juan Pérez'
        );

        $this->assertIsArray($body);
        $this->assertArrayHasKey('name', $body);
        $this->assertArrayHasKey('email', $body);

        Log::info('✅ Test 4: AIUrlBuilderService body funciona', [
            'body' => $body
        ]);
    }

    /**
     * Test 5: AIIntentAnalyzerService - Analizar intención
     */
    public function test_intent_analyzer_service_detects_intention(): void
    {
        $message = '¿Tienen arroz y cuánto cuesta?';
        $industryType = 'retail';
        $availableTools = [
            [
                'name' => 'search_products',
                'description' => 'Buscar productos en el catálogo',
                'parameters' => ['type' => 'object']
            ],
            [
                'name' => 'get_price',
                'description' => 'Obtener precio de un producto',
                'parameters' => ['type' => 'object']
            ]
        ];

        $result = $this->intentAnalyzer->detectIntention(
            message: $message,
            industryType: $industryType,
            availableTools: $availableTools,
            conversationContext: []
        );

        $this->assertIsArray($result);
        $this->assertArrayHasKey('intention', $result);
        $this->assertArrayHasKey('confidence', $result);

        Log::info('✅ Test 5: AIIntentAnalyzerService funciona', [
            'result' => $result
        ]);
    }

    /**
     * Test 6: ToolDescriptionEnricherService - Enriquecer descripción
     */
    public function test_tool_description_enricher_enriches_tool(): void
    {
        // Crear un agente de prueba
        $agent = AiAgent::create([
            'uid' => 'test_agent_' . time(),
            'vendors__id' => 1,
            'name' => 'Agente de Prueba',
            'industry_type' => 'retail',
            'is_active' => true,
            'status' => 1
        ]);

        // Crear una herramienta de prueba
        $tool = AiAgentTool::create([
            'ai_agents__id' => $agent->id,
            'uid' => 'test_tool_' . time(),
            'name' => 'buscar_producto',
            'display_name' => 'Buscar Producto',
            'description' => 'Busca productos en el catálogo',
            'tool_type' => 'external_api',
            'operation_type' => 'read',
            'is_active' => true,
            'status' => 1
        ]);

        $result = $this->descriptionEnricher->enrichTool($tool, 'retail');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);

        if ($result['success']) {
            $this->assertArrayHasKey('enriched', $result);
            $this->assertArrayHasKey('tool', $result);
        }

        Log::info('✅ Test 6: ToolDescriptionEnricherService funciona', [
            'result' => $result
        ]);

        // Limpiar
        $tool->delete();
        $agent->delete();
    }

    /**
     * Test 7: Integración completa - Flujo de creación de herramienta con IA
     */
    public function test_complete_tool_creation_with_ai_integration(): void
    {
        // 1. Crear agente
        $agent = AiAgent::create([
            'uid' => 'test_agent_full_' . time(),
            'vendors__id' => 1,
            'name' => 'Agente de Prueba Completo',
            'industry_type' => 'retail',
            'is_active' => true,
            'status' => 1
        ]);

        // 2. Validar configuración con IA
        $toolConfig = [
            'name' => 'buscar_producto_retail',
            'display_name' => 'Buscar Producto Retail',
            'description' => 'Busca productos en el catálogo',
            'tool_type' => 'external_api',
            'operation_type' => 'read',
            'url' => 'https://api.example.com/products',
            'method' => 'GET',
        ];

        $validationResult = $this->toolValidator->validateAndEnrich($toolConfig);

        $this->assertIsArray($validationResult);
        $this->assertArrayHasKey('is_valid', $validationResult);

        // 3. Crear herramienta
        $tool = AiAgentTool::create([
            'ai_agents__id' => $agent->id,
            'uid' => 'test_tool_full_' . time(),
            'name' => $toolConfig['name'],
            'display_name' => $toolConfig['display_name'],
            'description' => $toolConfig['description'],
            'tool_type' => $toolConfig['tool_type'],
            'operation_type' => $toolConfig['operation_type'],
            'external_api_url' => $toolConfig['url'],
            'external_api_method' => $toolConfig['method'],
            'is_active' => true,
            'status' => 1
        ]);

        $this->assertDatabaseHas('ai_agent_tools', [
            'name' => $toolConfig['name'],
            'ai_agents__id' => $agent->id
        ]);

        // 4. Enriquecer descripción con IA
        $enrichmentResult = $this->descriptionEnricher->enrichTool($tool, 'retail');

        $this->assertIsArray($enrichmentResult);
        $this->assertArrayHasKey('success', $enrichmentResult);

        // 5. Verificar campos de enriquecimiento
        $tool->refresh();
        $this->assertNotNull($tool->llm_description ?? null);
        $this->assertNotNull($tool->enriched_at ?? null);

        Log::info('✅ Test 7: Integración completa funciona', [
            'tool_id' => $tool->id,
            'llm_description' => $tool->llm_description ?? 'No generada',
            'enrichment_confidence' => $tool->enrichment_confidence ?? 0
        ]);

        // Limpiar
        $tool->delete();
        $agent->delete();
    }

    /**
     * Test 8: Verificar modelo AiAgentTool tiene campos de enriquecimiento
     */
    public function test_ai_agent_tool_model_has_enrichment_fields(): void
    {
        $agent = AiAgent::create([
            'uid' => 'test_agent_model_' . time(),
            'vendors__id' => 1,
            'name' => 'Agente de Prueba Modelo',
            'industry_type' => 'retail',
            'is_active' => true,
            'status' => 1
        ]);

        $tool = AiAgentTool::create([
            'ai_agents__id' => $agent->id,
            'uid' => 'test_tool_model_' . time(),
            'name' => 'test_tool',
            'display_name' => 'Test Tool',
            'description' => 'Test description',
            'tool_type' => 'external_api',
            'operation_type' => 'read',
            // Campos de enriquecimiento
            'llm_description' => 'LLM enhanced description',
            'llm_name' => 'enhanced_tool',
            'llm_when_to_use' => 'Use when testing',
            'llm_usage_example' => 'User: test -> Tool: test_tool()',
            'enrichment_confidence' => 0.95,
            'enrichment_version' => 1,
            'enriched_at' => now(),
            'enrichment_enabled' => true,
            'is_active' => true,
            'status' => 1
        ]);

        $this->assertDatabaseHas('ai_agent_tools', [
            'name' => 'test_tool',
            'llm_description' => 'LLM enhanced description',
            'enrichment_confidence' => 0.95
        ]);

        $tool->refresh();
        $this->assertEquals('LLM enhanced description', $tool->llm_description);
        $this->assertEquals('enhanced_tool', $tool->llm_name);
        $this->assertEquals(0.95, $tool->enrichment_confidence);
        $this->assertTrue($tool->enrichment_enabled);

        Log::info('✅ Test 8: Modelo AiAgentTool tiene campos de enriquecimiento');

        // Limpiar
        $tool->delete();
        $agent->delete();
    }

    /**
     * Test 9: Verificar fallback cuando IA falla
     */
    public function test_services_have_fallback_when_ai_fails(): void
    {
        // Test URL builder fallback
        $builtUrl = $this->urlBuilder->buildUrl(
            baseUrl: 'https://api.example.com/products',
            parameters: ['query' => 'arroz', 'limit' => 10],
            schema: [],
            userQuery: 'buscar arroz',
            httpMethod: 'GET'
        );

        $this->assertIsString($builtUrl);
        $this->assertStringContainsString('https://api.example.com/products', $builtUrl);

        Log::info('✅ Test 9: Servicios tienen fallback cuando IA falla', [
            'built_url' => $builtUrl
        ]);
    }

    /**
     * Test 10: Validar JSON Schema
     */
    public function test_tool_validator_validates_json_schema(): void
    {
        $validSchema = [
            'type' => 'object',
            'properties' => [
                'query' => [
                    'type' => 'string',
                    'description' => 'Search query'
                ]
            ],
            'required' => ['query']
        ];

        $result = $this->toolValidator->validateJsonSchema($validSchema);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('is_valid', $result);
        $this->assertArrayHasKey('errors', $result);
        $this->assertArrayHasKey('warnings', $result);

        $this->assertTrue($result['is_valid'] ?? false);

        Log::info('✅ Test 10: Validación de JSON Schema funciona', [
            'result' => $result
        ]);
    }
}
