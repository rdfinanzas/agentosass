<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Simular request del navegador
$request = Illuminate\Http\Request::create('/auth/login', 'POST', [
    'email' => 'superadmin@yourdomain.com',
    'password' => '12345678',
    '_token' => csrf_token(),
]);

$response = $kernel->handle($request);

echo "Status: " . $response->getStatusCode() . "\n";
echo "Content: " . $response->getContent() . "\n";

$kernel->terminate($request, $response);
