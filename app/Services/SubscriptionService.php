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
 * SubscriptionEngine.php - Main component file
 *
 * This file is part of the Subscription component.
 *-----------------------------------------------------------------------------*/

namespace App\Services;

use Throwable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Subscription;
use Stripe\Exception\AuthenticationException;
use Laravel\Cashier\Exceptions\IncompletePayment;
use App\Core\CoreEngine;
use App\Models\Vendor;

class SubscriptionService extends CoreEngine
{
    /**
     * @var SubscriptionRepository - Subscription Repository
     */
    /**
     * @var VendorRepository - Vendor Repository
     */
    /**
     * @var  ManualSubscriptionRepository $manualSubscriptionRepository - ManualSubscription Repository
     */
    /**
     * @var object - Holds subscriber eloquent object
     */
    protected $subscriber;

   /**
     * @var DashboardEngine - Dashboard Engine
     */
    protected $dashboardEngine;

    /**
     * Constructor
     *
     * @param  SubscriptionRepository  $subscriptionRepository  - Subscription Repository
     * @return void
     *-----------------------------------------------------------------------*/
    public function __construct()
    {
        // Constructor simplified - repositories not injected
    }

    public function subscriber($vendorUid = null)
    {
        if (!$vendorUid and ! __isEmpty($this->subscriber)) {
            return $this->subscriber;
        }

        // Fetch vendor from database if repository exists
        if (property_exists($this, 'vendorRepository') && $this->vendorRepository) {
            $this->subscriber = $this->vendorRepository->fetchIt($vendorUid ?? getUserAuthInfo('vendor_id'));
        } else {
            // Fallback to model query
            $vendorIdOrUid = $vendorUid ?? getUserAuthInfo('vendor_id');
            $this->subscriber = \App\Models\Vendor::where(function ($query) use ($vendorIdOrUid) {
                $query->where('_id', $vendorIdOrUid)
                    ->orWhere('_uid', $vendorIdOrUid);
            })->first();
        }

        return $this->subscriber;
    }

    public function getCurrentPlan($planId = null, $withSubscription = false, $vendorId = null)
    {
        // if plan id not sent search for current active subscription
        // to get the plan id
        if (! $planId) {
            $subscription = getVendorCurrentActiveSubscription($vendorId ?? getVendorId());
            // $subscription = Subscription::query()->where(['vendor_model__id' => getVendorId()])->active()->first();
            if (__isEmpty($subscription)) {
                return null;
            }
            // if found active subscription
            if($subscription->plan_id) {
                $planId = $subscription->plan_id;
            } else {
                $planId = $subscription->type;
            }
        }

        // Check if it's a free plan
        if ($planId === 'free') {
            $freePlan = getFreePlan();
            if (__isEmpty($freePlan)) {
                return null;
            }
            if($withSubscription) {
                return [
                    'subscription' => $subscription ?? null,
                    'plan' => $freePlan,
                ];
            }
            return $freePlan;
        }

        // For paid plans
        $subscriptionPlans = getPaidPlans();
        if (__isEmpty($subscriptionPlans)) {
            return null;
        }
        $subscriptionPlan = Arr::get($subscriptionPlans, $planId);
        if (__isEmpty($subscriptionPlan)) {
            return null;
        }
        $hasPlan = Str::contains(json_encode($subscriptionPlan), $planId); // subscription->stripe_plan

        if ($hasPlan) {
            if($withSubscription) {
                return [
                    'subscription' => $subscription,
                    'plan' => $subscriptionPlan,
                ];
            }
            return $subscriptionPlan;
        }

        return null;
    }

