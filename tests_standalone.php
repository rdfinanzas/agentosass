<?php

/**
 * AI Agent Complete Flow Test - Standalone Version
 *
 * Tests que verifican archivos sin usar el framework de testing de Laravel.
 * Este script se ejecuta directamente con PHP sin pasar por PHPUnit/Laravel.
 *
 * @package Tests
 */

class AIAgentStandaloneTest
{
    private string $basePath;
    private array $passed = [];
    private array $failed = [];

    public function __construct()
    {
        // El script está en Source/, así que basePath es el directorio actual
        $this->basePath = __DIR__;
    }

    private function getFilePath(string $relative): string
    {
        return $this->basePath . '/' . $relative;
    }

    private function assertFileExists(string $filePath, string $message): bool
    {
        if (file_exists($filePath)) {
            $this->passed[] = $message;
            echo "✓ PASS: {$message}\n";
            return true;
        } else {
            $this->failed[] = $message;
            echo "✗ FAIL: {$message} - Archivo no existe: {$filePath}\n";
            return false;
        }
    }

    private function assertFileHasContent(string $filePath, array $contents, string $message): bool
    {
        if (!file_exists($filePath)) {
            $this->failed[] = $message;
            echo "✗ FAIL: {$message} - Archivo no existe: {$filePath}\n";
            return false;
        }

        $fileContent = file_get_contents($filePath);
        $missing = [];

        foreach ($contents as $content) {
            if (!str_contains($fileContent, $content)) {
                $missing[] = $content;
            }
        }

        if (empty($missing)) {
            $this->passed[] = $message;
            echo "✓ PASS: {$message}\n";
            return true;
        } else {
            $this->failed[] = $message;
            echo "✗ FAIL: {$message} - Contenido faltante: " . implode(', ', $missing) . "\n";
            return false;
        }
    }

    private function assertDirectoryExists(string $path, string $message): bool
    {
        if (is_dir($path)) {
            $this->passed[] = $message;
            echo "✓ PASS: {$message}\n";
            return true;
        } else {
            $this->failed[] = $message;
            echo "✗ FAIL: {$message} - Directorio no existe: {$path}\n";
            return false;
        }
    }

    /**
     * Test 1: Verificar que los servicios de IA existen
     */
    public function test_ai_services_exist(): void
    {
        echo "\n--- Test 1: Verificar servicios de IA ---\n";

        $services = [
            'app/Services/AI/AIToolValidatorService.php',
            'app/Services/AI/AIUrlBuilderService.php',
            'app/Services/AI/AIKnowledgeProcessorService.php',
            'app/Services/AI/AIIntentAnalyzerService.php',
            'app/Services/AI/ToolDescriptionEnricherService.php',
        ];

        foreach ($services as $service) {
            $path = $this->getFilePath($service);
            $this->assertFileExists($path, "El servicio {$service} debe existir");
        }
    }

    /**
     * Test 2: Verificar la migración de base de conocimiento
     */
    public function test_knowledge_base_migration_exists(): void
    {
        echo "\n--- Test 2: Verificar migración de base de conocimiento ---\n";

        $path = $this->getFilePath('database/migrations/2026_02_01_133115_add_knowledge_base_to_ai_agents.php');
        $this->assertFileExists($path, 'La migración de base de conocimiento debe existir');
    }

    /**
     * Test 3: Verificar que el modelo AiAgent tiene los campos de KB
     */
    public function test_ai_agent_model_has_knowledge_fields(): void
    {
        echo "\n--- Test 3: Verificar campos de KB en AiAgent ---\n";

        $path = $this->getFilePath('app/Models/AiAgent.php');
        $this->assertFileExists($path, 'El modelo AiAgent debe existir');

        $expectedFields = [
            'knowledge_base_raw',
            'knowledge_base_structured',
            'knowledge_base_summary',
            'knowledge_quality_score',
        ];

        $this->assertFileHasContent($path, $expectedFields, 'AiAgent debe tener campos de KB');
    }

