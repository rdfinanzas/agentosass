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
        Schema::table('ai_agent_drafts', function (Blueprint $table) {
            // Agregar fallback_config después de tools_config
            $table->json('fallback_config')->nullable()->after('tools_config')
                ->comment('Herramientas específicas habilitadas por módulo (ej: customers puede tener ver, crear, editar)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_drafts', function (Blueprint $table) {
            $table->dropColumn('fallback_config');
        });
    }
};
