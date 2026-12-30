<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            // student = students.id, lead = leads.id, partner = users.id (partner login), other = typed name only
            $table->string('client_type', 20);
            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('client_name');
            $table->string('client_contact')->nullable();
            $table->string('title');
            $table->text('agenda')->nullable();
            $table->string('platform', 30);
            $table->string('link', 500)->nullable();
            $table->dateTime('starts_at');
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->foreignId('conducted_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('Scheduled');
            $table->text('outcome_notes')->nullable();
            $table->timestamps();
            $table->index(['client_type', 'client_id']);
            $table->index('starts_at');
        });

        // Extra staff added to a meeting.
        Schema::create('meeting_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unique(['meeting_id', 'user_id']);
        });

        // Pop-up for everyone added to the meeting. Reset to unseen when the meeting changes.
        Schema::create('meeting_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kind', 20)->default('created');
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_notices');
        Schema::dropIfExists('meeting_participants');
        Schema::dropIfExists('meetings');
    }
};
