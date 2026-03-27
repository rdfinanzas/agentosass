<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== AGENTS WITH TOOLS CONFIGURED ===\n\n";

$agents = \App\Models\AiAgent::where('is_active', 1)->get();

foreach ($agents as $agent) {
    $tools = \App\Models\AiAgentTool::where('ai_agents__id', $agent->id)
        ->where('is_active', 1)
        ->get(['name', 'display_name']);

    echo "Agent: {$agent->name} (ID: {$agent->id})\n";
    echo "  Industry: {$agent->industry_type}\n";
    echo "  Vendor ID: {$agent->vendors__id}\n";
    echo "  Active Tools: " . $tools->count() . "\n";

    if ($tools->count() > 0) {
        foreach ($tools as $t) {
            echo "    - {$t->name} ({$t->display_name})\n";
        }
    }
    echo "\n";
}
