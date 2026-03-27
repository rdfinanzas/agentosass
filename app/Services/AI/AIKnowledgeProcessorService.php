<?php

namespace App\Services\AI;

use App\Services\AiAgentService;
use Illuminate\Support\Facades\Log;

/**
 * AI Knowledge Processor Service
 *
 * Procesa y estructura la base de conocimiento del cliente
 * usando IA para mejorar su calidad y utilidad.
 *
 * @package App\Services\AI
 */
class AIKnowledgeProcessorService
{
    public function __construct(
        private AiAgentService $aiService
    ) {}

    /**
     * Procesar y estructurar base de conocimiento
     *
     * @param string $rawKnowledge Conocimiento en bruto
     * @param string $industryType Tipo de industria
     * @return array Conocimiento estructurado
     */
    public function processKnowledge(string $rawKnowledge, string $industryType): array
    {
        $prompt = $this->buildKnowledgeAnalysisPrompt($rawKnowledge, $industryType);

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en gestión del conocimiento empresarial. Responde siempre en JSON válido.',
            tools: []
        );

        $parsed = json_decode($result['response'], true);

        return $parsed ?? [
            'categories' => [],
            'quality_score' => 0,
            'warnings' => ['No se pudo procesar la base de conocimiento']
        ];
    }

    /**
     * Buscar conocimiento relevante para una query
     *
     * @param string $query Query a buscar
     * @param array $knowledgeChunks Chunks de conocimiento
     * @param int $topK Cantidad de resultados
     * @return array Conocimiento relevante
     */
    public function searchRelevantKnowledge(
        string $query,
        array $knowledgeChunks,
        int $topK = 3
    ): array {
        // Búsqueda por keywords (simplificada)
        $queryWords = array_map('strtolower', preg_split('/\s+/', $query));
        $scores = [];

        foreach ($knowledgeChunks as $chunk) {
            $content = strtolower($chunk['content'] ?? '');
            $matchCount = 0;

            foreach ($queryWords as $word) {
                if (strlen($word) > 3 && strpos($content, $word) !== false) {
                    $matchCount++;
                }
            }

            if ($matchCount > 0) {
                $scores[] = [
                    'chunk' => $chunk,
                    'score' => $matchCount
                ];
            }
        }

        usort($scores, fn($a, $b) => $b['score'] <=> $a['score']);

        return array_slice(array_column($scores, 'chunk'), 0, $topK);
    }

    /**
     * Generar resumen ejecutivo del conocimiento
     *
     * @param array $structuredKnowledge Conocimiento estructurado
     * @return string Resumen generado
     */
    public function generateSummary(array $structuredKnowledge): string
    {
        $prompt = <<<PROMPT
Genera un resumen ejecutivo de esta base de conocimiento estructurada:

```json
{$this->formatJson($structuredKnowledge)}
```

El resumen debe:
1. Ser conciso (máximo 3 párrafos)
2. Capturar la información más importante
3. Mencionar las categorías principales
4. Destacar información crítica (contacto, horarios, políticas)

Responde en el mismo idioma del conocimiento original.
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en síntesis de información.',
            tools: []
        );

        return $result['response'] ?? '';
    }

    /**
     * Construir prompt para análisis de conocimiento
     *
     * @param string $rawKnowledge Conocimiento en bruto
     * @param string $industryType Tipo de industria
     * @return string Prompt generado
     */
    private function buildKnowledgeAnalysisPrompt(string $rawKnowledge, string $industryType): string
    {
        return <<<PROMPT
Analiza y estructura esta base de conocimiento para un agente de {$industryType}:

---
{$rawKnowledge}
---

TAREAS:
1. Identifica las categorías principales de información
2. Extrae preguntas frecuentes (FAQs) y sus respuestas
3. Detecta información de contacto, horarios, políticas
4. Identifica productos/servicios mencionados con precios si existen
5. Detecta información incompleta o inconsistente
6. Asigna un puntaje de calidad (0-100)

Responde en JSON con este formato:
{
    "categories": [
        {
            "name": "nombre de categoría",
            "content": "resumen del contenido de esta categoría",
            "keywords": ["palabras", "clave", "relevantes"]
        }
    ],
    "faq": [
        {
            "question": "pregunta frecuente",
            "answer": "respuesta correspondiente",
            "confidence": 0.95
        }
    ],
    "business_info": {
        "name": "nombre del negocio si se menciona",
        "hours": "horarios de atención",
        "contact": "información de contacto",
        "policies": ["lista de políticas mencionadas"]
    },
    "products_services": [
        {
            "name": "nombre del producto/servicio",
            "price": "precio si existe",
            "description": "descripción breve"
        }
    ],
    "warnings": ["información incompleta o inconsistente detectada"],
    "quality_score": 75,
    "suggestions": ["sugerencias de mejora para la base de conocimiento"]
}
PROMPT;
    }

    /**
     * Formatear datos como JSON
     *
     * @param mixed $data Datos a formatear
     * @return string JSON formateado
     */
    private function formatJson($data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
