<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two separate tracks after acceptance: university tuition fee and ministry documentation.
 * The existing fee_status (from installments) is kept unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('tuition_status', 40)->default('Tuition Fee Due')->after('fee_date');
            $table->string('ministry_status', 40)->default('Documents Required')->after('tuition_status');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['tuition_status', 'ministry_status']);
        });
    }
};
