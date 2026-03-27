<?php

/**
 * TEST DE BREVEDAD DEL AGENTE IA - INDUSTRY-SPECIFIC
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

// Test cases according to industry
$testCasesByIndustry = [
    'retail' => [
        // Greetings
        ['query' => 'Hola', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo simple'],
        ['query' => 'Buenos días', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo con buenos días'],
        // Product availability
        ['query' => '¿Tenés arroz?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de disponibilidad de arroz'],
        ['query' => '¿Hay fideos?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de disponibilidad de fideos'],
        // Price questions
        ['query' => '¿Cuánto cuesta el pan?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de precio'],
        // Delivery/shipping
        ['query' => '¿Hacen envíos?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre envíos'],
        ['query' => '¿Cuánto cuesta el envío?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre costo de envío'],
        // Payment methods
        ['query' => '¿Qué medios de pago aceptan?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre medios de pago'],
        // Catalog
        ['query' => '¿Qué productos tienen?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de catálogo general'],
    ],
    'clinic' => [
        // Greetings
        ['query' => 'Hola', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo simple'],
        ['query' => 'Buenos días', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo con buenos días'],
        ['query' => 'Buenas tardes, ¿cómo estás?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo con pregunta de estado'],
        // Appointments (would use tools if configured)
        ['query' => '¿Necesito turno?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre necesidad de turno'],
        ['query' => '¿Qué especialidades tienen?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre especialidades'],
        ['query' => '¿Atienden hoy?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre horarios hoy'],
        ['query' => '¿Cuál es el horario de atención?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre horarios'],
        ['query' => '¿Hacen envíos de medicamentos?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre envíos'],
        ['query' => '¿Aceptan emergency?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre emergencias'],
        ['query' => '¿Cuánto cuesta la consulta?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre precio de consulta'],
        ['query' => '¿Qué obras sociales aceptan?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre obras sociales'],
    ],
    'pharmacy' => [
        // Greetings
        ['query' => 'Hola', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo simple'],
        ['query' => 'Buenos días', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Saludo con buenos días'],
        // Product availability
        ['query' => '¿Tenés ibuprofeno?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de disponibilidad de medicamento'],
        ['query' => '¿Hay paracetamol?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de disponibilidad de analgésico'],
        // Price questions
        ['query' => '¿Cuánto cuesta el ibuprofeno?', 'expected_max_sentences' => 2, 'expected_tool_use' => true, 'description' => 'Consulta de precio de medicamento'],
        // Delivery/shipping
        ['query' => '¿Hacen envíos a domicilio?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre envíos'],
        ['query' => '¿Cuánto cuesta el envío?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre costo de envío'],
        // Payment methods
        ['query' => '¿Qué medios de pago aceptan?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre medios de pago'],
        // Services
        ['query' => '¿Hacen recetas?', 'expected_max_sentences' => 2, 'expected_tool_use' => false, 'description' => 'Consulta sobre recetas'],
    ],
];

// Get test cases for this agent's industry
$industryType = $agent->industry_type ?? 'retail';
$testCases = $testCasesByIndustry[$industryType] ?? $testCasesByIndustry['retail'];

echo "Industry: {$industryType}\n";
echo "Test cases: " . count($testCases) . "\n\n";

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
        $sentences = preg_split('/[.!?]+/', $response, -1, PREG_SPLIT_NO_EMPTY);
        $sentences = array_filter($sentences, fn($s) => trim($s) !== '');
        $sentenceCount = count($sentences);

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
    echo "1. Las respuestas son demasiado largas:\n";
    foreach ($lengthFailures as $failure) {
        echo "   - \"{$failure['query']}\" → {$failure['sentence_count']} oraciones (máx: {$failure['expected_max']})\n";
        echo "     Response: \"{$failure['response']}\"\n";
    }
    echo "\n   Soluciones sugeridas:\n";
    echo "   - Reforzar el prompt de formato para insistir en 1-2 oraciones\n";
    echo "   - Agregar ejemplos negativos de respuestas largas\n";
    echo "   - Considerar reducir temperature para respuestas más directas\n\n";
}

$toolFailures = array_filter($results, fn($r) => isset($r['used_tools']) && $r['used_tools'] != $r['expected_tools']);
if (!empty($toolFailures)) {
    echo "2. El uso de herramientas no es el esperado:\n";
    foreach ($toolFailures as $failure) {
        if (!$failure['used_tools'] && $failure['expected_tools']) {
            echo "   - \"{$failure['query']}\" debió usar herramientas pero no lo hizo\n";
            echo "     Response: \"{$failure['response']}\"\n";
            echo "     → Revisar si la descripción de la herramienta es clara\n";
            echo "     → Verificar que la herramienta esté activa\n";
            echo "     → Revisar el prompt de instrucciones de uso\n";
        }
        if ($failure['used_tools'] && !$failure['expected_tools']) {
            echo "   - \"{$failure['query']}\" usó herramientas innecesariamente\n";
            echo "     → Revisar el prompt para evitar llamadas excesivas\n";
        }
    }
    echo "\n";
}

if (empty($lengthFailures) && empty($toolFailures)) {
    echo "✅ El agente cumple con los requisitos de brevedad y uso de herramientas.\n\n";
}

echo "\nTest completado.\n";
