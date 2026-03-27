<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Establecer role_type='general' para todos los agentes existentes
        DB::statement("
            UPDATE ai_agents
            SET role_type = 'general'
            WHERE role_type IS NULL OR role_type = ''
        ");

        // Copiar system_prompt a custom_instructions_raw para que los usuarios
        // puedan re-optimizar si lo desean
        DB::statement("
            UPDATE ai_agents
            SET custom_instructions_raw = system_prompt
            WHERE custom_instructions_raw IS NULL
              AND system_prompt IS NOT NULL
              AND system_prompt != ''
        ");

        // Inicializar fallback_config vacío para agentes que no lo tienen
        DB::statement("
            UPDATE ai_agents
            SET fallback_config = JSON_OBJECT(
                'quick_schedule', false,
                'quick_order', false,
                'internal_knowledge', false
            )
            WHERE fallback_config IS NULL
        ");

        // Inicializar prompt_layers_config con las capas por defecto
        DB::statement("
            UPDATE ai_agents
            SET prompt_layers_config = JSON_OBJECT(
                'layers', JSON_ARRAY(0, 1, 2, 3, 4, 5),
                'custom_overrides', JSON_OBJECT()
            )
            WHERE prompt_layers_config IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No podemos revertir los datos fácilmente, pero al menos
        // podemos limpiar los campos que agregamos
        DB::statement("
            UPDATE ai_agents
            SET role_type = NULL
            WHERE role_type = 'general'
        ");

        DB::statement("
            UPDATE ai_agents
            SET custom_instructions_raw = NULL
        ");

        DB::statement("
            UPDATE ai_agents
            SET fallback_config = NULL
        ");

        DB::statement("
            UPDATE ai_agents
            SET prompt_layers_config = NULL
        ");
    }
};
