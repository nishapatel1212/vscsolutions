<?php

namespace App\Services\Notifications;

use App\Contracts\SmsDriver;
use App\Mail\MarketingEmail;
use App\Models\AutomationRule;
use App\Models\EmailSend;
use App\Models\Quote;
use App\Models\ServiceJob;
use App\Models\SmsSend;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Finds records due for an AutomationRule, renders the linked template, and
 * sends via the existing SmsDriver / Mailable pattern — never a vendor SDK
 * directly. Idempotent via the related_type/related_id columns on
 * sms_sends/email_sends, and only sends inside quiet hours (8am-8pm in the
 * app timezone). See notifications:send-due (app/Console/Commands).
 */
class AutomationRuleEngine
{
    public const TIMEZONE = 'Australia/Melbourne';
    public const QUIET_HOURS_START = 8;
    public const QUIET_HOURS_END = 20;

    public function __construct(private SmsDriver $smsDriver)
    {
    }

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
            $dueAt = $scheduledAt->clone()->sub($offsetInterval);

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

    private function findDueInvoiceReminders(AutomationRule $rule, Carbon $now): array
    {
        $threshold = $now->clone()->sub($this->offsetInterval($rule))->toDateString();

        $invoices = Quote::where('type', 'invoice')
            ->where('status', 'unpaid')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $threshold)
            ->get();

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
                    '{{amount}}' => number_format((float) $invoice->total, 2),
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
        $result = $this->smsDriver->send($due['phone'], $message);

        return SmsSend::create([
            'sms_template_id' => $rule->sms_template_id,
            'customer_id' => $record->customer_id ?? null,
            'sent_by' => null,
            'phone' => $due['phone'],
            'message' => $message,
            'status' => $result['status'],
            'error' => $result['error'],
            'related_type' => get_class($record),
            'related_id' => $record->id,
            'automation_rule_id' => $rule->id,
        ]);
    }

    private function sendEmail(AutomationRule $rule, $record, array $due): ?EmailSend
    {
        if (empty($due['email']) || !$rule->emailTemplate) {
            return null;
        }

        $body = $this->renderMessage($rule->emailTemplate->body, $due['placeholders']);

        try {
            Mail::to($due['email'])->send(new MarketingEmail($rule->emailTemplate->subject, $body));

            return EmailSend::create([
                'email_template_id' => $rule->email_template_id,
                'customer_id' => $record->customer_id ?? null,
                'sent_by' => null,
                'email' => $due['email'],
                'status' => 'sent',
                'related_type' => get_class($record),
                'related_id' => $record->id,
                'automation_rule_id' => $rule->id,
            ]);
        } catch (\Throwable $e) {
            return EmailSend::create([
                'email_template_id' => $rule->email_template_id,
                'customer_id' => $record->customer_id ?? null,
                'sent_by' => null,
                'email' => $due['email'],
                'status' => 'failed',
                'error' => $e->getMessage(),
                'related_type' => get_class($record),
                'related_id' => $record->id,
                'automation_rule_id' => $rule->id,
            ]);
        }
    }
}
