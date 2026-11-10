<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "accepted via portal" / "declined via portal" needs to be recorded
 * explicitly: the Auditable trait's user_id capture uses Auth::id(), which
 * only resolves the default `web` (staff) guard, so a portal-guard action
 * always logs user_id=null — indistinguishable from "nobody" without this.
 * ip_address on the audit log IS guard-independent (Request::ip()) already.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->string('accepted_via')->nullable()->after('accepted_by');
            $table->string('declined_via')->nullable()->after('declined_by');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn(['accepted_via', 'declined_via']);
        });
    }
};
