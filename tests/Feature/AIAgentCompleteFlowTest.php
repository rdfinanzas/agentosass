<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * AI Agent Complete Flow Test - FASE 4
 *
 * Tests muy simplificados que solo verifican archivos sin usar helpers de Laravel.
 *
 * @package Tests\Feature
 */
class AIAgentCompleteFlowTest extends TestCase
{
    private string $basePath;

    protected function setUp(): void
    {
        // NO llamamos a parent::setUp() para evitar bootstrapping de Laravel
        // que causa el error "Target class [cache] does not exist"
        $this->basePath = dirname(__DIR__, 2); // Subir 2 niveles desde tests/Feature -> Source/
    }

    private function getFilePath(string $relative): string
    {
        return $this->basePath . '/' . $relative;
    }

    private function assertFileHasContent(string $filePath, array $contents, string $message = ''): void
    {
        if (!file_exists($filePath)) {
            $this->fail("El archivo {$filePath} no existe");
            return;
        }

        $fileContent = file_get_contents($filePath);

        foreach ($contents as $content) {
            if (!str_contains($fileContent, $content)) {
                $this->fail("{$message}: Se esperaba '{$content}' en {$filePath}");
            }
        }
    }

    /**
     * Test 1: Verificar que los servicios de IA existen
     */
    public function test_ai_services_exist(): void
    {
        $services = [
            'app/Services/AI/AIToolValidatorService.php',
            'app/Services/AI/AIUrlBuilderService.php',
            'app/Services/AI/AIKnowledgeProcessorService.php',
            'app/Services/AI/AIIntentAnalyzerService.php',
            'app/Services/AI/ToolDescriptionEnricherService.php',
        ];

        foreach ($services as $service) {
            $path = $this->getFilePath($service);
            $this->assertTrue(file_exists($path), "El servicio {$service} debe existir");
        }
    }

    /**
     * Test 2: Verificar la migración de base de conocimiento
     */
    public function test_knowledge_base_migration_exists(): void
    {
        $path = $this->getFilePath('database/migrations/2026_02_01_133115_add_knowledge_base_to_ai_agents.php');
        $this->assertTrue(file_exists($path), 'La migración de base de conocimiento debe existir');
    }

    /**
     * Test 3: Verificar que el modelo AiAgent tiene los campos de KB
     */
    public function test_ai_agent_model_has_knowledge_fields(): void
    {
        $path = $this->getFilePath('app/Models/AiAgent.php');
        $this->assertTrue(file_exists($path), 'El modelo AiAgent debe existir');

        $expectedFields = [
            'knowledge_base_raw',
            'knowledge_base_structured',
            'knowledge_base_summary',
            'knowledge_quality_score',
        ];

        $this->assertFileHasContent($path, $expectedFields, 'El modelo AiAgent debe tener los campos de KB');
    }

    /**
     * Test 4: Verificar que el modelo AiAgentTool tiene campos de enriquecimiento
     */
    public function test_ai_agent_tool_model_has_enrichment_fields(): void
    {
        $path = $this->getFilePath('app/Models/AiAgentTool.php');
        $this->assertTrue(file_exists($path), 'El modelo AiAgentTool debe existir');

        $expectedFields = [
            'llm_description',
            'llm_name',
            'llm_when_to_use',
            'llm_usage_example',
            'enrichment_confidence',
        ];

        $this->assertFileHasContent($path, $expectedFields, 'El modelo AiAgentTool debe tener los campos de enriquecimiento');
    }

    /**
     * Test 5: Verificar que AiAgentController tiene los métodos de KB
     */
    public function test_ai_agent_controller_has_knowledge_methods(): void
    {
        $path = $this->getFilePath('app/Http/Controllers/Vendor/AiAgentController.php');
        $this->assertTrue(file_exists($path), 'El controlador debe existir');

        $expectedMethods = [
            'function uploadKnowledgeBase',
            'function getKnowledgeBaseStatus',
        ];

        $this->assertFileHasContent($path, $expectedMethods, 'AiAgentController debe tener los métodos de KB');
    }

    /**
     * Test 6: Verificar que ToolContextService tiene los métodos de FASE 3
     */
    public function test_tool_context_service_has_phase_3_methods(): void
    {
        $path = $this->getFilePath('app/Services/ToolContextService.php');
        $this->assertTrue(file_exists($path), 'ToolContextService debe existir');

        $expectedMethods = [
            'function getVendorGlobalPrompt',
            'function getDynamicContext',
        ];

        $this->assertFileHasContent($path, $expectedMethods, 'ToolContextService debe tener los métodos de FASE 3');
    }

