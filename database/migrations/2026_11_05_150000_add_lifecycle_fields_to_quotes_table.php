<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Proper quote lifecycle: draft -> sent -> accepted/declined (quotes), plus
 * who/when for accept+decline. 'expired' is NOT a stored status — it's
 * computed (Quote::isExpired()) from a sent quote going stale, see
 * Quote::EXPIRY_DAYS. Invoices (type='invoice') keep their own separate
 * unpaid/paid status, untouched by this migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->timestamp('accepted_at')->nullable()->after('sent_at');
            $table->timestamp('declined_at')->nullable()->after('accepted_at');
            $table->foreignId('accepted_by')->nullable()->after('declined_at')->constrained('users')->nullOnDelete();
            $table->foreignId('declined_by')->nullable()->after('accepted_by')->constrained('users')->nullOnDelete();
        });

        // Backfill: QuoteController::store previously set every new quote to
        // status='sent' + sent_at=created_at immediately on creation (there
        // was no real "draft" stage yet). So for existing type='quote' rows:
        //   - status='sent' with sent_at already set -> leave as 'sent' as-is
        //     (it genuinely did go out the door under the old behaviour).
        //   - anything else (null status, or no sent_at) -> 'draft', since we
        //     can't know it was actually sent to the customer.
        // type='invoice' rows are untouched (separate unpaid/paid lifecycle).
        DB::table('quotes')
            ->where('type', 'quote')
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNull('sent_at');
            })
            ->update(['status' => 'draft', 'sent_at' => null]);
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('accepted_by');
            $table->dropConstrainedForeignId('declined_by');
            $table->dropColumn(['accepted_at', 'declined_at']);
        });
    }
};
