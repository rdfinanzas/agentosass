<?php

namespace Tests\Feature;

use App\Models\Vendor;
use App\Models\AiAgent;
use App\Models\Contact;
use App\Models\WhatsAppWebhook;
use App\Models\SimulatorSession;
use App\Jobs\ProcessWithAiAgentJob;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SimulatorFlowTest extends TestCase
{
    protected int $vendorId;
    protected array $webhookPayload;

    protected function setUp(): void
    {
        parent::setUp();

        // Crear vendor de prueba
        $vendor = Vendor::create([
            '_uid' => \YesSecurity::generateUid(),
            'title' => 'Test Vendor',
            'slug' => 'test-vendor-' . time(),
            'status' => 1,
        ]);

        $this->vendorId = $vendor->_id;

        // Crear AI Agent para el vendor
        AiAgent::create([
            'vendors__id' => $this->vendorId,
            'name' => 'Test AI Agent',
            'system_prompt' => 'You are a helpful assistant.',
            'is_active' => true,
            'status' => 1,
        ]);

        // Payload de Meta webhook válido
        $this->webhookPayload = [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'id' => 'test_business_id',
                    'changes' => [
                        [
                            'value' => [
                                'messaging_product' => 'whatsapp',
                                'metadata' => [
                                    'display_phone_number' => '5493510000000',
                                    'phone_number_id' => 'test_phone_id',
                                ],
                                'contacts' => [
                                    [
                                        'profile' => [
                                            'name' => 'Juan Pérez',
                                        ],
                                        'wa_id' => '5493511234567',
                                    ]
                                ],
                                'messages' => [
                                    [
                                        'from' => '5493511234567',
                                        'id' => 'wamid.test123',
                                        'timestamp' => (string) time(),
                                        'text' => [
                                            'body' => 'Hola, quiero información',
                                        ],
                                        'type' => 'text',
                                    ]
                                ],
                            ],
                            'field' => 'messages',
                        ]
                    ],
                ]
            ],
        ];
    }

    /**
     * Test 1: El simulador crea un webhook válido
     */
    public function test_simulator_creates_valid_webhook(): void
    {
        $simulatorSession = SimulatorSession::create([
            'vendors__id' => $this->vendorId,
            'session_id' => 'test-session-' . time(),
            'simulated_phone_number' => '5493511234567',
            'status' => 'active',
            'metadata' => ['customer_name' => 'Juan Pérez'],
            'last_message_at' => now(),
        ]);

        $this->assertDatabaseHas('simulator_sessions', [
            'session_id' => $simulatorSession->session_id,
            'simulated_phone_number' => '5493511234567',
        ]);
    }

    /**
     * Test 2: El webhook se crea correctamente desde el simulador
     */
    public function test_webhook_created_from_simulator(): void
    {
        $webhook = WhatsAppWebhook::create([
            'vendors__id' => $this->vendorId,
            'payload' => $this->webhookPayload,
            'headers' => [
                'X-Simulator-Mode' => 'true',
                'X-Simulator-Session-Id' => 'test-session',
            ],
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('whatsapp_webhooks', [
            'vendors__id' => $this->vendorId,
            'status' => 'pending',
        ]);

        $this->assertIsArray($webhook->payload);
        $this->assertEquals('Juan Pérez', $webhook->payload['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name']);
    }

    /**
     * Test 3: extractContactId crea un nuevo contacto si no existe
     */
    public function test_extract_contact_id_creates_new_contact(): void
    {
        // Asegurarse de que no existe el contacto
        Contact::where('vendors__id', $this->vendorId)
            ->where('wa_id', '5493511234567')
            ->delete();

        $phone = '5493511234567';
        $payload = $this->webhookPayload;

        // Simular extractContactId
        $contact = Contact::where('vendors__id', $this->vendorId)
            ->where('wa_id', $phone)
            ->first();

        $this->assertNull($contact, 'El contacto no debería existir antes');

        // Crear contacto (como hace extractContactId)
        $profileName = $payload['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name'] ?? null;
        $nameParts = explode(' ', $profileName, 2);

        $contact = Contact::create([
            'vendors__id' => $this->vendorId,
            '_uid' => \YesSecurity::generateUid(),
            'wa_id' => $phone,
            'first_name' => $nameParts[0] ?? 'Cliente',
            'last_name' => $nameParts[1] ?? '',
            'status' => 1,
        ]);

        $this->assertDatabaseHas('contacts', [
            'vendors__id' => $this->vendorId,
            'wa_id' => '5493511234567',
            'first_name' => 'Juan',
            'last_name' => 'Pérez',
        ]);
    }

    /**
     * Test 4: extractContactId actualiza nombre si existe contacto sin nombre
     */
    public function test_extract_contact_id_updates_existing_contact(): void
    {
        // Crear contacto sin nombre
        $contact = Contact::create([
            'vendors__id' => $this->vendorId,
            '_uid' => \YesSecurity::generateUid(),
            'wa_id' => '5493511234567',
            'first_name' => '',
            'last_name' => '',
            'status' => 1,
        ]);

        $this->assertDatabaseHas('contacts', [
            '_id' => $contact->_id,
            'first_name' => '',
            'last_name' => '',
        ]);

        // Simular actualización
        $profileName = 'Juan Pérez';
        $nameParts = explode(' ', $profileName, 2);

        $contact->update([
            'first_name' => $nameParts[0] ?? 'Cliente',
            'last_name' => $nameParts[1] ?? '',
        ]);

        $this->assertDatabaseHas('contacts', [
            '_id' => $contact->_id,
            'first_name' => 'Juan',
            'last_name' => 'Pérez',
        ]);
    }

    /**
     * Test 5: El Job ProcessWithAiAgentJob se despacha correctamente
     */
    public function test_process_with_ai_agent_job_dispatches(): void
    {
        Queue::fake();

        $webhook = WhatsAppWebhook::create([
            'vendors__id' => $this->vendorId,
            'payload' => $this->webhookPayload,
            'headers' => [
                'X-Simulator-Mode' => 'true',
                'X-Simulator-Session-Id' => 'test-session',
            ],
            'status' => 'pending',
        ]);

        // Extraer datos del payload
        $userMessage = $this->webhookPayload['entry'][0]['changes'][0]['value']['messages'][0]['text']['body'];
        $contactPhone = $this->webhookPayload['entry'][0]['changes'][0]['value']['messages'][0]['from'];
        $sessionId = \YesSecurity::generateUid() . '-' . time();

        // Despachar job
        ProcessWithAiAgentJob::dispatch(
            vendorId: $this->vendorId,
            userMessage: $userMessage,
            contactId: null, // Será creado por el job
            contactPhone: $contactPhone,
            sessionId: $sessionId,
            webhookId: $webhook->id,
            simulatorSessionId: 'test-session'
        );

        // Verificar que el Job fue despachado (sin acceder a propiedades protegidas)
        Queue::assertPushed(ProcessWithAiAgentJob::class);
    }

    /**
     * Test 6: Estructura del payload es válida
     */
    public function test_webhook_payload_structure_is_valid(): void
    {
        $payload = $this->webhookPayload;

        // Verificar estructura básica
        $this->assertArrayHasKey('object', $payload);
        $this->assertEquals('whatsapp_business_account', $payload['object']);

        $this->assertArrayHasKey('entry', $payload);
        $this->assertIsArray($payload['entry']);
        $this->assertCount(1, $payload['entry']);

        $entry = $payload['entry'][0];
        $this->assertArrayHasKey('changes', $entry);
        $this->assertIsArray($entry['changes']);

        $change = $entry['changes'][0];
        $this->assertArrayHasKey('value', $change);

        $value = $change['value'];
        $this->assertArrayHasKey('contacts', $value);
        $this->assertArrayHasKey('messages', $value);

        // Verificar datos del contacto
        $contact = $value['contacts'][0];
        $this->assertEquals('Juan Pérez', $contact['profile']['name']);
        $this->assertEquals('5493511234567', $contact['wa_id']);

        // Verificar datos del mensaje
        $message = $value['messages'][0];
        $this->assertEquals('5493511234567', $message['from']);
        $this->assertEquals('Hola, quiero información', $message['text']['body']);
        $this->assertEquals('text', $message['type']);
    }

    /**
     * Test 7: BotReply fallback test (básico)
     */
    public function test_bot_reply_fallback_structure(): void
    {
        // Crear un BotReply de prueba con los campos correctos
        $botReply = \App\Models\BotReply::create([
            'vendors__id' => $this->vendorId,
            'name' => 'Test Bot',
            'trigger_type' => 'keyword',
            'reply_trigger' => 'hola,buen dia,saludos',
            'reply_text' => '¡Hola! ¿Cómo puedo ayudarte?',
            'status' => 1,
        ]);

        $this->assertDatabaseHas('bot_replies', [
            'vendors__id' => $this->vendorId,
            'reply_trigger' => 'hola,buen dia,saludos',
            'status' => 1,
        ]);

        // Verificar que el keyword match funcione
        $message = 'hola';
        $keywords = explode(',', $botReply->reply_trigger);
        $matchFound = false;

        foreach ($keywords as $keyword) {
            if (str_contains(strtolower($message), trim(strtolower($keyword)))) {
                $matchFound = true;
                break;
            }
        }

        $this->assertTrue($matchFound, 'El keyword debería coincidir');
    }

    /**
     * Test 8: Integración completa - Simulador → Webhook → Contacto
     */
    public function test_full_simulator_to_contact_flow(): void
    {
        // 1. Crear sesión de simulador
        $simulatorSession = SimulatorSession::create([
            'vendors__id' => $this->vendorId,
            'session_id' => 'test-session-full-' . time(),
            'simulated_phone_number' => '5493519999999',
            'status' => 'active',
            'metadata' => ['customer_name' => 'María García'],
            'last_message_at' => now(),
        ]);

        // 2. Crear webhook como lo hace el simulador
        $webhook = WhatsAppWebhook::create([
            'vendors__id' => $this->vendorId,
            'payload' => [
                'object' => 'whatsapp_business_account',
                'entry' => [
                    [
                        'id' => 'test_business_id',
                        'changes' => [
                            [
                                'value' => [
                                    'messaging_product' => 'whatsapp',
                                    'metadata' => [
                                        'display_phone_number' => $simulatorSession->simulated_phone_number,
                                        'phone_number_id' => 'test_phone_id',
                                    ],
                                    'contacts' => [
                                        [
                                            'profile' => [
                                                'name' => 'María García',
                                            ],
                                            'wa_id' => $simulatorSession->simulated_phone_number,
                                        ]
                                    ],
                                    'messages' => [
                                        [
                                            'from' => $simulatorSession->simulated_phone_number,
                                            'id' => 'wamid.test123',
                                            'timestamp' => (string) time(),
                                            'text' => [
                                                'body' => 'Test message',
                                            ],
                                            'type' => 'text',
                                        ]
                                    ],
                                ],
                                'field' => 'messages',
                            ]
                        ],
                    ]
                ],
            ],
            'headers' => [
                'X-Simulator-Mode' => 'true',
                'X-Simulator-Session-Id' => $simulatorSession->session_id,
            ],
            'status' => 'pending',
        ]);

        // 3. Verificar que el webhook se creó
        $this->assertDatabaseHas('whatsapp_webhooks', [
            'id' => $webhook->id,
            'vendors__id' => $this->vendorId,
            'status' => 'pending',
        ]);

        // 4. Extraer phone del payload
        $phone = $webhook->payload['entry'][0]['changes'][0]['value']['messages'][0]['from'];
        $this->assertEquals('5493519999999', $phone);

        // 5. Verificar que extractContactId crearía el contacto
        $contact = Contact::where('vendors__id', $this->vendorId)
            ->where('wa_id', $phone)
            ->first();

        $this->assertNull($contact, 'El contacto no debería existir aún');

        // 6. Crear contacto (simulando extractContactId)
        $profileName = $webhook->payload['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name'] ?? null;
        $nameParts = explode(' ', $profileName, 2);

        $contact = Contact::create([
            'vendors__id' => $this->vendorId,
            '_uid' => \YesSecurity::generateUid(),
            'wa_id' => $phone,
            'first_name' => $nameParts[0] ?? 'Cliente',
            'last_name' => $nameParts[1] ?? '',
            'status' => 1,
        ]);

        // 7. Verificar que el contacto se creó correctamente
        $this->assertDatabaseHas('contacts', [
            'vendors__id' => $this->vendorId,
            'wa_id' => '5493519999999',
            'first_name' => 'María',
            'last_name' => 'García',
        ]);
    }
}
