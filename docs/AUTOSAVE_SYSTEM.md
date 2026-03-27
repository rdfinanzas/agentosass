# Sistema de Autosave - Agentes IA

## Resumen

El sistema de autosave permite guardar el progreso de configuración de agentes IA en el servidor, evitando la pérdida de datos si el usuario cierra el navegador o se va de la página.

## Arquitectura

### Storage

Los drafts se guardan en la **tabla `vendor_settings`** de la base de datos:

```sql
-- Estructura del registro de draft
vendors__id: ID del vendor
name: 'ai_agent_draft'
value: JSON con el estado del formulario
updated_at: Timestamp de última actualización
```

### API Endpoints

```php
// routes/web.php - Rutas del sistema
Route::post('/draft/save', [AiAgentController::class, 'saveDraft'])
    ->name('vendor.ai-agents.draft.save');

Route::get('/draft', [AiAgentController::class, 'getDraft'])
    ->name('vendor.ai-agents.draft.get');

Route::delete('/draft', [AiAgentController::class, 'deleteDraft'])
    ->name('vendor.ai-agents.draft.delete');
```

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
      "url": "https://docs.google.com/...",
      "sheet": "Hoja1",
      "column": "A",
      "credentials": "{...}",
      "shared": true,
      "dataSource": "gs",
      "userDescription": "Consulta stock de medicamentos..."
    },
    "obra_social": {
      "url": "",
      "sheet": "",
      "column": "C",
      "credentials": "",
      "shared": false,
      "dataSource": "api",
      "userDescription": "Solo si menciona obra social"
    }
  }
}
```

## Flujo de Usuario

### 1. Crear Nuevo Agente

```
Usuario entra a /ai-agent-setup
                ↓
                Selecciona tipo de bot (tarjeta de industria)
                ↓
                Redirección a /ai-agent/config?industry=pharmacy
                ↓
                Completa Paso 1 (nombre, descripción)
                ↓
                Hace clic en "Continuar a Herramientas"
                ↓
                saveDraft() POST /ai-agents/draft/save
                ↓
                Carga Paso 2 (herramientas)
                ↓
                Completa campos de herramientas
                ↓
                Cada campo guarda al hacer blur (autosave)
                ↓
                Hace clic en "Guardar y Activar"
                ↓
                POST /ai-agents (crear agente)
                ↓
                DELETE /ai-agents/draft (borra draft)
                ↓
                Redirección a /ai-agent-setup
```

### 2. Continuar Draft (Reingreso)

```
Usuario entra a /ai-agent-setup
                ↓
                checkForDraft() detecta draft pendiente
                ↓
                Muestra alerta: "Tienes una configuración sin guardar"
                ↓
                Usuario hace clic en "Continuar"
                ↓
                continueDraft() redirige a:
                /ai-agent/config?restoreDraft=true
                (o /ai-agent/config/{id}?restoreDraft=true si existe agentId)
                ↓
                Sistema carga automáticamente el draft:
                - restoreDraft() desde JSON
                - Usuario NO ve confirmación (ya eligió continuar)
                ↓
                Usuario continúa donde dejó
```

### 3. Editar Agente Existente

```
Usuario hace clic en "Editar" en /ai-agent-setup
                ↓
                Redirección a /ai-agent/config/{id}
                ↓
                GET /ai-agents/{id} carga datos del agente
                ↓
                Sistema completa formulario con datos existentes
                ↓
                Usuario modifica lo que necesite
                ↓
                Hace clic en "Guardar y Activar"
                ↓
                PUT /ai-agents/{id} (actualiza agente)
