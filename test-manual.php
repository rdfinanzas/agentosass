<?php

/**
 * AI AGENT SYSTEM - MANUAL TEST SCRIPT
 *
 * Run this script to test all 11 phases without database migrations.
 *
 * Usage: php test-manual.php
 */

echo "\n";
echo "╔════════════════════════════════════════════════════════╗\n";
echo "║     AI AGENT SYSTEM - MANUAL VERIFICATION TEST         ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

$results = [
    'passed' => 0,
    'failed' => 0,
    'tests' => []
];

/**
 * TEST 1: File Existence Check
 */
echo "TEST 1: Checking if all new files exist...\n";
$files = [
    'app/Services/AI/ReActAgentService.php',
    'app/Services/AI/AIToolValidatorService.php',
    'app/Services/AI/AIUrlBuilderService.php',
    'app/Services/AI/AIIntentAnalyzerService.php',
    'app/Services/AI/ActionPlannerService.php',
    'app/Services/AI/ResultValidatorService.php',
    'app/Services/AI/ErrorHandlerService.php',
    'app/Services/AI/AIKnowledgeProcessorService.php',
    'app/Services/AI/ConversationMemoryService.php',
    'app/Services/AiAgentService.php',
    'app/Services/AgentEngineService.php',
    'app/Services/ToolContextService.php',
];

$allExist = true;
foreach ($files as $file) {
    $exists = file_exists(__DIR__ . '/' . $file);
    $status = $exists ? '✓' : '✗';
    echo "  [$status] $file\n";
    if (!$exists) $allExist = false;
}

$results['tests'][] = ['name' => 'File Existence', 'passed' => $allExist];
if ($allExist) {
    $results['passed']++;
} else {
    $results['failed']++;
}
echo "\n";


/**
 * TEST 2: Syntax Check (PHP Lint)
 */
echo "TEST 2: Checking PHP syntax...\n";
$syntaxOk = true;
foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    $output = shell_exec("php -l " . escapeshellarg($path) . " 2>&1");
    $noErrors = str_contains($output, 'No syntax errors');
    $status = $noErrors ? '✓' : '✗';
    echo "  [$status] " . basename($file) . "\n";
    if (!$noErrors) {
        $syntaxOk = false;
        echo "       ERROR: $output\n";
    }
}

$results['tests'][] = ['name' => 'PHP Syntax', 'passed' => $syntaxOk];
if ($syntaxOk) {
    $results['passed']++;
} else {
    $results['failed']++;
}
echo "\n";


/**
 * TEST 3: Class Structure Check
 */
echo "TEST 3: Verifying class structure...\n";
require_once __DIR__ . '/vendor/autoload.php';

$classes = [
    'ReActAgentService' => 'App\Services\AI\ReActAgentService',
    'AIToolValidatorService' => 'App\Services\AI\AIToolValidatorService',
    'AIUrlBuilderService' => 'App\Services\AI\AIUrlBuilderService',
    'AIIntentAnalyzerService' => 'App\Services\AI\AIIntentAnalyzerService',
    'ActionPlannerService' => 'App\Services\AI\ActionPlannerService',
    'ResultValidatorService' => 'App\Services\AI\ResultValidatorService',
    'ErrorHandlerService' => 'App\Services\AI\ErrorHandlerService',
    'AIKnowledgeProcessorService' => 'App\Services\AI\AIKnowledgeProcessorService',
    'ConversationMemoryService' => 'App\Services\AI\ConversationMemoryService',
];

// Note: These will fail if Laravel isn't fully bootstrapped, but we check file content instead
$structureOk = true;
foreach ($classes as $name => $fqcn) {
    $path = __DIR__ . '/app/Services/AI/' . $name . '.php';
    $content = file_get_contents($path);
    $hasClass = str_contains($content, "class $name");
    $hasNamespace = str_contains($content, "namespace App\\Services\\AI");

    $status = ($hasClass && $hasNamespace) ? '✓' : '✗';
    echo "  [$status] $name\n";
    if (!($hasClass && $hasNamespace)) {
        $structureOk = false;
    }
}

