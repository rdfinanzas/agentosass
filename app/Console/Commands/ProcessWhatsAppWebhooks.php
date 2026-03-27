<?php
// app/Console/Commands/ProcessWhatsAppWebhooks.php
namespace App\Console\Commands;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Console\Command;
use Symfony\Component\HttpFoundation\HeaderBag;
use App\Services\WhatsAppService;
use App\Services\VendorSettingsService;
use App\Models\WhatsAppWebhook;
use App\Models\AiAgent;
use App\Models\Contact;
use App\Jobs\ProcessWithAiAgentJob;

class ProcessWhatsAppWebhooks extends Command
{
    protected $signature = 'whatsapp:webhooks:process {webhooksCount=25}';
    protected $description = 'Process pending webhooks with AI Agent integration';

    public function handle()
    {
        $webhooksCount = $this->argument('webhooksCount') ?: 25;

        $this->info("Processing {$webhooksCount} pending webhooks...");
        $this->newLine();

        $processedCount = 0;
        $aiAgentCount = 0;
        $legacyCount = 0;

        WhatsAppWebhook::where('status', 'pending')
            ->oldest()
            ->limit($webhooksCount)
            ->get()
            ->each(function ($webhook) use (&$processedCount, &$aiAgentCount, &$legacyCount) {
                try {
                    $vendorId = $webhook->vendors__id;

                    // Si no hay vendor_id en el webhook, intentarlo desde el payload
                    if (!$vendorId) {
                        $vendorId = $this->extractVendorIdFromPayload($webhook->payload);
                    }

                    if (!$vendorId) {
                        $this->error("  ❌ Webhook #{$webhook->id}: No vendor_id found");
                        $webhook->update([
                            'status' => 'failed',
                            'attempted_at' => now(),
                        ]);
                        return;
                    }

                    // 1. Verificar si el vendor tiene un AI Agent activo
                    $hasAiAgent = $this->vendorHasActiveAiAgent($vendorId);

                    if ($hasAiAgent) {
                        // 2. Procesar con AI Agent
                        $this->processWithAiAgent($webhook, $vendorId);
                        $aiAgentCount++;
                        $this->line("  ✅ Webhook #{$webhook->id} processed with AI Agent");
                    } else {
                        // 3. Sin AI Agent configurado, procesar con sistema tradicional
                        $this->info("  🔄 Webhook #{$webhook->id}: No AI Agent configured, using legacy system");
                        $this->processWithLegacySystem($webhook, $vendorId);
                        $legacyCount++;
                    }

                    // 4. Marcar como procesado y eliminar
                    $webhook->delete();
                    $processedCount++;

                } catch (\Throwable $e) {
                    // Error en procesamiento - reintentar después
                    $webhook->update([
                        'status' => 'pending',
                        'attempted_at' => now(),
                    ]);

                    $this->error("  ❌ Webhook #{$webhook->id} failed: {$e->getMessage()}");
                }
            });

        $this->newLine();
        $this->info("====================================");
        $this->info("Webhooks Processed: {$processedCount}");
        $this->info("  AI Agent: {$aiAgentCount}");
        $this->info("  Legacy Bot: {$legacyCount}");
        $this->info("====================================");
    }

    /**
     * Verificar si el vendor tiene un AI Agent activo
     *
     * @param int $vendorId
     * @return bool
     */
    protected function vendorHasActiveAiAgent(int $vendorId): bool
    {
        // Verificar si los AI Agents están habilitados para el vendor
        $vendorSettings = app(VendorSettingsService::class);

        if (!$vendorSettings->isAiAgentsEnabled($vendorId)) {
            return false;
        }

        // Verificar si hay un agente activo
        $agent = AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', true)
            ->where('status', 1)
            ->first();

        return $agent !== null;
    }

    /**
     * Procesar webhook con AI Agent
     *
     * @param \App\Models\WhatsAppWebhook $webhook
     * @param int $vendorId
     * @return void
     */
    protected function processWithAiAgent(WhatsAppWebhook $webhook, int $vendorId): void
    {
        // Extraer información del webhook
        $payload = $webhook->payload;

        // Obtener el mensaje del usuario del payload de WhatsApp
        $userMessage = $this->extractUserMessage($payload);
        $contactPhone = $this->extractPhoneNumber($payload);
        $contactId = $this->extractContactId($payload, $vendorId, $contactPhone);
        $sessionId = $this->extractOrCreateSession($payload, $contactId);

        // Detectar si es modo simulador
        $simulatorSessionId = null;
        if (isset($webhook->headers['X-Simulator-Session-Id'])) {
            $simulatorSessionId = $webhook->headers['X-Simulator-Session-Id'];
            $this->line("  🎭 Simulator Mode: session_id={$simulatorSessionId}");
        }

        // Detectar si es WhatsApp real (whatsapp-web.js)
        $isRealWhatsApp = $webhook->__data['is_real_whatsapp'] ?? false;
        $webhookResponseUrl = $webhook->__data['webhook_response_url'] ?? null;

        if ($isRealWhatsApp) {
            $this->line("  📱 Real WhatsApp Mode: WebBridge enabled");
        }

        // Despachar el job para procesamiento asíncrono
        ProcessWithAiAgentJob::dispatch(
            vendorId: $vendorId,
            userMessage: $userMessage,
            contactId: $contactId,
            contactPhone: $contactPhone,
            sessionId: $sessionId,
            webhookId: $webhook->id,
            simulatorSessionId: $simulatorSessionId,
            isRealWhatsApp: $isRealWhatsApp,
            webhookResponseUrl: $webhookResponseUrl
        );
    }

