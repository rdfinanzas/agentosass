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
        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->unsignedInteger('contacts__id')->unique();
            $table->string('industry_type', 50)->comment('pharmacy, clinic, restaurant, retail, services');
            $table->json('profile_data')->nullable()->comment('Datos específicos por industria');
            $table->json('preferences')->nullable()->comment('Preferencias del cliente');
            $table->unsignedInteger('total_orders')->default(0);
            $table->decimal('total_spent', 10, 2)->default(0);
            $table->timestamp('last_purchase_at')->nullable();
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            $table->foreign('contacts__id')->references('_id')->on('contacts')->onDelete('cascade');

            $table->index('vendors__id');
            $table->index('contacts__id');
            $table->index('industry_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_profiles');
    }
};
