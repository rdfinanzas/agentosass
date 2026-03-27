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
        // Crear tabla solo si no existe
        if (!Schema::hasTable('contact_link_suggestions')) {
            Schema::create('contact_link_suggestions', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('vendors__id');
                $table->unsignedBigInteger('contact_a_id');
                $table->enum('contact_a_type', ['whatsapp', 'instagram', 'messenger']);
                $table->unsignedBigInteger('contact_b_id');
                $table->enum('contact_b_type', ['whatsapp', 'instagram', 'messenger']);
                $table->enum('match_reason', ['phone', 'email', 'dni', 'name_similarity', 'manual']);
                $table->decimal('match_score', 3, 2);
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->unsignedInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['vendors__id', 'status']);
                $table->index(['contact_a_id', 'contact_a_type']);
                $table->index(['contact_b_id', 'contact_b_type']);
                $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_link_suggestions');
    }
};
