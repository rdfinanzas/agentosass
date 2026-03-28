<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Agrega industry_type a vendors para unificar la industria a nivel de vendor
     */
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('industry_type', 100)->nullable()->after('payment_methods')
                  ->comment('Tipo de industria principal del vendor (compartido por todos sus agentes)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['industry_type']);
        });
    }
};
