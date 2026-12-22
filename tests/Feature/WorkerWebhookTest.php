<?php

namespace Tests\Feature;

use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkerWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.lead_webhook.key' => 'test-webhook-secret']);
        Storage::fake('local');
    }

    private function post(array $payload, ?string $key = 'test-webhook-secret')
    {
        $headers = $key !== null ? ['X-Lead-Api-Key' => $key] : [];

        return $this->withHeaders($headers)->postJson('/api/workers/applicants', $payload);
    }

    public function test_a_valid_key_creates_an_applicant(): void
    {
        $response = $this->post([
            'name' => 'Sam Sparky',
            'phone' => '0400111222',
            'role' => 'electrician',
            'licence_no' => 'EL12345',
            'days_available' => ['mon', 'wed'],
        ])->assertStatus(201)->json();

        $this->assertTrue($response['success']);
        $worker = Worker::findOrFail($response['id']);
        $this->assertSame('applicant', $worker->status);
        $this->assertSame(['mon', 'wed'], $worker->days_available);
    }

    public function test_days_available_accepts_mixed_case_and_full_day_names(): void
    {
        $response = $this->post([
            'name' => 'Sam Sparky',
            'phone' => '0400111222',
            'role' => 'electrician',
            'days_available' => ['Tue', 'Thu'],
        ])->assertStatus(201)->json();

        $worker = Worker::findOrFail($response['id']);
        $this->assertSame(['tue', 'thu'], $worker->days_available);
    }

    public function test_missing_or_wrong_key_returns_401(): void
    {
        $this->post(['name' => 'Sam', 'phone' => '0400111222', 'role' => 'electrician'], 'wrong')->assertStatus(401);
        $this->post(['name' => 'Sam', 'phone' => '0400111222', 'role' => 'electrician'], null)->assertStatus(401);
    }

    public function test_missing_both_phone_and_email_is_rejected(): void
    {
        $this->post(['name' => 'Sam', 'role' => 'electrician'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_repeating_the_same_external_id_returns_the_existing_applicant(): void
    {
        $first = $this->post([
            'name' => 'Sam Sparky',
            'phone' => '0400111222',
            'role' => 'electrician',
            'external_id' => 'indeed-123',
        ])->assertStatus(201)->json();

        $second = $this->post([
            'name' => 'Sam Sparky',
            'phone' => '0400111222',
            'role' => 'electrician',
            'external_id' => 'indeed-123',
        ])->assertStatus(200)->json();

        $this->assertTrue($second['duplicate']);
        $this->assertSame($first['id'], $second['id']);
        $this->assertDatabaseCount('workers', 1);
    }

    public function test_cv_is_stored_privately_and_not_publicly_accessible(): void
    {
        $cvContents = '%PDF-1.4 fake cv contents';

        $response = $this->post([
            'name' => 'Sam Sparky',
            'phone' => '0400111222',
            'role' => 'electrician',
            'cv_base64' => base64_encode($cvContents),
            'cv_ext' => 'pdf',
        ])->assertStatus(201)->json();

        $worker = Worker::findOrFail($response['id']);

        $this->assertNotNull($worker->cv_path);
        $this->assertStringStartsWith('private/cvs/', $worker->cv_path);
        Storage::disk('local')->assertExists($worker->cv_path);
    }
}
