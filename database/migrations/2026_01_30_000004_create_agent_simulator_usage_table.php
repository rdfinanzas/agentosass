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
        Schema::create('agent_simulator_usage', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->string('month', 7)->comment('Formato: YYYY-MM');
            $table->unsignedInteger('tokens_used')->default(0)->comment('Tokens usados este mes');
            $table->unsignedInteger('messages_count')->default(0)->comment('Mensajes procesados este mes');
            $table->unsignedInteger('sessions_count')->default(0)->comment('Sesiones creadas este mes');
            $table->unsignedInteger('tools_executed')->default(0)->comment('Herramientas ejecutadas este mes');
            $table->timestamps();

            // Unique constraint para un vendor en un mes específico
            $table->unique(['vendors__id', 'month'], 'unique_vendor_month');
            $table->index(['vendors__id', 'month'], 'idx_vendor_month');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_simulator_usage');
    }
};
