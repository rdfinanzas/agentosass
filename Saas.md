Quiero transformar esta plataforma en una SaaS de Agentes de IA Especializados multinegocios

EL OBJETIVO FINAL:

    El usuario (dueño de negocio) conecta su propia API de Meta.

    El usuario elige un "Tipo de Agente" (Farmacia, Sanatorio, Mini Mercado, etc.).

    El usuario proporciona una URL de su propia API de productos/servicios.

    La IA (DeepSeek/OpenAI) usa Function Calling para consultar esa API externa y responder por WhatsApp con datos reales de stock/precios.

FASE 1: DESCUBRIMIENTO Y AUDITORÍA (OBLIGATORIO)

No escribas código todavía. Necesito que actúes como un Arquitecto de Software y analices la estructura actual. responder las siguientes dudas:

    Flujo de Entrada (Webhook): ¿Dónde está el controlador que recibe los mensajes entrantes de la API de Meta? Necesito saber cómo procesa el JSON de entrada.

    Flujo de Salida: ¿Qué clase o servicio usa el sistema para enviar mensajes de respuesta a WhatsApp?

    Gestión de Usuarios/Suscripciones: ¿Cómo están estructuradas las tablas de users, business_accounts y subscriptions?

    Almacenamiento de Credenciales: ¿Dónde se guardan actualmente los Tokens de Meta de los clientes?

FASE 2: PLANIFICACIÓN DE LA NUEVA ARQUITECTURA

Una vez analizado el código, diseñaremos juntos lo siguiente:

    Sistema de Agentes Dinámicos: Crearemos un modelo AiAgent que contenga:

        business_id (Relación con el cliente).

        type (Farmacia, Sanatorio, etc.).

        system_prompt (La personalidad y reglas de la IA).

        external_api_url (Endpoint para consultar stock/citas).

    Motor de Inferencia (AI Service): Un servicio que conecte con DeepSeek (compatible con OpenAI SDK) y maneje el historial de conversación (Contexto).

    Implementación de Tools (Function Calling): Diseñar una función estándar llamada consultar_datos_negocio() que la IA invocará cuando el usuario pregunte por algo específico de la base de datos del negocio.

    Manejo de Colas (Async): Modificar el flujo para que el webhook responda "200 OK" inmediatamente a Meta y procese la IA en segundo plano usando Laravel Queues.
 Escribe el plan en un archivo .md para poder analizar