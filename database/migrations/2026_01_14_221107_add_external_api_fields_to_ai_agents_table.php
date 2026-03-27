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
            // URL de la API externa del negocio (inventario, turnos, etc.)
            $table->string('external_api_url')->nullable()->after('system_prompt');

            // Token de autenticación para la API externa (encriptado)
            $table->text('external_api_token')->nullable()->after('external_api_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropColumn(['external_api_url', 'external_api_token']);
        });
    }
};
