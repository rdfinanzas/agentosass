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
        Schema::create('vendor_credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('_uid')->unique();
            $table->unsignedInteger('vendors__id');
            $table->enum('type', ['credit_added', 'token_consumed', 'refund', 'storage_charge']);
            $table->decimal('amount', 10, 2);
            $table->unsignedBigInteger('token_count')->nullable();
            $table->string('description')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->foreign('vendors__id')
                ->references('_id')
                ->on('vendors')
                ->onDelete('cascade');
                
            $table->index('vendors__id');
            $table->index('type');
            $table->index(['vendors__id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_credit_transactions');
    }
};
