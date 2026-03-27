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
        // Crear tabla solo si no existe
        if (!Schema::hasTable('ai_agent_templates')) {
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_agent_templates');
    }
};
