<?php

namespace Tests\Feature;

use App\Console\Commands\ChatHandoverDue;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Lead;
use App\Models\User;
use Carbon\Carbon;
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
        $before = ChatConversation::count();

        $response = $this->postJson('/api/chat/start', [
            'name' => 'Bot',
            'message' => 'spam',
            'website' => 'https://spam.example.com',
        ])->assertStatus(201)->json();

        $this->assertTrue($response['success']);
        $this->assertNull($response['visitor_token']);
        $this->assertSame($before, ChatConversation::count());
        $this->assertDatabaseMissing('chat_conversations', ['name' => 'Bot']);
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
        $leadsBefore = Lead::count();
        $conversation = $this->startConversation(['message' => 'My switchboard is sparking.']);

        DB::table('chat_conversations')->where('id', $conversation->id)->update([
            'created_at' => now()->subMinutes(10),
        ]);

        Artisan::call('chat:handover-due');

        $conversation->refresh();
        $this->assertNotNull($conversation->lead_id);
        $this->assertSame('waiting', $conversation->status);
        $this->assertSame($leadsBefore + 1, Lead::count());
        $this->assertDatabaseHas('leads', [
            'id' => $conversation->lead_id,
            'source' => 'website_live_chat',
        ]);

        // Idempotent: running it again must not create a second lead.
        Artisan::call('chat:handover-due');
        $this->assertSame($leadsBefore + 1, Lead::count());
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
        $this->assertDatabaseMissing('chat_conversations', [
            'id' => $conversation->id,
            'status' => 'waiting',
        ]);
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
