<?php

namespace App\Services\AI;

use App\Models\AiAgentTool;
use App\Services\AiAgentService;
use Illuminate\Support\Facades\Log;

/**
 * Tool Description Enricher Service
 *
 * Enriquece las descripciones de herramientas usando IA para que el LLM
 * entienda mejor cuándo y cómo usar cada herramienta, compensando
 * errores humanos en la configuración.
 *
 * @package App\Services\AI
 */
class ToolDescriptionEnricherService
{
    public function __construct(
        private AiAgentService $aiService
    ) {}

    /**
     * Enriquecer una herramienta completa con IA
     *
     * @param AiAgentTool $tool La herramienta a enriquecer
     * @param string $industryType Tipo de industria (retail, pharmacy, etc.)
     * @return array Resultado del enriquecimiento
     */
    public function enrichTool(AiAgentTool $tool, string $industryType = 'retail'): array
    {
        Log::info('🔮 IA Enrichment START', [
            'tool_id' => $tool->id,
            'tool_name' => $tool->name,
            'tool_type' => $tool->tool_type,
        ]);

        $prompt = $this->buildEnrichmentPrompt($tool, $industryType);

        try {
            $result = $this->aiService->generateResponse(
                prompt: $prompt,
                systemPrompt: $this->getSystemPrompt($industryType),
                tools: []
            );

            $enriched = $this->parseEnrichmentResponse($result['response'] ?? '');

            if ($enriched['confidence'] >= 0.6) {
                // Guardar versión enriquecida en la herramienta
                $tool->update([
                    'llm_description' => $enriched['description'],
                    'llm_name' => $enriched['suggested_name'],
                    'llm_when_to_use' => $enriched['when_to_use'],
                    'llm_usage_example' => $enriched['usage_example'],
                    'llm_parameters_context' => $enriched['parameters_context'] ?? null,
                    'enrichment_confidence' => $enriched['confidence'],
                    'enrichment_suggestions' => $enriched['suggestions'] ?? [],
                    'enrichment_version' => ($tool->enrichment_version ?? 0) + 1,
                    'enriched_at' => now(),
                ]);

                Log::info('✅ IA Enrichment SUCCESS', [
                    'tool_id' => $tool->id,
                    'confidence' => $enriched['confidence'],
                    'version' => $tool->enrichment_version,
                ]);

                return [
                    'success' => true,
                    'enriched' => $enriched,
                    'tool' => $tool->fresh(),
                ];
            }

            Log::warning('⚠️ IA Enrichment LOW CONFIDENCE', [
                'tool_id' => $tool->id,
                'confidence' => $enriched['confidence'],
                'using_fallback' => true,
            ]);

            return [
                'success' => false,
                'confidence' => $enriched['confidence'],
                'reason' => 'low_confidence',
            ];

        } catch (\Exception $e) {
            Log::error('❌ IA Enrichment FAILED', [
                'tool_id' => $tool->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Construir el prompt para el enriquecimiento
     */
    protected function buildEnrichmentPrompt(AiAgentTool $tool, string $industryType): string
    {
        $parametersSchema = !empty($tool->parameters_schema)
            ? json_encode(json_decode($tool->parameters_schema, true), JSON_PRETTY_PRINT)
            : '{}';

        // Preparar valores para evitar problemas con el operador ?? en heredoc
        $userDescription = $tool->user_description ?? 'N/A';
        $externalApiUrl = $tool->external_api_url ?? 'N/A';

        return <<<PROMPT
Eres un arquitecto de IA experto. Tu trabajo es transformar una configuración de herramienta en una descripción optimizada para que un LLM (DeepSeek) entienda perfectamente cuándo y cómo usarla.

## DATOS DE LA HERRAMIENTA

**Nombre actual:** {$tool->name}
**Nombre visible:** {$tool->display_name}
**Descripción del usuario:** {$tool->description}
**Descripción adicional del usuario:** {$userDescription}
**Tipo de herramienta:** {$tool->tool_type}
**Operación:** {$tool->operation_type}
**Tipo de industria:** {$industryType}

**Schema de parámetros:**
```json
{$parametersSchema}
```

**URL/API (si aplica):** {$externalApiUrl}

## TU TAREA

Genera un objeto JSON con esta estructura exacta:

```json
{
  "suggested_name": "nombre_ingles_corto_descriptivo",
  "description": "Descripción clara y concisa en INGLÉS para el LLM. Incluye:
    - Qué hace la herramienta
    - Qué tipo de datos devuelve
    - Cuándo es útil usarla",
  "when_to_use": "Descripción en ESPAÑOL de CUÁNDO el LLM debe usar esta herramienta.
    Incluye ejemplos de preguntas o frases del usuario que deberían activar esta herramienta.",
  "usage_example": "Ejemplo concreto de uso en formato:
    Usuario: 'ejemplo de pregunta' → LLM usa: nombre_herramienta(param1='valor')",
  "parameters_context": {
    "parametro1": "Explicación de qué valor espera este parámetro",
    "parametro2": "Explicación de qué valor espera este parámetro"
  },
  "confidence": 0.95,
  "suggestions": [
    "Sugerencia 1 de mejora para el usuario (si aplica)",
    "Sugerencia 2 (si aplica)"
  ]
}
```

## REGLAS IMPORTANTES

1. **suggested_name**: Debe ser en inglés, snake_case, descriptivo pero corto (máx 50 caracteres)
2. **description**: Debe ser en INGLÉS, clara para un LLM, incluir contexto de uso
3. **when_to_use**: Debe ser en ESPAÑOL, muy específico, con ejemplos de triggers de usuario
4. **usage_example**: Debe ser realista y concreto
5. **confidence**: Valor 0.0 a 1.0 indicando qué tan confiables son tus datos:
   - 1.0 = Toda la info es clara y completa
   - 0.7-0.9 = Info buena pero algunas suposiciones
   - 0.5-0.7 = Info limitada, algunas suposiciones
   - <0.5 = Info muy limitada, no confiar en el resultado
6. **suggestions**: Solo sugerencias útiles para mejorar la configuración del usuario

## EJEMPLO DE RESPUESTA

Si la herramienta original es:
- Nombre: "buscar_productos"
- Descripción: "busca cosas en la tienda"

Tu respuesta debería ser:

```json
{
  "suggested_name": "search_product_catalog",
  "description": "Search products in the catalog by name, SKU, or brand. Returns product information including price, stock availability, and location. Use when the user asks about products, availability, or pricing.",
  "when_to_use": "Usa esta herramienta cuando el usuario:
    - Pregunte por productos específicos ('¿tienen arroz?', 'buscá fideos')
    - Consulte precios ('¿cuánto cuesta el aceite?')
    - Pregunte por stock o disponibilidad ('¿hay gaseosas?', '¿tienen quantity?')
    - Quiera buscar por marca o categoría",
  "usage_example": "Usuario: '¿Tienen arroz y cuánto cuesta?' → search_product_catalog(query='arroz')",
  "parameters_context": {
    "query": "Nombre del producto, SKU o marca a buscar"
  },
  "confidence": 0.9,
  "suggestions": [
    "Considera agregar un parámetro 'category' para filtrar por tipo de producto",
    "Podrías incluir información de stock mínimos para alertas"
  ]
}
```

Responde SOLO con el JSON, sin explicaciones adicionales.
PROMPT;
    }

    /**
     * System prompt para el enriquecimiento
     */
    protected function getSystemPrompt(string $industryType): string
    {
        return "Eres un experto arquitecto de sistemas de IA especializado en {$industryType}. Tu trabajo es crear descripciones de herramientas que los LLMs entiendan perfectamente. Siempre respondes en JSON válido.";
    }

    /**
     * Parsear la respuesta de la IA
     */
    protected function parseEnrichmentResponse(string $response): array
    {
        // Limpiar la respuesta (quitar markdown si existe)
        $cleanResponse = preg_replace('/```json\s*/', '', $response);
        $cleanResponse = preg_replace('/```\s*/', '', $cleanResponse);
        $cleanResponse = trim($cleanResponse);

        $parsed = json_decode($cleanResponse, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('ToolEnricher: No se pudo parsear JSON', [
                'response' => substr($response, 0, 500),
                'error' => json_last_error_msg(),
            ]);

            return $this->getFallbackEnrichment();
        }

        return $parsed;
    }

    /**
     * Enriquecimiento de fallback cuando falla la IA
     */
    protected function getFallbackEnrichment(): array
    {
        return [
            'suggested_name' => 'generic_tool',
            'description' => 'Generic tool - requires manual configuration',
            'when_to_use' => 'Consultar con el administrador sobre el uso de esta herramienta',
            'usage_example' => 'Manual configuration required',
            'parameters_context' => new \stdClass(),
            'confidence' => 0.0,
            'suggestions' => ['La IA no pudo procesar esta herramienta. Verifica la configuración.'],
        ];
    }
}
