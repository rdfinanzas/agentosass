<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\SimulatorService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SimulatorController extends Controller
{
    protected SimulatorService $simulatorService;

    public function __construct(SimulatorService $simulatorService)
    {
        $this->simulatorService = $simulatorService;
    }

    /**
     * Show the AI Simulator view
     */
    public function index()
    {
        // Get current vendor's credits info
        $vendorId = getVendorId();
        $creditsInfo = app(\App\Services\SimulatorUsageService::class)->getCreditsInfo($vendorId);

        return view('central.dashboard.simulator', [
            'creditsInfo' => $creditsInfo,
            'vendorId' => $vendorId,
        ]);
    }

    /**
     * Get current vendor's simulator credits info
     */
    public function getCreditsInfo(): JsonResponse
    {
        try {
            $vendorId = getVendorId();
            $creditsInfo = app(\App\Services\SimulatorUsageService::class)->getCreditsInfo($vendorId);

            return response()->json([
                'success' => true,
                'data' => $creditsInfo,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get list of vendors with AI Agents for simulator selection
     * For vendor-console, returns only current vendor's AI Agents
     */
    public function getVendors(): JsonResponse
    {
        try {
            $vendorId = getVendorId();

            // Get current vendor's AI Agents
            $agents = \App\Models\VendorAiAgent::where('vendors__id', $vendorId)
                ->where('status', 1)
                ->get(['_id', 'name', 'agent_type', 'description', '_uid']);

            return response()->json([
                'success' => true,
                'data' => [
                    'vendors__id' => $vendorId,
                    'agents' => $agents,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create a new simulator session
     * For vendor-console, uses current vendor and checks plan limits
     */
    public function createSession(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'phone' => 'nullable|string|max:20',
                'customer_name' => 'nullable|string|max:100',
            ]);

            $vendorId = getVendorId();
            $userId = auth()->id();

            // Check if vendor has enough credits
            $simulatorUsage = app(\App\Services\SimulatorUsageService::class);
            $creditsInfo = $simulatorUsage->getCreditsInfo($vendorId);

            if ($creditsInfo['is_exhausted']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Has exhausted your monthly simulator credits (' . $creditsInfo['limit'] . ' tokens). Please upgrade your plan.',
                ], 403);
            }

            // Create session for current vendor
            $session = $this->simulatorService->createSession(
                $vendorId,
                $userId,
                $request->phone,
                $request->customer_name
            );

            // Increment session count
            $simulatorUsage->incrementSessionCount($vendorId);

            return response()->json([
                'success' => true,
                'data' => [
                    'session_id' => $session->session_id,
                    'id' => $session->id,
                    'simulated_phone' => $session->simulated_phone_number,
                    'credits_remaining' => $creditsInfo['remaining'],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Send a message from simulator to AI Agent
     *
     * This method simulates the EXACT same flow as Meta webhooks:
     * 1. Creates a webhook identical to Meta's
     * 2. Processes it using the SAME pipeline as real WhatsApp messages
     * 3. Returns the response
     */
    public function sendMessage(Request $request): JsonResponse  {
        try {
            $request->validate([
                'session_id' => 'required|string',
                'message' => 'required|string|max:5000',
            ]);

            // Get the session
            $session = \App\Models\SimulatorSession::where('session_id', $request->session_id)->firstOrFail();

            // 1. Create webhook EXACTLY like Meta does (SimulatorService already does this)
            $webhookResult = $this->simulatorService->sendMessageToAgent(
                $request->session_id,
                $request->message
            );

            // 2. Get the created webhook
            $webhook = \App\Models\WhatsAppWebhook::find($webhookResult['webhook_id']);

            if (!$webhook) {
                throw new \Exception('Failed to create webhook');
            }

            // 3. Process the webhook using THE SAME pipeline as Meta webhooks
            // This is identical to ProcessWhatsAppWebhooks::processWithAiAgent
            // but runs synchronously for the simulator
            // El contact_id será creado por processWebhookSynchronously usando extractContactId()
            $response = $this->processWebhookSynchronously(
                $webhook,
                $session->vendors__id
            );

            // 4. Return both messages (incoming and outgoing)
            if ($response['success']) {
                // Get the messages that were just created
                $messages = \App\Models\SimulatorMessage::where('simulator_session_id', $session->id)
                    ->orderBy('created_at', 'asc')
                    ->get();

                return response()->json([
                    'success' => true,
                    'data' => [
                        'messages' => $messages->map(function ($msg) {
                            return [
                                'id' => $msg->id,
                                'direction' => $msg->direction,
                                'content' => $msg->message_content,
                                'type' => $msg->message_type,
                                'tools_executed' => $msg->tools_executed,
                                'api_calls' => $msg->api_calls,
                                'intention_detected' => $msg->intention_detected,
                                'debug_info' => $msg->debug_info,
                                'created_at' => $msg->created_at->toIso8601String(),
                            ];
                        })->toArray(),
                    ],
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $response['error'] ?? 'Failed to process message',
            ], 500);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process webhook synchronously (same pipeline as ProcessWhatsAppWebhooks)
     *
     * This method replicates the EXACT flow that real Meta webhooks go through,
     * but runs synchronously for the simulator instead of dispatching a job.
     *
     * Usa el MISMO extractContactId() que ProcessWhatsAppWebhooks que crea
     * el contacto si no existe (lógica Source3).
     */
    protected function processWebhookSynchronously(\App\Models\WhatsAppWebhook $webhook, int $vendorId): array
    {
        try {
            // Extract information from webhook payload (same as Meta)
            $payload = $webhook->payload;
            $userMessage = $this->extractUserMessage($payload);
            $contactPhone = $this->extractPhoneNumber($payload);

            // Usar extractContactId que CREA el contacto si no existe (como en Source3)
            $contactId = $this->extractContactId($payload, $vendorId, $contactPhone);

            // Get simulator session ID
            $simulatorSessionId = $webhook->headers['X-Simulator-Session-Id'] ?? null;

            // Create or get conversation session ID
            $sessionId = $this->extractOrCreateSession($payload, $contactId);

            // ============================================
            // CREAR MENSAJE INCOMING en whatsapp_message_logs
            // Esto es necesario para que aparezca en el chat del vendor
            // ============================================
            if ($contactId) {
                \App\Models\WhatsAppMessageLog::create([
                    'vendors__id' => $vendorId,
                    'contacts__id' => $contactId,
                    'message' => $userMessage,
                    'status' => 'received',
                    'messaged_at' => now(),
                    'is_incoming_message' => 1,
                    'wamid' => 'wamid.' . \Illuminate\Support\Str::random(30),
                ]);
            }

            // Process with AI Agent (synchronous - same as ProcessWithAiAgentJob)
            $agentEngine = app(\App\Services\AgentEngineService::class);
            $result = $agentEngine->processMessage(
                vendorId: $vendorId,
                userMessage: $userMessage,
                contactId: $contactId,
                sessionId: $sessionId
            );

            if ($result['success'] && isset($result['response'])) {
                // ============================================
                // CREAR MENSAJE OUTGOING en whatsapp_message_logs
                // ============================================
                if ($contactId) {
                    $messageLog = \App\Models\WhatsAppMessageLog::create([
                        'vendors__id' => $vendorId,
                        'contacts__id' => $contactId,
                        'message' => $result['response'],
                        'status' => 'sent',
                        'messaged_at' => now(),
                        'is_incoming_message' => 0,
                        'wamid' => 'sim-' . \Illuminate\Support\Str::random(30),
                    ]);
                }

                // Record the response in simulator (same as WhatsAppService::sendToSimulator)
                if ($simulatorSessionId) {
                    $this->simulatorService->recordOutgoingMessage(
                        $simulatorSessionId,
                        $result['response'],
                        $result['tools_executed'] ?? null,
                        $result['api_calls'] ?? null,
                        $result['debug_info'] ?? null
                    );
                }

                // Delete the webhook after processing (same as ProcessWhatsAppWebhooks)
                $webhook->delete();

                return [
                    'success' => true,
                    'message' => $result['response'],
                    'debug_info' => $result['debug_info'] ?? null,
                    'tools_executed' => $result['tools_executed'] ?? null,
                    'api_calls' => $result['api_calls'] ?? null,
                ];
            }

            return [
                'success' => false,
                'error' => $result['error'] ?? 'AI Agent failed to respond',
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Extract user message from Meta webhook payload
     */
    protected function extractUserMessage(array $payload): string
    {
        if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0]['text']['body'])) {
            return $payload['entry'][0]['changes'][0]['value']['messages'][0]['text']['body'];
        }

        if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0]['type'])) {
            $type = $payload['entry'][0]['changes'][0]['value']['messages'][0]['type'];
            return "[Message type: {$type}]";
        }

        return '';
    }

    /**
     * Extract phone number from Meta webhook payload
     */
    protected function extractPhoneNumber(array $payload): ?string
    {
        if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0]['from'])) {
            return $payload['entry'][0]['changes'][0]['value']['messages'][0]['from'];
        }

        return null;
    }

    /**
     * Extract contact ID from Meta webhook payload
     *
     * Basado en Source3 (WhatsAppServiceEngine.php:3257-3287)
     * Crea el contacto si no existe.
     * MISMA lógica que ProcessWhatsAppWebhooks::extractContactId()
     */
    protected function extractContactId(array $payload, int $vendorId, ?string $phone): ?int
    {
        if (!$phone) {
            return null;
        }

        // 1. Buscar contacto por wa_id y vendor
        $contact = \App\Models\Contact::where('vendors__id', $vendorId)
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

        $contact = \App\Models\Contact::create([
            'vendors__id' => $vendorId,
            '_uid' => \YesSecurity::generateUid(),
            'wa_id' => $phone,
            'first_name' => $nameParts[0] ?? 'Cliente',
            'last_name' => $nameParts[1] ?? '',
            'status' => 1,
        ]);

        return $contact->_id;
    }

    /**
     * Extract profile name from Meta webhook payload
     */
    protected function extractProfileName(array $payload): ?string
    {
        if (isset($payload['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name'])) {
            return $payload['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name'];
        }

        return null;
    }

    /**
     * Extract or create conversation session ID
     */
    protected function extractOrCreateSession(array $payload, ?int $contactId): string
    {
        if ($contactId) {
            $conversation = \App\Models\AiAgentConversation::where('contacts__id', $contactId)
                ->where('status', 'active')
                ->orderBy('last_message_at', 'desc')
                ->first();

            if ($conversation) {
                return $conversation->session_id;
            }
        }

        return \YesSecurity::generateUid() . '-' . time();
    }

    /**
     * Get session history (messages)
     */
    public function getSessionHistory(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'session_id' => 'required|string',
            ]);

            $history = $this->simulatorService->getSessionHistory($request->session_id);

            return response()->json([
                'success' => true,
                'data' => $history,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Poll for new messages (for real-time updates without WebSocket)
     */
    public function pollMessages(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'session_id' => 'required|string',
                'last_message_id' => 'nullable|integer',
            ]);

            $session = \App\Models\SimulatorSession::where('session_id', $request->session_id)
                ->with(['messages' => function ($query) use ($request) {
                    if ($request->last_message_id) {
                        $query->where('id', '>', $request->last_message_id);
                    }
                    $query->orderBy('created_at', 'asc');
                }])
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => [
                    'messages' => $session->messages->map(function ($msg) {
                        return [
                            'id' => $msg->id,
                            'direction' => $msg->direction,
                            'content' => $msg->message_content,
                            'type' => $msg->message_type,
                            'tools_executed' => $msg->tools_executed,
                            'api_calls' => $msg->api_calls,
                            'intention_detected' => $msg->intention_detected,
                            'debug_info' => $msg->debug_info,
                            'created_at' => $msg->created_at->toIso8601String(),
                        ];
                    })->toArray(),
                    'session_status' => $session->status,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Clear session messages
     */
    public function clearSession(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'session_id' => 'required|string',
            ]);

            $this->simulatorService->clearSessionMessages($request->session_id);

            return response()->json([
                'success' => true,
                'message' => 'Session cleared successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * End session
     */
    public function endSession(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'session_id' => 'required|string',
            ]);

            $this->simulatorService->endSession($request->session_id);

            return response()->json([
                'success' => true,
                'message' => 'Session ended successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
