<?php

namespace App\Services\AI;

use App\Services\AiAgentService;
use Illuminate\Support\Facades\Log;

/**
 * AI Intent Analyzer Service
 *
 * Detecta intenciones usando IA en lugar de reglas hardcodeadas.
 * Proporciona un análisis más preciso y adaptable de lo que el usuario quiere.
 *
 * @package App\Services\AI
 */
class AIIntentAnalyzerService
{
    public function __construct(
        private AiAgentService $aiService
    ) {}

    /**
     * Detectar intención usando IA
     *
     * @param string $message Mensaje del usuario
     * @param string $industryType Tipo de industria
     * @param array $availableTools Herramientas disponibles
     * @param array $conversationContext Contexto de conversación
     * @return array Análisis de intención completo
     */
    public function detectIntention(
        string $message,
        string $industryType,
        array $availableTools,
        array $conversationContext = []
    ): array {
        $toolsList = collect($availableTools)->map(fn($t) => [
            'name' => is_object($t) ? $t->name() : ($t['name'] ?? 'unknown'),
            'description' => is_object($t) ? $t->description() : ($t['description'] ?? '')
        ])->toArray();

        $contextStr = !empty($conversationContext)
            ? "Contexto de conversación anterior:\n" . $this->formatJson($conversationContext)
            : '';

        $prompt = $this->buildIntentAnalysisPrompt($message, $industryType, $toolsList, $contextStr);

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un analizador experto de intenciones para atención al cliente. Responde siempre en JSON válido.',
            tools: []
        );

        $parsed = json_decode($result['response'], true);

