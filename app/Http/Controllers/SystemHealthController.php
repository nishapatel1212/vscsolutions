<?php

namespace App\Http\Controllers;

use App\Console\Commands\SchedulerHeartbeat;
use App\Providers\EventServiceProvider;
use App\Services\JobClassifier;
use App\Services\Python\PythonSidecar;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SystemHealthController extends Controller
{
    /**
     * schedule:heartbeat runs every minute — anything older than this means
     * cron has stopped, not just a slow run.
     */
    public const HEARTBEAT_STALE_AFTER_MINUTES = 10;

    public function index()
    {
        $heartbeat = Cache::get(SchedulerHeartbeat::CACHE_KEY);
        $schedulerStale = !$heartbeat || $heartbeat->lt(now()->subMinutes(self::HEARTBEAT_STALE_AFTER_MINUTES));

        $lastBackup = Cache::get(EventServiceProvider::LAST_SUCCESSFUL_BACKUP_CACHE_KEY);

        $queueBacklog = DB::table('jobs')->count();
        $failedJobs = DB::table('failed_jobs')->count();

        $debugMisconfigured = config('app.debug') && !app()->environment('local', 'testing');

        return view('admin_panel.settings.system_health.index', [
            'heartbeat' => $heartbeat,
            'schedulerStale' => $schedulerStale,
            'lastBackup' => $lastBackup,
            'queueBacklog' => $queueBacklog,
            'failedJobs' => $failedJobs,
            'smsDriver' => config('sms.driver', 'log'),
            'paymentsDriver' => config('payments.driver', 'manual'),
            'mailMailer' => config('mail.default'),
            'queueConnection' => config('queue.default'),
            'appEnv' => config('app.env'),
            'appDebug' => config('app.debug'),
            'debugMisconfigured' => $debugMisconfigured,
            'shellExecAvailable' => function_exists('shell_exec')
                && !in_array('shell_exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true),
            'pythonSidecarEnabled' => (bool) config('latin.use_python'),
            'activeJobClassifier' => app(JobClassifier::class)->activeDriver(),
        ]);
    }
}
