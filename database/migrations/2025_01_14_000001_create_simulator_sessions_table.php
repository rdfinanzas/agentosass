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
        Schema::create('simulator_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->unsignedInteger('created_by')->nullable()->comment('Super Admin user ID who created the session');
            $table->string('session_id', 100)->unique()->comment('Unique session identifier (UUID)');
            $table->string('simulated_phone_number', 20)->default('5493510000001')->comment('Fake phone number for simulation');
            $table->enum('status', ['active', 'completed', 'abandoned'])->default('active');
            $table->json('metadata')->nullable()->comment('Session data like vendor config snapshot');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');

            $table->index('vendors__id');
            $table->index('created_by');
            $table->index('status');
            $table->index('session_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('simulator_sessions');
    }
};
