@extends('layouts.app', ['title' => __tr('General Settings')])

@section('content')
    @include('vendor.user.partials.header', [
        'title' => __tr('General Settings'),
        'description' => __tr('Manage your general business settings'),
        'class' => 'col-lg-7'
    ])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-12">
                <!-- card start -->
                <div class="card">
                    <!-- card body -->
                    <div class="card-body">
@php
    $configurationData = $configurationData ?? [];
@endphp

 <!-- Page Heading -->
<h2>
    <?= __tr('General Settings') ?>
</h2>
<!-- Page Heading -->
<!-- General setting form -->
<div class="row">
</div>
<fieldset>
    <legend>{{ __tr('Basic Settings') }}</legend>
    <form class="lw-ajax-form lw-form" data-show-processing="true" method="post"
        action="<?= route('vendor.settings_basic.write.update') ?>">
        <!-- Vendor Name -->
        <div class="form-group">
            <label for="lwVendorName">
                <?= __tr('Vendor Title') ?>
            </label>
            <input type="text" class="form-control form-control-user" name="store_name" id="lwVendorName"
                value="{{ $basicSettings['title'] }}" required>
        </div>
        <!-- /Vendor Name -->
        <div class="col-12 text-right">
            <!-- Update Button -->
            <button type="submit" class="btn btn-primary btn-user lw-btn-block-mobile">
                <?= __tr('Save') ?>
            </button>
            <!-- /Update Button -->
    </form>
</fieldset>
<fieldset>
    <legend>{{ __tr('Business Information') }}</legend>
    <form class="lw-ajax-form lw-form" data-show-processing="true" method="post"
        action="<?= route('vendor.settings.write.update') ?>">
        <input type="hidden" name="pageType" value="{{ $pageType }}">
        {{-- address --}}
        <fieldset>
            <legend>{!! __tr('Address & Contact') !!}</legend>
            <div class="row">
                <div class="col-md-4">
                    <x-lw.input-field data-form-group-class="" name="address" :label="__tr('Address line')"
                        value="{{ $configurationData['address'] ?? '' }}" required />
                </div>
                <div class="col-md-4">
                    <x-lw.input-field data-form-group-class="" name="postal_code" :label="__tr('Postal Code')"
                        value="{{ $configurationData['postal_code'] ?? '' }}" required />
                </div>
                <div class="col-md-4">
                    <x-lw.input-field data-form-group-class="" name="city" :label="__tr('City')"
                        value="{{ $configurationData['city'] ?? '' }}" required />
                </div>
                <div class="col-md-4">
                    <x-lw.input-field data-form-group-class="" name="state" :label="__tr('State')"
                        value="{{ $configurationData['state'] ?? '' }}" required />
                </div>
                <div class="col-md-4">
                    <!-- Select country -->
                    <x-lw.input-field type="selectize" data-lw-plugin="lwSelectize" data-form-group-class=""
                        required="true" name="country" :label="__tr('Select Country')" required>
                        <x-slot name="selectOptions">
                            <option value="">{{ __tr('Select Country') }}</option>
                            @foreach (($configurationData['countries_list'] ?? []) as $country)
                            <option value="<?= $country['id'] ?>" <?=($configurationData['country'] ?? '')==$country['id']
                                ? 'selected' : '' ?>>
                                <?= $country['name'] ?>
                            </option>
                            @endforeach
                        </x-slot>
                    </x-lw.input-field>
                    <!-- /Select country -->
                </div>
                <div class="col-md-4">
                    <x-lw.input-field data-form-group-class="" type="number" name="contact_phone"
                        :label="__tr('Business Phone')" value="{{ $configurationData['contact_phone'] ?? '' }}" required />
                </div>
                <div class="col-md-4">
                    <!-- Contact Email -->
                    <x-lw.input-field id="lwContactEmail" data-form-group-class="" type="email" name="contact_email"
                        :label="__tr('Contact Email')" value="{{ $configurationData['contact_email'] ?? '' }}" required />
                    <!-- /Contact Email -->
                </div>
        </fieldset>
        <fieldset>
            <legend>{{ __tr('Other') }}</legend>
            <div class="row">
                <!-- Select Timezone -->
                <div class="col-md-4">
                    <label for="timezone"><?= __tr('Select Timezone') ?></label>
                    <select class="form-control select2" name="timezone" id="timezone" required>
                        <option value=""><?= __tr('Select Timezone') ?></option>
                        @foreach (($configurationData['timezone_list'] ?? []) as $timezone)
                        <option value="<?= $timezone['value'] ?>"
                                {{ getVendorSettings('timezone') == $timezone['value'] ? 'selected' : '' }}
                                @if(isset($timezone['disabled']) && $timezone['disabled']) disabled @endif>
                            <?= $timezone['text'] ?>
                        </option>
                        @endforeach
                    </select>
                </div>
                <!-- /Select Timezone -->
                <!-- Select Default language -->
                <div class="col-md-4">
                    <label for="default_language"><?= __tr('Default Language') ?></label>
                    <select class="form-control select2" name="default_language" id="default_language" required>
                        <option value=""><?= __tr('Select default language') ?></option>
                        @if (!__isEmpty($configurationData['languageList'] ?? []))
                        @foreach (($configurationData['languageList'] ?? []) as $key => $language)
                        <option value="<?= $language['id'] ?>"
                                {{ getVendorSettings('default_language') == $language['id'] ? 'selected' : '' }}>
                            <?= $language['name'] ?>
                        </option>
                        @endforeach
                        @endif
                    </select>
                </div>
                <!-- /Select Default language -->
            </div>
        </fieldset>
        <div class="row">
            <div class="col-12 text-right mt-5">
                <!-- Update Button -->
                <button type="submit" class="btn btn-primary btn-user lw-btn-block-mobile">
                    <?= __tr('Save') ?>
                </button>
                <!-- /Update Button -->
            </div>
        </div>
    </form>
