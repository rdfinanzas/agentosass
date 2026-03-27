@extends('layouts.app')

@section('title', 'Prompt: ' . $aiPrompt->name)

@section('content')
<div class="content-wrapper">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-file-alt"></i> {{ $aiPrompt->name }}
                        </h3>
                        <div class="card-tools">
                            <a href="{{ route('admin.ai-prompts.index') }}" class="btn btn-default btn-sm">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                            <a href="{{ route('admin.ai-prompts.edit', $aiPrompt) }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-edit"></i> Editar
                            </a>
                        </div>
                    </div>

                <div class="card-body">
                    <!-- Información general -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <label class="text-muted">Tipo:</label>
                            <div><span class="badge badge-info">{{ $aiPrompt->type }}</span></div>
                        </div>
                        @if($aiPrompt->industry_type)
                        <div class="col-md-3">
                            <label class="text-muted">Industria:</label>
                            <div><span class="badge badge-primary">{{ $aiPrompt->industry_type }}</span></div>
                        </div>
                        @endif
                        <div class="col-md-3">
                            <label class="text-muted">Versión:</label>
                            <div><span class="badge badge-secondary">v{{ $aiPrompt->version }}</span></div>
                        </div>
                        <div class="col-md-3">
                            <label class="text-muted">Estado:</label>
                            <div>
                                <span class="badge badge-{{ $aiPrompt->is_active ? 'success' : 'secondary' }}">
                                    {{ $aiPrompt->is_active ? 'Activo' : 'Inactivo' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Variables disponibles -->
                    @if(!empty($aiPrompt->variables))
                    <div class="alert alert-info mb-4">
                        <h6><i class="fas fa-code"></i> Variables disponibles:</h6>
                        <div class="row">
                            @foreach($aiPrompt->variables as $var)
                            <div class="col-md-6 mb-2">
                                <code class="bg-light p-1">{{ '{' . $var['name'] . '}' }}</code>
                                <span class="text-muted">{{ $var['description'] ?? 'Sin descripción' }}</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Contenido crudo -->
                    <div class="mb-4">
                        <h6><i class="fas fa-file-code"></i> Contenido del Prompt:</h6>
                        <div class="card bg-light">
                            <div class="card-body">
                                <pre class="mb-0" style="white-space: pre-wrap; max-height: 400px; overflow-y: auto;">{{ $aiPrompt->content }}</pre>
                            </div>
                        </div>
                        <small class="text-muted">
                            Longitud: {{ strlen($aiPrompt->content) }} caracteres
                        </small>
                    </div>

                    <!-- Preview compilado -->
                    <div class="mb-4">
                        <h6><i class="fas fa-eye"></i> Preview (con variables de ejemplo):</h6>
                        <div class="card bg-light">
                            <div class="card-body">
                                <pre class="mb-0" style="white-space: pre-wrap; max-height: 400px; overflow-y: auto;">{{ $compiledPreview }}</pre>
                            </div>
                        </div>
                        <small class="text-muted">
                            Variables utilizadas:
                            @foreach($previewVariables as $key => $value)
                                <code>{{ '{' . $key . '}' }}</code> → <em>{{ $value }}</em>,
                            @endforeach
                        </small>
                    </div>

                    <!-- Metadata -->
                    <div class="row">
                        <div class="col-md-6">
                            <label class="text-muted">Creado:</label>
                            <div>{{ $aiPrompt->created_at?->diffForHumans() }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted">Última actualización:</label>
                            <div>{{ $aiPrompt->updated_at?->diffForHumans() }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
