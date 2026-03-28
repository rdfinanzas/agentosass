<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\AiModelAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AiModelController extends Controller
{
    public function index(): View
    {
        $models = AiModel::with('assignments')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        return view('central.billing.ai-models.index', compact('models'));
    }

    public function create(): View
    {
        $providers = $this->getProviders();
        $types = $this->getTypes();
        
        return view('central.billing.ai-models.create', compact('providers', 'types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'provider' => 'required|string|max:50',
            'model_id' => 'required|string|max:100|unique:ai_models,model_id',
            'type' => 'required|in:text,vision,audio,document,multimodal',
            'input_price_per_1k' => 'required|numeric|min:0',
            'output_price_per_1k' => 'required|numeric|min:0',
            'max_tokens' => 'required|integer|min:1',
            'capabilities' => 'nullable|array',
            'base_url' => 'nullable|url|max:255',
            'api_key_config_key' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'display_order' => 'integer|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_default'] = $request->boolean('is_default', false);
        
        if ($validated['is_default']) {
            AiModel::where('type', $validated['type'])->update(['is_default' => false]);
        }

        AiModel::create($validated);

        return redirect()
            ->route('central.billing.ai-models.index')
            ->with('success', __tr('ai_model.created_successfully'));
    }

    public function edit(AiModel $aiModel): View
    {
        $providers = $this->getProviders();
        $types = $this->getTypes();
        
        return view('central.billing.ai-models.edit', compact('aiModel', 'providers', 'types'));
    }

    public function update(Request $request, AiModel $aiModel): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'provider' => 'required|string|max:50',
            'model_id' => 'required|string|max:100|unique:ai_models,model_id,' . $aiModel->id,
            'type' => 'required|in:text,vision,audio,document,multimodal',
            'input_price_per_1k' => 'required|numeric|min:0',
            'output_price_per_1k' => 'required|numeric|min:0',
            'max_tokens' => 'required|integer|min:1',
            'capabilities' => 'nullable|array',
            'base_url' => 'nullable|url|max:255',
            'api_key_config_key' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'display_order' => 'integer|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_default'] = $request->boolean('is_default', false);
        
        if ($validated['is_default'] && !$aiModel->is_default) {
            AiModel::where('type', $validated['type'])
                ->where('id', '!=', $aiModel->id)
                ->update(['is_default' => false]);
        }

        $aiModel->update($validated);

        return redirect()
            ->route('central.billing.ai-models.index')
            ->with('success', __tr('ai_model.updated_successfully'));
    }

    public function destroy(AiModel $aiModel): RedirectResponse
    {
        $aiModel->delete();

        return redirect()
            ->route('central.billing.ai-models.index')
            ->with('success', __tr('ai_model.deleted_successfully'));
    }

    public function toggleActive(AiModel $aiModel): RedirectResponse
    {
        $aiModel->update(['is_active' => !$aiModel->is_active]);

        return redirect()
            ->route('central.billing.ai-models.index')
            ->with('success', __tr('ai_model.status_updated'));
    }

    public function assignments(AiModel $aiModel): View
    {
        $aiModel->load('assignments');
        $taskTypes = $this->getTaskTypes();
        
        return view('central.billing.ai-models.assignments', compact('aiModel', 'taskTypes'));
    }

    public function storeAssignment(Request $request, AiModel $aiModel): RedirectResponse
    {
        $validated = $request->validate([
            'task_type' => 'required|in:general,text,vision,audio,document,code,analysis,translation',
            'priority' => 'required|integer|min:0',
            'conditions' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $aiModel->assignments()->create($validated);

        return redirect()
            ->route('central.billing.ai-models.assignments', $aiModel)
            ->with('success', __tr('ai_model.assignment_created'));
    }

    public function destroyAssignment(AiModel $aiModel, AiModelAssignment $assignment): RedirectResponse
    {
        $assignment->delete();

        return redirect()
            ->route('central.billing.ai-models.assignments', $aiModel)
            ->with('success', __tr('ai_model.assignment_deleted'));
    }

    private function getProviders(): array
    {
        return [
            'openai' => 'OpenAI',
            'anthropic' => 'Anthropic',
            'deepseek' => 'DeepSeek',
            'groq' => 'Groq',
            'openrouter' => 'OpenRouter',
            'deepinfra' => 'DeepInfra',
            'siliconflow' => 'SiliconFlow',
            'qwen' => 'Qwen',
            'kimi' => 'Kimi',
            'google' => 'Google',
            'custom' => 'Custom',
        ];
    }

    private function getTypes(): array
    {
        return [
            'text' => __tr('ai_model.type_text'),
            'vision' => __tr('ai_model.type_vision'),
            'audio' => __tr('ai_model.type_audio'),
            'document' => __tr('ai_model.type_document'),
            'multimodal' => __tr('ai_model.type_multimodal'),
        ];
    }

    private function getTaskTypes(): array
    {
        return [
            'general' => __tr('ai_model.task_general'),
            'text' => __tr('ai_model.task_text'),
            'vision' => __tr('ai_model.task_vision'),
            'audio' => __tr('ai_model.task_audio'),
            'document' => __tr('ai_model.task_document'),
            'code' => __tr('ai_model.task_code'),
            'analysis' => __tr('ai_model.task_analysis'),
            'translation' => __tr('ai_model.task_translation'),
        ];
    }

    public function updateType(Request $request, AiModel $aiModel): RedirectResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:text,vision,audio,document,multimodal',
        ]);

        $aiModel->update(['type' => $validated['type']]);

        return redirect()
            ->route('central.billing.ai-models.index')
            ->with('success', __tr('ai_model.type_updated'));
    }

    public function setDefault(AiModel $aiModel): RedirectResponse
    {
        if ($aiModel->is_default) {
            // Si ya es default, quitarle el default
            $aiModel->update(['is_default' => false]);
            $message = __tr('ai_model.default_removed');
        } else {
            // Si no es default, quitarselo a otros del mismo tipo y ponerselo a este
            AiModel::where('type', $aiModel->type)
                ->where('id', '!=', $aiModel->id)
                ->update(['is_default' => false]);

            $aiModel->update(['is_default' => true]);
            $message = __tr('ai_model.default_set');
        }

        return redirect()
            ->route('central.billing.ai-models.index')
            ->with('success', $message);
    }
}
