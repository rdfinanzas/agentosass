<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\ContactUnificationService;
use App\Services\MetaPlatformService;
use App\Services\ContactSuggestionService;
use App\Models\VendorSettings;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UnifiedChatController extends Controller
{
    protected $contactUnificationService;

    public function __construct(ContactUnificationService $contactUnificationService)
    {
        $this->contactUnificationService = $contactUnificationService;
    }

    /**
     * Send Instagram Message
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendInstagramMessage(Request $request): JsonResponse
    {
        $vendorId = getVendorId();

        $validated = $request->validate([
            'contact_uid' => 'required|string',
            'message' => 'required|string|max:1000',
        ]);

        $contact = \App\Models\InstagramContact::where('vendors__id', $vendorId)
            ->where('uid', $request->contact_uid)
            ->first();

        if (!$contact) {
            return response()->json([
                'success' => false,
                'message' => 'Contact not found'
            ], 404);
        }

        // Get Meta access token
        $accessToken = VendorSettings::where('vendors__id', $vendorId)
            ->where('name', 'meta_access_token')
            ->first()?->value;

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Meta access token not configured'
            ], 400);
        }

        $igBusinessId = VendorSettings::where('vendors__id', $vendorId)
            ->where('name', 'instagram_business_account_id')
            ->first()?->value;

        if (!$igBusinessId) {
            return response()->json([
                'success' => false,
                'message' => 'Instagram Business Account ID not configured'
            ], 400);
        }

        try {
            $metaService = new MetaPlatformService($accessToken);
            $result = $metaService->sendInstagramMessage(
                $igBusinessId,
                $contact->instagram_id,
                $request->message
            );

            // Save sent message to log
            \App\Models\InstagramMessageLog::create([
                'vendors__id' => $vendorId,
                'uid' => 'igmsg_' . Str::uuid()->toString(),
                'instagram_contacts__id' => $contact->id,
                'is_incoming_message' => false,
                'message' => $request->message,
                'message_type' => 'text',
                'status' => 'sent',
                'messaged_at' => now(),
                '__data' => [
                    'meta_api_response' => $result,
                ],
            ]);

            // Update contact's last_message_at
            $contact->update(['last_message_at' => now()]);

            return response()->json([
                'success' => true,
                'message' => 'Message sent successfully',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error sending message: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send Messenger Message
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendMessengerMessage(Request $request): JsonResponse
    {
        $vendorId = getVendorId();

        $validated = $request->validate([
            'contact_uid' => 'required|string',
            'message' => 'required|string|max:1000',
        ]);

        $contact = \App\Models\MessengerContact::where('vendors__id', $vendorId)
            ->where('uid', $request->contact_uid)
            ->first();

        if (!$contact) {
            return response()->json([
                'success' => false,
                'message' => 'Contact not found'
            ], 404);
        }

        // Get Meta access token
        $accessToken = VendorSettings::where('vendors__id', $vendorId)
            ->where('name', 'meta_access_token')
            ->first()?->value;

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Meta access token not configured'
            ], 400);
        }

        $pageId = VendorSettings::where('vendors__id', $vendorId)
            ->where('name', 'facebook_page_id')
            ->first()?->value;

        if (!$pageId) {
            return response()->json([
                'success' => false,
                'message' => 'Facebook Page ID not configured'
            ], 400);
        }

        try {
            $metaService = new MetaPlatformService($accessToken);
            $result = $metaService->sendMessengerMessage(
                $pageId,
                $contact->messenger_id,
                $request->message
            );

            // Save sent message to log
            \App\Models\MessengerMessageLog::create([
                'vendors__id' => $vendorId,
                'uid' => 'msgmsg_' . Str::uuid()->toString(),
                'messenger_contacts__id' => $contact->id,
                'is_incoming_message' => false,
                'message' => $request->message,
                'message_type' => 'text',
                'status' => 'sent',
                'messaged_at' => now(),
                '__data' => [
                    'meta_api_response' => $result,
                ],
            ]);

            // Update contact's last_message_at
            $contact->update(['last_message_at' => now()]);

            return response()->json([
                'success' => true,
                'message' => 'Message sent successfully',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error sending message: ' . $e->getMessage()
            ], 500);
        }
    }

    public function index(Request $request, $channel = null, $contactUid = null)
    {
        $vendorId = getVendorId();
        
        if ($channel === 'messenger') {
            $contact = null;
            if ($contactUid) {
                $contact = \App\Models\MessengerContact::where('vendors__id', $vendorId)
                    ->where('_uid', $contactUid)
                    ->first();
            }
            return $this->loadView('vendor.chat.messenger', compact('contact'));
        } elseif ($channel === 'instagram') {
            $contact = null;
            if ($contactUid) {
                $contact = \App\Models\InstagramContact::where('vendors__id', $vendorId)
                    ->where('_uid', $contactUid)
                    ->first();
            }
            return $this->loadView('vendor.chat.instagram', compact('contact'));
        }
        
        $unifiedContact = null;
        if ($contactUid) {
            $unifiedContact = \App\Models\UnifiedContact::where('vendors__id', $vendorId)
                ->where('uid', $contactUid)
                ->with('channels')
                ->first();
        }
        return $this->loadView('vendor.chat.unified', compact('unifiedContact'));
    }

    public function getContacts(Request $request)
    {
        $vendorId = getVendorId();
        $channel = $request->input('channel', 'all');
        $searchQuery = $request->input('search', '');
        $filterUnreadOnly = $request->input('unreadOnly', false);

        $query = \App\Models\UnifiedContact::where('vendors__id', $vendorId);

        if ($channel !== 'all') {
            $query->whereHas('channels', function ($q) use ($channel) {
                $q->where('channel_type', $channel);
            });
        }

        if (!empty($searchQuery)) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('full_name', 'like', '%' . $searchQuery . '%')
                    ->orWhere('email', 'like', '%' . $searchQuery . '%')
                    ->orWhere('phone_number', 'like', '%' . $searchQuery . '%');
            });
        }

        $contacts = $query->with('channels')->orderBy('updated_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'contacts' => $contacts
        ]);
    }

    public function getConversation(Request $request, $unifiedContactUid)
    {
        $vendorId = getVendorId();
        $unifiedContact = \App\Models\UnifiedContact::where('vendors__id', $vendorId)
            ->where('uid', $unifiedContactUid)
            ->with('channels')
            ->first();

        if (!$unifiedContact) {
            return response()->json([
                'success' => false,
                'message' => 'Contact not found'
            ], 404);
        }

        $messages = [];

        foreach ($unifiedContact->channels as $channel) {
            $messages = array_merge($messages, $this->getMessagesForChannel($channel, $vendorId));
        }

        $messages = collect($messages)->sortBy('created_at')->values();

        return response()->json([
            'success' => true,
            'contact' => $unifiedContact,
            'messages' => $messages
        ]);
    }

    public function linkContacts(Request $request)
    {
        $vendorId = getVendorId();
        $contactAId = $request->input('contact_a_id');
        $contactAType = $request->input('contact_a_type');
        $contactBId = $request->input('contact_b_id');
        $contactBType = $request->input('contact_b_type');

        if (!$contactAId || !$contactBId) {
            return response()->json([
                'success' => false,
                'message' => 'Both contacts are required'
            ], 400);
        }

        $contactA = $this->getChannelContact($contactAType, $contactAId, $vendorId);
        $contactB = $this->getChannelContact($contactBType, $contactBId, $vendorId);

        if (!$contactA || !$contactB) {
            return response()->json([
                'success' => false,
                'message' => 'One or both contacts not found'
            ], 404);
        }

        $unifiedContact = $this->contactUnificationService->linkContacts(
            $contactA->toArray(),
            $contactAType,
            $contactB->toArray(),
            $contactBType,
            $vendorId
        );

        return response()->json([
            'success' => true,
            'contact' => $unifiedContact,
            'message' => 'Contacts linked successfully'
        ]);
    }

    /**
     * Get Contact Link Suggestions
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getSuggestions(Request $request): JsonResponse
    {
        $vendorId = getVendorId();
        $limit = $request->input('limit', 20);

        $suggestionService = new ContactSuggestionService();
        $suggestions = $suggestionService->getPendingSuggestions($vendorId, $limit);

        return response()->json([
            'success' => true,
            'suggestions' => $suggestions
        ]);
    }

    /**
     * Approve Contact Link Suggestion
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function approveSuggestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'suggestion_id' => 'required|integer',
        ]);

        $suggestionService = new ContactSuggestionService();
        $result = $suggestionService->approveSuggestion($request->suggestion_id);

        if (!$result['success']) {
            return response()->json($result, 400);
        }

        return response()->json($result);
    }

    /**
     * Reject Contact Link Suggestion
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function rejectSuggestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'suggestion_id' => 'required|integer',
        ]);

        $suggestionService = new ContactSuggestionService();
        $result = $suggestionService->rejectSuggestion($request->suggestion_id);

        return response()->json($result);
    }

    protected function getChannelContact(string $channelType, $contactId, int $vendorId)
    {
        $contact = null;

        switch ($channelType) {
            case 'whatsapp':
                $contact = \App\Models\Contact::where('vendors__id', $vendorId)->find($contactId);
                break;
            case 'instagram':
                $contact = \App\Models\InstagramContact::where('vendors__id', $vendorId)->find($contactId);
                break;
            case 'messenger':
                $contact = \App\Models\MessengerContact::where('vendors__id', $vendorId)->find($contactId);
                break;
        }

        return $contact;
    }

    protected function getMessagesForChannel(array $channel, int $vendorId): array
    {
        $channelType = $channel['channel_type'];
        $contactId = $channel['channel_contact_id'];

        switch ($channelType) {
            case 'whatsapp':
                $messages = \App\Models\WhatsAppMessageLog::where('contacts__id', $contactId)
                    ->where('vendors__id', $vendorId)
                    ->get()
                    ->map(function ($msg) use ($channelType) {
                        return [
                            'id' => $msg->id,
                            'message' => $msg->message ?? '',
                            'is_incoming' => $msg->is_incoming ?? false,
                            'channel_type' => $channelType,
                            'created_at' => $msg->created_at,
                            'time_ago' => $msg->created_at ? $msg->created_at->diffForHumans() : '',
                        ];
                    })
                    ->toArray();
                break;
            case 'instagram':
                $messages = \App\Models\InstagramMessageLog::where('instagram_contacts__id', $contactId)
                    ->where('vendors__id', $vendorId)
                    ->get()
                    ->map(function ($msg) use ($channelType) {
                        return [
                            'id' => $msg->id,
                            'message' => $msg->message ?? '',
                            'is_incoming' => $msg->is_incoming ?? false,
                            'channel_type' => $channelType,
                            'created_at' => $msg->created_at,
                            'time_ago' => $msg->created_at ? $msg->created_at->diffForHumans() : '',
                        ];
                    })
                    ->toArray();
                break;
            case 'messenger':
                $messages = \App\Models\MessengerMessageLog::where('messenger_contacts__id', $contactId)
                    ->where('vendors__id', $vendorId)
                    ->get()
                    ->map(function ($msg) use ($channelType) {
                        return [
                            'id' => $msg->id,
                            'message' => $msg->message ?? '',
                            'is_incoming' => $msg->is_incoming ?? false,
                            'channel_type' => $channelType,
                            'created_at' => $msg->created_at,
                            'time_ago' => $msg->created_at ? $msg->created_at->diffForHumans() : '',
                        ];
                    })
                    ->toArray();
                break;
            default:
                $messages = [];
                break;
        }

        return $messages;
    }
}
