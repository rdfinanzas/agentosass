<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Checking for duplicate vendors ===\n";

// Check vendor 20 and 22
$vendor20 = \App\Models\Vendor::find(20);
$vendor22 = \App\Models\Vendor::find(22);

if ($vendor20) {
    echo "Vendor 20 exists: {$vendor20->title}\n";
} else {
    echo "Vendor 20 NOT FOUND\n";
}

if ($vendor22) {
    echo "Vendor 22 exists: {$vendor22->title}\n";
} else {
    echo "Vendor 22 NOT FOUND\n";
}

echo "\n=== Users pointing to vendor 20 ===\n";
$users20 = \App\Models\User::where('vendors__id', 20)->get(['_id', 'username', 'email']);
foreach($users20 as $u) {
    echo "User ID: {$u->_id} | Username: {$u->username} | Email: {$u->email}\n";
}

echo "\n=== Users pointing to vendor 22 ===\n";
$users22 = \App\Models\User::where('vendors__id', 22)->get(['_id', 'username', 'email']);
foreach($users22 as $u) {
    echo "User ID: {$u->_id} | Username: {$u->username} | Email: {$u->email}\n";
}

echo "\n=== Checking if hectorruiz has wrong vendor relation ===\n";
$hector = \App\Models\User::where('username', 'hectorruiz')->first();
if ($hector) {
    echo "Hector Ruiz vendors__id column: " . ($hector->vendors__id ?? 'NULL') . "\n";
    $vendor = $hector->vendor;
    if ($vendor) {
        echo "Hector Ruiz vendor relation: ID {$vendor->_id} | Title {$vendor->title}\n";
    }
}
