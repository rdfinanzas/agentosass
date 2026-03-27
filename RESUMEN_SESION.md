# Resumen de Sesión - Agento SaaS AI Agent

## Fecha: 31/01/2026

## Objetivo Principal
Implementar herramientas personalizadas (Google Sheets, APIs, Excel) para que el AI Agent pueda consultar datos en tiempo real (stock, precios, etc.) manteniendo el contexto de conversación.

## Estado Actual

### Funciona:
1. Historial de conversacin - El frontend enva y mantiene el historial completo
2. AgentEngineService - Simplificado para evitar loop infinito
3. Prompt global - Solo se presenta en el primer mensaje
4. Vendor subscriptions - Arreglado para usar vendor_model__id

### Problema NO resuelto:
LAS HERRAMIENTAS NO FUNCIONAN - El loop infinito de generateResponseWithToolLoop

Causa raz identificada:
- generateResponseWithToolLoop hace 5 iteraciones de tool_calls
- El cdigo espera que Prism devuelva toolResults en $response->toolResults
- PERO Prism devuelve solo toolCalls en la primera llamada
- Los toolResults NO se generan automticamente - hay que ejecutar las herramientas manualmente
- Como toolResults est vaco, Prism sigue generando toolCalls en cada iteracin

## Ubicacin del Cdigo Problemtico

Archivo: app/Services/AiAgentService.php
Mtodo: generateResponseWithToolLoop() (lneas 238-385)

Lneas clave del problema:
// Lnea 293: Detecta tool calls
if (!empty($response->toolCalls)) {
    // ...

    // Lnea 313: Intenta usar toolResults - PERO EST VACO
    if (!empty($response->toolResults)) {  // Siempre false
        $allToolResults = array_merge($allToolResults, $response->toolResults);
        // ...
    }

    // Lnea 333: Contina el loop sin ejecutar nada
    continue;
}

## Archivo Modificado (Temporal)

Archivo: app/Services/AgentEngineService.php
Mtodo: processDirectTest() (lneas 655-727)

Cambio temporal:
// 4. Llamada a la IA con historial SIN herramientas (evitamos el loop de Prism)
$result = $this->aiAgentService->generateResponse(
    prompt: '',
    systemPrompt: $systemPrompt,
    tools: [], // Sin herramientas por ahora
    vendorId: (string) $vendorId,
    messages: $messages
);

## Solucin Pendiente

Necesario: Modificar generateResponseWithToolLoop() para:

1. Detectar toolCalls en la respuesta
2. Ejecutar las herramientas manualmente usando IndustryToolService
3. Crear ToolResultMessage con los resultados reales
4. Hacer segunda llamada a Prism con los resultados
5. Retornar respuesta final

Flujo correcto:
Usuario pregunta -> Prism -> toolCalls -> Ejecutar herramientas -> Resultados -> Prism -> Respuesta final

Flujo actual roto:
Usuario pregunta -> Prism -> toolCalls -> toolResults VACO -> Prism -> toolCalls -> toolResults VACO -> ...

## Archivos Clave

| Archivo | Qu hace | Estado |
|---------|----------|--------|
| AgentEngineService.php:655-727 | processDirectTest() | MODIFICADO temporal (sin tools) |
| AiAgentService.php:238-385 | generateResponseWithToolLoop() | TIENE EL BUG |
| ToolContextService.php:56-95 | buildAgentSystemPrompt() | Funciona |
| agent-test.blade.php:387-440 | Frontend chat | Funciona |
| AgentTestController.php:79-144 | sendMessage() | Funciona |

## Prximos Pasos

1. REVERTIR AgentEngineService.php a usar generateResponseWithToolLoop()
2. MODIFICAR AiAgentService.php::generateResponseWithToolLoop() para ejecutar herramientas manualmente
3. INYECTAR IndustryToolService en AiAgentService para poder ejecutar tools
4. PROBAR el flujo completo con herramientas + historial

