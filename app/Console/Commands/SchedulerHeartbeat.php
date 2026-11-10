<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Writes the current time to cache on every scheduler tick. The System
 * Health page (Settings > System Health) reads this to tell whether cron
 * is actually running the scheduler at all — if this timestamp goes stale
 * (see SystemHealthController::HEARTBEAT_STALE_AFTER_MINUTES), cron has
 * stopped even though the app itself is still up.
 */
class SchedulerHeartbeat extends Command
{
    public const CACHE_KEY = 'system.scheduler_heartbeat';

    protected $signature = 'schedule:heartbeat';

    protected $description = 'Record that the scheduler ran (used by the System Health page to detect a dead cron)';

    public function handle(): int
    {
        Cache::forever(self::CACHE_KEY, now());

        return self::SUCCESS;
    }
}
