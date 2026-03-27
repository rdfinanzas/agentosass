<?php

namespace App\Services;

use App\Models\WhatsAppMessageLog;
use App\Models\WhatsAppTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Support\Arr;

class WhatsAppService
{
    protected $baseApiRequestEndpoint = 'https://graph.facebook.com/v23.0/';
    protected $vendorId = null;

    /**
     * Get configuration value for vendor
     */
    protected function getServiceConfiguration($serviceItem)
    {
        if ($serviceItem == 'current_phone_number_id') {
            return getVendorSettings($serviceItem, null, null, $this->vendorId ?: getVendorId());
        }
        return getVendorSettings($serviceItem, null, null, $this->vendorId ?: getVendorId());
    }

    /**
     * Base API requests
     */
    protected function baseApiRequest($requestBaseObject = null)
    {
        if ($requestBaseObject) {
            $baseRequest = $requestBaseObject->withToken($this->getServiceConfiguration('whatsapp_access_token'));
        } else {
            $baseRequest = Http::withToken($this->getServiceConfiguration('whatsapp_access_token'));
        }
        return $baseRequest->throw(function ($response, $e) {
            $getContents = $response->getBody()->getContents();
            $getContentsDecoded = json_decode($getContents, true);
            $userMessage = Arr::get($getContentsDecoded, 'error.error_user_title', '') . ' '
                . Arr::get($getContentsDecoded, 'error.message', '') . ' '
                . Arr::get($getContentsDecoded, 'error.error_user_msg', '') . ' '
                . Arr::get($getContentsDecoded, 'error.error_data.details');
            if (!$userMessage) {
                $userMessage = $e->getMessage();
            }
            Log::error('WhatsApp API Error: ' . $userMessage);
            throw new \Exception($userMessage);
        });
    }

    /**
     * API GET request
     */
    protected function apiGetRequest(string $requestSubject, array $parameters = [])
    {
        return $this->baseApiRequest()->get("{$this->baseApiRequestEndpoint}{$requestSubject}", $parameters)->json();
    }

    /**
     * API POST request
     */
    protected function apiPostRequest(string $requestSubject, array $parameters = [])
    {
        return $this->baseApiRequest()->post("{$this->baseApiRequestEndpoint}/$requestSubject", array_merge(
            [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
            ],
            $parameters
        ))->json();
    }

    /**
     * API DELETE request
     */
    protected function apiDeleteRequest(string $requestSubject, array $parameters = [])
    {
        return $this->baseApiRequest()->delete("{$this->baseApiRequestEndpoint}/$requestSubject", $parameters)->json();
    }

    /**
     * Clean media links for templates
     */
    private function cleanMediaLinks(array $data): array
    {
        $mediaTypes = ['image', 'video', 'document'];
        $isCarouselTemplate = data_get($data, '1.type');

        if ($isCarouselTemplate == 'carousel') {
            $data = $this->cleanCarouselMediaLink($data);
        } else {
            foreach ($data as &$item) {
                if (!isset($item['parameters']) || !is_array($item['parameters'])) {
                    continue;
                }

                foreach ($item['parameters'] as &$param) {
                    foreach ($mediaTypes as $type) {
                        if (isset($param[$type]) and is_array($param[$type])) {
                            if (isset($param[$type]['id']) and !empty($param[$type]['id'])) {
                                unset($param[$type]['link']);
                            }
                        }
                    }
                }
            }
        }

        return $data;
    }

    /**
     * Clean carousel media link
     */
    private function cleanCarouselMediaLink($array)
    {
        $collection = collect($array)->map(function ($item) {
            if ($item instanceof Collection) {
                return $this->cleanCarouselMediaLink($item->toArray());
            }

            if (is_array($item)) {
                return $this->cleanCarouselMediaLink($item);
            }

            return $item;
        })->reject(function ($value, $key) {
            return $key === 'link';
        });

        return $collection->toArray();
    }

