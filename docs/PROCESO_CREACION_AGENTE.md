# Proceso de Creación y Restauración de Agente AI

## 📚 Resumen del Flujo

```mermaid
flowchart TB
    subgraph CREACION["Creación Nueva"]
        A[Usuario inicia creación] --> B[Completar Paso 1<br/>Datos básicos]
        B --> C[Completar Paso 2<br/>Herramientas]
        C --> D[Completar Paso 3<br/>Flujo conversación]
        D --> E[Generar Agente<br/>Paso 4]
        E --> F[Guardar en BD<br/>ai_agents + ai_agent_tools]
        F --> G[Eliminar Draft]
    end

    subgraph RESTAURACION["Restauración desde Draft"]
        H[Usuario vuelve al sistema] --> I{¿Existe draft?}
        I -->|Sí| J[Mostrar modal<br/>¿Continuar?]
        I -->|No| K[Iniciar creación nueva]
        J -->|Sí, continuar| L[Restaurar draft]
        J -->|No, empezar de nuevo| M[Eliminar draft]
        L --> N{Cargar herramientas}
        N -->|Draft tiene customTools| O[Usar herramientas del draft]
        N -->|Draft NO tiene customTools| P[Buscar en BD si es edición]
        M --> K
    end

    G --> H
    O --> D
    P --> D
```

---

## 📁 Estructura de Datos

### Draft (guardado temporalmente)
```json
{
  "step": 3,
  "agentName": "Mi Agente",
  "agentIndustryType": "distribuidora",
  "customTools": [
    {
      "id": "temp_123",           // ID temporal (frontend)
      "name": "consultar_stock",
      "display_name": "Consultar Stock",
      "tool_type": "google_sheets",
      // ... más campos
    }
  ],
  "generatedFlow": {
    "prompt_mejorado": "...",
    "sugerencias": [...],
    // NOTA: "bot_flow" se elimina antes de guardar
  }
}
```

### Agente (guardado en BD)
**Tabla `ai_agents`:**
```json
{
  "id": 25,
  "name": "Mi Agente",
  "industry_type": "distribuidora",
  "enabled_tools": ["consultar_stock", "consultar_precio"]
}
```

**Tabla `ai_agent_tools`:**
```json
{
  "id": 100,
  "ai_agents__id": 25,           // ← Relación con el agente
  "name": "consultar_stock",
  "tool_type": "google_sheets",
  // ... configuración completa
}
```

---

## 🔍 Diagrama de Secuencia - Creación Nueva

```mermaid
sequenceDiagram
    actor U as Usuario
    participant F as Frontend
    participant D as Draft (BD)
    participant B as Backend
    participant BD as Base de Datos

    Note over U,BD: PASO 1: Datos Básicos
    U->>F: Completa nombre, industria, rol
    F->>F: scheduleAutoSave()
    F->>B: POST /draft/save
    B->>D: Guardar datos paso 1
    B-->>F: ✓ Draft guardado

    Note over U,BD: PASO 2: Herramientas
    U->>F: Agrega herramienta personalizada
    F->>F: customTools.push(tool)
    F->>F: addToolCard(tool)
    F->>F: scheduleAutoSave()
    F->>B: POST /draft/save
    Note right of F: customTools se guarda en draft
    B->>D: Guardar customTools
    B-->>F: ✓ Draft guardado

    Note over U,BD: PASO 3: Flujo de Conversación
    U->>F: Describe flujo y genera
    F->>B: POST /generate-flow
    B-->>F: Return: prompt_mejorado, sugerencias
    F->>F: generatedFlow = response.data
    F->>F: scheduleAutoSave()
    F->>B: POST /draft/save
    B->>D: Guardar generatedFlow
    B-->>F: ✓ Draft guardado

    Note over U,BD: PASO 4: Generar Agente
    U->>F: Click "Generar Agente"
    F->>F: generateAgent()
    F->>F: saveAgentData()
    Note right of F: 🔧 custom_tools: customTools
    F->>B: POST /ai-agents (store)
    
    B->>BD: INSERT ai_agents
    B->>B: createCustomToolsFromDraft()
    Note right of B: 📋 Log: Creando X herramientas
    
    loop Por cada herramienta
        B->>BD: INSERT ai_agent_tools
    end
    
    B->>BD: UPDATE ai_agents.enabled_tools
    B->>D: DELETE draft
    B-->>F: ✓ Agente creado (id, uid)
    F-->>U: Redirige a Paso 5 (Probar)
```

