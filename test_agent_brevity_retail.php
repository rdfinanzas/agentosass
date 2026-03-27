<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\AgentEngineService;
use App\Models\AiAgent;

echo "=====================================\n";
echo "TEST DE BREVEDAD - RETAIL AGENT\n";
echo "=====================================\n\n";

$agent = \App\Models\AiAgent::find(23);

if (!$agent) {
    echo "ERROR: Agente no encontrado.\n";
    exit(1);
}

echo "Agente ID: {$agent->id}\n";
echo "Agente Name: {$agent->name}\n";
echo "Industry Type: {$agent->industry_type}\n";
echo "Vendor ID: {$agent->vendors__id}\n\n";

$agentEngine = app(AgentEngineService::class);

// Retail test cases
$testCases = [
    // Greetings
    ['query' => 'Hola', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo simple'],
    ['query' => 'Buenos días', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo con buenos días'],
    ['query' => 'Buenas tardes, ¿cómo estás?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo con pregunta de estado'],

    // Product availability
    ['query' => '¿Tenés arroz?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de disponibilidad de arroz'],
    ['query' => '¿Hay fideos?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de disponibilidad de fideos'],
    ['query' => '¿Qué stock tienen de aceite?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de stock'],

    // Price questions
    ['query' => '¿Cuánto cuesta el pan?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de precio'],
    ['query' => 'Precio de la leche', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de precio corta'],

    // Delivery/shipping
    ['query' => '¿Hacen envíos?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre envíos'],
    ['query' => '¿Cuánto cuesta el envío?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre costo de envío'],

    // Payment methods
    ['query' => '¿Qué medios de pago aceptan?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre medios de pago'],

    // Catalog
    ['query' => '¿Qué productos tienen?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de catálogo general'],

    // Multiple questions
    ['query' => '¿Tenés arroz y cuánto cuesta?', 'expected_max_sentences' => 3, 'expected_tool_use' => true, 'description' => 'Consulta múltiple'],
];

$results = [];
$totalTests = count($testCases);
$passedTests = 0;
$failedTests = 0;

foreach ($testCases as $index => $testCase) {
    $query = $testCase['query'];
    $expectedMaxSentences = $testCase['expected_max_sentences'];
    $expectedToolUse = $testCase['expected_tool_use'];
    $description = $testCase['description'];

    echo "Test " . ($index + 1) . "/{$totalTests}: {$description}\n";
    echo "Query: \"{$query}\"\n";
    echo "Esperado: Máx {$expectedMaxSentences} oraciones, Tool=" . ($expectedToolUse ? 'Sí' : 'No') . "\n";

    try {
        $startTime = microtime(true);
        $result = $agentEngine->processDirectTest(
            vendorId: $agent->vendors__id,
            userMessage: $query,
            conversationHistory: []
        );
        $responseTime = (microtime(true) - $startTime) * 1000;

        if (!$result['success']) {
            echo "❌ ERROR: {$result['error']}\n\n";
            $results[] = ['test' => $description, 'query' => $query, 'status' => 'ERROR', 'error' => $result['error']];
            $failedTests++;
            continue;
        }

        $response = $result['response'];
        $usedTools = !empty($result['tool_calls']);
        $toolNames = !empty($result['tool_calls']) ? array_map(fn($t) => $t->name ?? $t, $result['tool_calls']) : [];
        $tokensUsed = $result['tokens_used'] ?? 0;

        $sentences = preg_split('/[.!?]+/', $response, -1, PREG_SPLIT_NO_EMPTY);
        $sentences = array_filter($sentences, fn($s) => trim($s) !== '');
        $sentenceCount = count($sentences);

        $brevityPass = $sentenceCount <= $expectedMaxSentences;
        $toolPass = ($expectedToolUse && $usedTools) || (!$expectedToolUse && !$usedTools);

        $status = ($brevityPass && $toolPass) ? 'PASS' : 'FAIL';
        if ($status === 'PASS') $passedTests++; else $failedTests++;

        echo "Response: \"{$response}\"\n";
        echo "Stats: {$sentenceCount} oraciones, " . ($usedTools ? 'Sí' : 'No') . " herramientas, {$tokensUsed} tokens, " . round($responseTime) . "ms\n";

        if ($usedTools) echo "Tools: " . implode(', ', $toolNames) . "\n";
        if (!$brevityPass) echo "❌ FAIL: {$sentenceCount} > {$expectedMaxSentences} oraciones\n";
        if (!$toolPass) echo "❌ FAIL: Tools incorrecto (esperado=" . ($expectedToolUse ? 'Sí' : 'No') . ")\n";
        if ($status === 'PASS') echo "✅ PASS\n";

        $results[] = [
            'test' => $description,
            'query' => $query,
            'response' => $response,
            'sentence_count' => $sentenceCount,
            'expected_max' => $expectedMaxSentences,
            'used_tools' => $usedTools,
            'expected_tools' => $expectedToolUse,
            'tool_names' => $toolNames,
            'tokens_used' => $tokensUsed,
            'response_time_ms' => round($responseTime),
            'status' => $status,
        ];

    } catch (\Exception $e) {
        echo "❌ EXCEPTION: {$e->getMessage()}\n";
        $results[] = ['test' => $description, 'query' => $query, 'status' => 'EXCEPTION', 'error' => $e->getMessage()];
        $failedTests++;
    }

    echo "\n";
}

echo "=====================================\n";
echo "RESUMEN\n";
echo "=====================================\n";
echo "Total: {$totalTests}, Passed: {$passedTests}, Failed: {$failedTests}\n";
echo "Success Rate: " . round(($passedTests / $totalTests) * 100, 1) . "%\n\n";

$failedCases = array_filter($results, fn($r) => ($r['status'] ?? '') !== 'PASS');
if (!empty($failedCases)) {
    echo "TESTS FALLIDOS:\n\n";
    foreach ($failedCases as $failed) {
        echo "❌ {$failed['test']}\n";
        echo "   Query: \"{$failed['query']}\"\n";
        if (isset($failed['response'])) {
            echo "   Response: \"{$failed['response']}\"\n";
            echo "   Oraciones: {$failed['sentence_count']} (máx: {$failed['expected_max']})\n";
            echo "   Tools: " . ($failed['used_tools'] ? 'Sí' : 'No') . " (esperado: " . ($failed['expected_tools'] ? 'Sí' : 'No') . ")\n";
        }
        echo "\n";
    }
}
