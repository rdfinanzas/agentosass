# Excel Local Integration - Documentación Técnica

## Resumen Ejecutivo

Esta extensión del sistema permite a los vendors subir archivos Excel (`.xlsx`) locales como fuente de datos para las herramientas de sus Agentes IA. A diferencia de Google Sheets, esta opción **no requiere configuración de APIs externas ni credenciales**.

## Características Principales

- ✅ Subida de archivos Excel (`.xlsx`)
- ✅ Procesamiento automático a JSON
- ✅ Almacenamiento local en `storage/app/vendor_data/{vendor_id}/excel/`
- ✅ Búsqueda y consulta en tiempo real
- ✅ Actualización del archivo (reemplazar)
- ✅ Vista previa de datos antes de guardar
- ✅ Validación de estructura del archivo

## Cuándo Usar Excel Local vs Otras Fuentes

| Fuente de Datos | Cuándo Usar | Ventajas | Desventajas |
|----------------|-------------|----------|-------------|
| **Excel Local** | Datos estáticos o actualización manual | Sin configuración externa, rápido de setup | Requiere subida manual para actualizar |
| **Google Sheets** | Datos que cambian frecuentemente | Actualización en tiempo real, colaboración | Requiere configuración de API |
| **API Externa** | Sistemas existentes integrados | Datos en tiempo real, sincronización | Requiere desarrollo del lado del servidor |

## Arquitectura

```
Excel Upload (Usuario) → ExcelProcessorService → JSON Storage → IndustryToolService → AI Agent
```

### Flujo de Datos

1. **Usuario sube Excel** → El archivo se guarda temporalmente
2. **Procesamiento** → `ExcelProcessorService` lee el archivo y lo convierte a JSON
3. **Validación** → Se verifica estructura y se muestra vista previa
4. **Confirmación** → El usuario confirma y se guarda permanentemente
5. **Uso** → El agente IA puede consultar los datos mediante búsquedas

---

## Base de Datos

### Nueva Tabla: `vendor_excel_files`

```php
Schema::create('vendor_excel_files', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('vendors__id');
    $table->string('uid', 50)->unique();

    // Información del archivo
    $table->string('file_name');
    $table->string('file_path');
    $table->unsignedBigInteger('file_size');

    // Metadatos del Excel
    $table->string('sheet_name');
    $table->unsignedInteger('row_count')->default(0);
    $table->unsignedInteger('column_count')->default(0);

    // Estructura de datos
    $table->json('headers')->nullable(); // ['Nombre', 'Precio', 'Stock', ...]
    $table->json('data_mapping')->nullable(); // Mapeo de columnas para búsquedas

    // Estado
    $table->boolean('is_active')->default(true);
    $table->timestamp('last_used_at')->nullable();

    // Timestamps
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('vendors__id')->references('id')->on('vendors')->onDelete('cascade');
    $table->index(['vendors__id', 'is_active']);
});
```

### Actualización de Tabla: `ai_agent_tools`

Agregar campo para descripción personalizada:

```php
$table->text('user_description')->nullable(); // Descripción personalizada del usuario
```

---

## Servicio: ExcelProcessorService

### Ubicación
`app/Services/ExcelProcessorService.php`

### Dependencias
```bash
composer require phpoffice/phpspreadsheet
```

### Métodos Principales

#### `processExcelFile(UploadedFile $file, int $vendorId): array`

Procesa un archivo Excel y retorna la estructura de datos.

```php
/**
 * Procesa un archivo Excel y extrae datos
 *
 * @param UploadedFile $file Archivo Excel subido
 * @param int $vendorId ID del vendor
 * @return array Con estructura: ['headers' => [], 'rows' => [], 'metadata' => []]
 */
public function processExcelFile(UploadedFile $file, int $vendorId): array
{
    // Validar que sea un Excel válido
    $this->validateExcelFile($file);

    // Cargar el archivo
    $spreadsheet = $this->loadSpreadsheet($file);

    // Obtener la primera hoja
    $worksheet = $spreadsheet->getActiveSheet();

    // Extraer datos
    $data = $worksheet->toArray();

    if (empty($data)) {
        throw new \Exception('El archivo Excel está vacío');
    }

    // La primera fila son los headers
    $headers = array_shift($data);

    // Limpiar headers (quitar espacios, caracteres especiales)
    $headers = $this->cleanHeaders($headers);

    // Procesar filas como datos asociativos
    $rows = [];
    foreach ($data as $row) {
        if ($this->isRowEmpty($row)) continue;

        $rows[] = $this->mapRowToHeaders($row, $headers);
    }

    return [
        'headers' => $headers,
        'rows' => $rows,
        'metadata' => [
            'sheet_name' => $worksheet->getTitle(),
            'row_count' => count($rows),
            'column_count' => count($headers),
            'file_size' => $file->getSize(),
        ]
    ];
}
```

