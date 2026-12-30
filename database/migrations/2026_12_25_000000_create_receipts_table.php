<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cash receipts (student copy + office copy). New table only: existing data is not touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 30)->unique();
            $table->date('receipt_date');
            $table->string('received_from');                 // payer, typed by hand (any person)
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('client_name')->nullable();        // the client the payment is for
            $table->string('currency', 10)->default('PKR');
            $table->decimal('amount', 12, 2);                 // received on this receipt
            $table->string('purpose', 500);
            $table->decimal('total_due', 12, 2)->nullable();
            $table->decimal('amount_paid', 12, 2)->nullable();
            $table->string('payment_method', 20);             // Cash | Online Transfer | Others
            $table->string('payment_reference')->nullable();
            $table->string('received_by');
            $table->foreignId('created_by_id')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
