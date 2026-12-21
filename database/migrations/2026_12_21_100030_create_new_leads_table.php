<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The original single-form app stored leads in `leads` (name, mobile, company,
        // comments, wa_*). Keep that data as `legacy_leads`; it can be imported into an
        // event/exhibitor with `php artisan expotrack:import-legacy-leads`.
        if (Schema::hasTable('leads') && Schema::hasColumn('leads', 'wa_status')) {
            Schema::rename('leads', 'legacy_leads');
        }

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 40)->unique();
            $table->foreignId('participation_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('exhibitor_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Visitor
            $table->string('name', 100);
            $table->string('mobile', 20)->index();
            $table->string('email', 150)->nullable();
            $table->string('company_name', 150)->index();
            $table->string('designation', 100)->nullable();
            $table->string('website', 200)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('city', 80)->nullable();

            // Enquiry
            $table->foreignId('enquiry_category_id')->nullable()->constrained()->nullOnDelete();
            $table->text('product_interest')->nullable();
            $table->text('enquiry_details')->nullable();
            $table->text('remarks')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->string('lead_status', 20)->default('new')->index();

            $table->string('source', 20)->default('manual');
            $table->string('card_image_path')->nullable();
            $table->longText('ocr_raw_text')->nullable();
            $table->foreignId('duplicate_of_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->boolean('voice_consent')->default(false);
            // Latest WhatsApp status, denormalised for filtering/exports.
            $table->string('whatsapp_status', 20)->nullable()->index();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['exhibitor_id', 'event_id']);
            $table->index(['event_id', 'created_at']);
        });

        Schema::create('lead_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note');
            $table->date('follow_up_date')->nullable();
            $table->string('lead_status', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_followups');
        Schema::dropIfExists('leads');
        if (Schema::hasTable('legacy_leads')) {
            Schema::rename('legacy_leads', 'leads');
        }
    }
};
