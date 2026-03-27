# PLAN MAESTRO V2.1 - Implementación WhatsJet SaaS

## ⚠️ CRÍTICO: Arquitectura de Herramientas IA

**Leer primero:** `docs/ARQUITECTURA_HERRAMIENTAS_ANALISIS.md`

Problema identificado: Las herramientas actuales están diseñadas solo para **lectura**, pero algunas descripciones indican **escritura** (agendar, cancelar, reservar).

**Solución:** Implementar `operation_type` (read/write/both) con validación de fuentes de datos compatibles.

---

## Estado Actual del Proyecto: 90% Completo + Redefinición Arquitectura

### Lo que YA existe:
- ✅ Sistema WhatsApp completo (webhooks, chat, messages, templates)
- ✅ Sistema de Agentes IA avanzado (AiAgent, AiAgentTool, function calling)
- ✅ Base de datos estructurada (Laravel 12)
- ✅ Multi-tenant con vendors
- ✅ Prism, OpenAI, DeepSeek, Anthropic integration
- ✅ Google Sheets Integration (solo lectura actualmente)
- ✅ Sistema de autosave para configuración de agentes (persistente en servidor)

### Lo que FALTA implementar:

| # | Componente | Prioridad | Tiempo Estimado | Dependencias |
|---|------------|-----------|-----------------|--------------|
| 0 | **Arquitectura de Herramientas (operation_type)** | 🔴 CRÍTICA | 2 días | Ninguna |
| 1 | **Excel Local Integration** | Alta | 2-3 días | #0 |
| 2 | **Google Sheets con Escritura** | Alta | 1-2 días | #0 |
| 3 | **Tool Custom Descriptions** | Alta | 1 día | #0 |
| 4 | **Herramientas Personalizadas** | Media | 2 días | #0 |
| 5 | **Meta API Integration** (Instagram + Messenger) | Media | 3-4 días | Ninguna |
| 6 | **Chat Unificado + Contactos** | Media | 4-5 días | Meta API |
| 7 | **Importación/Exportación de Agentes** | Baja | 2-3 días | Ninguna |
| 8 | **Sistema de Canales** (ai_agent_channels) | Baja | 1-2 días | Ninguna |

**TOTAL ESTIMADO:** 18-24 días de desarrollo

---

## NUEVAS CARACTERÍSTICAS DETALLADAS

### 1. Excel Local Integration (NUEVA - PRIORIDAD ALTA)

**Descripción:**
Permite a los vendors subir archivos Excel (`.xlsx`) locales como fuente de datos para las herramientas de sus Agentes IA. A diferencia de Google Sheets, esta opción **no requiere configuración de APIs externas ni credenciales**.

**Beneficios:**
- Sin configuración externa (no requiere Service Account de Google)
- Setup en minutos (subir y listo)
- Ideal para datos estáticos o actualización manual
- Procesamiento automático a JSON para búsquedas rápidas
- Almacenamiento local eficiente

**Arquitectura:**
```
Excel Upload → ExcelProcessorService → JSON Storage → IndustryToolService → AI Agent
```

**Especificaciones:**
- Archivos: `.xlsx` (Excel moderno)
- Máximo tamaño: 10 MB por archivo
- Filas máximas: 10,000 filas
- Columnas máximas: 50 columnas
- Almacenamiento: `storage/app/vendor_data/{vendor_id}/excel/`

**Flujo de Usuario:**
1. Usuario selecciona "Excel Local" como fuente de datos
2. Sube archivo `.xlsx`
3. Sistema muestra vista previa (headers, filas, columnas)
4. Usuario confirma y selecciona columna de búsqueda
5. Datos quedan listos para consultas del IA

**Documentación técnica:** `docs/EXCEL_LOCAL_INTEGRATION.md`

---

### 2. Tool Custom Descriptions (NUEVA - PRIORIDAD ALTA)

**Descripción:**
Cada herramienta puede tener una **descripción personalizada** proporcionada por el usuario que sirve como contexto específico para el IA. Esto permite reglas de negocio personalizadas sin necesidad de programación.

**Ejemplos de Uso:**

```
Herramienta: "Consultar Obra Social"

Descripción personalizada del usuario:
"SOLO usar esta herramienta si el cliente menciona 'obra social',
'cobertura' o 'mutual'. Verificar campo 'cobertura_obra_social' = 'SI'.
Mostrar precio con cobertura como precio principal."

Resultado: El IA entiende EXACTAMENTE cuándo y cómo usar la herramienta.
```

