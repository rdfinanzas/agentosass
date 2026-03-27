OBJETIVO GLOBAL (Contexto para la IA GLM-4.7)

Este texto debe acompañar a cada prompt que le des a la IA.

    Contexto del Proyecto: Estamos transformando "WhatsJet", un SaaS de WhatsApp Marketing en Laravel 12, en "Agento.com.ar", una plataforma de Agentes de IA Especializados.El sistema debe usar la librería Prism (echolabs/prism) para gestionar la comunicación con los LLM.
    Misión: Evolucionar el módulo de OpenAI actual hacia un sistema multi-agente basado en la librería Prism, integrado con DeepSeek para optimización de costos, y con capacidad de Function Calling para consultar APIs externas de inventarios/turnos de los clientes en tiempo real.
    Estándares: Código limpio (SOLID), uso de Services Layer, colas asíncronas (Queues), y encriptación de datos sensibles. 
    Diferencial: No usamos simples respuestas de texto. Usamos Tools de Prism para que la IA llame a funciones de Laravel que consulten APIs externas de los negocios. El proveedor de IA será DeepSeek (a través del driver de OpenAI de Prism).
    ¡Totalmente! Prism es la pieza clave. De hecho, usar Prism en Laravel 12 es como pasar de un destornillador manual a uno eléctrico profesional.

Prism nos permite manejar el Function Calling (que la IA consulte el stock de la farmacia) de una manera extremadamente limpia y nativa de Laravel.

Aquí tienes la actualización del Plan de Reingeniería integrando Prism como el motor central.
OBJETIVO GLOBAL PARA LA IA (Actualizado con Prism)

    Contexto: Estamos transformando "WhatsJet" en "Agento.com.ar". El sistema debe usar la librería Prism (echolabs/prism) para gestionar la comunicación con los LLM.
    Diferencial: No usamos simples respuestas de texto. Usamos Tools de Prism para que la IA llame a funciones de Laravel que consulten APIs externas de los negocios. El proveedor de IA será DeepSeek (a través del driver de OpenAI de Prism).

ETAPA 1: Instalación de Prism y Driver de DeepSeek

Objetivo: Configurar la base tecnológica para que el sistema "hable" con la IA a través de Prism.

Prompt para la IA (Etapa 1):

    "Instala echolabs/prism en el proyecto.

        Configura un nuevo Provider en Prism para DeepSeek. Como DeepSeek es compatible con el SDK de OpenAI, configura el driver de OpenAI pero cambia la url a https://api.deepseek.com/v1.
        Crea un archivo de configuración config/prism.php si no existe.
        Crea un Service llamado AiAgentService que use el Facade Prism. Haz una función de prueba testConnection() que envíe un 'Hola' a DeepSeek y devuelva la respuesta."
        Optimiza el método de generación de respuestas para que soporte 'Streaming' y sea más eficiente en el uso de memoria de Laravel 12."

ETAPA 2: El Modelo de "Agente Especializado"

Objetivo: Crear la estructura de base de datos para que un negocio no solo tenga un "bot", sino que elija un "Agente" (Farmacia, Sanatorio, etc.).


Prompt para la IA (Etapa 2):

    "Basado en el informe de WhatsJet, crea una migración para la tabla ai_agents.
    Campos: id, vendor_id, industry_type (farmacia, clinica, tienda), system_prompt (el texto con las reglas del agente), external_api_url (la URL del inventario del cliente), external_api_token.
    . En el AiAgentService, crea un método generateResponse($vendorId, $userMessage, $chatHistory).
    . Este método debe cargar el system_prompt según el vendor_id y usar Prism::text() para obtener la respuesta."
   . Crea el modelo AiAgent con las relaciones correspondientes hacia Vendor.
    . Modifica el VendorSettingsService para que el dueño del negocio pueda seleccionar UN agente activo desde una lista de plantillas predefinidas que crearemos.


ETAPA 3: Integración de Prism y Function Calling (El "Cerebro")

Objetivo: Instalar la librería Prism y crear la lógica para que la IA decida cuándo consultar la API de inventario del cliente.

e a la IA: 'Si no conoces el precio o stock, usa la herramienta consultar_datos_negocio'."

ETAPA 3: Integración de Prism y Function Calling (El "Cerebro")

Objetivo: Instalar la librería Prism y crear la lógica para que la IA decida cuándo consultar la API de inventario del cliente.

Prompt para la IA (Etapa 3):

    "Instala la librería echolabs/prism vía Composer.

        Crea un nuevo servicio AgentEngineService.

        Implementa la lógica de Tools (Function Calling). Define una herramienta estándar llamada consultar_datos_negocio.

        Esta función debe tomar el api_endpoint del agente, hacer una petición HTTP GET/POST usando Http::withToken(), y devolver el JSON del inventario/turnos a la IA para que esta formule la respuesta final.

        Asegúrate de que el prompt del sistema le indique a la IA: 'Si no conoces el precio o stock, usa la herramienta consultar_datos_negocio'."
ETAPA 4: Integración con el Webhook de WhatsApp

Objetivo: Que el chat de WhatsApp sea atendido por Prism.

Prompt para la IA (Etapa 4):

    "Localiza app/Http/Controllers/VendorConsole/WhatsApp/ConnectApiController.php y el Job ProcessMessageWebhookJob.

        Modifica el flujo para que, al recibir un mensaje incoming, verifique si el vendor tiene activo un AiAgent.

        Si es así, llama al AiAgentService pasándole el mensaje.

        Usa el resultado de Prism para enviar la respuesta a través del WhatsAppService existente.

        Implementa el manejo de estados: si la IA está 'pensando', no permitas que se disparen otros bots simples simultáneamente."

Ejemplo de cómo se verá tu código con Prism (Para que lo visualices):

Cuando la farmacia reciba un mensaje, Prism hará esto en tu Laravel:

rompt para la IA (Etapa 5):

    "Modifica la vista de Settings del Vendor.

        Crea una pestaña nueva llamada 'Agente Inteligente'.

        Añade un selector visual de 'Especialidad del Agente' con iconos.

        Añade campos para 'URL de tu Inventario/API' y 'Token de Seguridad de tu API'.

        Incluye un botón de 'Probar Conexión' que haga un ping a la URL del cliente para verificar que devuelve datos correctamente."

Este es un informe de ingeniería de altísimo nivel. Tienes una base excepcional: Laravel 12 es lo más moderno que existe, y la estructura de WhatsJet ya contempla el 80% de la fontanería (pagos, multi-tenant, conexión con Meta).

