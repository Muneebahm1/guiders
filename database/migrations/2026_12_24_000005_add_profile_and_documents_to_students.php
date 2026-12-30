<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Student profile (filled by partner registration, and kept when a lead is converted)
 * and student documents uploaded by partners / staff. All new columns are optional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('contact', 50)->nullable()->after('name');
            $table->string('email')->nullable()->after('contact');
            $table->unsignedTinyInteger('age')->nullable()->after('email');
            $table->string('city', 100)->nullable()->after('age');
            $table->string('last_qualification')->nullable()->after('city');
            $table->string('cgpa', 20)->nullable()->after('last_qualification');
            $table->string('english_test', 30)->nullable()->after('cgpa');
            $table->string('english_score', 30)->nullable()->after('english_test');
            $table->decimal('budget', 12, 2)->nullable()->after('english_score');
            $table->string('desired_program')->nullable()->after('budget');
            $table->string('country', 100)->nullable()->after('desired_program');
            $table->text('remarks')->nullable()->after('country');
            $table->string('source', 30)->nullable()->after('remarks');
        });

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_type', 40);
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('mime_type', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_documents');

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['contact', 'email', 'age', 'city', 'last_qualification', 'cgpa', 'english_test', 'english_score', 'budget', 'desired_program', 'country', 'remarks', 'source']);
        });
    }
};
