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
        Schema::table('ai_agent_tool_logs', function (Blueprint $table) {
            // Agregar columna uid si no existe
            if (!Schema::hasColumn('ai_agent_tool_logs', 'uid')) {
                $table->string('uid', 50)->nullable()->after('id')->unique()->comment('UID único para el log');
            }

            // Agregar índice para búsquedas rápidas
            $table->index('uid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_tool_logs', function (Blueprint $table) {
            $table->dropIndex(['uid']);
            $table->dropColumn('uid');
        });
    }
};
