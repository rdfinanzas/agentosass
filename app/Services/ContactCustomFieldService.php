<?php
/**
 * WhatsJet
 *
 * This file is part of the WhatsJet software package developed and licensed by livelyworks.
 *
 * You must have a valid license to use this software.
 *
 * © 2025 livelyworks. All rights reserved.
 * Redistribution or resale of this file, in whole or in part, is prohibited without prior written permission from the author.
 *
 * For support or inquiries, contact: contact@livelyworks.net
 *
 * @package     WhatsJet
 * @author      livelyworks <contact@livelyworks.net>
 * @copyright   Copyright (c) 2025, livelyworks
 * @website     https://livelyworks.net
 */

/**
* ContactCustomFieldService.php - Main component file
*
* This file is part of the Contact component.
*-----------------------------------------------------------------------------*/

namespace App\Services;

use App\Core\CoreEngine;

class ContactCustomFieldService extends CoreEngine
{
    /**
     * CustomField datatable source
     *
     * @return  array
     *---------------------------------------------------------------- */
    public function prepareCustomFieldDataTableSource()
    {
        $customFieldCollection = ContactCustomField::select(['_id', '_uid', 'input_name', 'input_type'])->get();
        // required columns for DataTables
        $requireColumns = [
            '_id',
            '_uid',
            'input_name',
            'input_type'
        ];
        // prepare data for the DataTables
        return $this->dataTableResponse($customFieldCollection, $requireColumns);
    }


    /**
      * CustomField delete process
      *
      * @param  mix $contactCustomFieldIdOrUid
      *
      * @return  array
      *---------------------------------------------------------------- */

    public function processCustomFieldDelete($contactCustomFieldIdOrUid)
    {
        // fetch the record
        $customField = \App\Models\ContactCustomField::where("_id", $contactCustomFieldIdOrUid)->orWhere("_uid", $contactCustomFieldIdOrUid)->first();
        // check if the record found
        if (__isEmpty($customField)) {
            // if not found
            return $this->engineResponse(18, null, __tr('Contact Custom Field not found'));
        }
        // ask to delete the record
        $deleted = false;
        if (property_exists($this, 'contactCustomFieldRepository') && $this->contactCustomFieldRepository) {
            $deleted = $this->contactCustomFieldRepository->deleteIt($customField);
        } else {
            $deleted = $customField->delete();
        }
        if ($deleted) {
            // if successful
            return $this->engineResponse(1, null, __tr('Contact Custom Field deleted successfully'));
        }
        // if failed to delete
        return $this->engineResponse(2, null, __tr('Failed to delete CustomField'));
    }

    /**
      * CustomField create
      *
      * @param  array $inputData
      *
      * @return  array
      *---------------------------------------------------------------- */

    public function processCustomFieldCreate($inputData)
    {
        $vendorId = getVendorId();
        // check the feature limit
        $currentCount = 0;
        if (property_exists($this, 'contactCustomFieldRepository') && $this->contactCustomFieldRepository) {
            $currentCount = $this->contactCustomFieldRepository->countIt([
                'vendors__id' => $vendorId
            ]);
        } else {
            $currentCount = \App\Models\ContactCustomField::where('vendors__id', $vendorId)->count();
        }
        $vendorPlanDetails = vendorPlanDetails('contact_custom_fields', $currentCount, $vendorId);
        if (!$vendorPlanDetails['is_limit_available']) {
            return $this->engineResponse(22, null, $vendorPlanDetails['message']);
        }
        // ask to add record
        $stored = false;
        if (property_exists($this, 'contactCustomFieldRepository') && $this->contactCustomFieldRepository) {
            $stored = $this->contactCustomFieldRepository
                                ->storeCustomField($inputData);
        } else {
            $stored = \App\Models\ContactCustomField::create($inputData);
        }
        if ($stored) {

            return $this->engineResponse(1, null, __tr('Contact Custom Field added.'));
        }

        return $this->engineResponse(2, null, __tr('Contact Custom Field not added.'));
    }

    /**
      * CustomField prepare update data
      *
      * @param  mix $contactCustomFieldIdOrUid
      *
      * @return  array
      *---------------------------------------------------------------- */

    public function prepareCustomFieldUpdateData($contactCustomFieldIdOrUid)
    {
        $customField = \App\Models\ContactCustomField::where("_id", $contactCustomFieldIdOrUid)->orWhere("_uid", $contactCustomFieldIdOrUid)->first();

        // Check if $customField not exist then throw not found
        // exception
        if (__isEmpty($customField)) {
            return $this->engineResponse(18, null, __tr('Contact Custom Field not found.'));
        }

        return $this->engineResponse(1, $customField->toArray());
    }

    /**
      * CustomField process update
      *
      * @param  mixed $contactCustomFieldIdOrUid
      * @param  array $inputData
      *
      * @return  array
      *---------------------------------------------------------------- */

    public function processCustomFieldUpdate($contactCustomFieldIdOrUid, $inputData)
    {
        $customField = \App\Models\ContactCustomField::where("_id", $contactCustomFieldIdOrUid)->orWhere("_uid", $contactCustomFieldIdOrUid)->first();

        // Check if $customField not exist then throw not found
        // exception
        if (__isEmpty($customField)) {
            return $this->engineResponse(18, null, __tr('Contact Custom Field not found.'));
        }

        $updateData = [
            'input_name' => $inputData['input_name'],
            'input_type' => $inputData['input_type']

        ];

        // Check if CustomField updated
        $updated = false;
        if (property_exists($this, 'contactCustomFieldRepository') && $this->contactCustomFieldRepository) {
            $updated = $this->contactCustomFieldRepository->updateIt($customField, $updateData);
        } else {
            $updated = $customField->update($updateData);
        }
        if ($updated) {

            return $this->engineResponse(1, null, __tr('Contact Custom Field updated.'));
        }

        return $this->engineResponse(14, null, __tr('Contact Custom Field not updated.'));
    }
}
