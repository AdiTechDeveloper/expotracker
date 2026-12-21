<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exhibitor_id')->constrained()->cascadeOnDelete();
            $table->string('stall_number', 30);
            $table->string('hall', 60)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['event_id', 'exhibitor_id']);
            $table->unique(['event_id', 'stall_number']);
            $table->index(['exhibitor_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participations');
    }
};
