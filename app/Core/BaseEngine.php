<?php
/**
 * WhatsJet
 *
 * This file is part of WhatsJet software package developed and licensed by livelyworks.
 *
 * You must have a valid license to use this software.
 *
 * © 2025 livelyworks. All rights reserved.
 * Redistribution or resale of this file, in whole or in part, is prohibited without prior written permission from author.
 *
 * For support or inquiries, contact: contact@livelyworks.net
 *
 * @package     WhatsJet
 * @author      livelyworks <contact@livelyworks.net>
 * @copyright   Copyright (c) 2025, livelyworks
 * @website     https://livelyworks.net
 */


/**
 * Base Engine
 *
 * base engine for Angulara applications
 *
 *--------------------------------------------------------------------------- */

namespace App\Core;

use Illuminate\Http\Request;

abstract class BaseEngine extends CoreEngine
{
    /**
     * Load DataTable Helper 0.2.1 - 03 JUN 2015
     *
     * helper function to load datatable.
     *
     * @param  array  $data  - for request response
     * @return void.
     *-------------------------------------------------------- */
    public function customTableResponse($sourceData, $dataFormat = [], $options = [])
    {
        $data = [];

        $paginationLinks = sprintf($sourceData->links('pagination::bootstrap-4'));

        $remainingItems = $sourceData->total() - $sourceData->lastItem();
        $perPage = $sourceData->perPage();

        $paginationData = [
            'currentPage' => $sourceData->currentPage(),
            'lastPage' => $sourceData->lastPage(),
            'nextPageURL' => $sourceData->nextPageUrl(),
            'hasMorePages' => $sourceData->hasMorePages(),
            'remainingItems' => (int) $remainingItems,
            'lastItem' => $sourceData->lastItem(),
            'perPage' => (int) $perPage,
            'count' => $sourceData->count(),
            'total' => $sourceData->total(),
            //'paginationLinks'     => sprintf($sourceData->links("pagination::bootstrap-4"))
        ];

        $rawData = $sourceData->toArray();
        $enhancedData = [];

        foreach ($rawData['data'] as $key) {
            $newDataFormat = [];

            if (! empty($dataFormat)) {
                foreach ($dataFormat as $dataItemKey => $dataItemValue) {
                    if (is_numeric($dataItemKey)) {
                        $newDataFormat[$dataItemValue] = $key[$dataItemValue];
                    } elseif (! is_string($dataItemValue) and is_callable($dataItemValue)) {
                        $newDataFormat[$dataItemKey] = call_user_func($dataItemValue, $key);
                    } else {
                        $newDataFormat[$dataItemKey] = $key[$dataItemValue];
                    }
                }
            } else {
                $newDataFormat = $key;
            }

            $primaryKey = array_key_exists('_id', $key) ? '_id' : 'id';

            $enhancedData[] = $newDataFormat;
        }

        $dataTablesData = [
            'data' => $enhancedData,
            'paginationLinks' => $paginationLinks,
            'paginationData' => $paginationData,
            'pageInfo' => [
                'from' => isset($rawData['from']) ? $rawData['from'] : 0,
                'to' => isset($rawData['to']) ? $rawData['to'] : 0,
                'total' => $rawData['total'],
            ],
        ];

        $data['response_token'] = (int) request()->get('fresh');

        $data = array_merge($data, $dataTablesData);

        if (! empty($options)) {
            $data['_options'] = $options;
        }

        unset($enhancedData, $rawData, $sourceData, $dataFormat, $dataTablesData);

        return __apiResponse($data);
    }
}
