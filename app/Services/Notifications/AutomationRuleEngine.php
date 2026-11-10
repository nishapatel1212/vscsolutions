<?php

namespace App\Services\Notifications;

use App\Jobs\SendQueuedEmailJob;
use App\Jobs\SendSmsJob;
use App\Mail\MarketingEmail;
use App\Models\AutomationRule;
use App\Models\EmailSend;
use App\Models\Quote;
use App\Models\ServiceJob;
use App\Models\SmsSend;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * Finds records due for an AutomationRule, renders the linked template, and
 * sends via queued jobs (App\Jobs\SendSmsJob / SendQueuedEmailJob) which
 * themselves use the existing SmsDriver / Mailable pattern — never a vendor
 * SDK directly. Idempotent via the related_type/related_id columns on
 * sms_sends/email_sends (a row is written with status='queued' before
 * dispatch, which is enough on its own to block a duplicate queue on the
 * next run), and only sends inside quiet hours (8am-8pm in the app
 * timezone). See notifications:send-due (app/Console/Commands).
 */
class AutomationRuleEngine
{
    public const TIMEZONE = 'Australia/Melbourne';
    public const QUIET_HOURS_START = 8;
    public const QUIET_HOURS_END = 20;

    public function isWithinQuietHours(?Carbon $now = null): bool
    {
        $now = ($now ?? now())->clone()->timezone(self::TIMEZONE);

        return $now->hour >= self::QUIET_HOURS_START && $now->hour < self::QUIET_HOURS_END;
    }

    /**
     * @return array<int, array{rule: AutomationRule, record: mixed, customer_name: string, phone: ?string, email: ?string, placeholders: array<string,string>}>
     */
    public function findDue(AutomationRule $rule, ?Carbon $now = null): array
    {
        $now = ($now ?? now())->clone()->timezone(self::TIMEZONE);

        return match ($rule->trigger_type) {
            'job_reminder' => $this->findDueJobReminders($rule, $now),
            'quote_followup' => $this->findDueQuoteFollowups($rule, $now),
            'invoice_due' => $this->findDueInvoiceReminders($rule, $now),
            default => [],
        };
    }

    private function offsetInterval(AutomationRule $rule): \DateInterval
    {
        return $rule->offset_unit === 'hours'
            ? new \DateInterval("PT{$rule->offset_value}H")
            : new \DateInterval("P{$rule->offset_value}D");
    }

    private function findDueJobReminders(AutomationRule $rule, Carbon $now): array
    {
        // job_reminder is "before" the job — due once now has reached
        // (scheduled start - offset), and not yet past the scheduled start.
        $offsetInterval = $this->offsetInterval($rule);
        $windowEnd = $now->clone()->add($offsetInterval)->addDay();

        $jobs = ServiceJob::with('customer')
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->whereDate('scheduled_date', '>=', $now->toDateString())
            ->whereDate('scheduled_date', '<=', $windowEnd->toDateString())
            ->get();

        $due = [];
        foreach ($jobs as $job) {
            if (!$job->customer) {
                continue;
            }

            $scheduledAt = Carbon::parse($job->scheduled_date->toDateString() . ' ' . ($job->start_time ?? '00:00:00'), self::TIMEZONE);
            $naiveDueAt = $scheduledAt->clone()->sub($offsetInterval);

            // Quiet hours (8am-8pm) normally push a due reminder forward to
            // the next 8am. But if the job itself starts before 8am, that
            // would mean sending the reminder after the job has already
            // started — so for job_reminder specifically, an early-morning
            // due time is pulled BACK to 8pm the evening before instead. A
            // due time that lands in the evening (8pm-midnight) still just
            // defers forward to the next 8am as normal.
            if ($naiveDueAt->hour < self::QUIET_HOURS_START) {
                $dueAt = $naiveDueAt->clone()->subDay()->setTime(self::QUIET_HOURS_END, 0);
            } elseif ($naiveDueAt->hour >= self::QUIET_HOURS_END) {
                $dueAt = $naiveDueAt->clone()->addDay()->setTime(self::QUIET_HOURS_START, 0);
            } else {
                $dueAt = $naiveDueAt;
            }

            if ($dueAt->gte($scheduledAt)) {
                // Even the clamped/deferred send time would be at or after
                // the job's start — too short an offset to respect quiet
                // hours at all. Skip rather than ever send a reminder for a
                // job that's already started.
                Log::info('Automation: job_reminder skipped — no quiet-hours-safe send time before job start', [
                    'job_id' => $job->id,
                    'rule_id' => $rule->id,
                    'scheduled_at' => $scheduledAt->toDateTimeString(),
                ]);

                continue;
            }

            if ($now->lt($dueAt) || $now->gte($scheduledAt)) {
                continue;
            }

            $due[] = [
                'rule' => $rule,
                'record' => $job,
                'customer_name' => $job->customer->name,
                'phone' => $job->customer->phone,
                'email' => $job->customer->email,
                'placeholders' => [
                    '{{name}}' => $job->customer->name,
                    '{{job_date}}' => $job->scheduled_date->format('d/m/Y'),
                    '{{job_time}}' => $job->start_time ? Carbon::parse($job->start_time)->format('g:ia') : '',
                ],
            ];
        }

        return $due;
    }

