<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sms_sends', function (Blueprint $table) {
            // What automation triggered this send (e.g. App\Models\ServiceJob / #12) —
            // used to guarantee a rule never fires twice for the same record.
            $table->string('related_type')->nullable()->after('error');
            $table->unsignedBigInteger('related_id')->nullable()->after('related_type');
            $table->foreignId('automation_rule_id')->nullable()->after('related_id')->constrained()->nullOnDelete();
            $table->index(['related_type', 'related_id', 'automation_rule_id']);
        });

        Schema::table('email_sends', function (Blueprint $table) {
            $table->string('related_type')->nullable()->after('error');
            $table->unsignedBigInteger('related_id')->nullable()->after('related_type');
            $table->foreignId('automation_rule_id')->nullable()->after('related_id')->constrained()->nullOnDelete();
            $table->index(['related_type', 'related_id', 'automation_rule_id']);
        });

        // Automation can target a Quote/Invoice that has no linked Customer row.
        // Raw SQL (not ->change()) to avoid requiring doctrine/dbal just for this.
        DB::statement('ALTER TABLE sms_sends MODIFY customer_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE email_sends MODIFY customer_id BIGINT UNSIGNED NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sms_sends', function (Blueprint $table) {
            $table->dropForeign(['automation_rule_id']);
            $table->dropColumn(['related_type', 'related_id', 'automation_rule_id']);
        });

        Schema::table('email_sends', function (Blueprint $table) {
            $table->dropForeign(['automation_rule_id']);
            $table->dropColumn(['related_type', 'related_id', 'automation_rule_id']);
        });
    }
};
