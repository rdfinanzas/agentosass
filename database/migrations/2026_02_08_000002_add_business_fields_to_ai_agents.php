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
            // Configuración del negocio - antes en herramientas nativas
            $table->text('business_description')->nullable()->after('custom_instructions_raw');
            $table->string('business_hours', 255)->nullable()->after('business_description');
            $table->string('business_location', 500)->nullable()->after('business_hours');
            $table->string('payment_methods', 500)->nullable()->after('business_location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropColumn(['business_description', 'business_hours', 'business_location', 'payment_methods']);
        });
    }
};
