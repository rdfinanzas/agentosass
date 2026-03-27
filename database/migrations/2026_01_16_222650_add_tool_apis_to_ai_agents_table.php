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
            // APIs de herramientas por industria (JSON con URLs y tokens de cada herramienta)
            // Formato: {"api_productos": "https://...", "api_productos_token": "...", ...}
            $table->json('tool_apis')->nullable()->after('external_api_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropColumn('tool_apis');
        });
    }
};
