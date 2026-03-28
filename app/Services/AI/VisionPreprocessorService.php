<?php

namespace App\Services\AI;

use App\Models\AiModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class VisionPreprocessorService
{
    protected $modelSelector;

    public function __construct(ModelSelectorService $modelSelector)
    {
        $this->modelSelector = $modelSelector;
    }

    public function process(string $imagePath, array $options = []): array
    {
        try {
            // Validar que el archivo existe
            if (!Storage::exists($imagePath)) {
                return [
                    'success' => false,
                    'error' => 'Image file not found',
                    'description' => null,
                ];
            }

            // Obtener información del archivo
            $fullPath = Storage::path($imagePath);
            $imageInfo = getimagesize($fullPath);
            
            if (!$imageInfo) {
                return [
                    'success' => false,
                    'error' => 'Invalid image file',
                    'description' => null,
                ];
            }

            // Detectar tipo de imagen
            $imageType = $this->detectImageType($imageInfo);
            
            // Redimensionar si es necesario (para modelos con límites)
            $processedPath = $this->optimizeImage($fullPath, $options);

            // Seleccionar modelo de visión
            $visionModel = $this->modelSelector->selectForTask('vision', [
                'image_type' => $imageType,
                'size' => filesize($fullPath),
            ]);

            if (!$visionModel) {
                return [
                    'success' => false,
                    'error' => 'No vision model available',
                    'description' => null,
                ];
            }

            // Generar descripción con el modelo
            $description = $this->generateDescription($processedPath, $visionModel, $options);

            return [
                'success' => true,
                'description' => $description,
                'image_type' => $imageType,
                'model_used' => $visionModel->name,
                'dimensions' => [
                    'width' => $imageInfo[0],
                    'height' => $imageInfo[1],
                ],
            ];

        } catch (\Exception $e) {
            Log::error('Vision preprocessing failed', [
                'image_path' => $imagePath,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'description' => null,
            ];
        }
    }

    protected function detectImageType(array $imageInfo): string
    {
        $mimeType = $imageInfo['mime'];
        
        if (str_contains($mimeType, 'pdf')) {
            return 'document';
        }
        
        // Detectar si es screenshot por aspect ratio
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $aspectRatio = $width / $height;
        
        if ($aspectRatio > 1.5 && $aspectRatio < 2.5) {
            return 'screenshot';
        }
        
        // Detectar si es foto por tamaño típico
        if ($width >= 1000 || $height >= 1000) {
            return 'photo';
        }
        
        return 'image';
    }

    protected function optimizeImage(string $imagePath, array $options): string
    {
        $maxDimension = $options['max_dimension'] ?? 1024;
        
        $imageInfo = getimagesize($imagePath);
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        
        // Si la imagen ya está dentro del límite, no redimensionar
        if ($width <= $maxDimension && $height <= $maxDimension) {
            return $imagePath;
        }
        
        // Calcular nuevas dimensiones manteniendo aspect ratio
        if ($width > $height) {
            $newWidth = $maxDimension;
            $newHeight = intval($height * ($maxDimension / $width));
        } else {
            $newHeight = $maxDimension;
            $newWidth = intval($width * ($maxDimension / $height));
        }
        
        // Crear imagen redimensionada
        $sourceImage = $this->createImageFromFile($imagePath, $imageInfo['mime']);
        $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preservar transparencia para PNG
        if ($imageInfo['mime'] === 'image/png') {
            imagealphablending($resizedImage, false);
            imagesavealpha($resizedImage, true);
        }
        
        imagecopyresampled(
            $resizedImage, $sourceImage,
            0, 0, 0, 0,
            $newWidth, $newHeight,
            $width, $height
        );
        
        // Guardar imagen temporal
        $tempPath = tempnam(sys_get_temp_dir(), 'vision_') . '.jpg';
        imagejpeg($resizedImage, $tempPath, 85);
        
        imagedestroy($sourceImage);
        imagedestroy($resizedImage);
        
        return $tempPath;
    }

    protected function createImageFromFile(string $path, string $mimeType)
    {
        switch ($mimeType) {
            case 'image/jpeg':
                return imagecreatefromjpeg($path);
            case 'image/png':
                return imagecreatefrompng($path);
            case 'image/gif':
                return imagecreatefromgif($path);
            case 'image/webp':
                return imagecreatefromwebp($path);
            default:
                throw new \Exception('Unsupported image format: ' . $mimeType);
        }
    }

    protected function generateDescription(string $imagePath, AiModel $model, array $options): string
    {
        // Aquí se integraría con la API del modelo de visión
        // Por ahora retornamos un placeholder que simula la descripción
        
        $prompt = $options['prompt'] ?? 'Describe what you see in this image in detail.';
        
        // TODO: Implementar llamada real al API del modelo
        // Esto dependerá del provider (OpenAI, Anthropic, etc.)
        
        return "[Imagen procesada con {$model->name}: " . basename($imagePath) . "]";
    }

    public function supportsMimeType(string $mimeType): bool
    {
        $supportedTypes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/bmp',
        ];
        
        return in_array($mimeType, $supportedTypes);
    }
}
