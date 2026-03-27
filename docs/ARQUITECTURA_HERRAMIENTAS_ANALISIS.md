# ANÁLISIS INTEGRAL - Arquitectura de Herramientas IA

## Problema Identificado

El usuario identificó correctamente una **falla crítica en la arquitectura actual**:

### 1. Herramientas de Consulta vs Actualización

**Actualidad:** TODAS las herramientas están diseñadas como de CONSULTA (lectura), pero algunas descripciones indican operaciones de ESCRITURA:

| Herramienta | Descripción Actual | Configuración | Problema |
|-------------|-------------------|--------------|----------|
| `turnos` (clinic) | "Permite **agendar, cancelar** y consultar turnos" | Solo API URL | ❌ No puede agendar/cancelar |
| `reservas` (restaurant) | "Permite **hacer** y consultar reservas" | Solo API URL | ❌ No puede hacer reservas |
| `citas` (services) | "Permite **agendar** y consultar citas" | Solo API URL | ❌ No puede agendar |

**El problema:** Las descripciones prometen funcionalidad de ESCRITURA pero la configuración solo permite LECTURA.

---

## 2. Fuentes de Datos y Capacidades

| Fuente de Datos | Lectura | Escritura | Ideal Para |
|-----------------|---------|-----------|------------|
| **Excel Local** | ✅ Sí | ❌ No | Datos estáticos de consulta |
| **Google Sheets** | ✅ Sí | ✅ Sí | Datos dinámicos con actualización |
| **API Externa** | ✅ Sí | ✅ Sí | Sistemas existentes integrados |
| **Base de Datos** | ✅ Sí | ✅ Sí | Datos persistentes del vendor |

**Conclusión:** Excel Local **NO sirve** para herramientas de actualización.

---

## 3. Personalización de Herramientas

### ¿Las herramientas son fijas o personalizables?

**Estado Actual:**
```javascript
// Herramientas definidas HARDCODED en el frontend
var industryToolsConfig = {
    'pharmacy': [
        { id: 'productos', name: 'Consulta de Productos', ... },
        { id: 'obra_social', name: 'Consulta de Obra Social', ... },
        ...
    ],
    'clinic': [
        { id: 'turnos', name: 'Gestión de Turnos', ... },
        ...
    ]
};
```

**Problema:**
- Si un consultorio NO necesita "productos" pero SÍ necesita "historial de pacientes"
- El sistema NO permite agregar/quitar herramientas
- Todo se "rompe" porque las herramientas están fijas por industria

---

## SOLUCIÓN PROPUESTA

### Arquitectura Híbrida: Herramientas del Sistema + Personalización

