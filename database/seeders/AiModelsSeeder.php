<?php

namespace Database\Seeders;

use App\Models\AiModel;
use App\Models\AiModelAssignment;
use Illuminate\Database\Seeder;

class AiModelsSeeder extends Seeder
{
    public function run(): void
    {
        // Modelos de texto
        $textModels = [
            [
                'name' => 'DeepSeek Chat',
                'provider' => 'deepseek',
                'model_id' => 'deepseek-chat',
                'type' => 'text',
                'input_price_per_1k' => 0.00014,
                'output_price_per_1k' => 0.00028,
                'max_tokens' => 8192,
                'capabilities' => ['chat', 'code', 'analysis', 'translation'],
                'api_key_config_key' => 'services.deepseek.api_key',
                'is_default' => true,
                'display_order' => 1,
                'description' => 'Modelo de chat económico y eficiente para tareas generales',
            ],
            [
                'name' => 'GPT-4o Mini',
                'provider' => 'openai',
                'model_id' => 'gpt-4o-mini',
                'type' => 'text',
                'input_price_per_1k' => 0.00015,
                'output_price_per_1k' => 0.0006,
                'max_tokens' => 16384,
                'capabilities' => ['chat', 'code', 'analysis'],
                'api_key_config_key' => 'services.openai.api_key',
                'is_default' => false,
                'display_order' => 2,
                'description' => 'Modelo rápido y económico de OpenAI',
            ],
            [
                'name' => 'GPT-4o',
                'provider' => 'openai',
                'model_id' => 'gpt-4o',
                'type' => 'text',
                'input_price_per_1k' => 0.005,
                'output_price_per_1k' => 0.015,
                'max_tokens' => 128000,
                'capabilities' => ['chat', 'code', 'analysis', 'complex_reasoning'],
                'api_key_config_key' => 'services.openai.api_key',
                'is_default' => false,
                'display_order' => 3,
                'description' => 'Modelo avanzado de OpenAI para tareas complejas',
            ],
            [
                'name' => 'Claude 3.5 Haiku',
                'provider' => 'anthropic',
                'model_id' => 'claude-3-5-haiku-20241022',
                'type' => 'text',
                'input_price_per_1k' => 0.0008,
                'output_price_per_1k' => 0.004,
                'max_tokens' => 8192,
                'capabilities' => ['chat', 'analysis', 'translation'],
                'api_key_config_key' => 'services.anthropic.api_key',
                'is_default' => false,
                'display_order' => 4,
                'description' => 'Modelo rápido de Anthropic',
            ],
            [
                'name' => 'Claude 3.5 Sonnet',
                'provider' => 'anthropic',
                'model_id' => 'claude-3-5-sonnet-20241022',
                'type' => 'text',
                'input_price_per_1k' => 0.003,
                'output_price_per_1k' => 0.015,
                'max_tokens' => 8192,
                'capabilities' => ['chat', 'code', 'analysis', 'complex_reasoning'],
                'api_key_config_key' => 'services.anthropic.api_key',
                'is_default' => false,
                'display_order' => 5,
                'description' => 'Modelo balanceado de Anthropic',
            ],
        ];

        // Modelos de visión
        $visionModels = [
            [
                'name' => 'GPT-4o Vision',
                'provider' => 'openai',
                'model_id' => 'gpt-4o',
                'type' => 'vision',
                'input_price_per_1k' => 0.005,
                'output_price_per_1k' => 0.015,
                'max_tokens' => 128000,
                'capabilities' => ['image_analysis', 'ocr', 'chart_reading'],
                'api_key_config_key' => 'services.openai.api_key',
                'is_default' => true,
                'display_order' => 1,
                'description' => 'Análisis de imágenes y visión computacional',
            ],
            [
                'name' => 'Claude 3.5 Sonnet Vision',
                'provider' => 'anthropic',
                'model_id' => 'claude-3-5-sonnet-20241022',
                'type' => 'vision',
                'input_price_per_1k' => 0.003,
                'output_price_per_1k' => 0.015,
                'max_tokens' => 8192,
                'capabilities' => ['image_analysis', 'ocr'],
                'api_key_config_key' => 'services.anthropic.api_key',
                'is_default' => false,
                'display_order' => 2,
                'description' => 'Visión computacional con Claude',
            ],
        ];

        // Modelos de audio
        $audioModels = [
            [
                'name' => 'Whisper',
                'provider' => 'openai',
                'model_id' => 'whisper-1',
                'type' => 'audio',
                'input_price_per_1k' => 0.006, // $0.006 por minuto
                'output_price_per_1k' => 0,
                'max_tokens' => 0,
                'capabilities' => ['transcription', 'translation'],
                'api_key_config_key' => 'services.openai.api_key',
                'is_default' => true,
                'display_order' => 1,
                'description' => 'Transcripción de audio a texto',
            ],
        ];

        // Modelos de documentos
        $documentModels = [
            [
                'name' => 'GPT-4o Document',
                'provider' => 'openai',
                'model_id' => 'gpt-4o',
                'type' => 'document',
                'input_price_per_1k' => 0.005,
                'output_price_per_1k' => 0.015,
                'max_tokens' => 128000,
                'capabilities' => ['document_analysis', 'summarization', 'extraction'],
                'api_key_config_key' => 'services.openai.api_key',
                'is_default' => true,
                'display_order' => 1,
                'description' => 'Análisis y procesamiento de documentos',
            ],
        ];

        // Insertar todos los modelos
        $allModels = array_merge($textModels, $visionModels, $audioModels, $documentModels);
        
        foreach ($allModels as $modelData) {
            AiModel::firstOrCreate(
                ['model_id' => $modelData['model_id']],
                $modelData
            );
        }

        // Crear asignaciones por defecto
        $this->createDefaultAssignments();

        $this->command->info('AI Models seeded successfully!');
    }

    private function createDefaultAssignments(): void
    {
        // Asignaciones por tipo de tarea
        $assignments = [
            // Texto general usa DeepSeek por defecto
            [
                'task_type' => 'general',
                'priority' => 10,
                'conditions' => null,
            ],
            // Código usa GPT-4o Mini (más rápido)
            [
                'task_type' => 'code',
                'priority' => 10,
                'conditions' => null,
            ],
            // Visión usa GPT-4o Vision
            [
                'task_type' => 'vision',
                'priority' => 10,
                'conditions' => null,
            ],
            // Audio usa Whisper
            [
                'task_type' => 'audio',
                'priority' => 10,
                'conditions' => null,
            ],
            // Documentos usa GPT-4o Document
            [
                'task_type' => 'document',
                'priority' => 10,
                'conditions' => null,
            ],
        ];

        foreach ($assignments as $assignmentData) {
            // Buscar modelo por defecto para el tipo
            $model = AiModel::where('type', $this->mapTaskToType($assignmentData['task_type']))
                ->where('is_default', true)
                ->first();

            if ($model) {
                AiModelAssignment::firstOrCreate([
                    'ai_model_id' => $model->id,
                    'task_type' => $assignmentData['task_type'],
                ], [
                    'priority' => $assignmentData['priority'],
                    'conditions' => $assignmentData['conditions'],
                    'is_active' => true,
                ]);
            }
        }
    }

    private function mapTaskToType(string $taskType): string
    {
        $mapping = [
            'general' => 'text',
            'text' => 'text',
            'code' => 'text',
            'analysis' => 'text',
            'translation' => 'text',
            'vision' => 'vision',
            'audio' => 'audio',
            'document' => 'document',
        ];

        return $mapping[$taskType] ?? 'text';
    }
}
