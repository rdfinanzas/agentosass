@extends('layouts.app', ['title' => __tr('Credit Tracking')])

@section('content')
    @include('vendor.user.partials.header', [
        'title' => __tr('Credit Tracking'),
        'description' => __tr('Monitor vendor credits and usage'),
        'class' => 'col-lg-7'
    ])

    <div class="container-fluid mt-lg--6">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="mb-0">{{ __tr('Vendor Credits') }}</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __tr('Vendor') }}</th>
                                        <th>{{ __tr('Balance') }}</th>
                                        <th>{{ __tr('Total Spent') }}</th>
                                        <th>{{ __tr('Status') }}</th>
                                        <th>{{ __tr('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($vendors as $vendor)
                                        <tr>
                                            <td>
                                                <strong>{{ $vendor->title ?? $vendor->name }}</strong>
                                                <br>
                                                <small class="text-muted">ID: {{ $vendor->_id }}</small>
                                            </td>
                                            <td>
                                                <span class="h5 {{ $vendor->balance <= 0 ? 'text-danger' : ($vendor->balance < 5 ? 'text-warning' : 'text-success') }}">
                                                    ${{ number_format($vendor->balance, 2) }}
                                                </span>
                                            </td>
                                            <td>
                                                ${{ number_format($vendor->total_spent, 2) }}
                                            </td>
                                            <td>
                                                @if($vendor->credit_status == 'active')
                                                    <span class="badge badge-success">{{ __tr('Active') }}</span>
                                                @elseif($vendor->credit_status == 'low')
                                                    <span class="badge badge-warning">{{ __tr('Low') }}</span>
                                                @else
                                                    <span class="badge badge-danger">{{ __tr('Empty') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{ route('central.billing.credit-tracking.details', $vendor->_id) }}"
                                                    class="btn btn-sm btn-info">
                                                    <i class="fa fa-eye"></i> {{ __tr('View') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center">
                                                {{ __tr('No vendors found') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            {{ $vendors->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
