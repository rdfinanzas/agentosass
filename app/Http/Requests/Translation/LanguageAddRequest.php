<?php
/**
 * WhatsJet
 *
 * This file is part of WhatsJet software package developed and licensed by livelyworks.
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
 * LanguageAddRequest.php - Request file
 *
 * This file is part of Translation component.
 *-----------------------------------------------------------------------------*/

namespace App\Http\Requests\Translation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;

class LanguageAddRequest extends FormRequest
{
    /**
     * Determine if user is authorized to make this request.
     *
     * @return bool
     *-----------------------------------------------------------------------*/
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     *-----------------------------------------------------------------------*/
    public function rules()
    {
        Validator::extend('unique_language_name', function ($attribute, $value) {
            $translationLanguages = getAppSettings('translation_languages');
            if (! __isEmpty($translationLanguages)) {
                if (in_array(strtolower($value), array_map('strtolower', array_column($translationLanguages, 'name')))) {
                    return false;
                }
            }

            return true;
        });

        Validator::extend('unique_language_id', function ($attribute, $value) {
            $translationLanguages = getAppSettings('translation_languages');
            if (! __isEmpty($translationLanguages)) {
                if (array_key_exists($value, $translationLanguages)) {
                    return false;
                }
            }

            return true;
        });

        $rules = [
            'language_name' => 'required|min:3|max:15|unique_language_name',
            'language_id' => 'required|min:2|max:2|alpha|unique_language_id',
        ];

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     *-----------------------------------------------------------------------*/
    public function messages()
    {
        return [
            'language_name.unique_language_name' => __tr('The :attribute has already been taken'),
            'language_id.unique_language_id' => __tr('The :attribute has already been taken'),
        ];
    }
}
