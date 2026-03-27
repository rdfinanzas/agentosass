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
        Schema::create('unified_contacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->string('uid', 50)->unique();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('dni')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('source_channel')->default('manual');
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
        });

        Schema::create('unified_contact_channels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unified_contacts__id');
            $table->enum('channel_type', ['whatsapp', 'instagram', 'messenger']);
            $table->unsignedBigInteger('channel_contact_id');
            $table->string('channel_contact_uid', 50);
            $table->string('channel_specific_id')->nullable();
            $table->string('channel_username')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_primary')->default(false);
            $table->timestamp('linked_at')->nullable();
            $table->timestamps();

            $table->unique(['unified_contacts__id', 'channel_type', 'channel_contact_id']);
            $table->foreign('unified_contacts__id')->references('id')->on('unified_contacts')->onDelete('cascade');
        });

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

    public function down(): void
    {
        Schema::dropIfExists('contact_link_suggestions');
        Schema::dropIfExists('unified_contact_channels');
        Schema::dropIfExists('unified_contacts');
    }
};
