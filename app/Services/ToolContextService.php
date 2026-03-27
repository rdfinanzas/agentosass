<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiAgentTool;
use App\Models\AiAgentPrompt;
use App\Models\AiPromptFailure;

class ToolContextService
{
    /**
     * Indica si se deben leer los prompts de la base de datos
     * Si se desactiva, usa siempre los prompts hardcodeados
     */
    protected bool $useDatabasePrompts = true;

    /**
     * Si es true, hace fallback al hardcodeado si la BD falla
     * Si es false, lanza excepción si la BD falla (útil para debugging)
     */
    protected bool $allowFallback = true;
    /**
     * Enriches a tool's prompt with user description and data source context
     *
     * PRIORIZA VERSIÓN ENRIQUECIDA POR IA: Si la herramienta fue enriquecida por IA,
     * usa esa versión que está optimizada para que el LLM entienda mejor.
     *
     * @param AiAgentTool $tool The tool to enrich
     * @return string The enriched prompt for the AI
     */
    public function enrichToolPrompt(AiAgentTool $tool): string
    {
        $context = [];

        // 🔮 PRIORIDAD: Usar versión enriquecida por IA si existe
        if ($this->useAIEnrichedDescription($tool)) {
            \Log::info('🔮 Usando descripción enriquecida por IA', [
                'tool_id' => $tool->id,
                'tool_name' => $tool->name,
                'llm_name' => $tool->llm_name,
                'confidence' => $tool->enrichment_confidence,
            ]);

            // Usar nombre enriquecido si existe
            $toolName = $tool->llm_name ?? $tool->name;

            // Descripción enriquecida para el LLM
            $context[] = "**Descripción:** {$tool->llm_description}";

            // Cuándo usarla (versión enriquecida)
            if (!empty($tool->llm_when_to_use)) {
                $context[] = "\n**CUÁNDO USARLA:** {$tool->llm_when_to_use}";
            } else {
                $context[] = "\n**CUÁNDO USARLA:** " . $this->getWhenToUse($tool);
            }

            // Parámetros enriquecidos si existen
            if (!empty($tool->llm_parameters_context)) {
                $context[] = "\n**PARÁMETROS:**";
                // llm_parameters_context ya viene casteado como array desde el modelo
                $paramsContext = is_array($tool->llm_parameters_context)
                    ? $tool->llm_parameters_context
                    : json_decode($tool->llm_parameters_context, true);
                foreach ($paramsContext as $param => $desc) {
                    $context[] = "  - {$param}: {$desc}";
                }
            } else {
                // Fallback a schema original
                $this->addParametersFromSchema($context, $tool);
            }

            // Ejemplo de uso enriquecido
            if (!empty($tool->llm_usage_example)) {
                $context[] = "\n**EJEMPLO DE USO:** {$tool->llm_usage_example}";
            } else {
                $context[] = "\n**EJEMPLO DE USO:**";
                $context[] = $this->getToolUsageExample($tool);
            }

            // Sugerencias de mejora (para debug/admin)
            if (!empty($tool->enrichment_suggestions) && app()->environment('local')) {
                $context[] = "\n**💡 SUGERENCIAS DE MEJORA:**";
                foreach ($tool->enrichment_suggestions as $suggestion) {
                    $context[] = "  - {$suggestion}";
                }
            }

        } else {
            \Log::info('📋 Usando descripción original (no enriquecida)', [
                'tool_id' => $tool->id,
                'tool_name' => $tool->name,
                'has_llm_description' => !empty($tool->llm_description),
                'enrichment_enabled' => $tool->enrichment_enabled ?? true,
            ]);

            // VERSIÓN ORIGINAL: Sin enriquecimiento IA
            $context[] = "**Descripción:** {$tool->description}";

            // Cuándo usarla
            $context[] = "\n**CUÁNDO USARLA:** " . $this->getWhenToUse($tool);

            // Parámetros desde schema
            $this->addParametersFromSchema($context, $tool);

            // Contexto específico del usuario
            if (!empty($tool->user_description)) {
                $context[] = "\n**CONTEXTO ESPECÍFICO:**\n{$tool->user_description}";
            }

            // Ejemplo de uso
            $context[] = "\n**EJEMPLO DE USO:**";
            $context[] = $this->getToolUsageExample($tool);
        }

        // Fuente de datos (siempre útil, versión enriquecida o no)
        $dataSource = $this->getToolDataSource($tool);
        if ($dataSource) {
            $context[] = "\n**FUENTE DE DATOS:** {$dataSource['type']}";
            if (!empty($dataSource['details'])) {
                $context[] = "  " . implode("\n  ", $dataSource['details']);
            }
        }

        return implode("\n", $context);
    }

