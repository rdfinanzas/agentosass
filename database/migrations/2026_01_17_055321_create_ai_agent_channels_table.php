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
        Schema::create('ai_agent_channels', function (Blueprint $table) {
            $table->unsignedInteger('id')->autoIncrement()->primary();
            $table->unsignedInteger('ai_agents__id');
            $table->enum('channel_type', ['whatsapp', 'instagram', 'messenger'])->notNullable();

            $table->boolean('is_active')->default(true);

            $table->json('platform_config')->nullable();

            $table->text('access_token_encrypted')->nullable();
            $table->string('webhook_url', 500)->nullable();
            $table->string('webhook_secret', 100)->nullable();

            $table->enum('connection_status', ['connected', 'disconnected', 'error', 'pending'])->default('pending');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('last_webhook_at')->nullable();

            $table->timestamp('connected_at')->nullable();
            $table->timestamp('disconnected_at')->nullable();
            $table->timestamps();

            $table->unique(['ai_agents__id', 'channel_type']);
            $table->index(['ai_agents__id', 'channel_type', 'is_active']);
            $table->foreign('ai_agents__id')->references('id')->on('ai_agents')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_agent_channels');
    }
};
