<?php

namespace App\Services\Notifications;

use App\Jobs\SendQueuedEmailJob;
use App\Jobs\SendSmsJob;
use App\Mail\MarketingEmail;
use App\Models\EmailSend;
use App\Models\Lead;
use App\Models\SmsSend;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Models\WorkflowStep;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Multi-step sequences on top of the same SMS/Email template + queued-job
 * sending infrastructure AutomationRuleEngine already uses. Separate,
 * additive system — AutomationRuleEngine (single-trigger rules) is
 * untouched and keeps running side by side. See notifications:send-due vs
 * workflows:process-due.
 */
class WorkflowEngine
{
    /**
     * A lead with no activity for this many days is considered stale and
     * eligible for a 'lead_stale' workflow. A fixed default for now, not
     * wired to a Settings field.
     */
    public const STALE_LEAD_DAYS = 2;

    /**
     * Start every enabled workflow for this trigger event against $record,
     * unless a run already exists for that (workflow, record) pair.
     */
    public function startAllFor(string $triggerEvent, $record): void
    {
        $workflows = Workflow::where('trigger_event', $triggerEvent)
            ->where('enabled', true)
            ->with('steps')
            ->get();

        foreach ($workflows as $workflow) {
            $this->start($workflow, $record);
        }
    }

    public function start(Workflow $workflow, $record): ?WorkflowRun
    {
        $relatedType = get_class($record);

        $exists = WorkflowRun::where('workflow_id', $workflow->id)
            ->where('related_type', $relatedType)
            ->where('related_id', $record->id)
            ->exists();

        if ($exists) {
            return null;
        }

        $firstStep = $workflow->steps->first();

        if (!$firstStep) {
            return null;
        }

        return WorkflowRun::create([
            'workflow_id' => $workflow->id,
            'related_type' => $relatedType,
            'related_id' => $record->id,
            'current_step' => 0,
            'status' => 'active',
            'next_run_at' => now()->add($firstStep->delayInterval()),
            'started_at' => now(),
        ]);
    }

    /**
     * @return array<int, array{run: WorkflowRun, result: string}>
     */
    public function processDue(?Carbon $now = null, bool $dryRun = false): array
    {
        $now = $now ?? now();

        if (!$dryRun) {
            $this->startStaleLeadWorkflows($now);
        }

        $runs = WorkflowRun::where('status', 'active')
            ->where('next_run_at', '<=', $now)
            ->with('workflow.steps')
            ->get();

        $results = [];

        foreach ($runs as $run) {
            $results[] = [
                'run' => $run,
                'result' => $dryRun ? $this->previewAdvance($run) : $this->advance($run),
            ];
        }

        return $results;
    }

    /**
     * Periodic scan for the time-based 'lead_stale' trigger — there's no
     * natural event to hook, so this runs on every workflows:process-due
     * tick. The unique run guard in start() prevents re-triggering a lead
     * that's already in (or already finished) a stale-lead sequence.
     */
    private function startStaleLeadWorkflows(Carbon $now): void
    {
        $workflows = Workflow::where('trigger_event', 'lead_stale')
            ->where('enabled', true)
            ->with('steps')
            ->get();

        if ($workflows->isEmpty()) {
            return;
        }

        $staleLeads = Lead::where('status', 'new')
            ->where('created_at', '<=', $now->clone()->subDays(self::STALE_LEAD_DAYS))
            ->get();

        foreach ($staleLeads as $lead) {
            foreach ($workflows as $workflow) {
                $this->start($workflow, $lead);
            }
        }
    }

    private function previewAdvance(WorkflowRun $run): string
    {
        $step = $run->currentStep();

        if (!$step) {
            return 'would complete (no step)';
        }

        $record = $run->related();

        if (!$record) {
            return 'would cancel (record missing)';
        }

        if ($step->stopConditionMatches($record)) {
            return "would cancel (stop_if: {$step->stop_if_field} {$step->stop_if_operator} {$step->stop_if_value})";
        }

        return "would send step #{$run->current_step} via {$step->channel}";
    }

