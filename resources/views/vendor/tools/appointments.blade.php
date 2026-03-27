@extends('layouts.app')

@section('title', __tr('Agenda de Citas'))

@section('no-plan-alert')
@endsection

@section('content')
<div class="header bg-info pb-6 pt-5 pt-lg-6">
    <div class="container-fluid">
        <div class="header-body">
            <div class="row align-items-center py-4">
                <div class="col-lg-6 col-7">
                    <h6 class="h2 text-white d-inline-block mb-0">{{ __tr('Agenda de Citas') }}</h6>
                    <nav aria-label="breadcrumb" class="d-none d-md-inline-block ml-md-4">
                        <ol class="breadcrumb breadcrumb-links breadcrumb-dark">
                            <li class="breadcrumb-item"><a href="{{ route('vendor.console') }}"><i class="fas fa-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('vendor.ai-agent.setup') }}">{{ __tr('Agente') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __tr('Agenda') }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-lg-6 col-5 text-right">
                    <button type="button" class="btn btn-neutral" onclick="openAppointmentModal()">
                        <i class="fas fa-plus"></i> {{ __tr('Nueva Cita') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt--7">
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header border-0">
                    <div class="row align-items-center">
                        <div class="col">
                            <h3 class="mb-0">{{ __tr('Listado de Citas') }}</h3>
                        </div>
                        <div class="col text-right">
                            <input type="date" id="filterDate" class="form-control form-control-sm d-inline-block">
                            <select id="filterStatus" class="form-control form-control-sm d-inline-block ml-2">
                                <option value="">{{ __tr('Todos los estados') }}</option>
                                <option value="pending">{{ __tr('Pendientes') }}</option>
                                <option value="confirmed">{{ __tr('Confirmadas') }}</option>
                                <option value="completed">{{ __tr('Completadas') }}</option>
                                <option value="cancelled">{{ __tr('Canceladas') }}</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-items-center table-flush">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __tr('Fecha/Hora') }}</th>
                                <th>{{ __tr('Cliente') }}</th>
                                <th>{{ __tr('Servicio') }}</th>
                                <th>{{ __tr('Estado') }}</th>
                                <th class="text-right">{{ __tr('Acciones') }}</th>
                            </tr>
                        </thead>
                        <tbody id="appointmentsTableBody">
                            <tr><td colspan="5" class="text-center">{{ __tr('Cargando...') }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Crear/Editar Cita -->
<div class="modal fade" id="appointmentModal" tabindex="-1">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="appointmentModalTitle">{{ __tr('Nueva Cita') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="appointmentForm">
                    <input type="hidden" id="appointmentId">
                    <div class="form-group">
                        <label>{{ __tr('Nombre del cliente') }} *</label>
                        <input type="text" class="form-control" id="appointmentClientName" required>
                    </div>
                    <div class="form-group">
                        <label>{{ __tr('Teléfono') }} *</label>
                        <input type="text" class="form-control" id="appointmentClientPhone" required>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label>{{ __tr('Fecha') }} *</label>
                                <input type="date" class="form-control" id="appointmentDate" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label>{{ __tr('Hora') }} *</label>
                                <input type="time" class="form-control" id="appointmentTime" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>{{ __tr('Servicio') }}</label>
                        <input type="text" class="form-control" id="appointmentService">
                    </div>
                    <div class="form-group">
                        <label>{{ __tr('Notas') }}</label>
                        <textarea class="form-control" id="appointmentNotes" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __tr('Cancelar') }}</button>
                <button type="button" class="btn btn-primary" onclick="saveAppointment()">{{ __tr('Guardar') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentPage = 1;

function loadAppointments(page = 1) {
    const date = $('#filterDate').val();
    const status = $('#filterStatus').val();

    $.ajax({
        url: '{{ route("vendor.ai-agent.appointments.list") }}',
        data: { page, date_from: date, date_to: date, status },
        success: function(response) {
            renderAppointments(response.data.data);
            currentPage = page;
        }
    });
}

function renderAppointments(appointments) {
    const tbody = $('#appointmentsTableBody');
    tbody.empty();

    if (appointments.length === 0) {
        tbody.html('<tr><td colspan="5" class="text-center">{{ __tr("No hay citas") }}</td></tr>');
        return;
    }

    appointments.forEach(appt => {
        const statusColors = {
            pending: 'warning',
            confirmed: 'info',
            completed: 'success',
            cancelled: 'danger'
        };
        const statusLabels = {
            pending: '{{ __tr("Pendiente") }}',
            confirmed: '{{ __tr("Confirmada") }}',
            completed: '{{ __tr("Completada") }}',
            cancelled: '{{ __tr("Cancelada") }}'
        };

        const row = `
            <tr>
                <td>
                    <div class="font-weight-bold">${appt.date}</div>
                    <small class="text-muted">${appt.time}</small>
                </td>
                <td>
                    <div>${appt.client_name}</div>
                    <small class="text-muted">${appt.client_phone}</small>
                </td>
                <td>${appt.service || '-'}</td>
                <td><span class="badge badge-${statusColors[appt.status]}">${statusLabels[appt.status]}</span></td>
                <td class="text-right">
                    <button class="btn btn-sm btn-outline-primary" onclick="editAppointment(${appt.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteAppointment(${appt.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        tbody.append(row);
    });
}

function openAppointmentModal(appt = null) {
    $('#appointmentForm')[0].reset();
    $('#appointmentId').val('');

    if (appt) {
        $('#appointmentModalTitle').text('{{ __tr("Editar Cita") }}');
        $('#appointmentId').val(appt.id);
        $('#appointmentClientName').val(appt.client_name);
        $('#appointmentClientPhone').val(appt.client_phone);
        $('#appointmentDate').val(appt.date);
        $('#appointmentTime').val(appt.time);
        $('#appointmentService').val(appt.service);
        $('#appointmentNotes').val(appt.notes);
    } else {
        $('#appointmentModalTitle').text('{{ __tr("Nueva Cita") }}');
    }

    $('#appointmentModal').modal('show');
}

function editAppointment(id) {
    // Implementar si se necesita editar
}

function saveAppointment() {
    const id = $('#appointmentId').val();
    const data = {
        client_name: $('#appointmentClientName').val(),
        client_phone: $('#appointmentClientPhone').val(),
        date: $('#appointmentDate').val(),
        time: $('#appointmentTime').val(),
        service: $('#appointmentService').val(),
        notes: $('#appointmentNotes').val(),
        status: 'pending',
    };

    const url = id
        ? '{{ route("vendor.ai-agent.appointments.update", "__ID__") }}'.replace('__ID__', id)
        : '{{ route("vendor.ai-agent.appointments.store") }}';
    const method = id ? 'PUT' : 'POST';

    $.ajax({
        url,
        method,
        data,
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function(response) {
            $('#appointmentModal').modal('hide');
            Swal.fire('{{ __tr("Éxito") }}', response.message, 'success');
            loadAppointments(currentPage);
        },
        error: function(xhr) {
            Swal.fire('{{ __tr("Error") }}', xhr.responseJSON?.message || '{{ __tr("Error al guardar") }}', 'error');
        }
    });
}

function deleteAppointment(id) {
    Swal.fire({
        title: '{{ __tr("¿Eliminar cita?") }}',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: '{{ __tr("Sí, eliminar") }}',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '{{ route("vendor.ai-agent.appointments.destroy", "__ID__") }}'.replace('__ID__', id),
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    Swal.fire('{{ __tr("Eliminado") }}', response.message, 'success');
                    loadAppointments(currentPage);
                }
            });
        }
    });
}

$(document).ready(function() {
    loadAppointments();
    $('#filterDate, #filterStatus').on('change', () => loadAppointments(1));
});
</script>
@endpush
