<?php

namespace App\Services\AI;

use App\Services\AiAgentService;
use Illuminate\Support\Facades\Log;

/**
 * AI URL Builder Service
 *
 * Usa DeepSeek para construir URLs de API de forma inteligente,
 * evitando errores de programación en la construcción de parámetros.
 *
 * Este servicio ayuda a:
 * - Construir URLs con query strings válidos
 * - Construir bodies para requests POST/PUT
 * - Construir headers con autenticación
 * - Validar URLs antes de hacer requests
 *
 * @package App\Services\AI
 */
class AIUrlBuilderService
{
    public function __construct(
        private AiAgentService $aiService
    ) {}

    /**
     * Construir URL usando IA para evitar errores de parámetros
     *
     * @param string $baseUrl URL base de la API
     * @param array $parameters Parámetros a incluir
     * @param array $schema Schema de la herramienta
     * @param string $userQuery Query original del usuario
     * @param string $httpMethod Método HTTP
     * @return string URL construida correctamente
     */
    public function buildUrl(
        string $baseUrl,
        array $parameters,
        array $schema,
        string $userQuery,
        string $httpMethod = 'GET'
    ): string {
        // Si no hay parámetros, retornar URL base
        if (empty($parameters)) {
            return $baseUrl;
        }

        // Para GET, los parámetros van en query string
        if (strtoupper($httpMethod) === 'GET') {
            return $this->buildGetUrl($baseUrl, $parameters, $schema, $userQuery);
        }

        // Para POST/PUT/PATCH, los parámetros van en body
        return $baseUrl;
    }

    /**
     * Construir URL con query string usando IA
     *
     * @param string $baseUrl URL base
     * @param array $parameters Parámetros
     * @param array $schema Schema
     * @param string $userQuery Query del usuario
     * @return string URL construida
     */
    private function buildGetUrl(
        string $baseUrl,
        array $parameters,
        array $schema,
        string $userQuery
    ): string {
        $prompt = $this->buildUrlPrompt($baseUrl, $parameters, $schema, $userQuery);

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un constructor experto de URLs de API. Solo devuelves URLs válidas.',
            tools: []
        );

        $suggestedUrl = trim($result['response'] ?? '');

        // Validar que la URL sea válida
        if (filter_var($suggestedUrl, FILTER_VALIDATE_URL) !== false) {
            return $suggestedUrl;
        }

        // Fallback: construcción manual
        return $this->buildUrlManually($baseUrl, $parameters);
    }

    /**
     * Construir URL manualmente (fallback)
     *
     * @param string $baseUrl URL base
     * @param array $parameters Parámetros
     * @return string URL construida
     */
    private function buildUrlManually(string $baseUrl, array $parameters): string
    {
        $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
        return $baseUrl . $separator . http_build_query($parameters);
    }

    /**
     * Construir el prompt para generar la URL
     *
     * @param string $baseUrl URL base
     * @param array $parameters Parámetros
     * @param array $schema Schema
     * @param string $userQuery Query del usuario
     * @return string Prompt generado
     */
    private function buildUrlPrompt(
        string $baseUrl,
        array $parameters,
        array $schema,
        string $userQuery
    ): string {
        return <<<PROMPT
Construye la URL correcta para esta API.

Base URL: {$baseUrl}
Método: GET
Parámetros recibidos:
```json
{$this->formatJson($parameters)}
```

Schema esperado:
```json
{$this->formatJson($schema)}
```

Query original del usuario: "{$userQuery}"

REGLAS:
1. La URL debe ser válida y funcional
2. Los parámetros deben codificarse correctamente (URL encoding)
3. Los valores vacíos o null deben omitirse
4. Los parámetros opcionales sin valor deben omitirse
5. Mantén la estructura de la base URL
6. Si hay parámetros requeridos faltantes, infierelos del contexto del usuario

Responde SOLO con la URL completa, sin explicaciones adicionales.

Ejemplo de formato esperado:
https://api.example.com/products?search=arroz&category=alimentos&limit=10
PROMPT;
    }

    /**
     * Construir cuerpo de request para POST/PUT
     *
     * @param array $parameters Parámetros
     * @param array $schema Schema
     * @param string $userQuery Query del usuario
     * @return array Body construido
     */
    public function buildRequestBody(
        array $parameters,
        array $schema,
        string $userQuery
    ): array {
        $prompt = <<<PROMPT
Construye el cuerpo (body) correcto para esta solicitud POST/PUT.

Parámetros recibidos:
```json
{$this->formatJson($parameters)}
```

Schema esperado:
```json
{$this->formatJson($schema)}
```

Query original del usuario: "{$userQuery}"

REGLAS:
1. El body debe seguir el schema exactamente
2. Los valores vacíos o null deben omitirse
3. Los arrays deben formatearse correctamente
4. Los objetos anidados deben respetar la estructura del schema

Responde SOLO con el JSON del body, sin explicaciones.
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en APIs REST. Responde solo con JSON válido.',
            tools: []
        );

        $body = json_decode($result['response'], true);

        return is_array($body) ? $body : $parameters;
    }

    /**
     * Construir headers para una request
     *
     * @param array $baseHeaders Headers base
     * @param array $additionalAuth Configuración de autenticación adicional
     * @return array Headers construidos
     */
    public function buildHeaders(
        array $baseHeaders = [],
        array $additionalAuth = []
    ): array {
        // Headers base
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        // Agregar headers base
        foreach ($baseHeaders as $key => $value) {
            $headers[$key] = $value;
        }

        // Agregar autenticación si se proporciona
        if (!empty($additionalAuth)) {
            if (isset($additionalAuth['type'])) {
                $headers = $this->addAuthentication($headers, $additionalAuth);
            }
        }

        return $headers;
    }

    /**
     * Agregar autenticación a los headers
     *
     * @param array $headers Headers existentes
     * @param array $authConfig Configuración de autenticación
     * @return array Headers con autenticación
     */
    private function addAuthentication(array $headers, array $authConfig): array
    {
        return match ($authConfig['type']) {
            'bearer' => array_merge($headers, [
                'Authorization' => 'Bearer ' . ($authConfig['token'] ?? '')
            ]),

            'api_key' => array_merge($headers, [
                ($authConfig['header_name'] ?? 'X-API-Key') => $authConfig['api_key'] ?? ''
            ]),

            'basic' => array_merge($headers, [
                'Authorization' => 'Basic ' . base64_encode(
                    ($authConfig['username'] ?? '') . ':' . ($authConfig['password'] ?? '')
                )
            ]),

            default => $headers
        };
    }

    /**
     * Validar URL antes de usarla
     *
     * @param string $url URL a validar
     * @return array Resultado de validación
     */
    public function validateUrl(string $url): array
    {
        $prompt = <<<PROMPT
Valida esta URL y detecta problemas:

URL: {$url}

Analiza:
1. ¿Es una URL válida sintácticamente?
2. ¿Tiene todos los componentes necesarios?
3. ¿Hay errores de codificación?
4. ¿Sigue el formato estándar?

Responde en JSON:
{
    "is_valid": true/false,
    "issues": ["lista de problemas si hay"],
    "suggestions": ["sugerencias de corrección"],
    "corrected_url": "URL corregida si es necesario"
}
PROMPT;

        $result = $this->aiService->generateResponse(
            prompt: $prompt,
            systemPrompt: 'Eres un experto en URLs. Responde en JSON válido.',
            tools: []
        );

        return json_decode($result['response'], true) ?? [
            'is_valid' => filter_var($url, FILTER_VALIDATE_URL) !== false,
            'issues' => [],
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
