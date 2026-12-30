<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingSend extends Model
{
    protected $fillable = [
        'campaign_id',
        'contact_id',
        'status',
        'brevo_message_id',
        'error',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function campaign()
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }

    public function contact()
    {
        return $this->belongsTo(MarketingContact::class, 'contact_id');
    }
}
