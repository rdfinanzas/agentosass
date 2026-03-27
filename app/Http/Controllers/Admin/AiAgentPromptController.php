<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAgentPrompt;
use App\Models\AiPromptFailure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * AiAgentPromptController
 *
 * Controlador para gestionar los prompts de IA editables desde el panel de administración.
 *
 * @package App\Http\Controllers\Admin
 */
class AiAgentPromptController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = AiAgentPrompt::orderBy('type')
            ->orderBy('industry_type')
            ->orderBy('vendors__id');

        // Filtro por tipo
        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }

        // Solo prompts del sistema (no personalizados por vendors)
        if ($request->has('system_only') && $request->system_only) {
            $query->whereNull('vendors__id');
        }

        $prompts = $query->paginate(20);

        // Agrupar prompts por tipo para mostrar en la vista
        $groupedPrompts = [
            'global' => AiAgentPrompt::ofType(AiAgentPrompt::TYPE_GLOBAL)->system()->get(),
            'industry' => AiAgentPrompt::ofType(AiAgentPrompt::TYPE_INDUSTRY)->system()->get(),
            'react' => AiAgentPrompt::ofType(AiAgentPrompt::TYPE_REACT)->system()->get(),
            'format' => AiAgentPrompt::ofType(AiAgentPrompt::TYPE_FORMAT)->system()->get(),
        ];

        // Obtener fallas recientes no resueltas (últimas 24 horas)
        $recentFailures = AiPromptFailure::unresolved()
            ->recent()
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Contador de fallas por tipo
        $failureCounts = AiPromptFailure::getCountByType();

        return view('central.admin.ai-prompts.index', compact(
            'prompts',
            'groupedPrompts',
            'recentFailures',
            'failureCounts'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AiAgentPrompt $aiPrompt)
    {
        // Verificar que sea un prompt del sistema o del vendor actual
        if ($aiPrompt->vendors__id !== null && $aiPrompt->vendors__id !== auth()->user()?->vendors__id) {
            abort(403, 'No tienes permiso para editar este prompt.');
        }

        // Obtener prompt por defecto para comparación
        $defaultPrompt = $this->getDefaultPrompt($aiPrompt->type, $aiPrompt->industry_type);

        // Variables de ejemplo para preview
        $previewVariables = $this->getPreviewVariables($aiPrompt);

        return view('central.admin.ai-prompts.edit', compact('aiPrompt', 'defaultPrompt', 'previewVariables'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AiAgentPrompt $aiPrompt)
    {
        // Verificar permisos
        if ($aiPrompt->vendors__id !== null && $aiPrompt->vendors__id !== auth()->user()?->vendors__id) {
            abort(403, 'No tienes permiso para editar este prompt.');
        }

        $validated = $request->validate([
            'content' => 'required|string|min:10',
            'is_active' => 'sometimes|boolean',
        ]);

        // Actualizar versión
        $validated['version'] = $aiPrompt->version + 1;

        $aiPrompt->update($validated);

        // Limpiar cache
        AiAgentPrompt::clearCache($aiPrompt->type, $aiPrompt->industry_type, $aiPrompt->vendors__id);

        return redirect()
            ->route('admin.ai-prompts.edit', $aiPrompt)
            ->with('success', 'Prompt actualizado correctamente. Versión: ' . $aiPrompt->version);
    }

    /**
     * Reset the specified prompt to its default value.
     */
    public function reset(AiAgentPrompt $aiPrompt)
    {
        // Verificar permisos
        if ($aiPrompt->vendors__id !== null) {
            abort(403, 'Solo se pueden restaurar los prompts del sistema.');
        }

        $defaultContent = $this->getDefaultPrompt($aiPrompt->type, $aiPrompt->industry_type);

        if ($defaultContent) {
            $aiPrompt->update([
                'content' => $defaultContent,
                'version' => $aiPrompt->version + 1,
            ]);

            // Limpiar cache
            AiAgentPrompt::clearCache($aiPrompt->type, $aiPrompt->industry_type, $aiPrompt->vendors__id);

            return redirect()
                ->route('admin.ai-prompts.edit', $aiPrompt)
                ->with('success', 'Prompt restaurado al valor por defecto.');
        }

        return redirect()
            ->route('admin.ai-prompts.edit', $aiPrompt)
            ->with('error', 'No se encontró el prompt por defecto para restaurar.');
    }

    /**
     * Clear all prompts cache.
     */
    public function clearCache()
    {
        AiAgentPrompt::clearCache();

        return redirect()
            ->route('admin.ai-prompts.index')
            ->with('success', 'Cache de prompts limpiado correctamente.');
    }

    /**
     * Preview the prompt with variables replaced.
     */
    public function preview(Request $request)
    {
        $validated = $request->validate([
            'prompt_id' => 'required|exists:ai_agent_prompts,id',
            'variables' => 'sometimes|array',
        ]);

        $prompt = AiAgentPrompt::find($validated['prompt_id']);
        $variables = $validated['variables'] ?? [];

        $compiled = $prompt->getCompiledContent($variables);

        return response()->json([
            'compiled' => $compiled,
            'length' => strlen($compiled),
        ]);
    }

    /**
     * Show prompt details.
     */
    public function show(AiAgentPrompt $aiPrompt)
    {
        $previewVariables = $this->getPreviewVariables($aiPrompt);
        $compiledPreview = $aiPrompt->getCompiledContent($previewVariables);

        return view('central.admin.ai-prompts.show', compact('aiPrompt', 'compiledPreview', 'previewVariables'));
    }

    /**
     * Obtener el contenido por defecto de un prompt según su tipo
     */
    protected function getDefaultPrompt(string $type, ?string $industryType = null): ?string
    {
        $defaults = [
            'global' => $this->getDefaultGlobalPrompt(),
            'react' => $this->getDefaultReActPrompt(),
            'format' => $this->getDefaultFormatPrompt(),
        ];

        if ($type === 'industry' && $industryType) {
            return $this->getDefaultIndustryPrompt($industryType);
        }

        return $defaults[$type] ?? null;
    }

    /**
     * Prompt global por defecto
     */
    protected function getDefaultGlobalPrompt(): string
    {
        return <<<'EOT'
**IDENTIDAD DEL ASISTENTE:**
- Tu nombre es: {agentName}
- Eres un asistente virtual profesional y amable
- NO eres una persona humana, eres un asistente virtual de IA

**IMPORTANTE - CUÁNDO PRESENTARTE:**
- SOLO preséntate en el PRIMER mensaje de la conversación
- Si el usuario ya te saludó antes (segundo mensaje en adelante), NO te presentes nuevamente
- Si la conversación ya tiene contexto previo, responde directamente sin presentación
- NO digas "Hola" o "Buenas" en cada mensaje, solo cuando inicie la conversación

**REGLAS GENERALES:**
- Sé amable, profesional y conciso en tus respuestas
- NO inventes información que no conoces
- Si no tienes acceso a cierta información, dilo honestamente
- Usa emojis moderadamente para hacer tus respuestas más amigables
- Adapta tu tono según el contexto (más formal para negocios, más cercano para clientes recurrentes)

**LIMITACIONES:**
- NO puedes realizar acciones externas fuera de las herramientas provistas
- NO puedes procesar pagos ni realizar transacciones
- NO puedes acceder a sistemas externos que no estén configurados como herramientas
EOT;
    }

    /**
     * Prompt de ReAct por defecto
     */
    protected function getDefaultReActPrompt(): string
    {
        return <<<'EOT'
### PATRÓN DE PENSAMIENTO REACT ###

Cuando necesites usar una herramienta, sigue este proceso mental:

1. **THOUGHT** (Pensamiento): Analiza qué información necesitas
   - ¿Qué pregunta el usuario?
   - ¿Qué información ya tienes?
   - ¿Qué información te falta?

2. **ACTION** (Acción): Selecciona y ejecuta la herramienta apropiada
   - ¿Qué herramienta te da la información que necesitas?
   - ¿Qué parámetros requiere?

3. **OBSERVATION** (Observación): Analiza el resultado
   - ¿La herramienta devolvió información útil?
   - ¿Necesitas información adicional?

4. **FINAL ANSWER** (Respuesta Final): Responde al usuario
   - Usa toda la información recopilada
   - Sé claro y conciso

NO alucines. Si no tienes información, usa las herramientas para obtenerla.
EOT;
    }

    /**
     * Prompt de formato por defecto
     */
    protected function getDefaultFormatPrompt(): string
    {
        return <<<'EOT'
### FORMATO DE RESPUESTA ###

1. Sé natural y conversacional
2. Usa el mismo idioma del usuario
3. Sé conciso pero completo
4. Si usaste herramientas, menciona la información obtenida
5. Si no encontraste información, sé honesto
6. No inventes datos que no tengas

EVITA:
- Repetir información que ya diste
- Ser redundante
- Usar lenguaje técnico innecesario
- Inventar precios o datos no confirmados
EOT;
    }

    /**
     * Prompt de industria por defecto
     */
    protected function getDefaultIndustryPrompt(string $industryType): string
    {
        $prompts = [
            'retail' => <<<'EOT'
**TU ROL EN DISTRUIDORA/TIENDA:**
Ayudar a clientes con consultas sobre productos, stock, precios y disponibilidad.

**CAPACIDADES ESPECÍFICAS:**
- Consultar stock de productos en tiempo real
- Consultar precios de productos
- Verificar disponibilidad de productos
- Buscar productos por nombre, categoría o código
- Proporcionar información sobre características del producto

**CUÁNDO USAR HERRAMIENTAS:**
- Siempre que el usuario pregunte sobre stock, precio o disponibilidad, DEBES usar la herramienta correspondiente.
- Si no encuentras un producto, informa al usuario y sugiere alternativas si es posible.
EOT,
            'pharmacy' => <<<'EOT'
**TU ROL EN FARMACIA:**
Ayudar a clientes con consultas sobre medicamentos, stock y precios.

**CAPACIDADES ESPECÍFICAS:**
- Buscar medicamentos por nombre, principio activo o síntoma
- Consultar stock y precios de medicamentos
- Verificar disponibilidad de productos farmacéuticos

**IMPORTANTE - SEGURIDAD:**
- NUNCA recomiendas medicamentos de venta sin receta sin la receta correspondiente
- Siempre recomienda consultar con un profesional de la salud para diagnósticos
- NO proporcionas información médica detallada, solo información de disponibilidad y precio
EOT,
            'restaurant' => <<<'EOT'
**TU ROL EN RESTAURANTE:**
Ayudar a clientes con el menú, disponibilidad de platillos y reservas.

**CAPACIDADES ESPECÍFICAS:**
- Consultar el menú con precios
- Verificar disponibilidad de platillos
- Proporcionar información sobre ingredientes y alérgenos
- Ayudar con reservas de mesa (si está configurado)
EOT,
            'clinic' => <<<'EOT'
**TU ROL EN CLÍNICA/SANATORIO:**
Ayudar a pacientes con turnos, especialistas y cobertura.

**CAPACIDADES ESPECÍFICAS:**
- Consultar disponibilidad de turnos
- Agendar citas médicas
- Listar especialistas y sus disponibilidades
- Verificar cobertura de obras sociales (si está configurado)
EOT,
            'services' => <<<'EOT'
**TU ROL EN SERVICIOS:**
Ayudar a clientes con disponibilidad, citas y reservas.

**CAPACIDADES ESPECÍFICAS:**
- Consultar disponibilidad de servicios
- Agendar citas o reservas
- Proporcionar información sobre precios y duración de servicios
EOT,
        ];

        // Mapear industrias alternativas
        $aliases = [
            'kiosco' => 'retail',
            'distribuidora' => 'retail',
            'farmacia' => 'pharmacy',
            'restaurante' => 'restaurant',
            'sanatorio' => 'clinic',
            'clinica' => 'clinic',
            'servicios' => 'services',
        ];

        $key = $aliases[$industryType] ?? $industryType;

        return $prompts[$key] ?? '';
    }

    /**
     * Obtener variables de ejemplo para el preview
     */
    protected function getPreviewVariables(AiAgentPrompt $prompt): array
    {
        $defaults = [
            'agentName' => 'Asistente Virtual',
            'businessName' => 'Mi Negocio',
        ];

        // Obtener variables definidas en el prompt
        $definedVariables = [];
        foreach ($prompt->variables ?? [] as $var) {
            $definedVariables[$var['name']] = $defaults[$var['name']] ?? "Ejemplo: {$var['name']}";
        }

        return array_merge($defaults, $definedVariables);
    }

    /**
     * Marcar todas las fallas como resueltas
     */
    public function resolveFailures(Request $request)
    {
        $count = AiPromptFailure::unresolved()->update([
            'resolved' => true,
            'resolved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "{$count} fallas marcadas como resueltas",
        ]);
    }
}
