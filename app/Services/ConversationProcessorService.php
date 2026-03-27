<?php

namespace App\Services;

use App\Models\InstagramContact;
use App\Models\MessengerContact;
use App\Models\InstagramMessageLog;
use App\Models\MessengerMessageLog;
use App\Models\VendorSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

/**
 * Conversation Processor Service
 *
 * Procesa mensajes entrantes desde webhooks de Instagram y Messenger.
 * Guarda los mensajes en la base de datos y dispara respuestas del IA Agent si está configurado.
 *
 * @package App\Services
 */
class ConversationProcessorService
{
    protected AgentEngineService $agentEngineService;
    protected MetaPlatformService $metaPlatformService;

    public function __construct(
        AgentEngineService $agentEngineService,
        MetaPlatformService $metaPlatformService
    ) {
        $this->agentEngineService = $agentEngineService;
        $this->metaPlatformService = $metaPlatformService;
    }

    /**
     * Procesa un mensaje entrante desde cualquier canal
     *
     * @param array $messageData Datos del mensaje con estructura:
     *                           - channel: 'instagram' | 'messenger'
     *                           - sender_id: ID del remitente
     *                           - recipient_id: ID del destinatario
     *                           - message: Texto del mensaje
     *                           - attachments: Array de adjuntos
     *                           - timestamp: Timestamp del mensaje
     * @return array Resultado del procesamiento
     */
    public function processMessage(array $messageData): array
    {
        try {
            $channel = $messageData['channel'] ?? null;

            if (!$channel) {
                Log::warning('ConversationProcessor: Missing channel in messageData', $messageData);
                return ['success' => false, 'error' => 'Missing channel'];
            }

            // Identificar el vendor correspondiente
            $vendorId = $this->identifyVendorFromMessage($messageData);

            if (!$vendorId) {
                Log::warning('ConversationProcessor: Could not identify vendor for message', $messageData);
                return ['success' => false, 'error' => 'Vendor not identified'];
            }

            // Procesar según el canal
            return match ($channel) {
                'instagram' => $this->processInstagramMessage($messageData, $vendorId),
                'messenger' => $this->processMessengerMessage($messageData, $vendorId),
                default => ['success' => false, 'error' => 'Unknown channel'],
            };

        } catch (\Exception $e) {
            Log::error('ConversationProcessor: Error processing message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'messageData' => $messageData,
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Procesa un mensaje de Instagram
     *
     * @param array $messageData
     * @param int $vendorId
     * @return array
     */
    public function processInstagramMessage(array $messageData, int $vendorId): array
    {
        $senderId = $messageData['sender_id'] ?? null;
        $messageText = $messageData['message'] ?? null;
        $timestamp = $messageData['timestamp'] ?? now()->timestamp;

        if (!$senderId) {
            return ['success' => false, 'error' => 'Missing sender_id'];
        }

        // Buscar o crear el contacto de Instagram
        $contact = $this->findOrCreateInstagramContact($senderId, $vendorId);

        // Guardar el mensaje en el log
        $this->saveInstagramMessage($messageData, $contact->id, $vendorId);

        // Disparar respuesta del IA Agent si está configurado
        $aiResponse = $this->triggerAiAgentResponse($contact->id, 'instagram', $vendorId, $messageText);

        return [
            'success' => true,
            'contact_id' => $contact->id,
            'ai_response' => $aiResponse,
        ];
    }

    /**
     * Procesa un mensaje de Messenger
     *
     * @param array $messageData
     * @param int $vendorId
     * @return array
     */
    public function processMessengerMessage(array $messageData, int $vendorId): array
    {
        $senderId = $messageData['sender_id'] ?? null;
        $messageText = $messageData['message'] ?? null;
        $timestamp = $messageData['timestamp'] ?? now()->timestamp;

        if (!$senderId) {
            return ['success' => false, 'error' => 'Missing sender_id'];
        }

        // Buscar o crear el contacto de Messenger
        $contact = $this->findOrCreateMessengerContact($senderId, $vendorId);

        // Guardar el mensaje en el log
        $this->saveMessengerMessage($messageData, $contact->id, $vendorId);

        // Disparar respuesta del IA Agent si está configurado
        $aiResponse = $this->triggerAiAgentResponse($contact->id, 'messenger', $vendorId, $messageText);

        return [
            'success' => true,
            'contact_id' => $contact->id,
            'ai_response' => $aiResponse,
        ];
    }

    /**
     * Busca o crea un contacto de Instagram
     *
     * @param string $senderId ID de Instagram del remitente
     * @param int $vendorId ID del vendor
     * @return InstagramContact
     */
    public function findOrCreateInstagramContact(string $senderId, int $vendorId): InstagramContact
    {
        $contact = InstagramContact::where('vendors__id', $vendorId)
            ->where('instagram_id', $senderId)
            ->first();

        if (!$contact) {
            $contact = InstagramContact::create([
                'vendors__id' => $vendorId,
                'uid' => 'ig_' . Str::uuid()->toString(),
                'instagram_id' => $senderId,
                'username' => null, // Se puede actualizar con información de la API de Instagram
                'full_name' => "Instagram User {$senderId}",
                'profile_pic_url' => null,
                'bio' => null,
                'phone_number' => null,
                'email' => null,
                'last_message_at' => now(),
            ]);

            Log::info('ConversationProcessor: Created new Instagram contact', [
                'contact_id' => $contact->id,
                'instagram_id' => $senderId,
                'vendor_id' => $vendorId,
            ]);
        } else {
            // Actualizar last_message_at
            $contact->update(['last_message_at' => now()]);
        }

        return $contact;
    }

    /**
     * Busca o crea un contacto de Messenger
     *
     * @param string $senderId ID de Messenger del remitente
     * @param int $vendorId ID del vendor
     * @return MessengerContact
     */
    public function findOrCreateMessengerContact(string $senderId, int $vendorId): MessengerContact
    {
        $contact = MessengerContact::where('vendors__id', $vendorId)
            ->where('messenger_id', $senderId)
            ->first();

        if (!$contact) {
            $contact = MessengerContact::create([
                'vendors__id' => $vendorId,
                'uid' => 'msg_' . Str::uuid()->toString(),
                'messenger_id' => $senderId,
                'full_name' => "Messenger User {$senderId}",
                'profile_pic_url' => null,
                'phone_number' => null,
                'email' => null,
                'last_message_at' => now(),
            ]);

            Log::info('ConversationProcessor: Created new Messenger contact', [
                'contact_id' => $contact->id,
                'messenger_id' => $senderId,
                'vendor_id' => $vendorId,
            ]);
        } else {
            // Actualizar last_message_at
            $contact->update(['last_message_at' => now()]);
        }

        return $contact;
    }

    /**
     * Guarda un mensaje de Instagram en el log
     *
     * @param array $messageData
     * @param int $contactId ID del contacto de Instagram
     * @param int $vendorId ID del vendor
     * @return InstagramMessageLog
     */
    public function saveInstagramMessage(array $messageData, int $contactId, int $vendorId): InstagramMessageLog
    {
        $messageText = $messageData['message'] ?? null;
        $attachments = $messageData['attachments'] ?? [];
        $timestamp = $messageData['timestamp'] ?? now()->timestamp;

        // Determinar el tipo de mensaje
        $messageType = 'text';
        $attachmentUrl = null;

        if (!empty($attachments)) {
            $firstAttachment = $attachments[0] ?? [];
            $attachmentType = $firstAttachment['type'] ?? null;

            if ($attachmentType === 'image' || $attachmentType === 'video' || $attachmentType === 'audio' || $attachmentType === 'file') {
                $messageType = $attachmentType;
                $attachmentUrl = $firstAttachment['payload']['url'] ?? null;
            }
        }

        $messageLog = InstagramMessageLog::create([
            'vendors__id' => $vendorId,
            'uid' => 'igmsg_' . Str::uuid()->toString(),
            'instagram_contacts__id' => $contactId,
            'is_incoming_message' => true,
            'message' => $messageText,
            'message_type' => $messageType,
            'attachment_url' => $attachmentUrl,
            'status' => 'received',
            'messaged_at' => Carbon::createFromTimestamp($timestamp),
            '__data' => [
                'raw_payload' => $messageData,
            ],
        ]);

        Log::info('ConversationProcessor: Saved Instagram message', [
            'message_log_id' => $messageLog->id,
            'contact_id' => $contactId,
            'vendor_id' => $vendorId,
        ]);

        return $messageLog;
    }

    /**
     * Guarda un mensaje de Messenger en el log
     *
     * @param array $messageData
     * @param int $contactId ID del contacto de Messenger
     * @param int $vendorId ID del vendor
     * @return MessengerMessageLog
     */
    public function saveMessengerMessage(array $messageData, int $contactId, int $vendorId): MessengerMessageLog
    {
        $messageText = $messageData['message'] ?? null;
        $attachments = $messageData['attachments'] ?? [];
        $timestamp = $messageData['timestamp'] ?? now()->timestamp;

        // Determinar el tipo de mensaje
        $messageType = 'text';
        $attachmentUrl = null;

        if (!empty($attachments)) {
            $firstAttachment = $attachments[0] ?? [];
            $attachmentType = $firstAttachment['type'] ?? null;

            if ($attachmentType === 'image' || $attachmentType === 'video' || $attachmentType === 'audio' || $attachmentType === 'file') {
                $messageType = $attachmentType;
                $attachmentUrl = $firstAttachment['payload']['url'] ?? null;
            }
        }

        $messageLog = MessengerMessageLog::create([
            'vendors__id' => $vendorId,
            'uid' => 'msgmsg_' . Str::uuid()->toString(),
            'messenger_contacts__id' => $contactId,
            'is_incoming_message' => true,
            'message' => $messageText,
            'message_type' => $messageType,
            'attachment_url' => $attachmentUrl,
            'status' => 'received',
            'messaged_at' => Carbon::createFromTimestamp($timestamp),
            '__data' => [
                'raw_payload' => $messageData,
            ],
        ]);

        Log::info('ConversationProcessor: Saved Messenger message', [
            'message_log_id' => $messageLog->id,
            'contact_id' => $contactId,
            'vendor_id' => $vendorId,
        ]);

        return $messageLog;
    }

    /**
     * Dispara una respuesta del IA Agent si está configurado
     *
     * @param int $contactId ID del contacto
     * @param string $channel Canal: 'instagram' | 'messenger'
     * @param int $vendorId ID del vendor
     * @param string|null $userMessage Mensaje del usuario (opcional)
     * @return array|null Respuesta del IA Agent o null si no está configurado
     */
    public function triggerAiAgentResponse(int $contactId, string $channel, int $vendorId, ?string $userMessage = null): ?array
    {
        try {
            // Verificar si el vendor tiene AI Agents habilitados
            $aiAgentsEnabled = VendorSettings::where('vendors__id', $vendorId)
                ->where('name', 'enable_ai_agents')
                ->where('value', '1')
                ->exists();

            if (!$aiAgentsEnabled) {
                Log::debug('ConversationProcessor: AI Agents not enabled for vendor', [
                    'vendor_id' => $vendorId,
                ]);
                return null;
            }

            // Procesar el mensaje con el Agent Engine
            // Usamos el contact_id como identificador del contacto
            $result = $this->agentEngineService->processMessage(
                vendorId: $vendorId,
                userMessage: $userMessage ?? '',
                contactId: (string) $contactId,
                sessionId: "{$channel}_{$contactId}"
            );

            if (!$result['success'] ?? false) {
                Log::warning('ConversationProcessor: AI Agent processing failed', [
                    'vendor_id' => $vendorId,
                    'contact_id' => $contactId,
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
                return null;
            }

            $aiResponseText = $result['response'] ?? null;

            if (!$aiResponseText) {
                Log::warning('ConversationProcessor: AI Agent returned empty response', [
                    'vendor_id' => $vendorId,
                    'contact_id' => $contactId,
                ]);
                return null;
            }

            // Enviar la respuesta a través del canal correspondiente
            $this->sendAiResponseViaChannel($channel, $contactId, $vendorId, $aiResponseText);

            return [
                'success' => true,
                'response' => $aiResponseText,
            ];

        } catch (\Exception $e) {
            Log::error('ConversationProcessor: Error triggering AI Agent response', [
                'vendor_id' => $vendorId,
                'contact_id' => $contactId,
                'channel' => $channel,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return null;
        }
    }

    /**
     * Envía una respuesta del IA a través del canal correspondiente
     *
     * @param string $channel Canal: 'instagram' | 'messenger'
     * @param int $contactId ID del contacto
     * @param int $vendorId ID del vendor
     * @param string $message Mensaje a enviar
     * @return void
     */
    protected function sendAiResponseViaChannel(string $channel, int $contactId, int $vendorId, string $message): void
    {
        try {
            // Obtener el contacto según el canal
            $contact = match ($channel) {
                'instagram' => InstagramContact::find($contactId),
                'messenger' => MessengerContact::find($contactId),
                default => null,
            };

            if (!$contact) {
                Log::warning('ConversationProcessor: Contact not found for AI response', [
                    'channel' => $channel,
                    'contact_id' => $contactId,
                ]);
                return;
            }

            // Obtener configuración de Meta del vendor
            $accessToken = VendorSettings::where('vendors__id', $vendorId)
                ->where('name', 'meta_access_token')
                ->first()?->value;

            if (!$accessToken) {
                Log::warning('ConversationProcessor: No Meta access token configured for vendor', [
                    'vendor_id' => $vendorId,
                ]);
                return;
            }

            $metaService = new MetaPlatformService($accessToken);

            // Enviar según el canal
            if ($channel === 'instagram') {
                $igBusinessId = VendorSettings::where('vendors__id', $vendorId)
                    ->where('name', 'instagram_business_account_id')
                    ->first()?->value;

                if ($igBusinessId) {
                    $metaService->sendInstagramMessage(
                        $igBusinessId,
                        $contact->instagram_id,
                        $message
                    );

                    // Guardar el mensaje enviado en el log
                    InstagramMessageLog::create([
                        'vendors__id' => $vendorId,
                        'uid' => 'igmsg_' . Str::uuid()->toString(),
                        'instagram_contacts__id' => $contactId,
                        'is_incoming_message' => false,
                        'message' => $message,
                        'message_type' => 'text',
                        'status' => 'sent',
                        'messaged_at' => now(),
                        '__data' => [
                            'ai_generated' => true,
                        ],
                    ]);

                    Log::info('ConversationProcessor: AI response sent via Instagram', [
                        'contact_id' => $contactId,
                        'vendor_id' => $vendorId,
                    ]);
                }
            } elseif ($channel === 'messenger') {
                $pageId = VendorSettings::where('vendors__id', $vendorId)
                    ->where('name', 'facebook_page_id')
                    ->first()?->value;

                if ($pageId) {
                    $metaService->sendMessengerMessage(
                        $pageId,
                        $contact->messenger_id,
                        $message
                    );

                    // Guardar el mensaje enviado en el log
                    MessengerMessageLog::create([
                        'vendors__id' => $vendorId,
                        'uid' => 'msgmsg_' . Str::uuid()->toString(),
                        'messenger_contacts__id' => $contactId,
                        'is_incoming_message' => false,
                        'message' => $message,
                        'message_type' => 'text',
                        'status' => 'sent',
                        'messaged_at' => now(),
                        '__data' => [
                            'ai_generated' => true,
                        ],
                    ]);

                    Log::info('ConversationProcessor: AI response sent via Messenger', [
                        'contact_id' => $contactId,
                        'vendor_id' => $vendorId,
                    ]);
                }
            }

        } catch (\Exception $e) {
            Log::error('ConversationProcessor: Error sending AI response via channel', [
                'channel' => $channel,
                'contact_id' => $contactId,
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Identifica el vendor correspondiente desde los datos del mensaje
     *
     * Actualmente devuelve el primer vendor activo.
     * En una implementación completa, se puede usar el recipient_id para mapear al vendor.
     *
     * @param array $messageData
     * @return int|null ID del vendor o null si no se puede identificar
     */
    protected function identifyVendorFromMessage(array $messageData): ?int
    {
        // TODO: Implementar mapeo de recipient_id a vendor_id
        // Por ahora, devuelve el primer vendor activo
        $vendor = \App\Models\Vendor::where('status', 'active')
            ->orderBy('_id', 'asc')
            ->first();

        return $vendor?->_id;
    }
}
