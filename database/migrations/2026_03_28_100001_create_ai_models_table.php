<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('provider', 50);
            $table->string('model_id', 100);
            $table->enum('type', ['text', 'vision', 'audio', 'document', 'multimodal'])->default('text');
            $table->decimal('input_price_per_1k', 10, 6)->default(0);
            $table->decimal('output_price_per_1k', 10, 6)->default(0);
            $table->integer('max_tokens')->default(4096);
            $table->json('capabilities')->nullable();
            $table->string('base_url', 255)->nullable();
            $table->string('api_key_config_key', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->integer('display_order')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
            
            $table->index(['provider', 'model_id']);
            $table->index('type');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_models');
    }
};
