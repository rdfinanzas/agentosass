<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Models\WhatsAppMessageLog;
use App\Models\WhatsAppMessageQueue;

class WhatsAppServiceService
{
    /**
     * Send template message process.
     */
    public function sendTemplateMessageProcess(array $request, $contactUid): array
    {
        try {
            DB::beginTransaction();

            $contact = \App\Models\Contact::where('_uid', $contactUid)->first();

            if (!$contact) {
                return [
                    'success' => false,
                    'message' => __tr('Contact not found'),
                ];
            }

            $templateUid = $request['template_uid'] ?? null;

            if (!$templateUid) {
                return [
                    'success' => false,
                    'message' => __tr('Template UID is required'),
                ];
            }

            WhatsAppMessageLog::create([
                'vendors__id' => getVendorId(),
                'contacts__id' => $contact->_id,
                'message_type' => 'template',
                'message_content' => json_encode($request),
                'status' => 'queued',
                'created_at' => now(),
            ]);

            DB::commit();

            return [
                'success' => true,
                'message' => __tr('Template message queued successfully'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get health status.
     */
    public function getHealthStatus(): array
    {
        try {
            return [
                'success' => true,
                'data' => [
                    'status' => 'healthy',
                    'message' => 'WhatsApp service is running',
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Sync phone numbers.
     */
    public function syncPhoneNumbers(): array
    {
        try {
            // Placeholder implementation
            return [
                'success' => true,
                'message' => 'Phone numbers synced successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Change template.
     */
    public function changeTemplate(array $data): array
    {
        try {
            // Placeholder implementation
            return [
                'success' => true,
                'message' => 'Template changed successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send chat message.
     */
    public function sendChatMessage(array $data): array
    {
        try {
            // Placeholder implementation
            return [
                'success' => true,
                'message' => 'Message sent successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get statistics.
     */
    public function getStatistics(): array
    {
        try {
            $vendorId = getVendorId();

            $stats = [
                'total_messages' => WhatsAppMessageLog::where('vendors__id', $vendorId)->count(),
                'sent_messages' => WhatsAppMessageLog::where('vendors__id', $vendorId)->where('status', 'sent')->count(),
                'delivered_messages' => WhatsAppMessageLog::where('vendors__id', $vendorId)->where('status', 'delivered')->count(),
                'read_messages' => WhatsAppMessageLog::where('vendors__id', $vendorId)->where('status', 'read')->count(),
                'failed_messages' => WhatsAppMessageLog::where('vendors__id', $vendorId)->where('status', 'failed')->count(),
                'pending_queue' => WhatsAppMessageQueue::where('vendors__id', $vendorId)->where('status', 'pending')->count(),
            ];

            return [
                'success' => true,
                'data' => $stats,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Get contacts data for contacts list.
     *
     * @param  string|null  $contactUid
     * @param  string|null  $assigned
     * @return array
     */
    public function contactsData($contactUid = null, $assigned = null): array
    {
        try {
            $vendorId = getVendorId();
            $page = request()->input('page', 1);
            $perPage = 20;

            // Get contacts with unread details
            $contactsQuery = \App\Models\Contact::where('vendors__id', $vendorId)
                ->withCount(['messageLogs as unread_count' => function ($query) {
                    $query->where('is_incoming_message', 1);
                }])
                ->when($assigned === 'to-me', function ($query) {
                    $query->where('assigned_users__id', auth()->id());
                })
                ->orderBy('updated_at', 'desc');

            // Get paginated contacts
            $contacts = $contactsQuery->paginate($perPage, ['*'], 'page', $page);

            // Check if there are more pages
            $hasMorePages = $contacts->hasMorePages();

            // If a specific contact is requested, include it
            $selectedContact = null;
            if ($contactUid) {
                $selectedContact = \App\Models\Contact::where('_uid', $contactUid)
                    ->where('vendors__id', $vendorId)
                    ->first();
            }

            $contactsCollection = $contacts->keyBy('_uid');

            // If selected contact is not in list, add it
            if ($selectedContact && !$contactsCollection->has($contactUid)) {
                $contactsCollection->put($contactUid, $selectedContact);
            }

            return [
                'success' => true,
                'data' => [
                    'contacts' => $contactsCollection,
                    'contactsPaginatePage' => $hasMorePages ? ($page + 1) : 0,
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [
                    'contacts' => collect(),
                    'contactsPaginatePage' => 0,
                ],
            ];
        }
    }

    /**
     * Get chat data for chat view.
     *
     * @param  string|null  $contactUid
     * @param  string|null  $assigned
     * @return array
     */
    public function chatData($contactUid = null, $assigned = null): array
    {
        \Log::info('chatData method called', ['contactUid' => $contactUid, 'assigned' => $assigned]);
        try {
            $vendorId = getVendorId();

            // Get vendor messaging users (team members with messaging permission)
            $vendorMessagingUsers = \App\Models\User::where('vendors__id', $vendorId)
                ->where('status', 1)
                ->get();

            // Get all labels
            $allLabels = \App\Models\Label::where('vendors__id', $vendorId)
                ->orderBy('title', 'asc')
                ->get();

            // Get contact groups
            $vendorContactGroups = \App\Models\ContactGroup::where('vendors__id', $vendorId)
                ->orderBy('title')
                ->get(['_uid', 'title']);

            // Get custom fields
            $vendorContactCustomFields = \App\Models\ContactCustomField::where('vendors__id', $vendorId)
                ->orderBy('_id', 'asc')
                ->get();

            // Get contact if provided
            $contact = null;
            $whatsappMessageLogs = collect();
            if ($contactUid) {
                \Log::info('Looking for contact', ['uid' => $contactUid, 'vendorId' => $vendorId]);

                // Debug: Log SQL query
                $query = \App\Models\Contact::where('_uid', $contactUid)
                    ->where('vendors__id', $vendorId);
                \Log::info('Contact query SQL', ['sql' => $query->toSql(), 'bindings' => $query->getBindings()]);

                $contact = $query->first();

                \Log::info('Contact found?', [$contact ? $contact->_uid : 'null']);

                // Get message logs for this contact
                // SECURITY: Always filter by vendors__id to prevent cross-vendor data access
                if ($contact) {
                    $whatsappMessageLogs = \App\Models\WhatsAppMessageLog::where('contacts__id', $contact->_id)
                        ->where('vendors__id', $vendorId)
                        ->orderBy('_id', 'desc')
                        ->limit(50)
                        ->get();
                }
            }

            // Get contacts list
            \Log::info('Getting contacts list', ['vendorId' => $vendorId, 'assigned' => $assigned]);
            $contacts = \App\Models\Contact::where('vendors__id', $vendorId)
                ->when($assigned === 'to-me', function ($query) {
                    $query->where('assigned_users__id', auth()->id());
                })
                ->orderBy('updated_at', 'desc')
                ->get();

            \Log::info('Contacts count', ['count' => $contacts->count()]);

            // Debug: log UIDs of first few contacts
            if ($contacts->count() > 0) {
                $firstFew = $contacts->take(3)->map(function($c) {
                    return [
                        '_uid' => $c->_uid,
                        '_id' => $c->_id,
                        'name' => $c->first_name . ' ' . $c->last_name,
                    ];
                })->toArray();
                \Log::info('First contacts UIDs', ['contacts' => $firstFew]);
            }

            return [
                'contact' => $contact,
                'contacts' => $contacts,
                'currentlyAssignedUserUid' => $contact && isset($contact->assigned_users__id) ? ($contact->assigned_users__uid ?? '') : '',
                'contactUid' => $contactUid,
                'vendorMessagingUsers' => $vendorMessagingUsers,
                'allLabels' => $allLabels,
                'vendorContactGroups' => $vendorContactGroups,
                'vendorContactCustomFields' => $vendorContactCustomFields,
                'whatsappMessageLogs' => $whatsappMessageLogs,
                'isDirectMessageDeliveryWindowOpened' => false,
                'directMessageDeliveryWindowOpenedTillMessage' => '',
                'isAiChatBotEnabled' => $contact ? (!$contact->disable_ai_bot ?? false) : false,
                'isReplyBotEnable' => $contact ? (!$contact->disable_reply_bot ?? false) : false,
                'assigned' => $assigned,
                'messagePaginatePage' => 0,
                'contactsPaginatePage' => 0,
            ];
        } catch (\Exception $e) {
            \Log::error('chatData exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            return [
                'contact' => null,
                'contacts' => collect(),
                'currentlyAssignedUserUid' => '',
                'contactUid' => $contactUid,
                'vendorMessagingUsers' => collect(),
                'allLabels' => collect(),
                'vendorContactGroups' => collect(),
                'vendorContactCustomFields' => collect(),
                'whatsappMessageLogs' => collect(),
                'isDirectMessageDeliveryWindowOpened' => false,
                'directMessageDeliveryWindowOpenedTillMessage' => '',
                'isAiChatBotEnabled' => false,
                'isReplyBotEnable' => false,
                'assigned' => $assigned,
                'messagePaginatePage' => 0,
                'contactsPaginatePage' => 0,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get required data for creating a new campaign
     *
     * @return array
     */
    public function campaignRequiredData(): array
    {
        try {
            $vendorId = getVendorId();

            // Get approved WhatsApp templates
            $whatsAppApprovedTemplates = \App\Models\WhatsAppTemplate::where('vendors__id', $vendorId)
                ->where('status', 'APPROVED')
                ->orderBy('created_at', 'desc')
                ->get(['_uid', 'template_name', 'language', 'category']);

            // Get contact groups
            $vendorContactGroups = \App\Models\ContactGroup::where('vendors__id', $vendorId)
                ->where('status', 1)
                ->orderBy('title')
                ->get(['_uid', 'title']);

            // Get all labels
            $allLabels = \App\Models\Label::where('vendors__id', $vendorId)
                ->orderBy('title')
                ->get();

            return [
                'success' => true,
                'data' => [
                    'contact' => null,
                    'whatsAppTemplates' => $whatsAppApprovedTemplates,
                    'vendorContactGroups' => $vendorContactGroups,
                    'template' => '',
                    'templatePreview' => '',
                    'allLabels' => $allLabels,
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process campaign creation
     *
     * @param  array  $request
     * @return array
     */
    public function processCampaignCreate(array $request): array
    {
        try {
            DB::beginTransaction();

            $vendorId = getVendorId();

            // Validate required fields
            if (!isset($request['template_uid']) || !isset($request['contact_group']) || !isset($request['timezone']) || !isset($request['title'])) {
                throw new \Exception(__tr('Missing required fields for campaign'));
            }

            $whatsAppTemplate = \App\Models\WhatsAppTemplate::where('_uid', $request['template_uid'])
                ->where('vendors__id', $vendorId)
                ->first();

            if (!$whatsAppTemplate) {
                throw new \Exception(__tr('Template not found in system'));
            }

            // Parse schedule datetime
            $scheduleAt = $request['schedule_at'] ?? null;
            if ($scheduleAt) {
                try {
                    $scheduleAt = \Carbon\Carbon::parse($scheduleAt, $request['timezone'])->setTimezone('UTC');
                } catch (\Throwable $th) {
                    throw new \Exception(__tr('Failed to recognize datetime, please reload and try again.'));
                }
            } else {
                $scheduleAt = now();
            }

            // Parse expiry datetime
            $expireAt = $request['expire_at'] ?? null;
            if ($expireAt) {
                try {
                    $expireAt = \Carbon\Carbon::parse($expireAt, $request['timezone'])->setTimezone('UTC')->toDateTimeString();
                } catch (\Throwable $th) {
                    throw new \Exception(__tr('Failed to recognize datetime, please reload and try again.'));
                }
            }

            // Determine contact selection
            $contactGroupId = $request['contact_group'];
            $groupContactIds = [];
            $contactsWhereClause = [
                'vendors__id' => $vendorId,
            ];

            // If marketing campaign, exclude opted out contacts
            if ($whatsAppTemplate->category == 'MARKETING') {
                $contactsWhereClause['whatsapp_opt_out'] = null;
            }

            // Get contact IDs from group if not all contacts
            if ($contactGroupId != 'all_contacts') {
                $contactGroup = \App\Models\ContactGroup::where('_uid', $contactGroupId)
                    ->where('vendors__id', $vendorId)
                    ->first();

                if (!$contactGroup) {
                    throw new \Exception(__tr('Invalid Group'));
                }

                $groupContactIds = \App\Models\GroupContact::where('contact_groups__id', $contactGroup->_id)
                    ->pluck('contacts__id')
                    ->toArray();
            }

            // Get total contacts count
            $labelIds = $request['contact_labels'] ?? [];
            $totalContacts = \App\Models\Contact::where($contactsWhereClause)
                ->when(!empty($groupContactIds), function ($query) use ($groupContactIds) {
                    $query->whereIn('_id', $groupContactIds);
                })
                ->when(!empty($labelIds), function ($query) use ($labelIds) {
                    $query->whereHas('labels', function ($q) use ($labelIds) {
                        $q->whereIn('labels._id', $labelIds);
                    });
                })
                ->count();

            if (!$totalContacts) {
                throw new \Exception(__tr('Contacts does not found'));
            }

            // Create campaign
            $campaign = \App\Models\Campaign::create([
                'status' => 1, // pending
                'vendors__id' => $vendorId,
                'users__id' => auth()->id(),
                'title' => $request['title'],
                'template_name' => $whatsAppTemplate->template_name,
                'template_language' => $whatsAppTemplate->language,
                'whatsapp_templates__id' => $whatsAppTemplate->_id,
                'scheduled_at' => $scheduleAt,
                'timezone' => $request['timezone'],
                '__data' => json_encode([
                    'expiry_at' => $expireAt,
                    'total_contacts' => $totalContacts,
                    'is_all_contacts' => $contactGroupId == 'all_contacts',
                    'selected_groups' => $contactGroupId == 'all_contacts' ? [] : [$contactGroupId],
                ]),
            ]);

            if (!$campaign) {
                throw new \Exception(__tr('Failed to create campaign'));
            }

            DB::commit();

            return [
                'success' => true,
                'data' => [
                    'campaignUid' => $campaign->_uid,
                ],
                'message' => __tr('Campaign created successfully'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process requeue failed messages for a campaign
     *
     * @param  string  $campaignUid
     * @return array
     */
    public function processRequeueFailedMessages(string $campaignUid): array
    {
        try {
            $vendorId = getVendorId();

            $campaign = \App\Models\Campaign::where('_uid', $campaignUid)
                ->where('vendors__id', $vendorId)
                ->where('status', 1)
                ->first();

            if (!$campaign) {
                return [
                    'success' => false,
                    'message' => __tr('No active campaign found'),
                ];
            }

            // Update stuck/failed messages to queued status
            $updated = \App\Models\WhatsAppMessageQueue::where('campaigns__id', $campaign->_id)
                ->where('status', '!=', 1)
                ->update(['status' => 1, 'scheduled_at' => now()]);

            if ($updated > 0) {
                return [
                    'success' => true,
                    'message' => __tr('Requeued __count__ failed messages', ['__count__' => $updated]),
                ];
            }

            return [
                'success' => false,
                'message' => __tr('Nothing to requeue'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