```

## Eventos de Guardado

### Paso 1 (Nombre y Descripción)

**NO guarda al perder el foco** - Solo guarda cuando el usuario hace clic en "Continuar a Herramientas":

```javascript
// En ai-agent-config.blade.php
function goToStep(step) {
    saveDraft(function() {
        showStep(step);
    });
}
```

### Paso 2 (Herramientas)

Guarda **al hacer blur** (perder el foco) en estos campos:

| Campo | Evento |
|-------|--------|
| API URLs | `blur` |
| API Tokens | `blur` |
| Google Sheets URL | `blur` |
| Google Sheets Credenciales | `blur` |
| Google Sheets Hoja | `blur` |
| Google Sheets Columna | `blur` |
| Email de servicio | `blur` |
| Excel File UID | `blur` |
| Excel Columna | `blur` |
| Descripción personalizada | `blur` |

Guarda **inmediatamente** en estos eventos:

| Campo | Evento |
|-------|--------|
| Checkbox "Compartido" | `change` |
| Toggle Data Source | `change` |
| Subida de archivos | `change` |

### Guardar y Activar

Al hacer clic en "Guardar y Activar":

1. Guarda el agente real en tabla `ai_agents`
2. Guarda las herramientas en `ai_agent_tools`
3. **Borra el draft** del servidor (`DELETE /draft`)

## Backend

### AiAgentController - Métodos del Draft

```php
class AiAgentController extends Controller
{
    /**
     * Guarda el draft en vendor_settings
     */
    public function saveDraft(Request $request): JsonResponse
    {
        $vendorId = getVendorId();
        $draftData = $request->input('draft');

        VendorSettings::updateOrCreate(
            [
                'vendors__id' => $vendorId,
                'name' => 'ai_agent_draft'
            ],
            [
                'value' => json_encode($draftData),
                'updated_at' => now()
            ]
        );

        return response()->json(['success' => true]);
    }

    /**
     * Obtiene el draft guardado
     */
    public function getDraft(): JsonResponse
    {
        $vendorId = getVendorId();

        $draftSetting = VendorSettings::where('vendors__id', $vendorId)
            ->where('name', 'ai_agent_draft')
            ->first();

        if (!$draftSetting) {
            return response()->json(['success' => true, 'data' => null]);
        }

        $draft = json_decode($draftSetting->value, true);

        // Verificar que no sea muy viejo (más de 7 días)
        $daysOld = (now()->timestamp - $draft['timestamp']) / 86400;
        if ($daysOld > 7) {
            $draftSetting->delete();
            return response()->json(['success' => true, 'data' => null]);
        }

        return response()->json(['success' => true, 'data' => $draft]);
    }

    /**
     * Borra el draft
     */
    public function deleteDraft(): JsonResponse
    {
        $vendorId = getVendorId();

        VendorSettings::where('vendors__id', $vendorId)
            ->where('name', 'ai_agent_draft')
            ->delete();

        return response()->json(['success' => true]);
    }
}
```

## Frontend

### Ubicación de Archivos

| Archivo | Propósito |
|---------|-----------|
| `vendors/settings/ai-agent-setup.blade.php` | Vista principal, lista de agentes |
| `vendors/settings/ai-agent-config.blade.php` | Formulario de configuración |

### Función continueDraft() - Redirección

**En `ai-agent-setup.blade.php`:**

```javascript
// Continuar draft - REDIRIGE a página de configuración
function continueDraft() {
    loadDraft(function(draft) {
        if (!draft) return;

        $('#draftAlert').remove();

        // Redirigir a la página de configuración con restoreDraft=true
        if (draft.agentId) {
            // Editar agente existente
            window.location.href = `/ai-agent/config/${draft.agentId}?restoreDraft=true`;
        } else {
            // Nuevo agente
            window.location.href = `/ai-agent/config?industry=${draft.agentIndustryType}&restoreDraft=true`;
        }
    });
}
```

**Nota:** Esta función reemplaza al modal antiguo. Ahora redirige a la página de configuración completa en lugar de abrir un modal.

### Funciones JavaScript Principales

```javascript
// Guardar draft al servidor
function saveDraft(callback) {
    var draft = {
        version: '1.0',
        timestamp: new Date().getTime(),
        step: currentStep,
        botType: selectedBotType,
        agentId: currentAgentId,
        agentName: $('#agentName').val(),
        businessInfo: $('#businessInfo').val(),
        agentIndustryType: $('#agentIndustryType').val(),
        toolsData: {}
    };

    // Recopilar datos de herramientas
    tools.forEach(function(tool) {
        draft.toolsData[tool.id] = {
            url: $('#gs_' + tool.id + '_url').val(),
            sheet: $('#gs_' + tool.id + '_sheet').val(),
            column: $('#gs_' + tool.id + '_column').val(),
            credentials: $('#gs_' + tool.id + '_credentials').val(),
            shared: $('#gs_' + tool.id + '_shared_check').is(':checked'),
            dataSource: toolConnections[tool.id]?.dataSource || 'api',
            userDescription: $('#user_description_' + tool.id).val()
        };
    });

    $.ajax({
        url: aiAgentRoutes.draftSave,
        method: 'POST',
        data: JSON.stringify({ draft: draft }),
        success: function() {
            if (callback) callback();
        }
    });
}