**Casos de Uso:**

| Caso | Descripción Personalizada | Comportamiento del IA |
|------|---------------------------|----------------------|
| Restricción por edad | "SOLO para clientes mayores de 18 años. Verificar campo 'edad' primero." | Aplica herramienta solo si edad >= 18 |
| Búsqueda con filtros | "Si menciona 'genérico', priorizar esos resultados. Si pregunta por stock, verificar stock > 0." | Filtra y prioriza según contexto |
| Obra social | "Solo si el cliente menciona 'obra social'. Filtrar por campo cobertura = 'SI'." | Aplica solo en contexto específico |

**Especificaciones:**
- Longitud máxima: 2000 caracteres
- Campo opcional en tabla `ai_agent_tools`
- Se integra con el system prompt del agente
- Persiste en exportaciones JSON

**Documentación técnica:** Sección en `docs/EXCEL_LOCAL_INTEGRATION.md`

---

### 3. Comparación de Fuentes de Datos (Actualizado)

| Fuente | Configuración | Actualización | Ideal Para |
|--------|---------------|---------------|------------|
| **API Externa** | Media (requiere desarrollo) | Tiempo real | Sistemas existentes integrados |
| **Google Sheets** | Compleja (Service Account) | Tiempo real | Datos cambiantes, colaboración |
| **Excel Local** | Simple (subir archivo) | Manual (re-subir) | Datos estáticos, setup rápido |

---

## 🔴 CRÍTICO: Arquitectura de Herramientas (Lectura vs Escritura)

### El Problema

Las herramientas actuales tienen una **inconsistencia crítica**:

| Herramienta | Descripción | Configuración Actual | Problema |
|-------------|-------------|---------------------|----------|
| `turnos` (clinic) | "Permite **agendar, cancelar** y consultar turnos" | Solo API (lectura) | ❌ No puede agendar/cancelar |
| `reservas` (restaurant) | "Permite **hacer** y consultar reservas" | Solo API (lectura) | ❌ No puede hacer reservas |
| `citas` (services) | "Permite **agendar** y consultar citas" | Solo API (lectura) | ❌ No puede agendar |

**El sistema promete escritura pero solo implementa lectura.**

### La Solución: `operation_type`

Agregar un campo `operation_type` que define qué tipo de operaciones puede realizar la herramienta:

```php
// En tabla ai_agent_tools
$table->enum('operation_type', ['read', 'write', 'both'])->default('read');
```

**Valores:**
- `read`: Solo lectura (consultar, buscar, verificar)
- `write`: Solo escritura (agendar, crear, actualizar, cancelar)
- `both`: Ambas operaciones

### Matriz de Compatibilidad

| Fuente de Datos | Lectura | Escritura | Herramientas Compatibles |
|-----------------|---------|-----------|--------------------------|
| **Excel Local** | ✅ Sí | ❌ No | Consultas (productos, menú, catálogo) |
| **Google Sheets** | ✅ Sí | ✅ Sí | Todas (con permisos de editor) |
| **API Externa** | ✅ Sí | ✅ Sí | Todas (con endpoints POST/PUT) |
| **Base de Datos** | ✅ Sí | ✅ Sí | Todas |

**IMPORTANTE:** Excel Local **NO** puede usarse para herramientas de escritura.

### Herramientas del Sistema Redefinidas

| ID | Nombre | operation_type | Fuentes Compatibles |
|----|-------|----------------|---------------------|
| **pharmacy** ||||
| `productos` | Consulta de Productos | `read` | Excel, Sheets, API, BD |
| `obra_social` | Consulta de Obra Social | `read` | Excel, Sheets, API, BD |
| **clinic** ||||
| `turnos` | Gestión de Turnos | `both` | ❌ Excel, ✅ Sheets, ✅ API, ✅ BD |
| `turnos_consulta` | Consulta de Turnos | `read` | Excel, Sheets, API, BD |
| `especialistas` | Buscador de Especialistas | `read` | Excel, Sheets, API, BD |
| **restaurant** ||||
| `menu` | Carta de Menú | `read` | Excel, Sheets, API, BD |
| `reservas` | Gestión de Reservas | `both` | ❌ Excel, ✅ Sheets, ✅ API, ✅ BD |
| `reservas_consulta` | Consulta de Reservas | `read` | Excel, Sheets, API, BD |

