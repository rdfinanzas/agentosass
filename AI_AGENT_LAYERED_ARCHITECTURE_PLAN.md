Plan de Implementación: Arquitectura de Agentes en Capas y Herramientas por Defecto
Este documento detalla los pasos técnicos para transformar el sistema actual en un ecosistema de agentes inteligentes con arquitectura de prompts en capas y herramientas de fallback integradas.

Fase 1: Base de Datos
1.1 Modificar ai_agents
Agregar campos para soportar la especialización y la optimización de instrucciones.

Comando: php artisan make:migration upgrade_ai_agents_table_for_layers

Schema::table('ai_agents', function (Blueprint $table) {
    // Rol del agente (más allá de la industria)
    $table->enum('role_type', ['general', 'sales', 'support', 'accountant', 'purchaser'])
          ->default('general')
          ->after('industry_type');
    // Instrucciones (Raw vs Optimizado)
    $table->text('custom_instructions_raw')->nullable()->after('system_prompt');
    $table->text('custom_instructions_optimized')->nullable()->after('custom_instructions_raw');
    
    // Configuración de fallbacks (JSON)
    $table->json('fallback_config')->nullable()->after('custom_instructions_optimized');
});
1.2 Crear Tabla ai_appointments (QuickSchedule)
Para agentes que necesitan agendar citas sin API externa.

Comando: php artisan make:migration create_ai_appointments_table

Schema::create('ai_appointments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('ai_agent_id')->constrained()->onDelete('cascade');
    $table->unsignedBigInteger('contact_id')->nullable(); // Cliente
    $table->dateTime('starts_at');
    $table->dateTime('ends_at')->nullable();
    $table->text('reason')->nullable();
    $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed'])->default('pending');
    $table->text('notes')->nullable(); // Notas internas del agente
    $table->timestamps();
    
    // Índices para búsquedas rápidas de disponibilidad
    $table->index(['ai_agent_id', 'starts_at']);
});
1.3 Crear Tabla ai_quick_orders (QuickOrder)
Para toma de pedidos rápida sin integración compleja.

Comando: php artisan make:migration create_ai_quick_orders_table

Schema::create('ai_quick_orders', function (Blueprint $table) {
    $table->id();
    $table->foreignId('ai_agent_id')->constrained()->onDelete('cascade');
    $table->unsignedBigInteger('contact_id')->nullable();
    $table->text('status_summary')->nullable(); // Resumen generado por IA
    $table->json('items_extracted'); // [{product: 'x', qty: 1}, ...]
    $table->decimal('estimated_total', 10, 2)->nullable();
    $table->enum('status', ['new', 'processing', 'completed', 'cancelled'])->default('new');
    $table->string('delivery_address')->nullable();
    $table->timestamps();
});
Fase 2: Servicios Principales (Backend)
2.1 PromptBuilderService
Responsable de construir el "Layered Cake" del prompt del sistema.

Método: buildSystemPrompt(AiAgent $agent, Contact $contact)
Lógica:
Cargar Prompt Base (Capa 0).
Append Capa Rol (Sales/Support).
Append Capa Industria.
Append Contexto Empresa (Knowledge Base).
Append Definición de Herramientas disponibles.
Append custom_instructions_optimized (Capa Instrucciones).
2.2 DefaultToolsService
Implementación de lógica de negocio para las herramientas por defecto.

checkAvailability($agentId, $date): Consulta en ai_appointments.
createAppointment($agentId, $data): Inserta en ai_appointments.
createQuickOrder($agentId, $data): Inserta en ai_quick_orders y dispara notificación.
2.3 IndustryToolService (Upgrade)
Modificar para que actúe como Router.

Antes: Solo buscaba APIs.
Ahora:
executeTool($toolName)
:
¿Existe configuración API Externa para $toolName? -> Si: ExternalApiService.
¿Existe Google Sheet? -> Si: GoogleSheetService.
¿Existe Excel Local? -> Si: ExcelService.
FALLBACK: ¿Es una herramienta estándar (agendar, pedir)? -> Si: DefaultToolsService.
2.4 AiInstructionOptimizerService
Servicio que llama a la IA para mejorar las instrucciones del usuario.

optimize($rawInstructions) -> Devuelve JSON con { optimized_text, explanation }.
Fase 3: Frontend (Configuración Inteligente)
3.1 Vista de Configuración (
ai-agent-config.blade.php
)
Agregar selector de Role Type.
Agregar campo Instrucciones Personalizadas.
Botón Mágico: "Optimizar Instrucciones con IA".
Modal de Confirmación: Muestra el "Antes" vs "Después" de las instrucciones.
Fase 4: Integración en Workflow
4.1 
WorkflowOrchestratorService
Refactorizar para eliminar los switches rígidos.

executeStep():
Construir prompt con PromptBuilderService.
Llamar a AiAgentService->generateResponseWithToolLoop().
La IA decidirá si llama a herramientas o responde texto.
Eliminar lógica hardcoded de respuestas "Hola" o "Entendido".
Fase 5: Verificación
 Testear migración.
 Testear PromptBuilder generando prompts correctos.
 Verificar que DefaultToolsService guarde en DB.
 Probar flujo completo: Chat -> IA -> Tool (Fallback) -> DB -> Respuesta.