<?php

namespace App\Services\AI;

use App\Models\AiModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DocumentPreprocessorService
{
    protected $modelSelector;

    public function __construct(ModelSelectorService $modelSelector)
    {
        $this->modelSelector = $modelSelector;
    }

    public function process(string $documentPath, array $options = []): array
    {
        try {
            // Validar que el archivo existe
            if (!Storage::exists($documentPath)) {
                return [
                    'success' => false,
                    'error' => 'Document file not found',
                    'content' => null,
                ];
            }

            $fullPath = Storage::path($documentPath);
            $mimeType = mime_content_type($fullPath);
            
            // Detectar tipo de documento
            $docType = $this->detectDocumentType($mimeType, $fullPath);
            
            if (!$docType) {
                return [
                    'success' => false,
                    'error' => 'Unsupported document format: ' . $mimeType,
                    'content' => null,
                ];
            }

            // Extraer texto según el tipo
            $content = $this->extractContent($fullPath, $docType, $options);

            // Si es muy largo, truncar o resumir
            $maxLength = $options['max_length'] ?? 10000;
            if (strlen($content) > $maxLength) {
                $content = $this->summarizeContent($content, $maxLength);
            }

            return [
                'success' => true,
                'content' => $content,
                'document_type' => $docType,
                'original_size' => filesize($fullPath),
                'content_length' => strlen($content),
            ];

        } catch (\Exception $e) {
            Log::error('Document preprocessing failed', [
                'document_path' => $documentPath,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'content' => null,
            ];
        }
    }

    protected function detectDocumentType(string $mimeType, string $filePath): ?string
    {
        $mappings = [
            'application/pdf' => 'pdf',
            'text/plain' => 'txt',
            'text/markdown' => 'markdown',
            'text/html' => 'html',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/rtf' => 'rtf',
            'text/csv' => 'csv',
            'application/json' => 'json',
            'text/xml' => 'xml',
            'application/xml' => 'xml',
        ];

        return $mappings[$mimeType] ?? null;
    }

    protected function extractContent(string $filePath, string $docType, array $options): string
    {
        switch ($docType) {
            case 'pdf':
                return $this->extractPdfContent($filePath, $options);
            
            case 'txt':
            case 'markdown':
            case 'html':
            case 'csv':
            case 'json':
            case 'xml':
                return file_get_contents($filePath);
            
            case 'docx':
                return $this->extractDocxContent($filePath);
            
            case 'xlsx':
                return $this->extractXlsxContent($filePath);
            
            default:
                // Para otros formatos, intentar leer como texto
                return file_get_contents($filePath);
        }
    }

    protected function extractPdfContent(string $filePath, array $options): string
    {
        // Intentar usar pdftotext si está disponible
        $command = "pdftotext " . escapeshellarg($filePath) . " - 2>&1";
        $output = shell_exec($command);
        
        if ($output && strlen(trim($output)) > 0) {
            return trim($output);
        }

        // Fallback: usar librería PHP si está instalada
        if (class_exists('Smalot\PdfParser\Parser')) {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($filePath);
            return $pdf->getText();
        }

        // Último recurso: notificar que no se puede procesar
        Log::warning('PDF text extraction not available', ['file' => $filePath]);
        return '[PDF: Contenido no extraído - herramienta no disponible]';
    }

    protected function extractDocxContent(string $filePath): string
    {
        // Leer archivo DOCX (es un ZIP)
        $zip = new \ZipArchive();
        if ($zip->open($filePath) === true) {
            $xmlContent = $zip->getFromName('word/document.xml');
            $zip->close();
            
            if ($xmlContent) {
                // Extraer texto del XML
                $xml = new \SimpleXMLElement($xmlContent);
                $xml->registerXPathNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
                
                $texts = [];
                foreach ($xml->xpath('//w:t') as $text) {
                    $texts[] = (string) $text;
                }
                
                return implode(' ', $texts);
            }
        }

        return '[DOCX: No se pudo extraer el contenido]';
    }

    protected function extractXlsxContent(string $filePath): string
    {
        // Leer archivo XLSX (es un ZIP)
        $zip = new \ZipArchive();
        if ($zip->open($filePath) === true) {
            $xmlContent = $zip->getFromName('xl/sharedStrings.xml');
            $zip->close();
            
            if ($xmlContent) {
                $xml = new \SimpleXMLElement($xmlContent);
                $texts = [];
                foreach ($xml->si as $string) {
                    $texts[] = (string) $string->t;
                }
                return implode(' | ', $texts);
            }
        }

        return '[XLSX: No se pudo extraer el contenido]';
    }

    protected function summarizeContent(string $content, int $maxLength): string
    {
        // Truncar manteniendo oraciones completas si es posible
        if (strlen($content) <= $maxLength) {
            return $content;
        }

        // Buscar el último punto antes del límite
        $truncated = substr($content, 0, $maxLength);
        $lastPeriod = strrpos($truncated, '.');
        
        if ($lastPeriod !== false && $lastPeriod > $maxLength * 0.8) {
            return substr($truncated, 0, $lastPeriod + 1) . "\n\n[Documento truncado...]";
        }

        return substr($content, 0, $maxLength) . "... [Documento truncado]";
    }

    public function supportsMimeType(string $mimeType): bool
    {
        $supportedTypes = [
            'application/pdf',
            'text/plain',
            'text/markdown',
            'text/html',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/rtf',
            'text/csv',
            'application/json',
            'text/xml',
            'application/xml',
        ];
        
        return in_array($mimeType, $supportedTypes);
    }

    public function getSupportedFormats(): array
    {
        return [
            'pdf' => 'application/pdf',
            'txt' => 'text/plain',
            'md' => 'text/markdown',
            'html' => 'text/html',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'rtf' => 'application/rtf',
            'csv' => 'text/csv',
            'json' => 'application/json',
            'xml' => 'application/xml',
        ];
    }
}