    public function prepareData()
    {
        $isValidStripeKeys = false;
        if (getAppSettings('enable_stripe')) {
            if($this->validateStripeApiKey()) {
                $isValidStripeKeys = true;
                try {
                    $stripeCustomer = $this->subscriber()->createOrGetStripeCustomer([
                        'name' => getUserAuthInfo('profile.full_name'),
                        'email' => getUserAuthInfo('profile.email'),
                        'address' => [
                            'line1' => getVendorSettings('address'),
                            'postal_code' => getVendorSettings('postal_code'),
                            'city' => getVendorSettings('city'),
                            'state' => getVendorSettings('state'),
                            'country' => getVendorSettings('country_code'),
                        ],
                    ]);

                } catch (\Throwable $th) {

                    //ALL SUBSCRIPTION MARK AS CANCELLED
                    if ($this->getCurrentPlan() != null) {
                        $this->subscriber()?->subscription($this->getCurrentPlan()['id'] ?? null)?->markAsCanceled();
                    }

                    //FORCEFULLY UPDATE VALUES
                    $this->subscriber()->forceFill([
                        'stripe_id' => null,
                        'trial_ends_at' => null,
                        'pm_type' => null,
                        'pm_last_four' => null,
                    ])->update();

                    $this->prepareData();
                } catch (\Throwable $th) {
                    return ['message' => $th->getMessage()];
                }
            }
        }
        $currentPlanDetails = $this->getCurrentPlan(null, true);
        $currentPlan = null;
        $currentSubscription = null;
        if (! __isEmpty($currentPlanDetails)) {
            $currentPlan = $currentPlanDetails['plan'];
            $currentSubscription = $currentPlanDetails['subscription'];
        }
        $planSelectorId = null;
        if ($currentSubscription and ((Arr::get($currentPlan, 'charges.monthly.price_id') === $currentSubscription->stripe_price) or ($currentSubscription->charges_frequency == 'monthly'))) {
            $planSelectorId = $currentPlan['id'].'___monthly';
        } elseif ($currentSubscription and ((Arr::get($currentPlan, 'charges.yearly.price_id') === $currentSubscription->stripe_price) or ($currentSubscription->charges_frequency == 'yearly'))) {
            $planSelectorId = $currentPlan['id'].'___yearly';
        }
        $configPlans = getConfigPaidPlans();
        // Include free plan in planStructure
        $freePlan = getFreePlan();
        if (!__isEmpty($freePlan)) {
            $configPlans['free'] = $freePlan;
        }
        $vendorId = getVendorId();
        // exiting manual request if any
        if (property_exists($this, 'manualSubscriptionRepository') && $this->manualSubscriptionRepository) {
            $existingManualSubscriptionPendingRequest = $this->manualSubscriptionRepository->fetchIt([
                'vendors__id' => $vendorId,
                'status' => 'pending',
            ]);
        } else {
            // Fallback to model query
            $existingManualSubscriptionPendingRequest = \App\Models\ManualSubscription::where('vendors__id', $vendorId)
                ->where('status', 'pending')
                ->first();
        }

        $dataToReturn = [
            'intent' => null,
            'currentPlan' => $currentPlan,
            'invoices' => [],
            'planSelectorId' => $planSelectorId,
            'currentSubscription' => $currentSubscription,
            'subscriber' => $this->subscriber(),
            'planDetails' => array_merge(['free' => getFreePlan() ?? []], getPaidPlans() ?? []),
            'planStructure' => $configPlans ?? [],
            'freePlanDetails' => getFreePlan() ?? [],
            'freePlanStructure' => getConfigFreePlan() ?? [],
            'isValidStripeKeys' => $isValidStripeKeys,
            'existingManualSubscriptionPendingRequest' => $existingManualSubscriptionPendingRequest,
        ];

        if (getAppSettings('enable_stripe') and $isValidStripeKeys) {
            $dataToReturn['intent'] = $this->subscriber()->createSetupIntent();
            $dataToReturn['invoices'] = $this->subscriber()->invoices();
        }

        return $dataToReturn;
    }

    /**
     * Cancel the Subscription for logged in vendor OR requested
     *
     * @param string $vendorUid
     * @param bool $discardGracePeriod
     * @return void
     */
    public function processCancellation($vendorUid = null, $discardGracePeriod = false)
    {
        // request to
        try {
            $subscriberVendor = $this->subscriber($vendorUid);
            if($discardGracePeriod) {
                $subscriberVendor->subscription($this->getCurrentPlan(null, false, $subscriberVendor->_id)['id'])->cancelNow();
            } else {
                $subscriberVendor->subscription($this->getCurrentPlan(null, false, $subscriberVendor->_id)['id'])->cancel();
            }
        } catch (Throwable $th) {

            return $this->engineFailedResponse([], $th->getMessage());
        }

        return $this->engineSuccessResponse([], __tr('Your subscription has been cancelled'));
    }

    public function processResume()
    {
        try {
            $processedData = $this->subscriber()->subscription($this->getCurrentPlan()['id'])->resume();
        } catch (Throwable $th) {

            return $this->engineFailedResponse([], $th->getMessage());
        }

        return $this->engineSuccessResponse([], __tr('Your subscription has been resumed'));
    }

