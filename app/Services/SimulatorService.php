<?php

namespace App\Services;

use App\Models\SimulatorSession;
use App\Models\SimulatorMessage;
use App\Models\Contact;
use App\Models\WhatsAppWebhook;
use App\Models\AiAgent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SimulatorService
{
    /**
     * Create a new simulator session for a vendor
     */
    public function createSession(int $vendorId, ?int $createdBy = null, ?string $phone = null, ?string $customerName = null): SimulatorSession
    {
        // Use provided phone or generate a unique simulated phone number
        $simulatedPhone = $phone ?? $this->generateSimulatedPhoneNumber();

        // Get vendor's AI Agent configuration for metadata
        $aiAgent = AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', true)
            ->where('status', 1)
            ->first();

        $metadata = [
            'vendor_name' => \App\Models\Vendor::find($vendorId)?->title ?? 'Unknown',
            'ai_agent' => $aiAgent?->toArray() ?? null,
            'industry_type' => $aiAgent?->industry_type ?? null,
            'has_api_configured' => !empty($aiAgent?->external_api_url),
            'customer_name' => $customerName,
        ];

        $session = SimulatorSession::create([
            'vendors__id' => $vendorId,
            'created_by' => $createdBy,
            'session_id' => $this->generateSessionId(),
            'simulated_phone_number' => $simulatedPhone,
            'status' => 'active',
            'metadata' => $metadata,
            'last_message_at' => now(),
        ]);

        Log::info('Simulator session created', [
            'session_id' => $session->session_id,
            'vendor_id' => $vendorId,
            'simulated_phone' => $simulatedPhone,
            'customer_name' => $customerName,
        ]);

        return $session;
    }

    /**
     * Send a message from the simulator to the AI Agent
     * This creates a Meta webhook payload and processes it through the existing system
     *
     * El simulador debe ser "tonto" como Meta - solo crea el webhook.
     * El contacto será creado por ProcessWhatsAppWebhooks::extractContactId()
     * o SimulatorController::processWebhookSynchronously()
     */
    public function sendMessageToAgent(string $sessionId, string $message): array
    {
        $session = SimulatorSession::where('session_id', $sessionId)->firstOrFail();

        // 1. Create incoming message record
        $simulatorMessage = SimulatorMessage::createIncoming(
            $session->id,
            $message,
            'text'
        );

        // 2. Get customer name from metadata
        $customerName = $session->metadata['customer_name'] ?? null;

        // 3. Create Meta webhook payload (IDENTICAL to real WhatsApp)
        $webhookPayload = $this->createMetaWebhookPayload(
            $session->simulated_phone_number,
            $message,
            $session->vendor,
            $customerName
        );

        // 4. Create webhook record with simulator flag
        $webhook = WhatsAppWebhook::create([
            'vendors__id' => $session->vendors__id,
            'payload' => $webhookPayload,
            'headers' => [
                'X-Simulator-Mode' => 'true',
                'X-Simulator-Session-Id' => $session->session_id,
            ],
            'status' => 'pending',
        ]);

        // 5. Update session
        $session->updateLastMessageAt();

        Log::info('Simulator message sent to AI Agent', [
            'session_id' => $session->session_id,
            'vendor_id' => $session->vendors__id,
            'simulator_message_id' => $simulatorMessage->id,
            'webhook_id' => $webhook->id,
            'customer_name' => $customerName,
        ]);

        // NO retornamos contact_id - será creado por el procesador del webhook
        return [
            'success' => true,
            'session_id' => $session->session_id,
            'simulator_message_id' => $simulatorMessage->id,
            'webhook_id' => $webhook->id,
            'simulated_phone' => $session->simulated_phone_number,
        ];
    }

    /**
     * Record outgoing message from AI Agent (intercepted from WhatsAppService)
     */
    public function recordOutgoingMessage(
        string $sessionId,
        string $message,
        ?array $toolsExecuted = null,
        ?array $apiCalls = null,
        ?array $debugInfo = null
    ): SimulatorMessage {
        $session = SimulatorSession::where('session_id', $sessionId)->firstOrFail();

        $simulatorMessage = SimulatorMessage::createOutgoing(
            $session->id,
            $message,
            $toolsExecuted,
            $apiCalls,
            $debugInfo
        );

        $session->updateLastMessageAt();

        Log::info('Simulator outgoing message recorded', [
            'session_id' => $session->session_id,
            'simulator_message_id' => $simulatorMessage->id,
        ]);

        return $simulatorMessage;
    }

    /**
     * Get session history for chat display
     */
    public function getSessionHistory(string $sessionId): array
    {
        $session = SimulatorSession::where('session_id', $sessionId)
            ->with(['messages', 'vendor', 'vendor.aiAgent'])
            ->firstOrFail();

        return [
            'session' => [
                'id' => $session->id,
                'session_id' => $session->session_id,
                'simulated_phone' => $session->simulated_phone_number,
                'status' => $session->status,
                'vendor_name' => $session->vendor->title ?? 'Unknown',
                'ai_agent' => $session->vendor->aiAgent?->name ?? 'None',
                'industry_type' => $session->vendor->aiAgent?->industry_type ?? 'none',
                'created_at' => $session->created_at->toIso8601String(),
                'last_message_at' => $session->last_message_at?->toIso8601String(),
            ],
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
        ];
    }

    /**
     * Clear session messages
     */
    public function clearSessionMessages(string $sessionId): void
    {
        $session = SimulatorSession::where('session_id', $sessionId)->firstOrFail();
        $session->messages()->delete();
        $session->update(['last_message_at' => null]);

        Log::info('Simulator session messages cleared', [
            'session_id' => $session->session_id,
        ]);
    }

    /**
     * End session
     */
    public function endSession(string $sessionId): void
    {
        $session = SimulatorSession::where('session_id', $sessionId)->firstOrFail();
        $session->markAsCompleted();

        Log::info('Simulator session ended', [
            'session_id' => $session->session_id,
        ]);
    }

    /**
     * Check if a webhook is from simulator mode
     */
    public static function isSimulatorMode(array $headers): bool
    {
        return isset($headers['X-Simulator-Mode'])
            && $headers['X-Simulator-Mode'] === 'true';
    }

    /**
     * Get simulator session ID from headers
     */
    public static function getSimulatorSessionId(array $headers): ?string
    {
        return $headers['X-Simulator-Session-Id'] ?? null;
    }

    /**
     * Generate a Meta webhook payload (IDENTICAL to real WhatsApp)
     */
    protected function createMetaWebhookPayload(
        string $simulatedPhone,
        string $message,
        $vendor,
        ?string $customerName = null
    ): array {
        $phoneNumberId = getVendorSettings('current_phone_number_id', null, null, $vendor->_id);
        $businessAccountId = getVendorSettings('whatsapp_business_account_id', null, null, $vendor->_id);

        return [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'id' => $businessAccountId,
                    'changes' => [
                        [
                            'value' => [
                                'messaging_product' => 'whatsapp',
                                'metadata' => [
                                    'display_phone_number' => $simulatedPhone,
                                    'phone_number_id' => $phoneNumberId,
                                ],
                                'contacts' => [
                                    [
                                        'profile' => [
                                            'name' => $customerName ?? 'Simulator User',
                                        ],
                                        'wa_id' => $simulatedPhone,
                                    ]
                                ],
                                'messages' => [
                                    [
                                        'from' => $simulatedPhone,
                                        'id' => 'wamid.' . Str::random(40) . ',',
                                        'timestamp' => (string) time(),
                                        'text' => [
                                            'body' => $message,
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
     * Generate unique session ID
     */
    protected function generateSessionId(): string
    {
        return 'sim-' . Str::random(16) . '-' . time();
    }

    /**
     * Generate simulated phone number
     */
    protected function generateSimulatedPhoneNumber(): string
    {
        // Use a range that won't conflict with real numbers
        // 549351 + random 7 digits starting with 0000xxx for simulator
        return '549351' . str_pad((string) rand(1, 9999), 7, '0', STR_PAD_LEFT);
    }

    /**
     * Get active sessions for a vendor
     */
    public function getVendorActiveSessions(int $vendorId): array
    {
        return SimulatorSession::byVendor($vendorId)
            ->active()
            ->with(['messages' => function ($query) {
                $query->latest()->limit(5);
            }])
            ->get()
            ->toArray();
    }

    /**
     * Get all vendors with AI Agents for simulator selection
     */
    public function getVendorsForSimulator(): array
    {
        return \App\Models\Vendor::with('aiAgent')
            ->whereHas('aiAgent', function ($query) {
                $query->where('is_active', true)
                    ->where('status', 1);
            })
            ->get()
            ->map(function ($vendor) {
                return [
                    'id' => $vendor->_id,
                    'name' => $vendor->title,
                    'slug' => $vendor->slug,
                    'ai_agent' => [
                        'name' => $vendor->aiAgent?->name,
                        'industry_type' => $vendor->aiAgent?->industry_type,
                        'is_active' => $vendor->aiAgent?->is_active,
                    ],
                ];
            })
            ->toArray();
    }
}
