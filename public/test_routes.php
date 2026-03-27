<?php
/**
 * Test comprehensivo de rutas después del login
 */

$base_url = 'http://127.0.0.1:8001';

function test_route($ch, $cookieFile, $url, $name) {
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_HTTPGET, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    echo str_pad("$name: ", 60);
    if ($httpCode == 200) {
        echo "✅ OK (HTTP $httpCode)\n";
        return true;
    } elseif ($httpCode == 401 || $httpCode == 403) {
        echo "⛔ AUTH ERROR (HTTP $httpCode)\n";
        return false;
    } else {
        echo "❌ ERROR (HTTP $httpCode)\n";
        // Print first 200 chars of response for debugging
        // echo "  Response: " . substr($response, 0, 200) . "\n";
        return false;
    }
}

echo "========================================\n";
echo "TEST: SUPERADMIN ROUTES\n";
echo "========================================\n";

$cookieFile = __DIR__ . '/test_cookies_superadmin.txt';
if (file_exists($cookieFile)) {
    unlink($cookieFile);
}

$ch = curl_init();

// Login as superadmin
curl_setopt($ch, CURLOPT_URL, $base_url . '/auth/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$html = curl_exec($ch);

preg_match('/<meta name="csrf-token" content="([^"]+)"/', $html, $matches);
$csrfToken = $matches[1];

$postData = http_build_query([
    'email' => 'superadmin@yourdomain.com',
    'password' => '12345678',
    '_token' => $csrfToken,
]);

curl_setopt($ch, CURLOPT_URL, $base_url . '/auth/login');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_exec($ch);

echo "\n--- Testing Central Console Routes ---\n";

// Test central dashboard
test_route($ch, $cookieFile, $base_url . '/central-console', 'Central Dashboard');

// Test vendors list
test_route($ch, $cookieFile, $base_url . '/central-console/vendors', 'Vendors List');

// Test subscriptions
test_route($ch, $cookieFile, $base_url . '/central-console/subscriptions', 'Subscriptions');

// Test manual subscriptions
test_route($ch, $cookieFile, $base_url . '/central-console/manual-subscriptions', 'Manual Subscriptions');

// Test configuration
test_route($ch, $cookieFile, $base_url . '/central-console/configuration/general-settings', 'Configuration Settings');

// Test translations
test_route($ch, $cookieFile, $base_url . '/central-console/translations', 'Translations');

// Test pages
test_route($ch, $cookieFile, $base_url . '/central-console/pages', 'Pages');

curl_close($ch);
unlink($cookieFile);

echo "\n========================================\n";
echo "TEST: VENDOR ROUTES (rdfinanzas)\n";
echo "========================================\n";

$cookieFile = __DIR__ . '/test_cookies_vendor.txt';
if (file_exists($cookieFile)) {
    unlink($cookieFile);
}

$ch = curl_init();

// Login as vendor
curl_setopt($ch, CURLOPT_URL, $base_url . '/auth/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$html = curl_exec($ch);

preg_match('/<meta name="csrf-token" content="([^"]+)"/', $html, $matches);
$csrfToken = $matches[1];

$postData = http_build_query([
    'email' => 'admin@demo.com',
    'password' => '12345678',
    '_token' => $csrfToken,
]);

curl_setopt($ch, CURLOPT_URL, $base_url . '/auth/login');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_exec($ch);

echo "\n--- Testing Vendor Console Routes ---\n";

// Test vendor dashboard
test_route($ch, $cookieFile, $base_url . '/vendor-console', 'Vendor Dashboard');

// Test contacts
test_route($ch, $cookieFile, $base_url . '/vendor-console/contacts/list', 'Contacts List');

// Test contact groups
test_route($ch, $cookieFile, $base_url . '/vendor-console/contacts/groups', 'Contact Groups');

// Test campaigns
test_route($ch, $cookieFile, $base_url . '/vendor-console/whatsapp/campaign', 'Campaigns');

// Test templates
test_route($ch, $cookieFile, $base_url . '/vendor-console/whatsapp/templates', 'Templates');

// Test bot replies
test_route($ch, $cookieFile, $base_url . '/vendor-console/bot-replies', 'Bot Replies');

// Test settings
test_route($ch, $cookieFile, $base_url . '/vendor-console/settings', 'Settings');

// Test users
test_route($ch, $cookieFile, $base_url . '/vendor-console/users', 'Users');

// Test subscription
test_route($ch, $cookieFile, $base_url . '/vendor-console/subscription', 'Subscription');

curl_close($ch);
unlink($cookieFile);

echo "\n========================================\n";
echo "TEST COMPLETE\n";
echo "========================================\n";
