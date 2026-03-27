# Formato JSON de Agentes IA

## Resumen

Los agentes IA de WhatsJet se definen en formato JSON v2.0. Este formato permite importar/exportar agentes completos, incluyendo configuración, herramientas y fuentes de datos.

## Estructura del JSON

### 1. Metadatos (meta)

```json
{
  "meta": {
    "schema_version": "2.0",
    "agent_uid": "agent_pharmacy_v2_001",
    "name": "Farmacia Smart",
    "description": "Descripción del agente",
    "category": "pharmacy",
    "tags": ["farmacia", "salud"],
    "icon": "💊",
    "language": "es",
    "created_by": "user",
    "version": "1.0.0"
  }
}
```

**Campos requeridos:**
- `schema_version`: Versión del schema (debe ser "2.0")
- `agent_uid`: Identificador único del agente
- `name`: Nombre del agente
- `category`: Categoría de industria (`pharmacy`, `clinic`, `retail`, `restaurant`, `logistics`, `services`, `custom`)

**Campos opcionales:**
- `description`: Descripción del agente
- `tags`: Array de etiquetas
- `icon`: Emoji o URL de icono
- `language`: Código de idioma (default: "es")
- `created_by`: Origen del agente (`ai_generated`, `user`, `system`, `template`)
- `version`: Versión del agente (semver: 1.0.0)

### 2. Configuración del Agente (agent_config)

```json
{
  "agent_config": {
    "personality": {
      "name": "Farmacéutica María",
      "tone": "professional_empathetic",
      "greeting_message": "¡Hola! Soy María...",
      "default_system_prompt": "Eres un asistente...",
      "fallback_message": "No entendí tu consulta.",
      "handoff_to_human": {
        "enabled": true,
        "trigger_keywords": ["hablar con humano"],
        "message": "Te voy a transferir..."
      }
    },
    "ai_model": {
      "provider": "deepseek",
      "model": "deepseek-chat",
      "temperature": 0.7,
      "max_tokens": 4000,
      "response_format": "text"
    }
  }
}
```

**personality:**
- `name`: Nombre de la personalidad
- `tone`: Tono de comunicación (`professional`, `friendly`, etc.)
- `greeting_message`: Mensaje de bienvenida
- `default_system_prompt`: Prompt del sistema
- `fallback_message`: Mensaje cuando no se entiende
- `handoff_to_human`: Configuración de transferencia a humano

**ai_model:**
- `provider`: Proveedor del modelo (`deepseek`, `openai`, `anthropic`, `groq`, `custom`)
- `model`: Nombre del modelo
- `temperature`: Temperatura (0.0 - 2.0)
- `max_tokens`: Máximo de tokens (100 - 32000)
- `response_format`: Formato de respuesta (`text`, `json`)

### 3. Canales Soportados (supported_channels)

```json
{
  "supported_channels": [
    {
      "channel_type": "whatsapp",
      "enabled": true,
      "config": {
        "requires_webhook": true,
        "message_types": ["text", "image", "audio", "document"]
      }
    }
  ]
}
```

**Tipos de canal:**
- `whatsapp`: Mensajes de WhatsApp
- `instagram`: Mensajes de Instagram
- `messenger`: Mensajes de Facebook Messenger

### 4. Herramientas (tools)

```json
{
  "tools": [
    {
      "id": "buscar_producto_farmacia",
      "name": "Buscar Producto",
      "description": "Busca medicamentos...",
      "icon": "📦",
      "optional": true,
      "category": "products",
      "enabled_by_default": true,
      "data_sources": [
        {
          "type": "external_api",
          "priority": 1,
          "config": {
            "endpoint": "/productos/buscar",
            "method": "GET",
            "requires_auth": true,
            "auth_type": "bearer_token"
          }
        }
      ],
      "ai_instructions": [
        {
          "step": 1,
          "action": "understand_request",
          "prompt": "Cuando el cliente mencione...",
          "requires_data": false
        }
      ],
      "parameters_schema": {
        "type": "object",
        "properties": {
          "query": {
            "type": "string",
            "description": "Nombre del producto"
          }
        },
        "required": []
      },
      "response_mapping": {
        "results_path": "data.productos",
        "fields": {
          "product_name": "nombre",
          "price": "precio"
        }
      }
    }
  ]
}
```

