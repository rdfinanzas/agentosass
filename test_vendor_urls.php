<?php

/**
 * Test script to verify vendor sidebar URLs
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Auth;

echo "=== Testing Vendor URLs ===\n\n";

// Create or find vendor user
$vendorRole = \App\Models\Role::where('title', 'Vendor')->first();

if (!$vendorRole) {
    $vendorRole = \App\Models\Role::create([
        'title' => 'Vendor',
        'status' => 1
    ]);
    echo "✓ Created Vendor role with ID: {$vendorRole->_id}\n";
} else {
    echo "✓ Found Vendor role with ID: {$vendorRole->_id}\n";
}

// Create or find vendor user
$vendorUser = \App\Models\User::where('email', 'vendor@lucid.com')->first();

if (!$vendorUser) {
    $vendorUser = \App\Models\User::create([
        'username' => 'vendor',
        'first_name' => 'Test',
        'last_name' => 'Vendor',
        'email' => 'vendor@lucid.com',
        'password' => bcrypt('password123'),
        'user_roles__id' => $vendorRole->_id,
        'status' => 1
    ]);
    echo "✓ Created vendor user with UID: {$vendorUser->_uid}\n";
} else {
    echo "✓ Found vendor user with UID: {$vendorUser->_uid}\n";
}

echo "\n";

// Authenticate as vendor user
Auth::login($vendorUser);

// Verify auth info
echo "User Info:\n";
echo "  - Role ID: " . $vendorUser->user_roles__id . "\n";
echo "  - Vendor ID: " . ($vendorUser->vendors__id ?? 'null') . "\n";
echo "  - Status: " . $vendorUser->status . "\n";

// Try to get vendor
$vendor = \App\Models\Vendor::find($vendorUser->vendors__id);
if ($vendor) {
    echo "  - Vendor Status: " . $vendor->status . "\n";
    echo "  - Vendor Title: " . $vendor->title . "\n";
}

echo "\n";

echo "=== Testing Vendor URLs ===\n\n";

$vendorUrls = [
    'vendor.console' => '/vendor-console',
    'vendor.chat_message.contact.view' => '/vendor-console/whatsapp/contact/chat',
    'vendor.campaign.read.list_view' => '/vendor-console/whatsapp/campaign',
    'vendor.contact.view' => '/vendor-console/contacts/list',
    'vendor.template.read.list_view' => '/vendor-console/whatsapp/templates',
    'vendor.bot_reply.read.list_view' => '/vendor-console/bot-replies',
    'vendor.team.read.list_view' => '/vendor-console/users',
];

foreach ($vendorUrls as $name => $url) {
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