### Herramientas Personalizadas

El usuario podrá crear sus propias herramientas:

```
Nombre: "Historial de Pacientes"
Tipo: Ambas (leer y escribir)
Fuente: Google Sheets
Campos: Fecha, Paciente, Motivo, Diagnóstico
Descripción personalizada: "Usar solo para pacientes retornos"
```

### Validación en UI

**Cuando selecciona Excel Local:**
```
⚠️ NOTA: Excel Local es SOLO para consultas (lectura).
   Para agendar/actualizar datos, usa Google Sheets o API.
```

**Cuando selecciona herramienta de escritura:**
```
ℹ️ Esta herramienta AGENDA datos.
   Fuentes compatibles:
   ✅ Google Sheets (con permisos de edición)
   ✅ API Externa (con endpoints POST/PUT)
   ✅ Base de Datos
   ❌ Excel Local (no disponible para escritura)
```

**Documentación completa:** `docs/ARQUITECTURA_HERRAMIENTAS_ANALISIS.md`

---

## FASES DE IMPLEMENTACIÓN (ACTUALIZADAS)

### 🔴 FASE 0: Arquitectura de Herramientas (CRÍTICA - BLOQUEANTE)
**Agente asignado:** Agent-Architecture
**Tiempo estimado:** 2 días
**Dependencias:** Ninguna
**PRIORIDAD:** ALTA - Bloquea todas las demás fases

**Por qué es crítica:**
- Las herramientas de escritura (turnos, reservas, citas) NO funcionan actualmente
- Excel Local NO puede usarse sin esta arquitectura
- Las validaciones de fuentes son necesarias

**Entregables:**
1. Migración: `add_operation_type_to_ai_agent_tools`
2. Migración: `add_user_description_to_ai_agent_tools`
3. Migración: `add_custom_fields_to_ai_agent_tools`
4. Actualización de modelo `AiAgentTool`
5. Validación en `IndustryToolService`: `validateDataSourceForTool()`
6. Actualización de `industryToolsConfig` en frontend
7. UI: Mensajes de advertencia por tipo de operación
8. Tests de validación

**Criterios de Éxito:**
- [ ] Campo `operation_type` agregado y validado
- [ ] Validación previene usar Excel para herramientas de escritura
- [ ] UI muestra mensajes claros sobre compatibilidad
- [ ] Tests pasan

---

### FASE 1: Excel Local Integration + Tool Descriptions
**Agente asignado:** Agent-Excel
**Tiempo estimado:** 3-4 días
**Dependencias:** FASE 0

**Entregables:**
- Migración: `vendor_excel_files`
- Modelo: `VendorExcelFile`
- Servicio: `ExcelProcessorService`
- Actualización de `ai_agent_tools` (campo `user_description`)
- Servicio: `ToolContextService`
- UI: Subida de Excel y descripciones personalizadas
- Documentación completa

### FASE 1A: Excel Local Integration (Solo Lectura)
**Agente asignado:** Agent-Excel
**Tiempo estimado:** 2-3 días
**Dependencias:** FASE 0

**Entregables:**
- Migración: `vendor_excel_files`
- Modelo: `VendorExcelFile`
- Servicio: `ExcelProcessorService`
- UI: Subida de Excel con vista previa
- Documentación completa

### FASE 1B: Google Sheets con Escritura
**Agente asignado:** Agent-SheetsWrite
**Tiempo estimado:** 1-2 días
**Dependencias:** FASE 0

**Entregables:**
- Actualización de `GoogleSheetsService` para escritura
- Método: `appendRow()` para agregar filas
- Método: `updateRow()` para actualizar filas
- UI: Configuración de modo de escritura (append/update)
- Validación de permisos de editor

### FASE 1C: Tool Custom Descriptions
**Agente asignado:** Agent-ToolDesc
**Tiempo estimado:** 1 día
**Dependencias:** FASE 0

**Entregables:**
- Servicio: `ToolContextService`
- Actualización de generación de system prompt
- UI: Campo de descripción personalizada
- Integración con prompts del IA

