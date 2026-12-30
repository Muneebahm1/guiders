<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Automatic history of every stage change on an application (who, when, old -> new).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_stage_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('field', 30);
            $table->string('old_value', 60)->nullable();
            $table->string('new_value', 60)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['application_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_stage_changes');
    }
};