    public function processChangePlan($request)
    {
        try {
            $planRequest = explode('___', $request->plan);
            $getPlanDetails = $this->getCurrentPlan($planRequest[0]);
            $planPriceId = Arr::get($getPlanDetails, 'charges.'.$planRequest[1].'.price_id');
            if (! $planPriceId) {
                return $this->engineFailedResponse([], __tr('This plan is not available for selected payment method.'));
            }
            $checkPlanUsages = $this->dashboardEngine->checkPlanUsages($getPlanDetails, getVendorId());
            if($checkPlanUsages) {
                return $this->engineFailedResponse([], __tr('Due to the over use of following features __checkPlanUsages__ as per the selected plan so this plan can not be subscribed as it has lower limits, Please choose different plan OR reduce your usages.', [
                    '__checkPlanUsages__' => "$checkPlanUsages"
                ]));
            }
            $processedData = $this->subscriber()
                ->subscription(
                    $this->getCurrentPlan()['id']
                )->allowPaymentFailures()->swap($planPriceId);

            // In Laravel Cashier, when user change plans for a subscription, the local subscription name is not automatically updated. The subscription name in the database is typically set when the subscription is created and does not change automatically when the plan is updated.To update the local subscription name after changing the plan, Then our system can update the subscription record in your database.
            if (! __isEmpty($processedData)) {
                $processedData->update(['type' => $getPlanDetails['id']]);
            }
        } catch (IncompletePayment $exception) {
            return $this->engineResponse(21, [
                'redirect_to' => route(
                    'cashier.payment',
                    [$exception->payment->id, 'redirect' => route('subscription.read.show')]
                ),
            ]);
        } catch (Throwable $th) {
            return $this->engineFailedResponse([], $th->getMessage());
        }

        return $this->engineSuccessResponse([], __tr('Your subscription has been changed'));
    }

    public function processRedirectToBillingPortal()
    {
        return $this->subscriber()->redirectToBillingPortal(route('subscription.read.show'));
    }

    public function processDownloadInvoice($invoiceId)
    {
        return $this->subscriber()->downloadInvoice($invoiceId, [
            'vendor' => getVendorSettings('name'),
            'product' => getVendorSettings('name').__tr('Subscription'),
        ]);
    }

    public function processCreate($request)
    {
        try {
            $planRequest = explode('___', $request->plan);
            $getPlanDetails = $this->getCurrentPlan($planRequest[0]);
            if(!isset($planRequest[1])) {
                setRedirectAlertMessage(__tr('Invalid Plan'), 'error');
                return redirect()->route('subscription.read.show');
            }
            $planPriceId = Arr::get($getPlanDetails, 'charges.'.$planRequest[1].'.price_id');
            if(!$planPriceId) {
                setRedirectAlertMessage(__tr('Plan not available to subscribe'), 'error');
                return redirect()->route('subscription.read.show');
            }
            $checkPlanUsages = $this->dashboardEngine->checkPlanUsages($getPlanDetails, getVendorId());
            if($checkPlanUsages) {
                setRedirectAlertMessage(__tr('Due to the over use of following features __checkPlanUsages__ as per the selected plan so this plan can not be subscribed as it has lower limits, Please choose different plan OR reduce your usages.', [
                    '__checkPlanUsages__' => "$checkPlanUsages"
                ]), 'error');
                return redirect()->route('subscription.read.show');
            }
            $trialDays = Arr::get($getPlanDetails, 'trial_days');
            $planId = Arr::get($getPlanDetails, 'id');
            $subscription = $this->subscriber()->newSubscription($planId, $planPriceId);
            if ($trialDays) {
                $subscription->trialDays($trialDays);
            }
            $subscription->allowPaymentFailures()->create($request->paymentMethod);
        } catch (IncompletePayment $exception) {
            return redirect()->route(
                'cashier.payment',
                [$exception->payment->id, 'redirect' => route('subscription.read.show')]
            );
        } catch(\Exception $e) {
            setRedirectAlertMessage($e->getMessage(), 'error');
            return redirect()->route('subscription.read.show');
        }

        return redirect(route('subscription.read.show'));
    }

    // use Laravel\Cashier\Cashier;
    // use Stripe\Exception\AuthenticationException;

