<?php

namespace Tests\Feature;

use App\Mail\Marketing\ConfirmSubscriptionMail;
use App\Models\EmailTemplate;
use App\Models\MarketingCampaign;
use App\Models\MarketingContact;
use App\Services\Marketing\MarketingCampaignSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MarketingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.lead_webhook.key' => 'test-webhook-secret']);
        config(['services.brevo.api_key' => 'test-brevo-key']);
        Mail::fake();
    }

    private function subscribe(array $payload, ?string $key = 'test-webhook-secret')
    {
        $headers = $key !== null ? ['X-Lead-Api-Key' => $key] : [];

        return $this->withHeaders($headers)->postJson('/api/marketing/subscribe', $payload);
    }

    public function test_subscribe_creates_a_pending_contact_and_sends_a_confirm_email(): void
    {
        $this->subscribe([
            'email' => 'jamie@example.com',
            'name' => 'Jamie',
            'consent_type' => 'express',
            'consent_source' => 'Website footer form',
        ])->assertStatus(201);

        $contact = MarketingContact::where('email', 'jamie@example.com')->firstOrFail();
        $this->assertSame('pending', $contact->status);
        $this->assertNotNull($contact->confirm_token);

        Mail::assertSent(ConfirmSubscriptionMail::class, fn($mail) => $mail->contact->id === $contact->id);
    }

    public function test_subscribe_requires_a_valid_api_key(): void
    {
        $this->subscribe([
            'email' => 'jamie@example.com',
            'consent_type' => 'express',
            'consent_source' => 'Website footer form',
        ], 'wrong-key')->assertStatus(401);
    }

    public function test_confirming_the_token_marks_the_contact_subscribed(): void
    {
        $this->subscribe([
            'email' => 'jamie@example.com',
            'consent_type' => 'express',
            'consent_source' => 'Website footer form',
        ]);

        $contact = MarketingContact::where('email', 'jamie@example.com')->firstOrFail();

        $this->get(route('marketing.confirm', $contact->confirm_token))->assertOk();

        $contact->refresh();
        $this->assertSame('subscribed', $contact->status);
        $this->assertNull($contact->confirm_token);
    }

    public function test_unsubscribe_link_marks_the_contact_unsubscribed(): void
    {
        $contact = MarketingContact::create([
            'email' => 'jamie@example.com',
            'consent_type' => 'express',
            'consent_source' => 'test',
            'status' => 'subscribed',
            'unsubscribe_token' => 'unsub-token-123',
        ]);

        $this->get(route('marketing.unsubscribe', 'unsub-token-123'))->assertOk();

        $this->assertSame('unsubscribed', $contact->fresh()->status);
    }

    public function test_campaign_send_skips_unsubscribed_contacts(): void
    {
        $template = EmailTemplate::create(['name' => 'Promo', 'subject' => 'Hi {{first_name}}', 'body' => 'Hello {{first_name}}']);
        $campaign = MarketingCampaign::create(['name' => 'Spring Promo', 'email_template_id' => $template->id, 'status' => 'draft']);

        MarketingContact::create([
            'email' => 'subscribed@example.com',
            'consent_type' => 'express',
            'consent_source' => 'test',
            'status' => 'subscribed',
            'unsubscribe_token' => 'tok-1',
        ]);
        MarketingContact::create([
            'email' => 'unsubscribed@example.com',
            'consent_type' => 'express',
            'consent_source' => 'test',
            'status' => 'unsubscribed',
            'unsubscribe_token' => 'tok-2',
        ]);
        MarketingContact::create([
            'email' => 'pending@example.com',
            'consent_type' => 'express',
            'consent_source' => 'test',
            'status' => 'pending',
            'unsubscribe_token' => 'tok-3',
        ]);

        $sender = app(MarketingCampaignSender::class);
        $sender->start($campaign);

        $this->assertDatabaseHas('marketing_sends', ['campaign_id' => $campaign->id, 'status' => 'queued']);
        $this->assertDatabaseCount('marketing_sends', 1);

        $queuedContactId = MarketingContact::where('email', 'subscribed@example.com')->value('id');
        $this->assertDatabaseHas('marketing_sends', ['campaign_id' => $campaign->id, 'contact_id' => $queuedContactId]);
    }

    public function test_sending_respects_the_daily_cap(): void
    {
        config(['services.brevo.api_key' => 'test-brevo-key']);
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'msg-123'], 200)]);

        $company = \App\Models\CompanySetting::current();
        if ($company->exists) {
            $company->update(['marketing_daily_cap' => 2]);
        } else {
            \App\Models\CompanySetting::create(['company_name' => 'Test Co', 'marketing_daily_cap' => 2]);
        }

        $template = EmailTemplate::create(['name' => 'Promo', 'subject' => 'Hi', 'body' => 'Hello']);
        $campaign = MarketingCampaign::create(['name' => 'Capped Campaign', 'email_template_id' => $template->id, 'status' => 'draft']);

        for ($i = 0; $i < 5; $i++) {
            MarketingContact::create([
                'email' => "contact{$i}@example.com",
                'consent_type' => 'express',
                'consent_source' => 'test',
                'status' => 'subscribed',
                'unsubscribe_token' => "tok-{$i}",
            ]);
        }

        $sender = app(MarketingCampaignSender::class);
        $sender->start($campaign);

        $result = $sender->processDue();

        $this->assertSame(2, $result['sent']);
        $this->assertDatabaseCount('marketing_sends', 5);
        $this->assertEquals(2, \App\Models\MarketingSend::where('status', 'sent')->count());
        $this->assertEquals(3, \App\Models\MarketingSend::where('status', 'queued')->count());
    }
}
