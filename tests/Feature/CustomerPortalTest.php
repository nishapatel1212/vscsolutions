<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Quote;
use App\Models\SafetyCheckReport;
use App\Models\ServiceJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    private function activeCustomer(array $overrides = []): Customer
    {
        return Customer::create(array_merge([
            'name' => 'Jane Doe',
            'email' => 'jane+' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ], $overrides));
    }

    private function staffUser(): User
    {
        Permission::firstOrCreate(['name' => 'manage-quotes', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo('manage-quotes');

        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin+' . uniqid() . '@example.com',
            'password' => bcrypt('password12345'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function quoteFor(Customer $customer, array $overrides = []): Quote
    {
        return Quote::create(array_merge([
            'quote_number' => 'Q-' . uniqid(),
            'quote_date' => '2026-01-01',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'type' => 'quote',
            'status' => 'sent',
            'sent_at' => now(),
        ], $overrides));
    }

    // --- IDOR: customer A cannot view customer B's records by ID ---

    public function test_customer_cannot_view_another_customers_quote(): void
    {
        $owner = $this->activeCustomer();
        $attacker = $this->activeCustomer();
        $quote = $this->quoteFor($owner);

        $this->actingAs($attacker, 'customer')
            ->get(route('portal.quotes.show', $quote))
            ->assertStatus(403);
    }

    public function test_customer_cannot_view_another_customers_invoice(): void
    {
        $owner = $this->activeCustomer();
        $attacker = $this->activeCustomer();
        $invoice = $this->quoteFor($owner, ['type' => 'invoice', 'status' => 'unpaid', 'due_date' => now()->addDays(14)]);

        $this->actingAs($attacker, 'customer')
            ->get(route('portal.invoices.show', $invoice))
            ->assertStatus(403);
    }

    public function test_customer_cannot_view_another_customers_job(): void
    {
        $owner = $this->activeCustomer();
        $attacker = $this->activeCustomer();
        $job = ServiceJob::create([
            'customer_id' => $owner->id,
            'title' => 'Switchboard upgrade',
            'scheduled_date' => now()->addDays(3)->toDateString(),
            'status' => 'scheduled',
        ]);

        // Jobs have no dedicated "show" route (list-only), so prove scoping
        // the other way: the attacker's own job list never contains it.
        $response = $this->actingAs($attacker, 'customer')->get(route('portal.jobs.index'));
        $response->assertDontSee($job->title);
    }

    public function test_customer_cannot_view_another_customers_safety_report(): void
    {
        $owner = $this->activeCustomer();
        $attacker = $this->activeCustomer();
        $report = SafetyCheckReport::create([
            'customer_id' => $owner->id,
            'client_name' => $owner->name,
            'address' => '1 Test St',
            'report_date' => now()->toDateString(),
            'safety_check_status' => 'passed',
        ]);

        $this->actingAs($attacker, 'customer')
            ->get(route('portal.reports.show', $report))
            ->assertStatus(403);
    }

    // --- Guard isolation ---

    public function test_staff_session_cannot_access_portal_routes(): void
    {
        $staff = $this->staffUser();

        $this->actingAs($staff, 'web')
            ->get(route('portal.dashboard'))
            ->assertRedirect(route('portal.login'));
    }

    public function test_customer_session_cannot_access_staff_routes(): void
    {
        $customer = $this->activeCustomer();

        $this->actingAs($customer, 'customer')
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    // --- Invite flow ---

    public function test_invite_link_lets_customer_set_password_and_log_in(): void
    {
        $customer = Customer::create([
            'name' => 'New Customer',
            'email' => 'new+' . uniqid() . '@example.com',
            'portal_invited_at' => now(),
        ]);

        $url = URL::temporarySignedRoute('portal.invite.show', now()->addDays(30), ['customer' => $customer->id]);

        $this->get($url)->assertOk();

        $this->post($url, [
            'password' => 'brandnewpassword',
            'password_confirmation' => 'brandnewpassword',
        ])->assertRedirect(route('portal.login'));

        $customer->refresh();
        $this->assertNotNull($customer->password);
        $this->assertNotNull($customer->email_verified_at);

        $this->post(route('portal.login.attempt'), [
            'email' => $customer->email,
            'password' => 'brandnewpassword',
        ])->assertRedirect(route('portal.dashboard'));
    }

    public function test_reusing_an_already_completed_invite_link_does_not_reset_the_password(): void
    {
        $customer = Customer::create([
            'name' => 'New Customer',
            'email' => 'new+' . uniqid() . '@example.com',
            'portal_invited_at' => now(),
        ]);

        $url = URL::temporarySignedRoute('portal.invite.show', now()->addDays(30), ['customer' => $customer->id]);

        $this->post($url, [
            'password' => 'originalpassword',
            'password_confirmation' => 'originalpassword',
        ])->assertRedirect(route('portal.login'));

        // Re-visiting the same (still-signed, not-yet-expired) link later —
        // e.g. a stale/forwarded copy of the invite email — must not reopen
        // the "set a password" form or let it silently overwrite the
        // password again.
        $this->get($url)->assertRedirect(route('portal.login'));

        $this->post($url, [
            'password' => 'attackerpassword',
            'password_confirmation' => 'attackerpassword',
        ])->assertRedirect(route('portal.login'));

        $customer->refresh();
        $this->assertTrue(Hash::check('originalpassword', $customer->password));
        $this->assertFalse(Hash::check('attackerpassword', $customer->password));
    }

    public function test_expired_invite_link_is_rejected_gracefully(): void
    {
        $customer = Customer::create([
            'name' => 'New Customer',
            'email' => 'new2+' . uniqid() . '@example.com',
        ]);

        $url = URL::temporarySignedRoute('portal.invite.show', now()->subDay(), ['customer' => $customer->id]);

        $this->get($url)->assertStatus(403);
    }

    // --- Self-registration ---

    public function test_registration_with_matching_email_creates_portal_account_requiring_verification(): void
    {
        Notification::fake();

        $customer = Customer::create([
            'name' => 'Existing Customer',
            'email' => 'existing+' . uniqid() . '@example.com',
        ]);

        $response = $this->post(route('portal.register.attempt'), [
            'name' => $customer->name,
            'email' => $customer->email,
            'password' => 'somepassword',
            'password_confirmation' => 'somepassword',
        ]);

        $response->assertOk();

        $customer->refresh();
        $this->assertNotNull($customer->password);
        $this->assertNull($customer->email_verified_at);
        $this->assertSame(1, Customer::where('email', $customer->email)->count()); // no duplicate row for this email

        $this->actingAs($customer, 'customer')
            ->get(route('portal.dashboard'))
            ->assertRedirect(route('portal.verification.notice'));
    }

    public function test_registration_with_non_matching_email_creates_lead_not_customer(): void
    {
        $email = 'nomatch+' . uniqid() . '@example.com';

        $response = $this->post(route('portal.register.attempt'), [
            'name' => 'Nobody',
            'email' => $email,
            'password' => 'somepassword',
            'password_confirmation' => 'somepassword',
        ]);

        $response->assertOk();
        $this->assertSame(0, Customer::where('email', $email)->count());
        $this->assertSame(1, Lead::where('email', $email)->count());
    }

    public function test_registration_response_is_identical_for_matching_and_non_matching_email(): void
    {
        $customer = Customer::create([
            'name' => 'Existing Customer',
            'email' => 'existing2+' . uniqid() . '@example.com',
        ]);

        $matching = $this->post(route('portal.register.attempt'), [
            'name' => $customer->name,
            'email' => $customer->email,
            'password' => 'somepassword',
            'password_confirmation' => 'somepassword',
        ]);

        $nonMatching = $this->post(route('portal.register.attempt'), [
            'name' => 'Nobody',
            'email' => 'nomatch2+' . uniqid() . '@example.com',
            'password' => 'somepassword',
            'password_confirmation' => 'somepassword',
        ]);

        $this->assertSame($matching->getContent(), $nonMatching->getContent());
    }

    // --- Portal accept/decline lifecycle ---

    public function test_portal_accept_quote_transitions_status_and_is_audit_logged(): void
    {
        Mail::fake();

        $customer = $this->activeCustomer();
        $quote = $this->quoteFor($customer);

        $this->actingAs($customer, 'customer')
            ->post(route('portal.quotes.accept', $quote))
            ->assertRedirect();

        $quote->refresh();
        $this->assertSame('accepted', $quote->status);
        $this->assertSame('portal', $quote->accepted_via);
        $this->assertNull($quote->accepted_by);
        $this->assertNotNull($quote->accepted_at);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Quote::class,
            'auditable_id' => $quote->id,
            'action' => 'updated',
        ]);
    }

    public function test_portal_decline_quote_transitions_status(): void
    {
        Mail::fake();

        $customer = $this->activeCustomer();
        $quote = $this->quoteFor($customer);

        $this->actingAs($customer, 'customer')
            ->post(route('portal.quotes.decline', $quote))
            ->assertRedirect();

        $quote->refresh();
        $this->assertSame('declined', $quote->status);
        $this->assertSame('portal', $quote->declined_via);
    }

    // --- Rate limiting ---

    public function test_login_is_rate_limited_after_repeated_attempts(): void
    {
        $customer = $this->activeCustomer();

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('portal.login.attempt'), [
                'email' => $customer->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post(route('portal.login.attempt'), [
            'email' => $customer->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many', collect(session('errors')->get('email'))->first());
    }
}