#### `saveExcelData(array $data, int $vendorId, string $fileName): VendorExcelFile`

Guarda los datos procesados en JSON.

```php
/**
 * Guarda los datos del Excel como JSON
 *
 * @param array $data Datos procesados del Excel
 * @param int $vendorId ID del vendor
 * @param string $fileName Nombre original del archivo
 * @return VendorExcelFile Modelo creado
 */
public function saveExcelData(array $data, int $vendorId, string $fileName): VendorExcelFile
{
    // Crear directorio si no existe
    $directory = storage_path("app/vendor_data/{$vendorId}/excel");
    if (!file_exists($directory)) {
        mkdir($directory, 0755, true);
    }

    // Generar UID y nombre de archivo
    $uid = \YesSecurity::generateUid();
    $jsonFileName = "{$uid}_data.json";
    $jsonPath = "{$directory}/{$jsonFileName}";

    // Guardar datos como JSON
    file_put_contents($jsonPath, json_encode($data, JSON_UNESCAPED_UNICODE));

    // Crear registro en BD
    $excelFile = VendorExcelFile::create([
        'vendors__id' => $vendorId,
        'uid' => $uid,
        'file_name' => $fileName,
        'file_path' => "vendor_data/{$vendorId}/excel/{$jsonFileName}",
        'file_size' => strlen(json_encode($data)),
        'sheet_name' => $data['metadata']['sheet_name'] ?? 'Hoja 1',
        'row_count' => $data['metadata']['row_count'] ?? 0,
        'column_count' => $data['metadata']['column_count'] ?? 0,
        'headers' => $data['headers'],
        'data_mapping' => $this->generateDataMapping($data['headers']),
    ]);

    return $excelFile;
}
```

#### `searchInExcel(string $excelUid, string $searchQuery, string $searchColumn, int $vendorId): array`

Busca datos en el Excel guardado.

```php
/**
 * Busca en los datos del Excel
 *
 * @param string $excelUid UID del archivo Excel
 * @param string $searchQuery Texto a buscar
 * @param string $searchColumn Columna donde buscar (índice o nombre)
 * @param int $vendorId ID del vendor
 * @return array Resultados encontrados
 */
public function searchInExcel(string $excelUid, string $searchQuery, string $searchColumn, int $vendorId): array
{
    $excelFile = VendorExcelFile::where('uid', $excelUid)
        ->where('vendors__id', $vendorId)
        ->where('is_active', true)
        ->firstOrFail();

    // Leer datos del JSON
    $jsonPath = storage_path("app/{$excelFile->file_path}");
    $data = json_decode(file_get_contents($jsonPath), true);

    $headers = $data['headers'];
    $rows = $data['rows'];

    // Determinar índice de columna
    $columnIndex = $this->getColumnIndex($searchColumn, $headers);

    if ($columnIndex === null) {
        throw new \Exception("Columna '{$searchColumn}' no encontrada");
    }

    // Buscar coincidencias (búsqueda parcial, case-insensitive)
    $results = [];
    $searchLower = strtolower($searchQuery);

    foreach ($rows as $row) {
        $rowValues = array_values($row);

        if (isset($rowValues[$columnIndex])) {
            $cellValue = strtolower($rowValues[$columnIndex]);

            if (strpos($cellValue, $searchLower) !== false) {
                $results[] = $row;
            }
        }
    }

    // Actualizar último uso
    $excelFile->update(['last_used_at' => now()]);

    return $results;
}
```

#### `updateExcelFile(string $excelUid, UploadedFile $newFile, int $vendorId): VendorExcelFile`

Actualiza un archivo Excel existente.