### FASE 2: Herramientas Personalizadas
**Agente asignado:** Agent-CustomTools
**Tiempo estimado:** 2 días
**Dependencias:** FASE 0, FASE 1C

**Entregables:**
- Migración: Campos personalizados
- UI: "Crear Herramienta Personalizada"
- Backend: Guardar y ejecutar herramientas personalizadas
- Integración con fuentes de datos

### FASE 3: Meta API Integration (Instagram + Messenger)
**Agente asignado:** Agent-Meta
**Tiempo estimado:** 3-4 días
**Dependencias:** Ninguna

**Entregables:**
- Migraciones para Instagram y Messenger
- Modelos: `InstagramContact`, `MessengerContact`, etc.
- Servicio: `MetaPlatformService`
- Controlador: `MetaWebhookController`
- Rutas de webhooks

### FASE 4: Chat Unificado + Contactos Unificados
**Agente asignado:** Agent-Unified
**Tiempo estimado:** 4-5 días
**Dependencias:** FASE 3

**Entregables:**
- Migraciones: `unified_contacts`, `unified_contact_channels`
- Servicio: `ContactUnificationService`
- Controlador: `UnifiedChatController`
- Vista: `resources/views/vendor/chat/unified.blade.php`

### FASE 5: Importación/Exportación de Agentes
**Agente asignado:** Agent-Import
**Tiempo estimado:** 2-3 días
**Dependencias:** FASE 0, FASE 1A, FASE 1C

**Entregables:**
- Servicio: `AgentJsonStorageService`
- Servicio: `AgentImportService`
- Vista de importación con modal
- Templates del sistema (incluyendo config de Excel y descripciones)
- Documentación del formato JSON actualizado

### FASE 6: Sistema de Canales
**Agente asignado:** Agent-Channels
**Tiempo estimado:** 1-2 días
**Dependencias:** Ninguna

**Entregables:**
- Migración: `ai_agent_channels`
- Modelo: `AiAgentChannel`
- Vista de configuración de canales

---

## ESTRATEGIA RECOMENDADA

### Opción A: Fases Críticas Primero (Recomendado)

```
Semana 1: FUNDACIONES (Crítico)
├── FASE 0: Arquitectura de Herramientas (operation_type)
├── FASE 1B: Google Sheets con Escritura
└── VALOR: Las herramientas de escritura funcionan correctamente

Semana 2: FUENTES DE DATOS
├── FASE 1A: Excel Local (solo lectura)
├── FASE 1C: Tool Descriptions
└── VALOR: Múltiples fuentes de datos con contexto personalizado

Semana 3: PERSONALIZACIÓN
├── FASE 2: Herramientas Personalizadas
├── FASE 3: Meta API (inicio)
└── VALOR: Usuarios pueden crear sus propias herramientas

Semana 4: CANALES
├── FASE 3: Meta API (finalización)
├── FASE 6: Sistema de Canales
└── VALOR: Instagram/Messenger + Canales configurables

Semana 5: UNIFICACIÓN
├── FASE 4: Chat Unificado
└── VALOR: Vista unificada de todos los canales

Semana 6: IMPORT/EXPORT
├── FASE 5: Importación/Exportación
└── VALOR: Compartir configuraciones entre vendors

Semana 7: TESTING FINAL
└── VALOR: Sistema estable y probado
```

### Opción B: Paralelo Rápido

```
Semana 1: Semana 2: Semana 3:
FASE 0 + 1B FASE 1A + 1C FASE 2 + 3
(Arquitectura) (Excel + Desc) (Custom + Meta)

Semana 4: Semana 5:
FASE 4 + 5 FASE 6 + Testing
(Unificado) (Import/Export)
```

---

## CHECKLIST FINAL (ACTUALIZADO)

Al completar todas las fases, el sistema tendrá:

**Fuentes de Datos:**
- [x] API Externa (YA IMPLEMENTADO - solo lectura)
- [x] Google Sheets (YA IMPLEMENTADO - solo lectura)
- [ ] **Google Sheets con Escritura** (NUEVA)
- [ ] **Excel Local** (NUEVA - solo lectura)
- [ ] Internal Database

**Tipos de Herramientas:**
- [ ] **Herramientas de Lectura** (read) - Consultas, búsquedas
- [ ] **Herramientas de Escritura** (write) - Agendar, crear
- [ ] **Herramientas Mixtas** (both) - Ambas operaciones
- [ ] **Herramientas Personalizadas** - Definidas por usuario