        return $parsed ?? $this->getDefaultIntent();
    }

    /**
     * Detectar múltiples intenciones en un mensaje
     *
     * @param string $message Mensaje del usuario
     * @param string $industryType Tipo de industria
     * @param array $availableTools Herramientas disponibles
     * @return array Análisis de intenciones múltiples
     */
    public function detectMultipleIntentions(
        string $message,
        string $industryType,
        array $availableTools
    ): array {
        $prompt = $this->buildMultipleIntentsPrompt($message, $industryType);

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en análisis de lenguaje natural. Responde en JSON.',
            tools: []
        );

        return json_decode($result['response'], true) ?? [
            'has_multiple_intentions' => false,
            'intentions' => [],
            'suggested_approach' => 'sequential'
        ];
    }

    /**
     * Clasificar sentimiento del mensaje
     *
     * @param string $message Mensaje a analizar
     * @return array Análisis de sentimiento
     */
    public function classifySentiment(string $message): array
    {
        $prompt = <<<PROMPT
Analiza el sentimiento de este mensaje de cliente:

"{$message}"

Clasifica:
1. Sentimiento principal: positive, neutral, negative, angry, frustrated, happy
2. Intensidad: low, medium, high
3. Indicadores: palabras o frases que indican el sentimiento
4. Requiere atención inmediata: true/false

Responde en JSON:
{
    "sentiment": "positive|neutral|negative|angry|frustrated|happy",
    "intensity": "low|medium|high",
    "indicators": ["palabra1", "frase2"],
    "requires_immediate_attention": true/false,
    "suggested_response_tone": "formal|empathetic|casual|urgent"
}
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en análisis de sentimiento. Responde en JSON válido.',
            tools: []
        );

        return json_decode($result['response'], true) ?? [
            'sentiment' => 'neutral',
            'intensity' => 'low',
            'indicators' => [],
            'requires_immediate_attention' => false,
        ];
    }

    /**
     * Extraer entidades del mensaje
     *
     * @param string $message Mensaje del usuario
     * @param string $industryType Tipo de industria
     * @return array Entidades extraídas
     */
    public function extractEntities(string $message, string $industryType): array
    {
        $prompt = $this->buildEntityExtractionPrompt($message, $industryType);

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un extractor experto de entidades. Responde en JSON válido.',
            tools: []
        );

        return json_decode($result['response'], true) ?? [
            'products' => [],
            'quantities' => [],
            'dates' => [],
            'prices' => [],
            'other' => []
        ];
    }

    /**
     * Construir prompt para análisis de intenciones
     *
     * @param string $message Mensaje
     * @param string $industryType Industria
     * @param array $toolsList Herramientas
     * @param string $contextStr Contexto
     * @return string Prompt generado
     */
    private function buildIntentAnalysisPrompt(
        string $message,
        string $industryType,
        array $toolsList,
        string $contextStr
    ): string {
        return <<<PROMPT
Analiza el siguiente mensaje de un cliente en el contexto de {$industryType}:

Mensaje: "{$message}"

{$contextStr}

Herramientas disponibles:
```json
{$this->formatJson($toolsList)}
```

TAREAS:
1. Determina la intención principal del usuario
2. Extrae entidades relevantes (productos, cantidades, fechas, etc.)
3. Indica qué herramienta(s) usar si aplica
4. Evalúa el sentimiento (positivo, neutral, negativo)
5. Indica si necesita clarificación
6. Detecta objetivos secundarios o implícitos

Responde en JSON con este formato:
{
    "intention": "greeting|query|purchase|complaint|support|farewell|price_check|stock_check|other",
    "confidence": 0.95,
    "intention_explanation": "breve explicación de por qué se clasificó así",
    "entities": {
        "products": ["lista de productos mencionados"],
        "quantities": [{"value": 2, "unit": "kg", "product": "arroz"}],
        "dates": ["fechas mencionadas"],
        "prices": [{"amount": 1000, "currency": "ARS"}],
        "other": {"otros": "datos relevantes"}
    },
    "suggested_tools": [
        {
            "tool": "nombre_herramienta",
            "reason": "por qué sugerir esta herramienta",
            "parameters": {"sugeridos": "valores"}
        }
    ],
    "sentiment": "positive|neutral|negative",
    "sentiment_confidence": 0.85,
    "needs_clarification": false,
    "clarification_question": "pregunta si necesita clarificación",
    "response_strategy": "direct|tool_required|clarify|escalate",
    "detected_language": "es"
}

CATEGORÍAS DE INTENCIÓN:
- greeting: Saludo inicial (hola, buenos días, etc.)
- query: Consulta general de información
- purchase: Intención de comprar o adquirir algo
- complaint: Queja o reclamo
- support: Solicitud de ayuda o soporte
- farewell: Despedida (chau, adiós, etc.)
- price_check: Consulta específica de precios
- stock_check: Consulta específica de stock/disponibilidad
- other: Otra intención no clasificada
PROMPT;
    }

    /**
     * Construir prompt para múltiples intenciones
     *
     * @param string $message Mensaje
     * @param string $industryType Industria
     * @return string Prompt generado
     */
    private function buildMultipleIntentsPrompt(string $message, string $industryType): string
    {
        return <<<PROMPT
Analiza si este mensaje contiene MÚLTIPLES intenciones o solicitudes:

Mensaje: "{$message}"
Industria: {$industryType}

Un mensaje puede tener múltiples intenciones como:
- "Hola, ¿cómo estás? ¿Tienen arroz y cuánto cuesta?" → greeting + price_check
- "Quiero 2kg de arroz y ver si tienen fideos" → purchase + stock_check
- "Necesito devolver esto y además quiero comprar otro" → complaint + purchase

Responde en JSON:
{
    "has_multiple_intentions": true/false,
    "intentions": [
        {
            "intention": "tipo",
            "text": "parte del mensaje relacionado",
            "priority": 1,
            "entities": {}
        }
    ],
    "suggested_approach": "sequential|parallel|combined",
    "clarification_needed": false
}
PROMPT;
    }

    /**
     * Construir prompt para extracción de entidades
     *
     * @param string $message Mensaje
     * @param string $industryType Industria
     * @return string Prompt generado
     */
    private function buildEntityExtractionPrompt(string $message, string $industryType): string
    {
        $entityTypes = match($industryType) {
            'retail', 'kiosco', 'distribuidora' => 'productos, cantidades (kg, litros, unidades), precios',
            'pharmacy', 'farmacia' => 'medicamentos, sintomas, principios activos',
            'restaurant', 'restaurante' => 'platillos, ingredientes, alérgenos, número de personas',
            'clinic', 'sanatorio', 'clinica' => 'especialidades, síntomas, médicos, fechas',
            default => 'productos, servicios, fechas, cantidades'
        };

        return <<<PROMPT
Extrae las entidades mencionadas en este mensaje de cliente:

Mensaje: "{$message}"
Industria: {$industryType}

Busca específicamente: {$entityTypes}

Responde en JSON:
{
    "products": ["lista de productos/servicios mencionados"],
    "quantities": [
        {"value": 2, "unit": "kg", "product": "arroz"},
        {"value": 1, "unit": "unidad", "product": "gaseosa"}
    ],
    "dates": [
        {"raw": "mañana", "normalized": "2026-02-01", "certainty": "low"}
    ],
    "prices": [
        {"amount": 1000, "currency": "ARS", "context": "máximo"}
    ],
    "other": {
        "brands": ["cocacola"],
        "locations": ["sucursal centro"],
        "people": 2
    }
}
PROMPT;
    }

    /**
     * Obtener intención por defecto
     *
     * @return array Intención por defecto
     */
    private function getDefaultIntent(): array
    {
        return [
            'intention' => 'other',
            'confidence' => 0.5,
            'intention_explanation' => 'No se pudo determinar la intención',
            'entities' => [
                'products' => [],
                'quantities' => [],
                'dates' => [],
                'prices' => [],
                'other' => []
            ],
            'suggested_tools' => [],
            'sentiment' => 'neutral',
            'sentiment_confidence' => 0.5,
            'needs_clarification' => true,
            'clarification_question' => '¿Podrías darme más detalles sobre lo que necesitas?',
            'response_strategy' => 'clarify',
            'detected_language' => 'es'
        ];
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
