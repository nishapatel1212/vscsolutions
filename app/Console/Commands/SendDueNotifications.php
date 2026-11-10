<?php

namespace App\Console\Commands;

use App\Models\AutomationRule;
use App\Services\Notifications\AutomationRuleEngine;
use Illuminate\Console\Command;

class SendDueNotifications extends Command
{
    /**
     * php artisan notifications:send-due [--dry-run]
     *
     * Runs every 15 minutes via the scheduler (see app/Console/Kernel.php).
     * Checks every enabled AutomationRule, finds records due per its trigger
     * type, and sends via the existing SmsDriver/Mailable pattern — unless
     * it's outside quiet hours (8am-8pm Australia/Melbourne), in which case
     * due items are simply left for the next run once quiet hours reopen.
     * Idempotent: a rule never sends twice for the same record (checked via
     * sms_sends/email_sends related_type+related_id+automation_rule_id).
     */
    protected $signature = 'notifications:send-due {--dry-run : List what would be sent without sending}';

    protected $description = 'Send due automated SMS/email notifications for enabled automation rules';

    public function handle(AutomationRuleEngine $engine): int
    {
        $dryRun = $this->option('dry-run');
        $withinQuietHours = $engine->isWithinQuietHours();

        if (!$withinQuietHours) {
            $this->info('Outside quiet hours (8am-8pm Australia/Melbourne) — quote/invoice reminders held; job reminders still checked (they clamp their own send time, see AutomationRuleEngine).');
        }

        $rules = AutomationRule::where('enabled', true)->get();

        if ($rules->isEmpty()) {
            $this->info('No enabled automation rules.');

            return self::SUCCESS;
        }

        $sentCount = 0;

        foreach ($rules as $rule) {
            // quote_followup/invoice_due have no time-of-day sensitivity of
            // their own, so they simply wait for the next in-hours run.
            // job_reminder is evaluated every run regardless — its due time
            // is already clamped to a quiet-hours-safe window per job (see
            // findDueJobReminders), including the 8pm-the-evening-before
            // edge case for jobs starting early morning.
            if ($rule->trigger_type !== 'job_reminder' && !$withinQuietHours) {
                continue;
            }

            $dueItems = $engine->findDue($rule);

            foreach ($dueItems as $due) {
                if ($engine->alreadySent($rule, $due['record'])) {
                    continue;
                }

                $recordLabel = get_class($due['record']) . ' #' . $due['record']->id;

                if ($dryRun) {
                    $this->line("[DRY RUN] Would send [{$rule->name}] via {$rule->channel} to {$due['customer_name']} for {$recordLabel}");
                    $sentCount++;
                    continue;
                }

                $engine->send($due);
                $this->line("Sent [{$rule->name}] via {$rule->channel} to {$due['customer_name']} for {$recordLabel}");
                $sentCount++;
            }
        }

        $this->info($dryRun
            ? "Dry run complete. {$sentCount} notification(s) would be sent."
            : "Done. {$sentCount} notification(s) sent.");

        return self::SUCCESS;
    }
}