---

## 🔍 Diagrama de Secuencia - Restauración

```mermaid
sequenceDiagram
    actor U as Usuario
    participant F as Frontend
    participant D as Draft (BD)
    participant B as Backend
    participant BD as Base de Datos

    U->>F: Entra a crear agente
    F->>B: GET /draft/get
    B->>D: Buscar draft activo
    D-->>B: Draft encontrado
    B-->>F: Return draft data

    alt Usuario dice "Sí, continuar"
        F->>F: restoreDraftFromData(draft)
        Note right of F: Restaura: nombre, industria,<br/>customTools, generatedFlow
        
        alt draft.customTools está vacío Y hay agentId
            F->>B: GET /{agentId}/tools
            B->>BD: SELECT * FROM ai_agent_tools
            BD-->>B: Herramientas del agente
            B-->>F: Return tools
            F->>F: customTools = tools from BD
            Note right of F: ✅ Herramientas cargadas de BD
        end
        
        F-->>U: Muestra paso donde se quedó
        
    else Usuario dice "No, empezar de nuevo"
        F->>B: DELETE /draft/delete
        B->>D: Eliminar draft
        F->>F: Limpiar formulario
        F-->>U: Inicia creación desde cero
    end
```

---

## 📊 Diagrama de Flujo - Restauración Detallada

```mermaid
flowchart TD
    A[Usuario entra a<br/>ai-agent/config] --> B{¿Hay draft en BD?}
    B -->|No| Z[Iniciar creación nueva]
    B -->|Sí| C[Mostrar modal<br/>¿Continuar progreso?]
    
    C -->|NO| D[Eliminar draft de BD]
    D --> Z
    
    C -->|SÍ| E[Restaurar datos del draft]
    E --> F[Restaurar: nombre, industria,<br/>rol, datos del negocio]
    F --> G[Restaurar: tools nativas<br/>appointments, products, etc.]
    G --> H[Restaurar: generatedFlow<br/>prompt_mejorado, sugerencias]
    
    H --> I{¿draft.customTools<br/>tiene elementos?}
    
    I -->|SÍ| J[customTools = draft.customTools]
    J --> K[Renderizar tarjetas de herramientas]
    
    I -->|NO| L{¿Hay agentId?<br/>¿Estamos editando?}
    
    L -->|NO| M[customTools = []<br/>Empezar herramientas de cero]
    
    L -->|SÍ| N[AJAX: GET /agent/{id}/tools]
    N --> O{Respuesta tiene<br/>herramientas?}
    
    O -->|Sí| P[Por cada herramienta:<br/>customTools.push tool]
    P --> K
    
    O -->|No| M
    
    K --> Q[Ir al paso guardado en draft]
    M --> Q
    
    Q --> R[Usuario continúa<br/>desde donde se quedó]
    Z --> S[Formulario vacío]
```

---

## 📋 Decisiones Importantes del Sistema

### ✅ Cuándo se guardan las herramientas en BD

Las herramientas se crean **solo al generar el agente** (Paso 4), NO antes.

| Momento | Acción | Destino |
|---------|--------|---------|
| Paso 2: Crear herramienta | `customTools.push(tool)` | Memoria frontend |
| Autosave (cada 2s) | Guardar draft | Tabla `ai_agent_drafts` |
| Paso 4: Generar agente | `createCustomToolsFromDraft()` | Tabla `ai_agent_tools` |

### 🔄 Flujo de Datos - Herramientas

