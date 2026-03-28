@extends('layouts.app', ['title' => __tr('Profit Reports')])

@section('content')
    @include('vendor.user.partials.header', [
        'title' => __tr('Profit Reports'),
        'description' => __tr('Revenue, costs and profit analysis'),
        'class' => 'col-lg-7'
    ])

    <div class="container-fluid mt-lg--6">
        <!-- Period Selector -->
        <div class="row mb-4">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" action="{{ route('central.billing.profit-reports') }}"
                            class="form-inline">
                            <label class="mr-2">{{ __tr('Period:') }}</label>
                            <select name="period" class="form-control mr-3" onchange="this.form.submit()">
                                <option value="today" {{ $period == 'today' ? 'selected' : '' }}>{{ __tr('Today') }}
                                </option>
                                <option value="week" {{ $period == 'week' ? 'selected' : '' }}>{{ __tr('Last 7 Days') }}
                                </option>
                                <option value="month" {{ $period == 'month' ? 'selected' : '' }}>{{ __tr('This Month') }}
                                </option>
                                <option value="custom" {{ $period == 'custom' ? 'selected' : '' }}>{{ __tr('Custom Range') }}
                                </option>
                            </select>

                            @if($period == 'custom')
                                <input type="date" name="start_date" class="form-control mr-2"
                                    value="{{ request('start_date') }}">
                                <input type="date" name="end_date" class="form-control mr-2"
                                    value="{{ request('end_date') }}">
                                <button type="submit" class="btn btn-primary">{{ __tr('Apply') }}</button>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="card card-stats">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="card-title text-uppercase text-muted mb-0">{{ __tr('Revenue') }}</h5>
                                <span class="h2 font-weight-bold mb-0">
                                    ${{ number_format($report['summary']['total_revenue'], 2) }}
                                </span>
                            </div>
                            <div class="col-auto">
                                <div class="icon icon-shape bg-success text-white rounded-circle shadow">
                                    <i class="fa fa-dollar-sign"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card card-stats">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="card-title text-uppercase text-muted mb-0">{{ __tr('Costs') }}</h5>
                                <span class="h2 font-weight-bold mb-0">
                                    ${{ number_format($report['summary']['total_cost'], 2) }}
                                </span>
                            </div>
                            <div class="col-auto">
                                <div class="icon icon-shape bg-warning text-white rounded-circle shadow">
                                    <i class="fa fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card card-stats">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="card-title text-uppercase text-muted mb-0">{{ __tr('Profit') }}</h5>
                                <span class="h2 font-weight-bold mb-0">
                                    ${{ number_format($report['summary']['profit'], 2) }}
                                </span>
                            </div>
                            <div class="col-auto">
                                <div class="icon icon-shape bg-info text-white rounded-circle shadow">
                                    <i class="fa fa-coins"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card card-stats">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="card-title text-uppercase text-muted mb-0">{{ __tr('Margin') }}</h5>
                                <span class="h2 font-weight-bold mb-0">
                                    {{ $report['summary']['margin_percentage'] }}%
                                </span>
                            </div>
                            <div class="col-auto">
                                <div class="icon icon-shape bg-primary text-white rounded-circle shadow">
                                    <i class="fa fa-percentage"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Stats -->
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="mb-0">{{ __tr('Additional Statistics') }}</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <h5 class="text-muted">{{ __tr('Total Tokens Consumed') }}</h5>
                                <h2>{{ number_format($report['summary']['total_tokens']) }}</h2>
                            </div>
                            <div class="col-md-4 text-center">
                                <h5 class="text-muted">{{ __tr('Report Period') }}</h5>
                                <h2>{{ $report['start_date'] }} - {{ $report['end_date'] }}</h2>
                            </div>
                            <div class="col-md-4 text-center">
                                <h5 class="text-muted">{{ __tr('Avg Cost per 1K Tokens') }}>
                                <h2>
                                    ${{ $report['summary']['total_tokens'] > 0 ? number_format(($report['summary']['total_cost'] / $report['summary']['total_tokens']) * 1000, 4) : '0.0000' }}
                                </h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
