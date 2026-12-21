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
        Schema::table('leads', function (Blueprint $table) {
            $table->string('source_url')->nullable()->after('source');
            // Idempotency key for the server-to-server lead webhook — a
            // retry with the same external_id returns the existing lead
            // instead of creating a duplicate. See LeadIntakeService.
            $table->string('external_id')->nullable()->unique()->after('source_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['source_url', 'external_id']);
        });
    }
};