```
Paso 2 (Frontend)
    ↓ customTools.push()
Paso 3 (Frontend) 
    ↓ scheduleAutoSave() 
Draft (BD temporal)
    ↓ POST /draft/save
Paso 4 (Backend)
    ↓ createCustomToolsFromDraft()
Agente Real (BD permanente)
    ↓ INSERT ai_agent_tools
```

### ⚠️ Casos Edge Manejados

```mermaid
flowchart LR
    subgraph CASOS["Casos Especiales"]
        A[Usuario abandona<br/>en Paso 2] --> B[Draft guardado<br/>con customTools]
        C[Usuario vuelve<br/>días después] --> D[Modal: ¿Continuar?]
        E[Usuario edita agente<br/>ya existente] --> F{Cargar herramientas}
        F -->|Desde BD| G[GET /agent/tools]
    end
```

| Caso | Solución |
|------|----------|
| Draft tiene `customTools: []` | Cargar desde BD si es edición |
| Herramienta ya existe en BD | Saltar (no duplicar) |
| Error creando herramienta | Log error, continuar con las demás |
| Draft muy viejo (>7 días) | Eliminar automáticamente |

---

## 📝 Logs del Sistema (para debugging)

### Frontend (Consola del navegador)
```
🔄 [DRAFT] Iniciando guardado de draft...
📊 [DRAFT] Estado actual de customTools: [...]
📤 [DRAFT] Enviando datos al servidor: {customToolsCount: 2, ...}
✅ [DRAFT] Draft guardado exitosamente

🔄 [AGENT] Iniciando guardado final del agente...
📤 [AGENT] Enviando datos al servidor: {customToolsCount: 2, ...}
✅ [AGENT] Agente guardado exitosamente. ID: 25
```

### Backend (storage/logs/laravel.log)
```
[AGENT STORE] Verificando custom_tools... {"has_custom_tools":true,"custom_tools_count":2}
[AGENT STORE] Creando herramientas personalizadas... {"count":2}

[CREATE TOOLS] Iniciando creación de herramientas desde draft
[CREATE TOOLS] Procesando herramienta #0 {"tool_name":"consultar_stock"}
[CREATE TOOLS] ✅ Herramienta creada exitosamente {"tool_id":100}
[CREATE TOOLS] Procesando herramienta #1 {"tool_name":"consultar_precio"}
[CREATE TOOLS] ✅ Herramienta creada exitosamente {"tool_id":101}

[CREATE TOOLS] 📋 Resumen final
{
  "total_recibidas": 2,
  "creadas": 2,
  "saltadas": 0,
  "errores": 0
}
```

---

## 🎯 Punto Clave: Draft vs Agente Real

```mermaid
flowchart LR
    subgraph DRAFT["DRAFT (Temporal)"]
        DT[Tabla: ai_agent_drafts]
        DC[custom_tools: JSON]
        DF[generated_flow: JSON]
        DM[No tiene ID real de herramientas]
    end

    subgraph AGENTE["AGENTE REAL (Permanente)"]
        AT[Tabla: ai_agents]
        ATOOLS[Tabla: ai_agent_tools]
        AI[ID autoincremental]
        AREL[Relación: ai_agents__id]
    end

    DRAFT -->|¿Generar Agente?| AGENTE
```

| Aspecto | Draft | Agente Real |
|---------|-------|-------------|
| **Persistencia** | Temporal (hasta 7 días) | Permanente |
| **ID de herramientas** | Temporales (frontend) | Reales (BD) |
| **Relaciones** | No tiene | `ai_agents__id` en tools |
| **Recuperación** | Solo el creador | Todos los usuarios del vendor |
| **Estado** | `completed_at = null` | Activo/Inactivo |

---

## 🧩 ¿Por qué este diseño?

1. **Draft permite abandono seguro**: El usuario puede cerrar el navegador y volver después
2. **Herramientas solo al final**: Evita crear registros huérfanos en BD si el usuario abandona
3. **Separación clara**: Draft = trabajo en progreso, Agente = configuración real
4. **Restauración inteligente**: Si el draft no tiene herramientas, busca en BD (caso edición)