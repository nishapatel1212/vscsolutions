<?php

namespace App\Console\Commands;

use App\Models\Worker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Flags active workers whose licence expires within 30 days. There's no
 * dedicated notification centre in this app yet, so the "in-app alert" is
 * the red banner computed live on the Workers index page (see
 * WorkerController::index) — this command's job is to log it for ops
 * visibility and to stamp licence_alert_sent_at so the same worker isn't
 * logged again every day once already flagged.
 */
class WorkerExpiryCheck extends Command
{
    protected $signature = 'workers:expiry-check';
    protected $description = 'Flag active workers whose licence expires within 30 days';

    public function handle(): int
    {
        $workers = Worker::where('status', 'active')
            ->whereNotNull('licence_expiry')
            ->whereBetween('licence_expiry', [now(), now()->addDays(30)])
            ->whereNull('licence_alert_sent_at')
            ->get();

        foreach ($workers as $worker) {
            Log::warning('Worker licence expiring within 30 days', [
                'worker_id' => $worker->id,
                'name' => $worker->name,
                'licence_expiry' => $worker->licence_expiry->toDateString(),
            ]);

            $worker->update(['licence_alert_sent_at' => now()]);
        }

        $this->info("Flagged {$workers->count()} worker(s) with an expiring licence.");

        return self::SUCCESS;
    }
}
