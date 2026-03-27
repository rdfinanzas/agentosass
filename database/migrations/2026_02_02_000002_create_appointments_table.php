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
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendors__id');
            $table->unsignedBigInteger('ai_agents__id')->nullable();
            $table->unsignedBigInteger('contacts__id')->nullable();
            $table->string('uid')->unique()->comment('Unique identifier for the appointment');

            $table->dateTime('appointment_time')->comment('When the appointment is scheduled');
            $table->string('status')->default('pending')->comment('pending, confirmed, cancelled, completed');

            // Metadata for storing additional appointment information
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Indexes for performance
            $table->index('vendors__id');
            $table->index('ai_agents__id');
            $table->index('contacts__id');
            $table->index('appointment_time');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