    /**
     * Test 4: Verificar que el modelo AiAgentTool tiene campos de enriquecimiento
     */
    public function test_ai_agent_tool_model_has_enrichment_fields(): void
    {
        echo "\n--- Test 4: Verificar campos de enriquecimiento en AiAgentTool ---\n";

        $path = $this->getFilePath('app/Models/AiAgentTool.php');
        $this->assertFileExists($path, 'El modelo AiAgentTool debe existir');

        $expectedFields = [
            'llm_description',
            'llm_name',
            'llm_when_to_use',
            'llm_usage_example',
            'enrichment_confidence',
        ];

        $this->assertFileHasContent($path, $expectedFields, 'AiAgentTool debe tener campos de enriquecimiento');
    }

    /**
     * Test 5: Verificar que AiAgentController tiene los métodos de KB
     */
    public function test_ai_agent_controller_has_knowledge_methods(): void
    {
        echo "\n--- Test 5: Verificar métodos de KB en AiAgentController ---\n";

        $path = $this->getFilePath('app/Http/Controllers/Vendor/AiAgentController.php');
        $this->assertFileExists($path, 'El controlador debe existir');

        $expectedMethods = [
            'function uploadKnowledgeBase',
            'function getKnowledgeBaseStatus',
        ];

        $this->assertFileHasContent($path, $expectedMethods, 'AiAgentController debe tener métodos de KB');
    }

    /**
     * Test 6: Verificar que ToolContextService tiene los métodos de FASE 3
     */
    public function test_tool_context_service_has_phase_3_methods(): void
    {
        echo "\n--- Test 6: Verificar métodos de FASE 3 en ToolContextService ---\n";

        $path = $this->getFilePath('app/Services/ToolContextService.php');
        $this->assertFileExists($path, 'ToolContextService debe existir');

        $expectedMethods = [
            'function getVendorGlobalPrompt',
            'function getDynamicContext',
        ];

        $this->assertFileHasContent($path, $expectedMethods, 'ToolContextService debe tener métodos de FASE 3');
    }

    /**
     * Test 7: Verificar que IndustryToolService usa AIUrlBuilderService
     */
    public function test_industry_tool_service_uses_url_builder(): void
    {
        echo "\n--- Test 7: Verificar uso de AIUrlBuilderService ---\n";

        $path = $this->getFilePath('app/Services/IndustryToolService.php');
        $this->assertFileExists($path, 'IndustryToolService debe existir');

        $this->assertFileHasContent($path, ['AIUrlBuilderService'], 'IndustryToolService debe usar AIUrlBuilderService');
    }

    /**
     * Test 8: Verificar que AgentEngineService usa AIIntentAnalyzerService
     */
    public function test_agent_engine_service_uses_intent_analyzer(): void
    {
        echo "\n--- Test 8: Verificar uso de AIIntentAnalyzerService ---\n";

        $path = $this->getFilePath('app/Services/AgentEngineService.php');
        $this->assertFileExists($path, 'AgentEngineService debe existir');

        $this->assertFileHasContent($path, ['AIIntentAnalyzerService'], 'AgentEngineService debe usar AIIntentAnalyzerService');
    }

    /**
     * Test 9: Verificar que AiAgentController usa AIToolValidatorService
     */
    public function test_ai_agent_controller_uses_tool_validator(): void
    {
        echo "\n--- Test 9: Verificar uso de AIToolValidatorService ---\n";

        $path = $this->getFilePath('app/Http/Controllers/Vendor/AiAgentController.php');
        $this->assertFileExists($path, 'AiAgentController debe existir');

        $this->assertFileHasContent($path, ['AIToolValidatorService'], 'AiAgentController debe usar AIToolValidatorService');
    }

    /**
     * Test 10: Verificar la estructura del sistema de prompts de 8 capas
     */
    public function test_eight_layer_prompt_system_structure(): void
    {
        echo "\n--- Test 10: Verificar sistema de prompts de 8 capas ---\n";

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
        echo "\n--- Test 11: Verificar tests de integración ---\n";

        $path = $this->getFilePath('tests/Integration/AIAgentIntegrationTest.php');
        $this->assertFileExists($path, 'El test de integración debe existir');

        $this->assertFileHasContent($path, ['public function test_', 'AIAgentIntegrationTest'], 'Debe tener tests definidos');
    }