// Cargar draft del servidor
function loadDraft(callback) {
    $.ajax({
        url: aiAgentRoutes.draftGet,
        method: 'GET',
        success: function(response) {
            if (response.success && response.data) {
                callback(response.data);
            } else {
                callback(null);
            }
        }
    });
}

// Restaurar draft en el formulario
function restoreDraft(draft) {
    if (!draft) return false;

    // Paso 1
    $('#agentName').val(draft.agentName);
    $('#businessInfo').val(draft.businessInfo);

    // Cargar herramientas
    loadToolsForIndustry(draft.agentIndustryType, existingApis);

    // Restaurar datos de herramientas
    setTimeout(function() {
        Object.keys(draft.toolsData).forEach(function(toolId) {
            var data = draft.toolsData[toolId];

            $('#user_description_' + toolId).val(data.userDescription);
            $('#gs_' + toolId + '_url').val(data.url);
            $('#gs_' + toolId + '_credentials').val(data.credentials);
            // ... más campos
        });
    }, 300);

    // Ir al paso guardado
    goToStep(draft.step);
}
```

### Configuración de Listeners

```javascript
// Configurar listeners para herramientas
function setupToolAutosaveListeners() {
    // Blur events
    $('input[id$="_url"]').on('blur', saveDraft);
    $('textarea[id^="gs_"][id$="_credentials"]').on('blur', saveDraft);
    $('textarea[id^="user_description_"]').on('blur', saveDraft);

    // Change events (inmediato)
    $('input[id^="gs_"][id$="_shared_check"]').on('change', saveDraft);
    $('input[name^="datasource-"]').on('change', saveDraft);
}
```

## Ventajas vs localStorage

| Característica | localStorage | Servidor (Actual) |
|----------------|---------------|-------------------|
| Persistencia entre navegadores | ❌ No | ✅ Sí |
| Persistencia entre dispositivos | ❌ No | ✅ Sí |
| Se pierde al limpiar cache | ❌ Sí | ✅ No |
| Sincronización | ❌ No | ✅ Sí |
| Requiere DB | ❌ No | ✅ Sí |

## Debugging

### Ver el draft en la base de datos

```sql
SELECT
    vendors__id,
    value,
    updated_at
FROM vendor_settings
WHERE name = 'ai_agent_draft';
```

### Logs en consola

El sistema emite logs útiles para debugging:

```
[Autosave] Guardando draft - Paso: 2
[Autosave] Nombre: Farmacia San Martín
[Autosave] Bot Type: pharmacy
[Autosave] Herramientas a guardar: 3
[Autosave] ✅ Draft guardado en servidor

[Autosave] Modal abierto, restaurando datos...
[Autosave] Restaurando draft: {...}
[Autosave] userDescription restaurada para productos
```

## Consideraciones Importantes

1. **El draft se reemplaza completamente** - No es incremental, lee el estado actual del DOM
2. **Expira después de 7 días** - Los drafts viejos se eliminan automáticamente
3. **Solo un draft por vendor** - Cada vendor tiene un solo draft activo
4. **Se borra al guardar el agente** - El draft no persiste después de crear el agente real

## Cambios Recientes (Enero 2026)

### Eliminación del Modal
- **Antes:** La configuración se hacía en un modal (`configModal`)
- **Ahora:** La configuración es una página completa (`/ai-agent/config`)
- **Motivo:** Mejor UX para configuraciones complejas con múltiples herramientas

### Redirección automática con `restoreDraft`
- **Antes:** `continueDraft()` abría el modal con los datos del draft
- **Ahora:** `continueDraft()` redirige a `/ai-agent/config?restoreDraft=true`
- **Comportamiento:**
  - Si `restoreDraft=true`: Restaura automáticamente sin preguntar
  - Si `restoreDraft` no está: Muestra confirmación Swal.fire

### Tipos de Industria Dinámicos
- **Antes:** Array harcodeado en el controlador
- **Ahora:** Tabla `industry_types` en la base de datos
- **Ventaja:** Agregar nuevos tipos sin modificar código

### Eliminación de llamadas innecesarias
- **Eliminado:** `loadExcelFiles()` al cargar la página (petición innecesaria)
- **Ahora:** Los archivos Excel solo se cargan con el botón "Cargar Archivos"

## Documentación Relacionada

- `docs/AI_AGENT_FLOW.md` - Flujo completo de AI Agents
- `docs/google-sheets-integration.md` - Integración con Google Sheets
- `docs/EXCEL_LOCAL_INTEGRATION.md` - Integración con Excel local
