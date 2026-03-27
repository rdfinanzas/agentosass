@php
/**
 * File          : subscription-plans.blade.php
 ----------------------------------------------------------------------------- */
@endphp
@extends('layouts.app', ['title' => ($pageTitle ?? '')])
@section('content')
    @include('vendor.user.partials.header', [
    'title' => __tr('Subscription Plans') . ' '. auth()->user()->name,
    'description' => '',
    'class' => 'col-lg-12'
    ])
    <!-- Start of Page Wrapper -->
    <div class="container-fluid accordion" id="lwSubscriptionPlansContainer">
        
        {{-- Add New Plan Button --}}
        <div class="row mb-4">
            <div class="col-xl-12">
                <button type="button" class="btn btn-success" data-toggle="modal" data-target="#lwAddNewPlanModal">
                    <i class="fas fa-plus"></i> {{ __tr('Add New Plan') }}
                </button>
            </div>
        </div>

        {{-- Add New Plan Modal --}}
        <div class="modal fade" id="lwAddNewPlanModal" tabindex="-1" role="dialog" aria-labelledby="lwAddNewPlanModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="lwAddNewPlanModalLabel">{{ __tr('Add New Plan') }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <x-lw.form id="lwAddNewPlanForm" :action="route('central.subscription.plans.add')">
                        <div class="modal-body">
                            <x-lw.input-field type="text" id="planTitle" name="title" :label="__tr('Plan Name')" required 
                                placeholder="{{ __tr('e.g., Enterprise Plan') }}" />
                            
                            <x-lw.input-field type="number" id="planPrice" name="price" :label="__tr('Price')" required 
                                min="0" step="0.01" placeholder="{{ __tr('0.00') }}" />
                            
                            <div class="form-group">
                                <label for="billingCycle">{{ __tr('Billing Cycle') }}</label>
                                <select class="form-control" id="billingCycle" name="billing_cycle" required>
                                    <option value="monthly">{{ __tr('Monthly') }}</option>
                                    <option value="yearly">{{ __tr('Yearly') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __tr('Close') }}</button>
                            <button type="submit" class="btn btn-primary">{{ __tr('Add Plan') }}</button>
                        </div>
                    </x-lw.form>
                </div>
            </div>
        </div>

        {{-- Free Plan --}}
        <div class="row">
            <div class="col-xl-12 mb-5">
                <div class="card lw-subscription-cards">
                    <h3 class="card-header bg-primary text-white" data-toggle="collapse" data-target="#lwFreePlanBlock" aria-expanded="true"
                    aria-controls="lwFreePlanBlock">
                        <i class="fas fa-gift mr-2"></i>{{ __tr('Free Plan Configurations') }}
                    </h3>
                    <div class="card-body collapse show" id="lwFreePlanBlock" data-parent="#lwSubscriptionPlansContainer">
                        @php
                            $freeFeatures = $freePlan['features'] ?? [];
                        @endphp
                        <x-lw.form id="lwAddNewPlanForm-Free"
                            :action="route('manage.configuration.write', ['pageType' => 'subscription_plans'])">
                            <input type="hidden" name="config_plan_id" value="free">
                            
                            <div class="form-group row">
                                <div class="col-md-6">
                                    <x-lw.checkbox data-lw-plugin="lwSwitchery" id="selectFreePlan" name="enabled" :checked="($freePlan['enabled'] ?? false)" data-lw-plugin="lwSwitchery"
                                        :label="__tr('Enable this Plan')" />
                                </div>
                                <div class="col-md-6">
                                    <x-lw.input-field type="text" id="free_title" name="title" :label="__tr('Title')" required
                                        placeholder="{{ __tr('your plan title') }}"
                                        value="{{ strtr($freePlan['title'] ?? 'Free Plan', ['__title__' => '']) }}" />
                                </div>
                            </div>
                            
                            <h4 class="text-danger mt-4 mb-3">{{ __tr('Feature Limits') }}</h4>
                            <div class="row">
                                @if (!__isEmpty($freeFeatures))
                                    @foreach ($freeFeatures as $featureKey => $feature)
                                    @php
                                        $structureFeature = $freePlanStructure['features'][$featureKey] ?? $feature;
                                    @endphp
                                        <div class="col-md-3 mb-3">
                                            <div class="card">
                                                <div class="card-header py-2">
                                                    <strong>{{ $structureFeature['description'] ?? ucfirst(str_replace('_', ' ', $featureKey)) }}</strong>
                                                </div>
                                                <div class="card-body">
                                                    @if (isset($structureFeature['type']) and ($structureFeature['type'] == 'switch'))
                                                    <input type="hidden" name="{{ $featureKey }}_limit" value="0">
                                                    <x-lw.checkbox id="free_{{ $featureKey }}_limit" name="{{ $featureKey }}_limit" data-lw-plugin="lwSwitchery" :checked="$feature['limit']" :label="__tr('Enable')" value="1" />
                                                    @else
                                                    <x-lw.input-field type="number" id="free_{{ $featureKey }}_limit"
                                                        name="{{ $featureKey }}_limit" :label="__tr('Limit')"
                                                        required min="-1" placeholder="{{ $feature['description'] ?? '' }}"
                                                        value="{{ is_numeric($feature['limit'] ?? '') ? $feature['limit'] : '' }}"
                                                        :helpText="__tr('Use -1 for unlimited')" />
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">{{ __tr('Update') }}</button>
                            </div>
                        </x-lw.form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Paid Plans --}}
        <div class="row">
            @foreach ($planStructure as $planKey => $plan)
                @php
                    $savedPlan = $planDetails[$planKey] ?? [];
                    $planId = $plan['id'];
                    $features = $plan['features'];
                    $isCustom = $plan['is_custom'] ?? false;
                    $isEnabled = $savedPlan['enabled'] ?? $plan['enabled'] ?? false;
                @endphp
                <div class="col-xl-12 mb-4">
                    <div class="card lw-subscription-cards {{ $isEnabled ? 'border-success' : '' }}">
                        <div class="card-header d-flex justify-content-between align-items-center {{ $isEnabled ? 'bg-success text-white' : 'bg-secondary text-white' }}" data-toggle="collapse" data-target="#lwPaidBlock{{ $planId }}" aria-expanded="true"
                        aria-controls="lwPaidBlock{{ $planId }}">
                            <span>
                                <i class="fas fa-star mr-2"></i>{{ $plan['title'] ?? __tr('Plan') }} 
                                @if($isEnabled)<span class="badge badge-light text-success"><i class="fas fa-check"></i> {{ __tr('Active') }}</span>@endif
                                @if($isCustom)<span class="badge badge-info">{{ __tr('Custom') }}</span>@endif
                            </span>
                            @if($isCustom)
                            <a href="{{ route('central.subscription.plans.delete', $planId) }}" class="btn btn-danger btn-sm" onclick="return confirm('{{ __tr('Are you sure you want to delete this plan?') }}')">
                                <i class="fas fa-trash"></i> {{ __tr('Delete') }}
                            </a>
                            @endif
                        </div>
                        <div class="card-body collapse show" id="lwPaidBlock{{ $planId }}" data-parent="#lwSubscriptionPlansContainer">
                            <x-lw.form id="lwAddNewPlanForm-{{ $planId }}"
                                :action="route('manage.configuration.write', ['pageType' => 'subscription_plans'])">
                                <input type="hidden" name="config_plan_id" value="{{ $planId }}">
                                
                                <div class="form-group row">
                                    <div class="col-md-6">
                                        <x-lw.checkbox id="select_{{ $planId }}" name="enabled" :checked="$isEnabled"
                                            data-lw-plugin="lwSwitchery" :label="__tr('Enable this Plan')" />
                                    </div>
                                    <div class="col-md-6">
                                        <x-lw.input-field type="text" id="{{ $planId }}_title" name="title"
                                            :label="__tr('Title')" required placeholder="{{ __tr('your plan title') }}"
                                            value="{{ strtr($savedPlan['title'] ?? $plan['title'] ?? '', ['__title__' => '']) }}" />
                                    </div>
                                </div>
                                
                                <h4 class="text-danger mt-4 mb-3">{{ __tr('Feature Limits') }}</h4>
                                <div class="row">
                                    @if (!__isEmpty($features))
                                        @foreach ($features as $featureKey => $feature)
                                            @php
                                                $structureFeature = $feature;
                                                $feature = $savedPlan['features'][$featureKey] ?? $feature;
                                            @endphp
                                            <div class="col-md-3 mb-3">
                                                <div class="card">
                                                    <div class="card-header py-2">
                                                        <strong>{{ $structureFeature['description'] ?? ucfirst(str_replace('_', ' ', $featureKey)) }}</strong>
                                                    </div>
                                                    <div class="card-body">
                                                        @if (isset($structureFeature['type']) and ($structureFeature['type'] == 'switch'))
                                                        <input type="hidden" name="{{ $featureKey }}_limit" value="0">
                                                        <x-lw.checkbox id="{{ $planId }}_{{ $featureKey }}_limit" name="{{ $featureKey }}_limit" data-lw-plugin="lwSwitchery" :checked="$feature['limit']" :label="__tr('Enable')" value="1" />
                                                        @else
                                                        <x-lw.input-field type="number" id="{{ $planId }}_{{ $featureKey }}_limit"
                                                            name="{{ $featureKey }}_limit" :label="__tr('Limit')"
                                                            required min="-1" placeholder="{{ $feature['description'] ?? '' }}"
                                                            value="{{ is_numeric($feature['limit'] ?? '') ? $feature['limit'] : '' }}"
                                                            :helpText="__tr('Use -1 for unlimited')" />
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>

                                <h4 class="text-danger mt-4 mb-3">{{ __tr('Charges') }}</h4>
                                @if (!__isEmpty($plan['charges']))
                                    <div class="row">
                                        @foreach ($plan['charges'] as $itemKey => $itemValue)
                                            @php
                                                $itemValue = $planDetails[$planKey]['charges'][$itemKey] ?? $itemValue;
                                            @endphp
                                            <div class="col-md-4 mb-3">
                                                <div class="card">
                                                    <div class="card-header py-2">
                                                        <strong>{{ ucfirst($itemKey) }}</strong>
                                                    </div>
                                                    <div class="card-body">
                                                        <x-lw.checkbox id="select_{{ $planId }}_{{ $itemKey }}"
                                                            name="{{ $itemKey }}_enabled" :checked="$itemValue['enabled']"
                                                            data-lw-plugin="lwSwitchery" :label="__tr('Enable this Charge')" />
                                                        <hr>
                                                        <x-lw.input-field type="text"
                                                            id="{{ $planId }}_{{ $itemKey }}_plan_price_id"
                                                            name="{{ $itemKey }}_plan_price_id"
                                                            :label="__tr('Stripe Plan Price ID')"
                                                            placeholder="{{ __tr('stripe plan price id') }}"
                                                            value="{{ $itemValue['price_id'] }}" />
                                                        <x-lw.input-field type="number"
                                                            id="{{ $planId }}_{{ $itemKey }}_charge"
                                                            name="{{ $itemKey }}_charge" :label="__tr('Charge Amount')"
                                                            min="0" placeholder="{{ __tr('Charge Amount') }}"
                                                            value="{{ $itemValue['charge'] }}">
                                                            <x-slot name="prependText">
                                                                {{ getCurrencySymbol() }}
                                                            </x-slot>
                                                            <x-slot name="appendText">
                                                                {{ getCurrency() }}
                                                            </x-slot>
                                                        </x-lw.input-field>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary">{{ __tr('Update') }}</button>
                                </div>
                            </x-lw.form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