Sin embargo, para que Agento.com.ar sea un éxito, debemos transformar el sistema de "un bot que responde cosas" a "un empleado inteligente que consulta datos reales".

Aquí tienes la estrategia maestra de reingeniería dividida en 6 etapas.
OBJETIVO GLOBAL (Contexto para la IA GLM-4.7)

Este texto debe acompañar a cada prompt que le des a la IA.

    Contexto del Proyecto: Estamos transformando "WhatsJet", un SaaS de WhatsApp Marketing en Laravel 12, en "Agento.com.ar", una plataforma de Agentes de IA Especializados.
    Misión: Evolucionar el módulo de OpenAI actual hacia un sistema multi-agente basado en la librería Prism, integrado con DeepSeek para optimización de costos, y con capacidad de Function Calling para consultar APIs externas de inventarios/turnos de los clientes en tiempo real.
    Estándares: Código limpio (SOLID), uso de Services Layer, colas asíncronas (Queues), y encriptación de datos sensibles.

PLAN DE EJECUCIÓN POR ETAPAS
ETAPA 1: Refactorización del Núcleo de IA y Proveedor DeepSeek

Objetivo: Limpiar el OpenAiService actual y permitir que el sistema use DeepSeek (mucho más barato) manteniendo la compatibilidad con el SDK de OpenAI.

Prompt para la IA (Etapa 1):

    "Basado en el informe de WhatsJet, localiza el OpenAiService y las configuraciones de OpenAI en config/__vendor-settings.php.

        Modifica el servicio para permitir una base_url dinámica, de modo que podamos apuntar a https://api.deepseek.com.

        Implementa un nuevo Provider en el sistema de settings para que el Admin Global pueda configurar la API Key de DeepSeek como proveedor por defecto para reducir costos.

        Optimiza el método de generación de respuestas para que soporte 'Streaming' y sea más eficiente en el uso de memoria de Laravel 12."

ETAPA 2: El Modelo de "Agente Especializado"

Objetivo: Crear la estructura de base de datos para que un negocio no solo tenga un "bot", sino que elija un "Agente" (Farmacia, Sanatorio, etc.).

Prompt para la IA (Etapa 2):

    "Crea una migración para una nueva tabla llamada ai_agents. Campos: id, vendor_id, name, industry_type (enum: pharmacy, clinic, retail, etc.), system_prompt (text), api_endpoint (string para la API de inventario del cliente), api_token (encriptado), status.
    2. Crea el modelo AiAgent con las relaciones correspondientes hacia Vendor.
    3. Modifica el VendorSettingsService para que el dueño del negocio pueda seleccionar UN agente activo desde una lista de plantillas predefinidas que crearemos."

ETAPA 3: Integración de Prism y Function Calling (El "Cerebro")

Objetivo: Instalar la librería Prism y crear la lógica para que la IA decida cuándo consultar la API de inventario del cliente.

Prompt para la IA (Etapa 3):

    "Instala la librería echolabs/prism vía Composer.

        Crea un nuevo servicio AgentEngineService.

        Implementa la lógica de Tools (Function Calling). Define una herramienta estándar llamada consultar_datos_negocio.

        Esta función debe tomar el api_endpoint del agente, hacer una petición HTTP GET/POST usando Http::withToken(), y devolver el JSON del inventario/turnos a la IA para que esta formule la respuesta final.

        Asegúrate de que el prompt del sistema le indique a la IA: 'Si no conoces el precio o stock, usa la herramienta consultar_datos_negocio'."

ETAPA 4: Intercepción del Webhook y Procesamiento Asíncrono

Objetivo: Hacer que cuando llegue un mensaje de WhatsApp, no lo procese el bot viejo, sino el nuevo motor de Agento.

Prompt para la IA (Etapa 4):

    "Localiza el WhatsAppWebhook y el ProcessMessageWebhookJob.

        Modifica la lógica para que, antes de pasar por los BotReplies (bots simples), verifique si el vendor tiene un AiAgent activo.

        Si hay un agente activo, desvía el mensaje al AgentEngineService.

        CRÍTICO: Asegúrate de que el webhook responda 200 OK a Meta en menos de 2 segundos y que todo el proceso de la IA (que puede tardar 5-10 segundos) se ejecute dentro de un Job en la cola (Queue), usando Pusher para actualizar el chat en vivo cuando la respuesta esté lista."

ETAPA 5: Panel del Emprendedor (UI/UX)

Objetivo: Crear la interfaz fácil donde el farmacéutico o dueño de local configura todo.

Prompt para la IA (Etapa 5):

    "Modifica la vista de Settings del Vendor.

        Crea una pestaña nueva llamada 'Agente Inteligente'.

        Añade un selector visual de 'Especialidad del Agente' con iconos.

        Añade campos para 'URL de tu Inventario/API' y 'Token de Seguridad de tu API'.

        Incluye un botón de 'Probar Conexión' que haga un ping a la URL del cliente para verificar que devuelve datos correctamente."

ETAPA 6: Sistema de Plantillas de Prompts por Industria

Objetivo: Cargar en el sistema los prompts "maestros" para cada tipo de negocio.

Prompt para la IA (Etapa 6):

    "Crea un Seeder llamado AiAgentTemplateSeeder.

        Para 'Farmacia': El prompt debe ser experto en farmacología, amable, y siempre verificar stock antes de confirmar.

        Para 'Sanatorio': El prompt debe ser experto en gestión de turnos y especialidades médicas.

        Para 'Mini Mercado': El prompt debe ser ágil, enfocado en ofertas y disponibilidad inmediata.

        Implementa una función en el VendorController que, al elegir una industria, rellene automáticamente el system_prompt con estas plantillas optimizadas."


================================================================================
ETAPA 7: LÓGICA DE AGENTES ESPECIALIZADOS
Agento.com.ar - Arquitectura Completa
================================================================================

CONCEPTO PRINCIPAL:
-------------------
Cada Agente Especializado es un "empleado virtual" completo que ya viene
pre-configurado con toda la inteligencia necesaria para atender una industria
específica. El vendor solo necesita conectar sus APIs externas y el agente
ya sabe qué hacer.


ARQUITECTURA DE UN AGENTE:
---------------------------

