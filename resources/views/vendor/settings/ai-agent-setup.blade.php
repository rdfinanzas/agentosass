@extends('layouts.app', ['title' => __tr('AI Agent Setup')])

@section('content')
    @include('vendor.user.partials.header', ['title' => __tr('AI Agent Setup'), 'description' => __tr('Configure your AI Agent settings'), 'class' => 'col-lg-12'])

    <style>
        /* Bot type cards - Avatar style */
        .bot-type-card {
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            background: linear-gradient(145deg, #f8f9fa, #e9ecef);
            border-radius: 20px;
            overflow: hidden;
        }

        .bot-type-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        .bot-type-card .bot-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            box-shadow: 0 8px 20px rgba(40, 167, 69, 0.4);
            position: relative;
        }

        .bot-type-card .bot-avatar::before {
            content: '';
            position: absolute;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            border: 3px solid rgba(40, 167, 69, 0.2);
            animation: pulse 2s infinite;
        }

        .bot-type-card .bot-avatar::after {
            content: '🤖';
            position: absolute;
            font-size: 1.2rem;
            top: 5px;
            right: 5px;
            background: #28a745;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
                opacity: 0.5;
            }

            50% {
                transform: scale(1.1);
                opacity: 0.2;
            }
        }

        .bot-type-card.selected {
            background: linear-gradient(145deg, #d4edda, #c3e6cb);
            border: 2px solid #28a745;
        }

        .bot-type-card.selected .bot-avatar {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            box-shadow: 0 8px 20px rgba(40, 167, 69, 0.4);
        }

        .bot-type-card.border-dashed {
            border: 2px dashed #6c757d;
        }

        /* Active bot display - Avatar style */
        .active-bot-display {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            color: white !important;
            border-radius: 25px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        .active-bot-display h2,
        .active-bot-display h3,
        .active-bot-display h4,
        .active-bot-display h5,
        .active-bot-display h6 {
            color: white !important;
        }

        .active-bot-display p,
        .active-bot-display small {
            color: rgba(255, 255, 255, 0.85) !important;
        }

        .active-bot-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin-right: 1.5rem;
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
            position: relative;
        }

        .active-bot-avatar::before {
            content: '';
            position: absolute;
            width: 115px;
            height: 115px;
            border-radius: 50%;
            border: 3px solid rgba(40, 167, 69, 0.3);
            animation: pulse-glow 2s infinite;
        }

        @keyframes pulse-glow {

            0%,
            100% {
                transform: scale(1);
                opacity: 0.5;
            }

            50% {
                transform: scale(1.1);
                opacity: 0.2;
            }
        }

        .active-bot-status {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .active-bot-status.active {
            background: rgba(40, 167, 69, 0.3);
            color: #28a745;
        }

        .active-bot-status.inactive {
            background: rgba(220, 53, 69, 0.3);
            color: #dc3545;
        }

        .agent-channel-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            font-size: 0.8rem;
            margin: 0.25rem;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: #28a745;
        }

        input:focus+.slider {
            box-shadow: 0 0 1px #28a745;
        }

        input:checked+.slider:before {
            transform: translateX(26px);
        }
    </style>

    <div class="row">
        <div class="col-lg-12">
            <!-- ALERTA DE DRAFTS PENDIENTES -->
            @if(count($pendingDrafts) > 0)
                <div class="mb-4">
                    <h5 class="mb-3">
                        <i class="fas fa-exclamation-circle text-warning"></i>
                        {{ __tr('Agentes sin terminar') }}
                        <span class="badge badge-warning">{{ count($pendingDrafts) }}</span>
                    </h5>
                    <div class="row">
                        @foreach($pendingDrafts as $draft)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card border-warning h-100 pending-draft-card" data-draft-id="{{ $draft['id'] }}">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="avatar rounded-circle bg-warning text-white mr-3"
                                                style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-robot"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0">{{ $draft['agent_name'] ?: __tr('Agente sin nombre') }}</h6>
                                                <small class="text-muted">{{ ucfirst($draft['industry']) }} •
                                                    {{ $draft['time_ago'] }}</small>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <a href="{{ route('vendor.ai-agent.create') }}?industry={{ $draft['industry'] }}"
                                                class="btn btn-sm btn-success">
                                                <i class="fas fa-play mr-1"></i> {{ __tr('Continuar') }}
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                onclick="discardPendingDraft({{ $draft['id'] }})">
                                                <i class="fas fa-times mr-1"></i> {{ __tr('Descartar') }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1"><i class="fas fa-robot text-primary"></i> {{ __tr('Mi Asistente Inteligente') }}</h2>
                    <p class="text-muted">{{ __tr('Configura tu bot para atender automáticamente a tus clientes.') }}</p>
                </div>
            </div>

            <!-- Main Content -->
            <div id="aiAgentsContent">

                @if($activeAgent)
                    <!-- ACTIVE BOT DISPLAY -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="active-bot-display">
                                <div class="text-center">
                                    <div class="active-bot-avatar mx-auto mb-3">🤖</div>
                                    <h4 class="mb-2">{{ $activeAgent->name }}</h4>
                                    <span class="active-bot-status {{ $activeAgent->is_active ? 'active' : 'inactive' }}">
                                        <i class="fas fa-circle mr-1"></i>
                                        {{ $activeAgent->is_active ? __tr('Activo') : __tr('Inactivo') }}
                                    </span>
                                </div>
                            </div>

                            <!-- Quick Actions -->
                            <div class="card mt-3">
                                <div class="card-body">
                                    <h6 class="mb-3">{{ __tr('Acciones Rápidas') }}</h6>
                                    <div class="d-grid gap-2">
                                        <a href="{{ route('vendor.ai-agent-simulator.index') }}?agent_id={{ $activeAgent->id }}"
                                            class="btn btn-outline-warning">
                                            <i class="fas fa-play-circle mr-2"></i> {{ __tr('Simular Agente') }}
                                        </a>
                                        <a href="{{ route('vendor.ai-agent.analytics', $activeAgent->id) }}"
                                            class="btn btn-outline-primary">
                                            <i class="fas fa-chart-line mr-2"></i> {{ __tr('Analíticas') }}
                                        </a>
                                        <a href="{{ route('vendor.ai-agent.channels.page', $activeAgent->id) }}"
                                            class="btn btn-outline-info">
                                            <i class="fas fa-plug mr-2"></i> {{ __tr('Canales') }}
                                        </a>
                                        <a href="{{ route('vendor.ai-agent.edit', $activeAgent->id) }}"
                                            class="btn btn-outline-success">
                                            <i class="fas fa-cog mr-2"></i> {{ __tr('Configurar') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-info-circle"></i> {{ __tr('Información del Agente') }}
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-sm-6 mb-3">
                                            <small class="text-muted">{{ __tr('Industria') }}</small>
                                            <div class="font-weight-bold">{{ ucfirst($activeAgent->industry_type) }}</div>
                                        </div>
                                        <div class="col-sm-6 mb-3">
                                            <small class="text-muted">{{ __tr('Rol') }}</small>
                                            <div class="font-weight-bold">{{ $activeAgent->role_type_label ?? '-' }}</div>
                                        </div>
                                        <div class="col-sm-6 mb-3">
                                            <small class="text-muted">{{ __tr('Creado') }}</small>
                                            <div class="font-weight-bold">{{ $activeAgent->created_at->format('d/m/Y') }}</div>
                                        </div>
                                        <div class="col-sm-6 mb-3">
                                            <small class="text-muted">{{ __tr('Estado') }}</small>
                                            <div>
                                                @if($activeAgent->is_active)
                                                    <span class="badge badge-success">{{ __tr('Activo') }}</span>
                                                @else
                                                    <span class="badge badge-secondary">{{ __tr('Inactivo') }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    @if($activeAgent->description)
                                        <div class="mt-3">
                                            <small class="text-muted">{{ __tr('Descripción') }}</small>
                                            <p class="mb-0">{{ $activeAgent->description }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Connected Channels -->
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-plug"></i> {{ __tr('Canales Conectados') }}</h6>
                                </div>
                                <div class="card-body">
                                    @if($activeAgent->channels && $activeAgent->channels->count() > 0)
                                        @foreach($activeAgent->channels as $channel)
                                            <span class="agent-channel-badge">
                                                <i class="{{ $channel->getIcon() }} mr-1"></i>
                                                {{ $channel->getChannelName() }}
                                            </span>
                                        @endforeach
                                    @else
                                        <p class="text-muted mb-0">{{ __tr('No hay canales conectados aún.') }}</p>
                                        <a href="{{ route('vendor.ai-agent.channels.page', $activeAgent->id) }}"
                                            class="btn btn-sm btn-primary mt-2">
                                            <i class="fas fa-plus mr-1"></i> {{ __tr('Conectar Canal') }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Other Agents -->
                    @if($agents->count() > 1)
                        <div class="card mt-4">
                            <div class="card-header">
                                <h6 class="mb-0">{{ __tr('Otros Agentes') }} ({{ $agents->count() - 1 }})</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    @foreach($agents->skip(1) as $agent)
                                        <div class="col-md-4 mb-3">
                                            <div class="card h-100">
                                                <div class="card-body text-center">
                                                    <div class="bot-avatar mb-2" style="width: 80px; height: 80px; font-size: 2.5rem;">
                                                        {{ $agent->industry_icon ?: '🤖' }}
                                                    </div>
                                                    <h6 class="mb-1">{{ $agent->name }}</h6>
                                                    <p class="text-muted small mb-2">{{ ucfirst($agent->industry_type) }}</p>
                                                    @if($agent->is_active)
                                                        <span class="badge badge-success mb-2">{{ __tr('Activo') }}</span>
                                                    @else
                                                        <span class="badge badge-secondary mb-2">{{ __tr('Inactivo') }}</span>
                                                    @endif
                                                    <div>
                                                        <a href="{{ route('vendor.ai-agent.edit', $agent->id) }}"
                                                            class="btn btn-sm btn-outline-primary">
                                                            {{ __tr('Configurar') }}
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Botón para crear nuevo agente -->
                    <div class="mt-4 text-center">
                        <a href="{{ route('vendor.ai-agent.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus mr-1"></i> {{ __tr('Crear Nuevo Agente') }}
                        </a>
                    </div>
                @else
                    <!-- SELECT BOT TYPE - Mostrar cuando no hay agente -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-robot"></i>
                                {{ __tr('Selecciona el tipo de negocio para tu asistente') }}</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted mb-4">
                                {{ __tr('Elige el tipo de bot que necesitas. Cada uno viene con herramientas especializadas para tu rubro.') }}
                            </p>
                            <div class="row">
                                @forelse($availableIndustries as $key => $industry)
                                    <div class="col-md-3 mb-3">
                                        <div class="card bot-type-card text-center {{ $key === 'custom' ? 'border-dashed' : '' }}"
                                            onclick="selectIndustryAndCheckDraft('{{ $key }}', '{{ \Illuminate\Support\Str::ascii($industry['name'] ?? '') }}')">
                                            <div class="card-body">
                                                <div class="bot-avatar"
                                                    style="{{ $key === 'custom' ? 'background: #6c757d;' : '' }}">
                                                    {{ $industry['icon'] ?? '🔧' }}
                                                </div>
                                                <h3 class="mb-2">{{ __tr($industry['name']) }}</h3>
                                                <p class="text-muted small mb-3">
                                                    {{ __tr($industry['description'] ?? '') }}
                                                </p>
                                                <div class="mt-2">
                                                    @if($key === 'custom')
                                                        <span class="badge badge-secondary">{{ __tr('Flexible') }}</span>
                                                    @else
                                                        <span class="badge badge-info">{{ __tr('4 Herramientas') }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-center">
                                        <div class="alert alert-warning">
                                            {{ __tr('No hay industrias disponibles. Contacta al administrador.') }}
                                        </div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Info Section -->
                <div class="card">
                    <div class="card-body">
                        <h6><i class="fas fa-info-circle text-info"></i> {{ __tr('¿Cómo funciona?') }}</h6>
                        <p class="text-muted small mb-0">
                            {{ __tr('Tu asistente viene pre-configurado con herramientas especializadas para tu rubro. Solo necesitas conectar tus APIs externas para que pueda acceder a información en tiempo real como stock, precios, turnos, etc.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        // Rutas necesarias
        var aiAgentRoutes = {
            toggleEnable: "{{ route('vendor.settings.write.update') }}",
            draftGet: "{{ route('vendor.ai-agents.draft.get') }}",
            draftDelete: "{{ route('vendor.ai-agents.draft.delete') }}",
            destroy: "{{ route('vendor.ai-agents.destroy', ['id' => '__ID__']) }}",
        };

        // ============================================
        // SELECCIONAR INDUSTRIA Y NAVEGAR
        // ============================================
        function selectIndustryAndCheckDraft(industry, industryName) {
            window.location.href = `{{ route('vendor.ai-agent.create') }}?industry=${industry}`;
            // Verificar si hay un draft pendiente de otra industria
            // fetch(aiAgentRoutes.draftGet, {
            //     method: 'GET',
            //     headers: {
            //         'X-CSRF-TOKEN': '{{ csrf_token() }}'
            //     }
            // })
            // .then(response => response.json())
            // .then(response => {
            //     if (response.success && response.data && response.data.agentIndustryType && response.data.agentIndustryType !== industry) {
            //         // Hay un draft de otra industria - mostrar confirmación
            //         Swal.fire({
            //             title: '{{ __tr("¿Tienes un agente sin terminar?") }}',
            //             html: `{{ __tr("Estás creando un agente de") }} <strong>${response.data.agentIndustryType}</strong>.<br>{{ __tr("¿Quieres descartarlo y empezar uno nuevo?") }}`,
            //             icon: 'warning',
            //             showCancelButton: true,
            //             confirmButtonText: '{{ __tr("Sí, descartar y empezar nuevo") }}',
            //             cancelButtonText: '{{ __tr("Cancelar") }}',
            //             confirmButtonColor: '#dc3545',
            //             cancelButtonColor: '#6c757d'
            //         }).then((result) => {
            //             if (result.isConfirmed) {
            //                 navigateToConfig(industry);
            //             }
            //         });
            //     } else {
            //         navigateToConfig(industry);
            //     }
            // })
            // .catch(() => {
            //     navigateToConfig(industry);
            // });
        }

        function navigateToConfig(industry) {
            window.location.href = `{{ route('vendor.ai-agent.create') }}?industry=${industry}`;
        }

        // ============================================
        // DESCARTAR DRAFT PENDIENTE
        // ============================================
        function discardPendingDraft(draftId) {
            Swal.fire({
                title: '{{ __tr("¿Descartar agente?") }}',
                text: '{{ __tr("Se perderán todos los datos del agente que empezaste. ¿Estás seguro?") }}',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '{{ __tr("Sí, descartar") }}',
                cancelButtonText: '{{ __tr("Cancelar") }}',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ url('vendor-console/ai-agents/draft') }}/${draftId}`,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        success: function () {
                            // Eliminar solo la card del draft específico
                            $(`.pending-draft-card[data-draft-id="${draftId}"]`).fadeOut(function () {
                                $(this).remove();
                                // Si no quedan más drafts, recargar la página
                                if ($('.pending-draft-card').length === 0) {
                                    location.reload();
                                }
                            });
                            Swal.fire({
                                title: '{{ __tr("Descartado") }}',
                                text: '{{ __tr("El draft ha sido eliminado.") }}',
                                icon: 'success',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        },
                        error: function (xhr) {
                            Swal.fire({
                                title: '{{ __tr("Error") }}',
                                text: xhr.responseJSON?.message || '{{ __tr("No se pudo eliminar el draft") }}',
                                icon: 'error'
                            });
                        }
                    });
                }
            });
        }
    </script>
@endpush