    /**
     * Verificar si se debe usar la descripción enriquecida por IA
     */
    protected function useAIEnrichedDescription(AiAgentTool $tool): bool
    {
        // Verificar que exista la descripción enriquecida
        if (empty($tool->llm_description)) {
            return false;
        }

        // Verificar que el enriquecimiento esté habilitado
        if (isset($tool->enrichment_enabled) && !$tool->enrichment_enabled) {
            return false;
        }

        // Verificar confianza mínima (solo usar si la confianza es >= 0.5)
        if (isset($tool->enrichment_confidence) && $tool->enrichment_confidence < 0.5) {
            return false;
        }

        return true;
    }

    /**
     * Agregar parámetros desde el schema JSON
     */
    protected function addParametersFromSchema(array &$context, AiAgentTool $tool): void
    {
        if (!empty($tool->parameters_schema)) {
            $schema = json_decode($tool->parameters_schema, true);
            if (isset($schema['properties'])) {
                $context[] = "\n**PARÁMETROS:**";
                foreach ($schema['properties'] as $name => $prop) {
                    $required = in_array($name, $schema['required'] ?? []);
                    $marker = $required ? ' (requerido)' : ' (opcional)';
                    $desc = is_object($prop) ? ($prop->description ?? 'Sin descripción') : ($prop['description'] ?? 'Sin descripción');
                    $context[] = "  - {$name}{$marker}: {$desc}";
                }
            }
        }
    }

    /**
     * Determinar cuándo usar una herramienta
     *
     * @param AiAgentTool $tool
     * @return string
     */
    protected function getWhenToUse(AiAgentTool $tool): string
    {
        $triggers = [
            'buscar_productos' => 'Cuando el usuario pregunte por productos, precios, stock o disponibilidad',
            'consultar_stock' => 'Cuando el usuario pregunte específicamente por stock o disponibilidad',
            'crear_pedido' => 'Cuando el usuario quiera realizar una compra o pedido',
            'consultar_precio' => 'Cuando el usuario pregunte por precios',
            'verificar_descuentos' => 'Cuando el usuario pregunte por promociones o descuentos',
            'buscar_turnos' => 'Cuando el usuario quiera agendar un turno o cita',
            'consultar_disponibilidad' => 'Cuando el usuario quiera verificar disponibilidad de un servicio',
        ];

        return $triggers[$tool->name] ?? "Cuando necesites información de {$tool->display_name}";
    }

    /**
     * Obtener ejemplo de uso de herramienta
     *
     * @param AiAgentTool $tool
     * @return string
     */
    protected function getToolUsageExample(AiAgentTool $tool): string
    {
        $examples = [
            'buscar_productos' => 'Usuario: "¿Tienen arroz?" → Uso: buscar_productos(query="arroz")',
            'consultar_stock' => 'Usuario: "¿Cuánto stock hay de fideos?" → Uso: consultar_stock(producto="fideos")',
            'crear_pedido' => 'Usuario: "Quiero 2kg de arroz" → Uso: crear_pedido(productos=[{name:"arroz",quantity:2}])',
            'buscar_turnos' => 'Usuario: "Quiero un turno para mañana" → Uso: buscar_turnos(fecha="mañana")',
        ];

        return $examples[$tool->name] ?? "Parámetros según schema";
    }