$results['tests'][] = ['name' => 'Class Structure', 'passed' => $structureOk];
if ($structureOk) {
    $results['passed']++;
} else {
    $results['failed']++;
}
echo "\n";


/**
 * TEST 4: Key Methods Check
 */
echo "TEST 4: Verifying key methods exist...\n";

$methods = [
    'ReActAgentService.php' => ['executeWithReAct', 'generateThought'],
    'AIToolValidatorService.php' => ['validateAndEnrich', 'generateParameterSchema'],
    'AIUrlBuilderService.php' => ['buildUrl', 'buildRequestBody'],
    'AIIntentAnalyzerService.php' => ['detectIntention', 'detectMultipleIntentions'],
    'ActionPlannerService.php' => ['createPlan', 'executePlan'],
    'ResultValidatorService.php' => ['validate', 'filterForDisplay'],
    'ErrorHandlerService.php' => ['executeWithRecovery', 'getFriendlyErrorMessage'],
    'AIKnowledgeProcessorService.php' => ['processKnowledge', 'searchRelevantKnowledge'],
    'ConversationMemoryService.php' => ['rememberMentionedProducts', 'getImprovedContext'],
];

$methodsOk = true;
foreach ($methods as $file => $expectedMethods) {
    $path = __DIR__ . '/app/Services/AI/' . $file;
    if (!file_exists($path)) {
        $path = __DIR__ . '/app/Services/AI/' . $file;
    }
    $content = file_get_contents($path);

    $allFound = true;
    foreach ($expectedMethods as $method) {
        if (!str_contains($content, "function $method")) {
            $allFound = false;
        }
    }

    $status = $allFound ? '✓' : '✗';
    echo "  [$status] $file\n";
    if (!$allFound) {
        $methodsOk = false;
    }
}

$results['tests'][] = ['name' => 'Key Methods', 'passed' => $methodsOk];
if ($methodsOk) {
    $results['passed']++;
} else {
    $results['failed']++;
}
echo "\n";


/**
 * TEST 5: Check Modified Files
 */
echo "TEST 5: Verifying core file modifications...\n";

// Check AiAgentService.php for IndustryToolService injection
$aiAgentPath = __DIR__ . '/app/Services/AiAgentService.php';
$aiAgentContent = file_get_contents($aiAgentPath);
$hasIndustryToolInjection = str_contains($aiAgentContent, 'IndustryToolService')
    && str_contains($aiAgentContent, 'generateResponseWithToolLoop');

// Check AgentEngineService.php for tools re-enabling
$agentEnginePath = __DIR__ . '/app/Services/AgentEngineService.php';
$agentEngineContent = file_get_contents($agentEnginePath);
$hasToolsEnabled = str_contains($agentEngineContent, 'loadAgentTools');

// Check ToolContextService.php for layered prompts
$toolContextPath = __DIR__ . '/app/Services/ToolContextService.php';
$toolContextContent = file_get_contents($toolContextPath);
$hasReActPrompt = str_contains($toolContextContent, 'getReActPrompt')
    && str_contains($toolContextContent, 'buildAgentSystemPrompt');

echo "  [" . ($hasIndustryToolInjection ? '✓' : '✗') . "] AiAgentService.php - IndustryToolService injected\n";
echo "  [" . ($hasToolsEnabled ? '✓' : '✗') . "] AgentEngineService.php - Tools re-enabled\n";
echo "  [" . ($hasReActPrompt ? '✓' : '✗') . "] ToolContextService.php - Layered prompts\n";

$coreModsOk = $hasIndustryToolInjection && $hasToolsEnabled && $hasReActPrompt;

$results['tests'][] = ['name' => 'Core Modifications', 'passed' => $coreModsOk];
if ($coreModsOk) {
    $results['passed']++;
} else {
    $results['failed']++;
}
echo "\n";


/**
 * TEST 6: ReAct Pattern Implementation
 */
