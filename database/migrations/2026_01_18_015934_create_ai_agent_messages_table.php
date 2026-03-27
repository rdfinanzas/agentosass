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
            $table->unsignedBigInteger('ai_agent_conversations__id');
            $table->string('uid')->nullable();
            $table->string('role')->nullable()->comment('user, assistant, system');
            $table->text('content')->nullable();
            $table->json('tool_calls')->nullable();
            $table->json('tool_results')->nullable();
            $table->string('model_used')->nullable();
            $table->integer('tokens_used')->nullable();
            $table->integer('completion_time_ms')->nullable();
            $table->text('user_feedback')->nullable();
            $table->json('analytics')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('ai_agent_conversations__id')->references('id')->on('ai_agent_conversations')->onDelete('cascade');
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
