# Flujo de AI Agents - Configuración y Gestión

## Resumen Ejecutivo

El sistema de AI Agents permite a los vendors configurar asistentes de IA especializados por industria (farmacia, clínica, retail, etc.) con herramientas integradas para consultar datos en tiempo real.

## Arquitectura General

```
┌─────────────────────────────────────────────────────────────────┐
│                         VENDOR CONSOLE                           │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  ┌──────────────────┐         ┌──────────────────────────┐      │
│  │  /ai-agent-setup │  ────>  │  /ai-agent/config/{id?}  │      │
│  │                  │         │                          │      │
│  │  Vista principal  │         │  Configuración completa  │      │
│  │  - Lista bots    │         │  - Datos del negocio    │      │
│  │  - Crear nuevo   │         │  - Herramientas         │      │
│  │  - Editar        │         │  - Guardar y activar     │      │
│  └──────────────────┘         └──────────────────────────┘      │
│                                                                   │
└─────────────────────────────────────────────────────────────────┘
```

## Componentes Principales

### 1. Modelos de Base de Datos

#### `industry_types`
Tipos de industria disponibles (dinámico desde BD):

```sql
CREATE TABLE industry_types (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(50) UNIQUE,
    name_key VARCHAR(50) UNIQUE,        -- 'pharmacy', 'clinic', etc.
    display_name VARCHAR(255),           -- Nombre traducible
    icon VARCHAR(50),                    -- Emoji o icono
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP
);
```

**Datos iniciales:**
| name_key | display_name | icon |
|----------|-------------|------|
| pharmacy | Farmacia | 💊 |
| clinic | Clínica/Médico | 🏥 |
| retail | Retail/Tienda | 🏪 |
| restaurant | Restaurante | 🍽️ |
| logistics | Logística | 🚚 |
| services | Servicios | 🔧 |
| custom | Personalizado | ⚙️ |

#### `ai_agents`
Agentes configurados por vendor:

