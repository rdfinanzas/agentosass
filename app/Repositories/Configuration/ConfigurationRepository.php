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
 * ConfigurationRepository.php - Repository file
 *
 * This file is part of Configuration component.
 *-----------------------------------------------------------------------------*/

namespace App\Repositories\Configuration;

use App\Models\Configuration;

class ConfigurationRepository implements ConfigurationRepositoryInterface
{
    /**
     * Fetch All Record from Cache
     *
     * @param  array  $names
     * @return eloquent collection object
     *---------------------------------------------------------------- */
    public function fetchByName($name)
    {
        return Configuration::where('name', $name)
            ->select('name', 'value', 'data_type')
            ->first();
    }

    /**
     * Fetch All Record from Cache
     *
     * @param  array  $names
     * @return eloquent collection object
     *---------------------------------------------------------------- */
    public function fetchByNames($names)
    {
        return Configuration::whereIn('name', $names)
            ->select('name', 'value', 'data_type')
            ->get();
    }

    /**
     * Store or update configuration data
     *
     * @param  array  $inputData
     * @return eloquent collection object
     *---------------------------------------------------------------- */
    public function storeOrUpdate($inputData)
    {
        foreach ($inputData as $key => $value) {
            if (($value['data_type'] === 4) and (is_array($value['value']))) {
                $inputData[$key]['value'] = json_encode($value['value']);
            }
        }

        foreach ($inputData as $key => $value) {
            Configuration::updateOrCreate(['name' => $value['name']], ['value', 'data_type']);
        }

        emptyFlashCache('app_setting_all');
        return true;
    }

    /**
     * Delete configuration by keys
     *
     * @param  array  $configurationNames
     * @return eloquent collection object
     *---------------------------------------------------------------- */
    public function deleteConfiguration($configurationNames)
    {
        if (Configuration::whereIn('name', $configurationNames)->delete()) {
            emptyFlashCache('app_setting_all');
            return true;
        }

        return false;
    }

    /**
     * Store Translation Language
     *
     * @param  array  $translationStoreData
     * @return eloquent collection object
     *---------------------------------------------------------------- */
    public function storeTranslationLanguage($translationStoreData)
    {
        $keyValues = [
            'name',
            'value',
            'data_type',
        ];

        $configurationModel = new Configuration;

        if ($configurationModel->assignInputsAndSave($translationStoreData, $keyValues)) {
            return $configurationModel;
        }

        return false;
    }
}