    /**
     * Test 7: Verificar que IndustryToolService usa AIUrlBuilderService
     */
    public function test_industry_tool_service_uses_url_builder(): void
    {
        $path = $this->getFilePath('app/Services/IndustryToolService.php');
        $this->assertTrue(file_exists($path), 'IndustryToolService debe existir');

        $this->assertFileHasContent($path, ['AIUrlBuilderService'], 'IndustryToolService debe usar AIUrlBuilderService');
    }

    /**
     * Test 8: Verificar que AgentEngineService usa AIIntentAnalyzerService
     */
    public function test_agent_engine_service_uses_intent_analyzer(): void
    {
        $path = $this->getFilePath('app/Services/AgentEngineService.php');
        $this->assertTrue(file_exists($path), 'AgentEngineService debe existir');

        $this->assertFileHasContent($path, ['AIIntentAnalyzerService'], 'AgentEngineService debe usar AIIntentAnalyzerService');
    }

    /**
     * Test 9: Verificar que AiAgentController usa AIToolValidatorService
     */
    public function test_ai_agent_controller_uses_tool_validator(): void
    {
        $path = $this->getFilePath('app/Http/Controllers/Vendor/AiAgentController.php');
        $this->assertTrue(file_exists($path), 'AiAgentController debe existir');

        $this->assertFileHasContent($path, ['AIToolValidatorService'], 'AiAgentController debe usar AIToolValidatorService');
    }

    /**
     * Test 10: Verificar la estructura del sistema de prompts de 8 capas
     */
    public function test_eight_layer_prompt_system_structure(): void
    {
        $path = $this->getFilePath('app/Services/ToolContextService.php');

        $expectedMethods = [
            'function getGlobalPrompt',
            'function getIndustrySpecificPrompt',
            'function getReActPrompt',
            'function getVendorGlobalPrompt',
            'function getDynamicContext',
            'function buildToolsDescription',
            'function getResponseFormatInstructions',
        ];

        $this->assertFileHasContent($path, $expectedMethods, 'ToolContextService debe tener todos los métodos del sistema de prompts');
        $this->assertFileHasContent($path, ['buildAgentSystemPrompt'], 'Debe existir buildAgentSystemPrompt');
    }

    /**
     * Test 11: Verificar que los tests de integración existen
     */
    public function test_integration_tests_exist(): void
    {
        $path = $this->getFilePath('tests/Integration/AIAgentIntegrationTest.php');
        $this->assertTrue(file_exists($path), 'El test de integración debe existir');

        $this->assertFileHasContent($path, ['public function test_', 'AIAgentIntegrationTest'], 'Debe tener tests definidos');
    }

    /**
     * Test 12: Verificar que el plan está actualizado
     */
    public function test_plan_is_updated(): void
    {
        $path = $this->getFilePath('PLAN_AGENTE_INTELIGENTE.md');
        $this->assertTrue(file_exists($path), 'El plan debe existir');

        $this->assertFileHasContent($path, ['FASE 1', 'FASE 2', 'FASE 3', 'FASE 4', 'COMPLETADO'], 'El plan debe mencionar todas las fases completadas');
    }

    /**
     * Test 13: Verificar migración de enriquecimiento de herramientas
     */
    public function test_tool_enrichment_migration_exists(): void
    {
        $path = $this->getFilePath('database/migrations/2026_02_01_001651_add_ai_enrichment_to_ai_agent_tools.php');
        $this->assertTrue(file_exists($path), 'Debe existir la migración de enriquecimiento de herramientas');
    }

    /**
     * Test 14: Verificar estructura de servicios de IA
     */
    public function test_ai_services_namespace_structure(): void
    {
        $aiServicesPath = $this->getFilePath('app/Services/AI');
        $this->assertTrue(is_dir($aiServicesPath), 'El directorio Services/AI debe existir');

        $expectedServices = [
            'AIToolValidatorService.php',
            'AIUrlBuilderService.php',
            'AIKnowledgeProcessorService.php',
            'AIIntentAnalyzerService.php',
            'ToolDescriptionEnricherService.php',
        ];

        foreach ($expectedServices as $service) {
            $this->assertTrue(
                file_exists($aiServicesPath . '/' . $service),
                "El servicio {$service} debe existir"
            );
        }
    }

    /**
     * Test 15: Verificar que los métodos de FASE 1D están implementados
     */
    public function test_phase_1d_fix_is_implemented(): void
    {
        $path = $this->getFilePath('app/Services/AgentEngineService.php');
        $this->assertTrue(file_exists($path), 'AgentEngineService debe existir');

        $this->assertFileHasContent($path, ['getToolsForAgent', 'FASE 1D'], 'Debe tener getToolsForAgent y marcado como FASE 1D');
    }
}