**Personalización:**
- [ ] **Descripciones personalizadas por herramienta**
- [ ] **Validación de fuentes por tipo de operación**
- [ ] **Mensajes claros en UI sobre compatibilidad**

**Canales:**
- [x] WhatsApp (YA IMPLEMENTADO)
- [ ] **Instagram (NUEVO)**
- [ ] **Messenger (NUEVO)**
- [ ] **Chat Unificado Multi-canal**

**Gestión de Agentes:**
- [x] Creación de agentes (YA IMPLEMENTADO)
- [ ] **Descripciones personalizadas por herramienta**
- [ ] **Herramientas personalizadas por usuario**
- [ ] **Importación de agentes desde JSON**
- [ ] **Exportación de agentes a JSON**
- [ ] **Templates pre-configurados**
- [ ] **Versionado de agentes**

**Contactos:**
- [ ] **Contactos unificados (misma persona, varios canales)**
- [ ] **Vinculación manual de contactos**
- [ ] **Sugerencias automáticas de vinculación**

**Configuración:**
- [ ] **Sistema de canales por agente**
- [ ] **Configuración de múltiples fuentes de datos**
- [ ] **Validación de compatibilidad fuente/operación**

---

## DOCUMENTACIÓN ACTUALIZADA

Los siguientes documentos contienen el diseño completo de cada funcionalidad:

| Documento | Contenido | Estado |
|-----------|-----------|--------|
| `PLAN_MAESTRO_IMPLEMENTACION_V2.md` | Este documento - Plan actualizado | ✅ Actualizado |
| `AUTOSAVE_SYSTEM.md` | Sistema de autosave persistente en servidor | ✅ Nuevo |
| `ARQUITECTURA_HERRAMIENTAS_ANALISIS.md` | Análisis integral lectura/escritura | ✅ Nuevo |
| `EXCEL_LOCAL_INTEGRATION.md` | Excel Local + Tool Descriptions | ✅ Nuevo |
| `google-sheets-integration.md` | Google Sheets como fuente de datos | ✅ Implementado |
| `meta-api-integration.md` | Variables de entorno Meta API | ✅ Listo |
| `agent-json-format.md` | Formato JSON para import/export | ✅ Listo |
| `PROMPTS_AGENTES.md` | Prompts para agentes de implementación | ⚠️ Necesita actualización |

---

## PRÓXIMOS PASOS INMEDIATOS

1. **CRÍTICO - PRIORIDAD 0**: Implementar Arquitectura de Herramientas
   - Campo `operation_type` en BD
   - Validación de fuentes por tipo de operación
   - Actualizar herramientas del sistema
   - UI con mensajes de compatibilidad

2. **PRIORIDAD 1A**: Excel Local Integration (solo lectura)
   - Crear migración `vendor_excel_files`
   - Implementar `ExcelProcessorService`
   - UI de subida con vista previa

3. **PRIORIDAD 1B**: Google Sheets con Escritura
   - Actualizar `GoogleSheetsService` con `appendRow()` y `updateRow()`
   - UI de configuración de modo de escritura

4. **PRIORIDAD 1C**: Tool Custom Descriptions
   - Implementar `ToolContextService`
   - Integrar con system prompt del IA

---

## RESULTADO FINAL ESPERADO

WhatsJet SaaS será una plataforma completa de:

1. **Fuentes de datos flexibles** - API, Google Sheets (lectura/escritura), Excel Local (lectura), BD
2. **Herramientas con tipos de operación** - read, write, both
3. **Herramientas personalizables** - El usuario puede crear las suyas
4. **Descripciones contextuales** - Reglas de negocio por herramienta
5. **Validación inteligente** - Previene configuraciones incompatibles
6. **Atención multi-canal** - WhatsApp, Instagram, Messenger unificados
7. **Gestión inteligente de contactos** - Unificación automática
8. **Templates listos para usar** - Con ejemplos pre-configurados
9. **Importación/Exportación** - Compartir configuraciones entre vendors

---

**¡VAMOS A IMPLEMENTAR! 🚀**

*Este plan está vivo y se actualizará según el progreso.*
*Versión: 2.1 - Fecha: 2024 - Autor: WhatsJet Development Team*
