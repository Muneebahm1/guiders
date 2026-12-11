<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_opportunity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('opportunity_id')->constrained('opportunities')->cascadeOnDelete();
            $table->enum('status', ['pinned', 'dismissed']);
            $table->timestamps();

            $table->unique(['lead_id', 'opportunity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_opportunity');
    }
};
