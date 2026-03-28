<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Agrega configuración del negocio a nivel de vendor
     * para no duplicar información en cada agente
     */
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            // Configuración del negocio (compartida por todos los agentes del vendor)
            $table->text('business_description')->nullable()->after('domain');
            $table->string('business_hours', 500)->nullable()->after('business_description');
            $table->string('business_location', 500)->nullable()->after('business_hours');
            $table->string('payment_methods', 500)->nullable()->after('business_location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['business_description', 'business_hours', 'business_location', 'payment_methods']);
        });
    }
};
