<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Agrega campos para la base de conocimiento procesada por IA.
     * FASE 2: Integración de AIKnowledgeProcessorService
     */
    public function up(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            // Base de conocimiento original (cruda)
            $table->text('knowledge_base_raw')->nullable()->after('system_prompt');

            // Base de conocimiento procesada por IA
            $table->json('knowledge_base_structured')->nullable()->after('knowledge_base_raw');
            $table->text('knowledge_base_summary')->nullable()->after('knowledge_base_structured');

            // Metadatos del procesamiento
            $table->decimal('knowledge_quality_score', 5, 2)->default(0)->after('knowledge_base_summary');
            $table->integer('knowledge_chunks_count')->default(0)->after('knowledge_quality_score');
            $table->json('knowledge_categories')->nullable()->after('knowledge_chunks_count');
            $table->json('knowledge_warnings')->nullable()->after('knowledge_categories');
            $table->json('knowledge_suggestions')->nullable()->after('knowledge_warnings');

            // Control de versiones
            $table->integer('knowledge_version')->default(1)->after('knowledge_suggestions');
            $table->timestamp('knowledge_processed_at')->nullable()->after('knowledge_version');
            $table->boolean('knowledge_enabled')->default(true)->after('knowledge_processed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropColumn([
                'knowledge_base_raw',
                'knowledge_base_structured',
                'knowledge_base_summary',
                'knowledge_quality_score',
                'knowledge_chunks_count',
                'knowledge_categories',
                'knowledge_warnings',
                'knowledge_suggestions',
                'knowledge_version',
                'knowledge_processed_at',
                'knowledge_enabled',
            ]);
        });
    }
};
