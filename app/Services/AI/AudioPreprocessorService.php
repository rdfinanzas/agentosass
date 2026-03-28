<?php

namespace App\Services\AI;

use App\Models\AiModel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AudioPreprocessorService
{
    protected $modelSelector;

    public function __construct(ModelSelectorService $modelSelector)
    {
        $this->modelSelector = $modelSelector;
    }

    public function process(string $audioPath, array $options = []): array
    {
        try {
            // Validar que el archivo existe
            if (!Storage::exists($audioPath)) {
                return [
                    'success' => false,
                    'error' => 'Audio file not found',
                    'transcription' => null,
                ];
            }

            $fullPath = Storage::path($audioPath);
            
            // Validar formato
            $mimeType = mime_content_type($fullPath);
            if (!$this->supportsMimeType($mimeType)) {
                return [
                    'success' => false,
                    'error' => 'Unsupported audio format: ' . $mimeType,
                    'transcription' => null,
                ];
            }

            // Detectar idioma si no se especificó
            $language = $options['language'] ?? $this->detectLanguage($fullPath);

            // Seleccionar modelo de audio
            $audioModel = $this->modelSelector->selectForTask('audio', [
                'language' => $language,
                'duration' => $this->getAudioDuration($fullPath),
            ]);

            if (!$audioModel) {
                return [
                    'success' => false,
                    'error' => 'No audio model available',
                    'transcription' => null,
                ];
            }

            // Transcribir audio
            $transcription = $this->transcribe($fullPath, $audioModel, $options);

            return [
                'success' => true,
                'transcription' => $transcription,
                'language' => $language,
                'model_used' => $audioModel->name,
                'duration_seconds' => $this->getAudioDuration($fullPath),
            ];

        } catch (\Exception $e) {
            Log::error('Audio preprocessing failed', [
                'audio_path' => $audioPath,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'transcription' => null,
            ];
        }
    }

    protected function detectLanguage(string $audioPath): ?string
    {
        // Por defecto null (auto-detect)
        // Se podría implementar detección de idioma con un modelo ligero
        return null;
    }

    protected function getAudioDuration(string $audioPath): float
    {
        // Usar ffprobe si está disponible
        $command = "ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 " . escapeshellarg($audioPath);
        $duration = shell_exec($command);
        
        return floatval(trim($duration)) ?: 0;
    }

    protected function transcribe(string $audioPath, AiModel $model, array $options): string
    {
        // Aquí se integraría con la API del modelo de audio (ej: Whisper)
        // Por ahora retornamos un placeholder
        
        $language = $options['language'] ?? 'auto';
        
        // TODO: Implementar llamada real al API
        // Esto dependerá del provider (OpenAI Whisper, etc.)
        
        return "[Audio transcrito con {$model->name}: " . basename($audioPath) . "]";
    }

    public function supportsMimeType(string $mimeType): bool
    {
        $supportedTypes = [
            'audio/mpeg',
            'audio/mp3',
            'audio/wav',
            'audio/x-wav',
            'audio/ogg',
            'audio/aac',
            'audio/mp4',
            'audio/m4a',
            'audio/webm',
            'audio/flac',
        ];
        
        return in_array($mimeType, $supportedTypes);
    }

    public function getSupportedFormats(): array
    {
        return [
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            'aac' => 'audio/aac',
            'm4a' => 'audio/mp4',
            'webm' => 'audio/webm',
            'flac' => 'audio/flac',
        ];
    }
}
