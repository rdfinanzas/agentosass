<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\ContactCustomField;

class ContactService
{
    /**
     * Get contacts datatable.
     */
    public function getDatatable($perPage = 15, $search = null): array
    {
        try {
            $vendorId = getVendorId();

            $query = Contact::where('vendors__id', $vendorId)
                ->with(['country', 'assignedUser']);

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('wa_id', 'like', "%{$search}%");
                });
            }

            $contacts = $query->orderBy('_id', 'desc')->paginate($perPage);

            return [
                'success' => true,
                'data' => $contacts->items(),
                'pagination' => [
                    'current_page' => $contacts->currentPage(),
                    'last_page' => $contacts->lastPage(),
                    'per_page' => $contacts->perPage(),
                    'total' => $contacts->total(),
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
     * Create or update contact.
     */
    public function saveContact(array $data, $contactId = null): array
    {
        try {
            DB::beginTransaction();

            $vendorId = getVendorId();

            $contact = Contact::updateOrCreate(
                ['_id' => $contactId],
                array_merge($data, ['vendors__id' => $vendorId])
            );

            DB::commit();

            return [
                'success' => true,
                'data' => $contact,
                'message' => $contactId ? 'Contact updated successfully.' : 'Contact created successfully.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'Failed to save contact: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Delete contact.
     */
    public function deleteContact($contactId): array
    {
        try {
            $contact = Contact::findOrFail($contactId);
            $contact->delete();

            return [
                'success' => true,
                'message' => 'Contact deleted successfully.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to delete contact: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Get contact by WhatsApp ID.
     */
    public function getContactByWaId(string $waId)
    {
        try {
            return Contact::where('wa_id', $waId)->first();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Store contact.
     */
    public function storeContact(array $data)
    {
        try {
            return Contact::create($data);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get contact required data.
     */
    public function getContactRequiredData($groupUid = null): array
    {
        try {
            $vendorId = getVendorId();

            // Get contact groups using the correct column name
            $vendorContactGroups = ContactGroup::where('vendors__id', $vendorId)
                ->orderBy('title')
                ->get(['_uid', 'title']);

            // Get custom fields - don't specify columns to avoid errors
            $vendorContactCustomFields = ContactCustomField::where('vendors__id', $vendorId)
                ->orderBy('_id', 'asc')
                ->get();

            return [
                'success' => true,
                'data' => [
                    'vendorContactGroups' => $vendorContactGroups,
                    'vendorContactCustomFields' => $vendorContactCustomFields,
                    'groupUid' => $groupUid,
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [
                    'vendorContactGroups' => collect(),
                    'vendorContactCustomFields' => collect(),
                    'groupUid' => $groupUid,
                ],
            ];
        }
    }

    /**
     * Prepare contact required data (alias for getContactRequiredData).
     */
    public function prepareContactRequiredData($groupUid = null): array
    {
        return $this->getContactRequiredData($groupUid);
    }

    /**
     * Prepare contact data table source.
     *
     * @param  string|null  $contactGroupUid
     * @return array
     */
    public function prepareContactDataTableSource($contactGroupUid = null): array
    {
        try {
            $vendorId = getVendorId();
            $groupContactIds = [];

            // If for specific group
            if ($contactGroupUid) {
                $contactGroup = \App\Models\ContactGroup::where('_uid', $contactGroupUid)
                    ->where('vendors__id', $vendorId)
                    ->first();

                if ($contactGroup) {
                    // Get contacts from this group via pivot table
                    $groupContacts = DB::table('group_contacts')
                        ->where('contact_groups__id', $contactGroup->_id)
                        ->get();

                    $groupContactIds = $groupContacts->pluck('contacts__id')->toArray();
                }
            }

            // Get contacts with relations
            $query = Contact::where('vendors__id', $vendorId);

            // Filter by group if specified
            if (!empty($groupContactIds)) {
                $query->whereIn('_id', $groupContactIds);
            }

            // Get contacts with relations
            $contacts = $query->with(['groups', 'country'])
                ->orderBy('updated_at', 'desc')
                ->get();

            // Get country phone codes
            $listOfCountries = getCountryPhoneCodes();

            // Prepare data for DataTables
            $dataTableData = [];
            foreach ($contacts as $contact) {
                $contactArray = $contact->toArray();

                // Add computed columns
                $contactArray['whatsapp_opt_out'] = $contact->whatsapp_opt_out ? __tr('Opted Out') : __tr('Opted In');
                $contactArray['disable_ai_bot'] = $contact->disable_ai_bot ? __tr('Disabled') : __tr('Enabled');
                $contactArray['country_name'] = \Illuminate\Support\Arr::get($listOfCountries, $contact->countries__id . '.name', '');
                $contactArray['phone_number'] = $contact->wa_id;
                $contactArray['is_blocked'] = !empty($contact->wa_blocked_at);
                $contactArray['created_at'] = formatDateTime($contact->created_at);

                // Groups as comma-separated string
                $groupTitles = [];
                if ($contact->relationLoaded('groups') && $contact->groups) {
                    foreach ($contact->groups as $group) {
                        $groupTitles[] = $group->title;
                    }
                }
                $contactArray['groups'] = !empty($groupTitles) ? implode(', ', array_unique($groupTitles)) : '-';

                $dataTableData[] = $contactArray;
            }

            return [
                'success' => true,
                'data' => $dataTableData,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process delete all contact.
     *
     * @param  Request  $request
     * @return array
     */
    public function processDeleteAllContact(Request $request): array
    {
        try {
            $vendorId = getVendorId();
            $testContactUid = $request->input('test_contact_uid');

            // Delete all contacts except the test contact
            $query = Contact::where('vendors__id', $vendorId);

            if ($testContactUid) {
                $query->where('_uid', '!=', $testContactUid);
            }

            $deletedCount = $query->delete();

            return [
                'success' => true,
                'message' => __tr(':count contacts deleted successfully.', ['count' => $deletedCount]),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}