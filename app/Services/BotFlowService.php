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
* BotFlowEngine.php - Main component file
*
* This file is part of the BotReply component.
*-----------------------------------------------------------------------------*/

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Database\Query\Builder;
use App\Core\CoreEngine;

class BotFlowService extends CoreEngine
{
    /**
     * @var  BotFlowRepository $botFlowRepository - BotFlow Repository
     */
    protected $botFlowRepository;

    /**
     * @var  BotReplyRepository $botReplyRepository - BotReply Repository
     */

    /**
      * Constructor
      *
      * @param  BotFlowRepository $botFlowRepository - BotFlow Repository
      * @param  BotReplyRepository $botReplyRepository - Bot Reply Repository
      *
      * @return  void
      *-----------------------------------------------------------------------*/

    public function __construct()
    {
        // Constructor simplified - repositories not injected
    }


    /**
      * BotFlow datatable source
      *
      * @return  array
      *---------------------------------------------------------------- */
    public function prepareBotFlowDataTableSource()
    {
        // Fetch bot flows from database if repository exists
        if (property_exists($this, 'botFlowRepository') && $this->botFlowRepository) {
            $botFlowCollection = $this->botFlowRepository->fetchBotFlowDataTableSource();
        } else {
            // Fallback to model query - return same format as dataTables()
            $botFlowCollection = \App\Models\BotFlow::where('vendors__id', getVendorId())
                ->orderBy('created_at', 'desc')
                ->get();

            // Convert to array with proper format for dataTableResponse
            $botFlowCollection = [
                'data' => $botFlowCollection->toArray(),
                'total' => $botFlowCollection->count()
            ];
        }

        $orderStatuses = configItem('status_codes');
        // required columns for DataTables
        $requireColumns = [
            '_id',
            '_uid',
            'title',
            'start_trigger',
            'status' => function ($key) use ($orderStatuses) {
                return Arr::get($orderStatuses, $key['status']);
            },
        ];
        // prepare data for the DataTables
        return $this->dataTableResponse($botFlowCollection, $requireColumns);
    }


    /**
      * BotFlow delete process
      *
      * @param  mix $botFlowIdOrUid
      *
      * @return  array
      *---------------------------------------------------------------- */

    public function processBotFlowDelete($botFlowIdOrUid)
    {
        $vendorId = getVendorId();

        // Fetch bot flow from database if repository exists
        if (property_exists($this, 'botFlowRepository') && $this->botFlowRepository) {
            $botFlow = $this->botFlowRepository->fetchIt($botFlowIdOrUid);
        } else {
            // Fallback to model query
            $botFlow = \App\Models\BotFlow::where(function ($query) use ($botFlowIdOrUid) {
                $query->where('_id', $botFlowIdOrUid)
                    ->orWhere('_uid', $botFlowIdOrUid);
            })->where('vendors__id', $vendorId)->first();
        }

        // check if the record found
        if (__isEmpty($botFlow)) {
            // if not found
            return $this->engineResponse(18, null, __tr('Bot Flow not found'));
        }
        // ask to delete the record
        if ($botFlow->delete()) {
            // if successful
            return $this->engineResponse(1, null, __tr('Bot Flow deleted successfully'));
        }
        // if failed to delete
        return $this->engineResponse(2, null, __tr('Failed to delete BotFlow'));
    }

    /**
      * BotFlow create
      *
      * @param  array $inputData
      *
      * @return  array
      *---------------------------------------------------------------- */

    public function processBotFlowCreate($inputData)
    {
        $vendorId = getVendorId();

        // Count bot flows if repository exists
        if (property_exists($this, 'botFlowRepository') && $this->botFlowRepository) {
            $count = $this->botFlowRepository->countIt([
                'vendors__id' => $vendorId,
            ]);
        } else {
            // Fallback to model query
            $count = \App\Models\BotFlow::where('vendors__id', $vendorId)->count();
        }

        // check the feature limit
        $vendorPlanDetails = vendorPlanDetails('bot_flows', $count, $vendorId);
        if (!$vendorPlanDetails['is_limit_available']) {
            return $this->engineResponse(22, null, $vendorPlanDetails['message']);
        }

        // Store bot flow
        $botFlowData = [
            'title' => $inputData['title'],
            'start_trigger' => $inputData['start_trigger'],
            'status' => 2, // inactive
            'vendors__id' => $vendorId,
        ];

        $botFlow = \App\Models\BotFlow::create($botFlowData);

        if ($botFlow) {
            return $this->engineResponse(1, null, __tr('Bot Flow added.'));
        }

        return $this->engineResponse(2, null, __tr('Bot Flow not added.'));
    }

