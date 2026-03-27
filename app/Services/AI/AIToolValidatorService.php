<?php

namespace App\Services\AI;

use App\Services\AiAgentService;
use Illuminate\Support\Facades\Log;

/**
 * AI Tool Validator Service
 *
 * Valida y enriquece las herramientas configuradas por el usuario
 * usando IA para garantizar calidad y consistencia.
 *
 * Este servicio ayuda a:
 * - Validar schemas de parámetros
 * - Generar descripciones mejoradas
 * - Sugerir parámetros faltantes
 * - Detectar errores en configuraciones
 *
 * @package App\Services\AI
 */
class AIToolValidatorService
{
    public function __construct(
        private AiAgentService $aiService
    ) {}

    /**
     * Validar y enriquecer una herramienta antes de guardarla
     *
     * @param array $toolConfig Configuración de la herramienta
     * @return array Configuración validada y enriquecida
     */
    public function validateAndEnrich(array $toolConfig): array
    {
        $prompt = $this->buildValidationPrompt($toolConfig);

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en diseño de APIs y herramientas de IA. Responde siempre en JSON válido.',
            tools: []
        );

        $parsed = json_decode($result['response'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('AIToolValidator: No se pudo parsear respuesta JSON', [
                'response' => substr($result['response'] ?? '', 0, 500),
                'error' => json_last_error_msg(),
            ]);

            return [
                'is_valid' => false,
                'errors' => ['No se pudo analizar la respuesta de validación'],
                'original_config' => $toolConfig,
            ];
        }

        return $parsed;
    }

    /**
     * Generar schema de parámetros automáticamente desde ejemplos
     *
     * @param string $description Descripción de lo que hace la herramienta
     * @param array $examples Ejemplos de uso
     * @return array Schema JSON generado
     */
    public function generateParameterSchema(string $description, array $examples = []): array
    {
        $examplesJson = empty($examples) ? 'ninguno' : $this->formatJson($examples);

        $prompt = <<<PROMPT
Genera un JSON Schema para una herramienta de IA basándote en esta descripción:

Descripción: "{$description}"
Ejemplos de uso: {$examplesJson}

El schema debe seguir el formato JSON Schema draft-2020-12.
Incluye:
- type: "object"
- properties: con cada parámetro y su tipo, descripción
- required: lista de parámetros obligatorios
- additionalProperties: false

Para cada propiedad incluye:
- type: string, number, boolean, array, object
- description: descripción clara del parámetro
- examples: 1-2 ejemplos de valores válidos

Responde SOLO con el JSON Schema, sin explicaciones adicionales.
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en JSON Schema. Responde solo con JSON válido.',
            tools: []
        );

        $schema = json_decode($result['response'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('AIToolValidator: No se pudo parsear schema JSON', [
                'response' => substr($result['response'] ?? '', 0, 500),
            ]);

            return $this->getDefaultSchema();
        }

        return $schema ?? $this->getDefaultSchema();
    }

    /**
     * Validar URL de API antes de guardar
     *
     * @param string $url URL a validar
     * @param string $method Método HTTP
     * @return array Validación con sugerencias
     */
    public function validateApiUrl(string $url, string $method = 'GET'): array
    {
        $prompt = <<<PROMPT
Valida esta URL de API y verifica que sea correcta:

URL: {$url}
Método: {$method}

Analiza:
1. ¿Es una URL válida sintácticamente?
2. ¿El método HTTP es apropiado para este tipo de endpoint?
3. ¿Falta algún parámetro en la URL?
4. ¿Hay errores comunes (codificación, slashes, etc.)?
5. ¿Sigue las convenciones REST?

Responde en JSON:
{
    "is_valid": true/false,
    "url_suggested": "URL corregida si es necesario",
    "issues": ["lista de problemas encontrados"],
    "suggestions": ["sugerencias de mejora"],
    "confidence": 0.0-1.0
}
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en APIs REST. Responde en JSON válido.',
            tools: []
        );

        return json_decode($result['response'], true) ?? [
            'is_valid' => false,
            'issues' => ['No se pudo validar la URL']
        ];
    }

    /**
     * Sugerir mejoras en la descripción de la herramienta
     *
     * @param string $toolName Nombre de la herramienta
     * @param string $currentDescription Descripción actual
     * @param array $parameters Parámetros de la herramienta
     * @return string Descripción mejorada
     */
    public function enhanceToolDescription(
        string $toolName,
        string $currentDescription,
        array $parameters
    ): string {
        $paramsList = implode(', ', array_keys($parameters));

        $prompt = <<<PROMPT
Mejora la descripción de esta herramienta de IA para que sea más efectiva:

Nombre: {$toolName}
Descripción actual: "{$currentDescription}"
Parámetros: {$paramsList}

La descripción mejorada debe:
1. Ser clara y concisa (máximo 2 oraciones)
2. Explicar CUÁNDO usarla (no solo qué hace)
3. Mencionar qué información retorna
4. Incluir un ejemplo de uso si es relevante
5. Ser específica sobre los parámetros requeridos

Responde SOLO con la descripción mejorada, sin explicaciones adicionales.
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en escribir prompts para IA.',
            tools: []
        );

        return trim($result['response'] ?? $currentDescription);
    }

    /**
     * Validar que un schema JSON sea válido
     *
     * @param array $schema Schema a validar
     * @return array Resultado de validación
     */
    public function validateJsonSchema(array $schema): array
    {
        $errors = [];
        $warnings = [];

        // Validar estructura básica
        if (!isset($schema['type'])) {
            $errors[] = 'El schema debe tener un campo "type"';
        }

        if ($schema['type'] === 'object') {
            if (!isset($schema['properties'])) {
                $warnings[] = 'Un object debería tener "properties" definido';
            }

            if (isset($schema['required']) && !is_array($schema['required'])) {
                $errors[] = 'El campo "required" debe ser un array';
            }
        }

        if ($schema['type'] === 'array' && !isset($schema['items'])) {
            $warnings[] = 'Un array debería tener "items" definido';
        }

        return [
            'is_valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * Construir prompt de validación
     *
     * @param array $toolConfig Configuración de la herramienta
     * @return string Prompt generado
     */
    private function buildValidationPrompt(array $toolConfig): string
    {
        return <<<PROMPT
Analiza esta configuración de herramienta de IA y mejórala:

```json
{$this->formatJson($toolConfig)}
```

TAREAS:
1. Valida que el schema de parámetros sea correcto (JSON Schema válido)
2. Genera una descripción clara si está vacía o es pobre
3. Sugiere parámetros adicionales útiles que podrían faltar
4. Identifica posibles errores en la URL o configuración
5. Estandariza el nombre de la herramienta (snake_case)
6. Verifica que la URL sea válida y accesible

Responde en JSON con este formato:
{
    "is_valid": true/false,
    "errors": ["lista de errores críticos si hay"],
    "warnings": ["lista de advertencias"],
    "enriched_config": { ... configuración mejorada ... },
    "suggestions": ["sugerencias de mejora"],
    "parameter_schema": {... schema validado y mejorado ...},
    "description_enhanced": "descripción mejorada para la IA",
    "confidence_score": 0.0-1.0
}
PROMPT;
    }

    /**
     * Obtener schema por defecto
     *
     * @return array Schema por defecto
     */
    private function getDefaultSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => new \stdClass(),
            'required' => [],
            'additionalProperties' => false,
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
