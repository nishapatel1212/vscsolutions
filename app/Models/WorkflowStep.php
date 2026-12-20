<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowStep extends Model
{
    protected $fillable = [
        'workflow_id',
        'step_order',
        'channel',
        'sms_template_id',
        'email_template_id',
        'delay_value',
        'delay_unit',
        'stop_if_field',
        'stop_if_operator',
        'stop_if_value',
    ];

    protected $casts = [
        'step_order' => 'integer',
        'delay_value' => 'integer',
    ];

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }

    public function smsTemplate()
    {
        return $this->belongsTo(SmsTemplate::class);
    }

    public function emailTemplate()
    {
        return $this->belongsTo(EmailTemplate::class);
    }

    public function template()
    {
        return $this->channel === 'sms' ? $this->smsTemplate : $this->emailTemplate;
    }

    public function delayInterval(): \DateInterval
    {
        return $this->delay_unit === 'hours'
            ? new \DateInterval("PT{$this->delay_value}H")
            : new \DateInterval("P{$this->delay_value}D");
    }

    public function delayForHumans(): string
    {
        if ($this->delay_value === 0) {
            return 'Immediately';
        }

        $unit = $this->delay_value === 1 ? rtrim($this->delay_unit, 's') : $this->delay_unit;

        return "After {$this->delay_value} {$unit}";
    }

    public function hasStopCondition(): bool
    {
        return !empty($this->stop_if_field) && !empty($this->stop_if_operator);
    }

    /**
     * Evaluate this step's stop_if condition against the related record.
     * Returns true when the run should be cancelled instead of sending.
     */
    public function stopConditionMatches($record): bool
    {
        if (!$this->hasStopCondition()) {
            return false;
        }

        $actual = (string) data_get($record, $this->stop_if_field);
        $expected = (string) $this->stop_if_value;

        return $this->stop_if_operator === '='
            ? $actual === $expected
            : $actual !== $expected;
    }
}
