<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class AutomationRule extends Model
{
    use Auditable;

    protected $fillable = [
        'name',
        'trigger_type',
        'channel',
        'sms_template_id',
        'email_template_id',
        'offset_value',
        'offset_unit',
        'offset_direction',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'offset_value' => 'integer',
    ];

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

    /**
     * The offset as a DateInterval-friendly value, e.g. "3 days" / "6 hours".
     */
    public function offsetForHumans(): string
    {
        $unit = $this->offset_value === 1 ? rtrim($this->offset_unit, 's') : $this->offset_unit;

        return "{$this->offset_value} {$unit} {$this->offset_direction}";
    }
}
