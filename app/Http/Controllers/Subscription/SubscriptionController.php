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
 * SubscriptionController.php - Controller file
 *
 * This file is part of the Subscription component.
 *-----------------------------------------------------------------------------*/

namespace App\Http\Controllers\Subscription;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Redirect;
use App\Yantrana\Base\BaseRequest;

class SubscriptionController extends Controller
{
    /**
     * @var SubscriptionService - Subscription Engine
     */
    protected $subscriptionEngine;

    /**
     * Constructor
     *
     * @param  SubscriptionService  $subscriptionEngine  - Subscription Engine
     * @return void
     *-----------------------------------------------------------------------*/
    public function __construct(SubscriptionService $subscriptionEngine)
    {
        $this->subscriptionService = $subscriptionEngine;
    }

    /**
     * Show the subscription page
     *
     * @return view
     */
    public function show()
    {
        validateVendorAccess('administrative');
        // prepare data
        $initialData = $this->subscriptionService->prepareData();

        return $this->loadView('vendor.subscription', $initialData);
    }

    /**
     * Cancel subscription
     *
     * @return response
     */
    public function cancel()
    {
        validateVendorAccess('administrative');
        $processReaction = $this->subscriptionService->processCancellation();
        // get back to controller with engine response

        if ($processReaction['reaction_code'] === 1) {
            return $this->responseAction(
                $this->processResponse($processReaction, [], [], false),
                $this->redirectTo('subscription.read.show')
            );
        }

        return $this->processResponse($processReaction, [], [], false);
    }
    /**
     * Cancel & Discard subscription by super-admin
     *
     * @return response
     */
    public function cancelAndDiscard($vendorUid)
    {
        $processReaction = $this->subscriptionService->processCancellation($vendorUid, true);
        // get back to controller with engine response
        if ($processReaction['reaction_code'] === 1) {
            return $this->processResponse(21, [], [
                'reloadPage' => true
            ], false);
        }

        return $this->processResponse($processReaction, [], [], false);
    }

    /**
     * Resume Subscription
     *
     * @return response
     */
    public function resume()
    {
        validateVendorAccess('administrative');
        // ask engine to process the request
        $processReaction = $this->subscriptionService->processResume();
        // get back to controller with engine response
        if ($processReaction['reaction_code'] === 1) {
            return $this->responseAction(
                $this->processResponse($processReaction, [], [], false),
                $this->redirectTo('subscription.read.show')
            );
        }

        return $this->processResponse($processReaction, [], [], false);
    }

    /**
     * Resume Subscription
     *
     * @return response
     */
    public function changePlan(BaseRequest $request)
    {
        validateVendorAccess('administrative');
        $request->validate([
            'plan' => 'required',
        ]);
        // ask engine to process the request
        $processReaction = $this->subscriptionService->processChangePlan($request);
        if ($processReaction['reaction_code'] === 1) {
            return $this->responseAction(
                $this->processResponse($processReaction, [], [], false),
                $this->redirectTo('subscription.read.show')
            );
        }

        return $this->processResponse($processReaction, [], [], true);
    }

    /**
     * Billing Portal Redirect
     *
     * @return redirect
     */
    public function billingPortal()
    {
        validateVendorAccess('administrative');
        return $this->subscriptionService->processRedirectToBillingPortal();
    }

    /**
     * Download Invoice
     *
     * @param  int|string  $invoiceId
     * @return download
     */
    public function downloadInvoice($invoiceId)
    {
        validateVendorAccess('administrative');
        // ask engine to process the request
        return $this->subscriptionService->processDownloadInvoice($invoiceId);
    }

    /**
     * Create New Subscription
     *
     * @return redirect
     */
    public function create(BaseRequest $request)
    {
        validateVendorAccess('administrative');
        // ask engine to process the request
        return $this->subscriptionService->processCreate($request);
    }

    public function subscriptionList()
    {
        return $this->subscriptionService->prepareSubscriptionDataTableList();
    }

    /**
     * Delete all the subscription entries
     *
     * @return json
     */
    public function deleteSubscriptionEntries()
    {
        $processReaction = $this->subscriptionService->processDeleteSubscriptionEntries();
        // get back to controller with engine response
        return $this->processResponse($processReaction, [], [], false);
    }

    /**
     * Change vendor plan (admin only)
     *
     * @param  BaseRequest  $request
     * @return json
     */
    public function changeVendorPlan(BaseRequest $request)
    {
        $request->validate([
            'vendor_uid' => 'required|uuid',
            'plan' => 'required|in:free,plan_1,plan_2',
            'ends_at' => 'nullable|date',
            'remarks' => 'nullable|string',
        ]);

        $processReaction = $this->subscriptionService->processChangeVendorPlan($request->all());

        // Return the response directly without additional wrapping
        return $this->processResponse($processReaction);
    }
}
