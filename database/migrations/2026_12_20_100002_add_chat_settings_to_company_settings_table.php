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
            $table->boolean('chat_enabled')->default(true)->after('quote_valid_days');
            // Per-weekday open/close in the app timezone, e.g.
            // {"mon":{"open":"08:00","close":"17:00"}, "sun":null}
            $table->json('chat_hours')->nullable()->after('chat_enabled');
            $table->string('chat_greeting')->nullable()->after('chat_hours');
            $table->string('chat_offline_message')->nullable()->after('chat_greeting');
            $table->unsignedInteger('chat_handover_minutes')->default(3)->after('chat_offline_message');
            $table->enum('chat_alert_channel', ['sms', 'email', 'both'])->default('email')->after('chat_handover_minutes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'chat_enabled',
                'chat_hours',
                'chat_greeting',
                'chat_offline_message',
                'chat_handover_minutes',
                'chat_alert_channel',
            ]);
        });
    }
};