```php
/**
 * Reemplaza un archivo Excel con una nueva versión
 *
 * @param string $excelUid UID del archivo Excel a reemplazar
 * @param UploadedFile $newFile Nuevo archivo Excel
 * @param int $vendorId ID del vendor
 * @return VendorExcelFile Modelo actualizado
 */
public function updateExcelFile(string $excelUid, UploadedFile $newFile, int $vendorId): VendorExcelFile
{
    $excelFile = VendorExcelFile::where('uid', $excelUid)
        ->where('vendors__id', $vendorId)
        ->firstOrFail();

    // Procesar nuevo archivo
    $data = $this->processExcelFile($newFile, $vendorId);

    // Actualizar JSON
    $jsonPath = storage_path("app/{$excelFile->file_path}");
    file_put_contents($jsonPath, json_encode($data, JSON_UNESCAPED_UNICODE));

    // Actualizar registro
    $excelFile->update([
        'file_name' => $newFile->getClientOriginalName(),
        'file_size' => $newFile->getSize(),
        'sheet_name' => $data['metadata']['sheet_name'] ?? 'Hoja 1',
        'row_count' => $data['metadata']['row_count'] ?? 0,
        'column_count' => $data['metadata']['column_count'] ??  Local Integration - Documentación Técnica

## Resumen Ejecutivo

Esta extensión del sistema permite a los vendors agregar **descripciones personalizadas** a cada herramienta de sus Agentes IA. Esta descripción proporciona contexto específico sobre cómo y cuándo usar la herramienta, mejorando significativamente la precisión del agente.

## Características Principales

- ✅ Descripción personalizada por herramienta
- ✅ Contexto específico para reglas de negocio
- ✅ Se integra con el system prompt del agente
- ✅ Mejora la precisión de las respuestas del IA

## Ejemplos de Uso

### Ejemplo 1: Consulta de Obra Social (Farmacia)

**Sin descripción personalizada:**
```
Usuario: "¿Tiene ibuprofeno con cobertura de obra social?"
Agente: Busca productos... (puede traer productos sin considerar cobertura)
```

**Con descripción personalizada:**
```
Descripción: "Consultar productos con cobertura de obra social.
SOLO aplicar si el cliente menciona 'obra social', 'cobertura' o 'mutual'.
Verificar que el producto tenga campo 'cobertura_obra_social' en 'SI'."
```

**Resultado:**
```
Usuario: "¿Tiene ibuprofeno con cobertura de obra social?"
Agente: (Detecta mención de 'obra social', usa herramienta con contexto)
"El Ibuprofeno 600mg tiene cobertura de obra social. Precio: $2,500 (con cobertura) vs $3,500 (sin cobertura)"
```

### Ejemplo 2: Restricción por Edad (Farmacia)

```
Descripción: "Consultar medicamentos que requieren receta o tienen restricción de edad.
SOLO usar si el cliente es mayor de 18 años según los datos del contacto.
Verificar campo 'requiere_receta' y 'edad_minima'."
```

### Ejemplo 3: Búsqueda de Productos con Filtros

```
Descripción: "Buscar productos por nombre, marca o principio activo.
Si el usuario menciona 'genérico' o 'de marca', priorizar esos resultados.
Si menciona 'stock', verificar campo 'stock_disponible' > 0."
```

## Base de Datos

### Actualización de Tabla: `ai_agent_tools`

```php
// Agregar campo de descripción personalizada
$table->text('user_description')->nullable()->after('description');
```

### Estructura del Campo

```json
{
  "user_description": "Consulta productos con cobertura de obra social. SOLO si el cliente menciona 'obra social' o 'cobertura'. Filtrar por campo 'cobertura_obra_social' = 'SI'."
}
```

---

## Integración con System Prompt

### Modificación del Prompt

Cuando el agente IA genera su system prompt, se incluye la descripción personalizada de cada herramienta habilitada:

**Prompt del Sistema (Ejemplo):**

```
Eres un asistente virtual para una farmacia.

Tienes las siguientes herramientas disponibles:

1. buscar_producto
   Descripción: Busca medicamentos por nombre, marca o principio activo.

   CONTEXTO ESPECÍFICO DEL USUARIO:
   "Buscar productos por nombre, marca o principio activo.
   Si el usuario menciona 'genérico', priorizar esos resultados.
   Si menciona 'stock', verificar que stock_disponible > 0."

2. consultar_obra_social
   Descripción: Consulta cobertura de obra social para medicamentos.

   CONTEXTO ESPECÍFICO DEL USUARIO:
   "SOLO usar esta herramienta si el cliente menciona 'obra social',
   'cobertura' o 'mutual'. Verificar campo 'cobertura_obra_social' = 'SI'."

CUANDO USAR CADA HERRAMIENTA:
- buscar_producto: Siempre que el usuario pregunte por un medicamento
- consultar_obra_social: SOLAMENTE si menciona explícitamente obra social
...
```

---

## Servicio: ToolContextService

### Ubicación
`app/Services/ToolContextService.php`

### Métodos

#### `enrichToolPrompt(AiAgentTool $tool): string`

Genera el contexto enriquecido para el prompt del IA.

```php
/**
 * Genera el contexto enriquecido de una herramienta para el prompt
 *
 * @param AiAgentTool $tool Herramienta
 * @return string Contexto formateado para incluir en el prompt
 */
