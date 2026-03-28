<?php

namespace App\Services\AI;

use App\Models\AiModel;
use App\Models\AiModelAssignment;
use Illuminate\Support\Facades\Log;

class ModelSelectorService
{
    public function selectForTask(string $taskType, array $context = []): ?AiModel
    {
        try {
            // Buscar asignaciones activas para este tipo de tarea
            $assignments = AiModelAssignment::with('aiModel')
                ->byTaskType($taskType)
                ->active()
                ->ordered()
                ->get();

            // Filtrar por condiciones si existen
            foreach ($assignments as $assignment) {
                if ($assignment->matchesConditions($context)) {
                    $model = $assignment->aiModel;
                    if ($model && $model->is_active) {
                        return $model;
                    }
                }
            }

            // Si no hay asignaciones específicas, buscar modelo por defecto
            $defaultModel = AiModel::byType($this->mapTaskToModelType($taskType))
                ->where('is_default', true)
                ->where('is_active', true)
                ->first();

            if ($defaultModel) {
                return $defaultModel;
            }

            // Último recurso: primer modelo activo del tipo
            return AiModel::byType($this->mapTaskToModelType($taskType))
                ->active()
                ->first();

        } catch (\Exception $e) {
            Log::error('Model selection failed', [
                'task_type' => $taskType,
                'context' => $context,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function getBestPriceQuality(string $taskType, array $context = []): ?AiModel
    {
        $models = AiModel::byType($this->mapTaskToModelType($taskType))
            ->active()
            ->get();

        if ($models->isEmpty()) {
            return null;
        }

        // Calcular score de precio/calidad para cada modelo
        $scoredModels = $models->map(function ($model) {
            $avgPrice = ($model->input_price_per_1k + $model->output_price_per_1k) / 2;
            
            // Score inverso al precio (más barato = mejor score)
            // Normalizado entre 0 y 1
            $maxPrice = 0.05; // $0.05 por 1K tokens como referencia máxima
            $priceScore = max(0, 1 - ($avgPrice / $maxPrice));
            
            // Capacidades adicionales dan bonus
            $capabilityScore = 0;
            if (!empty($model->capabilities)) {
                $capabilityScore = min(count($model->capabilities) * 0.1, 0.3);
            }
            
            $totalScore = $priceScore + $capabilityScore;
            
            return [
                'model' => $model,
                'score' => $totalScore,
                'avg_price' => $avgPrice,
            ];
        });

        // Ordenar por score descendente
        $sorted = $scoredModels->sortByDesc('score');
        
        return $sorted->first()['model'] ?? null;
    }

    public function getFallback(int $modelId): ?AiModel
    {
        $currentModel = AiModel::find($modelId);
        
        if (!$currentModel) {
            return null;
        }

        // Buscar otro modelo del mismo tipo
        return AiModel::byType($currentModel->type)
            ->where('id', '!=', $modelId)
            ->where('is_active', true)
            ->orderBy('input_price_per_1k')
            ->first();
    }

    public function getModelsForTask(string $taskType): array
    {
        $modelType = $this->mapTaskToModelType($taskType);
        
        return AiModel::byType($modelType)
            ->active()
            ->orderBy('display_order')
            ->get()
            ->toArray();
    }

    protected function mapTaskToModelType(string $taskType): string
    {
        $mapping = [
            'general' => 'text',
            'text' => 'text',
            'vision' => 'vision',
            'audio' => 'audio',
            'document' => 'document',
            'code' => 'text',
            'analysis' => 'text',
            'translation' => 'text',
        ];

        return $mapping[$taskType] ?? 'text';
    }

    public function calculateCostWithMargin(AiModel $model, int $inputTokens, int $outputTokens): float
    {
        $baseCost = $model->calculateCost($inputTokens, $outputTokens);
        $marginPercent = getAppSettings('profit_margin_percent', 20);
        $marginMultiplier = 1 + ($marginPercent / 100);
        
        return $baseCost * $marginMultiplier;
    }
}
