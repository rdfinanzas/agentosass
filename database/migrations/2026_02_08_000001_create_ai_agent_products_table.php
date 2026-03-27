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
        Schema::create('ai_agent_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendors__id');
            $table->unsignedBigInteger('ai_agents__id')->nullable();

            // Información del producto
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('sku')->nullable()->unique();
            $table->string('category')->nullable();

            // Precios y stock
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->integer('stock_available')->default(0);
            $table->integer('stock_minimum')->default(0)->comment('Stock mínimo para alerta');
            $table->boolean('track_stock')->default(true);
            $table->boolean('is_active')->default(true);

            // Imagen y metadata
            $table->string('image_url')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Índices
            $table->index('vendors__id');
            $table->index('ai_agents__id');
            $table->index('is_active');
            $table->index('category');

            // NOTA: Foreign keys omitidos por incompatibilidad de tipos
            // La integridad referencial se maneja a nivel de aplicación
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_agent_products');
    }
};
