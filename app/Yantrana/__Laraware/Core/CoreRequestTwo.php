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
 * NOTE - 24 JUL 2021 - ******************************************************************************************
 *  Use this for projects after 2021 do not use it for earlier projects even upgraded as
 *  It may create problems for the request
 * ***************************************************************************************************************
 *
 * Core Request Two - 2.2.3 - 20 JAN 2024
 * Based on - Core Request - 1.2.1 - 24 APR 2021
 *
 * core request for Laravel applications
 *
 *
 * Dependencies:
 *
 * Laravel     5.0 +     - http://laravel.com
 *
 *
 *--------------------------------------------------------------------------- */

namespace App\Yantrana\__Laraware\Core;

use Exception;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use YesSecurity;

abstract class CoreRequestTwo extends FormRequest
{
    protected $securedForm = false;

    protected $unsecuredFields = [];

    protected $sanitization = true;

    protected $strictSanitization = false;

    protected $looseSanitizationFields = [];

    protected $defaultSanitizationAllowedTags = '<p><br><br/><img><img/><ul><ol>
                    <li><strong><a><small><blockquote><em><h1><h2><h3><h4><h5>
                    <hr><hr/><address><dd><table><td><tr><th><thead><tbody><dl>
                    <dt><div><span>';

    protected function processBefore()
    {
    }

    public function validate(array $rules, ...$params)
    {
        if ($this->securedForm === true) {
            $this->normalizeEncryptedInput();
        }

        if ($this->sanitization === true) {
            $this->sanitizeInputs($this->input());
        }

        $this->processBefore();

        return parent::validate($rules, ...$params);
    }

    protected function normalizeEncryptedInput($passedInputs = [], $returnOnly = false)
    {
        if (empty($passedInputs)) {
            $allInputs = $this->input();
        } else {
            $allInputs = $passedInputs;
        }
        $nullItemValueCounts = 0;

        foreach ($allInputs as $key => $value) {
            if (is_string($key) and in_array($key, $this->unsecuredFields)) {
                continue;
            }
            $decryptedKey = YesSecurity::decryptRSA($key);
            $encryptedKey = null;

            if ($decryptedKey or ($decryptedKey === '')) {
                $encryptedKey = $key;
                if ($decryptedKey === '') {
                    $decryptedKey = 0;
                }
                $key = $decryptedKey;
            }

            if (
                (in_array($key, $this->unsecuredFields) === false)
                and (is_array($value) === false)
            ) {
                if ($decryptedKey === 0) {
                    $allInputs[] = empty($value) ? $value : YesSecurity::decryptLongRSA($value);
                } else {
                    $allInputs[$key] = empty($value) ? $value : YesSecurity::decryptLongRSA($value);
                }
                unset($allInputs[$encryptedKey]);
            } elseif (
                (in_array($key, $this->unsecuredFields) === false)
                and (is_array($value) === true)
                and (empty($value) == true)
            ) {
                $allInputs[$key] = $value;
                unset($allInputs[$encryptedKey]);
            } elseif (
                (in_array($key, $this->unsecuredFields) === false)
                and (is_array($value) === true)
                and (empty($value) == false)
            ) {
                $allInputs[$key] = $this->normalizeEncryptedInput($value, true);
                unset($allInputs[$encryptedKey]);
            }

            if (! $key or ! isset($allInputs[$key])) {
                continue;
            }

            if ($allInputs[$key] === 'true') {
                $allInputs[$key] = true;
            }

            if ($allInputs[$key] === 'false') {
                $allInputs[$key] = false;
            }

            if ($allInputs[$key] === null) {
                $nullItemValueCounts++;
            }
        }

        if ($returnOnly === true) {
            return $allInputs;
        }

        if (count($allInputs) === $nullItemValueCounts) {
            $message = __('Invalid Request Inputs ... !!');

            if ($this->ajax()) {
                echo json_encode(__response([
                    'message' => $message,
                ], 3));
                exit();
            } else {
                exit($message);
            }
        }

        if (! empty($passedInputs)) {
            return $allInputs;
        }

        unset($allInputs[YesSecurity::getFormSecurityID()]);

        $this->replace($allInputs);
    }

    protected function sanitizeInputs(array $inputs)
    {
        foreach ($inputs as $key => $value) {
            if (is_array($value)) {
                $this->sanitizeInputs($value);
            } elseif (is_string($value)) {
                if (array_key_exists($key, $this->looseSanitizationFields)) {
                    if (is_string($this->looseSanitizationFields[$key])) {
                        $inputs[$key] = strip_tags($value, $this->defaultSanitizationAllowedTags
                            .$this->looseSanitizationFields[$key]);
                        if ($this->strictSanitization === true) {
                            $inputs[$key] = htmlspecialchars($inputs[$key]);
                        }
                    } elseif ($this->looseSanitizationFields[$key] === true) {
                        $inputs[$key] = $value;
                    }
                } else {
                    $inputs[$key] = strip_tags($value);
                }
            }
        }

        $this->replace($inputs);
    }

    public function decryptPayload(array $unsecuredFields = [])
    {
        $this->securedForm = true;
        $this->unsecuredFields = array_merge($this->unsecuredFields, $unsecuredFields);
        $this->normalizeEncryptedInput();

        return $this;
    }

    public function skipPayloadDecryption()
    {
        $this->securedForm = false;

        return $this;
    }

    public function looseSanitizationFields(array $looseSanitizationFields = [])
    {
        $this->looseSanitizationFields = array_merge($this->looseSanitizationFields, $looseSanitizationFields);
        if (empty($this->looseSanitizationFields) === false) {
            array_map(function ($item) {
                if (is_string($item) === false) {
                    throw new Exception('Array items should contain key value array, You can keep it blank');
                }
            }, array_keys($this->looseSanitizationFields));
        }

        return $this;
    }

    public function preventSanitization()
    {
        $this->sanitization = false;

        return $this;
    }

    public function strictSanitization()
    {
        $this->strictSanitization = true;

        return $this;
    }

    public function securedForm(array $unsecuredFields = [])
    {
        $this->securedForm = true;
        $this->unsecuredFields = array_merge($this->unsecuredFields, $unsecuredFields);

        return $this;
    }
}
