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
        Schema::create('ai_prompt_failures', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id')->nullable();
            $table->string('prompt_type', 50); // 'global', 'industry', 'react', 'format'
            $table->string('industry_type')->nullable();
            $table->string('failure_type', 50); // 'not_found', 'database_error', 'empty_content'
            $table->text('error_message')->nullable();
            $table->text('stack_trace')->nullable();
            $table->json('context')->nullable(); // Información adicional
            $table->boolean('resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            // Índices
            $table->index(['vendors__id', 'prompt_type'], 'vendor_prompt_idx');
            $table->index('failure_type', 'failure_type_idx');
            $table->index('resolved', 'resolved_idx');
            $table->index('created_at', 'created_at_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_prompt_failures');
    }
};
