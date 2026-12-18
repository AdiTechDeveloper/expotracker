<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('mobile', 15);               // 919876543210
            $t->string('company', 150)->nullable();
            $t->text('comments')->nullable();
            $t->string('wa_status', 10)->default('pending'); // sent | failed
            $t->text('wa_error')->nullable();
            $t->timestamp('wa_sent_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