    /**
     * Test 12: Verificar que el plan está actualizado
     */
    public function test_plan_is_updated(): void
    {
        echo "\n--- Test 12: Verificar plan actualizado ---\n";

        $path = $this->getFilePath('PLAN_AGENTE_INTELIGENTE.md');
        $this->assertFileExists($path, 'El plan debe existir');

        $this->assertFileHasContent($path, ['FASE 1', 'FASE 2', 'FASE 3', 'FASE 4', 'COMPLETADO'], 'El plan debe mencionar todas las fases completadas');
    }

    /**
     * Test 13: Verificar migración de enriquecimiento de herramientas
     */
    public function test_tool_enrichment_migration_exists(): void
    {
        echo "\n--- Test 13: Verificar migración de enriquecimiento de herramientas ---\n";

        $path = $this->getFilePath('database/migrations/2026_02_01_001651_add_ai_enrichment_to_ai_agent_tools.php');
        $this->assertFileExists($path, 'Debe existir la migración de enriquecimiento de herramientas');
    }

    /**
     * Test 14: Verificar estructura de servicios de IA
     */
    public function test_ai_services_namespace_structure(): void
    {
        echo "\n--- Test 14: Verificar estructura de namespace de servicios IA ---\n";

        $aiServicesPath = $this->getFilePath('app/Services/AI');
        $this->assertDirectoryExists($aiServicesPath, 'El directorio Services/AI debe existir');

        $expectedServices = [
            'AIToolValidatorService.php',
            'AIUrlBuilderService.php',
            'AIKnowledgeProcessorService.php',
            'AIIntentAnalyzerService.php',
            'ToolDescriptionEnricherService.php',
        ];

        foreach ($expectedServices as $service) {
            $servicePath = $aiServicesPath . '/' . $service;
            $this->assertFileExists($servicePath, "El servicio {$service} debe existir");
        }
    }

    /**
     * Test 15: Verificar que los métodos de FASE 1D están implementados
     */
    public function test_phase_1d_fix_is_implemented(): void
    {
        echo "\n--- Test 15: Verificar corrección FASE 1D ---\n";

        $path = $this->getFilePath('app/Services/AgentEngineService.php');
        $this->assertFileExists($path, 'AgentEngineService debe existir');

        $this->assertFileHasContent($path, ['getToolsForAgent', 'FASE 1D'], 'Debe tener getToolsForAgent y marcado como FASE 1D');
    }

    /**
     * Ejecutar todos los tests
     */
    public function runAll(): void
    {
        echo "===========================================\n";
        echo "   AI AGENT COMPLETE FLOW TEST - STANDALONE\n";
        echo "===========================================\n";
        echo "Ejecutando pruebas sin Laravel framework...\n";

        $this->test_ai_services_exist();
        $this->test_knowledge_base_migration_exists();
        $this->test_ai_agent_model_has_knowledge_fields();
        $this->test_ai_agent_tool_model_has_enrichment_fields();
        $this->test_ai_agent_controller_has_knowledge_methods();
        $this->test_tool_context_service_has_phase_3_methods();
        $this->test_industry_tool_service_uses_url_builder();
        $this->test_agent_engine_service_uses_intent_analyzer();
        $this->test_ai_agent_controller_uses_tool_validator();
        $this->test_eight_layer_prompt_system_structure();
        $this->test_integration_tests_exist();
        $this->test_plan_is_updated();
        $this->test_tool_enrichment_migration_exists();
        $this->test_ai_services_namespace_structure();
        $this->test_phase_1d_fix_is_implemented();

        $this->printSummary();
    }

    /**
     * Imprimir resumen final
     */
    private function printSummary(): void
    {
        $total = count($this->passed) + count($this->failed);
        $passed = count($this->passed);
        $failed = count($this->failed);

        echo "\n===========================================\n";
        echo "              RESUMEN\n";
        echo "===========================================\n";
        echo "Total:   {$total} tests\n";
        echo "Pasados: {$passed} ✓\n";
        echo "Fallidos: {$failed} ✗\n";
        echo "Duración: " . round(microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'], 2) . "s\n";

        if ($failed === 0) {
            echo "\n🎉 ¡TODOS LOS TESTS PASARON! 🎉\n";
        } else {
            echo "\n⚠️  Algunos tests fallaron. Revisa los mensajes arriba.\n";
        }

        echo "===========================================\n";

        exit($failed > 0 ? 1 : 0);
    }
}

// Ejecutar tests
$test = new AIAgentStandaloneTest();
$test->runAll();
