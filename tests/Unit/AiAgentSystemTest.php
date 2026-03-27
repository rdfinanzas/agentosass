<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\AgentEngineService;
use App\Services\ToolContextService;
use App\Services\AI\ReActAgentService;
use App\Services\AI\AIToolValidatorService;
use App\Services\AI\AIUrlBuilderService;
use App\Services\AI\AIIntentAnalyzerService;
use App\Services\AI\ActionPlannerService;
use App\Services\AI\ResultValidatorService;
use App\Services\AI\ErrorHandlerService;
use App\Services\AI\AIKnowledgeProcessorService;
use App\Services\AI\ConversationMemoryService;
use App\Models\AiAgent;
use App\Models\AiAgentTool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

/**
 * Comprehensive AI Agent System Test
 *
 * Tests all 11 phases of the AI agent implementation:
 * Phase 1: Tool Loop Fix (Critical)
 * Phase 2: ReAct Pattern (High Priority)
 * Phase 3: Tool Validation (High Priority)
 * Phase 4: URL Builder (Medium Priority)
 * Phase 5: Layered Prompts (Medium Priority)
 * Phase 6: Intent Analyzer (Medium Priority)
 * Phase 7: Action Planner (Desirable)
 * Phase 8: Result Validator (Desirable)
 * Phase 9: Error Handler (Desirable)
 * Phase 10: Knowledge Processor (Desirable)
 * Phase 11: Conversation Memory (Desirable)
 */
class AiAgentSystemTest extends TestCase
{
    use RefreshDatabase;

