@php
/**
* Component     : Configuration
* Controller    : ConfigurationController
* File          : configurations.settings.blade.php
----------------------------------------------------------------------------- */
@endphp

@extends('layouts.app', ['title' => __tr('Settings')])

@section('content')
    @include('vendor.user.partials.header', [
    'title' => __tr('Settings') . ' '. auth()->user()->name,
    'description' => '',
    'class' => 'col-lg-7'
    ])
    <style>
        input[type="radio"] {
    transform: scale(1.5); /* or 2 for larger */
    margin-right: 8px;
    margin-left: 8px;
  }
    </style>
    <?php $pageType = request()->pageType; ?>
    <div class="container-fluid">
       <div class="row">
        <div class="col-lg-12">
            <!-- card start -->
            <div class="card">
                <!-- card body -->
                <div class="card-body">
                    <!-- include related view -->
                    @if(isset($configurationData))
                
                        @include('configuration.'. $pageType, ['configurationData' => $configurationData])
                    @else
                        @include('configuration.'. $pageType)
                    @endif
                    <!-- /include related view -->
                </div>
                <!-- /card body -->
            </div>
            <!-- card start -->
        </div>
       </div>
    </div>
    </div>
@endsection()
