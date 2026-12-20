<?php

namespace App\Console\Commands;

use App\Services\Notifications\WorkflowEngine;
use Illuminate\Console\Command;

class ProcessDueWorkflows extends Command
{
    /**
     * php artisan workflows:process-due [--dry-run]
     *
     * Runs every 15 minutes via the scheduler (see app/Console/Kernel.php),
     * right alongside notifications:send-due. Advances every active
     * WorkflowRun whose next_run_at is due: sends the current step (or
     * cancels the run if its stop_if condition matches), then schedules the
     * next step or marks the run completed. Also scans for newly-stale
     * leads on every tick (see WorkflowEngine::startStaleLeadWorkflows) —
     * skipped during --dry-run so a preview run has no side effects.
     */
    protected $signature = 'workflows:process-due {--dry-run : Preview what would happen without sending}';

    protected $description = 'Advance due workflow runs — send the current step or cancel per its stop condition';

    public function handle(WorkflowEngine $engine): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $results = $engine->processDue(now(), $dryRun);

        if (empty($results)) {
            $this->info('No due workflow steps.');

            return self::SUCCESS;
        }

        foreach ($results as $item) {
            $run = $item['run'];
            $this->line("Workflow run #{$run->id} ({$run->related_type} #{$run->related_id}): {$item['result']}");
        }

        $this->info(($dryRun ? 'Dry run complete. ' : 'Done. ') . count($results) . ' workflow run(s) processed.');

        return self::SUCCESS;
    }
}
