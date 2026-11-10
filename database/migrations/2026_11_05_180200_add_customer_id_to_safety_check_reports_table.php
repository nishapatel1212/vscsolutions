<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * safety_check_reports previously had no link to customers (only free-text
 * client_name/address) — needed for the customer portal to securely scope
 * "my reports" by ID rather than by name matching (which would be an IDOR
 * risk: names aren't unique). Nullable + no backfill: existing historical
 * reports have no reliable way to be matched to a customer automatically;
 * staff can link them via the (new) customer dropdown on the report form.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safety_check_reports', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('id')->constrained('customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('safety_check_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
    }
};
