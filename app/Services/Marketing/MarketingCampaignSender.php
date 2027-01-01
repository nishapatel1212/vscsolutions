<?php

namespace App\Services\Marketing;

use App\Models\MarketingCampaign;
use App\Models\MarketingContact;
use App\Models\MarketingSend;
use Illuminate\Support\Facades\Log;

/**
 * Queues and (rate-limited) sends a campaign. The daily cap
 * (company('marketing_daily_cap', 250)) is enforced globally across every
 * "sending" campaign, not per-campaign — Brevo's free plan quota is
 * account-wide, not per-campaign — by counting MarketingSend rows actually
 * sent *today* and only sending up to the remainder each time
 * processDue() runs. A campaign that can't finish today simply stays
 * `sending` with queued rows left over; the next scheduled run (see
 * workers:... no — marketing:process-campaigns, every 15 min) picks up
 * where it left off once the cap resets at midnight.
 */
class MarketingCampaignSender
{
    public function __construct(
        private readonly BrevoMailer $mailer,
        private readonly MarketingFooter $footer,
        private readonly EmailHtmlWrapper $wrapper,
    ) {
    }

    /**
     * Moves a draft/scheduled campaign into `sending` and creates a queued
     * MarketingSend row per matching, subscribed contact. Safe to call more
     * than once — existing rows for this campaign are left alone.
     */
    public function start(MarketingCampaign $campaign): void
    {
        $contacts = $this->matchingContacts($campaign);

        foreach ($contacts as $contact) {
            MarketingSend::firstOrCreate([
                'campaign_id' => $campaign->id,
                'contact_id' => $contact->id,
            ], [
                'status' => 'queued',
            ]);
        }

        $campaign->update(['status' => 'sending']);
    }

    public function matchingContacts(MarketingCampaign $campaign)
    {
        $tags = $campaign->segment_filter['tags'] ?? null;

        return MarketingContact::where('status', 'subscribed')
            ->when(!empty($tags), function ($q) use ($tags) {
                $q->where(function ($q) use ($tags) {
                    foreach ($tags as $tag) {
                        $q->orWhereJsonContains('tags', $tag);
                    }
                });
            })
            ->get();
    }

    /**
     * Sends up to the remaining daily quota across every `sending`
     * campaign (oldest queued row first), then marks any campaign with no
     * queued rows left as `sent`.
     *
     * @return array{sent: int, remaining_cap: int}
     */
    public function processDue(): array
    {
        $cap = (int) company('marketing_daily_cap', 250);
        $sentToday = MarketingSend::whereDate('sent_at', now()->toDateString())
            ->whereIn('status', ['sent', 'opened', 'clicked'])
            ->count();

        $remaining = max(0, $cap - $sentToday);

        if ($remaining === 0) {
            return ['sent' => 0, 'remaining_cap' => 0];
        }

        $queued = MarketingSend::where('status', 'queued')
            ->whereHas('campaign', fn ($q) => $q->where('status', 'sending'))
            ->with('contact', 'campaign.emailTemplate')
            ->oldest('id')
            ->limit($remaining)
            ->get();

        $sentCount = 0;

        foreach ($queued as $send) {
            $this->sendOne($send);
            $sentCount++;
        }

        $this->markFinishedCampaigns();

        return ['sent' => $sentCount, 'remaining_cap' => $remaining - $sentCount];
    }

    private function sendOne(MarketingSend $send): void
    {
        $contact = $send->contact;
        $campaign = $send->campaign;
        $template = $campaign->emailTemplate;

        if (!$contact || !$template) {
            $send->update(['status' => 'failed', 'error' => 'Missing contact or email template.']);
            return;
        }

        $subject = $this->renderMergeTags($template->subject, $contact);
        $inner = $this->renderMergeTags($template->body, $contact) . $this->footer->render($contact);
        $body = $this->wrapper->wrap($inner);

        $result = $this->mailer->send(
            $contact->email,
            $contact->first_name,
            $subject,
            $body,
            $this->footer->unsubscribeHeader($contact)
        );

        if ($result['success']) {
            $send->update([
                'status' => 'sent',
                'brevo_message_id' => $result['message_id'],
                'sent_at' => now(),
            ]);
            $contact->update(['last_emailed_at' => now()]);
        } else {
            $send->update(['status' => 'failed', 'error' => $result['error']]);
            Log::warning('Marketing campaign send failed', ['send_id' => $send->id, 'error' => $result['error']]);
        }
    }

    private function renderMergeTags(string $text, MarketingContact $contact): string
    {
        return MergeTagRenderer::render($text, [
            'first_name' => $contact->first_name,
            'company_name' => $contact->company_name ?: '',
            'email' => $contact->email,
            'unsubscribe_url' => route('marketing.unsubscribe', $contact->unsubscribe_token),
        ]);
    }

    private function markFinishedCampaigns(): void
    {
        MarketingCampaign::where('status', 'sending')
            ->whereDoesntHave('sends', fn ($q) => $q->where('status', 'queued'))
            ->update(['status' => 'sent']);
    }
}