public function enrichToolPrompt(AiAgentTool $tool): string
{
    $context = [];

    // Descripción base de la herramienta
    $context[] = "Descripción: {$tool->description}";

    // Descripción personalizada del usuario
    if (!empty($tool->user_description)) {
        $context[] = "\nCONTEXTO ESPECÍFICO DEL USUARIO:";
        $context[] = $tool->user_description;
    }

    // Fuente de datos configurada
    $dataSource = $this->getToolDataSource($tool);
    if ($dataSource) {
        $context[] = "\nFUENTE DE DATOS: {$dataSource['type']}";
        if (!empty($dataSource['details'])) {
            $context[] = "- " . implode("\n- ", $dataSource['details']);
        }
    }

    return implode("\n", $context);
}
```

#### `buildAgentSystemPrompt(AiAgent $agent): string`

Construye el system prompt completo incluyendo contextos de herramientas.

```php
/**
 * Construye el prompt del sistema con todos los contextos de herramientas
 *
 * @param AiAgent $agent Agente IA
 * @return string System prompt completo
 */
public function buildAgentSystemPrompt(AiAgent $agent): string
{
    $prompt = $agent->system_prompt ?? '';

    // Obtener herramientas habilitadas
    $tools = $agent->tools()->where('enabled', true)->get();

    if ($tools->isEmpty()) {
        return $prompt;
    }

    $prompt .= "\n\n=== HERRAMIENTAS DISPONIBLES ===\n\n";

    foreach ($tools as $index => $tool) {
        $prompt .= ($index + 1) . ". {$tool->name}\n";
        $prompt .= $this->enrichToolPrompt($tool);
        $prompt .= "\n---\n\n";
    }

    return $prompt;
}
```

---

## Controlador: AiAgentController

### Nuevos Métodos

#### `updateToolDescription(Request $request, $toolId)`

Actualiza la descripción personalizada de una herramienta.

```php
/**
 * Actualiza la descripción personalizada de una herramienta
 *
 * @param Request $request
 * @param int $toolId ID de la herramienta
 * @return JsonResponse
 */
public function updateToolDescription(Request $request, $toolId): JsonResponse
{
    $request->validate([
        'user_description' => 'nullable|string|max:2000',
    ]);

    $tool = AiAgentTool::where('id', $toolId)
        ->whereHas('agent', function ($query) {
            $query->where('vendors__id', getVendorId());
        })
        ->firstOrFail();

    $tool->update([
        'user_description' => $request->user_description,
    ]);

    return response()->json([
        'success' => true,
        'message' => __tr('Descripción actualizada correctamente'),
        'data' => [
            'user_description' => $tool->user_description,
        ],
    ]);
}
```

---

## Frontend: Vista de Configuración

### Ubicación
`resources/views/vendors/settings/ai-agent-setup.blade.php`

### Agregar en la Tarjeta de Herramienta

```html
<!-- En cada tool-config-card -->
<div class="tool-user-description" style="display: none;" id="user_desc_{{ $tool->id }}">
    <label class="small text-muted">
        <i class="fas fa-comment-alt"></i>
        {{ __('Descripción Personalizada (Opcional)') }}
    </label>
    <textarea
        class="form-control form-control-sm"
        rows="3"
        id="user_desc_input_{{ $tool->id }}"
        placeholder="{{ __('Ej: Solo usar si el cliente menciona obra social...') }}"
    >{{ $tool->user_description ?? '' }}</textarea>
    <small class="text-muted">
        {{ __('Agrega contexto específico sobre cuándo y cómo usar esta herramienta.') }}
    </small>
</div>
```

### JavaScript

```javascript
function toggleUserDescription(toolId, dataSource) {
    const descDiv = $('#user_desc_' + toolId);

    // Mostrar siempre que haya una fuente de datos configurada
    if (dataSource === 'api' || dataSource === 'sheets' || dataSource === 'excel') {
        descDiv.show();
    } else {
        descDiv.hide();
    }
}

