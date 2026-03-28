@extends('layouts.app', ['title' => __tr('Storage Plans')])

@section('content')
    @include('vendor.user.partials.header', [
        'title' => __tr('Storage Plans Configuration'),
        'description' => '',
        'class' => 'col-lg-7'
    ])

    <div class="container-fluid mt-lg--6">
        <div class="row">
            <div class="col-xl-12">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                <form method="POST" action="{{ route('central.billing.storage-plans.save') }}" id="storagePlansForm">
                    @csrf

                    <!-- General Settings -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4 class="mb-0">{{ __tr('General Settings') }}</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="free_storage_gb">{{ __tr('Free Storage (GB)') }}</label>
                                        <input type="number" class="form-control" id="free_storage_gb" name="free_storage_gb"
                                            value="{{ $configurationData['free_storage_gb'] }}" min="0" max="10" required>
                                        <small class="form-text text-muted">{{ __tr('Free storage for all vendors') }}</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="storage_price_per_gb">{{ __tr('Price per GB ($)') }}</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">$</span>
                                            </div>
                                            <input type="number" class="form-control" id="storage_price_per_gb"
                                                name="storage_price_per_gb"
                                                value="{{ $configurationData['storage_price_per_gb'] }}" min="0" max="10"
                                                step="0.01" required>
                                        </div>
                                        <small class="form-text text-muted">{{ __tr('Base price per GB') }}</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="high_storage_threshold">{{ __tr('High Usage Alert (%)') }}</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="high_storage_threshold"
                                                name="high_storage_threshold"
                                                value="{{ $configurationData['high_storage_threshold'] }}" min="50" max="100"
                                                required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">{{ __tr('Alert when usage exceeds this %') }}</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Storage Plans -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">{{ __tr('Storage Plans') }}</h4>
                            <button type="button" class="btn btn-sm btn-success" onclick="addPlan()">
                                <i class="fa fa-plus"></i> {{ __tr('Add Plan') }}
                            </button>
                        </div>
                        <div class="card-body">
                            <div id="plansContainer">
                                @foreach($configurationData['storage_plans'] as $index => $plan)
                                    <div class="plan-row mb-3 p-3 border rounded">
                                        <div class="row">
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label>{{ __tr('Plan ID') }}</label>
                                                    <input type="text" class="form-control" name="plans[{{ $index }}][id]"
                                                        value="{{ $plan['id'] }}" required>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>{{ __tr('Name') }}</label>
                                                    <input type="text" class="form-control" name="plans[{{ $index }}][name]"
                                                        value="{{ $plan['name'] }}" required>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label>{{ __tr('GB') }}</label>
                                                    <input type="number" class="form-control" name="plans[{{ $index }}][gb]"
                                                        value="{{ $plan['gb'] }}" min="1" required>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label>{{ __tr('Price ($)') }}</label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">$</span>
                                                        </div>
                                                        <input type="number" class="form-control"
                                                            name="plans[{{ $index }}][price]" value="{{ $plan['price'] }}"
                                                            min="0" step="0.01" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label>{{ __tr('Description') }}</label>
                                                    <input type="text" class="form-control"
                                                        name="plans[{{ $index }}][description]"
                                                        value="{{ $plan['description'] }}" required>
                                                </div>
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-danger btn-sm mb-3"
                                                    onclick="removePlan(this)"
                                                    {{ $plan['price'] == 0 ? 'disabled' : '' }}>
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> {{ __tr('Save Plans') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        let planIndex = {{ count($configurationData['storage_plans']) }};

        function addPlan() {
            const container = document.getElementById('plansContainer');
            const newPlan = document.createElement('div');
            newPlan.className = 'plan-row mb-3 p-3 border rounded';
            newPlan.innerHTML = `
                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>{{ __tr('Plan ID') }}</label>
                            <input type="text" class="form-control" name="plans[${planIndex}][id]" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>{{ __tr('Name') }}</label>
                            <input type="text" class="form-control" name="plans[${planIndex}][name]" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>{{ __tr('GB') }}</label>
                            <input type="number" class="form-control" name="plans[${planIndex}][gb]" min="1" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>{{ __tr('Price ($)') }}</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">$</span>
                                </div>
                                <input type="number" class="form-control" name="plans[${planIndex}][price]" min="0" step="0.01" required>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>{{ __tr('Description') }}</label>
                            <input type="text" class="form-control" name="plans[${planIndex}][description]" required>
                        </div>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" class="btn btn-danger btn-sm mb-3" onclick="removePlan(this)">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
            container.appendChild(newPlan);
            planIndex++;
        }

        function removePlan(button) {
            if (confirm('{{ __tr('Are you sure you want to remove this plan?') }}')) {
                button.closest('.plan-row').remove();
            }
        }
    </script>
@endsection
