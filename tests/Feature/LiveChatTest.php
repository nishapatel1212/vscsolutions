<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LiveChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function staffUser(string $permission = 'manage-live-chat'): User
    {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin+' . uniqid() . '@example.com',
            'password' => bcrypt('password12345'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_config_exposes_a_widget_version_for_cache_busting(): void
    {
        $response = $this->getJson('/api/chat/config')->assertStatus(200)->json();

        $this->assertArrayHasKey('widget_version', $response);
        $this->assertNotEmpty($response['widget_version']);
    }

    public function test_messages_reports_closed_status_so_the_widget_can_end_the_chat(): void
    {
        $conversation = $this->startConversation();
        $token = $conversation->visitor_token;

        $conversation->update(['status' => 'closed']);

        $poll = $this->getJson("/api/chat/{$token}/messages")->assertStatus(200)->json();

        $this->assertSame('closed', $poll['status']);
    }

    public function test_messages_reports_expired_after_chat_session_hours_of_inactivity(): void
    {
        $conversation = $this->startConversation();
        $token = $conversation->visitor_token;

        $fresh = $this->getJson("/api/chat/{$token}/messages")->assertStatus(200)->json();
        $this->assertFalse($fresh['expired']);
        $this->assertNotNull($fresh['last_message_at']);

        DB::table('chat_conversations')->where('id', $conversation->id)->update([
            'last_message_at' => now()->subHours(25),
        ]);

        $stale = $this->getJson("/api/chat/{$token}/messages")->assertStatus(200)->json();
        $this->assertTrue($stale['expired']);
    }

    public function test_chat_session_hours_setting_controls_the_expiry_window(): void
    {
        $conversation = $this->startConversation();
        $token = $conversation->visitor_token;

        DB::table('company_settings')->update(['chat_session_hours' => 1]);
        DB::table('chat_conversations')->where('id', $conversation->id)->update([
            'last_message_at' => now()->subMinutes(90),
        ]);

        $poll = $this->getJson("/api/chat/{$token}/messages")->assertStatus(200)->json();

        $this->assertTrue($poll['expired']);
    }

    public function test_start_send_and_poll_flow_works(): void
    {
        $start = $this->postJson('/api/chat/start', [
            'name' => 'Jamie Visitor',
            'phone' => '0400111222',
            'message' => 'Power is out in the garage.',
            'source_url' => 'https://example.com/contact',
        ])->assertStatus(201)->json();

        $this->assertTrue($start['success']);
        $this->assertNotNull($start['visitor_token']);
        $token = $start['visitor_token'];

        $this->assertDatabaseHas('chat_conversations', [
            'visitor_token' => $token,
            'name' => 'Jamie Visitor',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'sender_type' => 'visitor',
            'body' => 'Power is out in the garage.',
        ]);

        $send = $this->postJson("/api/chat/{$token}/messages", [
            'body' => 'Also, the smoke alarm is beeping.',
        ])->assertStatus(201)->json();

        $lastId = $send['message']['id'];

        $poll = $this->getJson("/api/chat/{$token}/messages?after={$lastId}")
            ->assertStatus(200)
            ->json();

        $this->assertSame([], $poll['messages']);

        $pollAll = $this->getJson("/api/chat/{$token}/messages")->assertStatus(200)->json();
        $this->assertCount(2, $pollAll['messages']);
    }

    public function test_start_honeypot_pretends_success_without_creating_a_conversation(): void
    {
        $response = $this->postJson('/api/chat/start', [
            'name' => 'Bot',
            'message' => 'spam',
            'website' => 'https://spam.example.com',
        ])->assertStatus(201)->json();

        $this->assertTrue($response['success']);
        $this->assertNull($response['visitor_token']);
        $this->assertDatabaseCount('chat_conversations', 0);
    }

    public function test_start_validates_required_fields(): void
    {
        $this->postJson('/api/chat/start', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'message']);
    }

    public function test_chat_start_is_throttled_after_five_requests_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/chat/start', [
                'name' => "Visitor {$i}",
                'message' => 'Need a quote.',
            ])->assertStatus(201);
        }

        $this->postJson('/api/chat/start', [
            'name' => 'One too many',
            'message' => 'Need a quote.',
        ])->assertStatus(429);
    }

    public function test_chat_send_is_throttled_per_token(): void
    {
        $token = $this->startConversation()->visitor_token;

        for ($i = 0; $i < 20; $i++) {
            $this->postJson("/api/chat/{$token}/messages", ['body' => "msg {$i}"])
                ->assertStatus(201);
        }

        $this->postJson("/api/chat/{$token}/messages", ['body' => 'one too many'])
            ->assertStatus(429);
    }

    public function test_chat_poll_is_throttled_per_token(): void
    {
        $token = $this->startConversation()->visitor_token;

        for ($i = 0; $i < 30; $i++) {
            $this->getJson("/api/chat/{$token}/messages")->assertStatus(200);
        }

        $this->getJson("/api/chat/{$token}/messages")->assertStatus(429);
    }

    public function test_a_visitor_token_cannot_read_or_write_another_visitors_conversation(): void
    {
        $this->startConversation(['name' => 'Visitor A']);
        $tokenB = $this->startConversation(['name' => 'Visitor B'])->visitor_token;

        $foreignToken = 'not-a-real-token-' . uniqid();

        $this->getJson("/api/chat/{$foreignToken}/messages")->assertStatus(404);
        $this->postJson("/api/chat/{$foreignToken}/messages", ['body' => 'hi'])->assertStatus(404);

        $this->getJson("/api/chat/{$tokenB}/messages")
            ->assertStatus(200)
            ->assertJsonCount(1, 'messages');
    }

    public function test_cors_allows_configured_origins_for_api_routes(): void
    {
        config(['cors.allowed_origins' => ['https://marketing.example.com']]);

        $this->withHeaders([
            'Origin' => 'https://marketing.example.com',
            'Access-Control-Request-Method' => 'POST',
        ])->options('/api/chat/start')
            ->assertHeader('Access-Control-Allow-Origin', 'https://marketing.example.com');
    }

    public function test_handover_due_creates_exactly_one_lead_per_conversation(): void
    {
        $conversation = $this->startConversation(['message' => 'My switchboard is sparking.']);

        DB::table('chat_conversations')->where('id', $conversation->id)->update([
            'created_at' => now()->subMinutes(10),
        ]);

        Artisan::call('chat:handover-due');

        $conversation->refresh();
        $this->assertNotNull($conversation->lead_id);
        $this->assertSame('waiting', $conversation->status);
        $this->assertDatabaseCount('leads', 1);
        $this->assertDatabaseHas('leads', [
            'id' => $conversation->lead_id,
            'source' => 'website_live_chat',
        ]);

        // Idempotent: running it again must not create a second lead.
        Artisan::call('chat:handover-due');
        $this->assertDatabaseCount('leads', 1);
    }

    public function test_handover_due_skips_conversations_staff_already_replied_to(): void
    {
        $conversation = $this->startConversation();

        DB::table('chat_conversations')->where('id', $conversation->id)->update([
            'created_at' => now()->subMinutes(10),
            'last_staff_reply_at' => now()->subMinutes(5),
        ]);

        Artisan::call('chat:handover-due');

        $conversation->refresh();
        $this->assertNull($conversation->lead_id);
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_live_chat_inbox_requires_manage_live_chat_permission(): void
    {
        $user = User::create([
            'name' => 'No Permission',
            'email' => 'noperm+' . uniqid() . '@example.com',
            'password' => bcrypt('password12345'),
        ]);

        $this->actingAs($user)->get('/live-chat')->assertStatus(403);
    }

    public function test_live_chat_inbox_is_reachable_with_the_permission(): void
    {
        $user = $this->staffUser();

        $this->actingAs($user)->get('/live-chat')->assertStatus(200);
    }

    private function startConversation(array $overrides = []): ChatConversation
    {
        $response = $this->postJson('/api/chat/start', array_merge([
            'name' => 'Jamie Visitor',
            'phone' => '0400111222',
            'message' => 'Need an electrician.',
        ], $overrides))->assertStatus(201)->json();

        return ChatConversation::where('visitor_token', $response['visitor_token'])->firstOrFail();
    }
}
