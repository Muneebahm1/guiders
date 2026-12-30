<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Opportunities shortlisted for a student (staff only). New table only: existing data is not touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_opportunity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('opportunity_id')->constrained('opportunities')->cascadeOnDelete();
            $table->string('status', 20)->default('shortlisted');   // shortlisted | applied | removed
            $table->string('note', 1000)->nullable();
            $table->foreignId('added_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actioned_by_id')->nullable()->constrained('users')->nullOnDelete();  // who applied / removed
            $table->timestamp('actioned_at')->nullable();
            $table->foreignId('application_id')->nullable()->constrained('applications')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'opportunity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_opportunity');
    }
};