    /**
      * BotFlow prepare update data
      *
      * @param  mix $botFlowIdOrUid
      *
      * @return  EngineResponse
      *---------------------------------------------------------------- */

    public function prepareBotFlowUpdateData($botFlowIdOrUid)
    {
        $vendorId = getVendorId();

        // Fetch bot flow from database if repository exists
        if (property_exists($this, 'botFlowRepository') && $this->botFlowRepository) {
            $botFlow = $this->botFlowRepository->fetchIt($botFlowIdOrUid);
        } else {
            // Fallback to model query
            $botFlow = \App\Models\BotFlow::where(function ($query) use ($botFlowIdOrUid) {
                $query->where('_id', $botFlowIdOrUid)
                    ->orWhere('_uid', $botFlowIdOrUid);
            })->where('vendors__id', $vendorId)->first();
        }

        // Check if $botFlow not exist then throw not found
        // exception
        if (__isEmpty($botFlow)) {
            return $this->engineResponse(18, null, __tr('Bot Flow not found.'));
        }

        return $this->engineResponse(1, $botFlow->toArray());
    }

    /**
      * BotFlow process update
      *
      * @param  mixed $botFlowIdOrUid
      * @param  array $inputData
      *
      * @return  array
      *---------------------------------------------------------------- */

    public function processBotFlowUpdate($botFlowIdOrUid, $request)
    {
        $vendorId = getVendorId();

        // Fetch bot flow from database if repository exists
        if (property_exists($this, 'botFlowRepository') && $this->botFlowRepository) {
            $botFlow = $this->botFlowRepository->fetchIt([
                '_uid' => $botFlowIdOrUid,
                'vendors__id' => $vendorId,
            ]);
        } else {
            // Fallback to model query
            $botFlow = \App\Models\BotFlow::where('_uid', $botFlowIdOrUid)
                ->where('vendors__id', $vendorId)
                ->first();
        }

        // Check if $botFlow not exist then throw not found
        // exception
        if (__isEmpty($botFlow)) {
            return $this->engineResponse(18, null, __tr('Bot Flow not found.'));
        }

        // validate for uniqueness
        $request->validate([
           "title" => [
               Rule::unique('bot_flows')->where(fn (Builder $query) => $query->where('vendors__id', $vendorId))->ignore($botFlow->_id, '_id')
           ],
           'start_trigger' => [
               Rule::unique('bot_flows')->where(fn (Builder $query) => $query->where('vendors__id', $vendorId))->ignore($botFlow->_id, '_id')
           ]
        ]);

        $updateData = [
            'title' => $request->title,
            'start_trigger' => $request->start_trigger,
            'status' => $request->status ? 1 : 2,
        ];

        // Update concerned start bots if start trigger updated
        if($botFlow->start_trigger != $request->start_trigger) {
            \App\Models\BotReply::where('bot_flows__id', $botFlow->_id)
                ->where('reply_trigger', $botFlow->start_trigger)
                ->whereNull('bot_replies__id')
                ->update([
                    'reply_trigger' => $request->start_trigger,
                ]);
        }

        // Check if BotFlow updated
        if ($botFlow->update($updateData)) {
            return $this->engineResponse(1, null, __tr('Bot Flow updated.'));
        }

        return $this->engineResponse(14, null, __tr('Bot Flow not updated.'));
    }

