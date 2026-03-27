# PRISM + DEEPSEEK - GUÍA DE IMPLEMENTACIÓN

## RESUMEN

Se ha implementado exitosamente la librería **Prism** (`echolabsdev/prism`) en el proyecto WhatsJet/Agento para gestionar la comunicación con LLMs. Esta implementación permite:

- ✅ Multi-provider support (DeepSeek por defecto para optimización de costos)
- ✅ Function Calling para consultar APIs externas
- ✅ Streaming responses para mejor UX
- ✅ Soporte para historial de conversaciones
- ✅ System prompts personalizables
- ✅ Tools de Prism para integración con APIs de negocio

---

## ARCHIVOS CREADOS/MODIFICADOS

### 1. Dependencias Instaladas
```bash
composer require echolabsdev/prism
```
- **Versión**: ^0.99.11
- **Paquete**: `echolabsdev/prism`

### 2. Archivos de Configuración

#### `config/prism.php` (Autogenerado por el paquete)
Configuración completa de Prism que incluye:
- Provider `deepseek` (líneas 43-46)
- Providers adicionales: openai, anthropic, ollama, mistral, groq, xai, gemini, etc.

#### `.env` (Modificado)
Variables de entorno agregadas:
```bash
# PRISM AI AGENTS CONFIGURATION
DEEPSEEK_API_KEY=your-deepseek-api-key-here
DEEPSEEK_URL=https://api.deepseek.com/v1

OPENAI_API_KEY=
OPENAI_URL=https://api.openai.com/v1
OPENAI_ORGANIZATION=
OPENAI_PROJECT=
```

### 3. Archivos de Código

#### `app/Services/AiAgentService.php`
**Servicio principal para gestionar agentes de IA.**

**Métodos implementados:**

| Método | Descripción |
|--------|-------------|
| `testConnection()` | Verifica la conexión con DeepSeek enviando un mensaje de prueba |
| `generateResponse()` | Genera respuesta simple sin streaming |
| `generateResponseWithStreaming()` | Genera respuesta con streaming en tiempo real |
| `generateResponseWithHistory()` | Genera respuesta con historial de conversación |
| `createTool()` | Crea una herramienta para Function Calling |
| `executeTool()` | Ejecuta una herramienta de Function Calling |
| `withProvider()` | Cambia el provider/modelo a utilizar |
| `getProviderInfo()` | Obtiene información del provider actual |
| `isProviderConfigured()` | Verifica si el provider está configurado |
| `generateEmbedding()` | Genera embeddings para búsqueda semántica |

**Ejemplo de uso básico:**
```php
use App\Services\AiAgentService;

// Inyección de dependencias
public function handle(AiAgentService $aiService)
{
    // Test de conexión
    $result = $aiService->testConnection();

    // Generar respuesta
    $response = $aiService->generateResponse(
        prompt: '¿Cuál es la capital de Francia?',
        systemPrompt: 'Eres un asistente útil.',
        vendorId: 'vendor-123'
    );
}
```

**Ejemplo con streaming:**
```php
$aiService->generateResponseWithStreaming(
    prompt: 'Explícame qué es un agente de IA',
    systemPrompt: null,
    tools: [],
    streamCallback: function ($chunk, $fullResponse) {
        // $chunk es el fragmento actual
        // $fullResponse es la respuesta acumulada
        echo $chunk; // Mostrar en tiempo real
    },
    vendorId: 'vendor-123'
);
```

**Ejemplo de Function Calling:**
```php
// Crear herramienta para consultar stock
$stockTool = $aiService->createTool(
    'check_product_stock',
    'Consulta el stock actual de un producto',
    function ($args) {
        $productId = $args['product_id'];
        // Lógica para consultar API externa
        return [
            'product_id' => $productId,
            'stock' => 42,
            'available' => true,
        ];
    },
    [
        'type' => 'object',
        'properties' => [
            'product_id' => [
                'type' => 'string',
                'description' => 'ID del producto a consultar',
            ],
        ],
        'required' => ['product_id'],
    ]
);

// Usar la herramienta en una respuesta
$response = $aiService->generateResponse(
    prompt: '¿Cuántos productos del ID 123 hay en stock?',
    systemPrompt: 'Eres un asistente de ventas que puede consultar el inventario.',
    tools: [$stockTool],
    vendorId: 'vendor-123'
);
```

#### `app/Console/Commands/TestPrismConnection.php`
**Comando de Artisan para probar la conexión con DeepSeek.**

**Uso:**
```bash
# Prueba básica
php artisan prism:test

# Con streaming
php artisan prism:test --streaming

# Con historial de mensajes
php artisan prism:test --with-history

# Todo combinado
php artisan prism:test --streaming --with-history
```

**Salida esperada:**
```
====================================
  PRISM + DEEPSEEK CONNECTION TEST
====================================

1️⃣  Verificando configuración del provider...
+--------------+---------------------------+
| Configuración | Valor                     |
+--------------+---------------------------+
| Provider     | deepseek                  |
| Modelo       | deepseek-chat             |
| URL          | https://api.deepseek.com/v1 |
| API Key      | ✅ Sí                     |
+--------------+---------------------------+

✅ Configuración válida

2️⃣  Probando conexión simple (sin streaming)...
✅ Conexión exitosa
   Respuesta: Conexión exitosa

3️⃣  Probando con system prompt...
✅ Respuesta generada
   Respuesta: París

====================================
✅ TODAS LAS PRUEBAS COMPLETADAS
====================================
```

---