    public function validateStripeApiKey(): bool
    {
        try {
            // Assuming you've set your Stripe keys in Cashier's configuration or .env
            $stripe = Cashier::stripe();

            // Attempt to retrieve Stripe account details
            $stripe->accounts->retrieve();

            return true; // If no exception is thrown, the API key is valid
        } catch (AuthenticationException $e) {
            return false; // Authentication with Stripe's API failed
        } catch (\Exception $e) {
            // Handle other potential exceptions
            return false;
        }
    }


    /**
     * Delete all existing subscription entries.
     *
     * @return void
     */
    public function processDeleteSubscriptionEntries()
    {
        // Delete subscriptions if repository exists
        if (property_exists($this, 'subscriptionRepository') && $this->subscriptionRepository) {
            $this->subscriptionRepository->deleteItAll([
                [
                    'id', '!=', null
                ]
            ]);
        } else {
            // Fallback to model query
            Subscription::whereNotNull('id')->delete();
        }

        return $this->engineSuccessResponse([], __tr('All the subscription entries has been cleared'));
    }

    public function prepareSubscriptionDataTableList()
    {
        // Fetch subscriptions if repository exists
        if (property_exists($this, 'subscriptionRepository') && $this->subscriptionRepository) {
            $subscriptionCollection = $this->subscriptionRepository->fetchSubscriptionDataTableSource();
        } else {
            // NEW: Get ALL vendors with their plan information
            $vendors = Vendor::select('_id', '_uid', 'title', 'status', 'created_at')
                ->orderBy('created_at', 'desc')
                ->get();

            $subscriptionCollection = $vendors->map(function ($vendor) {
                // Check for Stripe subscription (active or any status)
                $stripeSubscription = Subscription::where('vendor_model__id', $vendor->_id)
                    ->first();

                // Check for Manual subscription (any status - include pending)
                $manualSubscription = \App\Models\ManualSubscription::where('vendors__id', $vendor->_id)
                    ->whereIn('status', ['active', 'pending'])
                    ->orderBy('created_at', 'desc')
                    ->first();

                // Determine plan priority: Active Stripe > Active Manual > Pending Manual > Free
                $planType = 'free';
                $stripeId = null;
                $stripeStatus = 'active';
                $stripePrice = null;
                $endsAt = null;
                $planPrice = 0;
                $manualSubscriptionId = null;
                $manualSubscriptionUid = null;

                // Priority 1: Active Stripe subscription
                if ($stripeSubscription && $stripeSubscription->stripe_status === 'active') {
                    $planType = $stripeSubscription->type;
                    $stripeId = $stripeSubscription->stripe_id;
                    $stripeStatus = $stripeSubscription->stripe_status;
                    $stripePrice = $stripeSubscription->stripe_price;
                    $endsAt = $stripeSubscription->ends_at;
                }
                // Priority 2: Active Manual subscription
                elseif ($manualSubscription && strtolower($manualSubscription->status) === 'active') {
                    $planType = $manualSubscription->plan_id;
                    $stripeId = 'MANUAL';
                    $stripeStatus = $manualSubscription->status;
                    $endsAt = $manualSubscription->ends_at;
                    $manualSubscriptionId = $manualSubscription->_id;
                    $manualSubscriptionUid = $manualSubscription->_uid;
                }
                // Priority 3: Pending Manual subscription
                elseif ($manualSubscription && strtolower($manualSubscription->status) === 'pending') {
                    $planType = $manualSubscription->plan_id;
                    $stripeId = 'MANUAL_PENDING';
                    $stripeStatus = 'pending';
                    $endsAt = $manualSubscription->ends_at;
                    $manualSubscriptionId = $manualSubscription->_id;
                    $manualSubscriptionUid = $manualSubscription->_uid;
                }
                // Priority 4: Free (default)

                // Get plan price from config
                $plansConfig = config('lw-plans');
                if ($planType === 'free') {
                    $planPrice = Arr::get($plansConfig, 'free.charges.monthly.charge', 0);
                } else {
                    $planPrice = Arr::get($plansConfig, "paid.{$planType}.charges.monthly.charge", 0);
                }

                return [
                    '_id' => $vendor->_id,
                    '_uid' => $vendor->_uid,
                    'title' => $vendor->title ?? 'Unknown',
                    'vendor_model__id' => $vendor->_id,
                    'plan_type' => $planType,
                    'plan_type_raw' => $planType,
                    'stripe_id' => $stripeId,
                    'manual_subscription_id' => $manualSubscriptionId,
                    'manual_subscription_uid' => $manualSubscriptionUid,
                    'stripe_status' => $stripeStatus,
                    'stripe_price' => $stripePrice,
                    'plan_price' => $planPrice,
                    'ends_at' => $endsAt,
                    'created_at' => $vendor->created_at,
                ];
            });

            // Convert to array with proper format for dataTableResponse
            $subscriptionCollection = [
                'data' => $subscriptionCollection->toArray(),
                'total' => $subscriptionCollection->count()
            ];
        }

        $subscriptionPlans = getPaidPlans();
        $stripeStatus = configItem('subscription_status');
        $requireColumns = [
            'title',
            '_uid',
            'vendor_model__id',
            'manual_subscription_id',
            'manual_subscription_uid',
            'plan_type_raw',
            // 'plan_type',
            'plan_type' => function ($rowData) use (&$subscriptionPlans) {
                return Arr::get($subscriptionPlans, $rowData['plan_type'] . '.title');
            },
            'plan_price' => function ($rowData) {
                $price = $rowData['plan_price'] ?? 0;
                if ($price == 0) {
                    return __tr('Free');
                }
                return '$' . number_format($price, 0) . '/mo';
            },
            'stripe_id' => function ($keyItem) {
                if (__isEmpty($keyItem['stripe_id'])) {
                    return __tr('NA');
                }

                return $keyItem['stripe_id'];
            },
            'stripe_status' => function ($keyItem) use ($stripeStatus) {
                return Arr::get($stripeStatus, $keyItem['stripe_status'], $keyItem['stripe_status']);
            },
            'stripe_price',
            // 'trial_ends_at',
            'ends_at' => function ($keyItem) {
                if (! ($keyItem['ends_at'])) {
                    return __tr('NA');
                } else {
                    return formatDate($keyItem['ends_at']);
                }
            },
            'created_at' => function ($keyItem) {
                if (__isEmpty($keyItem['created_at'])) {
                    return __tr('NA');
                }

                return formatDate($keyItem['created_at']);
            },
        ];
        return $this->dataTableResponse($subscriptionCollection, $requireColumns);
    }

