<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$agentId = 2;
$agent = \App\Models\AiAgent::find($agentId);

echo "Agent: {$agent->name}\n";
echo "Industry: {$agent->industry_type}\n";
echo "Vendor ID: {$agent->vendors__id}\n\n";

echo "Tools configured:\n";
$tools = \App\Models\AiAgentTool::where('ai_agents__id', $agentId)
    ->where('is_active', 1)
    ->get(['name', 'display_name', 'description', 'parameters_schema']);

if ($tools->isEmpty()) {
    echo "  NO ACTIVE TOOLS FOUND!\n";
} else {
    foreach ($tools as $t) {
        echo "  - {$t->name} ({$t->display_name})\n";
        echo "    Description: {$t->description}\n";
        echo "    Has parameters: " . (empty($t->parameters_schema) ? 'No' : 'Yes') . "\n\n";
    }
}

echo "\nSystem prompt length: " . strlen($agent->system_prompt ?? '') . " chars\n";
echo "System prompt preview:\n";
echo substr($agent->system_prompt ?? '(none)', 0, 500) . "...\n";