┌─────────────────────────────────────────────────────────────────────┐
│                      AGENTE ESPECIALIZADO                             │
├─────────────────────────────────────────────────────────────────────┤
│  1. PERSONALIDAD (System Prompt)                                    │
│     - Tono de voz                                                   │
│     - Conocimientos de la industria                                 │
│     - Reglas de comportamiento                                      │
│                                                                     │
│  2. TOOLS ESPECÍFICAS (Function Calling)                            │
│     Farmacia: buscar_producto, consultar_stock, verificar_obra_social│
│     Sanatorio: buscar_turno, cancelar_turno, listar_especialidades   │
│     Restaurante: consultar_menu, verificar_disponibilidad, reservar │
│                                                                     │
│  3. CONEXIONES API (Configurables por Vendor)                      │
│     - Endpoint principal                                            │
│     - Endpoints específicos por función                             │
│     - Mapeo de datos (transformación de JSON a respuesta legible)   │
│                                                                     │
│  4. BASE DE CONOCIMIENTO (Opcional)                                │
│     - FAQs predefinidas                                            │
│     - Políticas del negocio                                        │
│     - Respuestas rápidas                                           │
└─────────────────────────────────────────────────────────────────────┘


TOOLS POR INDUSTRIA:
--------------------

🏥 FARMACIA:
├── buscar_producto(nombre)
├── consultar_stock(producto_id)
├── verificar_obra_social(obra_social, plan)
├── buscar_por_principio_activo(principio)
├── calcular_descuento(producto_id, cliente_categoria)
└── verificar_interacciones(medicamento_ids)

🏥 SANATORIO/CLÍNICA:
├── buscar_turnos_disponibles(especialidad, fecha)
├── reservar_turno(especialidad, profesional, fecha, hora, paciente)
├── cancelar_turno(turno_id)
├── listar_especialidades()
├── listar_profesionales(especialidad)
├── verificar_obra_social(obra_social, plan)
└── consultar_prestaciones(obra_social, tratamiento)

🍽️ RESTAURANTE:
├── consultar_menu()
├── buscar_platillo(nombre)
├── verificar_disponibilidad(platillo_id, cantidad)
├── consultar_precios()
├── reservar_mesa(fecha, hora, cantidad_personas)
├── consultar_horarios_entrega()
└── calcular_total(pedido_items)

🛒 MINI MERCADO/KIOSCO:
├── buscar_producto(nombre, categoria)
├── consultar_stock(producto_id)
├── consultar_precio(producto_id)
├── listar_ofertas_vigentes()
├── verificar_descuento(producto_id)
└── calcular_total_carrito(productos_ids)

🔧 SERVICIOS:
├── listar_servicios_disponibles()
├── consultar_disponibilidad(servicio_id, fecha)
├── agendar_cita(servicio_id, fecha, hora, cliente)
├── cancelar_cita(cita_id)
├── reprogramar_cita(cita_id, nueva_fecha, nueva_hora)
└── consultar_precios_servicios()


TABLA DE CONFIGURACIÓN DE TOOLS:
----------------------------------

Tabla: ai_agent_tools
----------------------
- id: INT (PK)
- vendors__id: INT (FK → vendors) - NULL = tool predefinida del sistema
- tool_key: VARCHAR(100) - Ej: 'buscar_producto_farmacia'
- tool_name: VARCHAR(200) - Ej: 'Buscar Producto'
- description: TEXT - Descripción para la IA
- industry_type: VARCHAR(50) - pharmacy, clinic, restaurant, retail, services
- tool_type: ENUM - 'api_call', 'database_query', 'internal'
- api_endpoint_template: VARCHAR(500) - URL con placeholders {nombre}, {id}, etc.
- api_method: ENUM - 'GET', 'POST', 'PUT', 'DELETE'
- request_headers: JSON - Headers adicionales
- request_body_template: JSON - Template del body para POST/PUT
- response_mapping: JSON - Mapeo de respuesta a formato estándar
- is_active: BOOLEAN
- created_at TIMESTAMP
- updated_at TIMESTAMP


MAPEO DE RESPUESTAS:
-------------------

El sistema necesita transformar respuestas de APIs externas (cualquier formato)
en un formato estandarizado que la IA pueda entender y procesar.

Formato estándar de respuesta del sistema:
{
  "success": true,
  "data": {
    // Datos transformados según response_mapping
  },
  "message": "Mensaje informativo opcional",
  "raw_response": {} // Respuesta original de la API (para debugging)
}


FLUJO COMPLETO DE UN MENSAJE:
------------------------------

┌─────────────────────────────────────────────────────────────────────┐
│ 1. CLIENTE WHATSAPP                                                 │
│    "Hola, ¿tienen turnos para el médico mañana?"                   │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 2. WEBHOOK DE META                                                  │
│    - from: 5493512345678                                            │
│    - message.text.body: "Hola, ¿tienen turnos..."                   │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 3. PROCESSWHATSAPPWEBHOOKS (Command)                               │
│    - Crea registro en whatsapp_webhooks                           │
│    - Verifica: vendor tiene AI Agent activo?                     │
│    - Sí: despacha ProcessWithAiAgentJob                           │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 4. PROCESSWITHAIAGENTJOB (Job en cola)                            │
│    - vendorId: 2                                                   │
│    - userMessage: "Hola, ¿tienen turnos..."                       │
│    - contactId: 123                                               │
│    - contactPhone: 5493512345678                                   │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 5. AGENTENGINESERVICE                                             │
│    - Busca AiAgent del vendor 2                                   │
│    - Encuentra: industry_type='clinic', is_active=true            │
│    - Carga tools específicas de clínica (7 tools)                  │
│    - Carga system_prompt predefinido de clínica                   │
│    - Carga historial de conversación (session_id)                 │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 6. PRISM + DEEPSEEK (IA con Function Calling)                     │
│    - Prompt: "Eres un asistente amable de la Clínica San..."      │
│    - Tools disponibles cargadas dinámicamente:                    │
│      * buscar_turnos_disponibles(especialidad, fecha)             │
│      * reservar_turno(...)                                        │
│      * listar_especialidades()                                    │
│      * cancelar_turno(...)                                        │
│      * etc.                                                       │
│    - IA analiza el mensaje: usuario quiere turnos para mañana    │
│    - IA decide: usar tool "buscar_turnos_disponibles"             │
│    - Parámetros: { fecha: "2026-01-15", especialidad: null }     │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 7. FUNCTION CALLING (Ejecución de Tool)                            │
│    - Prism llama a la función PHP                                │
│    - Laravel ejecuta IndustryToolService                         │
│    - Busca tool_config en ai_agent_tools                         │
│    - Reemplaza placeholders: {fecha} → 2026-01-15                 │
│    - URL final: https://api-clinica.com/turnos?fecha=2026-01-15  │
│    - Hace GET request con Authorization header                    │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 8. API EXTERNA DEL CLIENTE                                         │
│    GET https://api-clinica.com/turnos?fecha=2026-01-15             │
│    Headers: Authorization: Bearer eyJhbGc...                      │
│    Response:                                                       │
│    {                                                               │
│      "data": {                                                    │
│        "turnos": [                                               │
│          {                                                       │
│            "medico": "Dra. Pérez",                               │
│            "especialidad": "Pediatría",                          │
│            "horarios": ["09:00", "10:30", "14:00"]              │
│          },                                                      │
│          {                                                       │
│            "medico": "Dr. González",                             │
│            "especialidad": "Clínica Médica",                    │
│            "horarios": ["08:30", "11:00", "16:00"]              │
│          }                                                       │
│        ]                                                         │
│      }                                                           │
│    }                                                             │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 9. MAPEO DE RESPUESTA                                              │
│    - ApiResponseTransformer transforma la respuesta               │
│    - Aplica response_mapping definido en la tool                  │
│    - Resultado en formato estándar para la IA                     │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 10. IA RECIBE DATOS Y FORMULA RESPUESTA                            │
│     "¡Hola! 👋 Tengo turnos disponibles para mañana 15 de enero:   │
│                                                                     │
│      📅 Dra. Pérez (Pediatría)                                     │
│         - 09:00 hs                                                │
│         - 10:30 hs                                                │
│         - 14:00 hs                                                │
│                                                                     │
│      📅 Dr. González (Clínica Médica)                              │
│         - 08:30 hs                                                │
│         - 11:00 hs                                                │
│         - 16:00 hs                                                │
│                                                                     │
│      ¿Te gustaría reservar alguno?                                 │
│      Podés hacerlo respondiendo con el médico y horario."         │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 11. ENVÍO POR WHATSAPP                                             │
│     - WhatsAppService->sendTextMessage()                         │
│     - Crea registro en whatsapp_message_logs                      │
│     - Meta API entrega el mensaje al cliente                      │
└─────────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────────┐
│ 12. CONVERSACIÓN CONTINÚA (Mismo session_id)                       │
│     - Usuario responde: "Sí, reservo con Dra. Pérez a las 10:30"  │
│     - IA usa tool "reservar_turno"                                │
│     - API reserva el turno                                        │
│     - IA confirma: "✅ Turno reservado correctamente..."          │
└─────────────────────────────────────────────────────────────────────┘