```sql
CREATE TABLE ai_agents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendors__id INT UNSIGNED NOT NULL,
    uid VARCHAR(50) UNIQUE,
    name VARCHAR(255),
    industry_type VARCHAR(50),           -- Tipo de industria
    system_prompt TEXT,                  -- Prompt del sistema
    model VARCHAR(50),
    provider VARCHAR(50),
    temperature DECIMAL(3,2),
    max_tokens_per_request INT,
    external_api_url VARCHAR(255),
    is_active TINYINT(1) DEFAULT 0,      -- SOLO UNO ACTIVO A LA VEZ
    status VARCHAR(50),
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

**Restricción importante:** Solo UN agente puede estar activo (`is_active = 1`) por vendor a la vez.

#### `ai_agent_tools`
Herramientas configuradas por agente:

```sql
CREATE TABLE ai_agent_tools (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendors__id INT UNSIGNED NOT NULL,
    agents__id BIGINT UNSIGNED NOT NULL,
    uid VARCHAR(50) UNIQUE,
    tool_id VARCHAR(50),                 -- 'productos', 'turnos', etc.
    tool_type VARCHAR(50),
    operation_type ENUM('read', 'write', 'both'),
    is_enabled TINYINT(1) DEFAULT 1,
    enabled_tools JSON,
    tool_apis JSON,                      -- APIs configuradas
    tool_descriptions JSON,              -- Descripciones personalizadas
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

#### `vendor_settings` - Draft System
Guarda configuraciones temporales:

```sql
-- Registro de draft
vendors__id: ID del vendor
name: 'ai_agent_draft'
value: JSON con el estado del formulario
updated_at: Timestamp de última actualización
```

### 2. Controladores

#### `AiAgentController`
Ubicación: `app/Http/Controllers/Vendor/AiAgentController.php`

| Método | Ruta | Propósito |
|--------|------|-----------|
| `index()` | `GET /ai-agent-setup` | Vista principal de agentes |
| `edit($id?)` | `GET /ai-agent/config/{id?}` | Formulario de configuración |
| `getAgents()` | `GET /ai-agents` | API: Listar agentes |
| `getAgent($id)` | `GET /ai-agents/{id}` | API: Obtener un agente |
| `store()` | `POST /ai-agents` | API: Crear agente |
| `update($id)` | `PUT /ai-agents/{id}` | API: Actualizar agente |
| `destroy($id)` | `DELETE /ai-agents/{id}` | API: Eliminar agente |
| `toggleActive($id)` | `POST /ai-agents/{id}/toggle` | API: Activar/desactivar |
| `saveDraft()` | `POST /ai-agents/draft/save` | API: Guardar draft |
| `getDraft()` | `GET /ai-agents/draft` | API: Obtener draft |
| `deleteDraft()` | `DELETE /ai-agents/draft` | API: Borrar draft |
| `getIndustryTypes()` | `GET /ai-agents/industry-types` | API: Listar industrias |
| `getIndustryTools($type)` | `GET /ai-agents/tools/{type}` | API: Herramientas por industria |

### 3. Vistas

#### `vendors/settings/ai-agent-setup.blade.php`
**Ubicación:** `resources/views/vendors/settings/ai-agent-setup.blade.php`

**Propósito:** Vista principal de gestión de agentes

**Contenido:**
- Lista de agentes existentes
- Tarjetas para crear nuevo agente por tipo de industria
- Alerta de draft pendiente con botón "Continuar"

**Variables desde controller:**
```php
$vendorId, $activeAgent, $isEnabled, $aiAgentsEnabled, $agents
```

#### `vendors/settings/ai-agent-config.blade.php`
**Ubicación:** `resources/views/vendors/settings/ai-agent-config.blade.php`

**Propósito:** Formulario completo de configuración

**Contenido:**
- Paso 1: Datos del negocio (nombre, descripción)
- Paso 2: Configuración de herramientas
- Botón "Guardar y Activar"

**Variables desde controller:**
```php
$agent, $industryType, $industryTypes, $restoreDraft
```

## Flujo de Usuario Completo

### Escenario 1: Crear Nuevo Agente

```
1. Usuario entra a /ai-agent-setup
   └─> Ve lista de agentes + tarjetas de industria

2. Usuario hace clic en tarjeta "Farmacia" 💊
   └─> Redirección a /ai-agent/config?industry=pharmacy

3. Usuario completa Paso 1:
   ├─> Nombre: "Farmacia San Martín"
   ├─> Descripción: "Somos una farmacia..."
   └─> Hace clic en "Continuar a Herramientas"
       └─> saveDraft() POST /ai-agents/draft/save

4. Usuario completa Paso 2:
   ├─> Selecciona data source para cada herramienta
   ├─> Configura URLs/tokens/Google Sheets/Excel
   └─> Cada campo guarda al hacer blur
       └─> saveDraft() POST /ai-agents/draft/save

5. Usuario hace clic en "Guardar y Activar"
   ├─> POST /ai-agents (crear agente)
   ├─> Desactiva agente anterior (si existe)
   ├─> Activa nuevo agente
   └─> DELETE /ai-agents/draft (borra draft)
       └─> Redirección a /ai-agent-setup
```

### Escenario 2: Continuar Draft

```
1. Usuario entra a /ai-agent-setup
   └─> Muestra alerta: "Tienes una configuración sin guardar"

2. Usuario hace clic en "Continuar"
   └─> Redirección a /ai-agent/config?restoreDraft=true

3. Sistema carga automáticamente el draft:
   ├─> GET /ai-agents/draft
   ├─> restoreDraft() desde JSON
   └─> Usuario continua donde dejó
```

### Escenario 3: Editar Agente Existente

```
1. Usuario hace clic en "Editar" agente activo
   └─> Redirección a /ai-agent/config/{id}

2. Sistema carga datos del agente:
   ├─> GET /ai-agents/{id}
   ├─> Completa formulario con datos existentes
   └─> Usuario modifica lo que necesite

3. Usuario hace clic en "Guardar y Activar"
   ├─> PUT /ai-agents/{id}
   └─> Actualiza agente (mantiene is_active=1)
```

### Escenario 4: Activar Otro Agente

```
1. Usuario intenta activar agente inactivo
   └─> POST /ai-agents/{id}/toggle

2. Sistema detecta que ya hay uno activo
   └─> Advertencia: "¿Estás seguro? El bot actual será desactivado"

3. Usuario confirma
   ├─> Desactiva agente anterior
   └─> Activa nuevo agente
```

## Sistema de Draft (Autosave)

### ¿Cuándo se guarda?

| Paso | Evento | ¿Guarda? |
|------|--------|----------|
| 1 | Campo pierde foco | ❌ No |
| 1 | Clic en "Continuar" | ✅ Sí |
| 2 | Campo de herramienta pierde foco | ✅ Sí |
| 2 | Toggle data source | ✅ Sí |
| 2 | Subida de archivo | ✅ Sí |

### Formato JSON del Draft

```json
{
  "version": "1.0",
  "timestamp": 1737278456789,
  "step": 2,
  "botType": "pharmacy",
  "agentId": null,
  "agentName": "Farmacia San Martín",
  "businessInfo": "Somos una farmacia con...",
  "agentIndustryType": "pharmacy",
  "toolsData": {
    "productos": {
      "url": "https://sheets.google.com/...",
      "sheet": "Hoja1",
      "column": "A",
      "credentials": "{...}",
      "shared": true,
      "dataSource": "gs",
      "userDescription": "Consulta stock de medicamentos..."
    },
    "obra_social": {
      "dataSource": "api",
      "userDescription": "Solo si menciona obra social"
    }
  }
}
```

### Lifecyle del Draft

```
Creación          →  Usuario escribe     →  Usuario guarda
│                 │                     │
└─> saveDraft()  ──> saveDraft() (blur) ──> saveDraft()
│                 │                     │
└─> POST /draft  ──> POST /draft       ──> POST /draft
                                       │
                                       └─> POST /ai-agents
                                          └─> DELETE /draft ✅
```

## Configuración de Herramientas

### Estructura de Herramientas

Las herramientas se definen en JavaScript (`industryToolsConfig`):

```javascript
var industryToolsConfig = {
    pharmacy: [
        {
            id: 'productos',
            name: 'Consulta de Productos',
            description: 'Permite consultar stock, precios...',
            operation_type: 'read',          // read | write | both
            icon: '📦',
            supported_data_sources: [
                'external_api',
                'google_sheets',
                'excel_local'
            ],
            fields: [
                {
                    name: 'api_productos',
                    label: 'API de Productos (URL)',
                    placeholder: 'https://api.tusistema.com/productos',
                    type: 'url'
                }
            ]
        },
        // ... más herramientas
    ]
};
```

### Fuentes de Datos

#### 1. API Externa
```javascript
{
    url: "https://api.tusistema.com/productos",
    token: "Bearer xxx..."
}
```

#### 2. Google Sheets
```javascript
{
    spreadsheetId: "1AbCdEfGhIjKlMnOpQrStUvWxYz",
    sheetName: "Hoja 1",
    searchColumn: "A",
    credentials: "{...}",
    serviceAccountEmail: "xxx@xxx.iam.gserviceaccount.com",
    isShared: true
}
```

#### 3. Excel Local
```javascript
{
    fileUid: "excel_file_uid_from_db",
    searchColumn: "A"
}
```

## Gestión de Tipos de Industria

### Antes (Hardcodeado)
```php
$industryTypes = [
    'pharmacy' => __tr('Farmacia'),
    'clinic' => __tr('Clínica/Médico'),
    // ... hay que modificar código para agregar
];
```

### Ahora (Desde BD)
```php
$industryTypes = IndustryType::getAsOptions();
// Devuelve: ['pharmacy' => 'Farmacia', 'clinic' => 'Clínica/Médico', ...]
```

### Agregar Nuevo Tipo

**Opción 1: SQL directo**
```sql
INSERT INTO industry_types (uid, name_key, display_name, icon, sort_order, is_active, created_at, updated_at)
VALUES (uniqid('ind_'), 'hotel', 'Hotel', '🏨', 8, 1, NOW(), NOW());
```

**Opción 2: Tinker**
```bash
php artisan tinker
>>> DB::table('industry_types')->insert([
...     'uid' => uniqid('ind_'),
...     'name_key' => 'hotel',
...     'display_name' => 'Hotel',
...     'icon' => '🏨',
...     'sort_order' => 8,
...     'is_active' => 1,
...     'created_at' => now(),
...     'updated_at' => now()
... ]);
```

**Opción 3: Seeder**
```php
// database/seeders/IndustryTypeSeeder.php
DB::table('industry_types')->insert([
    // ... nuevo tipo
]);
```

```bash
php artisan db:seed --class=IndustryTypeSeeder
```

## Rutas API

```
GET    /ai-agent-setup              → vendor.ai-agent.setup
GET    /ai-agent/config/{id?}       → vendor.ai-agent.config

GET    /ai-agents                   → vendor.ai-agents.list
GET    /ai-agents/{id}              → vendor.ai-agents.show
POST   /ai-agents                   → vendor.ai-agents.store
PUT    /ai-agents/{id}              → vendor.ai-agents.update
DELETE /ai-agents/{id}              → vendor.ai-agents.destroy
POST   /ai-agents/{id}/toggle       → vendor.ai-agents.toggle

GET    /ai-agents/industry-types    → vendor.ai-agents.industry-types
GET    /ai-agents/tools/{type}      → vendor.ai-agents.tools
POST   /ai-agents/test-connection   → vendor.ai-agents.test-connection
POST   /ai-agents/detect-sheets     → vendor.ai-agents.detect-sheets
POST   /ai-agents/test-gs-access    → vendor.ai-agents.test-gs-access

POST   /ai-agents/draft/save        → vendor.ai-agents.draft.save
GET    /ai-agents/draft             → vendor.ai-agents.draft.get
DELETE /ai-agents/draft             → vendor.ai-agents.draft.delete
```

## Consideraciones Importantes

### 1. Solo Un Agente Activo
Por diseño, solo **UN** agente puede estar activo por vendor. Esto evita conflictos en el procesamiento de mensajes.

### 2. Draft Expira
Los drafts más viejos de 7 días se eliminan automáticamente al consultarlos.

### 3. Autosave No Es Inmediato
- Paso 1: Solo guarda al cambiar de paso
- Paso 2: Guarda al perder foco en campos de herramientas

### 4. Tipos de Industria Dinámicos
Ya no están harcodeados. Se gestionan desde la tabla `industry_types`.

## Debugging

### Ver drafts en BD
```sql
SELECT vendors__id, value, updated_at
FROM vendor_settings
WHERE name = 'ai_agent_draft';
```

### Ver agentes activos
```sql
SELECT id, name, industry_type, is_active
FROM ai_agents
WHERE vendors__id = X AND is_active = 1;
```

### Logs útiles
```javascript
console.log('[Autosave] Guardando draft...');
console.log('[Restore] Restaurando draft automáticamente...');
```

## Próximos Pasos

1. **Panel de administración** para gestionar tipos de industria sin SQL
2. **Migración de herramientas a BD** (actualmente en JS)
3. **Previsualización de respuestas** antes de activar
4. **Historial de cambios** por agente
5. **Tests automáticos** para validar configuraciones

## Archivos Relacionados

- `docs/AUTOSAVE_SYSTEM.md` - Detalles del sistema de autosave
- `docs/google-sheets-integration.md` - Integración con Google Sheets
- `docs/EXCEL_LOCAL_INTEGRATION.md` - Integración con Excel local
