@extends('layouts.app', ['title' => __tr('Payment Pending')])

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-8 offset-xl-2">
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-clock text-warning" style="font-size: 5rem;"></i>
                    </div>
                    <h2 class="card-title mb-3"><?= __tr('Payment Pending') ?></h2>
                    <p class="text-muted mb-4">
                        <?= __tr('Your payment is being processed. We will notify you once it is approved. This usually takes a few minutes to a few hours.') ?>
                    </p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <?= __tr('You will receive an email notification when your payment is approved.') ?>
                    </div>
                    <a href="{{ route('vendor.dashboard', ['vendorIdOrUid' => $vendorUid]) }}" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> <?= __tr('Go to Dashboard') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