## Mensajes del Usuario (para contexto de testing)

1. "soy free poneme a pro" - Subscription upgrade
2. "hola juan" - Test presentacin
3. "que precio tenes el arroz" - Consulta stock
4. "fideo tenes?" - Consulta producto
5. "de 1kg no tenes?" - Referencia contextual (debe recordar "fideos")
6. "analiza esta conversacion. como que le falta inteligencia" - Feedback sobre falta de contexto

## Notas Importantes

- Vendor 20 tiene plan Pro (50,000 credits/month)
- El agente "Juan Adams" est configurado para retail/distribuidora
- Hay herramientas configuradas (buscar_productos) con Google Sheets
- El frontend mantiene conversationHistory correctamente
- El backend recibe y procesa el historial correctamente

---


RECOMENDACIONES DE GEMINIS
Que tu agente sea "medio burro" suele ser el problema número uno al pasar de un chatbot básico a un agente con herramientas (Tools). El modelo no sabe cuándo usar la herramienta o cómo interpretar el resultado.

Para que deje de ser "burro", no necesitas un modelo más grande necesariamente, sino una mejor arquitectura cognitiva.

Aquí tienes las técnicas clave para solucionar esto, ordenadas de menor a mayor complejidad:
1. La técnica fundamental: ReAct (Reason + Act)

Si solo le das las herramientas y esperas que "adivine", fallará. La técnica estándar en la industria se llama ReAct.

Consiste en obligar al modelo a seguir un bucle de pensamiento explícito antes de responder al usuario. En tu System Prompt, debes instruir al modelo para que genere el siguiente formato interno:

    Thought (Pensamiento): "El usuario pregunta por el precio. No lo sé de memoria. Debo usar la herramienta de precios."

    Action (Acción): consultar_precio(producto="zapatillas")

    Observation (Observación): (Aquí tu sistema inyecta la respuesta de la API: $50 USD).

    Final Answer (Respuesta): "Las zapatillas cuestan 50 dólares."

¿Por qué funciona? Porque los LLMs (Modelos de Lenguaje) piensan "hablando". Si le pides que actúe directamente, alucina. Si le pides que escriba su razonamiento primero, su precisión aumenta drásticamente.
2. Definición de Herramientas (Function Calling)

Dices que le pasas "una caja de herramientas con url api". Aquí suele estar el error.

Al modelo no le sirven solo las URLs. Necesita Schemas (Esquemas) muy claros. Si estás usando modelos modernos (GPT-4, Claude 3, Llama 3, Gemini), debes usar la capacidad nativa de Function Calling o Tool Use.

No le digas: "Usa esta url para ver el stock".
Dile (en formato JSON/estructura):
code JSON

{
  "name": "check_stock",
  "description": "Úsalo SOLO cuando el usuario pregunte explícitamente si hay disponibilidad de un producto.",
  "parameters": {
    "type": "object",
    "properties": {
      "product_id": {
        "type": "string",
        "description": "El ID o nombre del producto mencionado."
      }
    },
    "required": ["product_id"]
  }
}

El secreto: La description es lo más importante. Tienes que ser muy verboso sobre cuándo sí y cuándo no usarla.
3. Few-Shot Prompting (Dar ejemplos)

Si el agente es burro, es porque no ha visto ejemplos de lo que consideras "inteligente". En tu prompt del sistema, antes del historial de chat, incluye 2 o 3 ejemplos de interacciones perfectas:

    Ejemplo:
    Usuario: "¿Tienes la camiseta roja?"
    Agente (Pensamiento): Debo verificar el stock.
    Agente (Uso de herramienta): api_stock(sku="camisa_roja")
    Sistema: {"stock": 5}
    Agente: "Sí, nos quedan 5 unidades."

Esto "calibra" al modelo para que imite ese comportamiento.
4. Router Pattern (El clasificador)

Si tienes muchas herramientas, el agente se confunde. Una técnica avanzada es no dejar que el agente de ventas decida todo.