    /**
     * Get message logs datatable.
     *
     * @param int $perPage
     * @param int|null $contactId
     * @return array
     */
    public function getMessageLogs($perPage = 15, $contactId = null): array
    {
        try {
            $vendorId = getVendorId();

            $query = WhatsAppMessageLog::where('vendors__id', $vendorId)
                ->with(['contact']);

            if ($contactId) {
                $query->where('contacts__id', $contactId);
            }

            $logs = $query->orderBy('messaged_at', 'desc')->paginate($perPage);

            return [
                'success' => true,
                'data' => $logs->items(),
                'pagination' => [
                    'current_page' => $logs->currentPage(),
                    'last_page' => $logs->lastPage(),
                    'per_page' => $logs->perPage(),
                    'total' => $logs->total(),
                ],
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
     * Send WhatsApp message.
     *
     * @param array $data
     * @return array
     */
    public function sendMessage(array $data): array
    {
        try {
            DB::beginTransaction();

            $vendorId = getVendorId();

            $messageLog = WhatsAppMessageLog::create([
                'vendors__id' => $vendorId,
                'contacts__id' => $data['contact_id'],
                'message_type' => $data['message_type'] ?? 'text',
                'message_content' => $data['message_content'],
                'status' => 'pending',
                'messaged_at' => now(),
                'is_incoming_message' => 0,
            ]);

            if (!empty($data['wa_id'])) {
                $result = $this->sendTextMessage(
                    $data['wa_id'],
                    $data['message_content'],
                    $vendorId,
                    ['repliedToMessageWamid' => $data['reply_to_wamid'] ?? null]
                );

                if (isset($result['messages'][0]['id'])) {
                    $messageLog->update([
                        'status' => 'sent',
                        'wamid' => $result['messages'][0]['id'],
                    ]);
                }
            } else {
                $messageLog->update(['status' => 'sent']);
            }

            DB::commit();

            return [
                'success' => true,
                'data' => $messageLog,
                'message' => 'Message sent successfully.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'Failed to send message: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Send text message to WhatsApp
     */
    public function sendTextMessage($toNumber, $body, $vendorId = null, $options = [])
    {
        $options = array_merge([
            'repliedToMessageWamid' => null,
            'simulator_session_id' => null,
        ], $options);

        if ($vendorId) {
            $this->vendorId = $vendorId;
        }

        // Check if this is simulator mode
        if ($options['simulator_session_id']) {
            return $this->sendToSimulator(
                $options['simulator_session_id'],
                $body,
                $options
            );
        }

        $dataToProcess = [
            'to' => $toNumber,
            'type' => 'text',
            'text' => [
                'preview_url' => true,
                'body' => $body,
            ],
        ];
        if ($options['repliedToMessageWamid']) {
            $dataToProcess['context'] = [
                'message_id' => $options['repliedToMessageWamid']
            ];
        }
        return $this->apiPostRequest("{$this->getServiceConfiguration('current_phone_number_id')}/messages", $dataToProcess);
    }

    /**
     * Send message to simulator instead of Meta API
     * This is called when sendTextMessage receives simulator_session_id
     */
    protected function sendToSimulator(string $sessionId, string $body, array $options = [])
    {
        // Record the message in simulator_messages table
        $simulatorService = new \App\Services\SimulatorService();
        $simulatorMessage = $simulatorService->recordOutgoingMessage(
            $sessionId,
            $body,
            $options['tools_executed'] ?? null,
            $options['api_calls'] ?? null,
            $options['debug_info'] ?? null
        );

        // Return a fake response similar to Meta's
        return [
            'messaging_product' => 'whatsapp',
            'contacts' => [
                [
                    'input' => $options['simulator_phone'] ?? '5493510000001',
                    'wa_id' => $options['simulator_phone'] ?? '5493510000001',
                ]
            ],
            'messages' => [
                [
                    'id' => 'sim-wamid-' . \Illuminate\Support\Str::random(30),
                ]
            ],
            'simulator_mode' => true,
            'simulator_message_id' => $simulatorMessage->id,
        ];
    }

    /**
     * Send interactive message (buttons, lists, etc)
     */
    public function sendInteractiveMessage($toNumber, $messageData, $vendorId = null)
    {
        if ($vendorId) {
            $this->vendorId = $vendorId;
        }
        $messageData = array_merge([
            'interactive_type' => 'button',
            'media_link' => '',
            'header_type' => '',
            'header_text' => '',
            'body_text' => '',
            'footer_text' => '',
            'buttons' => [],
            'cta_url' => null,
            'action' => null,
            'list_data' => null,
        ], $messageData);
        $interactiveData = [
            'type' => $messageData['interactive_type'],
        ];

        if ($messageData['header_type'] and ($messageData['header_type'] != 'text')) {
            $interactiveData['header'] = [
                'type' => $messageData['header_type'],
                $messageData['header_type'] => [
                    'link' => $messageData['media_link'],
                ]
            ];
        } elseif ($messageData['header_type'] and ($messageData['header_type'] == 'text')) {
            $interactiveData['header'] = [
                'type' => 'text',
                'text' => $messageData['header_text'],
            ];
        }
        if ($messageData['body_text']) {
            $interactiveData['body'] = [
                'text' => $messageData['body_text'],
            ];
        }
        if ($messageData['footer_text']) {
            $interactiveData['footer'] = [
                'text' => $messageData['footer_text'],
            ];
        }
        if ($messageData['interactive_type'] == 'list') {
            $sections = [];
            $sectionIndex = 0;
            foreach (((array) $messageData['list_data']['sections']) ?? [] as $sectionKey => $section) {
                $sections[$sectionIndex] = [
                    'title' => $section['title'],
                    'rows' => [],
                ];
                foreach ((array) $section['rows'] as $row) {
                    $sections[$sectionIndex]['rows'][] = [
                        'id' => $row['row_id'],
                        'title' => $row['title'],
                        'description' => $row['description'],
                    ];
                }
                $sectionIndex++;
            }
            $interactiveData['action'] = [
                'button' => $messageData['list_data']['button_text'],
                'sections' => $sections
            ];
        } elseif ($messageData['interactive_type'] == 'cta_url') {
            $interactiveData['action'] = [
                'name' => 'cta_url',
                'parameters' => $messageData['cta_url']
            ];
        } elseif ($messageData['interactive_type'] == 'button') {
            $buttons = [];
            if ($messageData['buttons']) {
                $buttonIndex = 1;
                foreach ($messageData['buttons'] as $button) {
                    $buttons[] = [
                        'type' => 'reply',
                        'reply' => [
                            'id' => 'button-id' . $buttonIndex,
                            'title' => $button,
                        ],
                    ];
                    $buttonIndex++;
                }
                $interactiveData['action'] = [
                    'buttons' => $buttons
                ];
            }
        }

        return $this->apiPostRequest("{$this->getServiceConfiguration('current_phone_number_id')}/messages", [
            'to' => $toNumber,
            'type' => 'interactive',
            'interactive' => $interactiveData,
        ]);
    }

    /**
     * Send media message (image, video, audio, document, sticker)
     */
    public function sendMediaMessage($toNumber, string $type, string|array $mediaLink, $caption = '', $filename = '', $vendorId = null)
    {
        if ($vendorId) {
            $this->vendorId = $vendorId;
        }
        $typeDetails = [];
        if (is_array($mediaLink)) {
            if (isset($mediaLink['id'])) {
                $typeDetails['id'] = $mediaLink['id'];
            } else {
                $typeDetails['link'] = $mediaLink['link'];
            }
        } else {
            $typeDetails['link'] = $mediaLink;
        }
        if (! in_array($type, [
            'audio',
            'sticker',
        ])) {
            $typeDetails['caption'] = $caption;
        }
        if (in_array($type, [
            'document',
        ])) {
            $typeDetails['filename'] = $filename;
        }

        return $this->apiPostRequest("{$this->getServiceConfiguration('current_phone_number_id')}/messages", [
            'to' => $toNumber,
            'type' => $type,
            $type => $typeDetails,
        ]);
    }

    /**
     * Send template message
     */
    public function sendTemplateMessage($whatsAppTemplateName, $whatsAppTemplateLanguage, $toNumber, $components = [], $vendorId = null)
    {
        if ($vendorId) {
            $this->vendorId = $vendorId;
        }
        return $this->apiPostRequest("{$this->getServiceConfiguration('current_phone_number_id')}/messages", [
            'to' => $toNumber,
            'type' => 'template',
            'template' => [
                'name' => $whatsAppTemplateName,
                'language' => [
                    'code' => $whatsAppTemplateLanguage,
                ],
                'components' => $this->cleanMediaLinks($components),
            ],
        ]);
    }

    /**
     * Mark message as read
     */
    public function markAsRead($toNumber, $messageId, $vendorId = null)
    {
        if ($vendorId) {
            $this->vendorId = $vendorId;
        }
        return $this->apiPostRequest("{$this->getServiceConfiguration('current_phone_number_id')}/messages", [
            'to' => $toNumber,
            'status' => 'read',
            'message_id' => $messageId,
        ]);
    }

    /**
     * Get templates datatable.
     *
     * @param int $perPage
     * @return array
     */
    public function getTemplates($perPage = 15): array
    {
        try {
            $vendorId = getVendorId();

            $templates = WhatsAppTemplate::where('vendors__id', $vendorId)
                ->orderBy('_id', 'desc')
                ->paginate($perPage);

            return [
                'success' => true,
                'data' => $templates->items(),
                'pagination' => [
                    'current_page' => $templates->currentPage(),
                    'last_page' => $templates->lastPage(),
                    'per_page' => $templates->perPage(),
                    'total' => $templates->total(),
                ],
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
     * Fetch All templates from Meta
     */
    public function getMetaTemplates()
    {
        return $this->apiGetRequest("{$this->getServiceConfiguration('whatsapp_business_account_id')}/message_templates", [
            'limit' => 500
        ])['data'];
    }

    /**
     * Health status
     */
    public function healthStatus()
    {
        return $this->apiGetRequest("{$this->getServiceConfiguration('whatsapp_business_account_id')}", [
            'fields' => 'health_status',
        ]);
    }

    /**
     * Get phone numbers
     */
    public function phoneNumbers()
    {
        $phoneNumbers = $this->apiGetRequest("{$this->getServiceConfiguration('whatsapp_business_account_id')}/phone_numbers?fields=display_phone_number,certificate,name_status,new_certificate,new_name_status,last_onboarded_time", []);
        if (!empty($phoneNumbers['data'] ?? [])) {
            foreach ($phoneNumbers['data'] as $phoneNumber) {
                $this->apiPostRequest($phoneNumber['id'], [
                    'webhook_configuration' => [
                        'override_callback_uri' => ''
                    ]
                ]);
            }
        }
        return $phoneNumbers;
    }

    /**
     * Get business profile
     */
    public function businessProfile($whatsAppPhoneNumberId)
    {
        return $this->apiGetRequest("{$whatsAppPhoneNumberId}/whatsapp_business_profile", [
            'fields' => 'about,address,description,email,profile_picture_url,websites,vertical'
        ]);
    }

    /**
     * Update business profile
     */
    public function updateBusinessProfile($whatsAppPhoneNumberId, $updateData)
    {
        return $this->apiPostRequest("{$whatsAppPhoneNumberId}/whatsapp_business_profile", $updateData);
    }
}
