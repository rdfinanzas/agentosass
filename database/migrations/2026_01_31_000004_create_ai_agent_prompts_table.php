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
        Schema::create('ai_agent_prompts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 50); // 'global', 'industry', 'react', 'format'
            $table->string('industry_type')->nullable(); // Solo para type='industry'
            $table->string('name', 100); // Nombre descriptivo
            $table->text('content'); // El prompt en sí
            $table->json('variables')->nullable(); // Variables disponibles [{name, description}]
            $table->boolean('is_active')->default(true);
            $table->integer('version')->default(1);
            $table->unsignedInteger('vendors__id')->nullable(); // NULL = sistema, ID = personalizado del vendor
            $table->timestamps();
            $table->softDeletes();

            // Índices
            $table->index(['type', 'industry_type', 'vendors__id'], 'prompt_type_industry_vendor_idx');
            $table->index('is_active', 'is_active_idx');
            $table->index('vendors__id', 'vendor_idx');

            // Unique constraint: un prompt del mismo tipo e industria por vendor (NULL = sistema)
            $table->unique(['type', 'industry_type', 'vendors__id'], 'unique_prompt_type_vendor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_agent_prompts');
    }
};