```
┌─────────────────────────────────────────────────────────────┐
│         SISTEMA DE HERRAMIENTAS IA (Propuesta)               │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  1. HERRAMIENTAS DEL SISTEMA (Plantillas por industria)     │
│     └── Definidas por WhatsJet                              │
│     └── Con operation_type predefinido (read/write/both)     │
│     └── El usuario puede activar/desactivar                 │
│                                                              │
│  2. HERRAMIENTAS PERSONALIZADAS                             │
│     └── El usuario puede crear sus propias herramientas     │
│     └── Define operation_type manualmente                   │
│     └── Configura campos personalizados                     │
│                                                              │
│  3. FUENTES DE DATOS COMPATIBLES                           │
│     └── Validación según operation_type                     │
│     └── Excel: Solo read                                    │
│     └── Google Sheets: read + write                         │
│     └── API: read + write                                   │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## Especificación Técnica Detallada

### 1. Nuevo Campo: `operation_type`

```php
// En tabla ai_agent_tools
Schema::table('ai_agent_tools', function (Blueprint $table) {
    $table->enum('operation_type', ['read', 'write', 'both'])
        ->default('read')
        ->after('tool_type');
});
```

**Valores:**
- `read`: Solo lectura (consultar, buscar, verificar)
- `write`: Solo escritura (agendar, crear, actualizar, cancelar)
- `both`: Ambas operaciones

### 2. Herramientas del Sistema Redefinidas

| ID | Nombre | operation_type | Fuentes Compatibles |
|----|-------|----------------|---------------------|
| **pharmacy** ||||
| `productos` | Consulta de Productos | `read` | Excel, Sheets, API, BD |
| `obra_social` | Consulta de Obra Social | `read` | Excel, Sheets, API, BD |
| `sintomas` | Búsqueda por Síntoma | `read` | Excel, Sheets, API, BD |
| **clinic** ||||
| `turnos` | Gestión de Turnos | `both` | ❌ Excel, ✅ Sheets, ✅ API, ✅ BD |
| `turnos_consulta` | Consulta de Turnos | `read` | Excel, Sheets, API, BD |
| `especialistas` | Buscador de Especialistas | `read` | Excel, Sheets, API, BD |
| `disponibilidad` | Consulta de Disponibilidad | `read` | Excel, Sheets, API, BD |
| **restaurant** ||||
| `menu` | Carta de Menú | `read` | Excel, Sheets, API, BD |
| `reservas` | Gestión de Reservas | `both` | ❌ Excel, ✅ Sheets, ✅ API, ✅ BD |
| `reservas_consulta` | Consulta de Reservas | `read` | Excel, Sheets, API, BD |
| `mesas` | Disponibilidad de Mesas | `read` | Excel, Sheets, API, BD |
| **services** ||||
| `citas` | Agenda de Citas | `both` | ❌ Excel, ✅ Sheets, ✅ API, ✅ BD |
| `citas_consulta` | Consulta de Citas | `read` | Excel, Sheets, API, BD |
| `servicios` | Catálogo de Servicios | `read` | Excel, Sheets, API, BD |

**Patrón:** Herramientas de gestión se dividen en:
- `[nombre]` - Operación completa (both)
- `[nombre]_consulta` - Solo consulta (read)

### 3. Validación de Fuentes por Tipo de Operación

```php
// En IndustryToolService

protected function validateDataSourceForTool(
    string $toolId,
    string $dataSource,
    string $operationType
): bool {
    // Fuentes permitidas por tipo de operación
    $allowedSources = [
        'read' => ['excel', 'sheets', 'api', 'database'],
        'write' => ['sheets', 'api', 'database'], // ❌ NO excel
        'both' => ['sheets', 'api', 'database'], // ❌ NO excel
    ];

    if (!in_array($dataSource, $allowedSources[$operationType] ?? [])) {
        throw new \Exception(
            "La fuente '{$dataSource}' no es compatible con " .
            "herramientas de tipo '{$operationType}'. " .
            "Para escritura, use Google Sheets, API o Base de Datos."
        );
    }

    return true;
}
```

### 4. UI - Mensajes Claros al Usuario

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

### 5. Configuración de Herramientas de Escritura

#### Para Google Sheets (con escritura):

```javascript
// Configuración adicional para herramientas de escritura
{
    toolId: 'turnos',
    operationType: 'both',

    // Campos para LECTURA
    readConfig: {
        spreadsheetId: '...',
        sheetName: 'Turnos',
        searchColumn: 'A', // Buscar por fecha o paciente
    },

    // Campos para ESCRITURA
    writeConfig: {
        spreadsheetId: '...', // Mismo o diferente
        sheetName: 'Turnos',
        writeMode: 'append', // 'append' (agregar fila) o 'update' (actualizar existente)
        uniqueColumn: 'A', // Columna para identificar si ya existe
        mappings: {
            'fecha': 'A',
            'paciente': 'B',
            'especialidad': 'C',
            'horario': 'D',
        }
    }
}
```

#### Para API (con escritura):

```javascript
{
    toolId: 'turnos',
    operationType: 'both',

    // Configuración para LECTURA
    readConfig: {
        endpoint: '/api/turnos',
        method: 'GET',
        authType: 'bearer_token',
    },

    // Configuración para ESCRITURA
    writeConfig: {
        endpoint: '/api/turnos', // Mismo endpoint pero con POST
        method: 'POST',
        authType: 'bearer_token',
        bodyMapping: {
            'fecha': 'appointment_date',
            'paciente': 'patient_name',
            'especialidad': 'specialty',
            'horario': 'time_slot',
        }
    }
}
```

---

## 6. Herramientas Personalizadas por el Usuario

### Nueva Funcionalidad: "Crear Herramienta Personalizada"

**UI:**
```
┌─────────────────────────────────────────────────────────┐
│  🛠️ Crear Herramienta Personalizada                    │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  Nombre de la herramienta:                              │
│  [Historial de Pacientes                              ]  │
│                                                          │
│  Tipo de operación:                                     │
│  ⚪ Solo consulta (leer datos)                          │
│  ⚪ Solo actualización (escribir datos)                 │
│  ⚪ Ambas (leer y escribir)                             │
│                                                          │
│  Descripción:                                           │
│  [Busca y actualiza el historial de pacientes...     ]  │
│                                                          │
│  Descripción personalizada (para el IA):                │
│  [Usar esta herramienta solo para pacientes retornos]  │
│                                                          │
│  Fuente de datos:                                       │
│  ┌─────────────────────────────────────────────────┐    │
│  │ ⚪ Excel Local                                  │    │
│  │ ⚪ Google Sheets                               │    │
│  │ ⚪ API Externa                                  │    │
│  └─────────────────────────────────────────────────┘    │
│                                                          │
│  [Cancelar]                    [Crear Herramienta]       │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

