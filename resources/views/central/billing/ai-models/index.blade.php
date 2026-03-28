@extends('layouts.app', ['title' => __tr('ai_models.title')])

@section('content')
<div class="container-fluid mt-5 pt-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">{{ __tr('ai_models.title') }}</h1>
            <p class="text-muted mb-0">{{ __tr('ai_models.subtitle') }}</p>
        </div>
        <a href="{{ route('central.billing.ai-models.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> {{ __tr('ai_models.add_new') }}
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>{{ __tr('ai_models.name') }}</th>
                            <th>{{ __tr('ai_models.provider') }}</th>
                            <th>{{ __tr('ai_models.type') }}</th>
                            <th>{{ __tr('ai_models.pricing') }}</th>
                            <th>{{ __tr('ai_models.status') }}</th>
                            <th>{{ __tr('ai_models.assignments') }}</th>
                            <th class="text-right">{{ __tr('common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($models as $model)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <form action="{{ route('central.billing.ai-models.set-default', $model) }}" method="POST" class="d-inline mr-2">
                                            @csrf
                                            @if($model->is_default)
                                                <button type="submit" class="badge badge-success border-0" title="{{ __tr('ai_models.default') }}">
                                                    <i class="fas fa-star"></i>
                                                </button>
                                            @else
                                                <button type="submit" class="badge badge-secondary border-0" title="{{ __tr('ai_models.set_default') }}">
                                                    <i class="far fa-star"></i>
                                                </button>
                                            @endif
                                        </form>
                                        <div>
                                            <strong>{{ $model->name }}</strong>
                                            <br>
                                            <small class="text-muted">{{ $model->model_id }}</small>
                                        </div>
                                    </div>
                                </td>
                                
                                <td>
                                    <span class="badge badge-info">
                                        {{ ucfirst($model->provider) }}
                                    </span>
                                </td>
                                
                                <td>
                                    <div class="dropdown">
                                        <button class="badge badge-secondary dropdown-toggle" type="button" data-toggle="dropdown">
                                            {{ __tr('ai_model.type_' . $model->type) }}
                                        </button>
                                        <div class="dropdown-menu">
                                            <form action="{{ route('central.billing.ai-models.update-type', $model) }}" method="POST" class="px-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="type" value="text">
                                                <button type="submit" class="dropdown-item btn-sm {{ $model->type == 'text' ? 'active' : '' }}">{{ __tr('ai_model.type_text') }}</button>
                                            </form>
                                            <form action="{{ route('central.billing.ai-models.update-type', $model) }}" method="POST" class="px-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="type" value="vision">
                                                <button type="submit" class="dropdown-item btn-sm {{ $model->type == 'vision' ? 'active' : '' }}">{{ __tr('ai_model.type_vision') }}</button>
                                            </form>
                                            <form action="{{ route('central.billing.ai-models.update-type', $model) }}" method="POST" class="px-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="type" value="audio">
                                                <button type="submit" class="dropdown-item btn-sm {{ $model->type == 'audio' ? 'active' : '' }}">{{ __tr('ai_model.type_audio') }}</button>
                                            </form>
                                            <form action="{{ route('central.billing.ai-models.update-type', $model) }}" method="POST" class="px-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="type" value="document">
                                                <button type="submit" class="dropdown-item btn-sm {{ $model->type == 'document' ? 'active' : '' }}">{{ __tr('ai_model.type_document') }}</button>
                                            </form>
                                            <form action="{{ route('central.billing.ai-models.update-type', $model) }}" method="POST" class="px-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="type" value="multimodal">
                                                <button type="submit" class="dropdown-item btn-sm {{ $model->type == 'multimodal' ? 'active' : '' }}">{{ __tr('ai_model.type_multimodal') }}</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                                
                                <td>
                                    <small>
                                        <div>Input: ${{ number_format($model->input_price_per_1k, 4) }}/1K</div>
                                        <div>Output: ${{ number_format($model->output_price_per_1k, 4) }}/1K</div>
                                    </small>
                                </td>
                                
                                <td>
                                    @if($model->is_active)
                                        <span class="badge badge-success">{{ __tr('common.active') }}</span>
                                    @else
                                        <span class="badge badge-secondary">{{ __tr('common.inactive') }}</span>
                                    @endif
                                </td>
                                
                                <td>
                                    <a href="{{ route('central.billing.ai-models.assignments', $model) }}" class="btn btn-sm btn-outline-info">
                                        <i class="fas fa-tasks"></i>
                                        {{ $model->assignments->count() }}
                                    </a>
                                </td>
                                
                                <td class="text-right">
                                    <div class="btn-group">
                                        <a href="{{ route('central.billing.ai-models.edit', $model) }}" 
                                           class="btn btn-sm btn-outline-primary"
                                           title="{{ __tr('common.edit') }}">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <form action="{{ route('central.billing.ai-models.toggle-active', $model) }}" 
                                              method="POST" 
                                              class="d-inline">
                                            @csrf
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-{{ $model->is_active ? 'warning' : 'success' }}"
                                                    title="{{ $model->is_active ? __tr('common.deactivate') : __tr('common.activate') }}">
                                                <i class="fas fa-{{ $model->is_active ? 'pause' : 'play' }}"></i>
                                            </button>
                                        </form>
                                        
                                        <form action="{{ route('central.billing.ai-models.destroy', $model) }}" 
                                              method="POST" 
                                              class="d-inline"
                                              onsubmit="return confirmDeleteModel()">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-danger"
                                                    title="{{ __tr('common.delete') }}">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <p class="text-muted mb-0">{{ __tr('ai_models.no_models') }}</p>
                                    <a href="{{ route('central.billing.ai-models.create') }}" class="btn btn-primary mt-2">
                                        {{ __tr('ai_models.add_first') }}
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-info-circle"></i> {{ __tr('ai_models.info_title') }}</h5>
        </div>
        <div class="card-body">
            <p>{{ __tr('ai_models.info_description') }}</p>
            
            <ul>
                <li>{{ __tr('ai_models.info_default') }}</li>
                <li>{{ __tr('ai_models.info_assignments') }}</li>
                <li>{{ __tr('ai_models.info_pricing') }}</li>
            </ul>
            
            <div class="alert alert-info mt-3">
                <strong>{{ __tr('ai_models.profit_margin_title') }}:</strong>
                {{ __tr('ai_models.profit_margin_description', ['percent' => config('pricing.profit_margin_percent')]) }}
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
function confirmDeleteModel() {
    return confirm('{{ __tr("ai_models.confirm_delete") }}');
}
</script>
@endsection