Crea un paso previo (un modelo más pequeño y rápido) que actúe como "Router" (Enrutador).

    Entra el mensaje del usuario.

    El Router clasifica la intención: ¿Es Venta? ¿Es Soporte? ¿Es Reclamo?

    Si es Venta, pasas el mensaje al "Agente Vendedor" que solo tiene herramientas de venta.

    Si es Soporte, lo pasas al "Agente Soporte" que tiene acceso a manuales.

Dividir la responsabilidad hace que cada agente sea menos "burro" porque tiene menos contexto irrelevante.
5. Inyección de Contexto Dinámico (RAG)

A veces el agente parece tonto porque le falta información de negocio que no está en las APIs (políticas de devolución, tono de marca, etc.).

No metas todo en el prompt. Usa RAG (Retrieval Augmented Generation).

    El usuario pregunta.

    Buscas en tu base de datos vectorial los fragmentos de texto más relevantes de tu manual de ventas.

    Se los pegas al prompt.

    El agente responde con info fresca.

Resumen del plan de acción para que deje de ser "burro":

    Mejora las descripciones de las Tools: Sé obsesivamente específico en para qué sirve cada API en la descripción JSON.

    Implementa Function Calling: No uses texto libre para llamar APIs, usa estructuras JSON.

    Usa Chain of Thought: Pídele al modelo que explique qué va a hacer antes de hacerlo.

    Limpia el historial: Si le pasas toda la conversación desde el "Hola", se marea. Resume las partes viejas o mantén solo los últimos 10 mensajes (sliding window).

¿Qué stack tecnológico (LangChain, OpenAI Assistants, código puro Python/JS) estás usando? Con eso puedo darte un ejemplo de código exacto.
Model
Thinking Thoughts

Expand to view model thoughts
chevron_right

Usar Laravel es una excelente elección, pero PHP tiene una naturaleza síncrona (request-response) que a veces complica el flujo de "pensamiento" de un agente si no se estructura bien.

Para que tu agente deje de ser "burro" en Laravel, el error común es intentar parsear la respuesta del modelo con expresiones regulares (Regex) o pedirle que devuelva un JSON a la fuerza.

La técnica que debes implementar se llama "Function Calling Loop" (Bucle de llamada a funciones).

Aquí tienes la arquitectura técnica para Laravel paso a paso:
1. La Librería (No reinventes la rueda)

Si estás usando openai-php/client directamente, te toca hacer el bucle manual. Te recomiendo encarecidamente usar un paquete que abstraiga el manejo de herramientas.

Actualmente, la joya en el ecosistema Laravel para esto es Prism (echo-labs/prism) o si prefieres algo nativo, la integración directa de OpenAI.
2. El cambio de paradigma: De "Texto" a "Tool Definition"

No le pases al modelo: "Aquí tienes la url https://api.miempresa.com/precio".
Pásale una definición estricta.

En Laravel, define tus herramientas como clases o arrays estructurados.
Ejemplo de estructura (Array para la API de OpenAI):
code PHP

$tools = [
    [
        'type' => 'function',
        'function' => [
            'name' => 'consultar_stock_api',
            'description' => 'Obtiene la cantidad de stock disponible y el precio actual de un producto mediante su SKU o nombre.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'producto' => [
                        'type' => 'string',
                        'description' => 'El nombre del producto, ej: zapatillas nike',
                    ],
                ],
                'required' => ['producto'],
            ],
        ],
    ],
];

3. La Lógica del Controlador (El Bucle Mágico)

Aquí es donde el agente se vuelve inteligente. Un agente "burro" responde a la primera. Un agente inteligente itera.

Tu controlador en Laravel no debe ser lineal. Debe tener un do-while o una recursividad.

