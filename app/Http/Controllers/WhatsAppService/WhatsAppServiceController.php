<?php

namespace App\Http\Controllers\WhatsAppService;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppServiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppServiceController extends Controller
{
    protected $whatsAppServiceService;

    public function __construct(WhatsAppServiceService $whatsAppServiceService)
    {
        $this->whatsAppServiceService = $whatsAppServiceService;
    }

    /**
     * Get health status.
     */
    public function getHealthStatus(Request $request): JsonResponse
    {
        $result = $this->whatsAppServiceService->getHealthStatus();

        if ($result['success']) {
            return $this->successResponse($result['data']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Sync phone numbers.
     */
    public function syncPhoneNumbers(Request $request): JsonResponse
    {
        $result = $this->whatsAppServiceService->syncPhoneNumbers();

        if ($result['success']) {
            return $this->successResponse([], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Change template.
     */
    public function changeTemplate(Request $request): JsonResponse
    {
        $data = $request->all();
        $result = $this->whatsAppServiceService->changeTemplate($data);

        if ($result['success']) {
            return $this->successResponse([], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Send template message process.
     */
    public function sendTemplateMessageProcess(Request $request): JsonResponse
    {
        $contactUid = $request->contact_uid;
        $result = $this->whatsAppServiceService->sendTemplateMessageProcess($request->all(), $contactUid);

        if ($result['success']) {
            return $this->successResponse([], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Show message log view.
     */
    public function showMessageLogView()
    {
        return view('vendor.whatsapp.message-log-list');
    }

    /**
     * Prepare message log list.
     */
    public function prepareMessageLogList(Request $request): JsonResponse
    {
        $channel = $request->input('channel', 'all');
        $isIncomingMsg = $request->input('isIncomingMsg', 'all');
        $msgStartDate = $request->input('msgStartDate', 'any');
        $msgEndDate = $request->input('msgEndDate', 'any');
        $vendorId = getVendorId();

        $data = [];
        $total = 0;

        // Query base según canal
        if ($channel === 'all') {
            // Unir los 3 canales
            $allLogs = collect();

            // WhatsApp
            $whatsappQuery = \App\Models\WhatsAppMessageLog::where('vendors__id', $vendorId);
            $allLogs = $allLogs->concat($this->applyChannelFilters($whatsappQuery, $isIncomingMsg, $msgStartDate, $msgEndDate)->with('contact')->get()->map(function ($log) {
                return $this->normalizeLogData($log, 'whatsapp');
            }));

            // Instagram
            $instagramQuery = \App\Models\InstagramMessageLog::where('vendors__id', $vendorId);
            $allLogs = $allLogs->concat($this->applyChannelFilters($instagramQuery, $isIncomingMsg, $msgStartDate, $msgEndDate)->with('contact')->get()->map(function ($log) {
                return $this->normalizeLogData($log, 'instagram');
            }));

            // Messenger
            $messengerQuery = \App\Models\MessengerMessageLog::where('vendors__id', $vendorId);
            $allLogs = $allLogs->concat($this->applyChannelFilters($messengerQuery, $isIncomingMsg, $msgStartDate, $msgEndDate)->with('contact')->get()->map(function ($log) {
                return $this->normalizeLogData($log, 'messenger');
            }));

            // Ordenar por fecha descendente
            $allLogs = $allLogs->sortByDesc('messaged_at')->values();

            return $this->successResponse([
                'data' => $allLogs->take(100)->all(),
                'total' => $allLogs->count(),
            ]);
        }

        // Canal específico
        switch ($channel) {
            case 'whatsapp':
                $query = \App\Models\WhatsAppMessageLog::where('vendors__id', $vendorId);
                break;
            case 'instagram':
                $query = \App\Models\InstagramMessageLog::where('vendors__id', $vendorId);
                break;
            case 'messenger':
                $query = \App\Models\MessengerMessageLog::where('vendors__id', $vendorId);
                break;
            default:
                $query = \App\Models\WhatsAppMessageLog::where('vendors__id', $vendorId);
                break;
        }

        $logs = $this->applyChannelFilters($query, $isIncomingMsg, $msgStartDate, $msgEndDate)
            ->with('contact')
            ->latest('messaged_at')
            ->take(100)
            ->get();

        $normalizedLogs = $logs->map(function ($log) use ($channel) {
            return $this->normalizeLogData($log, $channel);
        });

        return $this->successResponse([
            'data' => $normalizedLogs,
            'total' => $normalizedLogs->count(),
        ]);
    }

    /**
     * Apply filters to channel query
     */
    protected function applyChannelFilters($query, $isIncomingMsg, $msgStartDate, $msgEndDate)
    {
        if ($isIncomingMsg !== 'all') {
            $query->where('is_incoming_message', $isIncomingMsg);
        }

        if ($msgStartDate !== 'any') {
            $query->where('messaged_at', '>=', $msgStartDate);
        }

        if ($msgEndDate !== 'any') {
            $query->where('messaged_at', '<=', $msgEndDate.' 23:59:59');
        }

        return $query;
    }

    /**
     * Normalize log data to unified format
     */
    protected function normalizeLogData($log, $channel)
    {
        $contact = $log->contact;

        return [
            '_uid' => $log->_uid ?? $log->uid ?? null,
            '_id' => $log->_id ?? $log->id ?? null,
            'channel' => $channel,
            'message' => $log->message,
            'status' => $log->status,
            'messaged_at' => $log->messaged_at,
            'is_incoming_message' => $log->is_incoming_message,
            'contact' => [
                'name' => $contact?->name ?? 'Unknown',
                'phone_number' => $contact?->phone_number ?? $contact?->username ?? 'Unknown',
                'profile_picture' => $contact?->profile_picture ?? null,
            ],
            // Campos específicos de WhatsApp
            'campaigns__id' => $log->campaigns__id ?? null,
            'message_via' => $log->message_via ?? null,
        ];
    }

    /**
     * Get WhatsApp statistics.
     */
    public function getStatistics(): JsonResponse
    {
        $result = $this->whatsAppServiceService->getStatistics();

        if ($result['success']) {
            return $this->successResponse($result['data']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    // Add other methods as needed with basic implementations
    public function sendChatMessage(Request $request): JsonResponse
    {
        $result = $this->whatsAppServiceService->sendChatMessage($request->all());

        if ($result['success']) {
            return $this->successResponse([], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Chat view - WhatsApp chat interface
     *
     * @param  string|null  $contactUid
     * @return \Illuminate\View\View|\Illuminate\Http\JsonResponse
     */
    public function chatView($contactUid = null)
    {
        // Debug: registrar qué recibe
        \Log::info('chatView called', [
            'contactUid' => $contactUid,
            'assigned' => request()->assigned,
            'ajax' => request()->ajax(),
        ]);

        // Debug: verificar el servicio
        \Log::info('Service class', ['class' => get_class($this->whatsAppServiceService)]);

        // Get chat data
        \Log::info('About to call chatData', ['contactUid' => $contactUid]);
        $chatData = $this->whatsAppServiceService->chatData($contactUid, request()->assigned);
        \Log::info('chatData returned', ['result_keys' => array_keys($chatData)]);

        if (request()->ajax()) {
            // Devolver todos los datos necesarios para la navegación AJAX
            return $this->successResponse([
                'debug' => [
                    'contactUid_received' => $contactUid,
                    'assigned_received' => request()->assigned,
                    'vendorId' => getVendorId(),
                ],
                'contact' => $chatData['contact'],
                'contacts' => $chatData['contacts'],
                'whatsappMessageLogs' => $chatData['whatsappMessageLogs'],
                'currentlyAssignedUserUid' => $chatData['currentlyAssignedUserUid'] ?? null,
                'allLabels' => $chatData['allLabels'],
                'isAiChatBotEnabled' => $chatData['isAiChatBotEnabled'],
                'isReplyBotEnable' => $chatData['isReplyBotEnable'],
                'unreadMessagesCount' => $chatData['contacts']->where(function ($contact) {
                    return $contact->unread_count > 0;
                })->count(),
            ]);
        }

        // Load the view
        return view('vendor.whatsapp.chat', $chatData);
    }

    /**
     * Send template message view.
     */
    public function sendTemplateMessageView($contactUid)
    {
        return view('vendor.whatsapp.send-template-message', [
            'contactUid' => $contactUid,
        ]);
    }

    /**
     * Get contacts data for WhatsApp chat.
     *
     * @param  string|null  $contactUid
     */
    public function getContactsData(Request $request, $contactUid = null): JsonResponse
    {
        $assigned = $request->input('assigned');
        $result = $this->whatsAppServiceService->contactsData($contactUid, $assigned);

        if ($result['success']) {
            return $this->successResponse($result['data']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Show simulator conversations view
     *
     * @return \Illuminate\View\View
     */
    public function simulatorConversations()
    {
        $vendorId = getVendorId();

        $sessions = \App\Models\SimulatorSession::where('vendors__id', $vendorId)
            ->with(['messages' => function ($query) {
                $query->latest()->limit(50);
            }])
            ->latest()
            ->get();

        return view('vendor.whatsapp.simulator-conversations', [
            'sessions' => $sessions,
        ]);
    }

    /**
     * Get simulator chat messages
     */
    public function getSimulatorChat(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|string',
        ]);

        try {
            $session = \App\Models\SimulatorSession::where('session_id', $request->session_id)
                ->with(['messages' => function ($query) {
                    $query->orderBy('created_at', 'asc');
                }])
                ->firstOrFail();

            // Verify this session belongs to the current vendor
            if ($session->vendors__id !== getVendorId()) {
                return $this->errorResponse('Unauthorized', 403);
            }

            $messagesHtml = '';
            foreach ($session->messages as $msg) {
                $direction = $msg->direction === 'incoming' ? 'Customer' : 'AI Agent';
                $directionClass = $msg->direction;
                $time = $msg->created_at ? \Carbon\Carbon::parse($msg->created_at)->format('H:i') : '';

                $messagesHtml .= `
                    <div class="chat-message {$directionClass}">
                        <div class="chat-bubble">
                            <div>{$msg->message_content}</div>
                            <div class="chat-direction">{$direction}</div>
                            <div class="chat-time">{$time}</div>
                        </div>
                    </div>
                `;
            }

            return $this->successResponse([
                'messages' => $messagesHtml,
                'session_id' => $session->session_id,
                'customer_name' => $session->metadata['customer_name'] ?? 'Customer',
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Create new Campaign View
     *
     * @return \Illuminate\View\View
     */
    public function createNewCampaign()
    {
        validateVendorAccess('manage_campaigns');
        $campaignRequiredData = $this->whatsAppServiceService->campaignRequiredData();

        return view('vendor.whatsapp.campaign-new', $campaignRequiredData['data']);
    }

    /**
     * Schedule Campaign
     */
    public function scheduleCampaign(Request $request): JsonResponse
    {
        validateVendorAccess('manage_campaigns');
        $result = $this->whatsAppServiceService->processCampaignCreate($request->all());

        if ($result['success']) {
            return $this->successResponse([], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Requeue failed messages for campaign
     *
     * @param  string  $campaignUid
     */
    public function requeueCampaignFailedMessages(Request $request, $campaignUid): JsonResponse
    {
        validateVendorAccess('manage_campaigns');
        $result = $this->whatsAppServiceService->processRequeueFailedMessages($campaignUid);

        if ($result['success']) {
            return $this->successResponse([], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * WhatsApp Webhook endpoint (Meta format)
     * Recibe webhooks de WhatsApp real (vía whatsapp-web.js o Meta)
     *
     * Meta NO envía vendorUid - se determina por phone_number_id del payload
     *
     * @return \Illuminate\Http\Response
     */
    public function webhook(Request $request)
    {
        \Log::info('WhatsApp Webhook received', [
            'method' => $request->method(),
            'hasPayload' => ! empty($request->all()),
        ]);

        if ($request->isMethod('get')) {
            if ($request->has('hub_challenge') and $request->has('hub_verify_token')) {
                $receivedToken = $request->get('hub_verify_token');
                $vendorUid = $request->get('vendorUid');

                \Log::info('Webhook verification attempt', [
                    'received_token' => $receivedToken,
                    'vendor_uid' => $vendorUid,
                ]);

                // Soporte Multi-vendor: usar sha1(vendorUid) si existe
                if ($vendorUid) {
                    $verifyToken = sha1($vendorUid);
                    \Log::info('Using sha1(vendorUid) for verification', [
                        'vendor_uid' => $vendorUid,
                        'expected_token' => $verifyToken,
                    ]);
                } else {
                    // Si no hay vendorUid, usar el token global del .env
                    $verifyToken = config('services.meta.webhook_verify_token', env('META_WEBHOOK_VERIFY_TOKEN'));
                    \Log::info('Using global webhook token from .env', [
                        'expected_token' => $verifyToken,
                    ]);
                }

                \Log::info('Webhook verification comparison', [
                    'received_token' => $receivedToken,
                    'match' => $receivedToken === $verifyToken,
                ]);

                if ($receivedToken === $verifyToken) {
                    return response($request->get('hub_challenge'));
                }
            }

            return response('Invalid request', 403);
        }

        try {
            $payload = $request->all();

            $phoneNumberId = $payload['entry'][0]['changes'][0]['value']['metadata']['phone_number_id'] ?? null;
            $businessAccountId = $payload['entry'][0]['id'] ?? null;

            \Log::info('Extracting vendor from payload', [
                'phone_number_id' => $phoneNumberId,
                'business_account_id' => $businessAccountId,
            ]);

            $vendor = null;
            $vendorId = null;

            if ($phoneNumberId) {
                $vendor = $this->findVendorByPhoneNumberId($phoneNumberId);
            }

            if (! $vendor && $businessAccountId) {
                $vendor = $this->findVendorByBusinessAccountId($businessAccountId);
            }

            if (! $vendor) {
                \Log::error('Vendor not found', [
                    'phone_number_id' => $phoneNumberId,
                    'business_account_id' => $businessAccountId,
                ]);

                return response('Vendor not found', 404);
            }

            $vendorId = $vendor->_id;

            \Log::info('Vendor found', [
                'vendor_id' => $vendorId,
                'vendor_name' => $vendor->title,
                'vendor_uid' => $vendor->_uid,
            ]);

            // Detectar si viene de whatsapp-web.js (WebBridge)
            // Laravel guarda headers en minúsculas, buscar case-insensitive
            $allHeaders = $request->headers->all();
            $isRealWhatsApp = false;
            $webhookResponseUrl = null;

            foreach ($allHeaders as $key => $value) {
                $lowerKey = strtolower($key);
                if ($lowerKey === 'x-webbridge-mode') {
                    $isRealWhatsApp = true;
                }
                if ($lowerKey === 'x-webbridge-response-url') {
                    $webhookResponseUrl = is_array($value) ? $value[0] : $value;
                }
            }

            $webhook = \App\Models\WhatsAppWebhook::create([
                'vendors__id' => $vendorId,
                'payload' => $payload,
                'headers' => $request->headers->all(),
                'status' => 'pending',
                '__data' => [
                    'is_real_whatsapp' => $isRealWhatsApp,
                    'webhook_response_url' => $webhookResponseUrl,
                ],
            ]);

            \Log::info('Webhook created', [
                'webhook_id' => $webhook->id,
                'is_real_whatsapp' => $isRealWhatsApp,
                'webhook_response_url' => $webhookResponseUrl,
            ]);

            return response('Webhook received', 200);

        } catch (\Exception $e) {
            \Log::error('Webhook processing error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response('Error processing webhook', 500);
        }
    }

    /**
     * Find vendor by phone_number_id setting
     */
    protected function findVendorByPhoneNumberId(string $phoneNumberId): ?\App\Models\Vendor
    {
        $vendorSettings = \App\Models\VendorSettings::where('name', 'current_phone_number_id')
            ->where('value', $phoneNumberId)
            ->first();

        return $vendorSettings ? \App\Models\Vendor::find($vendorSettings->vendors__id) : null;
    }

    /**
     * Find vendor by business_account_id setting
     */
    protected function findVendorByBusinessAccountId(string $businessAccountId): ?\App\Models\Vendor
    {
        $vendorSettings = \App\Models\VendorSettings::where('name', 'whatsapp_business_account_id')
            ->where('value', $businessAccountId)
            ->first();

        return $vendorSettings ? \App\Models\Vendor::find($vendorSettings->vendors__id) : null;
    }

    /**
     * Clear chat history for a contact
     *
     * @param  string  $contactUid
     */
    public function clearChatHistory(Request $request, $contactUid): JsonResponse
    {
        try {
            // Get current vendor ID
            $vendorId = getVendorId();

            if (! $vendorId) {
                return $this->errorResponse('Vendor not found', 404);
            }

            // Find the contact
            $contact = \App\Models\Contact::where('_uid', $contactUid)
                ->where('vendors__id', $vendorId)
                ->first();

            if (! $contact) {
                return $this->errorResponse('Contact not found', 404);
            }

            // Delete messages excluding campaign messages
            $deletedCount = \App\Models\WhatsAppMessageLog::where([
                'vendors__id' => $vendorId,
                'contacts__id' => $contact->_id,
            ])
                ->whereNull('campaigns__id')
                ->delete();

            if ($deletedCount > 0) {
                return $this->successResponse([
                    'whatsappMessageLogs' => [],
                    'contact' => $contact,
                ], 'Chat history has been cleared for '.$contact->full_name);
            }

            return $this->successResponse([
                'whatsappMessageLogs' => [],
                'contact' => $contact,
            ], 'No chat history to clear');

        } catch (\Exception $e) {
            \Log::error('Clear chat history error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'contactUid' => $contactUid,
            ]);

            return $this->errorResponse('Failed to clear chat history', 500);
        }
    }
}
