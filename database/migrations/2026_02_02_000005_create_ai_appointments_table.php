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
        Schema::create('ai_appointments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('ai_agents__id');
            $table->unsignedBigInteger('contact_id')->nullable(); // Cliente
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->text('reason')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed'])->default('pending');
            $table->text('notes')->nullable(); // Notas internas del agente
            $table->timestamps();

            // Foreign keys
            $table->foreign('ai_agents__id')->references('id')->on('ai_agents')->onDelete('cascade');

            // Índices para búsquedas rápidas de disponibilidad
            $table->index(['ai_agents__id', 'starts_at']);
            $table->index('status');
            $table->index('contact_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_appointments');
    }
};
