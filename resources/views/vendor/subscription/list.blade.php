@extends('layouts.app', ['title' => __tr('Subscriptions')])

@section('content')
@include('vendor.user.partials.header', [
'title' => __tr('Subscriptions'),
'description' => __tr('View all vendors and their subscription plans (Free, Manual, or Stripe)'),
'class' => 'col-lg-7'
])

<div class="container-fluid">
    <div class="row">
        <div class="col-xl-12">
            {{-- DATATABLE --}}
            <x-lw.datatable id="lwManageVendorsTable" :url="route('central.subscription.read.list')" data-page-length="100">
                <th data-template="#titleExtendedButtons" data-orderable="true" data-name="title">
                    <?= __tr('Vendor') ?>
                </th>
                <th data-order-by="true" data-order-type="desc" data-orderable="true" data-name="plan_type">
                    <?= __tr('Plan') ?>
                </th>
                <th data-orderable="true" data-name="plan_price">
                    <?= __tr('Price') ?>
                </th>
                <th data-template="#subscriptionTypeBadge" data-orderable="true" data-name="stripe_id">
                    <?= __tr('Type') ?>
                </th>
                <th data-template="#statusBadge" data-orderable="true" data-name="stripe_status">
                    <?= __tr('Status') ?>
                </th>
                <th data-orderable="true" data-name="stripe_price">
                    <?= __tr('Price ID') ?>
                </th>
                <th data-order-by="true" data-order-type="desc" data-orderable="true" data-name="created_at">
                    <?= __tr('Created At') ?>
                </th>
                <th data-orderable="true" data-name="ends_at">
                    <?= __tr('Ends At') ?>
                </th>
                <th data-template="#actionColumn" data-name="null">
                    <?= __tr('Actions') ?>
                </th>

            </x-lw.datatable>
            {{-- DATATABLE --}}
        </div>
    </div>
</div>

<!-- Change Plan Modal -->
<div class="modal fade" id="changePlanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= __tr('Change Vendor Plan') ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="changePlanForm">
                    <input type="hidden" id="changeVendorUid" name="vendor_uid">
                    <div class="form-group">
                        <label for="changePlanSelect"><?= __tr('Select Plan') ?></label>
                        <select class="form-control" id="changePlanSelect" name="plan">
                            <option value="free"><?= __tr('Free - Start') ?> ($0/mo)</option>
                            <option value="plan_1"><?= __tr('Pro') ?> ($29/mo)</option>
                            <option value="plan_2"><?= __tr('Enterprise') ?> ($99/mo)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="changeEndsAt"><?= __tr('Ends At') ?></label>
                        <input type="date" class="form-control" id="changeEndsAt" name="ends_at" required>
                        <small class="form-text text-muted"><?= __tr('Leave empty for no expiration') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="changeRemarks"><?= __tr('Remarks') ?></label>
                        <textarea class="form-control" id="changeRemarks" name="remarks" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= __tr('Cancel') ?></button>
                <button type="button" class="btn btn-primary" onclick="submitChangePlan()"><?= __tr('Save Changes') ?></button>
            </div>
        </div>
    </div>
</div>

<script type="text/template" id="titleExtendedButtons">
    <% if(_.isEmpty(__tData.title)){ %>
        NA
    <% } else { %>
        <a href="<%= __Utils.apiURL("{{ route('vendor.dashboard',['vendorIdOrUid'=>'vendorIdOrUid'])}}", {'vendorIdOrUid':__tData._uid}) %>">
            <%-__tData.title %>
        </a>
    <% } %>
    <% if(__tData.stripe_id === 'MANUAL_PENDING'){ %>
        <span class="badge badge-warning ml-1"><?= __tr('Pending Payment') ?></span>
    <% } %>
</script>

<script type="text/template" id="subscriptionTypeBadge">
    <% if(__tData.stripe_id === 'MANUAL_PENDING'){ %>
        <span class="badge badge-warning"><?= __tr('Manual (Pending)') ?></span>
    <% } else if(__tData.stripe_id === 'MANUAL'){ %>
        <span class="badge badge-info"><?= __tr('Manual') ?></span>
    <% } else if(!__tData.stripe_id || __tData.plan_type_raw === 'free'){ %>
        <span class="badge badge-secondary"><?= __tr('Free') ?></span>
    <% } else { %>
        <span class="badge badge-success"><?= __tr('Stripe') ?></span>
    <% } %>
</script>

<script type="text/template" id="statusBadge">
    <% if(__tData.stripe_status === 'active'){ %>
        <span class="badge badge-success"><?= __tr('Active') ?></span>
    <% } else if(__tData.stripe_status === 'pending'){ %>
        <span class="badge badge-warning"><?= __tr('Pending') ?></span>
    <% } else if(__tData.stripe_status === 'cancelled' || __tData.stripe_status === 'canceled'){ %>
        <span class="badge badge-danger"><?= __tr('Cancelled') ?></span>
    <% } else if(__tData.stripe_status === 'past_due'){ %>
        <span class="badge badge-warning"><?= __tr('Past Due') ?></span>
    <% } else if(__tData.stripe_status === 'trialing'){ %>
        <span class="badge badge-primary"><?= __tr('Trialing') ?></span>
    <% } else { %>
        <span class="badge badge-secondary"><%-__tData.stripe_status %></span>
    <% } %>
</script>

<script type="text/template" id="actionColumn">
    <button class="btn btn-sm btn-primary" onclick="openChangePlanModal('<%-__tData._uid%>', '<%-__tData.plan_type_raw%>')">
        <i class="fas fa-exchange-alt"></i> <?= __tr('Change Plan') ?>
    </button>
    <% if(__tData.manual_subscription_uid){ %>
        <a href="/central-console/manual-subscriptions/<%= __tData.manual_subscription_uid %>/get-update-data"
           class="btn btn-sm btn-info lw-ajax-link-action"
           data-toggle="modal"
           data-target="#lwEditManualSubscription"
           data-response-template="#lwEditManualSubscriptionBody">
            <i class="fas fa-edit"></i> <?= __tr('Edit Manual') ?>
        </a>
    <% } %>
</script>

<script>
function openChangePlanModal(vendorUid, currentPlan) {
    document.getElementById('changeVendorUid').value = vendorUid;
    document.getElementById('changePlanSelect').value = currentPlan;

    // Set default end date to 1 month from now if empty
    const endsAtInput = document.getElementById('changeEndsAt');
    if (!endsAtInput.value) {
        const date = new Date();
        date.setMonth(date.getMonth() + 1);
        endsAtInput.value = date.toISOString().split('T')[0];
    }

    $('#changePlanModal').modal('show');
}

function submitChangePlan() {
    const form = document.getElementById('changePlanForm');
    const formData = new FormData(form);

    fetch('{{ route("central.subscription.write.change_plan") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            vendor_uid: formData.get('vendor_uid'),
            plan: formData.get('plan'),
            ends_at: formData.get('ends_at'),
            remarks: formData.get('remarks')
        })
    })
    .then(response => response.json())
    .then(data => {
        // Check reaction code (1 = success)
        if (data.reaction === 1) {
            alert('<?= __tr("Plan changed successfully") ?>');
            $('#changePlanModal').modal('hide');
            $('#lwManageVendorsTable').DataTable().ajax.reload();
        } else {
            alert(data.message || '<?= __tr("Error changing plan") ?>');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('<?= __tr("Error changing plan") ?>');
    });
}
</script>
@endsection
