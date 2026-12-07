<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->text('header_text')->nullable()->after('company_name');
            $table->text('footer_text')->nullable()->after('header_text');
            $table->text('office_address')->nullable()->after('footer_text');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn(['header_text', 'footer_text', 'office_address']);
        });
    }
};