MANEJO DE ERRORES:
------------------

1. API NO RESPONDE
   - Reintentar 3 veces con exponential backoff (1s, 2s, 4s)
   - Si falla: usar respuesta genérica de la IA
   - Log del error para análisis
   - Notificar al vendor por email si persiste

2. RESPUESTA INVÁLIDA
   - Validar esquema de respuesta
   - Si no cumple con mapeo: usar valores por defecto
   - Notificar al vendor del problema
   - Crear alerta en el panel

3. TIMEOUT
   - Configurar timeout por API (default: 10s)
   - Si timeout: respuesta sin datos externos
   - IA explica: "Momentáneamente no puedo consultar el sistema..."
   - Reintentar después

4. TOKEN EXPIRADO (401)
   - Detectar error 401
   - Notificar al vendor: "Tu token expiró"
   - Desactivar agente temporalmente
   - Evitar llamadas futuras hasta renovar


SEGURIDAD:
-----------

1. TOKENS ENCRIPTADOS
   - Usar Laravel Encryption
   - Campo external_api_token en BD encriptado
   - Desencriptar solo al momento de usar
   - Nunca mostrar en logs

2. VALIDACIÓN DE PERMISOS
   - Verificar que el vendor tenga acceso al endpoint
   - Rate limiting por API (100 req/min default)
   - Logs de todas las consultas
   - IP whitelisting si es necesario

3. AISLAMIENTO DE DATOS
   - Cada vendor solo ve sus propias APIs
   - No compartir datos entre vendors
   - Sanitizar respuestas de APIs externas
   - No exponer credenciales en errores

4. SANITIZACIÓN DE INPUT/OUTPUT
   - Sanitizar parámetros antes de enviar a APIs
   - Validar respuestas antes de pasar a la IA
   - Escapar HTML si se muestra en panel
   - Prevenir SQL injection en queries


ETAPA 7: PLAN DE IMPLEMENTACIÓN
--------------------------------

FASE 1 - ESTRUCTURA DE BASE:
├── Crear migración ai_agent_tools
├── Crear modelo AiAgentTool
├── Crear IndustryToolService
└── Crear ApiResponseTransformer

FASE 2 - SEEDER DE TOOLS:
├── PharmacyToolsSeeder (6 tools)
├── ClinicToolsSeeder (7 tools)
├── RestaurantToolsSeeder (5 tools)
├── RetailToolsSeeder (5 tools)
└── ServicesToolsSeeder (6 tools)

FASE 3 - INTEGRACIÓN CON AGENT ENGINE:
├── Modificar AgentEngineService
├── Cargar tools dinámicamente
├── Crear PrismTool por cada tool
├── Ejecutar tools con parámetros
└── Mapear respuestas

FASE 4 - PANEL DE CONFIGURACIÓN:
├── Vista de tools por industria
├── Configuración de endpoints
├── Editor de mapeo de respuestas
├── Test de conexión por tool
└── Vista previa de respuesta


================================================================================
ETAPA 8: LÓGICA DE ATENCIÓN MULTI-TURNOS
Flujo Completo de Conversación Inteligente
================================================================================

CONCEPTO:
---------
El Agente no responde una sola vez. Mantiene una CONVERSACIÓN COMPLETA con
el cliente, guiándolo a través de todo el proceso: bienvenida → consulta →
reserva → pago → confirmación → delivery.

Cada agente tiene su WORKFLOW predefinido específico para su industria.


NUEVA ARQUITECTURA DE CONVERSACIÓN:
-----------------------------------

┌─────────────────────────────────────────────────────────────────────┐
│                 ESTADOS DE CONVERSACIÓN                             │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  Estados del Cliente:                                              │
│  ┌─────────────────────────────────────────────────────────────────┐ │
│  │ new        → Cliente nuevo, sin datos en BD                  │ │
│  │ identified → Cliente identificado, con datos cargados         │ │
│  │ browsing   → Explorando opciones                              │ │
│  │ selecting  → Seleccionando producto/servicio                 │ │
│  │ purchasing → En proceso de compra                            │ │
│  │ waiting    → Esperando pago                                   │ │
│  │ confirmed  → Pago confirmado, espera entrega                 │ │
│  │ served     → Entrega completada                               │ │
│  └─────────────────────────────────────────────────────────────────┘ │
│                                                                     │
│  Estados de la Conversación:                                       │
│  ┌─────────────────────────────────────────────────────────────────┐ │
│  │ greeting        → Saludo inicial                              │ │
│  │ understanding   → Entendiendo qué necesita                   │ │
│  │ consulting      → Consultando información                    │ │
│  │ offering        → Presentando opciones                       │ │
│  │ capturing       → Capturando datos de la compra              │ │
│  │ payment         → Procesando pago                            │ │
│  │ fulfillment     → Coordinando entrega                        │ │
│  │ closing         → Cierre y despedida                         │ │
│  └─────────────────────────────────────────────────────────────────┘ │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘


FLUJO COMPLETO - AGENTE FARMACIA:
--------------------------------

┌─────────────────────────────────────────────────────────────────────┐
│  ESCENARIO: Cliente contacta por primera vez                      │
└─────────────────────────────────────────────────────────────────────┘

Cliente WhatsApp: "Hola"

┌─────────────────────────────────────────────────────────────────────┐
│  PASO 1: VERIFICACIÓN E IDENTIFICACIÓN                             │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  WhatsAppService.processWebhookRequest():                        │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ 1. Extraer phone_number del mensaje                          │  │
│  │    from: "5493512345678"                                      │  │
│  │                                                             │  │
│  │ 2. Buscar en contacts:                                       │  │
│  │    Contact::where('phone_number', '5493512345678')->first() │  │
│  │                                                             │  │
│  │ 3. SI NO EXISTE:                                            │  │
│  │    - Crear nuevo Contact:                                   │  │
│  │      {                                                      │  │
│  │        vendors__id: 2,                                       │  │
│  │        phone_number: "5493512345678",                        │  │
│  │        wa_id: "5493512345678",                              │  │
│  │        first_name: null,                                    │  │
│  │        last_name: null,                                     │  │
│  │        status: 1,                                           │  │
│  │        created_at: now()                                    │  │
│  │      }                                                      │  │
│  │                                                             │  │
│  │ 4. Crear/Actualizar conversación:                           │  │
│  │    AiAgentConversation:                                     │  │
│  │    {                                                      │  │
│  │      vendors__id: 2,                                       │  │
│  │      contacts__id: 123,                                     │  │
│  │      session_id: "abc-123",                                │  │
│  │      status: 'active',                                     │  │
│  │      conversation_state: 'greeting',                       │  │
│  │      customer_state: 'identified',                          │  │
│  │      metadata: {                                           │  │
│  │        first_time: true,                                   │  │
│  │        products_viewed: [],                                │  │
│  │        cart: []                                            │  │
│  │      },                                                     │  │
│  │      last_message_at: now()                                │  │
│  │    }                                                      │  │
│  └─────────────────────────────────────────────────────────────┘ │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘

Cliente: "Soy Juan Pérez, tengo OSPE"

┌─────────────────────────────────────────────────────────────────────┐
│  PASO 4: ACTUALIZAR DATOS Y CONTINUAR CONVERSACIÓN                  │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  AgentEngineService:                                              │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ 1. Actualizar Contact:                                       │  │
│  │    Contact::update(contact_id, {                            │  │
│  │      first_name: 'Juan',                                   │  │
│  │      last_name: 'Pérez',                                   │  │
│  │    })                                                     │  │
│  │                                                             │  │
│  │ 2. Guardar datos en conversación:                          │  │
│  │    conversation->metadata: {                                │  │
│  │      first_name: 'Juan',                                   │  │
│  │      last_name: 'Pérez',                                   │  │
│  │      obra_social: 'OSPE',                                 │  │
│  │      plan: null,  // Aún no tenemos el plan              │  │
│  │    }                                                      │  │
│  │                                                             │  │
│  │ 3. Consultar API del cliente para validar OSPE:            │  │
│  │    Tool: verificar_obra_social(obra_social='OSPE')         │  │
│  │    API: GET /api/obras-sociales?codigo=OSPE                 │  │
│  │    Respuesta: {                                           │  │
│  │      valida: true,                                         │  │
│  │      nombre: 'Obra Social Provincial de Empleados',        │  │
│  │      planes: ['310', '410', '510']                        │  │
│  │    }                                                      │  │
│  │                                                             │  │
│  │ 4. Generar respuesta personalizada:                         │  │
│  │    "¡Mucho gusto, Juan! 👋                                 │  │
│  │     Confirmé tu obra social OSPE. ✅                       │  │
│  │                                                             │  │
│  │     ¿En qué puedo ayudarte hoy?                             │  │
│  │     Podés:                                                │  │
│  │     💊 Consultar stock de medicamentos                     │  │
│  │     💰 Consultar precios                                  │  │
│  │     📋 Verificar cobertura de tu obra social              │  │
│  │     ⏰ Consultar horarios de atención                      │  │
│  │     📦 Hacer un pedido                                     │  │
│  │                                                             │  │
│  │     ¿Qué necesitas?"                                      │  │
│  └─────────────────────────────────────────────────────────────┘ │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘

Cliente: "¿Tienen Ibuprofeno 600?"

┌─────────────────────────────────────────────────────────────────────┐
│  PASO 5: CONSULTAR PRODUCTO (FUNCTION CALLING)                     │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  - Intentión detectada: 'product_inquiry'                         │
│  - Producto: "Ibuprofeno 600"                                      │
│                                                                     │
│  AgentEngineService:                                              │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ 1. Ejecutar tool: buscar_producto_farmacia                │  │
│  │                                                             │  │
│  │ 2. API del cliente:                                         │  │
│  │    GET /api/productos?nombre=Ibuprofeno%20600              │  │
│  │                                                             │  │
│  │ 3. Respuesta API:                                          │  │
│  │    {                                                       │  │
│  │      results: [{                                          │  │
│  │        id: "P12345",                                      │  │
│  │        nombre: "Ibuprofeno 600 mg x 30 comprimidos",       │  │
│  │        presentacion: "Caja x 30",                          │  │
│  │        laboratorio: "Bayer",                               │  │
│  │        precio_publico: 4500,                              │  │
│  │        precio_ospe_310: 3200,                             │  │
│  │        precio_ospe_410: 3500,                             │  │
│  │        precio_ospe_510: 3800,                             │  │
│  │        stock: 25,                                         │  │
│  │        requiere_receta: false,                             │  │
│  │        venta_libre: true                                   │  │
│  │      }]                                                   │  │
│  │    }                                                      │  │
│  │                                                             │  │
│  │ 5. Generar respuesta:                                     │  │
│  │    "¡Sí, Juan! Tenemos Ibuprofeno 600 mg de Bayer. ✅     │  │
│  │                                                         │  │
│  │     💰 Precio público: $4.500 (caja x 30 comprimidos)      │  │
│  │     📦 Stock disponible: 25 unidades                       │  │
│  │                                                         │  │
│  │     PRECIO CON TU OBRA SOCIAL OSPE:                      │  │
│  │     • Plan 310: $3.200 💚                                │  │
│  │     • Plan 410: $3.500                                   │  │
│  │     • Plan 510: $3.800                                   │  │
│  │                                                         │  │
│  │     ⚠️ ¿Podrías confirmarme qué plan de OSPE tenés?      │  │
│  │         Así te cobro el precio correcto."                  │  │
│  └─────────────────────────────────────────────────────────────┘ │
│                                                                     │
│  - Actualizar estado: conversation_state = 'offering'          │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘

