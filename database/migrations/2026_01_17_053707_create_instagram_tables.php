<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instagram_contacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->string('uid', 50)->unique();
            $table->string('instagram_id', 100)->nullable();
            $table->string('username')->nullable();
            $table->string('full_name')->nullable();
            $table->string('profile_pic_url')->nullable();
            $table->text('bio')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
        });

        Schema::create('instagram_message_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->string('uid', 50)->unique();
            $table->unsignedBigInteger('instagram_contacts__id');
            $table->boolean('is_incoming_message')->default(false);
            $table->text('message')->nullable();
            $table->string('message_type')->default('text');
            $table->string('attachment_url')->nullable();
            $table->string('status')->default('accepted');
            $table->timestamp('messaged_at')->nullable();
            $table->json('__data')->nullable();
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            $table->foreign('instagram_contacts__id')->references('id')->on('instagram_contacts')->onDelete('cascade');
        });

        Schema::create('instagram_webhooks', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->string('webhook_type');
            $table->json('payload');
            $table->string('status')->default('pending');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
        });

        Schema::create('messenger_contacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->string('uid', 50)->unique();
            $table->string('messenger_id', 100)->nullable();
            $table->string('full_name')->nullable();
            $table->string('profile_pic_url')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
        });

        Schema::create('messenger_message_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->string('uid', 50)->unique();
            $table->unsignedBigInteger('messenger_contacts__id');
            $table->boolean('is_incoming_message')->default(false);
            $table->text('message')->nullable();
            $table->string('message_type')->default('text');
            $table->string('attachment_url')->nullable();
            $table->string('status')->default('accepted');
            $table->timestamp('messaged_at')->nullable();
            $table->json('__data')->nullable();
            $table->timestamps();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            $table->foreign('messenger_contacts__id')->references('id')->on('messenger_contacts')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_message_logs');
        Schema::dropIfExists('messenger_contacts');
        Schema::dropIfExists('instagram_webhooks');
        Schema::dropIfExists('instagram_message_logs');
        Schema::dropIfExists('instagram_contacts');
    }
};
