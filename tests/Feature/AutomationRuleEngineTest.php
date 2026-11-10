<?php

namespace Tests\Feature;

use App\Contracts\SmsDriver;
use App\Mail\MarketingEmail;
use App\Models\AutomationRule;
use App\Models\Customer;
use App\Models\EmailSend;
use App\Models\EmailTemplate;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\ServiceJob;
use App\Models\SmsSend;
use App\Models\SmsTemplate;
use App\Services\Notifications\AutomationRuleEngine;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AutomationRuleEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Fake SMS driver that records calls instead of logging/sending.
        $this->app->instance(SmsDriver::class, new class implements SmsDriver {
            public array $sent = [];

            public function send(string $toPhone, string $message): array
            {
                $this->sent[] = [$toPhone, $message];

                return ['status' => 'sent', 'error' => null];
            }
        });

        Mail::fake();

        // A fixed "now" inside quiet hours (8am-8pm Australia/Melbourne).
        Carbon::setTestNow(Carbon::parse('2026-01-10 10:00:00', AutomationRuleEngine::TIMEZONE));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function smsDriverSpy(): object
    {
        return $this->app->make(SmsDriver::class);
    }

    public function test_job_reminder_trigger_sends_sms_when_due(): void
    {
        $customer = Customer::create(['name' => 'Jane Doe', 'phone' => '0400000000', 'email' => 'jane@example.com']);

        $job = ServiceJob::create([
            'customer_id' => $customer->id,
            'title' => 'Switchboard upgrade',
            'scheduled_date' => '2026-01-11',
            'start_time' => '09:00:00',
            'status' => 'scheduled',
        ]);

        $template = SmsTemplate::create([
            'name' => 'Job Reminder',
            'trigger_type' => 'job_reminder',
            'message' => 'Hi {{name}}, reminder about your job on {{job_date}} at {{job_time}}.',
        ]);

        $rule = AutomationRule::create([
            'name' => 'Job Reminder (1 day before)',
            'trigger_type' => 'job_reminder',
            'channel' => 'sms',
            'sms_template_id' => $template->id,
            'offset_value' => 1,
            'offset_unit' => 'days',
            'offset_direction' => 'before',
            'enabled' => true,
        ]);

        Artisan::call('notifications:send-due');

        $this->assertDatabaseHas('sms_sends', [
            'related_type' => ServiceJob::class,
            'related_id' => $job->id,
            'automation_rule_id' => $rule->id,
        ]);

        $send = SmsSend::where('automation_rule_id', $rule->id)->where('related_id', $job->id)->first();
        $this->assertStringContainsString('Jane Doe', $send->message);
        $this->assertStringContainsString('11/01/2026', $send->message);
    }

    public function test_quote_followup_trigger_sends_email_when_due(): void
    {
        $quote = Quote::create([
            'quote_number' => '10012026A',
            'quote_date' => '2026-01-06',
            'customer_name' => 'John Smith',
            'customer_email' => 'john@example.com',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'type' => 'quote',
            'status' => 'sent',
            'sent_at' => Carbon::parse('2026-01-06 09:00:00'),
        ]);

        $template = EmailTemplate::create([
            'name' => 'Quote Follow-up',
            'subject' => 'Following up on your quote',
            'body' => 'Hi {{name}}, following up on quote {{quote_number}} for {{amount}}.',
        ]);

        $rule = AutomationRule::create([
            'name' => 'Quote Follow-up (3 days after)',
            'trigger_type' => 'quote_followup',
            'channel' => 'email',
            'email_template_id' => $template->id,
            'offset_value' => 3,
            'offset_unit' => 'days',
            'offset_direction' => 'after',
            'enabled' => true,
        ]);

        Artisan::call('notifications:send-due');

        $this->assertDatabaseHas('email_sends', [
            'related_type' => Quote::class,
            'related_id' => $quote->id,
            'automation_rule_id' => $rule->id,
            'status' => 'sent',
        ]);

        Mail::assertSent(MarketingEmail::class, function (MarketingEmail $mail) {
            return str_contains($mail->bodyHtml, 'John Smith') && str_contains($mail->bodyHtml, '10012026A');
        });
    }

    public function test_invoice_due_trigger_sends_email_when_overdue_and_unpaid(): void
    {
        $invoice = Quote::create([
            'quote_number' => 'INV-10012026A',
            'quote_date' => '2026-01-01',
            'customer_name' => 'Acme Pty Ltd',
            'customer_email' => 'accounts@acme.example',
            'subtotal' => 500,
            'tax' => 0,
            'total' => 500,
            'type' => 'invoice',
            'status' => 'unpaid',
            'due_date' => '2026-01-01',
        ]);

        $template = EmailTemplate::create([
            'name' => 'Invoice Due Reminder',
            'subject' => 'Invoice overdue',
            'body' => 'Hi {{name}}, invoice {{invoice_number}} for {{amount}} is overdue.',
        ]);

        $rule = AutomationRule::create([
            'name' => 'Invoice Due Reminder (7 days after)',
            'trigger_type' => 'invoice_due',
            'channel' => 'email',
            'email_template_id' => $template->id,
            'offset_value' => 7,
            'offset_unit' => 'days',
            'offset_direction' => 'after',
            'enabled' => true,
        ]);

        // "now" (2026-01-10) is only 9 days after due_date — due.
        Artisan::call('notifications:send-due');

        $this->assertDatabaseHas('email_sends', [
            'related_type' => Quote::class,
            'related_id' => $invoice->id,
            'automation_rule_id' => $rule->id,
        ]);
    }

    public function test_rule_never_sends_twice_for_the_same_record(): void
    {
        $customer = Customer::create(['name' => 'Jane Doe', 'phone' => '0400000000']);

        $job = ServiceJob::create([
            'customer_id' => $customer->id,
            'title' => 'Switchboard upgrade',
            'scheduled_date' => '2026-01-11',
            'start_time' => '09:00:00',
            'status' => 'scheduled',
        ]);

        $template = SmsTemplate::create([
            'name' => 'Job Reminder',
            'trigger_type' => 'job_reminder',
            'message' => 'Hi {{name}}, reminder.',
        ]);

        $rule = AutomationRule::create([
            'name' => 'Job Reminder (1 day before) ' . uniqid(),
            'trigger_type' => 'job_reminder',
            'channel' => 'sms',
            'sms_template_id' => $template->id,
            'offset_value' => 1,
            'offset_unit' => 'days',
            'offset_direction' => 'before',
            'enabled' => true,
        ]);

        Artisan::call('notifications:send-due');
        Artisan::call('notifications:send-due');

        $sendsForThisRuleAndJob = SmsSend::where('related_id', $job->id)
            ->where('related_type', ServiceJob::class)
            ->where('automation_rule_id', $rule->id)
            ->count();

        $this->assertSame(1, $sendsForThisRuleAndJob);
    }

    public function test_dry_run_does_not_send_or_log_anything(): void
    {
        $customer = Customer::create(['name' => 'Jane Doe', 'phone' => '0400000000']);

        $job = ServiceJob::create([
            'customer_id' => $customer->id,
            'title' => 'Switchboard upgrade',
            'scheduled_date' => '2026-01-11',
            'start_time' => '09:00:00',
            'status' => 'scheduled',
        ]);

        $template = SmsTemplate::create([
            'name' => 'Job Reminder',
            'trigger_type' => 'job_reminder',
            'message' => 'Hi {{name}}, reminder.',
        ]);

        AutomationRule::create([
            'name' => 'Job Reminder (1 day before)',
            'trigger_type' => 'job_reminder',
            'channel' => 'sms',
            'sms_template_id' => $template->id,
            'offset_value' => 1,
            'offset_unit' => 'days',
            'offset_direction' => 'before',
            'enabled' => true,
        ]);

        $exitCode = Artisan::call('notifications:send-due', ['--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('DRY RUN', $output);
        $this->assertSame(0, SmsSend::where('related_id', $job->id)->where('related_type', ServiceJob::class)->count());
        $this->assertCount(0, $this->smsDriverSpy()->sent);
    }

    public function test_quiet_hours_hold_due_notifications_until_8am(): void
    {
        // 9:30pm Melbourne — outside the 8am-8pm window.
        Carbon::setTestNow(Carbon::parse('2026-01-10 21:30:00', AutomationRuleEngine::TIMEZONE));

        $customer = Customer::create(['name' => 'Jane Doe', 'phone' => '0400000000']);

        $job = ServiceJob::create([
            'customer_id' => $customer->id,
            'title' => 'Switchboard upgrade',
            'scheduled_date' => '2026-01-11',
            'start_time' => '21:00:00',
            'status' => 'scheduled',
        ]);

        $template = SmsTemplate::create([
            'name' => 'Job Reminder',
            'trigger_type' => 'job_reminder',
            'message' => 'Hi {{name}}, reminder.',
        ]);

        $rule = AutomationRule::create([
            'name' => 'Job Reminder (1 day before) ' . uniqid(),
            'trigger_type' => 'job_reminder',
            'channel' => 'sms',
            'sms_template_id' => $template->id,
            'offset_value' => 1,
            'offset_unit' => 'days',
            'offset_direction' => 'before',
            'enabled' => true,
        ]);

        Artisan::call('notifications:send-due');

        $sendsForJob = fn () => SmsSend::where('related_id', $job->id)
            ->where('related_type', ServiceJob::class)
            ->where('automation_rule_id', $rule->id)
            ->count();

        $this->assertSame(0, $sendsForJob());
        $this->assertCount(0, $this->smsDriverSpy()->sent);

        // Move forward to 8:05am the next morning — inside quiet hours — should now send.
        Carbon::setTestNow(Carbon::parse('2026-01-11 08:05:00', AutomationRuleEngine::TIMEZONE));

        Artisan::call('notifications:send-due');

        $this->assertSame(1, $sendsForJob());
    }

    public function test_paid_invoice_gets_no_due_reminder(): void
    {
        $invoice = Quote::create([
            'quote_number' => 'INV-PAID-A',
            'quote_date' => '2026-01-01',
            'customer_name' => 'Acme Pty Ltd',
            'customer_email' => 'accounts@acme.example',
            'subtotal' => 500,
            'tax' => 0,
            'total' => 500,
            'type' => 'invoice',
            'status' => 'paid',
            'due_date' => '2026-01-01',
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => 500,
            'method' => 'bank_transfer',
            'paid_at' => '2026-01-02',
        ]);

        $template = EmailTemplate::create([
            'name' => 'Invoice Due Reminder',
            'subject' => 'Invoice overdue',
            'body' => 'Hi {{name}}, invoice {{invoice_number}} for {{amount}} is overdue.',
        ]);

        $rule = AutomationRule::create([
            'name' => 'Invoice Due Reminder (7 days after)',
            'trigger_type' => 'invoice_due',
            'channel' => 'email',
            'email_template_id' => $template->id,
            'offset_value' => 7,
            'offset_unit' => 'days',
            'offset_direction' => 'after',
            'enabled' => true,
        ]);

        Artisan::call('notifications:send-due');

        $this->assertDatabaseMissing('email_sends', [
            'related_type' => Quote::class,
            'related_id' => $invoice->id,
            'automation_rule_id' => $rule->id,
        ]);
    }

    public function test_partially_paid_invoice_still_reminds_with_remaining_balance(): void
    {
        $invoice = Quote::create([
            'quote_number' => 'INV-PARTIAL-A',
            'quote_date' => '2026-01-01',
            'customer_name' => 'Acme Pty Ltd',
            'customer_email' => 'accounts@acme.example',
            'subtotal' => 500,
            'tax' => 0,
            'total' => 500,
            'type' => 'invoice',
            'status' => 'unpaid',
            'due_date' => '2026-01-01',
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => 200,
            'method' => 'bank_transfer',
            'paid_at' => '2026-01-02',
        ]);

        $template = EmailTemplate::create([
            'name' => 'Invoice Due Reminder',
            'subject' => 'Invoice overdue',
            'body' => 'Hi {{name}}, invoice {{invoice_number}} for {{amount}} is overdue.',
        ]);

        $rule = AutomationRule::create([
            'name' => 'Invoice Due Reminder (7 days after)',
            'trigger_type' => 'invoice_due',
            'channel' => 'email',
            'email_template_id' => $template->id,
            'offset_value' => 7,
            'offset_unit' => 'days',
            'offset_direction' => 'after',
            'enabled' => true,
        ]);

        Artisan::call('notifications:send-due');

        $this->assertDatabaseHas('email_sends', [
            'related_type' => Quote::class,
            'related_id' => $invoice->id,
            'automation_rule_id' => $rule->id,
        ]);

        Mail::assertSent(MarketingEmail::class, function (MarketingEmail $mail) {
            return str_contains($mail->bodyHtml, '300.00') && !str_contains($mail->bodyHtml, '500.00');
        });
    }

    public function test_draft_quote_gets_no_followup(): void
    {
        $quote = Quote::create([
            'quote_number' => 'Q-DRAFT-A',
            'quote_date' => '2026-01-06',
            'customer_name' => 'John Smith',
            'customer_email' => 'john@example.com',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'type' => 'quote',
            'status' => 'draft',
            'sent_at' => null,
        ]);

        $this->assertNoFollowupSentFor($quote);
    }

    public function test_accepted_quote_gets_no_followup(): void
    {
        $quote = Quote::create([
            'quote_number' => 'Q-ACCEPTED-A',
            'quote_date' => '2026-01-06',
            'customer_name' => 'John Smith',
            'customer_email' => 'john@example.com',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'type' => 'quote',
            'status' => 'accepted',
            'sent_at' => Carbon::parse('2026-01-06 09:00:00'),
            'accepted_at' => Carbon::parse('2026-01-07 09:00:00'),
        ]);

        $this->assertNoFollowupSentFor($quote);
    }

    public function test_declined_quote_gets_no_followup(): void
    {
        $quote = Quote::create([
            'quote_number' => 'Q-DECLINED-A',
            'quote_date' => '2026-01-06',
            'customer_name' => 'John Smith',
            'customer_email' => 'john@example.com',
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'type' => 'quote',
            'status' => 'declined',
            'sent_at' => Carbon::parse('2026-01-06 09:00:00'),
            'declined_at' => Carbon::parse('2026-01-07 09:00:00'),
        ]);

        $this->assertNoFollowupSentFor($quote);
    }

    private function assertNoFollowupSentFor(Quote $quote): void
    {
        $template = EmailTemplate::create([
            'name' => 'Quote Follow-up',
            'subject' => 'Following up on your quote',
            'body' => 'Hi {{name}}, following up on quote {{quote_number}} for {{amount}}.',
        ]);

        $rule = AutomationRule::create([
            'name' => 'Quote Follow-up (3 days after) ' . uniqid(),
            'trigger_type' => 'quote_followup',
            'channel' => 'email',
            'email_template_id' => $template->id,
            'offset_value' => 3,
            'offset_unit' => 'days',
            'offset_direction' => 'after',
            'enabled' => true,
        ]);

        Artisan::call('notifications:send-due');

        $this->assertDatabaseMissing('email_sends', [
            'related_type' => Quote::class,
            'related_id' => $quote->id,
            'automation_rule_id' => $rule->id,
        ]);
    }
}
