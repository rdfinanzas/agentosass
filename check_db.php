<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$columns = DB::select('DESCRIBE ai_agents');
foreach($columns as $col) {
    if(strpos($col->Field, 'bot_flow') !== false) {
        echo $col->Field . ' - ' . $col->Type . PHP_EOL;
    }
}
