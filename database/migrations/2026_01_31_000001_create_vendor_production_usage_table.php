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
        Schema::create('vendor_production_usage', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->string('month', 7)->comment('Formato: YYYY-MM');
            $table->unsignedInteger('conversations_count')->default(0)->comment('Conversaciones únicas');
            $table->unsignedInteger('total_tokens_used')->default(0)->comment('Tokens de DeepSeek usados');
            $table->unsignedInteger('meta_messages_sent')->default(0)->comment('Mensajes de Meta API enviados');
            $table->timestamps();

            $table->unique(['vendors__id', 'month'], 'unique_vendor_month');
            $table->index(['vendors__id', 'month'], 'idx_vendor_month');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_production_usage');
    }
};
