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
        Schema::create('vendor_storage_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('_uid')->unique();
            $table->unsignedInteger('vendors__id');
            $table->integer('storage_gb');
            $table->decimal('price', 10, 2);
            $table->date('billing_cycle_start')->nullable();
            $table->date('billing_cycle_end')->nullable();
            $table->enum('status', ['active', 'cancelled', 'past_due'])->default('active');
            $table->string('stripe_subscription_id')->nullable();
            $table->timestamps();
            
            $table->foreign('vendors__id')
                ->references('_id')
                ->on('vendors')
                ->onDelete('cascade');
                
            $table->index('vendors__id');
            $table->index('status');
            $table->index('stripe_subscription_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_storage_subscriptions');
    }
};
