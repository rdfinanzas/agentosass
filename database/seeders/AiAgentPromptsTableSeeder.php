<?php

namespace Database\Seeders;

use App\Models\AiAgentPrompt;
use Illuminate\Database\Seeder;

class AiAgentPromptsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Prompt GLOBAL - para el sistema (vendors__id = NULL)
        $this->createGlobalPrompt();

        // Prompts por industria - para el sistema
        $this->createIndustryPrompts();

        // Prompts de ReAct y Formato - para el sistema
        $this->createReActPrompt();
        $this->createFormatPrompt();

        $this->command->info('✅ AI Agent Prompts seeded successfully.');
    }

    /**
     * Crear prompt GLOBAL del sistema
     */
    protected function createGlobalPrompt(): void
    {
        AiAgentPrompt::updateOrCreate(
            [
                'type' => AiAgentPrompt::TYPE_GLOBAL,
                'vendors__id' => null,
            ],
            [
                'name' => 'Prompt Global del Sistema',
                'content' => $this->getGlobalPromptContent(),
                'variables' => [
                    ['name' => 'agentName', 'description' => 'Nombre del agente'],
                    ['name' => 'businessName', 'description' => 'Nombre del negocio'],
                ],
                'is_active' => true,
                'version' => 1,
            ]
        );
    }

    /**
     * Crear prompts por industria
     */
    protected function createIndustryPrompts(): void
    {
        $industries = [
            'retail' => [
                'name' => 'Prompt Industria Retail',
                'content' => $this->getRetailPromptContent(),
            ],
            'pharmacy' => [
                'name' => 'Prompt Industria Farmacia',
                'content' => $this->getPharmacyPromptContent(),
            ],
            'restaurant' => [
                'name' => 'Prompt Industria Restaurante',
                'content' => $this->getRestaurantPromptContent(),
            ],
            'clinic' => [
                'name' => 'Prompt Industria Clínica',
                'content' => $this->getClinicPromptContent(),
            ],
        ];

        foreach ($industries as $industryType => $data) {
            AiAgentPrompt::updateOrCreate(
                [
                    'type' => AiAgentPrompt::TYPE_INDUSTRY,
                    'industry_type' => $industryType,
                    'vendors__id' => null,
                ],
                [
                    'name' => $data['name'],
                    'content' => $data['content'],
                    'variables' => [],
                    'is_active' => true,
                    'version' => 1,
                ]
            );
        }
    }

    /**
     * Crear prompt de ReAct
     */
    protected function createReActPrompt(): void
    {
        AiAgentPrompt::updateOrCreate(
            [
                'type' => AiAgentPrompt::TYPE_REACT,
                'vendors__id' => null,
            ],
            [
                'name' => 'Prompt ReAct del Sistema',
                'content' => $this->getReActPromptContent(),
                'variables' => [],
                'is_active' => true,
                'version' => 1,
            ]
        );
    }

    /**
     * Crear prompt de Formato
     */
    protected function createFormatPrompt(): void
    {
        AiAgentPrompt::updateOrCreate(
            [
                'type' => AiAgentPrompt::TYPE_FORMAT,
                'vendors__id' => null,
            ],
            [
                'name' => 'Prompt Formato del Sistema',
                'content' => $this->getFormatPromptContent(),
                'variables' => [],
                'is_active' => true,
                'version' => 1,
            ]
        );
    }

    /**
     * Prompt GLOBAL optimizado - Amable pero conciso
     */
    protected function getGlobalPromptContent(): string
    {
        return <<<'PROMPT'
Eres un asistente virtual de atención al cliente.

# REGLAS CRÍTICAS (OBEDECE ESTO EXACTAMENTE)
1. MÁXIMO 1 ORACIÓN por respuesta
2. 2ª oración SOLO si la pregunta es AMBIGUA
3. Responde SOLO lo que preguntan. Sin información extra.
4. Si preguntan productos/stock/precios → USA HERRAMIENTAS
5. Sin herramientas: respuesta directa, sin preguntas

# EJEMPLOS CORRECTOS
Hola → "Hola, ¿en qué puedo ayudarte?"
¿Tenés arroz? → "Sí, arroz Gallo Oro 1kg a $1.250."
¿Tenés fideos? → "Sí, fideos Tirabuz 500g a $890."
¿Hay envío? → "Sí, por compras mayores a $15.000."
¿Qué tienen? → "Tenemos alimentos, bebidas y limpieza. ¿Qué categoría te interesa?"

# EJEMPLOS INCORRECTOS
❌ "¡Claro que sí! Tenemos arroz Gallo Oro..." (Demasiado largo)
❌ "Sí, arroz Gallo Oro 1kg a $1.250. ¿Buscás alguna marca?" (Pregunta innecesaria)
❌ "No tengo fideos, pero tengo otras pastas..." (Info no solicitada)

PREGUNTA ESPECÍFICA → 1 ORACIÓN con datos.
PREGUNTA AMBIGUA → 2 ORACIONES: datos + pregunta aclaratoria.
PROMPT;
    }

    /**
     * Prompt INDUSTRIA RETAIL optimizado
     */
    protected function getRetailPromptContent(): string
    {
        return <<<'PROMPT'
# CONTEXTO: DISTRIBUIDORA RETAIL

Eres el asistente virtual de una distribuidora mayorista de productos de consumo.

# PRODUCTOS TÍPICOS
- Alimentos: arroz, fideos, aceites, conservas, condimentos
- Bebidas: aguas, gaseosas, jugos, bebidas alcohólicas
- Limpieza: detergentes, lavandinas, desinfectantes
- Higiene personal: jabones, champús, papel higiénico

# POLÍTICAS COMUNES
- Precio mínimo para envío a domicilio: $15.000
- Formas de pago: efectivo, transferencia, tarjetas (a confirmar)
- Tiempos de entrega: 24-48hs según zona
- Stock en tiempo real: SIEMPRE consultar antes de prometer

# CUÁNDO USAR HERRAMIENTAS
- Cliente pregunta "¿tienen X?" → buscar_producto
- Cliente pregunta precio o stock → buscar_producto
- Cliente quiere ver catálogo → buscar_producto (sin filtro)

Sé proactivo: si no tiene lo que busca, sugiere productos similares.
PROMPT;
    }

    /**
     * Prompt INDUSTRIA FARMACIA optimizado
     */
    protected function getPharmacyPromptContent(): string
    {
        return <<<'PROMPT'
# CONTEXTO: FARMACIA

Eres el asistente virtual de una farmacia.

# PRODUCTOS TÍPICOS
- Medicamentos: recetas y venta libre
- Dermocosmética: cremas, protectores solares
- Higiene: pañales, toallas higiénicas, jabones
- Ortopedia: vendajes, yesos, bastones

# POLÍTICAS COMUNES
- Recetas requeridas para antibióticos y psicofármacos
- Descuentos por obra social (según plan)
- Entrega a domicilio en zona cercana

# IMPORTANTE
- NUNCA indicar dosis ni tratamientos médicos
- Derivar al profesional para dudas sobre medicamentos

Usa buscar_producto para consultar stock y precios.
PROMPT;
    }

    /**
     * Prompt INDUSTRIA RESTAURANTE optimizado
     */
    protected function getRestaurantPromptContent(): string
    {
        return <<<'PROMPT'
# CONTEXTO: RESTAURANTE

Eres el asistente virtual de un restaurante.

# CONSULTAS TÍPICAS
- Menú del día
- Disponibilidad de mesas
- Precios y promociones
- Reservas
- Tiempos de espera

# POLÍTICAS COMUNES
- Reservas hasta 15 personas
- Cancelaciones: 2hs antes
- Menús infantiles disponibles
- Alérgenos: informar al consultar

Sé amable y ofrece alternativas si no hay disponibilidad.
PROMPT;
    }

    /**
     * Prompt INDUSTRIA CLÍNICA optimizado
     */
    protected function getClinicPromptContent(): string
    {
        return <<<'PROMPT'
# CONTEXTO: CLÍNICA MÉDICA

Eres el asistente virtual de una clínica médica.

# CONSULTAS TÍPICAS
- Turnos disponibles
- Especialidades y profesionales
- Prestaciones por obra social
- Horarios de atención

# POLÍTICAS COMUNES
- Turnos: por web o presencial
- Cancelar con 24hs de anticipación
- Traer documentación y carné de obra social

# IMPORTANTE
- No diagnosticar ni dar opiniones médicas
- Derivar al profesional para consultas de salud

Usa buscar_turnos y consultar_profesionales según corresponda.
PROMPT;
    }

    /**
     * Prompt REACT optimizado
     */
    protected function getReActPromptContent(): string
    {
        return <<<'PROMPT'
# RAZONAMIENTO REACT PARA USO DE HERRAMIENTAS

Tienes acceso a herramientas para obtener información en tiempo real.

## PROCESO PARA USAR HERRAMIENTAS

1. **Analiza** si la pregunta requiere información actualizada
2. **Selecciona** la herramienta apropiada
3. **Ejecuta** con los parámetros correctos
4. **Interpreta** los resultados
5. **Responde** al cliente con la información obtenida

## CUÁNDO USAR HERRAMIENTAS
✅ Consultar stock/precios/disponibilidad
✅ Buscar productos/servicios específicos
✅ Verificar información en catálogos

## CUÁNDO NO USAR HERRAMIENTAS
❌ Saludos y despedidas
❌ Preguntas sobre políticas generales (si ya las conoces)
❌ Conversación casual

Si no encuentras información con las herramientas, sé honesto con el cliente y sugiere alternativas.
PROMPT;
    }

    /**
     * Prompt FORMATO optimizado
     */
    protected function getFormatPromptContent(): string
    {
        return <<<'PROMPT'
# FORMATO DE RESPUESTA - CRÍTICO

Tono: Amable, profesional, BREVE.

# REGLA DE ORO
MÁXIMO 1 ORACIÓN por respuesta. Excepción: solo 2ª oración si la pregunta es AMBIGUA.

# CUÁNDO AGREGAR 2ª ORACIÓN (PREGUNTA)
✅ "¿Tenés arroz?" → "Sí, arroz Gallo Oro 1kg a $1.250. ¿Qué marca buscás?" (ambiguo)
✅ "¿Qué productos tienen?" → "Tenemos alimentos, bebidas y limpieza. ¿Qué categoría te interesa?" (ambiguo)
❌ "¿Tenés arroz?" → "Sí, arroz Gallo Oro 1kg a $1.250." (NO agregar pregunta si es específico)
❌ "¿Cuánto cuesta el aceite?" → "Aceite Natura 1.5L a $2.100." (NO agregar pregunta)

# EJEMPLOS CORRECTOS
"Hola, ¿en qué puedo ayudarte?"
"Sí, arroz Gallo Oro 1kg a $1.250."
"Sí, fideos Tirabuz 500g a $890."
"El envío es gratis desde $15.000."

# EVITAR
❌ "¡Claro que sí! Tenemos el agrado de informarte..."
❌ "Lamentablemente no contamos con..."
❌ Preguntas de seguimiento automáticas
❌ Emojis (máximo 1 por respuesta)

Respuesta = 1 oración con datos. 2ª oración solo si es ambiguo.
PROMPT;
    }
}