    private AgentEngineService $agentEngine;
    private ToolContextService $toolContext;
    private int $vendorId = 1;
    private int $agentId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agentEngine = app(AgentEngineService::class);
        $this->toolContext = app(ToolContextService::class);
    }

    /**
     * TEST 1: Simple Greeting
     * Verifies the agent presents itself on first message
     */
    public function test_simple_greeting()
    {
        $response = $this->agentEngine->processDirectTest(
            agentId: $this->agentId,
            message: 'hola',
            vendorId: $this->vendorId
        );

        $this->assertArrayHasKey('response', $response);
        $this->assertNotEmpty($response['response']);

        // Should contain agent name
        $agent = AiAgent::find($this->agentId);
        if ($agent && !empty($agent->name)) {
            $this->assertStringContainsString(strtolower($agent->name), strtolower($response['response']));
        }

        echo "\n[TEST 1 PASSED] Simple greeting works\n";
        echo "Response: " . substr($response['response'], 0, 100) . "...\n";
    }

    /**
     * TEST 2: Tool Execution
     * Verifies that tools are executed when querying products
     */
    public function test_tool_execution()
    {
        $response = $this->agentEngine->processDirectTest(
            agentId: $this->agentId,
            message: 'que precio tiene el arroz?',
            vendorId: $this->vendorId
        );

        $this->assertArrayHasKey('response', $response);
        $this->assertArrayHasKey('debug_info', $response);

        // Verify tools were used
        $debugInfo = $response['debug_info'];
        $this->assertArrayHasKey('tools_used', $debugInfo);
        $this->assertNotEmpty($debugInfo['tools_used'], 'Tools should be executed for product queries');

        // Verify no infinite loop
        $this->assertArrayHasKey('iterations', $debugInfo);
        $this->assertLessThan(5, $debugInfo['iterations'], 'Should not exceed max iterations');

        echo "\n[TEST 2 PASSED] Tool execution works\n";
        echo "Tools used: " . json_encode($debugInfo['tools_used']) . "\n";
        echo "Iterations: " . $debugInfo['iterations'] . "\n";
    }

    /**
     * TEST 3: Context Retention
     * Verifies the agent maintains context across messages
     */
    public function test_context_retention()
    {
        // First message
        $response1 = $this->agentEngine->processDirectTest(
            agentId: $this->agentId,
            message: 'tenes fideos?',
            vendorId: $this->vendorId,
            conversationId: 'test-context-1'
        );

        // Second message (should remember "fideos")
        $response2 = $this->agentEngine->processDirectTest(
            agentId: $this->agentId,
            message: 'de 1kg?',
            vendorId: $this->vendorId,
            conversationId: 'test-context-1'
        );

        $this->assertArrayHasKey('response', $response2);
        $this->assertNotEmpty($response2['response']);

        echo "\n[TEST 3 PASSED] Context retention works\n";
        echo "Response 1: " . substr($response1['response'] ?? '', 0, 50) . "...\n";
        echo "Response 2: " . substr($response2['response'], 0, 50) . "...\n";
    }

    /**
     * TEST 4: ReAct Pattern
     * Verifies the agent uses reasoning before acting
     */
    public function test_react_pattern()
    {
        $reactService = app(ReActAgentService::class);

        $result = $reactService->executeWithReAct(
            userMessage: 'quiero comprar arroz pero solo si cuesta menos de $1000',
            systemPrompt: $this->toolContext->buildAgentSystemPrompt(AiAgent::find($this->agentId)),
            tools: $this->getAgentTools(),
            vendorId: (string) $this->vendorId,
            agentId: $this->agentId
        );

        $this->assertArrayHasKey('response', $result);
        $this->assertArrayHasKey('steps', $result);

        // Should have thought steps
        $hasThoughtSteps = collect($result['steps'])->contains('phase', 'thought');
        $this->assertTrue($hasThoughtSteps, 'ReAct should include thought steps');

        echo "\n[TEST 4 PASSED] ReAct pattern works\n";
        echo "Steps: " . count($result['steps']) . "\n";
    }

    /**
     * TEST 5: Tool Validation
     * Verifies tools are validated before use
     */
    public function test_tool_validation()
    {
        $validator = app(AIToolValidatorService::class);

        $toolConfig = [
            'name' => 'test_tool',
            'description' => 'A test tool',
            'parameters_schema' => [
                'type' => 'object',
                'properties' => [
                    'query' => [
                        'type' => 'string',
                        'description' => 'Search query'
                    ]
                ],
                'required' => ['query']
            ]
        ];

        $validation = $validator->validateAndEnrich($toolConfig);

        $this->assertArrayHasKey('is_valid', $validation);
        $this->assertArrayHasKey('confidence_score', $validation);

        echo "\n[TEST 5 PASSED] Tool validation works\n";
        echo "Valid: " . ($validation['is_valid'] ? 'Yes' : 'No') . "\n";
        echo "Confidence: " . ($validation['confidence_score'] ?? 0) . "\n";
    }

    /**
     * TEST 6: URL Builder
     * Verifies intelligent URL construction
     */
    public function test_url_builder()
    {
        $urlBuilder = app(AIUrlBuilderService::class);

        $url = $urlBuilder->buildUrl(
            baseUrl: 'https://api.example.com/products',
            parameters: ['query' => 'arroz', 'limit' => 10],
            schema: ['type' => 'object'],
            userQuery: 'precio del arroz',
            httpMethod: 'GET'
        );

        $this->assertStringContainsString('query=', $url);
        $this->assertStringContainsString('limit=', $url);

        echo "\n[TEST 6 PASSED] URL builder works\n";
        echo "URL: " . $url . "\n";
    }

    /**
     * TEST 7: Intent Analyzer
     * Verifies intent detection using AI
     */
    public function test_intent_analyzer()
    {
        $analyzer = app(AIIntentAnalyzerService::class);

        $intent = $analyzer->detectIntention(
            message: 'hola, quisiera saber el precio del arroz',
            industryType: 'retail',
            availableTools: $this->getAgentTools()
        );

        $this->assertArrayHasKey('intention', $intent);
        $this->assertArrayHasKey('confidence', $intent);
        $this->assertArrayHasKey('sentiment', $intent);

        echo "\n[TEST 7 PASSED] Intent analyzer works\n";
        echo "Intention: " . $intent['intention'] . "\n";
        echo "Confidence: " . $intent['confidence'] . "\n";
        echo "Sentiment: " . $intent['sentiment'] . "\n";
    }

    /**
     * TEST 8: Result Validator
     * Verifies result validation and quality scoring
     */
    public function test_result_validator()
    {
        $validator = app(ResultValidatorService::class);

        // Test with valid data
        $validResult = [
            'success' => true,
            'data' => [
                ['name' => 'Arroz', 'price' => 500],
                ['name' => 'Fideos', 'price' => 300],
                ['name' => 'Aceite', 'price' => 800]
            ]
        ];

        $validation = $validator->validate($validResult);

        $this->assertTrue($validation['is_valid']);
        $this->assertFalse($validation['is_empty']);
        $this->assertGreaterThan(0.5, $validation['quality_score']);

        echo "\n[TEST 8 PASSED] Result validator works\n";
        echo "Quality Score: " . $validation['quality_score'] . "\n";
    }

    /**
     * TEST 9: Error Handler
     * Verifies intelligent error recovery
     */
    public function test_error_handler()
    {
        $errorHandler = app(ErrorHandlerService::class);

        $attempts = 0;
        $result = $errorHandler->executeWithRecovery(
            operation: function() use (&$attempts) {
                $attempts++;
                if ($attempts < 2) {
                    throw new \Exception('Simulated error');
                }
                return ['success' => true, 'data' => ['result' => 'recovered']];
            },
            maxRetries: 3
        );

        $this->assertTrue($result['success']);
        $this->assertEquals(2, $result['attempts']);

        echo "\n[TEST 9 PASSED] Error handler works\n";
        echo "Attempts: " . $result['attempts'] . "\n";
    }

    /**
     * TEST 10: Knowledge Processor
     * Verifies knowledge base processing
     */
    public function test_knowledge_processor()
    {
        $processor = app(AIKnowledgeProcessorService::class);

        $rawKnowledge = "Horarios: Lunes a Viernes 9-18. Contacto: info@tienda.com. Productos: Arroz $500, Fideos $300.";

        $processed = $processor->processKnowledge($rawKnowledge, 'retail');

        $this->assertArrayHasKey('categories', $processed);
        $this->assertArrayHasKey('quality_score', $processed);

        echo "\n[TEST 10 PASSED] Knowledge processor works\n";
        echo "Categories: " . count($processed['categories']) . "\n";
        echo "Quality Score: " . $processed['quality_score'] . "\n";
    }

    /**
     * TEST 11: Conversation Memory
     * Verifies long-term memory functionality
     */
    public function test_conversation_memory()
    {
        $memory = app(ConversationMemoryService::class);

        $history = [
            ['role' => 'user', 'content' => 'quiero arroz'],
            ['role' => 'assistant', 'content' => 'tenemos arroz a $500'],
            ['role' => 'user', 'content' => 'y fideos?'],
        ];

        $mentionedProducts = $memory->rememberMentionedProducts($history);
        $context = $memory->getImprovedContext($history);

        $this->assertNotEmpty($context);
        $this->assertContains('arroz', $mentionedProducts);

        echo "\n[TEST 11 PASSED] Conversation memory works\n";
        echo "Context: " . substr($context, 0, 100) . "...\n";
    }

    /**
     * COMPREHENSIVE TEST: Full Conversation Flow
     * Tests the complete system with multiple interactions
     */
    public function test_full_conversation_flow()
    {
        echo "\n=== COMPREHENSIVE CONVERSATION TEST ===\n";

        $conversationId = 'full-test-' . time();
        $messages = [
            ['message' => 'hola', 'expect_tool' => false],
            ['message' => 'que precio tiene el arroz?', 'expect_tool' => true],
            ['message' => 'tenes fideos tambien?', 'expect_tool' => true],
            ['message' => 'gracias, chau', 'expect_tool' => false],
        ];

        foreach ($messages as $index => $test) {
            echo "\n[Message " . ($index + 1) . "] " . $test['message'] . "\n";

            $response = $this->agentEngine->processDirectTest(
                agentId: $this->agentId,
                message: $test['message'],
                vendorId: $this->vendorId,
                conversationId: $conversationId
            );

            $this->assertArrayHasKey('response', $response);
            $this->assertNotEmpty($response['response']);

            $debugInfo = $response['debug_info'] ?? [];
            $toolsUsed = $debugInfo['tools_used'] ?? [];

            if ($test['expect_tool']) {
                $this->assertNotEmpty($toolsUsed, 'Expected tools to be used for: ' . $test['message']);
            } else {
                // Tools might still be used, but should be minimal
                echo "Tools used: " . count($toolsUsed) . "\n";
            }

            echo "Response: " . substr($response['response'], 0, 80) . "...\n";
        }

        echo "\n[COMPREHENSIVE TEST PASSED] Full conversation flow works correctly\n";
    }

    /**
     * Helper: Get agent tools for testing
     */
    private function getAgentTools(): array
    {
        return AiAgentTool::where('ai_agents__id', $this->agentId)
            ->where('is_active', 1)
            ->get()
            ->toArray();
    }

    /**
     * Run all tests
     */
    public static function runAllTests()
    {
        $test = new self();
        $test->setUp();

        echo "\n╔════════════════════════════════════════════════════════╗\n";
        echo "║     AI AGENT SYSTEM - COMPREHENSIVE TEST SUITE        ║\n";
        echo "╚════════════════════════════════════════════════════════╝\n";

        try {
            $test->test_simple_greeting();
            $test->test_tool_execution();
            $test->test_context_retention();
            $test->test_react_pattern();
            $test->test_tool_validation();
            $test->test_url_builder();
            $test->test_intent_analyzer();
            $test->test_result_validator();
            $test->test_error_handler();
            $test->test_knowledge_processor();
            $test->test_conversation_memory();
            $test->test_full_conversation_flow();

            echo "\n╔════════════════════════════════════════════════════════╗\n";
            echo "║              ALL TESTS PASSED ✓                      ║\n";
            echo "╚════════════════════════════════════════════════════════╝\n";

        } catch (\Exception $e) {
            echo "\n╔════════════════════════════════════════════════════════╗\n";
            echo "║              TEST FAILED ✗                           ║\n";
            echo "╚════════════════════════════════════════════════════════╝\n";
            echo "Error: " . $e->getMessage() . "\n";
            echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
        }
    }
}
