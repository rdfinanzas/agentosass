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
            // Campo para guardar el prompt optimizado por IA
            $table->text('optimized_system_prompt')->nullable()->after('prompt_layers_config');

            // Metadata de la optimización del prompt (tokens originales, optimizados, fecha, etc.)
            $table->json('prompt_optimization_metadata')->nullable()->after('optimized_system_prompt');

            // NOTA: No se puede crear índice directo en JSON en MySQL
            // Usar generated columns o full-text search si se necesita indexar
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropColumn(['optimized_system_prompt', 'prompt_optimization_metadata']);
        });
    }
};
