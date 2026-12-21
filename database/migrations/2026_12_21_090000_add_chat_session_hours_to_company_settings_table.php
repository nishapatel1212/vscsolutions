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
        Schema::table('company_settings', function (Blueprint $table) {
            // How long a widget visitor's conversation stays "current" with
            // no new messages before the widget starts a fresh one on next
            // open, rather than reloading the old thread. The conversation
            // itself is never deleted — see ChatService::isSessionExpired().
            $table->unsignedInteger('chat_session_hours')->default(24)->after('chat_alert_channel');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('chat_session_hours');
        });
    }
};