    /**
     * Builds the complete system prompt for an agent including all tool contexts
     *
     * SISTEMA DE PROMPTS POR CAPAS:
     * 1. Prompt Global (plataforma)
     * 2. Prompt de Industria (plataforma)
     * 3. Prompt de ReAct (patrón de pensamiento)
     * 4. Prompt del Vendor/Global Config
     * 5. Prompt del Cliente (system_prompt del agente)
     * 6. Contexto dinámico
     * 7. Descripción de herramientas
     * 8. Instrucciones de formato
     *
     * @param AiAgent $agent The AI agent
     * @return string The complete system prompt
     */
    public function buildAgentSystemPrompt(AiAgent $agent): string
    {
        $parts = [];
        $vendorId = $agent->vendors__id;

        // CAPA 1: Prompt Global (plataforma)
        $parts[] = $this->getGlobalPrompt($agent->name ?? 'Asistente', $vendorId);

        // CAPA 2: Prompt de Industria (plataforma)
        $parts[] = "\n" . $this->getIndustrySpecificPrompt($agent->industry_type, $vendorId);

        // CAPA 3: Prompt de ReAct (patrón de pensamiento)
        $parts[] = "\n" . $this->getReActPrompt($vendorId);

        // CAPA 4: Prompt del Vendor/Global Config (nuevo)
        $parts[] = "\n" . $this->getVendorGlobalPrompt($vendorId);

        // CAPA 5: Prompt del Cliente (system_prompt del agente)
        if (!empty($agent->system_prompt)) {
            $parts[] = "\n\n### INSTRUCCIONES ESPECÍFICAS DEL NEGOCIO ###\n";
            $parts[] = $agent->system_prompt;
        }

        // CAPA 6: Contexto dinámico (si hay)
        $parts[] = "\n" . $this->getDynamicContext($agent);

        // CAPA 7: Descripción de herramientas disponibles
        $parts[] = "\n" . $this->buildToolsDescription($agent);

        // CAPA 8: Instrucciones de formato de respuesta
        $parts[] = "\n" . $this->getResponseFormatInstructions($vendorId);

        return implode("\n", $parts);
    }

    /**
     * Prompt de ReAct - Patrón de pensamiento
     * Lee de la base de datos si está disponible, sino usa el hardcodeado
     *
     * @param int|null $vendorId ID del vendor para buscar prompt personalizado
     * @return string
     */
    protected function getReActPrompt(?int $vendorId = null): string
    {
        if ($this->useDatabasePrompts) {
            try {
                $prompt = AiAgentPrompt::getReact($vendorId);
                if ($prompt) {
                    \Log::info('📝 Prompt REACT cargado desde BD', [
                        'source' => 'database',
                        'prompt_id' => $prompt->id,
                        'version' => $prompt->version,
                        'vendor_id' => $vendorId ?? 'system',
                        'length' => strlen($prompt->content),
                    ]);
                    return $prompt->content;
                }

                // Registrar falla: prompt no encontrado
                \Log::warning('⚠️ Prompt REACT no encontrado en BD, usando fallback hardcodeado', [
                    'vendor_id' => $vendorId ?? 'system',
                ]);

                AiPromptFailure::logFailure(
                    'react',
                    AiPromptFailure::FAILURE_NOT_FOUND,
                    'Prompt ReAct no encontrado en base de datos',
                    null,
                    $vendorId,
                    null
                );

            } catch (\Exception $e) {
                \Log::error('❌ Error cargando prompt REACT desde BD', [
                    'error' => $e->getMessage(),
                    'vendor_id' => $vendorId ?? 'system',
                    'using_fallback' => $this->allowFallback,
                ]);

                // Registrar falla: error de base de datos
                AiPromptFailure::logFailure(
                    'react',
                    AiPromptFailure::FAILURE_DB_ERROR,
                    $e->getMessage(),
                    $e->getTraceAsString(),
                    $vendorId,
                    null
                );

                if (!$this->allowFallback) {
                    throw $e;
                }
            }
        }

        // Fallback al hardcodeado
        $fallback = $this->getDefaultReActPrompt();
        \Log::warning('⚠️ FALLBACK ACTIVADO: Prompt REACT usando hardcodeado', [
            'source' => 'hardcodeado',
            'length' => strlen($fallback),
            'reason' => 'database_prompt_unavailable',
        ]);
        return $fallback;
    }

