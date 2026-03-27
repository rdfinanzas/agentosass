@extends('layouts.app', ['title' => __tr('Payment Successful')])

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-8 offset-xl-2">
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
                    </div>
                    <h2 class="card-title mb-3"><?= __tr('Payment Successful!') ?></h2>
                    <p class="text-muted mb-4">
                        <?= __tr('Your subscription has been activated successfully. You can now enjoy all the benefits of your plan.') ?>
                    </p>
                    <a href="{{ route('vendor.dashboard', ['vendorIdOrUid' => $vendorUid]) }}" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> <?= __tr('Go to Dashboard') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