    /**
     * Process Bot flow data update
     *
     * @param BaseRequestTwo $request
     * @return EngineResponse
     */
    public function processBotFlowDataUpdate($request)
    {
        $vendorId = getVendorId();

        // Fetch bot flow from database if repository exists
        if (property_exists($this, 'botFlowRepository') && $this->botFlowRepository) {
            $botFlow = $this->botFlowRepository->fetchIt([
                '_uid' => $request->botFlowUid,
                'vendors__id' => $vendorId,
            ]);
        } else {
            // Fallback to model query
            $botFlow = \App\Models\BotFlow::where('_uid', $request->botFlowUid)
                ->where('vendors__id', $vendorId)
                ->first();
        }

        // Check if $botFlow not exist then throw not found
        // exception
        if (__isEmpty($botFlow)) {
            return $this->engineResponse(18, null, __tr('Bot Flow not found.'));
        }

        $updateData = [];
        $isTriggersReset = false;

        if($request->has('flow_chart_data')) {
            $flowChartData = $request->flow_chart_data;
            $flowChatLinks = $flowChartData['links'] ?? [];
            $flowChatOperators = $flowChartData['operators'] ?? [];

            $flowBots = \App\Models\BotReply::where('vendors__id', $vendorId)
                ->where('bot_flows__id', $botFlow->_id)
                ->get();

            if(!__isEmpty($flowBots)) {
                $flowBotsArray = $flowBots->keyBy('_uid');
                // clean up
                if(!__isEmpty($flowChatOperators)) {
                    foreach ($flowChatOperators as $flowChatOperatorKey => $flowChatOperatorValue) {
                        if(!($flowBotsArray[$flowChatOperatorKey] ?? null)) {
                            unset($flowChatOperators[$flowChatOperatorKey]);
                        }
                    }
                    $flowChartData['operators'] = $flowChatOperators;
                }
                $flowBotsForTheLinksUids = [];
                $botTriggers = [];
                foreach ($flowChatLinks as $link) {
                    $flowBotsForTheLinksUids[] = $link['toOperator'];
                    if(!isset($botTriggers[$link['toOperator']])) {
                        $botTriggers[$link['toOperator']] = [];
                    }
                    if($link['fromOperator'] != 'start') {
                        $fromBot = $flowBotsArray[$link['fromOperator']] ?? [];
                        if(!__isEmpty($fromBot)) {
                            $botButtons =  $fromBot->__data['interaction_message']['buttons'] ?? [];
                            $triggerSubject = null;
                            if(empty($botButtons)) {
                                $listDataSections =  $fromBot->__data['interaction_message']['list_data'] ?? [];
                                if(!empty($listDataSections)) {
                                    $listDataSections =  $fromBot->__data['interaction_message']['list_data'] ?? [];
                                    $triggerSubject = Arr::get($listDataSections, str_replace('___', '.', $link['fromConnector']));
                                }
                            } else {
                                $triggerSubject = Arr::get($botButtons, $link['fromConnector']);
                            }
                        }
                    } else {
                        $triggerSubject = $botFlow->start_trigger;
                    }
                    $toBot = $flowBotsArray[$link['toOperator']] ?? [];
                    if(!__isEmpty($toBot) and $triggerSubject) {
                        // collect for multiple triggers
                        $botTriggers[$link['toOperator']][] = $triggerSubject;
                        $toBot->update([
                            'reply_trigger' => implode(',', ($botTriggers[$link['toOperator']] ?? [])),
                            'bot_replies__id' => $fromBot->_id ?? null,
                        ]);
                    }
                }
                $botsToResetTriggerUids = array_diff($flowBots->pluck('_uid')->toArray(), $flowBotsForTheLinksUids);
                if(!empty($botsToResetTriggerUids)) {
                    $isTriggersReset = \App\Models\BotReply::whereIn('_uid', $botsToResetTriggerUids)
                        ->update(['reply_trigger' => null]);
                }
            }
            $updateData['__data']['flow_builder_data'] = $flowChartData;
        }

        if($request->has('bot_flow_status')) {
            if($request->bot_flow_status) {
                $updateData['status'] = 1; // active
            } else {
                $updateData['status'] = 2; // inactive
            }
        }

        // Check if BotFlow updated
        if ($botFlow->update($updateData) or $isTriggersReset) {
            if($request->has('flow_chart_data')) {
                return $this->engineResponse(21, [
                    'reloadPage' => true,
                    'messageType' => 'success',
                ], __tr('Bot flow Data Updated'));
            }
            return $this->engineResponse(1, null, __tr('Bot flow Data Updated'));
        }

        // reloaded even not updated to prevent potential unsaved dialog issue
        return $this->engineResponse(21, [
            'reloadPage' => true,
            'messageType' => 'success',
        ], __tr('Bot flow Data Saved'));
    }

    /**
      * Prepare BotFlow Builder Data
      *
      * @param  mix $botFlowIdOrUid
      *
      * @return  EngineResponse
      *---------------------------------------------------------------- */

    public function prepareBotFlowBuilderData($botFlowIdOrUid)
    {
        $vendorId = getVendorId();

        // Fetch bot flow from database if repository exists
        if (property_exists($this, 'botFlowRepository') && $this->botFlowRepository) {
            $botFlow = $this->botFlowRepository->fetchIt([
              '_uid' => $botFlowIdOrUid,
              'vendors__id' => $vendorId,
            ]);
        } else {
            // Fallback to model query
            $botFlow = \App\Models\BotFlow::where('_uid', $botFlowIdOrUid)
                ->where('vendors__id', $vendorId)
                ->first();
        }

        // Check if $botFlow not exist then throw not found
        if (__isEmpty($botFlow)) {
            return $this->engineResponse(18, null, __tr('Bot Flow not found.'));
        }

        $flowBots = \App\Models\BotReply::where('bot_flows__id', $botFlow->_id)
            ->where('vendors__id', $vendorId)
            ->get();

        return $this->engineResponse(1, [
          'botFlow' => $botFlow,
          'flowBots' => $flowBots,
        ]);
    }
}
