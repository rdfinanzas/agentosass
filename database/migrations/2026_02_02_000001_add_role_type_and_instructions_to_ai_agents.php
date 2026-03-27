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
        Schema::table('ai_agents', function (Blueprint $table) {
            // Role type: Define la especialización del agente
            // 'general' mantiene compatibilidad con el sistema actual
            $table->enum('role_type', [
                'support',
                'sales',
                'accountant',
                'purchasing',
                'logistics',
                'general'
            ])->default('general')->after('industry_type');

            // Custom instructions: Lo que escribe el usuario en lenguaje natural
            $table->text('custom_instructions_raw')->nullable()->after('system_prompt');

            // Custom instructions optimized: La versión mejorada por la IA
            $table->text('custom_instructions_optimized')->nullable()->after('custom_instructions_raw');

            // Fallback config: Configuración de herramientas por defecto
            $table->json('fallback_config')->nullable()->after('custom_instructions_optimized');

            // Prompt layers config: Configuración de capas de prompts a usar
            $table->json('prompt_layers_config')->nullable()->after('fallback_config');

            // Optimization version: Versión de la optimización de instrucciones
            $table->unsignedInteger('optimization_version')->default(0)->after('prompt_layers_config');

            // Optimization metadata: Metadata sobre la optimización
            $table->json('optimization_metadata')->nullable()->after('optimization_version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropColumn([
                'role_type',
                'custom_instructions_raw',
                'custom_instructions_optimized',
                'fallback_config',
                'prompt_layers_config',
                'optimization_version',
                'optimization_metadata'
            ]);
        });
    }
};