---

## 7. Base de Datos - Estructura Actualizada

### Tabla: `ai_agent_tools`

```php
Schema::create('ai_agent_tools', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('ai_agents__id');

    // Identificación
    $table->string('uid', 50)->unique();
    $table->string('tool_id', 50); // ID del template o 'custom_xxx'

    // Información básica
    $table->string('name');
    $table->text('description');
    $table->text('user_description')->nullable(); // Descripción personalizada

    // Tipo de operación (NUEVO)
    $table->enum('operation_type', ['read', 'write', 'both'])->default('read');

    // Configuración
    $table->boolean('enabled')->default(true);
    $table->json('data_source_config')->nullable();

    // Campos personalizados (NUEVO)
    $table->json('custom_fields')->nullable(); // Para herramientas personalizadas

    $table->timestamps();
    $table->foreign('ai_agents__id')->references('id')->on('ai_agents')->onDelete('cascade');
});
```

---

## 8. Flujo de Usuario Actualizado

### Escenario 1: Consultorio con Agenda en Google Sheets

```
1. Usuario crea agente de tipo "clinic"
2. Sistema muestra herramientas disponibles:
   ☑️ turnos (Gestión de Turnos - agendar y consultar)
   ☑️ turnos_consulta (Solo consultar turnos)
   ☐ especialistas (Buscador de Especialistas)
   ☑️ disponibilidad (Consulta de Disponibilidad)

3. Usuario selecciona "turnos" (operation_type = 'both')

4. Selecciona fuente de datos: "Google Sheets"

5. Sistema muestra:
   ✅ Google Sheets permite agendar y consultar
   ℹ️ Necesitas dar permisos de EDITOR al Service Account

6. Usuario configura credenciales

7. Resultado: El IA puede AGENDAR y CONSULTAR turnos
```

### Escenario 2: Farmacia con Productos en Excel

```
1. Usuario crea agente de tipo "pharmacy"
2. Selecciona herramienta "productos" (operation_type = 'read')

3. Selecciona fuente de datos: "Excel Local"

4. Sube archivo productos.xlsx

5. Sistema procesa y muestra vista previa:
   - 500 filas
   - Columnas: Nombre, Presentación, Precio, Stock, Laboratorio

6. Usuario confirma

7. Resultado: El IA puede CONSULTAR productos (no puede modificar)
```

