@extends('layouts.app')

@section('title', 'Editar Prompt: ' . $aiPrompt->name)

@section('content')
<div class="content-wrapper">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-edit"></i> Editar: {{ $aiPrompt->name }}
                            <span class="badge badge-secondary">v{{ $aiPrompt->version }}</span>
                        </h3>
                        <div class="card-tools">
                            <a href="{{ route('admin.ai-prompts.index') }}" class="btn btn-default btn-sm">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                        </div>
                    </div>

                <form method="POST" action="{{ route('admin.ai-prompts.update', $aiPrompt) }}">
                    @method('PUT')
                    @csrf

                    <div class="card-body">
                        <!-- Información del prompt -->
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="text-muted">Tipo:</label>
                                <span class="badge badge-info">{{ $aiPrompt->type }}</span>
                            </div>
                            @if($aiPrompt->industry_type)
                            <div class="col-md-4">
                                <label class="text-muted">Industria:</label>
                                <span class="badge badge-primary">{{ $aiPrompt->industry_type }}</span>
                            </div>
                            @endif
                            <div class="col-md-4">
                                <label class="text-muted">Estado:</label>
                                <span class="badge badge-{{ $aiPrompt->is_active ? 'success' : 'secondary' }}">
                                    {{ $aiPrompt->is_active ? 'Activo' : 'Inactivo' }}
                                </span>
                            </div>
                        </div>

                        <!-- Variables disponibles -->
                        @if(!empty($aiPrompt->variables))
                        <div class="alert alert-info">
                            <strong><i class="fas fa-code"></i> Variables disponibles:</strong>
                            <ul class="mb-0 pl-3">
                                @foreach($aiPrompt->variables as $var)
                                <li>
                                    <code>{{ '{' . $var['name'] . '}' }}</code>:
                                    {{ $var['description'] ?? 'Sin descripción' }}
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        <!-- Editor de contenido -->
                        <div class="form-group">
                            <label for="content">
                                <strong>Contenido del Prompt:</strong>
                            </label>
                            <textarea
                                name="content"
                                id="content"
                                class="form-control font-monospace"
                                rows="20"
                                required
                            >{{ old('content', $aiPrompt->content) }}</textarea>
                            <small class="form-text text-muted">
                                Usa las variables disponibles en el formato <code>{nombreVariable}</code>
                            </small>
                        </div>

                        <!-- Preview del prompt compilado -->
                        <div class="form-group">
                            <label>
                                <strong><i class="fas fa-eye"></i> Preview (con variables de ejemplo):</strong>
                            </label>
                            <div class="card bg-light">
                                <div class="card-body">
                                    <pre class="mb-0" style="white-space: pre-wrap; max-height: 300px; overflow-y: auto;">{{ $aiPrompt->getCompiledContent($previewVariables) }}</pre>
                                </div>
                            </div>
                        </div>

                        <!-- Checkbox de activación -->
                        <div class="form-check">
                            <input
                                type="checkbox"
                                name="is_active"
                                id="is_active"
                                class="form-check-input"
                                value="1"
                                {{ $aiPrompt->is_active ? 'checked' : '' }}
                            >
                            <label class="form-check-label" for="is_active">
                                <strong>Prompt activo</strong>
                            </label>
                            <small class="form-text text-muted d-block">
                                Los prompts inactivos no se utilizarán en las respuestas de la IA
                            </small>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>

                        @if($defaultPrompt)
                        <a href="{{ route('admin.ai-prompts.reset', $aiPrompt) }}"
                           class="btn btn-warning"
                           onclick="return confirm('¿Estás seguro de restaurar este prompt al valor por defecto? Se perderán los cambios personalizados.')">
                            <i class="fas fa-undo"></i> Restaurar al Valor por Defecto
                        </a>
                        @endif

                        <a href="{{ route('admin.ai-prompts.show', $aiPrompt) }}" class="btn btn-info">
                            <i class="fas fa-eye"></i> Ver Detalles
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-resize textarea
document.getElementById('content').addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = (this.scrollHeight) + 'px';
});

// Live preview update
document.getElementById('content').addEventListener('input', function() {
    // Opcional: Implementar actualización en vivo del preview
});
</script>
@endsection