    /**
     * Procesar webhook con el sistema tradicional
     *
     * @param \App\Models\WhatsAppWebhook $webhook
     * @param int $vendorId
     * @return void
     */
    protected function processWithLegacySystem(WhatsAppWebhook $webhook, int $vendorId): void
    {
        $request = new Request(
            query: [],
            request: $webhook->payload,
            attributes: [],
            cookies: [],
            files: [],
            server: [],
            content: json_encode($webhook->payload)
        );
        $request->headers = new HeaderBag($webhook->headers ?? []);

        // Establecer el vendor_id en el contexto
        if (function_exists('setVendorId')) {
            setVendorId($vendorId);
        }

        // Usar el sistema existente de WhatsApp
        app()->make(WhatsAppService::class)->processWebhookRequest($request, $vendorId);
    }

    /**
     * Extraer el mensaje del usuario del payload de WhatsApp
     *
     * @param array $payload
     * @return string
     */
    protected function extractUserMessage(array $payload): string
    {
        // El payload de WhatsApp tiene una estructura específica
        // Buscar el campo 'text' en el mensaje
        if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0]['text']['body'])) {
            return $payload['entry'][0]['changes'][0]['value']['messages'][0]['text']['body'];
        }

        // Si el tipo es 'chat' pero no tiene text, intentar desde body
        if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0]['type'])
            && $payload['entry'][0]['changes'][0]['value']['messages'][0]['type'] === 'text') {
            return $payload['entry'][0]['changes'][0]['value']['messages'][0]['text']['body'] ?? '';
        }

        // Si no hay texto, intentar devolver un mensaje predeterminado
        // para tipos de mensajes como imagen, audio, etc.
        if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0]['type'])) {
            $type = $payload['entry'][0]['changes'][0]['value']['messages'][0]['type'];
            return "[Message type: {$type}]";
        }

        return '';
    }

    /**
     * Extraer el número de teléfono del payload
     *
     * @param array $payload
     * @return string|null
     */
    protected function extractPhoneNumber(array $payload): ?string
    {
        if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0]['from'])) {
            return $payload['entry'][0]['changes'][0]['value']['messages'][0]['from'];
        }

        return null;
    }

    /**
     * Extraer el ID del contacto del payload
     *
     * Basado en Source3 (WhatsAppServiceEngine.php:3257-3287)
     * Crea el contacto si no existe.
     *
     * @param array $payload
     * @param int $vendorId
     * @param string|null $phone
     * @return int|null
     */
    protected function extractContactId(array $payload, int $vendorId, ?string $phone): ?int
    {
        if (!$phone) {
            return null;
        }

        // 1. Buscar contacto por wa_id y vendor
        $contact = Contact::where('vendors__id', $vendorId)
            ->where('wa_id', $phone)
            ->first();

        // 2. Si existe, actualizar nombre si está vacío
        if ($contact) {
            if (!$contact->first_name) {
                $profileName = $this->extractProfileName($payload);
                if ($profileName) {
                    $nameParts = explode(' ', $profileName, 2);
                    $contact->update([
                        'first_name' => $nameParts[0] ?? 'Cliente',
                        'last_name' => $nameParts[1] ?? '',
                    ]);
                }
            }
            return $contact->_id;
        }

        // 3. Si NO existe, CREAR NUEVO CONTACTO (Source3 línea 3281)
        $profileName = $this->extractProfileName($payload);
        $nameParts = explode(' ', $profileName, 2);

        $contact = Contact::create([
            'vendors__id' => $vendorId,
            '_uid' => \YesSecurity::generateUid(),
            'wa_id' => $phone,
            'first_name' => $nameParts[0] ?? 'Cliente',
            'last_name' => $nameParts[1] ?? '',
            'status' => 1,
        ]);

        $this->line("  📝 New contact created: {$contact->wa_id} ({$contact->full_name})");

        return $contact->_id;
    }

    /**
     * Extraer el nombre del perfil del payload
     *
     * @param array $payload
     * @return string|null
     */
    protected function extractProfileName(array $payload): ?string
    {
        // Estructura del payload de Meta:
        // payload['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name']
        if (isset($payload['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name'])) {
            return $payload['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name'];
        }

        return null;
    }

    /**
     * Extraer el ID del vendor del payload
     *
     * @param array $payload
     * @return int|null
     */
    protected function extractVendorIdFromPayload(array $payload): ?int
    {
        // Intentar obtener del metadata del payload
        if (isset($payload['entry'][0]['changes'][0]['value']['metadata']['phone_number_id'])) {
            $phoneNumberId = $payload['entry'][0]['changes'][0]['value']['metadata']['phone_number_id'];

            // Buscar vendor por phone_number_id
            $vendorSettings = \App\Models\VendorSettings::where('name', 'current_phone_number_id')
                ->where('value', $phoneNumberId)
                ->first();

            if ($vendorSettings) {
                return $vendorSettings->vendors__id;
            }
        }

        return null;
    }

    /**
     * Extraer o crear el ID de sesión
     *
     * @param array $payload
     * @param int|null $contactId
     * @return string
     */
    protected function extractOrCreateSession(array $payload, ?int $contactId): string
    {
        // Buscar si existe una conversación reciente para este contacto
        if ($contactId) {
            $conversation = \App\Models\AiAgentConversation::where('contacts__id', $contactId)
                ->where('status', 'active')
                ->orderBy('last_message_at', 'desc')
                ->first();

            if ($conversation) {
                return $conversation->session_id;
            }
        }

        // Crear nuevo session ID
        return \YesSecurity::generateUid() . '-' . time();
    }
}
