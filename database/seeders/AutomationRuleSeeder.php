<?php

namespace Database\Seeders;

use App\Models\AutomationRule;
use App\Models\EmailTemplate;
use App\Models\SmsTemplate;
use Illuminate\Database\Seeder;

class AutomationRuleSeeder extends Seeder
{
    public function run(): void
    {
        $jobReminderTemplate = SmsTemplate::where('trigger_type', 'job_reminder')->first();
        $quoteFollowupTemplate = EmailTemplate::where('name', 'like', '%Follow%')->first() ?? EmailTemplate::first();
        $invoiceDueTemplate = EmailTemplate::where('name', 'like', '%Reminder%')->first() ?? EmailTemplate::first();

        $rules = [
            [
                'name' => 'Job Reminder (1 day before)',
                'trigger_type' => 'job_reminder',
                'channel' => 'sms',
                'sms_template_id' => $jobReminderTemplate?->id,
                'email_template_id' => null,
                'offset_value' => 1,
                'offset_unit' => 'days',
                'offset_direction' => 'before',
                'enabled' => false,
            ],
            [
                'name' => 'Quote Follow-up (3 days after)',
                'trigger_type' => 'quote_followup',
                'channel' => 'email',
                'sms_template_id' => null,
                'email_template_id' => $quoteFollowupTemplate?->id,
                'offset_value' => 3,
                'offset_unit' => 'days',
                'offset_direction' => 'after',
                'enabled' => false,
            ],
            [
                'name' => 'Invoice Due Reminder (7 days after)',
                'trigger_type' => 'invoice_due',
                'channel' => 'email',
                'sms_template_id' => null,
                'email_template_id' => $invoiceDueTemplate?->id,
                'offset_value' => 7,
                'offset_unit' => 'days',
                'offset_direction' => 'after',
                'enabled' => false,
            ],
        ];

        foreach ($rules as $rule) {
            AutomationRule::updateOrCreate(
                ['name' => $rule['name']],
                $rule
            );
        }
    }
}
