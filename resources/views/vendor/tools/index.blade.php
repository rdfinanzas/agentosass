@extends('layouts.app')

@section('title', __tr('Herramientas Nativas'))

@section('no-plan-alert')
@endsection

@section('content')
<div class="header bg-primary pb-6 pt-5 pt-lg-6">
    <div class="container-fluid">
        <div class="header-body">
            <div class="row align-items-center py-4">
                <div class="col-lg-6 col-7">
                    <h6 class="h2 text-white d-inline-block mb-0">{{ __tr('Herramientas Nativas') }}</h6>
                    <nav aria-label="breadcrumb" class="d-inline-block ml-md-4">
                        <ol class="breadcrumb breadcrumb-links breadcrumb-dark">
                            <li class="breadcrumb-item"><a href="{{ route('vendor.console') }}"><i class="fas fa-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('vendor.ai-agent.setup') }}">{{ __tr('Agente') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __tr('Herramientas') }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-lg-6 col-5 text-right">
                    @if($activeAgent)
                    <a href="{{ route('vendor.ai-agent.setup') }}" class="btn btn-neutral">
                        <i class="fas fa-cog"></i> {{ __tr('Configurar Agente') }}
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt--7">
    @if(empty($tools))
        <!-- Empty State - No tools enabled -->
        <div class="row justify-content-center mt-5">
            <div class="col-lg-6 col-md-8">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <div class="icon icon-shape bg-gradient-warning text-white rounded-circle shadow mb-4 mx-auto" style="width: 80px; height: 80px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-tools fa-2x"></i>
                        </div>
                        <h3 class="heading mb-3">{{ __tr('Sin herramientas activadas') }}</h3>
                        <p class="text-muted mb-4">
                            {{ __tr('Ve a la configuración del agente para habilitar las herramientas nativas.') }}
                        </p>
                        @if($activeAgent)
                        <a href="{{ route('vendor.ai-agent.setup') }}" class="btn btn-primary">
                            <i class="fas fa-cog"></i> {{ __tr('Ir a Configuración') }}
                        </a>
                        @else
                        <a href="{{ route('vendor.ai-agent.setup') }}" class="btn btn-primary">
                            <i class="fas fa-plus"></i> {{ __tr('Crear Agente') }}
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- Tools Cards Grid -->
        <div class="row" id="toolsGrid">
            @foreach($tools as $key => $tool)
            <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                <div class="card card-lift--hover shadow tool-card" data-tool="{{ $key }}">
                    <div class="card-body text-center py-5">
                        <!-- Icon -->
                        <div class="icon icon-shape bg-gradient-{{ $tool['color'] }} text-white rounded-circle shadow mb-3 mx-auto" style="width: 64px; height: 64px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas {{ $tool['icon'] }} fa-2x"></i>
                        </div>

                        <!-- Name -->
                        <h5 class="card-title mb-2">{{ $tool['name'] }}</h5>

                        <!-- Divider -->
                        <hr class="my-3">

                        <!-- Counter Badge -->
                        <div class="tool-counter mb-3">
                            <span class="badge badge-{{ $tool['color'] }} p-2">
                                <i class="fas fa-spinner fa-spin mr-1 d-none"></i>
                                <span class="counter-text">--</span>
                            </span>
                        </div>

                        <!-- Manage Button -->
                        <a href="{{ route($tool['route']) }}" class="btn btn-sm btn-{{ $tool['color'] }}">
                            {{ __tr('Administrar') }} <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Load stats for each enabled tool
    loadToolStats();

    async function loadToolStats() {
        try {
            const response = await fetch('{{ route('vendor.ai-agent.tools.stats') }}', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            const result = await response.json();

            if (result.success && result.data) {
                updateToolCounters(result.data);
            }
        } catch (error) {
            console.error('Error loading tool stats:', error);
        }
    }

    function updateToolCounters(stats) {
        const toolConfig = {
            'appointments': {
                label: '{{ __tr('citas registradas') }}',
                icon: 'fa-calendar-check'
            },
            'products': {
                label: '{{ __tr('productos') }}',
                icon: 'fa-box'
            },
            'orders': {
                label: '{{ __tr('pedidos') }}',
                icon: 'fa-shopping-cart'
            },
            'customers': {
                label: '{{ __tr('clientes') }}',
                icon: 'fa-users'
            }
        };

        Object.keys(stats).forEach(toolKey => {
            const count = stats[toolKey];
            const config = toolConfig[toolKey];

            if (config) {
                const card = document.querySelector(`.tool-card[data-tool="${toolKey}"]`);
                if (card) {
                    const counterText = card.querySelector('.counter-text');
                    if (counterText) {
                        counterText.textContent = `${count} ${config.label}`;
                    }
                }
            }
        });
    }
});
</script>
@endpush
