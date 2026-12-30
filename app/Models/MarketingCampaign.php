<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class MarketingCampaign extends Model
{
    use Auditable;

    protected $fillable = [
        'name',
        'email_template_id',
        'segment_filter',
        'status',
        'scheduled_at',
    ];

    protected $casts = [
        'segment_filter' => 'array',
        'scheduled_at' => 'datetime',
    ];

    public function emailTemplate()
    {
        return $this->belongsTo(EmailTemplate::class);
    }

    public function sends()
    {
        return $this->hasMany(MarketingSend::class, 'campaign_id');
    }

    /**
     * Live-computed, not stored — same reasoning as Quote::payment_status:
     * a stored counter can drift out of sync with the actual send rows
     * (e.g. a webhook arriving after a cached total was read), so the
     * send rows are always the source of truth.
     */
    public function stats(): array
    {
        $counts = $this->sends()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return [
            'queued' => $counts['queued'] ?? 0,
            'sent' => ($counts['sent'] ?? 0) + ($counts['opened'] ?? 0) + ($counts['clicked'] ?? 0),
            'opened' => $counts['opened'] ?? 0,
            'clicked' => $counts['clicked'] ?? 0,
            'bounced' => $counts['bounced'] ?? 0,
            'failed' => $counts['failed'] ?? 0,
            'unsubscribed' => $counts['unsubscribed'] ?? 0,
            'complained' => $counts['complained'] ?? 0,
            'total' => $counts->sum(),
        ];
    }

    public function auditLabel(): ?string
    {
        return $this->name;
    }
}
