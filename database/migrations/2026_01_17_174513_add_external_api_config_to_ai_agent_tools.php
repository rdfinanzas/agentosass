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
            // external_api_config: Configuración de fuente de datos (Google Sheets, Excel, etc.)
            $table->json('external_api_config')
                ->nullable()
                ->after('external_api_mapping')
                ->comment('Configuración de fuente de datos: Google Sheets, Excel Local, API externa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->dropColumn('external_api_config');
        });
    }
};
