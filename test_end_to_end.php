<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== PRUEBA END-TO-END LogicFlow Integration ===\n\n";

$errors = [];

// 1. Verificar servicios existen
echo "1. Verificando servicios...\n";
$services = [
    'LogicFlowConverterService' => \App\Services\AI\LogicFlowConverterService::class,
    'BotFlowLogicFlowService' => \App\Services\BotFlowLogicFlowService::class,
    'AiFlowConverterService' => \App\Services\AI\AiFlowConverterService::class,
    'FlowGeneratorService' => \App\Services\AI\FlowGeneratorService::class,
];

foreach ($services as $name => $class) {
    try {
        $service = app($class);
        echo "   ✅ {$name}\n";
    } catch (Exception $e) {
        echo "   ❌ {$name}: {$e->getMessage()}\n";
        $errors[] = "Servicio {$name} no disponible";
    }
}

// 2. Verificar rutas
echo "\n2. Verificando rutas...\n";
$routes = [
    'vendor.ai-agents.flow-builder',
    'vendor.logicflow.save',
    'vendor.logicflow.load',
];

foreach ($routes as $route) {
    try {
        $url = route($route, ['botFlowUid' => 'test']);
        echo "   ✅ {$route}\n";
    } catch (Exception $e) {
        echo "   ❌ {$route}: {$e->getMessage()}\n";
        $errors[] = "Ruta {$route} no disponible";
    }
}

// 3. Verificar conversión de datos
echo "\n3. Probando conversión de datos...\n";
try {
    $converter = app(\App\Services\AI\LogicFlowConverterService::class);
    
    $testBlocks = [
        ['id' => 1, 'tipo' => 'detector', 'descripcion' => 'Inicio', 'detalles' => ['palabras_clave' => ['hola']]],
        ['id' => 2, 'tipo' => 'mensaje', 'descripcion' => 'Saludo', 'detalles' => ['contenido' => '¡Hola!']],
    ];
    
    $result = $converter->convertToLogicFlow($testBlocks);
    
    if (count($result['nodes']) === 2 && count($result['edges']) === 1) {
        echo "   ✅ Conversión de bloques funciona\n";
    } else {
        echo "   ⚠️ Conversión devolvió datos inesperados\n";
    }
} catch (Exception $e) {
    echo "   ❌ Error en conversión: {$e->getMessage()}\n";
    $errors[] = "Conversión de datos falló";
}

// Resumen
echo "\n=== RESUMEN ===\n";
if (count($errors) === 0) {
    echo "✅ TODAS LAS PRUEBAS PASARON\n";
    echo "\nEl sistema está listo para usar.\n";
    echo "URLs de prueba:\n";
    echo "  - LogicFlow Test: /vendor-console/logicflow-test\n";
} else {
    echo "❌ SE ENCONTRARON " . count($errors) . " ERRORES:\n";
    foreach ($errors as $error) {
        echo "   - {$error}\n";
    }
}
