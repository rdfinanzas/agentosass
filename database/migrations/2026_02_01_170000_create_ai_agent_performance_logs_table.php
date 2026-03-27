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
        if (!Schema::hasTable('ai_agent_performance_logs')) {
            Schema::create('ai_agent_performance_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('vendors__id')->comment('ID del vendor');
                $table->string('session_id', 100)->comment('ID único de la sesión');
                $table->json('metrics')->comment('Métricas completas en JSON');
                $table->unsignedInteger('efficiency_score')->default(100)->comment('Score de eficiencia 0-100');
                $table->unsignedInteger('total_tokens')->default(0)->comment('Total de tokens usados');
                $table->unsignedInteger('total_time_ms')->default(0)->comment('Tiempo total en ms');
                $table->unsignedInteger('message_count')->default(0)->comment('Cantidad de mensajes');
                $table->unsignedInteger('tool_calls_count')->default(0)->comment('Cantidad de llamadas a herramientas');

                $table->timestamps();
                $table->softDeletes();

                // Índices para búsquedas rápidas
                $table->index(['vendors__id', 'created_at']);
                $table->index('efficiency_score');
                $table->index('created_at');
                $table->index('session_id');

                // Foreign key
                $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_agent_performance_logs');
    }
};
