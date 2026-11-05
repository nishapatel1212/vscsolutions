<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            // For type='quote': draft, sent, accepted, declined.
            // For type='invoice': unpaid, paid.
            $table->string('status')->nullable()->after('type');
            // Quotes: when the quote was sent to the customer (drives quote_followup).
            $table->timestamp('sent_at')->nullable()->after('status');
            // Invoices: payment due date (drives invoice_due).
            $table->date('due_date')->nullable()->after('sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn(['status', 'sent_at', 'due_date']);
        });
    }
};
