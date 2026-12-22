<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Models\WorkflowStep;
use App\Services\JobClassifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.lead_webhook.key' => 'test-webhook-secret']);
    }

    private function post(array $payload, ?string $key = 'test-webhook-secret')
    {
        $headers = $key !== null ? ['X-Lead-Api-Key' => $key] : [];

        return $this->withHeaders($headers)->postJson('/api/leads/webhook', $payload);
    }

    public function test_a_valid_key_creates_a_lead_and_starts_a_matching_workflow(): void
    {
        $workflow = Workflow::create([
            'name' => 'New lead follow-up',
            'trigger_event' => 'lead_created',
            'enabled' => true,
        ]);
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_order' => 0,
            'channel' => 'sms',
            'delay_value' => 0,
            'delay_unit' => 'hours',
        ]);

        $response = $this->post([
            'name' => 'Jamie Visitor',
            'phone' => '0400111222',
            'subject' => 'Quote request',
            'message' => 'Need a switchboard upgrade.',
            'source_url' => 'https://example.com/contact',
        ])->assertStatus(201)->json();

        $this->assertTrue($response['success']);
        $this->assertIsInt($response['lead_id']);
        $this->assertFalse($response['duplicate']);

        $lead = Lead::findOrFail($response['lead_id']);
        $this->assertSame('Jamie Visitor', $lead->name);
        $this->assertSame('website_contact_form', $lead->source);
        $this->assertSame('https://example.com/contact', $lead->source_url);
        $this->assertStringContainsString('Quote request', $lead->message);
        $this->assertStringContainsString('switchboard upgrade', $lead->message);

        $this->assertDatabaseHas('workflow_runs', [
            'workflow_id' => $workflow->id,
            'related_type' => Lead::class,
            'related_id' => $lead->id,
        ]);
    }

    public function test_missing_or_wrong_key_returns_401(): void
    {
        $this->post(['name' => 'Jamie', 'phone' => '0400111222'], 'wrong-key')->assertStatus(401);
        $this->post(['name' => 'Jamie', 'phone' => '0400111222'], null)->assertStatus(401);
    }

    public function test_disabled_webhook_rejects_everything_when_no_key_is_configured(): void
    {
        config(['services.lead_webhook.key' => null]);

        $this->post(['name' => 'Jamie', 'phone' => '0400111222'])->assertStatus(401);
    }

    public function test_missing_name_is_rejected(): void
    {
        $this->post(['phone' => '0400111222'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_missing_both_phone_and_email_is_rejected(): void
    {
        $this->post(['name' => 'Jamie Visitor'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_repeating_the_same_external_id_returns_the_existing_lead(): void
    {
        $first = $this->post([
            'name' => 'Jamie Visitor',
            'email' => 'jamie@example.com',
            'message' => 'First message.',
            'external_id' => 'metform-submission-42',
        ])->assertStatus(201)->json();

        $this->assertDatabaseCount('leads', 1);

        $second = $this->post([
            'name' => 'Jamie Visitor',
            'email' => 'jamie@example.com',
            'message' => 'Retry of the same submission.',
            'external_id' => 'metform-submission-42',
        ])->assertStatus(200)->json();

        $this->assertTrue($second['duplicate']);
        $this->assertSame($first['lead_id'], $second['lead_id']);
        $this->assertDatabaseCount('leads', 1);
    }

    public function test_a_second_submission_within_ten_minutes_merges_into_the_first(): void
    {
        $first = $this->post([
            'name' => 'Jamie Visitor',
            'phone' => '0400111222',
            'message' => 'Need a quote for a switchboard.',
        ])->assertStatus(201)->json();

        $second = $this->post([
            'name' => 'Jamie Visitor',
            'phone' => '0400111222',
            'message' => 'Also, it is urgent.',
        ])->assertStatus(200)->json();

        $this->assertTrue($second['duplicate']);
        $this->assertSame($first['lead_id'], $second['lead_id']);
        $this->assertDatabaseCount('leads', 1);

        $lead = Lead::findOrFail($first['lead_id']);
        $this->assertStringContainsString('switchboard', $lead->message);
        $this->assertStringContainsString('urgent', $lead->message);
    }

    public function test_a_submission_more_than_ten_minutes_later_is_not_merged(): void
    {
        $first = $this->post([
            'name' => 'Jamie Visitor',
            'phone' => '0400111222',
            'message' => 'First inquiry.',
        ])->assertStatus(201)->json();

        \Illuminate\Support\Facades\DB::table('leads')->where('id', $first['lead_id'])->update([
            'created_at' => now()->subMinutes(15),
        ]);

        $second = $this->post([
            'name' => 'Jamie Visitor',
            'phone' => '0400111222',
            'message' => 'Second, unrelated inquiry.',
        ])->assertStatus(201)->json();

        $this->assertFalse($second['duplicate']);
        $this->assertNotSame($first['lead_id'], $second['lead_id']);
        $this->assertDatabaseCount('leads', 2);
    }

    public function test_lead_creation_survives_classification_being_unavailable(): void
    {
        $this->mock(JobClassifier::class, function ($mock) {
            $mock->shouldReceive('classify')->andThrow(new \Error('Call to undefined function shell_exec()'));
        });

        $response = $this->post([
            'name' => 'Jamie Visitor',
            'phone' => '0400111222',
            'message' => 'Need a switchboard upgrade.',
        ])->assertStatus(201)->json();

        $lead = Lead::findOrFail($response['lead_id']);
        $this->assertNull($lead->job_type);
    }
}
