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
        Schema::create('agent_simulator_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agent_simulator_session_id');
            $table->enum('direction', ['incoming', 'outgoing']);
            $table->text('content');
            $table->enum('role', ['user', 'assistant', 'system', 'tool']);
            $table->unsignedInteger('tokens_used')->default(0);
            $table->json('tool_calls')->nullable()->comment('Herramientas ejecutadas');
            $table->string('intention_detected')->nullable()->comment('Intención detectada');
            $table->decimal('confidence_score', 3, 2)->nullable()->comment('Confianza de la intención');
            $table->json('debug_info')->nullable()->comment('Info de debug completa');
            $table->timestamp('created_at')->nullable();

            $table->index('agent_simulator_session_id', 'idx_session');
            $table->index('direction', 'idx_direction');

            $table->foreign('agent_simulator_session_id')
                ->references('id')
                ->on('agent_simulator_sessions')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_simulator_messages');
    }
};
