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
        Schema::create('ai_agent_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('ai_agent_conversations__id')->comment('ID de la conversación');
            $table->enum('role', ['user', 'assistant', 'system', 'tool'])->comment('Rol del mensaje');
            $table->text('content')->nullable()->comment('Contenido del mensaje');
            $table->json('tool_calls')->nullable()->comment('Llamadas a herramientas del asistente');
            $table->json('tool_results')->nullable()->comment('Resultados de herramientas');
            $table->json('analytics')->nullable()->comment('Datos analíticos del mensaje');
            $table->unsignedInteger('tokens_used')->default(0)->comment('Tokens usados por el mensaje');
            $table->string('uid', 100)->unique()->comment('UID único del mensaje');
            $table->timestamps();

            // Índices
            $table->index('ai_agent_conversations__id');
            $table->index('role');
            $table->index('created_at');

            // Foreign key
            $table->foreign('ai_agent_conversations__id')
                ->references('id')
                ->on('ai_agent_conversations')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_agent_messages');
    }
};
