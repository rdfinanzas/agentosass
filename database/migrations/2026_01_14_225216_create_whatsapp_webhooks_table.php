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
        Schema::create('whatsapp_webhooks', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id')->nullable();
            $table->string('webhook_type')->nullable();
            $table->string('status')->default('pending');
            $table->json('headers')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->boolean('processed')->default(false);
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            $table->index('status');
            $table->index('vendors__id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_webhooks');
    }
};
