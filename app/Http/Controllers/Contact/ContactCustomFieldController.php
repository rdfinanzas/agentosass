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
* ContactCustomFieldController.php - Controller file
*
* This file is part of the Contact component.
*-----------------------------------------------------------------------------*/

namespace App\Http\Controllers\Contact;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Validation\Rule;
use Illuminate\Database\Query\Builder;
use App\Services\ContactCustomFieldService;

class ContactCustomFieldController extends Controller
{       /**
     * @var  ContactCustomFieldService $contactCustomFieldService - ContactCustomField Service
     */
    protected $contactCustomFieldService;

    /**
      * Constructor
      *
      * @param  ContactCustomFieldService $contactCustomFieldService - ContactCustomField Service
      *
      * @return  void
      *-----------------------------------------------------------------------*/
    public function __construct(ContactCustomFieldService $contactCustomFieldService)
    {
        $this->contactCustomFieldService = $contactCustomFieldService;
    }


    /**
      * list of CustomField
      *
      * @return  json object
      *---------------------------------------------------------------- */

    public function showCustomFieldView()
    {
        validateVendorAccess('manage_contacts');
        // load the view
        return $this->loadView('vendor.contact.contact-custom-field.custom-field-list');
    }
    /**
      * list of CustomField
      *
      * @return  json object
      *---------------------------------------------------------------- */

    public function prepareCustomFieldList()
    {
        validateVendorAccess('manage_contacts');
        // respond with dataTables preparations
        return $this->contactCustomFieldService->prepareCustomFieldDataTableSource();
    }

    /**
        * CustomField process delete
        *
        * @param  mix $contactCustomFieldIdOrUid
        *
        * @return  json object
        *---------------------------------------------------------------- */

    public function processCustomFieldDelete($contactCustomFieldIdOrUid, Request $request)
    {
        validateVendorAccess('manage_contacts');
        // ask engine to process the request
        $processReaction = $this->contactCustomFieldService->processCustomFieldDelete($contactCustomFieldIdOrUid);
        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], true);
    }

    /**
      * CustomField create process
      *
      * @param  object Request $request
      *
      * @return  json object
      *---------------------------------------------------------------- */

    public function processCustomFieldCreate(Request $request)
    {
        validateVendorAccess('manage_contacts');
        // process the validation based on the provided rules
        $request->validate([
            "input_name" => [
                "required",
                "alpha_dash",
                Rule::unique('contact_custom_fields')->where(fn (Builder $query) => $query->where('vendors__id', getVendorId()))
            ],
            "input_type" => "required",
        ]);
        // ask engine to process the request
        $processReaction = $this->contactCustomFieldService->processCustomFieldCreate($request->all());
        // get back with response
        return $this->processResponse($processReaction);
    }

    /**
      * CustomField get update data
      *
      * @param  mix $contactCustomFieldIdOrUid
      *
      * @return  json object
      *---------------------------------------------------------------- */

    public function updateCustomFieldData($contactCustomFieldIdOrUid)
    {
        validateVendorAccess('manage_contacts');
        // ask engine to process the request
        $processReaction = $this->contactCustomFieldService->prepareCustomFieldUpdateData($contactCustomFieldIdOrUid);
        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], true);
    }

    /**
      * CustomField process update
      *
      * @param  mix @param  mix $contactCustomFieldIdOrUid
      * @param  object Request $request
      *
      * @return  json object
      *---------------------------------------------------------------- */

    public function processCustomFieldUpdate(Request $request)
    {
        validateVendorAccess('manage_contacts');
        // process the validation based on the provided rules
        $request->validate([
            'contactCustomFieldIdOrUid' => 'required',
            "input_name" => [
                "required",
                "alpha_dash",
                Rule::unique('contact_custom_fields')->where(fn (Builder $query) => $query->where('vendors__id', getVendorId()))->ignore($request->input_name, 'input_name')
            ],
            "input_type" => "required",
        ]);
        // ask engine to process the request
        $processReaction = $this->contactCustomFieldService->processCustomFieldUpdate($request->get('contactCustomFieldIdOrUid'), $request->all());
        // get back with response
        return $this->processResponse($processReaction, [], [], true);
    }
}
