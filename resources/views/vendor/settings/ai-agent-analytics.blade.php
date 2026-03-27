@extends('layouts.app', ['title' => __tr('Analytics - ') . ($agent->name ?? 'Agente')])

@section('content')
@include('vendor.user.partials.header', [
    'title' => __tr('Analytics de Rendimiento'),
    'description' => $agent->name ?? 'Agente',
])

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('vendor.ai-agent.setup') }}" class="btn btn-outline-secondary mb-2">
                <i class="fas fa-arrow-left"></i> {{ __tr('Volver') }}
            </a>
            <h4 class="mb-1">{{ $agent->name }}</h4>
            <p class="text-muted small mb-0">{{ __tr('Métricas de rendimiento del agente') }}</p>
        </div>
        <div class="d-flex gap-2">
            <select id="dateRange" class="form-control form-control-sm" style="width: auto;">
                <option value="7">{{ __tr('Últimos 7 días') }}</option>
                <option value="30" selected>{{ __tr('Últimos 30 días') }}</option>
                <option value="90">{{ __tr('Últimos 90 días') }}</option>
            </select>
            <button class="btn btn-outline-secondary btn-sm" onclick="loadAnalytics()">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>
    </div>

    <!-- Loading State -->
    <div id="loadingState" class="text-center py-5">
        <div class="spinner-border text-primary" role="status">
            <span class="sr-only">{{ __tr('Cargando...') }}</span>
        </div>
    </div>

    <!-- Analytics Content -->
    <div id="analyticsContent" class="d-none">
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">{{ __tr('Mensajes') }}</p>
                                <h3 class="mb-0" id="totalMessages">-</h3>
                            </div>
                            <div class="stat-icon bg-primary">
                                <i class="fas fa-comments"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">{{ __tr('Tokens') }}</p>
                                <h3 class="mb-0" id="totalTokens">-</h3>
                            </div>
                            <div class="stat-icon bg-info">
                                <i class="fas fa-coins"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">{{ __tr('Tiempo Promedio') }}</p>
                                <h3 class="mb-0"><span id="avgResponseTime">-</span>s</h3>
                            </div>
                            <div class="stat-icon bg-warning">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">{{ __tr('Eficiencia') }}</p>
                                <h3 class="mb-0" id="avgEfficiency">-</h3>
                            </div>
                            <div class="stat-icon bg-success">
                                <i class="fas fa-tachometer-alt"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">{{ __tr('Mensajes por Día') }}</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="messagesChart" height="200"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">{{ __tr('Herramientas') }}</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="toolsChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Sessions -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">{{ __tr('Sesiones Recientes') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __tr('Fecha') }}</th>
                                        <th>{{ __tr('Mensajes') }}</th>
                                        <th>{{ __tr('Tokens') }}</th>
                                        <th>{{ __tr('Tiempo') }}</th>
                                        <th>{{ __tr('Eficiencia') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="recentLogsTable">
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">{{ __tr('Cargando...') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .stat-card {
        border: none;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .stat-icon {
        width: 45px;
        height: 45px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        color: white;
    }
</style>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
let messagesChart = null;
let toolsChart = null;
const agentId = {{ $agent->id ?? 0 }};

$(document).ready(function() {
    loadAnalytics();
    $('#dateRange').on('change', loadAnalytics);
});

function loadAnalytics() {
    const days = $('#dateRange').val();
    const startDate = moment().subtract(days, 'days').format('YYYY-MM-DD');
    const endDate = moment().format('YYYY-MM-DD');

    $('#loadingState').removeClass('d-none');
    $('#analyticsContent').addClass('d-none');

    $.get(`{{ route('vendor.ai-agents.analytics', $agent->id) }}`, {
        start_date: startDate,
        end_date: endDate
    }, function(response) {
        $('#loadingState').addClass('d-none');
        $('#analyticsContent').removeClass('d-none');

        if (response.success) {
            updateSummaryCards(response.data.summary);
            renderMessagesChart(response.data.daily_stats);
            renderToolsChart(response.data.tool_usage);
            renderRecentLogs(response.data.recent_logs);
        }
    }).fail(function() {
        $('#loadingState').addClass('d-none');
        $('#analyticsContent').removeClass('d-none');
        $('#recentLogsTable').html('<tr><td colspan="5" class="text-center text-warning">{{ __tr("Error al cargar datos") }}</td></tr>');
    });
}

function updateSummaryCards(summary) {
    $('#totalMessages').text(summary.total_messages.toLocaleString());
    $('#totalTokens').text(formatNumber(summary.total_tokens));
    $('#avgResponseTime').text(summary.avg_response_time_seconds);
    $('#avgEfficiency').text(Math.round(summary.avg_efficiency_score));
}

function renderMessagesChart(dailyStats) {
    const ctx = document.getElementById('messagesChart').getContext('2d');
    if (messagesChart) messagesChart.destroy();

    const labels = dailyStats.map(s => moment(s.date).format('DD/MM'));
    const messages = dailyStats.map(s => s.messages);
    const tokens = dailyStats.map(s => Math.round(s.tokens / 1000));

    messagesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: '{{ __tr("Mensajes") }}',
                data: messages,
                borderColor: '#007bff',
                backgroundColor: 'rgba(0,123,255,0.1)',
                fill: true,
                tension: 0.4
            }, {
                label: '{{ __tr("Tokens (K)") }}',
                data: tokens,
                borderColor: '#17a2b8',
                backgroundColor: 'rgba(23,162,184,0.1)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true } }
        }
    });
}

function renderToolsChart(toolUsage) {
    const ctx = document.getElementById('toolsChart').getContext('2d');
    if (toolsChart) toolsChart.destroy();

    const labels = Object.keys(toolUsage).slice(0, 5);
    const data = Object.values(toolUsage).slice(0, 5);

    if (labels.length === 0) {
        $('#recentLogsTable').parent().parent().parent().find('.card-body').html('<p class="text-muted text-center">{{ __tr("No hay datos de herramientas aún") }}</p>');
        return;
    }

    toolsChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels.map(l => l.replace(/_/g, ' ').toUpperCase()),
            datasets: [{
                data: data,
                backgroundColor: ['#007bff', '#28a745', '#ffc107', '#17a2b8', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
        }
    });
}

function renderRecentLogs(logs) {
    const tbody = $('#recentLogsTable');

    if (logs.length === 0) {
        tbody.html('<tr><td colspan="5" class="text-center text-muted">{{ __tr("No hay datos disponibles. El agente aún no ha procesado mensajes.") }}</td></tr>');
        return;
    }

    tbody.html(logs.map(log => {
        const efficiencyClass = log.efficiency_score >= 75 ? 'success' : (log.efficiency_score >= 60 ? 'warning' : 'danger');
        const avgTime = log.message_count > 0 ? Math.round(log.total_time_ms / log.message_count / 1000) : 0;

        return `
            <tr>
                <td>${moment(log.created_at).format('DD/MM/YYYY HH:mm')}</td>
                <td>${log.message_count}</td>
                <td>${formatNumber(log.total_tokens)}</td>
                <td>${avgTime}s</td>
                <td><span class="badge badge-${efficiencyClass}">${log.efficiency_score}</span></td>
            </tr>
        `;
    }).join(''));
}

function formatNumber(num) {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
    return num.toString();
}
</script>
@endpush
