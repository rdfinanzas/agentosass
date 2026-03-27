<?php

/**
 * TEST DE BREVEDAD DEL AGENTE IA
 *
 * Este script prueba las respuestas del agente para verificar que cumple con:
 * 1. Ser breve (1-2 oraciones máximo)
 * 2. Responder solo lo preguntado
 * 3. Usar herramientas cuando es apropiado
 * 4. Ser amable pero conciso
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\AgentEngineService;
use App\Models\AiAgent;

echo "=====================================\n";
echo "TEST DE BREVEDAD DEL AGENTE IA\n";
echo "=====================================\n\n";

// Obtener el agente activo directamente
$agent = AiAgent::where('is_active', 1)->first();

if (!$agent) {
    echo "ERROR: No hay agente activo.\n";
    exit(1);
}

echo "Agente ID: {$agent->id}\n";
echo "Agente Name: {$agent->name}\n";
echo "Industry Type: {$agent->industry_type}\n";
echo "Vendor ID: {$agent->vendors__id}\n\n";

// Crear instancia del servicio
$agentEngine = app(AgentEngineService::class);

// Test cases con respuestas esperadas
$testCases = [
    // Greetings
    [
        'query' => 'Hola',
        'expected_max_sentences' => 2,
        'expected_tool_use' => false,
        'description' => 'Saludo simple'
    ],
    [
        'query' => 'Buenos días',
        'expected_max_sentences' => 2,
        'expected_tool_use' => false,
        'description' => 'Saludo con buenos días'
    ],
    [
        'query' => 'Buenas tardes, ¿cómo estás?',
        'expected_max_sentences' => 2,
        'expected_tool_use' => false,
        'description' => 'Saludo con pregunta de estado'
    ],

    // Product availability
    [
        'query' => '¿Tenés arroz?',
        'expected_max_sentences' => 2,
        'expected_tool_use' => true,
        'description' => 'Consulta de disponibilidad de arroz'
    ],
    [
        'query' => '¿Hay fideos?',
        'expected_max_sentences' => 2,
        'expected_tool_use' => true,
        'description' => 'Consulta de disponibilidad de fideos'
    ],

    // Stock questions
    [
        'query' => '¿Qué stock tienen de aceite?',
        'expected_max_sentences' => 2,
        'expected_tool_use' => true,
        'description' => 'Consulta de stock'
    ],

    // Price questions
    [
        'query' => '¿Cuánto cuesta el pan?',
        'expected_max_sentences' => 2,
        'expected_tool_use' => true,
        'description' => 'Consulta de precio'
    ],
    [
        'query' => 'Precio de la leche',
        'expected_max_sentences' => 2,
        'expected_tool_use' => true,
        'description' => 'Consulta de precio corta'
    ],

    // Delivery/shipping
    [
        'query' => '¿Hacen envíos?',
        'expected_max_sentences' => 2,
        'expected_tool_use' => false,
        'description' => 'Consulta sobre envíos'
    ],
    [
        'query' => '¿Cuánto cuesta el envío?',
        'expected_max_sentences' => 2,
        'expected_tool_use' => false,
        'description' => 'Consulta sobre costo de envío'
    ],

    // Payment methods
    [
        'query' => '¿Qué medios de pago aceptan?',
        'expected_max_sentences' => 2,
        'expected_tool_use' => false,
        'description' => 'Consulta sobre medios de pago'
    ],

    // Catalog
    [
        'query' => '¿Qué productos tienen?',
        'expected_max_sentences' => 2,
        'expected_tool_use' => true,
        'description' => 'Consulta de catálogo general'
    ],

    // Multiple questions
    [
        'query' => '¿Tenés arroz y cuánto cuesta?',
        'expected_max_sentences' => 3,
        'expected_tool_use' => true,
        'description' => 'Consulta múltiple (disponibilidad + precio)'
    ],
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
        // Ejecutar test
        $startTime = microtime(true);
        $result = $agentEngine->processDirectTest(
            vendorId: $agent->vendors__id,
            userMessage: $query,
            conversationHistory: []
        );
        $responseTime = (microtime(true) - $startTime) * 1000;

        if (!$result['success']) {
            echo "❌ ERROR: {$result['error']}\n\n";
            $results[] = [
                'test' => $description,
                'query' => $query,
                'status' => 'ERROR',
                'error' => $result['error']
            ];
            $failedTests++;
            continue;
        }

        $response = $result['response'];
        $usedTools = !empty($result['tool_calls']);
        $toolNames = !empty($result['tool_calls']) ? array_map(fn($t) => $t->name ?? $t, $result['tool_calls']) : [];
        $tokensUsed = $result['tokens_used'] ?? 0;

        // Contar oraciones
        $sentenceCount = preg_split('/[.!?]+/', $response, -1, PREG_SPLIT_NO_EMPTY);
        $sentenceCount = count(array_filter($sentenceCount, fn($s) => trim($s) !== ''));

        // Evaluar resultados
        $brevityPass = $sentenceCount <= $expectedMaxSentences;
        $toolPass = ($expectedToolUse && $usedTools) || (!$expectedToolUse && !$usedTools);

        $status = ($brevityPass && $toolPass) ? 'PASS' : 'FAIL';
        if ($status === 'PASS') {
            $passedTests++;
        } else {
            $failedTests++;
        }

        echo "Response: \"{$response}\"\n";
        echo "Stats: {$sentenceCount} oraciones, " . ($usedTools ? 'Sí' : 'No') . " usó herramientas, {$tokensUsed} tokens, " . round($responseTime) . "ms\n";

        if ($usedTools) {
            echo "Tools: " . implode(', ', $toolNames) . "\n";
        }

        if (!$brevityPass) {
            echo "❌ FAIL: Demasiadas oraciones ({$sentenceCount} > {$expectedMaxSentences})\n";
        }
        if (!$toolPass) {
            echo "❌ FAIL: Uso de herramientas incorrecto (esperado=" . ($expectedToolUse ? 'Sí' : 'No') . ", actual=" . ($usedTools ? 'Sí' : 'No') . ")\n";
        }
        if ($status === 'PASS') {
            echo "✅ PASS\n";
        }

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
        echo "Stack: {$e->getTraceAsString()}\n";
        $results[] = [
            'test' => $description,
            'query' => $query,
            'status' => 'EXCEPTION',
            'error' => $e->getMessage()
        ];
        $failedTests++;
    }

    echo "\n";
}

// Resumen
echo "=====================================\n";
echo "RESUMEN DE RESULTADOS\n";
echo "=====================================\n";
echo "Total Tests: {$totalTests}\n";
echo "✅ Passed: {$passedTests}\n";
echo "❌ Failed: {$failedTests}\n";
echo "Success Rate: " . round(($passedTests / $totalTests) * 100, 1) . "%\n\n";

// Análisis detallado de fallos
$failedCases = array_filter($results, fn($r) => ($r['status'] ?? '') !== 'PASS');
if (!empty($failedCases)) {
    echo "TESTS FALLIDOS:\n\n";
    foreach ($failedCases as $failed) {
        echo "❌ {$failed['test']}\n";
        echo "   Query: \"{$failed['query']}\"\n";
        if (isset($failed['response'])) {
            echo "   Response: \"{$failed['response']}\"\n";
            echo "   Oraciones: {$failed['sentence_count']} (máx: {$failed['expected_max']})\n";
            echo "   Tools: " . ($failed['used_tools'] ? 'Sí (' . implode(', ', $failed['tool_names']) . ')' : 'No') . " (esperado: " . ($failed['expected_tools'] ? 'Sí' : 'No') . ")\n";
        } else {
            echo "   Error: {$failed['error']}\n";
        }
        echo "\n";
    }
}

// Recomendaciones
echo "RECOMENDACIONES:\n\n";

$lengthFailures = array_filter($results, fn($r) => isset($r['sentence_count']) && $r['sentence_count'] > $r['expected_max']);
if (!empty($lengthFailures)) {
    echo "1. Las respuestas son demasiado largas. Considerar:\n";
    echo "   - Reforzar el prompt de formato para insistir en 1-2 oraciones\n";
    echo "   - Agregar ejemplos negativos de respuestas largas\n";
    echo "   - Ajustar el parámetro de temperatura para respuestas más directas\n\n";
}

$toolFailures = array_filter($results, fn($r) => isset($r['used_tools']) && $r['used_tools'] != $r['expected_tools']);
if (!empty($toolFailures)) {
    echo "2. El uso de herramientas no es el esperado:\n";
    foreach ($toolFailures as $failure) {
        if (!$failure['used_tools'] && $failure['expected_tools']) {
            echo "   - \"{$failure['query']}\" debió usar herramientas pero no lo hizo\n";
            echo "     Revisar si la descripción de la herramienta es clara\n";
        }
        if ($failure['used_tools'] && !$failure['expected_tools']) {
            echo "   - \"{$failure['query']}\" usó herramientas innecesariamente\n";
            echo "     Revisar el prompt para evitar llamadas excesivas\n";
        }
    }
    echo "\n";
}

if (empty($lengthFailures) && empty($toolFailures)) {
    echo "✅ El agente cumple con los requisitos de brevedad y uso de herramientas.\n\n";
}

echo "\nTest completado.\n";
