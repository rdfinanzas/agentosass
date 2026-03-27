<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Creando Vendor: Consultorio Médico ===" . PHP_EOL;

// 1. Crear Vendor
$vendor = \App\Models\Vendor::create([
    'title' => 'Consultorio Dr. Pérez',
    'slug' => 'consultorio-dr-perez',
    'status' => 1,
    '_uid' => \Illuminate\Support\Str::uuid(),
]);
echo "Vendor creado: " . $vendor->title . " (ID: " . $vendor->_id . ")" . PHP_EOL;

// 2. Crear Usuario para el vendor
$user = \App\Models\User::create([
    'vendors__id' => $vendor->_id,
    'user_roles__id' => 3, // Vendor team member
    'username' => 'consultorio_perez',
    'email' => 'contacto@consultorioperez.com.ar',
    'password' => bcrypt('demo123'),
    'first_name' => 'Dr.',
    'last_name' => 'Pérez',
    'status' => 1,
    '_uid' => \Illuminate\Support\Str::uuid(),
]);
echo "Usuario creado: consultorio_perez / demo123" . PHP_EOL;

// 3. Configurar Vendor Settings
$settings = [
    // Datos básicos
    'name' => 'Consultorio Dr. Pérez',
    'logo_name' => 'consultorio-logo.png',
    'favicon_name' => 'consultorio-favicon.ico',
    'vendor_slug' => 'consultorio-dr-perez',
    'contact_email' => 'contacto@consultorioperez.com.ar',
    'contact_phone' => '+54 9 3765 444-500',
    'address' => 'Belgrano 456, Centro',
    'postal_code' => '3300',
    'city' => 'Posadas',
    'state' => 'Misiones',
    'country' => '10',
    'default_language' => 'es',
    'timezone' => 'America/Argentina/Buenos_Aires',

    // WhatsApp Cloud API
    'facebook_app_id' => '987654321098765',
    'facebook_app_secret' => 'z9y8x7w6v5u4t3s2r1q0p9o8n7m6l5k4',
    'whatsapp_access_token' => 'EAAEb_consultorio_token',
    'whatsapp_business_account_id' => '456789012345678',
    'current_phone_number_id' => '789456123789456',
    'current_phone_number_number' => '5493765444500',
    'current_phone_number_display' => '+54 9 3765 444-500',
    'embedded_setup_done_at' => now()->toDateTimeString(),

    // Habilitar AI Agents
    'enable_ai_agents' => '1',
];

foreach ($settings as $name => $value) {
    \App\Models\VendorSettings::updateOrCreate(
        [
            'name' => $name,
            'vendors__id' => $vendor->_id
        ],
        [
            'value' => $value,
            'data_type' => 1,
            '_uid' => \Illuminate\Support\Str::uuid()
        ]
    );
}
echo "Settings configurados" . PHP_EOL;

// 4. Crear AI Agent para Consultorio
$aiAgent = \App\Models\AiAgent::create([
    'vendors__id' => $vendor->_id,
    '_uid' => \Illuminate\Support\Str::uuid(),
    'name' => 'Asistente Consultorio',
    'industry_type' => 'clinic',
    'provider' => 'deepseek',
    'model' => 'deepseek-chat',
    'system_prompt' => 'Eres el asistente virtual del Consultorio Dr. Pérez. Tu función es ayudar a los pacientes a agendar turnos, responder preguntas sobre horarios de atención, specialties disponibles, y proporcionar información general del consultorio. Siempre mantén un tono profesional y empático.',
    'temperature' => 7,
    'max_tokens_per_request' => 4000,
    'is_active' => true,
    'status' => 1,
    'enabled_tools' => json_encode([
        'agendar_turno',
        'consultar_disponibilidad',
        'confirmar_turno',
        'cancelar_turno',
        'informar_horarios',
        'consultar_especialidades',
    ]),
    'model_config' => json_encode([
        'provider' => 'deepseek',
        'model' => 'deepseek-chat',
        'temperature' => 0.7,
        'max_tokens' => 4000,
    ]),
]);
echo "AI Agent creado: " . $aiAgent->name . PHP_EOL;

// 5. Crear contactos de prueba para consultorio
$testContacts = [
    [
        'wa_id' => '5493765111111',
        'first_name' => 'María',
        'last_name' => 'González',
        'message' => 'Hola, quisiera agendar un turno para medicina general'
    ],
    [
        'wa_id' => '5493765222222',
        'first_name' => 'Carlos',
        'last_name' => 'Rodríguez',
        'message' => '¿Qué horarios de atención tienen?'
    ],
    [
        'wa_id' => '5493765333333',
        'first_name' => 'Ana',
        'last_name' => 'Martínez',
        'message' => 'Necesito cancelar mi turno de mañana'
    ],
    [
        'wa_id' => '5493765444444',
        'first_name' => 'Jorge',
        'last_name' => 'López',
        'message' => '¿Atienden por obra social?'
    ],
    [
        'wa_id' => '5493765555555',
        'first_name' => 'Lucía',
        'last_name' => 'Fernández',
        'message' => 'Tienen turnos disponibles para pediatría?'
    ],
];

foreach ($testContacts as $contactData) {
    $contact = \App\Models\Contact::firstOrCreate(
        [
            'vendors__id' => $vendor->_id,
            'wa_id' => $contactData['wa_id']
        ],
        [
            'first_name' => $contactData['first_name'],
            'last_name' => $contactData['last_name'],
            '_uid' => \Illuminate\Support\Str::uuid(),
            'status' => 1
        ]
    );

    // Crear mensaje de prueba
    $messageExists = \App\Models\WhatsAppMessageLog::where('contacts__id', $contact->_id)
        ->where('message', 'like', '%' . substr($contactData['message'], 0, 15) . '%')
        ->exists();

    if (!$messageExists) {
        \App\Models\WhatsAppMessageLog::create([
            'vendors__id' => $vendor->_id,
            'contacts__id' => $contact->_id,
            'message' => $contactData['message'],
            'is_incoming_message' => 1,
            'status' => 'received',
            'messaged_at' => now(),
            '_uid' => \Illuminate\Support\Str::uuid()
        ]);
    }
}
echo "Contactos de prueba creados: " . count($testContacts) . PHP_EOL;

// 6. Crear grupos de contactos para el consultorio
$groups = [
    'Pacientes Activos',
    'Turnos Pendientes',
    'Pacientes Nuevos',
];

foreach ($groups as $groupName) {
    $group = \App\Models\ContactGroup::firstOrCreate(
        [
            'vendors__id' => $vendor->_id,
            'title' => $groupName
        ],
        [
            '_uid' => \Illuminate\Support\Str::uuid(),
            'status' => 1
        ]
    );
}
echo "Grupos de contactos creados" . PHP_EOL;

// Limpiar caché
\Illuminate\Support\Facades\Cache::flush();
echo "Caché limpio" . PHP_EOL;

echo PHP_EOL . "=== Vendor Consultorio Dr. Pérez Creado Exitosamente ===" . PHP_EOL;
echo "Vendor ID: " . $vendor->_id . PHP_EOL;
echo "Usuario: consultorio_perez" . PHP_EOL;
echo "Contraseña: demo123" . PHP_EOL;
echo "Login URL: http://127.0.0.1:8000/login" . PHP_EOL;
echo PHP_EOL;