    private function findDueQuoteFollowups(AutomationRule $rule, Carbon $now): array
    {
        $threshold = $now->clone()->sub($this->offsetInterval($rule));

        $quotes = Quote::where('type', 'quote')
            ->where('status', 'sent')
            ->whereNotNull('sent_at')
            ->where('sent_at', '<=', $threshold)
            ->get();

        $due = [];
        foreach ($quotes as $quote) {
            // status='sent' alone isn't enough — a quote that's gone stale
            // (isExpired()) must stop getting follow-ups too, even though
            // its status column is still literally 'sent'.
            if ($quote->isExpired()) {
                continue;
            }

            if (empty($quote->customer_email) && empty($quote->customer_phone)) {
                continue;
            }

            $due[] = [
                'rule' => $rule,
                'record' => $quote,
                'customer_name' => $quote->customer_name,
                'phone' => $quote->customer_phone,
                'email' => $quote->customer_email,
                'placeholders' => [
                    '{{name}}' => $quote->customer_name,
                    '{{quote_number}}' => $quote->quote_number,
                    '{{amount}}' => number_format((float) $quote->total, 2),
                ],
            ];
        }

        return $due;
    }

    /**
     * Source of truth for "is this invoice still owed money": always the
     * live payment_status/balance_remaining accessors (computed from actual
     * Payment rows), never the quotes.status column alone. status is kept
     * roughly in sync for convenience/display (auto-flipped to 'paid' once
     * balance hits 0 — see PaymentController/StripeWebhookController), but
     * reminder logic here re-verifies against the real balance every run,
     * so it can never nag a fully-paid invoice even if that mirror field
     * were ever stale.
     */
    private function findDueInvoiceReminders(AutomationRule $rule, Carbon $now): array
    {
        $threshold = $now->clone()->sub($this->offsetInterval($rule))->toDateString();

        $invoices = Quote::where('type', 'invoice')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $threshold)
            ->with('payments')
            ->get()
            ->filter(fn (Quote $invoice) => $invoice->balance_remaining > 0);

        $due = [];
        foreach ($invoices as $invoice) {
            if (empty($invoice->customer_email) && empty($invoice->customer_phone)) {
                continue;
            }

            $due[] = [
                'rule' => $rule,
                'record' => $invoice,
                'customer_name' => $invoice->customer_name,
                'phone' => $invoice->customer_phone,
                'email' => $invoice->customer_email,
                'placeholders' => [
                    '{{name}}' => $invoice->customer_name,
                    '{{invoice_number}}' => $invoice->quote_number,
                    // The remaining balance, not the original total — a
                    // partially-paid invoice should remind for what's
                    // actually still owed.
                    '{{amount}}' => number_format($invoice->balance_remaining, 2),
                    '{{payment_link}}' => $this->paymentLink($invoice),
                ],
            ];
        }

        return $due;
    }

    public function paymentLink(Quote $invoice): string
    {
        return URL::temporarySignedRoute('pay.show', now()->addDays(30), ['invoice' => $invoice->id]);
    }

    public function alreadySent(AutomationRule $rule, $record): bool
    {
        $relatedType = get_class($record);

        if ($rule->channel === 'sms') {
            return SmsSend::where('automation_rule_id', $rule->id)
                ->where('related_type', $relatedType)
                ->where('related_id', $record->id)
                ->exists();
        }

        return EmailSend::where('automation_rule_id', $rule->id)
            ->where('related_type', $relatedType)
            ->where('related_id', $record->id)
            ->exists();
    }

    public function renderMessage(string $body, array $placeholders): string
    {
        $placeholders['{{company_name}}'] = company('company_name', '');

        return str_replace(array_keys($placeholders), array_values($placeholders), $body);
    }

    /**
     * Send one due item and log the result. Returns the created Send row.
     */
    public function send(array $due)
    {
        /** @var AutomationRule $rule */
        $rule = $due['rule'];
        $record = $due['record'];

        if ($rule->channel === 'sms') {
            return $this->sendSms($rule, $record, $due);
        }

        return $this->sendEmail($rule, $record, $due);
    }

    private function sendSms(AutomationRule $rule, $record, array $due): ?SmsSend
    {
        if (empty($due['phone']) || !$rule->smsTemplate) {
            return null;
        }

        $message = $this->renderMessage($rule->smsTemplate->message, $due['placeholders']);

        $smsSend = SmsSend::create([
            'sms_template_id' => $rule->sms_template_id,
            'customer_id' => $record->customer_id ?? null,
            'sent_by' => null,
            'phone' => $due['phone'],
            'message' => $message,
            'status' => 'queued',
            'related_type' => get_class($record),
            'related_id' => $record->id,
            'automation_rule_id' => $rule->id,
        ]);

        SendSmsJob::dispatch($due['phone'], $message, $smsSend->id);

        return $smsSend;
    }

    private function sendEmail(AutomationRule $rule, $record, array $due): ?EmailSend
    {
        if (empty($due['email']) || !$rule->emailTemplate) {
            return null;
        }

        $body = $this->renderMessage($rule->emailTemplate->body, $due['placeholders']);

        $emailSend = EmailSend::create([
            'email_template_id' => $rule->email_template_id,
            'customer_id' => $record->customer_id ?? null,
            'sent_by' => null,
            'email' => $due['email'],
            'status' => 'queued',
            'related_type' => get_class($record),
            'related_id' => $record->id,
            'automation_rule_id' => $rule->id,
        ]);

        SendQueuedEmailJob::dispatch(
            new MarketingEmail($rule->emailTemplate->subject, $body),
            $due['email'],
            $emailSend->id,
        );

        return $emailSend;
    }
}
