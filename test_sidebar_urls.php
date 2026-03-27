<?php

/**
 * Test script to verify sidebar URLs
 * This script will test all the URLs from the sidebar for SuperAdmin and Vendor
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Test login credentials
$email = 'superadmin@lucid.com';
$password = 'password123';

echo "=== Testing Sidebar URLs ===\n\n";

// Authenticate user
$user = \App\Models\User::where('email', $email)->first();

if (!$user) {
    echo "❌ User not found!\n";
    exit(1);
}

echo "✓ User found: {$user->email}\n";
echo "✓ User Role ID: {$user->user_roles__id}\n";
echo "✓ User UID: {$user->_uid}\n\n";

Auth::login($user);

// Test SuperAdmin URLs
echo "=== Testing SuperAdmin URLs ===" . PHP_EOL . PHP_EOL;

$centralUrls = [
    'central.console' => '/central-console',
    'central.vendors' => '/central-console/vendors',
    'central.subscriptions' => '/central-console/subscriptions',
    'central.subscription.manual_subscription.read.list_view' => '/central-console/manual-subscriptions',
    'manage.translations.languages' => '/central-console/translations',
    'page.list' => '/central-console/pages',
    'manage.configuration.read (general)' => '/central-console/configuration/general',
    'central.addons.read.list' => '/central-console/addons',
];

foreach ($centralUrls as $name => $url) {
    $response = null;
    $statusCode = 0;
    $error = '';

    try {
        $request = Illuminate\Http\Request::create($url, 'GET');
        $response = $app->handle($request);
        $statusCode = $response->getStatusCode();
    } catch (\Exception $e) {
        $error = $e->getMessage();
    }

    if ($statusCode >= 200 && $statusCode < 300) {
        echo "✓ {$name}: {$url} - Status: {$statusCode}\n";
    } else {
        echo "✗ {$name}: {$url} - Status: {$statusCode} " . ($error ? "- Error: {$error}" : "") . "\n";
    }
}

echo "\n=== Testing Complete ===\n";
