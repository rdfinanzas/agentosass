<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$vendorId = 1;

echo "=== Verificando Configuración del Vendor ===" . PHP_EOL;

// 1. Verificar Vendor
$vendor = \App\Models\Vendor::find($vendorId);
echo "Vendor: " . $vendor->title . PHP_EOL;
echo "Slug: " . $vendor->slug . PHP_EOL;
echo "Status: " . $vendor->status . PHP_EOL;
echo PHP_EOL;

// 2. Verificar Settings
echo "=== Vendor Settings ===" . PHP_EOL;
$settings = \App\Models\VendorSettings::where('vendors__id', $vendorId)
    ->pluck('value', 'name')
    ->toArray();

echo "Name: " . ($settings['name'] ?? 'Not set') . PHP_EOL;
echo "Email: " . ($settings['contact_email'] ?? 'Not set') . PHP_EOL;
echo "Phone: " . ($settings['contact_phone'] ?? 'Not set') . PHP_EOL;
echo "City: " . ($settings['city'] ?? 'Not set') . PHP_EOL;
echo "Enable AI Agents: " . ($settings['enable_ai_agents'] ?? 'Not set') . PHP_EOL;
echo "Active AI Agent ID: " . ($settings['active_ai_agent'] ?? 'Not set') . PHP_EOL;
echo PHP_EOL;

// 3. Verificar AI Agent
echo "=== AI Agent ===" . PHP_EOL;
$aiAgent = \App\Models\AiAgent::where('vendors__id', $vendorId)->first();
if ($aiAgent) {
    echo "Name: " . $aiAgent->name . PHP_EOL;
    echo "Industry: " . $aiAgent->industry_type . PHP_EOL;
    echo "Provider: " . $aiAgent->provider . PHP_EOL;
    echo "Model: " . $aiAgent->model . PHP_EOL;
    echo "Active: " . ($aiAgent->is_active ? 'Yes' : 'No') . PHP_EOL;
    echo "Temperature: " . $aiAgent->temperature . PHP_EOL;
    echo "Max Tokens: " . $aiAgent->max_tokens_per_request . PHP_EOL;
    echo "Enabled Tools: " . implode(', ', $aiAgent->enabled_tools ?? []) . PHP_EOL;
} else {
    echo "No AI Agent found" . PHP_EOL;
}
echo PHP_EOL;

// 4. Verificar Contactos
echo "=== Contacts ===" . PHP_EOL;
$contacts = \App\Models\Contact::where('vendors__id', $vendorId)->limit(5)->get(['wa_id', 'first_name', 'last_name']);
foreach ($contacts as $contact) {
    echo "- " . $contact->first_name . " " . $contact->last_name . " (" . $contact->wa_id . ")" . PHP_EOL;
}
echo "Total contacts: " . \App\Models\Contact::where('vendors__id', $vendorId)->count() . PHP_EOL;
echo PHP_EOL;

// 5. Verificar Webhooks
echo "=== Recent Webhooks ===" . PHP_EOL;
$webhooks = \App\Models\WhatsAppWebhook::orderBy('created_at', 'desc')->limit(3)->get(['id', 'webhook_type', 'status', 'created_at']);
foreach ($webhooks as $webhook) {
    $headers = json_decode($webhook->headers, true);
    $isSimulator = isset($headers['X-Simulator-Mode']) && $headers['X-Simulator-Mode'] === 'true';
    echo "ID: " . $webhook->id . " | Type: " . $webhook->webhook_type . " | Simulator: " . ($isSimulator ? 'Yes' : 'No') . " | Status: " . $webhook->status . PHP_EOL;
}
echo PHP_EOL;

// 6. Verificar conversaciones
echo "=== AI Agent Conversations ===" . PHP_EOL;
$conversations = \App\Models\AiAgentConversation::orderBy('created_at', 'desc')->limit(5)->get(['contacts__id', 'conversation_state', 'status', 'created_at']);
foreach ($conversations as $conv) {
    echo "Contact ID: " . $conv->contacts__id . " | State: " . $conv->conversation_state . " | Status: " . $conv->status . PHP_EOL;
}
echo PHP_EOL;

// 7. Verificar webhooks pendientes
echo "=== All Recent Webhooks ===" . PHP_EOL;
$allWebhooks = \App\Models\WhatsAppWebhook::orderBy('created_at', 'desc')->limit(5)->get(['id', 'vendors__id', 'status', 'processed', 'created_at']);
foreach ($allWebhooks as $webhook) {
    echo "ID: " . $webhook->id . " | Vendor: " . $webhook->vendors__id . " | Status: " . $webhook->status . " | Processed: " . ($webhook->processed ? 'Yes' : 'No') . PHP_EOL;
}
echo PHP_EOL;

// 8. Probar el simulador
echo "=== Testing Simulator ===" . PHP_EOL;
$simulatorService = app(\App\Services\SimulatorService::class);

try {
    $session = $simulatorService->createSession(
        $vendorId,
        1,
        '5493518888888',
        'Cliente Test'
    );

    echo "Session created: " . $session->session_id . PHP_EOL;
    echo "Phone: " . $session->simulated_phone_number . PHP_EOL;

    // Enviar mensaje
    $result = $simulatorService->sendMessageToAgent($session->session_id, 'Hola, tengo dolor de cabeza, qué me recomiendan?');

    if ($result['success'] ?? false) {
        echo "Message sent: SUCCESS" . PHP_EOL;
    } else {
        echo "Message sent: FAILED - " . ($result['message'] ?? 'Unknown error') . PHP_EOL;
    }

    // Esperar un momento y verificar la respuesta
    sleep(3);
    $session->refresh();
    $messages = $session->messages()->get();
    echo "Messages in session: " . $messages->count() . PHP_EOL;
    foreach ($messages as $msg) {
        echo "  [" . $msg->direction . "] " . substr($msg->message_content, 0, 50) . "..." . PHP_EOL;
    }

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
    echo "Trace: " . $e->getTraceAsString() . PHP_EOL;
}

echo PHP_EOL;
echo "=== Test Complete ===" . PHP_EOL;
