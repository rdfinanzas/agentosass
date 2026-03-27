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
        Schema::table('ai_agent_tools', function (Blueprint $table) {
            // operation_type: Define qué tipo de operaciones puede realizar la herramienta
            $table->enum('operation_type', ['read', 'write', 'both'])
                ->default('read')
                ->after('tool_type')
                ->comment('read=solo consulta, write=solo escritura, both=ambas');

            // user_description: Descripción personalizada por el usuario para dar contexto al IA
            $table->text('user_description')
                ->nullable()
                ->after('description')
                ->comment('Descripción personalizada del usuario para contexto del IA');

            // custom_fields: Campos personalizados para herramientas personalizadas
            $table->json('custom_fields')
                ->nullable()
                ->after('cache_key_prefix')
                ->comment('Campos personalizados para herramientas custom');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->dropColumn(['operation_type', 'user_description', 'custom_fields']);
        });
    }
};