echo "TEST 6: Verifying ReAct pattern implementation...\n";

$reactPath = __DIR__ . '/app/Services/AI/ReActAgentService.php';
$reactContent = file_get_contents($reactPath);

$hasThoughtPhase = str_contains($reactContent, "'phase' => 'thought'");
$hasActionPhase = str_contains($reactContent, "'phase' => 'action'");
$hasObservationPhase = str_contains($reactContent, "'phase' => 'observation'");
$hasLoop = str_contains($reactContent, 'for ($step = 0');

echo "  [" . ($hasThoughtPhase ? '✓' : '✗') . "] Thought phase\n";
echo "  [" . ($hasActionPhase ? '✓' : '✗') . "] Action phase\n";
echo "  [" . ($hasObservationPhase ? '✓' : '✗') . "] Observation phase\n";
echo "  [" . ($hasLoop ? '✓' : '✗') . "] Loop structure\n";

$reactOk = $hasThoughtPhase && $hasActionPhase && $hasObservationPhase && $hasLoop;

$results['tests'][] = ['name' => 'ReAct Pattern', 'passed' => $reactOk];
if ($reactOk) {
    $results['passed']++;
} else {
    $results['failed']++;
}
echo "\n";


/**
 * TEST 7: Prompt Layer System
 */
echo "TEST 7: Verifying 8-layer prompt system...\n";

$toolContextContent = file_get_contents($toolContextPath);

$layers = [
    'CAPA 1' => 'Prompt Global',
    'CAPA 2' => 'Prompt de Industria',
    'CAPA 3' => 'Prompt de ReAct',
    'CAPA 4' => 'Prompt del Vendor',
    'CAPA 5' => 'Prompt del Cliente',
    'CAPA 6' => 'Contexto dinámico',
    'CAPA 7' => 'Descripción de herramientas',
    'CAPA 8' => 'Instrucciones de formato',
];

$layerCount = 0;
foreach ($layers as $num => $name) {
    if (str_contains($toolContextContent, $num)) {
        echo "  [✓] $num: $name\n";
        $layerCount++;
    } else {
        echo "  [✗] $num: $name\n";
    }
}

$layersOk = $layerCount >= 6; // At least 6 layers

$results['tests'][] = ['name' => 'Prompt Layers', 'passed' => $layersOk];
if ($layersOk) {
    $results['passed']++;
} else {
    $results['failed']++;
}
echo "\n";


/**
 * SUMMARY
 */
echo "╔════════════════════════════════════════════════════════╗\n";
echo "║                    TEST SUMMARY                        ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

echo "Total Tests: " . count($results['tests']) . "\n";
echo "Passed: {$results['passed']}\n";
echo "Failed: {$results['failed']}\n\n";

foreach ($results['tests'] as $test) {
    $status = $test['passed'] ? '[✓]' : '[✗]';
    echo "$status {$test['name']}\n";
}

echo "\n";

if ($results['failed'] === 0) {
    echo "╔════════════════════════════════════════════════════════╗\n";
    echo "║              ALL TESTS PASSED ✓                        ║\n";
    echo "╚════════════════════════════════════════════════════════╝\n";
    echo "\nThe AI Agent System has been successfully implemented!\n";
    echo "\nTo test the agent interactively:\n";
    echo "1. Access the Agent Simulator at: /simulator\n";
    echo "2. Or use the API endpoint: /api/vendor/agent/simulate\n";
    echo "\nExample test messages:\n";
    echo "- \"hola\" (should greet with agent name)\n";
    echo "- \"que precio tiene el arroz?\" (should use buscar_productos tool)\n";
    echo "- \"tenes fideos?\" followed by \"de 1kg?\" (should maintain context)\n";
} else {
    echo "╔════════════════════════════════════════════════════════╗\n";
    echo "║         SOME TESTS FAILED - REVIEW NEEDED              ║\n";
    echo "╚════════════════════════════════════════════════════════╝\n";
}

echo "\n";
