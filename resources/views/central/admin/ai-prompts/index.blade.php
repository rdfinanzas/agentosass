@extends('layouts.app')

@section('title', 'Prompts de IA')

@section('content')
<div class="content-wrapper">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Prompts de IA</h3>
                        <div class="card-tools">
                            <a href="{{ route('admin.ai-prompts.clear-cache') }}" class="btn btn-warning btn-sm">
                                <i class="fas fa-sync"></i> Limpiar Cache
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                    <!-- Alerta de fallas recientes -->
                    @if($recentFailures->isNotEmpty())
                        <div class="alert alert-danger alert-dismissible">
                            <h5><i class="fas fa-exclamation-triangle"></i> Alerta: Sistema usando Fallback</h5>
                            <p>El sistema ha tenido problemas para cargar prompts desde la base de datos y está usando los prompts hardcodeados como respaldo.</p>
                            <p><strong>Fallas recientes:</strong></p>
                            <ul class="mb-0">
                                @foreach($recentFailures as $failure)
                                <li>
                                    <strong>{{ $failure->prompt_type }}</strong>
                                    @if($failure->industry_type) ({{ $failure->industry_type }}) @endif
                                    - {{ $failure->failure_type_description }}
                                    <small class="text-muted">({{ $failure->created_at->diffForHumans() }})</small>
                                </li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn btn-sm btn-outline-danger mt-2" onclick="resolveFailures()">
                                <i class="fas fa-check"></i> Marcar como Resueltas
                            </button>
                        </div>
                    @endif

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Los prompts se almacenan en la base de datos y pueden ser editados sin necesidad de deploy.
                        Los cambios se aplican inmediatamente (con cache de 1 hora).
                    </div>

                    <!-- Prompt Global -->
                    <div class="mb-4">
                        <h4 class="text-primary">
                            <i class="fas fa-globe"></i> Prompt Global
                            <span class="badge badge-secondary">v{{ $groupedPrompts['global']->first()?->version ?? 0 }}</span>
                        </h4>
                        <p class="text-muted">Aplicable a TODOS los agentes de cualquier industria</p>
                        @if($groupedPrompts['global']->isNotEmpty())
                            @foreach($groupedPrompts['global'] as $prompt)
                                <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-2">
                                    <div>
                                        <strong>{{ $prompt->name }}</strong>
                                        <span class="badge badge-{{ $prompt->is_active ? 'success' : 'secondary' }}">
                                            {{ $prompt->is_active ? 'Activo' : 'Inactivo' }}
                                        </span>
                                        <small class="text-muted d-block">{{ Str::limit($prompt->content, 150) }}</small>
                                    </div>
                                    <a href="{{ route('admin.ai-prompts.edit', $prompt) }}" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                </div>
                            @endforeach
                        @else
                            <p class="text-muted">No hay prompt global configurado. Ejecuta el seeder.</p>
                        @endif
                    </div>

                    <!-- Prompts por Industria -->
                    <div class="mb-4">
                        <h4 class="text-primary">
                            <i class="fas fa-industry"></i> Prompts por Industria
                        </h4>
                        @if($groupedPrompts['industry']->isNotEmpty())
                            <div class="row">
                                @foreach($groupedPrompts['industry'] as $prompt)
                                    <div class="col-md-6 mb-3">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <h6 class="card-title">
                                                    {{ $prompt->industry_type }}
                                                    <span class="badge badge-secondary">v{{ $prompt->version }}</span>
                                                </h6>
                                                <p class="card-text small text-muted">{{ Str::limit($prompt->content, 100) }}</p>
                                                <a href="{{ route('admin.ai-prompts.edit', $prompt) }}" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-edit"></i> Editar
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted">No hay prompts de industria configurados. Ejecuta el seeder.</p>
                        @endif
                    </div>

                    <!-- Prompt de ReAct -->
                    <div class="mb-4">
                        <h4 class="text-primary">
                            <i class="fas fa-brain"></i> Prompt de ReAct
                            <span class="badge badge-secondary">v{{ $groupedPrompts['react']->first()?->version ?? 0 }}</span>
                        </h4>
                        <p class="text-muted">Patrón de pensamiento para la toma de decisiones</p>
                        @if($groupedPrompts['react']->isNotEmpty())
                            @foreach($groupedPrompts['react'] as $prompt)
                                <div class="d-flex align-items-center justify-content-between p-3 border rounded">
                                    <div>
                                        <strong>{{ $prompt->name }}</strong>
                                        <small class="text-muted d-block">{{ Str::limit($prompt->content, 150) }}</small>
                                    </div>
                                    <a href="{{ route('admin.ai-prompts.edit', $prompt) }}" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                </div>
                            @endforeach
                        @else
                            <p class="text-muted">No hay prompt de ReAct configurado. Ejecuta el seeder.</p>
                        @endif
                    </div>

                    <!-- Prompt de Formato -->
                    <div class="mb-4">
                        <h4 class="text-primary">
                            <i class="fas fa-align-left"></i> Prompt de Formato
                            <span class="badge badge-secondary">v{{ $groupedPrompts['format']->first()?->version ?? 0 }}</span>
                        </h4>
                        <p class="text-muted">Instrucciones de formato de respuesta</p>
                        @if($groupedPrompts['format']->isNotEmpty())
                            @foreach($groupedPrompts['format'] as $prompt)
                                <div class="d-flex align-items-center justify-content-between p-3 border rounded">
                                    <div>
                                        <strong>{{ $prompt->name }}</strong>
                                        <small class="text-muted d-block">{{ Str::limit($prompt->content, 150) }}</small>
                                    </div>
                                    <a href="{{ route('admin.ai-prompts.edit', $prompt) }}" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                </div>
                            @endforeach
                        @else
                            <p class="text-muted">No hay prompt de formato configurado. Ejecuta el seeder.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function resolveFailures() {
    if (!confirm('¿Marcar todas las fallas como resueltas?')) {
        return;
    }

    fetch('{{ route("admin.ai-prompts.failures.resolve") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Fallas marcadas como resueltas');
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'No se pudieron resolver las fallas'));
        }
    })
    .catch(error => {
        alert('Error de conexión: ' + error);
    });
}
</script>
@endsection
