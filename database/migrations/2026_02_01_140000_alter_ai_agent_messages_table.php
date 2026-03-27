<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migración de alteración para actualizar ai_agent_messages
 * Combina lo mejor de ambas migraciones existentes
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ai_agent_messages', function (Blueprint $table) {
            // Cambiar role de varchar a enum
            $table->enum('role', ['user', 'assistant', 'system', 'tool'])
                ->nullable()
                ->change();

            // Agregar índice unique a uid si no existe
            if (!collect(DB::select("SHOW INDEX FROM ai_agent_messages WHERE Key_name = 'uid'"))->count()) {
                $table->unique('uid');
            }

            // Agregar updated_at si no existe
            if (!Schema::hasColumn('ai_agent_messages', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }

            // Mantener los campos útiles de la migración 1:
            // - model_used (ya existe)
            // - completion_time_ms (ya existe)
            // - user_feedback (ya existe)

            // Agregar índices faltantes
            if (!collect(DB::select("SHOW INDEX FROM ai_agent_messages WHERE Key_name = 'ai_agent_messages_role_index'"))->count()) {
                $table->index('role');
            }
            if (!collect(DB::select("SHOW INDEX FROM ai_agent_messages WHERE Key_name = 'ai_agent_messages_created_at_index'"))->count()) {
                $table->index('created_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_messages', function (Blueprint $table) {
            // Revertir role a varchar
            $table->string('role', 255)->nullable()->change();

            // Eliminar índice unique de uid
            $table->dropUnique(['uid']);

            // Eliminar updated_at
            $table->dropColumn('updated_at');

            // Eliminar índices
            $table->dropIndex(['role']);
            $table->dropIndex(['created_at']);
        });
    }
};
