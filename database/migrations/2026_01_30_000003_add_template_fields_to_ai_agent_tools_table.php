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
        // Primero, verificar si las columnas no existen y agregarlas
        if (!Schema::hasColumn('ai_agent_tools', 'tool_template_id')) {
            Schema::table('ai_agent_tools', function (Blueprint $table) {
                $table->unsignedBigInteger('tool_template_id')->nullable()
                    ->after('ai_agents__id')
                    ->comment('Referencia a la plantilla de herramienta utilizada');
            });
        } else {
            // La columna ya existe pero necesita ser convertida a bigInteger
            DB::statement('ALTER TABLE ai_agent_tools MODIFY COLUMN tool_template_id BIGINT UNSIGNED NULL');
        }

        if (!Schema::hasColumn('ai_agent_tools', 'is_custom')) {
            Schema::table('ai_agent_tools', function (Blueprint $table) {
                $table->boolean('is_custom')->default(false)
                    ->after('tool_type')
                    ->comment('true = creada por el usuario, false = del sistema');
            });
        }

        if (!Schema::hasColumn('ai_agent_tools', 'third_party_credentials')) {
            Schema::table('ai_agent_tools', function (Blueprint $table) {
                $table->json('third_party_credentials')->nullable()
                    ->after('external_api_config')
                    ->comment('Credenciales específicas para integraciones de terceros (shopify, woocommerce, etc.)');
            });
        }

        if (!Schema::hasColumn('ai_agent_tools', 'third_party_integration_id')) {
            Schema::table('ai_agent_tools', function (Blueprint $table) {
                $table->unsignedBigInteger('third_party_integration_id')->nullable()
                    ->after('third_party_credentials')
                    ->comment('Referencia a la integración de terceros utilizada');
            });
        } else {
            // La columna ya existe pero necesita ser convertida a bigInteger
            DB::statement('ALTER TABLE ai_agent_tools MODIFY COLUMN third_party_integration_id BIGINT UNSIGNED NULL');
        }

        // Agregar foreign keys (primero verificar y eliminar si existen)
        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'ai_agent_tools'
            AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ");

        $existingForeignKeys = array_column($foreignKeys, 'CONSTRAINT_NAME');

        if (in_array('ai_agent_tools_tool_template_id_foreign', $existingForeignKeys)) {
            Schema::table('ai_agent_tools', function (Blueprint $table) {
                $table->dropForeign(['tool_template_id']);
            });
        }

        if (in_array('ai_agent_tools_third_party_integration_id_foreign', $existingForeignKeys)) {
            Schema::table('ai_agent_tools', function (Blueprint $table) {
                $table->dropForeign(['third_party_integration_id']);
            });
        }

        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->foreign('tool_template_id')->references('id')->on('ai_agent_tool_templates')->onDelete('set null');
            $table->foreign('third_party_integration_id')->references('id')->on('vendor_third_party_integrations')->onDelete('set null');
        });

        // Agregar índices
        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->index(['ai_agents__id', 'is_custom'], 'agent_custom_idx');
            $table->index('tool_template_id', 'tool_template_idx');
            $table->index('third_party_integration_id', 'third_party_integration_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->dropForeign(['tool_template_id']);
            $table->dropForeign(['third_party_integration_id']);
        });

        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->dropIndex('agent_custom_idx');
            $table->dropIndex('tool_template_idx');
            $table->dropIndex('third_party_integration_idx');
        });

        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->dropColumn(['tool_template_id', 'is_custom', 'third_party_credentials', 'third_party_integration_id']);
        });
    }
};
