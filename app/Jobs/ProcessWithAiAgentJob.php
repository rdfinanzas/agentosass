<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use App\Services\AgentEngineService;
use App\Services\WhatsAppService;
use App\Models\AiAgentConversation;

/**
 * Process WhatsApp Message with AI Agent Job
 *
 * Este Job procesa un mensaje de WhatsApp usando el AI Agent del vendor.
 * Se ejecuta en cola para no bloquear el webhook de Meta.
 *
 * @package App\Jobs
 */
class ProcessWithAiAgentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Número máximo de intentos
     *
     * @var int
     */
    public $tries = 3;

    /**
     * Tiempo de espera antes de reintentar (en segundos)
     *
     * @var int
     */
    public $backoff = 30;

    /**
     * Timeout del job (en segundos)
     *
     * @var int
     */
    public $timeout = 120;

    /**
     * ID del vendor
     *
     * @var int
     */
    protected int $vendorId;

    /**
     * ID del contacto
     *
     * @var int|null
     */
    protected ?int $contactId;

    /**
     * Número de teléfono del contacto (wa_id)
     *
     * @var string|null
     */
    protected ?string $contactPhone;

    /**
     * Mensaje del usuario
     *
     * @var string
     */
    protected string $userMessage;

    /**
     * ID de sesión para continuar conversación
     *
     * @var string|null
     */
    protected ?string $sessionId;

    /**
     * ID del webhook (para logging)
     *
     * @var int|null
     */
    protected ?int $webhookId;

    /**
     * ID de sesión del simulador (si viene del simulador)
     *
     * @var string|null
     */
    protected ?string $simulatorSessionId;

    /**
     * Indica si viene de WhatsApp real (whatsapp-web.js)
     *
     * @var bool
     */
    protected bool $isRealWhatsApp = false;

    /**
     * URL del webhook de respuesta de whatsapp-web.js
     *
     * @var string|null
     */
    protected ?string $webhookResponseUrl = null;

    /**
     * Create a new job instance.
     *
     * @param int $vendorId
     * @param string $userMessage
     * @param int|null $contactId
     * @param string|null $contactPhone
     * @param string|null $sessionId
     * @param int|null $webhookId
     * @param string|null $simulatorSessionId
     * @param bool $isRealWhatsApp
     * @param string|null $webhookResponseUrl
     */
    public function __construct(
        int $vendorId,
        string $userMessage,
        ?int $contactId = null,
        ?string $contactPhone = null,
        ?string $sessionId = null,
        ?int $webhookId = null,
        ?string $simulatorSessionId = null,
        bool $isRealWhatsApp = false,
        ?string $webhookResponseUrl = null
    ) {
        $this->vendorId = $vendorId;
        $this->userMessage = $userMessage;
        $this->contactId = $contactId;
        $this->contactPhone = $contactPhone;
        $this->sessionId = $sessionId;
        $this->webhookId = $webhookId;
        $this->simulatorSessionId = $simulatorSessionId;
        $this->isRealWhatsApp = $isRealWhatsApp;
        $this->webhookResponseUrl = $webhookResponseUrl;
    }

    /**
     * Execute the job.
     *
     * @param \App\Services\AgentEngineService $agentEngineService
     * @param \App\Services\WhatsAppService $whatsappService
     * @return void
     */
    public function handle(
        AgentEngineService $agentEngineService,
        WhatsAppService $whatsappService
    ): void {
        try {
            Log::info('ProcessWithAiAgentJob: Processing message', [
                'vendor_id' => $this->vendorId,
                'contact_id' => $this->contactId,
                'contact_phone' => $this->contactPhone,
                'message' => substr($this->userMessage, 0, 100),
                'session_id' => $this->sessionId,
            ]);

            // Crear el mensaje INCOMING en whatsapp_message_logs
            // Esto es necesario para que aparezca en el chat del vendor
            if ($this->contactId) {
                $incomingMessageLog = \App\Models\WhatsAppMessageLog::create([
                    'vendors__id' => $this->vendorId,
                    'contacts__id' => $this->contactId,
                    'message' => $this->userMessage,
                    'status' => 'received',
                    'messaged_at' => now(),
                    'is_incoming_message' => 1,
                    'wamid' => 'wamid.' . \Illuminate\Support\Str::random(30),
                ]);

                Log::info('ProcessWithAiAgentJob: Incoming message logged', [
                    'message_log_id' => $incomingMessageLog->id,
                    'contact_id' => $this->contactId,
                ]);
            }

            // Procesar el mensaje con el AI Agent
            $result = $agentEngineService->processMessage(
                vendorId: $this->vendorId,
                userMessage: $this->userMessage,
                contactId: $this->contactId,
                sessionId: $this->sessionId
            );

            // Si el procesamiento fue exitoso, enviar la respuesta por WhatsApp
            if ($result['success'] && isset($result['response'])) {
                if ($this->isRealWhatsApp) {
                    // Enviar respuesta al servidor whatsapp-web.js
                    $this->sendToWhatsAppWebBridge($result);
                } else {
                    // Enviar respuesta usando Meta API o simulador
                    $this->sendWhatsAppResponse($result, $whatsappService);
                }

                Log::info('ProcessWithAiAgentJob: Message processed successfully', [
                    'vendor_id' => $this->vendorId,
                    'contact_id' => $this->contactId,
                    'session_id' => $this->sessionId,
                    'is_real_whatsapp' => $this->isRealWhatsApp,
                    'tokens_used' => $result['tokens_used'] ?? 0,
                ]);
            } else {
                // Si falló el AI Agent, verificar si se debe usar bot tradicional
                if ($result['use_legacy_bot'] ?? false) {
                    Log::info('ProcessWithAiAgentJob: AI Agent not available, using legacy bot', [
                        'vendor_id' => $this->vendorId,
                        'error' => $result['error'] ?? 'Unknown',
                    ]);

                    // Enviar al bot tradicional
                    $this->processWithLegacyBot();
                } else {
                    Log::error('ProcessWithAiAgentJob: Failed to process message', [
                        'vendor_id' => $this->vendorId,
                        'error' => $result['error'] ?? 'Unknown',
                    ]);
                }
            }

        } catch (\Exception $e) {
            Log::error('ProcessWithAiAgentJob: Exception', [
                'vendor_id' => $this->vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Reintentar el job si es una excepción recuperable
            throw $e;
        }
    }

    /**
     * Enviar la respuesta del AI Agent por WhatsApp
     *
     * @param array $aiResult
     * @param \App\Services\WhatsAppService $whatsappService
     * @return void
     */
    protected function sendWhatsAppResponse(array $aiResult, WhatsAppService $whatsappService): void
    {
        $response = $aiResult['response'];
        $toNumber = $this->getContactPhoneNumber();

        if (!$toNumber) {
            Log::warning('ProcessWithAiAgentJob: No phone number found', [
                'vendor_id' => $this->vendorId,
                'contact_id' => $this->contactId,
            ]);
            return;
        }

        try {
            // CREAR SIEMPRE el log de mensaje en la base de datos
            // El simulador debe funcionar EXACTAMENTE igual que Meta
            $messageLog = \App\Models\WhatsAppMessageLog::create([
                'vendors__id' => $this->vendorId,
                'contacts__id' => $this->contactId,
                'message' => $response,
                'status' => 'pending',
                'messaged_at' => now(),
                'is_incoming_message' => 0,
                'wamid' => $this->simulatorSessionId ? 'sim-' . \Illuminate\Support\Str::random(30) : null,
            ]);

            if ($this->simulatorSessionId) {
                Log::info('ProcessWithAiAgentJob: Simulator mode - creating message log', [
                    'simulator_session_id' => $this->simulatorSessionId,
                    'message_log_id' => $messageLog->id,
                ]);
            }

            // Preparar opciones para enviar (incluye simulator_session_id si aplica)
            $sendOptions = [
                'simulator_session_id' => $this->simulatorSessionId,
                'simulator_phone' => $toNumber,
                'tools_executed' => $aiResult['tools_executed'] ?? null,
                'api_calls' => $aiResult['api_calls'] ?? null,
                'debug_info' => $aiResult['debug_info'] ?? null,
            ];

            // Enviar mensaje usando el servicio de WhatsApp
            $result = $whatsappService->sendTextMessage(
                $toNumber,
                $response,
                $this->vendorId,
                $sendOptions
            );

            // Actualizar el log si se envió correctamente (SIMPRE, simulador o Meta)
            if (isset($result['messages'][0]['id']) && !$this->simulatorSessionId) {
                $messageLog->update([
                    'status' => 'sent',
                    'wamid' => $result['messages'][0]['id'],
                ]);
            } else {
                // Para simulador, ya generamos un wamid fake al crear
                $messageLog->update(['status' => 'sent']);
            }

            Log::info('ProcessWithAiAgentJob: Response sent', [
                'vendor_id' => $this->vendorId,
                'contact_id' => $this->contactId,
                'simulator_mode' => $this->simulatorSessionId ? 'yes' : 'no',
                'response_length' => strlen($response),
                'wamid' => $result['messages'][0]['id'] ?? null,
            ]);

        } catch (\Exception $e) {
            Log::error('ProcessWithAiAgentJob: Failed to send message', [
                'vendor_id' => $this->vendorId,
                'contact_id' => $this->contactId,
                'simulator_mode' => $this->simulatorSessionId ? 'yes' : 'no',
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Obtener el número de teléfono del contacto
     *
     * @return string|null
     */
    protected function getContactPhoneNumber(): ?string
    {
        // Primero intentar usar el phone_number pasado directamente
        if ($this->contactPhone) {
            return $this->contactPhone;
        }

        // Si no, buscarlo en el modelo Contact
        if ($this->contactId) {
            $contact = \App\Models\Contact::find($this->contactId);
            return $contact?->phone_number ?? $contact?->wa_id;
        }

        return null;
    }

    /**
     * Procesar con el bot tradicional (fallback)
     *
     * Este método despacha el procesamiento al sistema de bots tradicionales.
     *
     * @return void
     */
    protected function processWithLegacyBot(): void
    {
        Log::info('ProcessWithAiAgentJob: Processing with legacy bot', [
            'vendor_id' => $this->vendorId,
            'contact_id' => $this->contactId,
        ]);

        try {
            // Obtener contacto
            if (!$this->contactId) {
                Log::warning('ProcessWithAiAgentJob: No contact ID for legacy bot');
                return;
            }

            $contact = \App\Models\Contact::find($this->contactId);
            if (!$contact) {
                Log::warning('ProcessWithAiAgentJob: Contact not found', [
                    'contact_id' => $this->contactId,
                ]);
                return;
            }

            // Despachar al sistema de bot replies
            // Esto permite que los bots simples respondan cuando el AI Agent falla
            \App\Jobs\ProcessBotRepliesJob::dispatch(
                $this->vendorId,
                $contact->_uid,
                $this->userMessage
            );

            Log::info('ProcessWithAiAgentJob: Legacy bot job dispatched', [
                'vendor_id' => $this->vendorId,
                'contact_uid' => $contact->_uid,
            ]);

        } catch (\Exception $e) {
            Log::error('ProcessWithAiAgentJob: Failed to process with legacy bot', [
                'vendor_id' => $this->vendorId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Enviar respuesta al servidor whatsapp-web.js
     *
     * @param array $aiResult
     * @return void
     */
    protected function sendToWhatsAppWebBridge(array $aiResult): void
    {
        $toNumber = $this->getContactPhoneNumber();

        if (!$toNumber) {
            Log::warning('ProcessWithAiAgentJob: No phone number found for WebBridge', [
                'vendor_id' => $this->vendorId,
                'contact_id' => $this->contactId,
            ]);
            return;
        }

        if (!$this->webhookResponseUrl) {
            Log::error('ProcessWithAiAgentJob: No webhook response URL configured', [
                'vendor_id' => $this->vendorId,
            ]);
            return;
        }

        try {
            $response = [
                'to' => $toNumber,
                'text' => $aiResult['response'],
                'message_id' => $this->webhookId,
            ];

            // Usar guzzle para enviar respuesta
            $guzzle = new \GuzzleHttp\Client([
                'timeout' => 30,
                'verify' => false,
            ]);

            $guzzleResponse = $guzzle->post($this->webhookResponseUrl, [
                'json' => $response,
            ]);

            Log::info('ProcessWithAiAgentJob: Response sent to WhatsApp WebBridge', [
                'vendor_id' => $this->vendorId,
                'contact_id' => $this->contactId,
                'to' => $toNumber,
                'status' => $guzzleResponse->getStatusCode(),
            ]);

        } catch (\Exception $e) {
            Log::error('ProcessWithAiAgentJob: Failed to send to WebBridge', [
                'vendor_id' => $this->vendorId,
                'contact_id' => $this->contactId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get the unique ID for the job.
     *
     * @return string
     */
    public function uniqueId(): string
    {
        return 'ai-agent-' . $this->vendorId . '-' . ($this->contactId ?? 'unknown') . '-' . ($this->sessionId ?? 'new');
    }

    /**
     * Handle a job failure.
     *
     * @param \Exception $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessWithAiAgentJob: Job failed', [
            'vendor_id' => $this->vendorId,
            'contact_id' => $this->contactId,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }
}
