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
        Schema::table('ai_agent_channels', function (Blueprint $table) {
            // Agregar identificadores únicos de canal después de channel_type
            $table->string('phone_number_id', 100)->nullable()->after('channel_type');
            $table->string('instagram_account_id', 100)->nullable()->after('phone_number_id');
            $table->string('page_id', 100)->nullable()->after('instagram_account_id');

            // Agregar índices únicos para garantizar exclusividad
            $table->unique(['phone_number_id']);
            $table->unique(['instagram_account_id']);
            $table->unique(['page_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_agent_channels', function (Blueprint $table) {
            $table->dropUnique(['phone_number_id']);
            $table->dropUnique(['instagram_account_id']);
            $table->dropUnique(['page_id']);

            $table->dropColumn(['phone_number_id', 'instagram_account_id', 'page_id']);
        });
    }
};
