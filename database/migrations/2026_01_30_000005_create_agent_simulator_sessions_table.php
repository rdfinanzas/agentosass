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
        Schema::create('agent_simulator_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->unsignedBigInteger('ai_agents__id');
            $table->string('session_id', 50)->unique()->comment('UUID de la sesión');
            $table->enum('mode', ['sandbox', 'preview'])->default('sandbox')
                ->comment('sandbox = no guarda datos, preview = testing real');
            $table->unsignedInteger('message_count')->default(0);
            $table->unsignedInteger('tokens_used')->default(0);
            $table->unsignedInteger('tools_executed')->default(0);
            $table->enum('status', ['active', 'completed', 'error'])->default('active');
            $table->json('metadata')->nullable()->comment('Info adicional');
            $table->timestamps();

            $table->index(['vendors__id', 'ai_agents__id'], 'idx_vendor_agent');
            $table->index('session_id', 'idx_session');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_simulator_sessions');
    }
};