    /**
     * Process change vendor plan (admin only)
     *
     * @param  array  $inputData
     * @return array
     */
    public function processChangeVendorPlan($inputData)
    {
        $vendorUid = $inputData['vendor_uid'];
        $newPlan = $inputData['plan'];
        $endsAt = $inputData['ends_at'] ?? null;
        $remarks = $inputData['remarks'] ?? '';

        // Get vendor
        $vendor = Vendor::where('_uid', $vendorUid)->first();
        if (!$vendor) {
            return $this->engineReaction(2, [
                'message' => __tr('Vendor not found'),
            ]);
        }

        // Cancel existing Stripe subscription if any
        $existingStripeSubscription = Subscription::where('vendor_model__id', $vendor->_id)
            ->where('stripe_status', 'active')
            ->first();

        if ($existingStripeSubscription) {
            $existingStripeSubscription->stripe_status = 'cancelled';
            $existingStripeSubscription->ends_at = now();
            $existingStripeSubscription->save();
        }

        // Cancel existing manual subscription if any
        $existingManualSubscription = \App\Models\ManualSubscription::where('vendors__id', $vendor->_id)
            ->whereIn('status', ['active', 'pending'])
            ->first();

        if ($existingManualSubscription) {
            $existingManualSubscription->status = 'cancelled';
            $existingManualSubscription->ends_at = now();
            $existingManualSubscription->save();
        }

        // If changing to paid plan, create manual subscription
        if ($newPlan !== 'free') {
            $plansConfig = config('lw-plans');
            $planPrice = Arr::get($plansConfig, "paid.{$newPlan}.charges.monthly.charge", 0);

            \App\Models\ManualSubscription::create([
                'vendors__id' => $vendor->_id,
                '_uid' => Str::uuid(),
                'plan_id' => $newPlan,
                'status' => 'active', // Auto-activate since admin is creating it
                'starts_at' => now(),
                'ends_at' => $endsAt ? date('Y-m-d H:i:s', strtotime($endsAt)) : null,
                'charges' => $planPrice,
                'charges_frequency' => 'monthly',
                '__data' => [
                    'manual_txn_details' => [
                        'selected_payment_method' => 'admin_manual',
                        'txn_reference' => 'ADMIN-' . time(),
                        'admin_remarks' => $remarks,
                    ],
                ],
            ]);
        }

        return $this->engineReaction(1, [
            'message' => __tr('Plan changed successfully'),
        ]);
    }
}