Cliente: "Tengo plan 410, y quiero una caja"

┌─────────────────────────────────────────────────────────────────────┐
│  PASO 6: CAPTURAR DATOS Y PROCESAR COMPRA                          │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  - Cliente actualiza plan: '410'                                    │
│  - Producto: Ibuprofeno 600                                        │
│  - Cantidad: 1 caja                                               │
│  - Precio: $3.500 (con plan OSPE 410)                            │
│                                                                     │
│  AgentEngineService:                                              │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ 1. Actualizar metadata conversación:                        │  │
│  │    {                                                      │  │
│  │      obra_social_plan: '410',                             │  │
│  │      cart: [{                                           │  │
│  │        product_id: "P12345",                             │  │
│  │        nombre: "Ibuprofeno 600 mg x 30",                  │  │
│  │        cantidad: 1,                                     │  │
│  │        precio_unitario: 3500,                           │  │
│  │        subtotal: 3500                                   │  │
│  │      }]                                                │  │
│  │    }                                                     │  │
│  │                                                             │  │
│  │ 2. Verificar stock nuevamente:                           │  │
│  │    - Stock: 25 unidades ✅                               │  │
│  │    - Se puede completar el pedido                         │  │
│  │                                                             │  │
│  │ 3. Generar resumen y solicitar confirmación:             │  │
│  │    "Perfecto, Juan! 👍                                     │  │
│  │                                                         │  │
│  │     📋 RESUMEN DE TU PEDIDO:                             │  │
│  │     ────────────────────────────                          │  │
│  │     Producto: Ibuprofeno 600 mg x 30 (Bayer)             │  │
│  │     Cantidad: 1 caja                                      │  │
│  │     Precio: $3.500 (plan OSPE 410)                       │  │
│  │                                                         │  │
│  │     💁 Métodos de entrega:                               │  │
│  │     1️⃣ Retiro en farmacia (grátis)                       │  │
│  │     2️⃣ Delivery a domicilio (+$500)                       │  │
│  │                                                         │  │
│  │     ¿Cómo prefieres retirarlo?                           │  │
│  │     ¿Confirmás el pedido? 📦"                              │  │
│  └─────────────────────────────────────────────────────────────┘ │
│                                                                     │
│  - Actualizar estado: conversation_state = 'capturing'         │
│  - customer_state: 'selecting' → 'purchasing'                   │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘

Cliente: "Sí, confirmo. Delivery por favor"

┌─────────────────────────────────────────────────────────────────────┐
│  PASO 7: CONFIRMAR Y PROCESAR PAGO                                  │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  - Cliente confirma pedido                                         │
│  - Opción: Delivery (+$500)                                        │
│  - Total: $4.000 ($3.500 + $500)                                   │
│                                                                     │
│  AgentEngineService:                                              │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ 2. Crear orden en sistema del cliente:                   │  │
│  │    Tool: crear_orden_farmacia                            │  │
│  │    POST /api/ordenes                                     │  │
│  │    Body: {                                              │  │
│  │      cliente: {                                        │  │
│  │        nombre: "Juan Pérez",                            │  │
│  │        telefono: "5493512345678",                       │  │
│  │        obra_social: "OSPE",                            │  │
│  │        plan: "410"                                      │  │
│  │      },                                                 │  │
│  │      items: [{                                          │  │
│  │        producto_id: "P12345",                           │  │
│  │        cantidad: 1                                      │  │
│  │      }],                                                │  │
│  │      delivery: {                                        │  │
│  │        tipo: "domicilio",                               │  │
│  │        direccion: null  // Se solicitará después       │  │
│  │      }                                                  │  │
│  │    }                                                   │  │
│  │                                                         │  │
│  │    Respuesta API:                                       │  │
│  │    {                                                   │  │
│  │      success: true,                                    │  │
│  │      orden_id: "ORD-2026-0145",                       │  │
│  │      estado: "pendiente_pago"                         │  │
│  │    }                                                   │  │
│  │                                                         │  │
│  │ 3. Generar enlace de pago:                              │  │
│  │    - Integrar con pasarela de pago (Mercado Pago)    │  │
│  │    - Generar link de pago:                             │  │
│  │    https://mpago.li/abc123?amount=4000                 │  │
│  │                                                         │  │
│  │ 4. Guardar orden en conversación:                        │  │
│  │    metadata: {                                          │  │
│  │      orden_id: "ORD-2026-0145",                        │  │
│  │      total: 4000,                                      │  │
│  │      estado: "waiting_payment"                         │  │
│  │    }                                                   │  │
│  │                                                         │  │
│  │ 5. Generar respuesta:                                 │  │
│  │    "✅ Pedido confirmado, Juan!                          │  │
│  │                                                         │  │
│  │     📋 Orden N°: ORD-2026-0145                         │  │
│  │     💰 Total a pagar: $4.000                            │  │
│  │                                                         │  │
│  │     🔗 Para pagar, hacé clic en este enlace:           │  │
│  │        https://mpago.li/abc123                           │  │
│  │                                                         │  │
│  │     Una vez pago, coordinaré tu delivery. 🚚           │  │
│  │                                                         │  │
│  │     💡 Podés pagar con:                                │  │
│  │     • Tarjeta de crédito/débito                         │  │
│  │     • Dinero en delivery                                │  │
│  │     • Transferencia                                     │  │
│  │                                                         │  │
│  │     ¿Alguna duda antes de pagar?"                       │  │
│  └─────────────────────────────────────────────────────────────┘ │
│                                                                     │
│  - Actualizar estado: conversation_state = 'payment'            │
│  - customer_state: 'purchasing' → 'waiting'                    │
│  - Guardar en ai_agent_orders (nueva tabla)                     │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘

[Cliente paga en Mercado Pago]
Webhook de Mercado Pago → Sistema actualiza estado del pago

