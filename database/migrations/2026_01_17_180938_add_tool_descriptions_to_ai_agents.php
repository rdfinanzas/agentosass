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
            // tool_descriptions: Descripciones personalizadas por agente para cada herramienta
            $table->json('tool_descriptions')
                ->nullable()
                ->after('tool_apis')
                ->comment('Descripciones personalizadas de herramientas (tool_name => description)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropColumn('tool_descriptions');
        });
    }
};
