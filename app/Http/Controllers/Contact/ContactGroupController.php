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
* ContactGroupController.php - Controller file
*
* This file is part of the Contact component.
*-----------------------------------------------------------------------------*/

namespace App\Http\Controllers\Contact;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\ContactService;
use App\Services\ContactGroupService;

class ContactGroupController extends Controller
{
    /**
     * @var ContactGroupService - ContactGroup Service
     */
    protected $contactGroupService;

    /**
     * Constructor
     *
     * @param  ContactGroupService  $contactGroupService  - ContactGroup Service
     * @return void
     *-----------------------------------------------------------------------*/
    public function __construct(ContactGroupService $contactGroupService)
    {
        $this->contactGroupService = $contactGroupService;
    }

    /**
     * list of Group
     *
     * @return json object
     *---------------------------------------------------------------- */
    public function showGroupView()
    {
        validateVendorAccess('manage_contacts');
        // load the view
        return $this->loadView('vendor.contact.contact-group.group-list');
    }

    /**
     * list of Group
     *
     * @return json object
     *---------------------------------------------------------------- */
    public function prepareGroupList($status)
    {
        validateVendorAccess('manage_contacts');
        // respond with dataTables preparations
        return $this->contactGroupService->prepareGroupDataTableSource($status);
    }

    /**
     * Group process delete
     *
     * @param  mix  $contactGroupIdOrUid
     * @return json object
     *---------------------------------------------------------------- */
    public function processGroupDelete($contactGroupIdOrUid, Request $request)
    {
        validateVendorAccess('manage_contacts');
        // ask engine to process the request
        $processReaction = $this->contactGroupService->processGroupDelete($contactGroupIdOrUid);

        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], true);
    }

     /**
     * Group process archive
     *
     * @param  mix  $contactGroupIdOrUid
     * @return json object
     *---------------------------------------------------------------- */
    public function processGroupArchive($contactGroupIdOrUid, Request $request)
    {
        validateVendorAccess('manage_contacts');
        // ask engine to process the request
        $processReaction = $this->contactGroupService->processGroupArchive($contactGroupIdOrUid);

        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], true);
    }
    /**
     * Group process unarchive
     *
     * @param  mix  $contactGroupIdOrUid
     * @return json object
     *---------------------------------------------------------------- */
    public function processGroupUnarchive($contactGroupIdOrUid, Request $request)
    {
        validateVendorAccess('manage_contacts');
        // ask engine to process the request
        $processReaction = $this->contactGroupService->processGroupUnarchive($contactGroupIdOrUid);

        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], true);
    }

    /**
     * Group create process
     *
     * @param  object Request $request
     * @return json object
     *---------------------------------------------------------------- */
    public function processGroupCreate(Request $request)
    {
        if($request->failed_campaign_type or $request->recampaign_type) {
            validateVendorAccess('manage_campaigns');
        } else {
             validateVendorAccess('manage_contacts');
        }
       
        // process the validation based on the provided rules
        $request->validate([
            'title' => 'required',
        ]);
        // ask engine to process the request
        $processReaction = $this->contactGroupService->processGroupCreate($request->all());

        if (!__isEmpty($request->get('campaign_id'))) {
            return $this->responseAction(
                $this->processResponse($processReaction),
                $this->redirectTo('vendor.campaign.new.view', [
                    $processReaction->message(),
                    'success',
                ])
            );
        }        

        // get back with response
        return $this->processResponse($processReaction);
    }

    /**
     * Group get update data
     *
     * @param  mix  $contactGroupIdOrUid
     * @return json object
     *---------------------------------------------------------------- */
    public function updateGroupData($contactGroupIdOrUid)
    {
        validateVendorAccess('manage_contacts');
        // ask engine to process the request
        $processReaction = $this->contactGroupService->prepareGroupUpdateData($contactGroupIdOrUid);

        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], true);
    }

    /**
     * Group process update
     *
     * @param  mix @param  mix $contactGroupIdOrUid
     * @param  object Request $request
     * @return json object
     *---------------------------------------------------------------- */
    public function processGroupUpdate(Request $request)
    {
        validateVendorAccess('manage_contacts');
        // process the validation based on the provided rules
        $request->validate([
            'contactGroupIdOrUid' => 'required',
            'title' => 'required',
        ]);
        // ask engine to process the request
        $processReaction = $this->contactGroupService->processGroupUpdate($request->get('contactGroupIdOrUid'), $request->all());

        // get back with response
        return $this->processResponse($processReaction, [], [], true);
    }
     /**
     * Selected Contacts group delete process
     *
     * @param  Request  $request
     *
     * @return json object
     *---------------------------------------------------------------- */
    public function selectedContactGroupsDelete(Request $request)
    {
        validateVendorAccess('manage_contacts');

        // restrict demo user
        if(isDemo() and isDemoVendorAccount()) {
            return $this->processResponse(22, [
                22 => __tr('Functionality is disabled in this demo.')
            ], [], true);
        }

        $request->validate([
            'selected_groups' => 'required|array'
        ]);
        // ask engine to process the request
        $processReaction = $this->contactGroupService->processSelectedContactGroupsDelete($request);

        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], true);
    }
     /**
     * Selected Contacts group arhive process
     *
     * @param  Request  $request
     *
     * @return json object
     *---------------------------------------------------------------- */
    public function selectedContactGroupsArchive(Request $request)
    {
        validateVendorAccess('manage_contacts');

        // restrict demo user
        if(isDemo() and isDemoVendorAccount()) {
            return $this->processResponse(22, [
                22 => __tr('Functionality is disabled in this demo.')
            ], [], true);
        }

        $request->validate([
            'selected_groups' => 'required|array'
        ]);
        // ask engine to process the request
        $processReaction = $this->contactGroupService->processSelectedContactGroupsArchive($request);

        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], true);
    }
    /**
     * Selected Contacts group unarhive process
     *
     * @param  Request  $request
     *
     * @return json object
     *---------------------------------------------------------------- */
    public function selectedContactGroupsUnarchive(Request $request)
    {
        validateVendorAccess('manage_contacts');

        // restrict demo user
        if(isDemo() and isDemoVendorAccount()) {
            return $this->processResponse(22, [
                22 => __tr('Functionality is disabled in this demo.')
            ], [], true);
        }

        $request->validate([
            'selected_groups' => 'required|array'
        ]);
        // ask engine to process the request
        $processReaction = $this->contactGroupService->processSelectedContactGroupsUnarchive($request);

        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], true);
    }
}
