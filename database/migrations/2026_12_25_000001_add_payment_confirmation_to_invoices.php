<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finance payment confirmation: proof submitted on an invoice, then confirmed (creates the receipt) or rejected.
 * Only adds columns; existing invoices become "Unpaid".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('payment_status', 30)->default('Unpaid')->after('terms');
            $table->date('payment_date')->nullable()->after('payment_status');
            $table->string('payment_received_from')->nullable()->after('payment_date');
            $table->string('payment_method', 20)->nullable()->after('payment_received_from');
            $table->string('payment_reference')->nullable()->after('payment_method');
            $table->text('payment_note')->nullable()->after('payment_reference');
            $table->string('proof_path')->nullable()->after('payment_note');
            $table->string('proof_name')->nullable()->after('proof_path');
            $table->foreignId('payment_submitted_by_id')->nullable()->after('proof_name')->constrained('users')->nullOnDelete();
            $table->timestamp('payment_submitted_at')->nullable()->after('payment_submitted_by_id');
            $table->foreignId('payment_reviewed_by_id')->nullable()->after('payment_submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('payment_reviewed_at')->nullable()->after('payment_reviewed_by_id');
            $table->text('rejection_note')->nullable()->after('payment_reviewed_at');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('id')->constrained('invoices')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_submitted_by_id');
            $table->dropConstrainedForeignId('payment_reviewed_by_id');
            $table->dropColumn([
                'payment_status', 'payment_date', 'payment_received_from', 'payment_method', 'payment_reference',
                'payment_note', 'proof_path', 'proof_name', 'payment_submitted_at', 'payment_reviewed_at', 'rejection_note',
            ]);
        });
    }
};