**Campos de herramienta:**
- `id`: Identificador único de la herramienta
- `name`: Nombre de la herramienta
- `description`: Descripción de la herramienta
- `icon`: Icono (emoji)
- `optional`: Si la herramienta es opcional
- `category`: Categoría (`products`, `insurance`, `orders`, `general`, `custom`)
- `enabled_by_default`: Si está activa por defecto

**data_sources:**
- `type`: Tipo de fuente (`external_api`, `google_sheets`, `internal_db`)
- `priority`: Prioridad (1 = más alta)
- `config`: Configuración específica del tipo

**Tipos de data sources:**

**External API:**
```json
{
  "type": "external_api",
  "config": {
    "endpoint": "/productos/buscar",
    "method": "GET",
    "requires_auth": true,
    "auth_type": "bearer_token"
  }
}
```

**Google Sheets:**
```json
{
  "type": "google_sheets",
  "config": {
    "spreadsheet_id": "1AbCdEfGhIjKlMnOpQrStUvWxYz",
    "sheet_name": "Productos",
    "range": "A:Z",
    "requires_auth": true,
    "credentials": {
      "type": "service_account",
      "private_key": "{{USER_PROVIDED}}",
      "client_email": "your-app@project.iam.gserviceaccount.com"
    },
    "data_mapping": {
      "name": "A",
      "price": "B",
      "stock": "C"
    }
  }
}
```

**Internal Database:**
```json
{
  "type": "internal_db",
  "config": {
    "connection": "mysql_vendor_data",
    "table": "products",
    "query_type": "select",
    "query_template": "SELECT * FROM products WHERE name LIKE :query"
  }
}
```

## Importación

### 1. Validar JSON antes de importar

```http
POST /vendor-console/ai-agents/validate-import
Content-Type: application/json

{
  "agent_json": { ... }
}
```

Respuesta:
```json
{
  "valid": true,
  "warnings": ["..."],
  "preview": {
    "name": "Farmacia Smart",
    "description": "...",
    "category": "pharmacy",
    "version": "1.0.0",
    "tools": [...],
    "channels": ["whatsapp"]
  }
}
```

### 2. Importar agente

```http
POST /vendor-console/ai-agents/import
Content-Type: application/json

{
  "agent_json": { ... },
  "data_sources": {
    "buscar_producto_farmacia": {
      "api_url": "https://api.example.com",
      "api_token": "your-token"
    }
  }
}
```

## Exportación

```http
GET /vendor-console/ai-agents/{id}/export
```

Descarga el JSON del agente para compartir o respaldar.

## Versionado

### Listar versiones

```http
GET /vendor-console/ai-agents/{id}/versions
```

### Restaurar versión

```http
POST /vendor-console/ai-agents/{id}/restore/{version}
```

## Templates del Sistema

El sistema incluye templates predefinidos que se pueden importar:

- `pharmacy.json`: Agente para farmacias
- `clinic.json`: Agente para clínicas
- `restaurant.json`: Agente para restaurantes
- `retail.json`: Agente para tiendas
- `services.json`: Agente para servicios

Los templates se encuentran en: `storage/app/agents/system/templates/`

## Seguridad

- Las credenciales sensibles (tokens, passwords) se marcan como `{{USER_PROVIDED}}` al exportar
- Cada vendor tiene su propio directorio de agentes en `storage/app/agents/{vendor_id}/`
- Los JSONs de versiones se almacenan en `storage/app/agents/{vendor_id}/versions/`
