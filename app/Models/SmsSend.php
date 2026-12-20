<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsSend extends Model
{
    protected $fillable = [
        'sms_template_id',
        'customer_id',
        'sent_by',
        'phone',
        'message',
        'status',
        'error',
        'related_type',
        'related_id',
        'automation_rule_id',
        'workflow_run_id',
    ];

    public function template()
    {
        return $this->belongsTo(SmsTemplate::class, 'sms_template_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function related()
    {
        return $this->morphTo();
    }

    public function automationRule()
    {
        return $this->belongsTo(AutomationRule::class);
    }

    public function workflowRun()
    {
        return $this->belongsTo(WorkflowRun::class);
    }
}
