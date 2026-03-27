@extends('layouts.app', ['title' => __tr('Payment Failed')])

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-8 offset-xl-2">
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-times-circle text-danger" style="font-size: 5rem;"></i>
                    </div>
                    <h2 class="card-title mb-3"><?= __tr('Payment Failed') ?></h2>
                    <p class="text-muted mb-4">
                        <?= __tr('Your payment could not be processed. Please try again or contact support if the problem persists.') ?>
                    </p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?= __tr('If you completed the payment but see this message, please contact support with your payment details.') ?>
                    </div>
                    <div class="mt-4">
                        <a href="{{ route('subscription.read.show') }}" class="btn btn-primary">
                            <i class="fas fa-redo"></i> <?= __tr('Try Again') ?>
                        </a>
                        <a href="{{ route('vendor.dashboard', ['vendorIdOrUid' => $vendorUid]) }}" class="btn btn-secondary">
                            <?= __tr('Go to Dashboard') ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