┌─────────────────────────────────────────────────────────────────────┐
│  PASO 8: CONFIRMAR PAGO Y COORDINAR ENTREGA                         │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  Sistema detecta pago exitoso → Notifica al agente                │
│                                                                     │
│  AgentEngineService:                                              │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ 1. Verificar pago:                                       │  │
│  │    - Webhook Mercado Pago confirmado                      │  │
│  │    - Estado: 'paid'                                      │  │
│  │                                                         │  │
│  │ 2. Actualizar orden en sistema cliente:                   │  │
│  │    Tool: actualizar_orden_farmacia                        │  │
│  │    PUT /api/ordenes/ORD-2026-0145                         │  │
│  │    Body: { estado: "pagado" }                           │  │
│  │                                                         │  │
│  │ 3. Solicitar dirección de delivery:                      │  │
│  │    "¡Pago confirmado! ✅🎉                                │  │
│  │                                                         │  │
│  │     Gracias por tu compra, Juan.                         │  │
│  │                                                         │  │
│  │     Para coordinar el delivery, necesito:               │  │
│  │     📍 Dirección de entrega                              │  │
│  │     🚚 Horario preferido (mañana/tarde/noche)           │  │
│  │     📞 Teléfono alternativo (opcional)                   │  │
│  │                                                         │  │
│  │     ¿Podrías darme estos datos?"                         │  │
│  └─────────────────────────────────────────────────────────────┘ │
│                                                                     │
│  - Actualizar estado: conversation_state = 'fulfillment'       │
│  - customer_state: 'waiting' → 'confirmed'                      │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘

Cliente: "Av. Libertador 1234, depto 2B. Tarde preferible"

┌─────────────────────────────────────────────────────────────────────┐
│  PASO 9: CONFIRMAR ENTREGA Y CERRAR                                 │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  AgentEngineService:                                              │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ 1. Actualizar orden con dirección:                       │  │
│  │    Tool: actualizar_orden_farmacia                        │  │
│  │    PUT /api/ordenes/ORD-2026-0145                         │  │
│  │    Body: {                                              │  │
│  │      delivery: {                                        │  │
│  │        direccion: "Av. Libertador 1234, depto 2B",      │  │
│  │        horario: "tarde",                                 │  │
│  │        estado: "pendiente_envio"                        │  │
│  │      }                                                   │  │
│  │    }                                                   │  │
│  │                                                         │  │
│  │ 2. Coordinar con servicio de delivery:                   │  │
│  │    Tool: crear_delivery_farmacia                         │  │
│  │    POST /api/delivery                                   │  │
│  │    Body: {                                              │  │
│  │      orden_id: "ORD-2026-0145",                         │  │
│  │      direccion: "Av. Libertador 1234, depto 2B",          │  │
│  │      horario: "tarde"                                   │  │
│  │    }                                                   │  │
│  │                                                         │  │
│  │    Respuesta: {                                         │  │
│  │      success: true,                                    │  │
│  │      delivery_id: "DEL-2026-999",                       │  │
│  │      tiempo_estimado: "2-3 horas"                       │  │
│  │    }                                                   │  │
│  │                                                         │  │
│  │ 3. Generar respuesta final:                             │  │
│  │    "✅ ¡Pedido confirmado, Juan!                          │  │
│  │                                                         │  │
│  │     📦 Tu Ibuprofeno 600 será entregado en:               │  │
│  │     📍 Av. Libertador 1234, depto 2B                      │  │
│  │     🚚 Entre 15:00 y 18:00 hs                             │  │
│  │     📱 Te avisaré cuando salga el delivery                │  │
│  │                                                         │  │
│  │     🔗 N° de entrega: DEL-2026-999                        │  │
│  │                                                         │  │
│  │     ¿Necesitas algo más? 💊"                             │  │
│  └─────────────────────────────────────────────────────────────┘ │
│                                                                     │
│  - Actualizar estado: conversation_state = 'closing'            │
│  - customer_state: 'confirmed' → 'served'                     │
│  - Marcar conversación como completada                           │
│  - Guardar transcript completo para análisis                    │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘


================================================================================
NUEVAS TABLAS NECESARIAS (ETAPA 8):
================================================================================

TABLA: ai_agent_conversations (ACTUALIZADA)
--------------------------------------------
- id: INT (PK)
- vendors__id: INT (FK)
- contacts__id: INT (FK)
- session_id: VARCHAR(100) - Identificador único de sesión
- status: ENUM - 'active', 'completed', 'abandoned'
- conversation_state: VARCHAR(50) - Estado actual de conversación
- customer_state: VARCHAR(50) - Estado del cliente
- metadata: JSON - Datos flexibles del cliente y conversación
- last_message_at: TIMESTAMP
- created_at TIMESTAMP
- updated_at TIMESTAMP


TABLA: ai_agent_orders
-----------------------
- id: INT (PK)
- vendors__id: INT (FK)
- contacts__id: INT (FK)
- conversations__id: INT (FK)
- order_number: VARCHAR(50) - ORD-2026-0145
- order_type: ENUM - 'whatsapp', 'web', 'in_store'
- items: JSON - Productos/servicios de la orden
- total_amount: DECIMAL(10,2)
- currency: VARCHAR(10) - 'ARS', 'USD', etc.
- payment_status: ENUM - 'pending', 'paid', 'failed', 'refunded'
- payment_method: VARCHAR(50) - 'mercadopago', 'efectivo', etc.
- payment_reference: VARCHAR(100) - ID de pago externo
- delivery_type: ENUM - 'pickup', 'delivery'
- delivery_address: TEXT
- delivery_status: ENUM - 'pending', 'processing', 'shipped', 'delivered'
- delivery_reference: VARCHAR(100) - ID de tracking
- external_order_id: VARCHAR(100) - ID de orden en sistema del cliente
- metadata: JSON - Datos adicionales específicos por industria
- created_at TIMESTAMP
- updated_at TIMESTAMP


TABLA: ai_agent_messages
-------------------------
- id: INT (PK)
- conversations__id: INT (FK)
- role: ENUM - 'user', 'assistant'
- content: TEXT - Contenido del mensaje
- intention: VARCHAR(50) - 'greeting', 'product_inquiry', 'purchase', etc.
- tools_used: JSON - Tools ejecutadas en este mensaje
- api_calls: JSON - APIs consultadas
- created_at TIMESTAMP


TABLA: customer_profiles (PERFIL DE CLIENTE)
-------------------------------------------
- id: INT (PK)
- vendors__id: INT (FK)
- contacts__id: INT (FK) - UNIQUE
- industry_type: VARCHAR(50) - 'pharmacy', 'clinic', etc.
- profile_data: JSON - Datos específicos por industria
- preferences: JSON - Preferencias del cliente
- created_at TIMESTAMP
- updated_at TIMESTAMP


