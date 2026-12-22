<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE workflows MODIFY trigger_event ENUM('lead_created', 'quote_sent', 'job_completed', 'lead_stale', 'worker_applied') NOT NULL");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE workflows MODIFY trigger_event ENUM('lead_created', 'quote_sent', 'job_completed', 'lead_stale') NOT NULL");
        }
    }
};
