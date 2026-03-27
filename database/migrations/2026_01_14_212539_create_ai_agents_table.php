<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tabla principal de Agentes de IA
        Schema::create('ai_agents', function (Blueprint $table) {
            $table->unsignedInteger('id')->autoIncrement()->primary();
            $table->unsignedInteger('vendors__id')->nullable();
            $table->string('uid', 50)->unique();
            $table->string('name'); // Nombre del agente (ej: "Farmacia Bot", "Sanatorio Asistente")

            // Tipo de industria/negocio
            $table->enum('industry_type', [
                'pharmacy',      // Farmacia
                'clinic',        // Clínica/Sanatorio
                'retail',        // Tienda/Retail
                'restaurant',    // Restaurante
                'logistics',     // Logística
                'services',      // Servicios generales
                'custom'         // Personalizado
            ])->default('custom');

            // Configuración del Agente
            $table->text('system_prompt')->nullable(); // Prompt del sistema con reglas del agente
            $table->string('model')->default('deepseek-chat'); // Modelo a usar
            $table->enum('provider', ['deepseek', 'openai', 'anthropic', 'groq', 'custom'])->default('deepseek');
            $table->json('model_config')->nullable(); // Configuración adicional del modelo (temperature, max_tokens, etc.)

            // Estado del agente
            $table->boolean('is_active')->default(false);
            $table->boolean('is_template')->default(false); // Si es una plantilla predefinida
            $table->unsignedInteger('status')->default(1); // 1=active, 0=inactive

            // Configuración de Tools (Function Calling)
            $table->json('enabled_tools')->nullable(); // Tools habilitadas: ["check_stock", "book_appointment"]

            // Límites y configuración
            $table->unsignedInteger('max_tokens_per_request')->default(4000);
            $table->unsignedInteger('temperature')->default(7); // 0-10 para DeepSeek
            $table->unsignedInteger('requests_per_minute')->default(60);

            // Timestamps y soft deletes
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');

            // Índices
            $table->index(['vendors__id', 'is_active']);
            $table->index('industry_type');
            $table->index('is_template');
        });

        // Tabla de Herramientas (Tools) para Function Calling
        Schema::create('ai_agent_tools', function (Blueprint $table) {
            $table->unsignedInteger('id')->autoIncrement()->primary();
            $table->unsignedInteger('ai_agents__id')->nullable();
            $table->string('uid', 50)->unique();
            $table->string('name'); // Nombre de la herramienta: check_stock, book_appointment
            $table->string('display_name'); // Nombre para mostrar: "Consultar Stock"
            $table->text('description')->nullable(); // Descripción para la IA

            // Tipo de herramienta
            $table->enum('tool_type', [
                'external_api',     // Llama a API externa del cliente
                'database_query',   // Consulta a la base de datos local
                'internal_function', // Función interna de Laravel
                'composite'         // Herramienta compuesta (múltiples acciones)
            ])->default('external_api');

            // Configuración de la API externa (si aplica)
            $table->string('external_api_url')->nullable();
            $table->string('external_api_method', 10)->default('GET'); // GET, POST, PUT, DELETE
            $table->text('external_api_headers')->nullable(); // JSON con headers adicionales
            $table->text('external_api_body_template')->nullable(); // Template para el body
            $table->text('external_api_mapping')->nullable(); // Mapeo de respuesta

            // Parámetros de la herramienta (schema JSON para Prism)
            $table->json('parameters_schema')->nullable();

            // Configuración de caché
            $table->unsignedInteger('cache_ttl')->nullable(); // Tiempo de caché en segundos
            $table->string('cache_key_prefix')->nullable();

            // Estado
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('status')->default(1);

            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('ai_agents__id')->references('id')->on('ai_agents')->onDelete('cascade');

            // Índices
            $table->index(['ai_agents__id', 'is_active']);
            $table->index('tool_type');
        });

        // Tabla de Conversaciones con Agentes
        Schema::create('ai_agent_conversations', function (Blueprint $table) {
            $table->unsignedInteger('id')->autoIncrement()->primary();
            $table->unsignedInteger('ai_agents__id');
            $table->unsignedInteger('vendors__id');
            $table->unsignedInteger('contacts__id')->nullable(); // Si está asociado a un contacto de WhatsApp
            $table->string('uid', 50)->unique();
            $table->string('session_id', 100)->nullable(); // ID de sesión único

            // Metadatos de la conversación
            $table->string('title')->nullable(); // Título auto-generado
            $table->text('summary')->nullable(); // Resumen de la conversación
            $table->json('metadata')->nullable(); // Datos adicionales

            // Estadísticas
            $table->unsignedInteger('message_count')->default(0);
            $table->unsignedInteger('tool_call_count')->default(0); // Cantidad de tools ejecutadas
            $table->unsignedInteger('total_tokens_used')->default(0);

            // Estado
            $table->enum('status', ['active', 'archived', 'completed'])->default('active');
            $table->timestamp('last_message_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('ai_agents__id')->references('id')->on('ai_agents')->onDelete('cascade');
            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            $table->foreign('contacts__id')->references('_id')->on('contacts')->onDelete('set null');

            // Índices
            $table->index(['ai_agents__id', 'status']);
            $table->index(['vendors__id', 'created_at']);
            $table->index('session_id');
        });

        // Tabla de Mensajes de Conversaciones
        Schema::create('ai_agent_messages', function (Blueprint $table) {
            $table->unsignedInteger('id')->autoIncrement()->primary();
            $table->unsignedInteger('ai_agent_conversations__id');
            $table->string('uid', 50)->unique();

            // Contenido del mensaje
            $table->enum('role', ['system', 'user', 'assistant', 'tool'])->default('user');
            $table->text('content')->nullable(); // Contenido texto
            $table->json('tool_calls')->nullable(); // Tools que se llamaron
            $table->json('tool_results')->nullable(); // Resultados de las tools

            // Metadatos del mensaje
            $table->string('model_used')->nullable();
            $table->unsignedInteger('tokens_used')->default(0);
            $table->unsignedInteger('completion_time_ms')->nullable(); // Tiempo de generación

            // Feedback y análisis
            $table->text('user_feedback')->nullable();
            $table->json('analytics')->nullable();

            $table->timestamp('created_at')->useCurrent();

            // Foreign keys
            $table->foreign('ai_agent_conversations__id')->references('id')->on('ai_agent_conversations')->onDelete('cascade');

            // Índices
            $table->index(['ai_agent_conversations__id', 'created_at']);
            $table->index('role');
        });

        // Tabla de Logs de Ejecución de Tools (para auditoría y debugging)
        Schema::create('ai_agent_tool_logs', function (Blueprint $table) {
            $table->unsignedInteger('id')->autoIncrement()->primary();
            $table->unsignedInteger('ai_agent_tools__id');
            $table->unsignedInteger('ai_agents__id');
            $table->unsignedInteger('vendors__id');
            $table->string('uid', 50)->unique();

            // Detalles de la ejecución
            $table->json('parameters')->nullable(); // Parámetros enviados
            $table->text('request_body')->nullable(); // Body enviado a la API
            $table->text('response_body')->nullable(); // Respuesta recibida
            $table->unsignedInteger('http_status_code')->nullable(); // Status code HTTP

            // Métricas
            $table->unsignedInteger('execution_time_ms')->nullable();
            $table->boolean('success')->default(true);
            $table->text('error_message')->nullable();

            // Cache info
            $table->boolean('was_cached')->default(false);
            $table->string('cache_key')->nullable();

            $table->timestamp('executed_at')->useCurrent();

            // Foreign keys
            $table->foreign('ai_agent_tools__id')->references('id')->on('ai_agent_tools')->onDelete('cascade');
            $table->foreign('ai_agents__id')->references('id')->on('ai_agents')->onDelete('cascade');
            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');

            // Índices
            $table->index(['ai_agent_tools__id', 'executed_at']);
            $table->index(['vendors__id', 'executed_at']);
            $table->index('success');
        });

        // Tabla de Plantillas Predefinidas de Agentes
        Schema::create('ai_agent_templates', function (Blueprint $table) {
            $table->unsignedInteger('id')->autoIncrement()->primary();
            $table->string('uid', 50)->unique();
            $table->string('name');
            $table->string('slug')->unique(); // slug para URL

            // Categorización
            $table->enum('industry_type', [
                'pharmacy', 'clinic', 'retail', 'restaurant', 'logistics', 'services', 'custom'
            ]);
            $table->string('category')->nullable(); // Sub-categoría

            // Configuración del template
            $table->text('system_prompt');
            $table->text('description')->nullable(); // Descripción del template
            $table->json('default_tools')->nullable(); // Tools por defecto
            $table->json('model_config')->nullable();

            // Metadata
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->json('features')->nullable(); // Características destacadas
            $table->json('example_conversations')->nullable(); // Ejemplos de uso

            // Orden y visibilidad
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            // Índices
            $table->index(['industry_type', 'is_active']);
            $table->index('is_featured');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_agent_templates');
        Schema::dropIfExists('ai_agent_tool_logs');
        Schema::dropIfExists('ai_agent_messages');
        Schema::dropIfExists('ai_agent_conversations');
        Schema::dropIfExists('ai_agent_tools');
        Schema::dropIfExists('ai_agents');
    }
};
