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
        Schema::create('ai_quick_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('ai_agents__id');
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->text('status_summary')->nullable(); // Resumen generado por IA
            $table->json('items_extracted'); // [{product: 'x', qty: 1}, ...]
            $table->decimal('estimated_total', 10, 2)->nullable();
            $table->enum('status', ['new', 'processing', 'completed', 'cancelled'])->default('new');
            $table->string('delivery_address')->nullable();
            $table->text('notes')->nullable(); // Notas adicionales del pedido
            $table->timestamps();

            // Foreign keys
            $table->foreign('ai_agents__id')->references('id')->on('ai_agents')->onDelete('cascade');

            // Índices
            $table->index(['ai_agents__id', 'status']);
            $table->index('contact_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_quick_orders');
    }
};
