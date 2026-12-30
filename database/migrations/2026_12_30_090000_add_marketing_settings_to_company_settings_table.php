<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->unsignedInteger('marketing_daily_cap')->default(250)->after('chat_session_hours');
            // Extra disclaimer/address line appended under the auto-built
            // ABN/phone footer on every marketing email — see
            // MarketingMailer::buildFooter().
            $table->text('marketing_footer_text')->nullable()->after('marketing_daily_cap');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn(['marketing_daily_cap', 'marketing_footer_text']);
        });
    }
};
