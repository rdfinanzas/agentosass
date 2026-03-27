<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Agrega campos faltantes para replicar la funcionalidad del HARDCODED industryToolsConfig
     */
    public function up(): void
    {
        Schema::table('ai_agent_tool_templates', function (Blueprint $table) {
            // Solo agregar si no existen
            if (!Schema::hasColumn('ai_agent_tool_templates', 'icon')) {
                $table->string('icon', 50)->nullable()->after('display_name')
                    ->comment('Emoji o icono para mostrar en la UI: 📦, 🏥, etc.');
            }

            if (!Schema::hasColumn('ai_agent_tool_templates', 'supported_data_sources')) {
                $table->json('supported_data_sources')->nullable()->after('data_source_type')
                    ->comment('Fuentes de datos compatibles: ["external_api", "google_sheets", "excel_local"]');
            }

            if (!Schema::hasColumn('ai_agent_tool_templates', 'default_data_source')) {
                $table->string('default_data_source', 50)->nullable()->after('supported_data_sources')
                    ->comment('Fuente de datos a usar por defecto: google_sheets, external_api, etc.');
            }

            if (!Schema::hasColumn('ai_agent_tool_templates', 'suggested_descriptions')) {
                $table->json('suggested_descriptions')->nullable()->after('description')
                    ->comment('Frases sugeridas para configurar el prompt del agente');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_tool_templates', function (Blueprint $table) {
            $columns = ['icon', 'supported_data_sources', 'default_data_source', 'suggested_descriptions'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('ai_agent_tool_templates', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
