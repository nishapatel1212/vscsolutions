<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Portal auth lives directly on the `customers` table rather than a
 * separate customer_accounts table: a Customer *is* the portal identity
 * here (one login per customer, no multi-user-per-customer requirement in
 * the spec), so a second table would only add a join for zero benefit.
 * `password` stays nullable — a Customer row exists long before anyone
 * sets a password (created by staff, or via a lead conversion); portal
 * access only becomes possible once password is set (invite or self-
 * register) and email_verified_at is set.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('password')->nullable()->after('notes');
            $table->timestamp('email_verified_at')->nullable()->after('password');
            $table->rememberToken()->after('email_verified_at');
            $table->timestamp('portal_invited_at')->nullable()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['password', 'email_verified_at', 'remember_token', 'portal_invited_at']);
        });
    }
};