## CONFIGURACIÓN DE DEEPSEEK

### 1. Obtener API Key
1. Ir a https://platform.deepseek.com/
2. Crear cuenta o iniciar sesión
3. Navegar a API Keys
4. Crear una nueva API key
5. Copiar la key

### 2. Configurar en `.env`
```bash
DEEPSEEK_API_KEY=sk-your-actual-api-key-here
```

### 3. Probar conexión
```bash
php artisan prism:test
```

---

## MODELOS DISPONIBLES EN DEEPSEEK

| Modelo | Descripción | Costo (por 1M tokens) |
|--------|-------------|----------------------|
| `deepseek-chat` | Modelo principal de chat | $0.14 (input) / $0.28 (output) |
| `deepseek-coder` | Especializado en código | $0.14 (input) / $0.28 (output) |

**Comparación con OpenAI GPT-4:**
- DeepSeek es ~97% más económico
- Rendimiento similar en muchas tareas
- Excelente para Function Calling

---

## ARQUITECTURA DEL SISTEMA

```
┌─────────────────────────────────────────────────────────────┐
│                     APLICACIÓN LARAVEL                       │
│                                                              │
│  ┌────────────────────────────────────────────────────────┐ │
│  │              AiAgentService (Services Layer)           │ │
│  │                                                          │ │
│  │  ┌──────────────┐  ┌──────────────┐  ┌─────────────┐ │ │
│  │  │testConnection│  │generateResponse│ │generateWithHistory│ │ │
│  │  └──────────────┘  └──────────────┘  └─────────────┘ │ │
│  │                                                          │ │
│  │  ┌──────────────┐  ┌──────────────┐  ┌─────────────┐ │ │
│  │  │createTool    │  │executeTool   │  │generateEmbedding│ │ │
│  │  └──────────────┘  └──────────────┘  └─────────────┘ │ │
│  └────────────────────────────────────────────────────────┘ │
│                              │                                │
└──────────────────────────────┼────────────────────────────────┘
                               │
┌──────────────────────────────┼────────────────────────────────┐
│                              ▼                                │
│                     PRISM FACADE                             │
│                 (echolabsdev/prism)                          │
│                                                              │
│  ┌───────────────────────────────────────────────────────┐ │
│  │                    Provider Manager                    │ │
│  │                                                         │ │
│  │  ┌────────────┐ ┌────────────┐ ┌────────────────┐     │ │
│  │  │ DeepSeek   │ │  OpenAI    │ │  Anthropic     │     │ │
│  │  └────────────┘ └────────────┘ └────────────────┘     │ │
│  │                                                         │ │
│  │  ┌────────────┐ ┌────────────┐ ┌────────────────┐     │ │
│  │  │  Mistral   │ │    Groq    │ │    Gemini      │     │ │
│  │  └────────────┘ └────────────┘ └────────────────┘     │ │
│  └───────────────────────────────────────────────────────┘ │
│                              │                                │
└──────────────────────────────┼────────────────────────────────┘
                               │
┌──────────────────────────────┼────────────────────────────────┐
│                              ▼                                │
│                     EXTERNAL APIs                             │
│                                                              │
│  ┌─────────────────────┐     ┌──────────────────────┐       │
│  │   DeepSeek API      │     │   APIs del Cliente    │       │
│  │  (LLM + Reasoning)  │     │  (Stock, Turnos, etc) │       │
│  └─────────────────────┘     └──────────────────────┘       │
└──────────────────────────────────────────────────────────────┘
```

---

## SIGUIENTE PASO: ETAPA 2

Una vez que Prism esté funcionando correctamente, el siguiente paso es:

### ETAPA 2: Crear Herramientas de Function Calling para APIs Externas

**Objetivo:** Crear herramientas que permitan a la IA consultar APIs externas de los clientes (inventarios, turnos, etc.) en tiempo real.

**Ejemplos de herramientas a implementar:**

1. **Consulta de Stock** (Farmacias, Retail, etc.)
2. **Consulta de Turnos** (Médicos, Servicios, etc.)
3. **Consulta de Pedidos** (E-commerce)
4. **Consulta de Estados** (Envíos, Servicios)

---

## TROUBLESHOOTING

### Error: API Key no configurada
```
❌ El provider no está configurado correctamente.
Por favor, configura DEEPSEEK_API_KEY en tu archivo .env
```
**Solución:** Agregar `DEEPSEEK_API_KEY=sk-...` en el archivo `.env`

### Error: Timeout de conexión
**Solución:** Verificar que la URL de DeepSeek sea correcta: `https://api.deepseek.com/v1`

### Error: Cotas o límites
**Solución:** Verificar el saldo en https://platform.deepseek.com/

---

## RECURSOS

- **Documentación de Prism:** https://github.com/echolabsdev/prism
- **DeepSeek Platform:** https://platform.deepseek.com/
- **Documentación DeepSeek API:** https://platform.deepseek.com/api-docs/

---

## PRÓXIMOS PASOS

1. ✅ **ETAPA 1 COMPLETADA**: Prism instalado y configurado
2. ⏳ **ETAPA 2**: Crear Tools de Function Calling para APIs externas
3. ⏳ **ETAPA 3**: Integrar con el sistema de chat existente
4. ⏳ **ETAPA 4**: Implementar multi-agent architecture
5. ⏳ **ETAPA 5**: Testing y optimización

---

**Fecha de implementación:** 2026-01-14
**Versión de Prism:** 0.99.11
**Estado:** ✅ COMPLETADO
