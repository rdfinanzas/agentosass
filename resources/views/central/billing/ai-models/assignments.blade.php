@extends('layouts.app')

@section('content')
<div class="container-fluid">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">{{ __tr('ai_models.assignments_title') }}</h1>
            <p class="text-muted mb-0">{{ __tr('ai_models.assignments_subtitle', ['name' => $aiModel->name]) }}</p>
        </div>
        <div>
            <a href="{{ route('central.billing.ai-models.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> {{ __tr('common.back') }}
            </a>
            <a href="{{ route('central.billing.ai-models.edit', $aiModel) }}" class="btn btn-outline-primary ml-2">
                <i class="fas fa-edit"></i> {{ __tr('common.edit_model') }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __tr('ai_models.model_info') }}</h5>
                </div>
                
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-4">{{ __tr('ai_models.name') }}</dt>
                        <dd class="col-sm-8">{{ $aiModel->name }}</dd>
                        
                        <dt class="col-sm-4">{{ __tr('ai_models.provider') }}</dt>
                        <dd class="col-sm-8">
                            <span class="badge badge-info">{{ ucfirst($aiModel->provider) }}</span>
                        </dd>
                        
                        <dt class="col-sm-4">{{ __tr('ai_models.type') }}</dt>
                        <dd class="col-sm-8">
                            <span class="badge badge-secondary">{{ __tr('ai_model.type_' . $aiModel->type) }}</span>
                        </dd>
                        
                        <dt class="col-sm-4">{{ __tr('ai_models.model_id') }}</dt>
                        <dd class="col-sm-8">
                            <code>{{ $aiModel->model_id }}</code>
                        </dd>
                        
                        <dt class="col-sm-4">{{ __tr('ai_models.pricing') }}</dt>
                        <dd class="col-sm-8">
                            <small>
                                Input: ${{ number_format($aiModel->input_price_per_1k, 4) }}/1K<br>
                                Output: ${{ number_format($aiModel->output_price_per_1k, 4) }}/1K
                            </small>
                        </dd>
                    </dl>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">{{ __tr('ai_models.add_assignment') }}</h5>
                </div>
                
                <div class="card-body">
                    <form action="{{ route('central.billing.ai-models.assignments.store', $aiModel) }}" method="POST">
                        @csrf
                        
                        <div class="form-group">
                            <label for="task_type">{{ __tr('ai_models.task_type') }} *</label>
                            <select class="form-control @error('task_type') is-invalid @enderror" 
                                    id="task_type" 
                                    name="task_type"
                                    required>
                                <option value="">{{ __tr('common.select') }}</option>
                                @foreach($taskTypes as $key => $label)
                                    <option value="{{ $key }}" {{ old('task_type') == $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('task_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="priority">{{ __tr('ai_models.priority') }} *</label>
                            <input type="number" 
                                   class="form-control @error('priority') is-invalid @enderror" 
                                   id="priority" 
                                   name="priority" 
                                   value="{{ old('priority', 0) }}"
                                   min="0"
                                   required>
                            <small class="form-text text-muted">{{ __tr('ai_models.priority_help') }}</small>
                            @error('priority')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-check mb-3">
                            <input type="checkbox" 
                                   class="form-check-input" 
                                   id="is_active" 
                                   name="is_active" 
                                   value="1"
                                   {{ old('is_active', true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">
                                {{ __tr('ai_models.is_active') }}
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-plus"></i> {{ __tr('ai_models.add_assignment') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __tr('ai_models.current_assignments') }}</h5>
                </div>
                
                <div class="card-body">
                    @if($aiModel->assignments->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __tr('ai_models.task_type') }}</th>
                                        <th>{{ __tr('ai_models.priority') }}</th>
                                        <th>{{ __tr('ai_models.status') }}</th>
                                        <th class="text-right">{{ __tr('common.actions') }}</th>
                                    </tr>
                                </thead>
                                
                                <tbody>
                                    @foreach($aiModel->assignments->sortByDesc('priority') as $assignment)
                                        <tr>
                                            <td>
                                                <span class="badge badge-primary">
                                                    {{ __tr('ai_model.task_' . $assignment->task_type) }}
                                                </span>
                                            </td>
                                            
                                            <td>
                                                <span class="badge badge-info">{{ $assignment->priority }}</span>
                                            </td>
                                            
                                            <td>
                                                @if($assignment->is_active)
                                                    <span class="badge badge-success">{{ __tr('common.active') }}</span>
                                                @else
                                                    <span class="badge badge-secondary">{{ __tr('common.inactive') }}</span>
                                                @endif
                                            </td>
                                            
                                            <td class="text-right">
                                                <form action="{{ route('central.billing.ai-models.assignments.destroy', [$aiModel, $assignment]) }}" 
                                                      method="POST" 
                                                      class="d-inline"
                                                      onsubmit="return confirm('{{ __tr('ai_models.confirm_delete_assignment') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    
                                                    <button type="submit" 
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="{{ __tr('common.delete') }}">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                            <p class="text-muted">{{ __tr('ai_models.no_assignments') }}</p>
                            <p class="small text-muted">{{ __tr('ai_models.assignments_info') }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> {{ __tr('ai_models.how_assignments_work') }}</h5>
                </div>
                
                <div class="card-body">
                    <p>{{ __tr('ai_models.assignments_explanation') }}</p>
                    
                    <ul>
                        <li>{{ __tr('ai_models.assignment_rule_1') }}</li>
                        <li>{{ __tr('ai_models.assignment_rule_2') }}</li>
                        <li>{{ __tr('ai_models.assignment_rule_3') }}</li>
                    </ul>

                    <div class="alert alert-info mt-3">
                        <strong>{{ __tr('ai_models.example') }}:</strong>
                        {{ __tr('ai_models.assignment_example') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
