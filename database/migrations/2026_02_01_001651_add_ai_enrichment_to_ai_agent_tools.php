<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Agrega campos para almacenar la versión enriquecida de las herramientas
     * por IA, que se usa para que el LLM entienda mejor cuándo usar cada herramienta.
     */
    public function up(): void
    {
        Schema::table('ai_agent_tools', function (Blueprint $table) {
            // Versión enriquecida para el LLM (generada por IA)
            $table->text('llm_description')->nullable()->after('custom_fields');
            $table->string('llm_name', 100)->nullable()->after('llm_description');

            // Contexto de uso generado por IA
            $table->text('llm_when_to_use')->nullable()->after('llm_name');
            $table->text('llm_usage_example')->nullable()->after('llm_when_to_use');

            // Contexto de parámetros enriquecido
            $table->json('llm_parameters_context')->nullable()->after('llm_usage_example');

            // Metadatos del enriquecimiento
            $table->decimal('enrichment_confidence', 3, 2)->default(0)->after('llm_parameters_context');
            $table->json('enrichment_suggestions')->nullable()->after('enrichment_confidence');
            $table->integer('enrichment_version')->default(1)->after('enrichment_suggestions');
            $table->timestamp('enriched_at')->nullable()->after('enrichment_version');
            $table->boolean('enrichment_enabled')->default(true)->after('enriched_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->dropColumn([
                'llm_description',
                'llm_name',
                'llm_when_to_use',
                'llm_usage_example',
                'llm_parameters_context',
                'enrichment_confidence',
                'enrichment_suggestions',
                'enrichment_version',
                'enriched_at',
                'enrichment_enabled',
            ]);
        });
    }
};
