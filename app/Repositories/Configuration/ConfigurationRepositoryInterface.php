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
 * ConfigurationRepositoryInterface.php - Interface file
 *
 * This file is part of Configuration component.
 *-----------------------------------------------------------------------------*/

namespace App\Repositories\Configuration;

interface ConfigurationRepositoryInterface
{
    public function fetchByName($name);
    public function fetchByNames($names);
    public function storeOrUpdate($inputData);
    public function deleteConfiguration($configurationNames);
    public function storeTranslationLanguage($translationStoreData);
}
