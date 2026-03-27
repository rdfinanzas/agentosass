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
        // Actualizar ai_agent_conversations para agregar estados
        Schema::table('ai_agent_conversations', function (Blueprint $table) {
            if (!Schema::hasColumn('ai_agent_conversations', 'conversation_state')) {
                $table->string('conversation_state', 50)->nullable()->after('status')
                    ->comment('greeting, understanding, consulting, offering, capturing, payment, fulfillment, closing');
            }
            if (!Schema::hasColumn('ai_agent_conversations', 'customer_state')) {
                $table->string('customer_state', 50)->nullable()->after('conversation_state')
                    ->comment('new, identified, browsing, selecting, purchasing, waiting, confirmed, served');
            }

            // Agregar índices para los nuevos estados
            $table->index('conversation_state');
            $table->index('customer_state');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_conversations', function (Blueprint $table) {
            if (Schema::hasColumn('ai_agent_conversations', 'conversation_state')) {
                $table->dropIndex(['conversation_state']);
                $table->dropColumn('conversation_state');
            }
            if (Schema::hasColumn('ai_agent_conversations', 'customer_state')) {
                $table->dropIndex(['customer_state']);
                $table->dropColumn('customer_state');
            }
        });
    }
};