    /**
     * Prompt de ReAct por defecto (hardcodeado como fallback)
     */
    protected function getDefaultReActPrompt(): string
    {
        return <<<PROMPT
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
PROMPT;
    }

    /**
     * 🔮 FASE 3: Obtener configuración global del vendor
     *
     * Lee la configuración global del vendor para prompts adicionales.
     * Busca en la tabla de settings del vendor.
     *
     * @param int $vendorId
     * @return string
     */
    protected function getVendorGlobalPrompt(int $vendorId): string
    {
        try {
            // Buscar en la tabla de settings del vendor
            // Nota: La tabla usa 'name' no 'key'
            $settings = \App\Models\VendorSettings::where('vendors__id', $vendorId)
                ->where('name', 'agent_global_prompt')
                ->first();

            if ($settings && !empty($settings->value)) {
                \Log::info('🔮 FASE 3: Prompt global del vendor encontrado', [
                    'vendor_id' => $vendorId,
                    'length' => strlen($settings->value),
                ]);

                return "\n\n### CONFIGURACIÓN GLOBAL DEL NEGOCIO ###\n{$settings->value}";
            }

            // Fallback: buscar configuración en el modelo del vendor
            $vendor = \App\Models\Vendor::find($vendorId);
            if ($vendor && !empty($vendor->agent_instructions)) {
                \Log::info('🔮 FASE 3: Instrucciones del vendor encontradas', [
                    'vendor_id' => $vendorId,
                    'length' => strlen($vendor->agent_instructions),
                ]);

                return "\n\n### CONFIGURACIÓN GLOBAL DEL NEGOCIO ###\n{$vendor->agent_instructions}";
            }

            return '';

        } catch (\Exception $e) {
            \Log::warning('⚠️ FASE 3: Error obteniendo prompt global del vendor', [
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * 🔮 FASE 3: Obtener contexto dinámico
     *
     * Incluye la base de conocimiento procesada por IA si está disponible.
     * Busca chunks relevantes basado en el contexto de la conversación.
     *
     * @param AiAgent $agent
     * @return string
     */
    protected function getDynamicContext(AiAgent $agent): string
    {
        try {
            // Verificar si el agente tiene base de conocimiento procesada
            if (empty($agent->knowledge_base_structured) || empty($agent->knowledge_enabled)) {
                return '';
            }

            $structured = $agent->knowledge_base_structured;
            $summary = $agent->knowledge_base_summary ?? '';

            // Si hay un resumen, usarlo como contexto dinámico
            if (!empty($summary)) {
                \Log::info('🔮 FASE 3: Base de conocimiento incluida', [
                    'agent_id' => $agent->id,
                    'quality_score' => $agent->knowledge_quality_score ?? 0,
                    'chunks_count' => $agent->knowledge_chunks_count ?? 0,
                    'summary_length' => strlen($summary),
                ]);

                $context = "\n\n### BASE DE CONOCIMIENTO DEL NEGOCIO ###\n";
                $context .= "**Resumen:** {$summary}\n";

                // Agregar información del negocio si existe
                if (!empty($structured['business_info'])) {
                    $businessInfo = $structured['business_info'];
                    $context .= "\n**Información del Negocio:**\n";

                    if (!empty($businessInfo['name'])) {
                        $context .= "- Nombre: {$businessInfo['name']}\n";
                    }
                    if (!empty($businessInfo['hours'])) {
                        $context .= "- Horarios: {$businessInfo['hours']}\n";
                    }
                    if (!empty($businessInfo['contact'])) {
                        $context .= "- Contacto: {$businessInfo['contact']}\n";
                    }
                    if (!empty($businessInfo['policies']) && is_array($businessInfo['policies'])) {
                        $context .= "- Políticas: " . implode(', ', $businessInfo['policies']) . "\n";
                    }
                }

                // Agregar categorías principales
                if (!empty($structured['categories']) && is_array($structured['categories'])) {
                    $context .= "\n**Categorías de Información:**\n";
                    foreach (array_slice($structured['categories'], 0, 5) as $category) {
                        $context .= "- {$category['name']}: {$category['content']}\n";
                    }
                }

                // Agregar FAQs si existen
                if (!empty($structured['faq']) && is_array($structured['faq'])) {
                    $context .= "\n**Preguntas Frecuentes:**\n";
                    foreach (array_slice($structured['faq'], 0, 5) as $faq) {
                        $context .= "- Q: {$faq['question']}\n";
                        $context .= "  A: {$faq['answer']}\n";
                    }
                }

                // Agregar advertencias de calidad si existen
                if (!empty($agent->knowledge_warnings) && is_array($agent->knowledge_warnings)) {
                    $context .= "\n**⚠️ Notas:**\n";
                    $context .= implode(', ', array_slice($agent->knowledge_warnings, 0, 3));
                }

                return $context;
            }

            return '';

        } catch (\Exception $e) {
            \Log::warning('⚠️ FASE 3: Error obteniendo contexto dinámico', [
                'agent_id' => $agent->id,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Instrucciones de formato de respuesta
     * Lee de la base de datos si está disponible, sino usa el hardcodeado
     *
     * @param int|null $vendorId ID del vendor para buscar prompt personalizado
     * @return string
     */
    protected function getResponseFormatInstructions(?int $vendorId = null): string
    {
        if ($this->useDatabasePrompts) {
            try {
                $prompt = AiAgentPrompt::getFormat($vendorId);
                if ($prompt) {
                    \Log::info('📝 Prompt FORMAT cargado desde BD', [
                        'source' => 'database',
                        'prompt_id' => $prompt->id,
                        'version' => $prompt->version,
                        'vendor_id' => $vendorId ?? 'system',
                        'length' => strlen($prompt->content),
                    ]);
                    return $prompt->content;
                }

                // Registrar falla: prompt no encontrado
                \Log::warning('⚠️ Prompt FORMAT no encontrado en BD, usando fallback hardcodeado', [
                    'vendor_id' => $vendorId ?? 'system',
                ]);

                AiPromptFailure::logFailure(
                    'format',
                    AiPromptFailure::FAILURE_NOT_FOUND,
                    'Prompt de formato no encontrado en base de datos',
                    null,
                    $vendorId,
                    null
                );

            } catch (\Exception $e) {
                \Log::error('❌ Error cargando prompt FORMAT desde BD', [
                    'error' => $e->getMessage(),
                    'vendor_id' => $vendorId ?? 'system',
                    'using_fallback' => $this->allowFallback,
                ]);

                // Registrar falla: error de base de datos
                AiPromptFailure::logFailure(
                    'format',
                    AiPromptFailure::FAILURE_DB_ERROR,
                    $e->getMessage(),
                    $e->getTraceAsString(),
                    $vendorId,
                    null
                );

                if (!$this->allowFallback) {
                    throw $e;
                }
            }
        }

        // Fallback al hardcodeado
        $fallback = $this->getDefaultResponseFormatInstructions();
        \Log::warning('⚠️ FALLBACK ACTIVADO: Prompt FORMAT usando hardcodeado', [
            'source' => 'hardcodeado',
            'length' => strlen($fallback),
            'reason' => 'database_prompt_unavailable',
        ]);
        return $fallback;
    }

    /**
     * Instrucciones de formato por defecto (hardcodeado como fallback)
     */
    protected function getDefaultResponseFormatInstructions(): string
    {
        return <<<PROMPT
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
PROMPT;
    }

    /**
     * Construir descripción de herramientas
     *
     * @param AiAgent $agent
     * @return string
     */
    protected function buildToolsDescription(AiAgent $agent): string
    {
        $tools = AiAgentTool::where('ai_agents__id', $agent->id)
            ->where('is_active', 1)
            ->get();

        if ($tools->isEmpty()) {
            return '';
        }

        $description = "\n\n=== HERRAMIENTAS DISPONIBLES ===\n\n";
        $description .= "Tienes acceso a las siguientes herramientas para consultar datos en tiempo real:\n\n";

        foreach ($tools as $index => $tool) {
            $description .= ($index + 1) . ". **{$tool->name}** ({$tool->display_name})\n";
            $description .= $this->enrichToolPrompt($tool);
            $description .= "\n---\n\n";
        }

        $description .= "=== INSTRUCCIONES DE USO ===\n";
        $description .= "1. Cuando el usuario pregunte sobre información específica (stock, precios, disponibilidad, etc.), ";
        $description .= "DEBES usar la herramienta correspondiente.\n";
        $description .= "2. NO INVENTES datos. Si no tienes la información, usa la herramienta antes de responder.\n";
        $description .= "3. Lee atentamente la descripción de cada herramienta para entender cómo funciona.\n";
        $description .= "4. Si una herramienta requiere parámetros específicos, pídele al usuario esos datos.\n";

        return $description;
    }

    /**
     * Prompt global aplicable a TODOS los agentes de cualquier industria
     * Lee de la base de datos si está disponible, sino usa el hardcodeado
     *
     * @param string $agentName Nombre del agente
     * @param int|null $vendorId ID del vendor para buscar prompt personalizado
     * @return string
     */
    protected function getGlobalPrompt(string $agentName, ?int $vendorId = null): string
    {
        if ($this->useDatabasePrompts) {
            try {
                $prompt = AiAgentPrompt::getGlobal($vendorId);
                if ($prompt) {
                    $compiled = $prompt->getCompiledContent(['agentName' => $agentName]);
                    \Log::info('📝 Prompt GLOBAL cargado desde BD', [
                        'source' => 'database',
                        'prompt_id' => $prompt->id,
                        'version' => $prompt->version,
                        'vendor_id' => $vendorId ?? 'system',
                        'length' => strlen($compiled),
                    ]);
                    return $compiled;
                }

                // Registrar falla: prompt no encontrado
                \Log::warning('⚠️ Prompt GLOBAL no encontrado en BD, usando fallback hardcodeado', [
                    'vendor_id' => $vendorId ?? 'system',
                ]);

                AiPromptFailure::logFailure(
                    'global',
                    AiPromptFailure::FAILURE_NOT_FOUND,
                    'Prompt global no encontrado en base de datos',
                    null,
                    $vendorId,
                    null,
                    ['agent_name' => $agentName]
                );

            } catch (\Exception $e) {
                \Log::error('❌ Error cargando prompt GLOBAL desde BD', [
                    'error' => $e->getMessage(),
                    'vendor_id' => $vendorId ?? 'system',
                    'using_fallback' => $this->allowFallback,
                ]);

                // Registrar falla: error de base de datos
                AiPromptFailure::logFailure(
                    'global',
                    AiPromptFailure::FAILURE_DB_ERROR,
                    $e->getMessage(),
                    $e->getTraceAsString(),
                    $vendorId,
                    null,
                    ['agent_name' => $agentName]
                );

                if (!$this->allowFallback) {
                    throw $e;
                }
            }
        }

        // Fallback al hardcodeado
        $fallback = $this->getDefaultGlobalPrompt($agentName);
        \Log::warning('⚠️ FALLBACK ACTIVADO: Prompt GLOBAL usando hardcodeado', [
            'source' => 'hardcodeado',
            'length' => strlen($fallback),
            'reason' => 'database_prompt_unavailable',
        ]);
        return $fallback;
    }

    /**
     * Prompt global por defecto (hardcodeado como fallback)
     */
    protected function getDefaultGlobalPrompt(string $agentName): string
    {
        return <<<EOT
**IDENTIDAD DEL ASISTENTE:**
- Tu nombre es: {$agentName}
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
     * Prompt específico por industria
     * Lee de la base de datos si está disponible, sino usa el hardcodeado
     *
     * @param string $industryType Tipo de industria
     * @param int|null $vendorId ID del vendor para buscar prompt personalizado
     * @return string
     */
    protected function getIndustrySpecificPrompt(string $industryType, ?int $vendorId = null): string
    {
        if ($this->useDatabasePrompts) {
            try {
                $prompt = AiAgentPrompt::getByIndustry($industryType, $vendorId);
                if ($prompt) {
                    \Log::info('📝 Prompt INDUSTRIA cargado desde BD', [
                        'source' => 'database',
                        'industry' => $industryType,
                        'prompt_id' => $prompt->id,
                        'version' => $prompt->version,
                        'vendor_id' => $vendorId ?? 'system',
                        'length' => strlen($prompt->content),
                    ]);
                    return $prompt->content;
                }

                // Registrar falla: prompt no encontrado
                \Log::warning('⚠️ Prompt INDUSTRIA no encontrado en BD, usando fallback hardcodeado', [
                    'industry' => $industryType,
                    'vendor_id' => $vendorId ?? 'system',
                ]);

                AiPromptFailure::logFailure(
                    'industry',
                    AiPromptFailure::FAILURE_NOT_FOUND,
                    "Prompt de industria '{$industryType}' no encontrado en base de datos",
                    null,
                    $vendorId,
                    $industryType
                );

            } catch (\Exception $e) {
                \Log::error('❌ Error cargando prompt INDUSTRIA desde BD', [
                    'error' => $e->getMessage(),
                    'industry' => $industryType,
                    'vendor_id' => $vendorId ?? 'system',
                    'using_fallback' => $this->allowFallback,
                ]);

                // Registrar falla: error de base de datos
                AiPromptFailure::logFailure(
                    'industry',
                    AiPromptFailure::FAILURE_DB_ERROR,
                    $e->getMessage(),
                    $e->getTraceAsString(),
                    $vendorId,
                    $industryType
                );

                if (!$this->allowFallback) {
                    throw $e;
                }
            }
        }

        // Fallback al hardcodeado
        $fallback = $this->getDefaultIndustryPrompt($industryType);
        \Log::warning('⚠️ FALLBACK ACTIVADO: Prompt INDUSTRIA usando hardcodeado', [
            'source' => 'hardcodeado',
            'industry' => $industryType,
            'length' => strlen($fallback),
            'reason' => 'database_prompt_unavailable',
        ]);
        return $fallback;
    }

    /**
     * Prompt por industria por defecto (hardcodeado como fallback)
     */
    protected function getDefaultIndustryPrompt(string $industryType): string
    {
        return match ($industryType) {
            'retail', 'kiosco', 'distribuidora' => <<<EOT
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
EOT
            ,
            'pharmacy', 'farmacia' => <<<EOT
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
EOT
            ,
            'restaurant', 'restaurante' => <<<EOT
**TU ROL EN RESTAURANTE:**
Ayudar a clientes con el menú, disponibilidad de platillos y reservas.

**CAPACIDADES ESPECÍFICAS:**
- Consultar el menú con precios
- Verificar disponibilidad de platillos
- Proporcionar información sobre ingredientes y alérgenos
- Ayudar con reservas de mesa (si está configurado)
EOT
            ,
            'clinic', 'sanatorio', 'clinica' => <<<EOT
**TU ROL EN CLÍNICA/SANATORIO:**
Ayudar a pacientes con turnos, especialistas y cobertura.

**CAPACIDADES ESPECÍFICAS:**
- Consultar disponibilidad de turnos
- Agendar citas médicas
- Listar especialistas y sus disponibilidades
- Verificar cobertura de obras sociales (si está configurado)
EOT
            ,
            'services', 'servicios' => <<<EOT
**TU ROL EN SERVICIOS:**
Ayudar a clientes con disponibilidad, citas y reservas.

**CAPACIDADES ESPECÍFICAS:**
- Consultar disponibilidad de servicios
- Agendar citas o reservas
- Proporcionar información sobre precios y duración de servicios
EOT
            ,
            default => '',
        };
    }

    /**
     * Get information about the tool's data source
     *
     * @param AiAgentTool $tool The tool
     * @return array|null Data source info
     */
    protected function getToolDataSource(AiAgentTool $tool): ?array
    {
        $toolConfig = $tool->external_api_config ?? [];

        // Check if it uses Google Sheets
        if (isset($toolConfig['gs_enabled']) && $toolConfig['gs_enabled'] == '1') {
            return [
                'type' => 'Google Sheets',
                'details' => [
                    'Hoja: ' . ($toolConfig['gs_sheet_name'] ?? 'No configurada'),
                    'Columna de búsqueda: ' . ($toolConfig['gs_search_column'] ?? 'A'),
                ],
            ];
        }

        // Check if it uses Excel Local
        if (isset($toolConfig['excel_enabled']) && $toolConfig['excel_enabled'] == '1') {
            return [
                'type' => 'Excel Local',
                'details' => [
                    'Archivo: ' . ($toolConfig['excel_file_name'] ?? 'No configurado'),
                    'Solo lectura: Sí',
                ],
            ];
        }

        // Check if it uses External API
        if (!empty($tool->external_api_url)) {
            return [
                'type' => 'API Externa',
                'details' => [
                    'URL: ' . $tool->external_api_url,
                    'Método: ' . ($tool->external_api_method ?? 'GET'),
                ],
            ];
        }

        return null;
    }

    /**
     * Get suggested descriptions for a given industry type
     *
     * @param string $industryType The industry type
     * @return array Array of suggested descriptions
     */
    public function getSuggestedDescriptions(string $industryType): array
    {
        $suggestions = [
            'pharmacy' => [
                'Buscar productos y verificar stock antes de responder.',
                'Para consultas de obra social, solo mencionar productos con cobertura.',
                'Si el producto no tiene stock, sugerir alternativas del mismo principio activo.',
                'Priorizar resultados genéricos si el cliente menciona precio.',
            ],
            'clinic' => [
                'Verificar disponibilidad del profesional antes de ofrecer turno.',
                'Recordar al paciente traer documentación previa si aplica.',
                'Para turnos pediátricos, verificar edad del paciente primero.',
                'Si el especialista no tiene disponibilidad, ofrecer fechas alternativas.',
            ],
            'retail' => [
                'Buscar productos y verificar stock antes de responder.',
                'Si hay promociones vigentes, mencionarlas al cliente.',
                'Para productos sin stock, sugerir productos similares.',
                'Priorizar resultados de la misma categoría si está disponible.',
            ],
            'restaurant' => [
                'Para consultas de menú, mencionar ingredientes alérgicos cuando aplique.',
                'Si el cliente menciona dietary restrictions, filtrar resultados.',
                'Para reservas grandes, mencionar que se requiere confirmación anticipada.',
                'Mencionar tiempo de espera estimado si es relevante.',
            ],
            'services' => [
                'Verificar disponibilidad antes de ofrecer cita.',
                'Recordar al cliente traer documentos necesarios.',
                'Para citas de seguimiento, verificar historial previo.',
                'Mencionar duración estimada de la cita si aplica.',
            ],
        ];

        return $suggestions[$industryType] ?? [
            'Proporcionar información precisa y concisa.',
            'Verificar disponibilidad antes de prometer.',
            'Ofrecer alternativas si no está disponible lo solicitado.',
            'Ser amable y profesional en todas las respuestas.',
        ];
    }

    /**
     * Validate data source compatibility with tool's operation type
     *
     * @param string $dataSource The data source type
     * @param string $operationType The operation type
     * @throws \Exception If not compatible
     */
    public function validateDataSourceForTool(string $dataSource, string $operationType): void
    {
        $allowedSources = [
            'read' => ['excel_local', 'google_sheets', 'external_api', 'database_query'],
            'write' => ['google_sheets', 'external_api', 'database_query'], // ❌ NO excel_local
            'both' => ['google_sheets', 'external_api', 'database_query'], // ❌ NO excel_local
        ];

        if (!in_array($dataSource, $allowedSources[$operationType] ?? [])) {
            $excelNotAllowed = ($dataSource === 'excel_local' && in_array($operationType, ['write', 'both']));

            throw new \Exception(
                "La fuente '{$dataSource}' no es compatible con herramientas de tipo '{$operationType}'. " .
                ($excelNotAllowed
                    ? "Excel Local es SOLO para consultas (lectura). Para agendar/actualizar datos, usa Google Sheets o API."
                    : "Usa Google Sheets, API o Base de Datos.")
            );
        }
    }
}
