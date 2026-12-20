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
        Schema::table('sms_sends', function (Blueprint $table) {
            $table->foreignId('workflow_run_id')->nullable()->after('automation_rule_id')->constrained()->nullOnDelete();
        });

        Schema::table('email_sends', function (Blueprint $table) {
            $table->foreignId('workflow_run_id')->nullable()->after('automation_rule_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sms_sends', function (Blueprint $table) {
            $table->dropForeign(['workflow_run_id']);
            $table->dropColumn('workflow_run_id');
        });

        Schema::table('email_sends', function (Blueprint $table) {
            $table->dropForeign(['workflow_run_id']);
            $table->dropColumn('workflow_run_id');
        });
    }
};