function saveUserDescription(toolId) {
    const description = $('#user_desc_input_' + toolId).val();

    $.ajax({
        url: '/vendor-console/ai-agents/tools/' + toolId + '/description',
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        data: {
            user_description: description
        },
        success: function(response) {
            // Guardado exitosamente
            showNotification('success', 'Descripción guardada');
        }
    });
}
```

---

## Ejemplos de Descripciones Útiles

### Farmacia

```
// Búsqueda de productos
"Buscar medicamentos por nombre, marca o principio activo.
Si el usuario menciona 'genérico', priorizar esos resultados primero.
Si pregunta por precio, comparar precios de marca vs genérico."

// Consulta de stock
"Verificar disponibilidad de stock. Si stock < 10, mencionar 'pocas unidades disponibles'.
Si stock = 0, sugerir productos alternativos del mismo principio activo."

// Obra social
"SOLO usar si el cliente menciona 'obra social', 'cobertura' o 'mutual'.
Retornar únicamente productos con cobertura_obra_social = 'SI'.
Mostrar precio con cobertura como precio principal."
```

### Clínica

```
// Agendar turno
"Verificar disponibilidad del especialista.
Si el paciente es mayor de 65 años, priorizar turnos en horario matutino.
Recordar al paciente traer documentación previa."

// Consultar especialidades
"Listar especialidades disponibles.
Si menciona síntomas específicos, sugerir especialista más relevante."
```

### Restaurante

```
// Consultar menú
"Si el usuario menciona 'vegetariano', 'vegano' o 'celíaco',
filtrar resultados por campo 'dieta_especial'.
Mencionar ingredientes alérgicos cuando aplique."

// Hacer reserva
"Verificar disponibilidad para la cantidad de personas.
Si son más de 8, requerir confirmación con anticipación.
Sugerir menú para grupos grandes."
```

---

## Validaciones

### Longitud Máxima
- **user_description**: Máximo 2000 caracteres

### Sugerencias Automáticas

El sistema puede ofrecer sugerencias basadas en el tipo de industria:

```php
public function getSuggestedDescriptions(string $industryType): array
{
    $suggestions = [
        'pharmacy' => [
            'Buscar productos y verificar stock antes de responder.',
            'Para consultas de obra social, solo mencionar productos con cobertura.',
            'Si el producto no tiene stock, sugerir alternativas del mismo principio activo.',
        ],
        'clinic' => [
            'Verificar disponibilidad del profesional antes de ofrecer turno.',
            'Recordar al paciente traer studies previos si aplica.',
        ],
        // ... más industrias
    ];

    return $suggestions[$industryType] ?? [];
}
```

---

## Testing

### Test Unitario

```php
// tests/Unit/Services/ToolContextServiceTest.php

public function test_build_agent_system_prompt_includes_user_descriptions()
{
    $agent = AiAgent::factory()->create();
    $tool = AiAgentTool::factory()->create([
        'ai_agents__id' => $agent->id,
        'user_description' => 'SOLO usar si el cliente menciona X.',
    ]);

    $service = new ToolContextService();
    $prompt = $service->buildAgentSystemPrompt($agent);

    $this->assertStringContainsString('CONTEXTO ESPECÍFICO DEL USUARIO', $prompt);
    $this->assertStringContainsString('SOLO usar si el cliente menciona X', $prompt);
}
```

---

## Archivos Modificados/Creados

1. **Base de Datos**
   - `database/migrations/XXXX_add_user_description_to_ai_agent_tools.php`

2. **Servicios**
   - `app/Services/ToolContextService.php`

3. **Controladores**
   - `app/Http/Controllers/Vendor/AiAgentController.php` (método `updateToolDescription`)

4. **Vistas**
   - `resources/views/vendors/settings/ai-agent-setup.blade.php`

5. **Rutas**
   - `routes/web.php` (agregar ruta para actualizar descripción)

---

## Resumen de Impacto

| Aspecto | Antes | Después |
|---------|-------|---------|
| **Precisión del IA** | Genérica | Personalizada por negocio |
| **Reglas de negocio** | Hardcodeadas | Configurables por usuario |
| **Contexto de herramientas** | Fijo | Dinámico |
| **Experiencia del usuario** | Requiere programación | Configurable en UI |

---

## Próximos Pasos

1. ✅ Crear migración para `user_description`
2. ✅ Implementar `ToolContextService`
3. ✅ Actualizar vista de configuración
4. ✅ Agregar ruta para actualizar descripción
5. ✅ Integrar con generación de system prompt
6. ⬜ Documentar ejemplos por industria
7. ⬜ Crear tutorial para usuarios

---

**Versión:** 1.0
**Fecha:** 2024
**Autor:** WhatsJet Development Team