### Escenario 3: Herramienta Personalizada

```
1. Usuario clickea "Crear Herramienta Personalizada"

2. Completa:
   - Nombre: "Historial de Pacientes"
   - Tipo: Ambas (leer y escribir)
   - Fuente: Google Sheets

3. Define campos personalizados:
   - Fecha (A)
   - Paciente (B)
   - Motivo (C)
   - Diagnóstico (D)

4. Resultado: Herramienta disponible solo para este agente
```

---

## 9. Matriz de Compatibilidad

| Herramienta | operation_type | Excel | Sheets | API | BD |
|-------------|----------------|-------|--------|-----|-----|
| **Consulta de Productos** | `read` | ✅ | ✅ | ✅ | ✅ |
| **Consulta de Obra Social** | `read` | ✅ | ✅ | ✅ | ✅ |
| **Gestión de Turnos** | `both` | ❌ | ✅ | ✅ | ✅ |
| **Solo Consulta Turnos** | `read` | ✅ | ✅ | ✅ | ✅ |
| **Carta de Menú** | `read` | ✅ | ✅ | ✅ | ✅ |
| **Gestión de Reservas** | `both` | ❌ | ✅ | ✅ | ✅ |
| **Agenda de Citas** | `both` | ❌ | ✅ | ✅ | ✅ |

---

## 10. Implementación - Plan de Acción

### FASE 1: Base de Datos y Backend (1 día)
- [ ] Agregar campo `operation_type` a `ai_agent_tools`
- [ ] Agregar campo `user_description` a `ai_agent_tools`
- [ ] Agregar campo `custom_fields` a `ai_agent_tools`
- [ ] Actualizar migraciones

### FASE 2: Servicios (1 día)
- [ ] Modificar `IndustryToolService` con validación de fuentes
- [ ] Agregar métodos para herramientas de escritura
- [ ] Actualizar `GoogleSheetsService` para escritura

### FASE 3: Frontend (2 días)
- [ ] Actualizar `industryToolsConfig` con `operation_type`
- [ ] Agregar validación en UI de fuentes de datos
- [ ] Agregar mensajes de advertencia
- [ ] Implementar herramienta de escritura en Sheets
- [ ] Agregar sección de "Herramienta Personalizada"

### FASE 4: Testing (1 día)
- [ ] Probar herramientas de lectura con Excel
- [ ] Probar herramientas de escritura con Sheets
- [ ] Probar herramientas personalizadas
- [ ] Probar validaciones

---

## 11. Preguntas Frecuentes

**Q: ¿Puedo cambiar mi Excel por Google Sheets después?**
A: Sí, puedes cambiar la fuente de datos en cualquier momento.

**Q: ¿Si uso Excel, cómo actualizo los datos?**
A: Subes una nueva versión del archivo. El sistema reemplaza los datos.

**Q: ¿Qué pasa si intento usar Excel para agendar turnos?**
A: El sistema mostrará un error y no permitirá esa configuración.

**Q: ¿Puedo crear una herramienta que no esté en la lista?**
A: Sí, usando "Crear Herramienta Personalizada".

**Q: ¿Las herramientas personalizadas se exportan en el JSON?**
A: Sí, se incluye toda la configuración en la exportación.

---

## 12. Resumen de la Solución

| Aspecto | Antes | Después |
|---------|-------|---------|
| **Tipo de operaciones** | Todas "read" (implícito) | Explicito: read/write/both |
| **Fuentes de datos** | Todas permitidas | Validadas por operation_type |
| **Herramientas** | Fijas por industria | Fijas + Personalizadas |
| **Excel Local** | No existía | Solo para lectura |
| **Escritura** | No implementada | Google Sheets, API, BD |
| **UI** | Confusa | Mensajes claros por tipo |
| **Flexibilidad** | Baja | Alta |

---

**Versión:** 1.0
**Fecha:** 2024
**Autor:** WhatsJet Development Team
**Estado:** Propuesta para implementación
