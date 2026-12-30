<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stage notes can now carry missing documents, remarks and attached files,
 * and can be added without a stage change (field/value/note empty). Existing notes are unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_stage_notes', function (Blueprint $table) {
            $table->string('field', 20)->nullable()->change();
            $table->string('value', 60)->nullable()->change();
            $table->text('note')->nullable()->change();
            $table->text('missing_documents')->nullable()->after('note');
            $table->text('remarks')->nullable()->after('missing_documents');
        });

        Schema::create('application_note_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_stage_note_id')->constrained()->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('mime_type', 120)->nullable();
            $table->foreignId('uploaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_note_files');

        Schema::table('application_stage_notes', function (Blueprint $table) {
            $table->dropColumn(['missing_documents', 'remarks']);
        });
    }
};
