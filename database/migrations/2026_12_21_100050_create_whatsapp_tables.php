<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 100);
            $table->string('provider', 30);
            $table->string('api_base_url')->nullable();
            $table->string('api_version', 20)->nullable();
            $table->string('phone_number_id', 64)->nullable();
            $table->string('business_account_id', 64)->nullable();
            // Encrypted with APP_KEY (model casts).
            $table->text('access_token')->nullable();
            $table->text('app_secret')->nullable();
            $table->text('webhook_verify_token')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('owner_exhibitor_id')->nullable()->constrained('exhibitors')->cascadeOnDelete();
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_account_id')->constrained('whatsapp_accounts')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('language', 15)->default('en');
            $table->text('body_preview')->nullable();
            $table->json('variable_map')->nullable();
            $table->json('header_config')->nullable();
            $table->json('button_config')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('exhibitor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('whatsapp_account_id')->nullable()->constrained('whatsapp_accounts')->nullOnDelete();
            $table->foreignId('whatsapp_template_id')->nullable()->constrained('whatsapp_templates')->nullOnDelete();
            $table->string('to_number', 20);
            $table->json('request_payload')->nullable();
            $table->string('provider_message_id', 191)->nullable();
            $table->string('status', 20)->index();
            $table->string('skip_reason', 50)->nullable();
            $table->string('error_code', 50)->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['whatsapp_account_id', 'provider_message_id']);
            $table->index(['exhibitor_id', 'event_id']);
        });

        Schema::table('exhibitors', function (Blueprint $table) {
            $table->foreign('whatsapp_account_id')->references('id')->on('whatsapp_accounts')->nullOnDelete();
            $table->foreign('whatsapp_template_id')->references('id')->on('whatsapp_templates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exhibitors', function (Blueprint $table) {
            $table->dropForeign(['whatsapp_account_id']);
            $table->dropForeign(['whatsapp_template_id']);
        });
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('whatsapp_templates');
        Schema::dropIfExists('whatsapp_accounts');
    }
};
