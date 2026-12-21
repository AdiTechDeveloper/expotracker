<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibitors', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 150)->index();
            $table->string('contact_person', 100);
            $table->string('designation', 100)->nullable();
            $table->string('mobile', 20);
            $table->string('alternate_mobile', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('website', 200)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('state', 80)->nullable();
            $table->string('pincode', 10)->nullable();
            $table->string('gst_number', 15)->nullable();
            $table->string('logo_path')->nullable();
            $table->text('products_services')->nullable();
            $table->text('admin_note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('can_export')->default(true);
            $table->boolean('can_delete_voice_notes')->default(false);
            $table->string('whatsapp_mode', 20)->default('default');
            // FKs to whatsapp_* tables are added in the WhatsApp phase migration.
            $table->unsignedBigInteger('whatsapp_account_id')->nullable()->index();
            $table->unsignedBigInteger('whatsapp_template_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('exhibitor_id')->references('id')->on('exhibitors')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['exhibitor_id']);
        });
        Schema::dropIfExists('exhibitors');
    }
};