================================================================================
SERVICIOS NECESARIOS (ETAPA 8):
================================================================================

SERVICE: ConversationStateService
----------------------------------
Métodos:
- getConversation(contactId, vendorId) - Obtener o crear conversación
- updateState(conversationId, state, data) - Actualizar estado
- addMessage(conversationId, role, content, intention) - Agregar mensaje
- getHistory(conversationId, limit) - Obtener historial
- complete(conversationId) - Marcar como completada


SERVICE: CustomerProfileService
----------------------------------
Métodos:
- getProfile(contactId, vendorId) - Obtener perfil del cliente
- updateProfile(contactId, vendorId, data) - Actualizar perfil
- getIndustryData(contactId, vendorId) - Obtener datos específicos de industria
- isFirstTime(contactId, vendorId) - Verificar si es primera vez


SERVICE: OrderService
-----------------------
Métodos:
- createOrder(conversationId, items, total) - Crear orden
- updatePayment(orderId, status, reference) - Actualizar pago
- updateDelivery(orderId, data) - Actualizar delivery
- getOrderStatus(orderId) - Obtener estado de orden


SERVICE: IntentionDetectionService
---------------------------------------
Métodos:
- detectIntention(message, conversationState) - Detectar intención
- extractEntities(message, intention) - Extraer entidades (producto, cantidad, etc.)
- validateIntention(intention, entities) - Validar intención


SERVICE: WorkflowOrchestratorService
----------------------------------------
Métodos:
- executeWorkflow(conversationId, message, intention, entities) - Ejecutar workflow
- getNextStep(workflowType, currentState) - Obtener siguiente paso
- executeStep(step, data) - Ejecutar paso del workflow


================================================================================
WORKFLOWS PREDEFINIDOS POR INDUSTRIA:
================================================================================

WORKFLOW FARMACIA:
------------------
1. GREETING → Saludo personalizado + solicitar datos
2. UNDERSTANDING → Capturar nombre + obra social + plan
3. CONSULTING → Consultar productos + precios + stock
4. OFFERING → Presentar opciones + precios con OS
5. CAPTURING → Capturar detalles de compra + delivery
6. PAYMENT → Generar enlace de pago + esperar confirmación
7. FULFILLMENT → Coordinar delivery
8. CLOSING → Confirmar entrega + despedida

WORKFLOW SANATORIO:
-------------------
1. GREETING → Saludo + solicitar datos básicos
2. UNDERSTANDING → Capturar motivo de consulta
3. CHECKING → Si es consulta: info general + derivar si es necesario
4. SCHEDULING → Si es turno: buscar disponibilidades
5. SELECTING → Seleccionar especialidad + profesional + horario
6. CAPTURING → Capturar datos del paciente + confirmar turno
7. CONFIRMING → Crear turno en sistema + enviar confirmación
8. CLOSING → Enviar recordatorio + despedida

WORKFLOW RESTAURANTE:
---------------------
1. GREETING → Saludo + solicitar mesa o si es delivery
2. UNDERSTANDING → Capturar tipo de consumo (local/delivery)
3. CONSULTING → Presentar menú + ofertas del día
4. ORDERING → Tomar pedido + aclarar detalles
5. UPSELLING → Sugerir bebidas + postres
6. CAPTURING → Confirmar pedido + dirección si es delivery
7. PAYMENT → Generar cuenta + método de pago
8. FULFILLMENT → Confirmar pedido + tiempo de espera
9. CLOSING → Agradecer + invitar a volver


================================================================================
INTEGRACIÓN CON PAGOS (ETAPA 8):
================================================================================

PASARELAS SOPORTADAS:
---------------------
- Mercado Pago (Argentina)
- Stripe (Internacional)
- Transferencia bancaria
- Efectivo (en delivery)

FLUJO DE PAGO:
---------------
1. Agente crea orden → OrderService.createOrder()
2. Orden con estado: 'pending_payment'
3. Agente genera link de pago según preferencia
4. Cliente paga → Webhook de pasarela
5. Sistema actualiza orden → payment_status = 'paid'
6. Agente notificado → Continúa workflow
7. Si no paga en 30 min → Agente sigue up

MANEJO DE PAGOS FALLIDOS:
---------------------------
- Reintentar 3 veces (mensaje cada 5 min)
- Si no paga → Ofrecer otros métodos
- Si no responde → Marcar orden como 'abandoned'
- Guardar para retargeting futuro


================================================================================
INTEGRACIÓN CON DELIVERY (ETAPA 8):
================================================================================

MODOS DE ENTREGA:
-----------------
1. RETIRO EN TIENDA - Cliente pasa a buscar
2. DELIVERY PROPIO - Sistema de delivery propio
3. DELIVERY TERCERIZADO - PedidosYa, Glovo, etc.

API DE INTEGRACIÓN:
-------------------
- Para delivery propio: API propia del cliente
- Para terceros: APIs de PedidosYa, Glovo, etc.
- Tracking de envío en tiempo real
- Notificación al cliente en cada etapa


================================================================================
RESUMEN DE IMPLEMENTACIÓN:
================================================================================

ETAPAS COMPLETADAS (1-6):
✅ ETAPA 1: Instalación de Prism y Driver de DeepSeek
✅ ETAPA 2: Modelo de Agente Especializado
✅ ETAPA 3: Integración de Prism y Function Calling
✅ ETAPA 4: Integración con Webhook de WhatsApp
✅ ETAPA 5: Panel del Emprendedor (UI/UX)
✅ ETAPA 6: Sistema de Plantillas de Prompts por Industria

ETAPA 7 - AGENTES ESPECIALIZADOS:
📋 DISEÑO COMPLETO (pendiente implementación)
├── Tabla ai_agent_tools con 29 tools predefinidas
├── ApiResponseTransformer para mapeo de respuestas
├── IndustryToolService para ejecución de tools
└── Integración con AgentEngineService

ETAPA 8 - CONVERSACIONES MULTI-TURNOS:
📋 DISEÑO COMPLETO (pendiente implementación)
├── 4 tablas nuevas: ai_agent_conversations, ai_agent_orders, ai_agent_messages, customer_profiles
├── 5 servicios nuevos: ConversationStateService, CustomerProfileService, OrderService, IntentionDetectionService, WorkflowOrchestratorService
├── Workflows predefinidos por industria
└── Integración con pagos y delivery

PRÓXIMOS PASOS:
1. Implementar ETAPA 7 (Tools especializadas)
2. Implementar ETAPA 8 (Conversaciones multi-turnos)
3. Testing completo end-to-end
4. Deploy a producción

================================================================================