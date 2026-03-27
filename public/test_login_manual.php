<?php
/**
 * Test completo de login simulando navegador
 */

// Iniciar sesión para capturar cookies
$cookieFile = __DIR__ . '/test_cookies.txt';
if (file_exists($cookieFile)) {
    unlink($cookieFile);
}

// Paso 1: Obtener la página de login y extraer CSRF token
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://127.0.0.1:8001/auth/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$html = curl_exec($ch);
curl_close($ch);

echo "=== PASO 1: Obtener página de login ===\n";
echo "HTML length: " . strlen($html) . "\n";

// Extraer CSRF token
if (preg_match('/<meta name="csrf-token" content="([^"]+)"/', $html, $matches)) {
    $csrfToken = $matches[1];
    echo "CSRF Token encontrado: " . substr($csrfToken, 0, 20) . "...\n";
} else {
    die("ERROR: No se pudo extraer CSRF token\n");
}

// Paso 2: Enviar formulario de login
echo "\n=== PASO 2: Enviar login ===\n";

$postData = http_build_query([
    'email' => 'superadmin@yourdomain.com',
    'password' => '12345678',
    '_token' => $csrfToken,
]);

echo "Datos a enviar:\n";
echo "  email: superadmin@yourdomain.com\n";
echo "  password: 12345678\n";
echo "  _token: " . substr($csrfToken, 0, 20) . "...\n\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://127.0.0.1:8001/auth/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
curl_close($ch);

$responseHeaders = substr($response, 0, $headerSize);
$responseBody = substr($response, $headerSize);

echo "HTTP Code: $httpCode\n\n";
echo "=== Headers de respuesta ===\n";
echo $responseHeaders . "\n\n";

echo "=== Body de respuesta ===\n";
echo substr($responseBody, 0, 1000) . "\n";

// Extraer location si es redirect
if (preg_match('/Location:\s*(.+)/', $responseHeaders, $matches)) {
    echo "\n=== REDIRECT TO ===\n";
    echo trim($matches[1]) . "\n";
}

// Paso 3: Acceder al dashboard si el login funcionó
echo "\n=== PASO 3: Acceder al dashboard ===\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://127.0.0.1:8001/central-console');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_HEADER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Dashboard HTTP Code: $httpCode\n";

if ($httpCode == 200) {
    echo "✅ LOGIN EXITOSO - Dashboard accesible\n";
} else {
    echo "❌ LOGIN FALLÓ - Dashboard no accesible\n";
}

unlink($cookieFile);
