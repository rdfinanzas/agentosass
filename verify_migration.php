<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Verificando columna bot_flows__id en tabla ai_agents...\n";

try {
    $columns = DB::select("SHOW COLUMNS FROM ai_agents WHERE Field = 'bot_flows__id'");
    
    if (count($columns) > 0) {
        echo "✅ Columna bot_flows__id existe:\n";
        print_r($columns[0]);
    } else {
        echo "❌ Columna bot_flows__id NO existe\n";
    }
    
    echo "\nTodas las columnas de ai_agents:\n";
    $allColumns = DB::select("SHOW COLUMNS FROM ai_agents");
    foreach ($allColumns as $col) {
        echo "  - {$col->Field}: {$col->Type}\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