</fieldset>
@if (getAppSettings('pusher_by_vendor'))
<!--Pusher key -->
<fieldset id="pusherKeysConfiguration">
    <legend>{{ __tr('Pusher - required for realtime updates') }}</legend>
    <form class="lw-ajax-form lw-form" method="post" action="<?= route('vendor.settings.write.update') ?>" x-cloak
        x-data="{pusherSettingsExists: {{ getVendorSettings('pusher_app_id') ? 1 : 0 }}}">
        <input type="hidden" name="pageType" value="pusher">
        <div x-show="pusherSettingsExists"></div>
        <div class="form-group" x-cloak x-show="pusherSettingsExists">
            <div class="btn-group">
                <button type="button" disabled="true" class="btn btn-success lw-btn">
                    {{ __tr('Pusher Settings are exist') }}
                </button>
                <button type="button" @click="pusherSettingsExists = !pusherSettingsExists"
                    class="btn btn-light lw-btn">{{ __tr('Update') }}</button>
            </div>
        </div>
        <div x-show="!pusherSettingsExists" >
            <div class="col-sm-12 col-md-6 col-lg-4">
            <x-lw.input-field type="text" id="lwPusherAppId" data-form-group-class="" :label="__tr('App ID')"
                name="pusher_app_id" required="true" />
            <x-lw.input-field type="text" id="lwPusherKey" data-form-group-class="" :label="__tr('App Key')"
                name="pusher_app_key" required="true" />
            <x-lw.input-field type="text" id="lwPusherAppSecret" data-form-group-class="" :label="__tr('App Secret')"
                name="pusher_app_secret" required="true" />
            <x-lw.input-field type="text" id="lwPusherAppCluster" data-form-group-class="" :label="__tr('App Cluster')"
                name="pusher_app_cluster" required="true" />
            </div>
            <!--  Button -->
            <div class="col-sm-12 col-md-6 col-lg-4 mt-3">
                    <!-- Update Button -->
                    <button type="submit" class="btn btn-primary btn-user lw-btn-block-mobile">
                        <?= __tr('Save') ?>
                    </button>
                    <!-- /Update Button -->
            </div>
            <!-- / Button -->
        </div>
    </form>
</fieldset>
<!--/Pusher key -->
@endif

<!-- /General setting form -->
@push('appScripts')
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<style>
.select2-container {
    z-index: 99999 !important;
}
.select2-dropdown {
    z-index: 100000 !important;
}
/* Ensure select2 works with bootstrap4 theme */
.select2-container--bootstrap4 .select2-selection {
    height: auto !important;
}
</style>
<script>
    (function($) {
        'use strict';
        // After file successfully uploaded then this function is called
        window.afterUploadedFile = function (responseData) {
            var requestData = responseData.data;
            $('#lwUploadedLogo').attr('src', requestData.path);
        }

        // Initialize Select2 for timezone and language dropdowns
        $(document).ready(function() {
            // Only initialize if select2 is available
            if ($.fn.select2) {
                $('.select2').each(function() {
                    var $select = $(this);
                    var $form = $select.closest('form');

                    // Destroy existing select2 if already initialized
                    if ($select.data('select2')) {
                        $select.select2('destroy');
                    }

                    $select.select2({
                        theme: 'bootstrap4',
                        width: '100%',
                        dropdownParent: $('body'), // Use body to avoid clipping issues
                        allowClear: false,
                        closeOnSelect: false, // Prevent dropdown from closing immediately
                        escapeMarkup: function(markup) {
                            return markup;
                        },
                        templateResult: function(data) {
                            if (data.element) {
                                var $element = $(data.element);
                                if ($element.prop('disabled')) {
                                    return $('<span class="text-muted">' + data.text + '</span>');
                                }
                                // Preserve star icons
                                if (data.text.indexOf('⭐') !== -1) {
                                    return data.text;
                                }
                            }
                            return data.text;
                        },
                        templateSelection: function(data) {
                            // Remove star icon from selection
                            if (data.text) {
                                return data.text.replace(' ⭐', '');
                            }
                            return data.text;
                        }
                    });

                    // Fix: Prevent click event propagation to avoid immediate close
                    $select.on('select2:open', function() {
                        var $dropdown = $('.select2-dropdown--below');
                        $dropdown.css('z-index', '100000');
                    });

                    // Prevent form submission when using keyboard navigation
                    $select.on('select2:selecting', function(e) {
                        if (e.params.args.originalEvent && e.params.args.originalEvent.type === 'keydown') {
                            e.preventDefault();
                        }
                    });
                });
            }
        });
    })(jQuery);
</script>
@endpush
                    </div>
                    <!-- /card body -->
                </div>
                <!-- card start -->
            </div>
        </div>
    </div>
@endsection