El flujo correcto en PHP:

    Envías historial + prompt + tools a la IA.

    Verificas: ¿La IA respondió texto o pidió ejecutar una función (finish_reason === 'tool_calls')?

    Si pidió función:

        Capturas el nombre de la función y los argumentos (JSON).

        Ejecutas tu código PHP (usas Http::get() contra tu API interna).

        IMPORTANTE: Agregas el resultado de la API al historial de mensajes con el rol tool.

        Vuelves al paso 1 (Reenvías todo el historial nuevo a la IA).

    Si respondió texto: Le muestras la respuesta al usuario.

Ejemplo simplificado en código (Conceptual):
code PHP

use Illuminate\Support\Facades\Http;
use OpenAI\Laravel\Facades\OpenAI;

public function chat(Request $request)
{
    $messages = $request->session()->get('history', []);
    // Agregamos el mensaje del usuario actual
    $messages[] = ['role' => 'user', 'content' => $request->input('message')];

    $finished = false;
    $maxLoops = 5; // Evitar bucles infinitos
    $loopCount = 0;

    while (!$finished && $loopCount < $maxLoops) {
        $loopCount++;

        // 1. Llamamos a la IA
        $response = OpenAI::chat()->create([
            'model' => 'gpt-4-turbo', // O gpt-3.5-turbo
            'messages' => $messages,
            'tools' => $this->getToolsDefinitions(), // Tu array de herramientas
            'tool_choice' => 'auto', // Deja que la IA decida
        ]);

        $message = $response->choices[0]->message;
        $messages[] = $message; // Guardamos lo que dijo la IA (o la tool call)

        // 2. Decidimos qué hacer
        if ($message->toolCalls) {
            // --- EL AGENTE DECIDIÓ USAR UNA HERRAMIENTA ---
            foreach ($message->toolCalls as $toolCall) {
                $functionName = $toolCall->function->name;
                $args = json_decode($toolCall->function->arguments, true);

                // Aquí mapeas nombres de funciones a tu lógica Laravel
                if ($functionName === 'consultar_stock_api') {
                    // Ejecutas tu API real
                    $apiResult = Http::get('https://mi-api.com/stock', $args)->json();
                    
                    // 3. Inyectamos la respuesta técnica en el historial
                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $toolCall->id,
                        'content' => json_encode($apiResult)
                    ];
                }
            }
            // El bucle while continúa y vuelve a llamar a OpenAI con la info nueva
        } else {
            // --- EL AGENTE CONTESTÓ AL USUARIO ---
            $finished = true;
            return response()->json(['reply' => $message->content]);
        }
    }
}

4. ¿Por qué esto soluciona que sea "burro"?

    Capacidad de Rectificación: Al inyectar el resultado de la API (role: tool) y volver a llamar a GPT, el modelo "lee" el resultado antes de hablar con el usuario.

        Antes: "Creo que hay stock" (Alucinación).

        Ahora: (Ve que la API devolvió {stock: 0}) -> "Lo siento, acabo de revisar y no hay stock".

    Estructura JSON: Al usar tools nativo de la API de OpenAI, el modelo no falla al generar los parámetros. Entiende perfectamente qué datos necesita tu API.

5. Recomendación de Paquete

Si no quieres escribir todo ese while y el manejo de historial manualmente, usa Prism para Laravel.
code Bash

composer require echo-labs/prism

Con Prism, el código queda así de limpio:
code PHP

$response = Prism::text()
    ->using('openai', 'gpt-4')
    ->withTools([new ConsultarStockTool()]) // Creas una clase por herramienta
    ->generate("¿Tienen zapatillas rojas?");

echo $response->text; 
// Automáticamente llamó a la herramienta, obtuvo el dato y generó la respuesta.

Resumen

Para arreglar a tu agente en Laravel:

    Define Schemas (JSON), no solo URLs.

    Implementa un Bucle de Ejecución (While loop) que maneje tool_calls.

    Usa el rol tool para devolverle los datos al modelo.

    Considera usar el paquete Prism para simplificar la arquitectura.

FIN DEL RESUMEN