    public function advance(WorkflowRun $run): string
    {
        $step = $run->currentStep();

        if (!$step) {
            $run->update(['status' => 'completed', 'completed_at' => now()]);

            return 'completed (no step)';
        }

        $record = $run->related();

        if (!$record) {
            $run->update(['status' => 'cancelled', 'cancel_reason' => 'Related record no longer exists', 'next_run_at' => null]);
            Log::info('Workflow run cancelled — related record missing', ['workflow_run_id' => $run->id]);

            return 'cancelled (record missing)';
        }

        if ($step->stopConditionMatches($record)) {
            $reason = "Stop condition met: {$step->stop_if_field} {$step->stop_if_operator} {$step->stop_if_value}";
            $run->update(['status' => 'cancelled', 'cancel_reason' => $reason, 'next_run_at' => null]);
            Log::info('Workflow run cancelled — stop condition matched', [
                'workflow_run_id' => $run->id,
                'reason' => $reason,
            ]);

            return 'cancelled (stop condition)';
        }

        $this->sendStep($step, $run, $record);

        $nextStep = $run->workflow->steps->get($run->current_step + 1);

        if ($nextStep) {
            $run->update([
                'current_step' => $run->current_step + 1,
                'next_run_at' => now()->add($nextStep->delayInterval()),
            ]);

            return 'sent, advanced to next step';
        }

        $run->update([
            'current_step' => $run->current_step + 1,
            'status' => 'completed',
            'completed_at' => now(),
            'next_run_at' => null,
        ]);

        return 'sent, completed';
    }

    private function sendStep(WorkflowStep $step, WorkflowRun $run, $record): void
    {
        if ($step->channel === 'sms') {
            $this->sendSms($step, $run, $record);
        } else {
            $this->sendEmail($step, $run, $record);
        }
    }

    private function placeholders($record): array
    {
        return [
            '{{name}}' => data_get($record, 'customer_name') ?? data_get($record, 'name') ?? '',
            '{{company_name}}' => company('company_name', ''),
        ];
    }

    private function renderMessage(string $body, array $placeholders): string
    {
        return str_replace(array_keys($placeholders), array_values($placeholders), $body);
    }

    private function sendSms(WorkflowStep $step, WorkflowRun $run, $record): ?SmsSend
    {
        $phone = data_get($record, 'phone') ?? data_get($record, 'customer_phone');

        if (empty($phone) || !$step->smsTemplate) {
            return null;
        }

        $message = $this->renderMessage($step->smsTemplate->message, $this->placeholders($record));

        $smsSend = SmsSend::create([
            'sms_template_id' => $step->sms_template_id,
            'customer_id' => data_get($record, 'customer_id'),
            'sent_by' => null,
            'phone' => $phone,
            'message' => $message,
            'status' => 'queued',
            'related_type' => get_class($record),
            'related_id' => $record->id,
            'workflow_run_id' => $run->id,
        ]);

        SendSmsJob::dispatch($phone, $message, $smsSend->id);

        return $smsSend;
    }

    private function sendEmail(WorkflowStep $step, WorkflowRun $run, $record): ?EmailSend
    {
        $email = data_get($record, 'email') ?? data_get($record, 'customer_email');

        if (empty($email) || !$step->emailTemplate) {
            return null;
        }

        $body = $this->renderMessage($step->emailTemplate->body, $this->placeholders($record));

        $emailSend = EmailSend::create([
            'email_template_id' => $step->email_template_id,
            'customer_id' => data_get($record, 'customer_id'),
            'sent_by' => null,
            'email' => $email,
            'status' => 'queued',
            'related_type' => get_class($record),
            'related_id' => $record->id,
            'workflow_run_id' => $run->id,
        ]);

        SendQueuedEmailJob::dispatch(
            new MarketingEmail($step->emailTemplate->subject, $body),
            $email,
            $emailSend->id,
        );

        return $emailSend;
    }
}
