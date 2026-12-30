<?php

namespace App\Console\Commands;

use App\Models\MarketingCampaign;
use App\Services\Marketing\MarketingCampaignSender;
use Illuminate\Console\Command;

class ProcessMarketingCampaigns extends Command
{
    protected $signature = 'marketing:process-campaigns';
    protected $description = 'Start due-scheduled campaigns and send queued emails up to the daily cap';

    public function handle(MarketingCampaignSender $sender): int
    {
        $due = MarketingCampaign::where('status', 'scheduled')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($due as $campaign) {
            $sender->start($campaign);
        }

        $result = $sender->processDue();

        $this->info("Sent {$result['sent']} email(s). {$result['remaining_cap']} of today's cap remaining.");

        return self::SUCCESS;
    }
}
