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
        Schema::create('simulator_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('simulator_session_id');
            $table->enum('direction', ['incoming', 'outgoing'])->comment('incoming = user to bot, outgoing = bot to user');
            $table->text('message_content');
            $table->string('message_type', 20)->default('text')->comment('text, image, interactive, etc.');
            $table->json('tools_executed')->nullable()->comment('Tools/function calls executed by AI');
            $table->json('api_calls')->nullable()->comment('External API calls made');
            $table->json('intention_detected')->nullable()->comment('AI detected intention');
            $table->json('debug_info')->nullable()->comment('Debug data: tokens used, processing time, etc.');
            $table->timestamp('created_at');

            $table->foreign('simulator_session_id')->references('id')->on('simulator_sessions')->onDelete('cascade');

            $table->index('simulator_session_id');
            $table->index('direction');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('simulator_messages');
    }
};
