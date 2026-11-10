<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
{
    use RefreshDatabase;

    private function invoice(float $total = 500): Quote
    {
        return Quote::create([
            'quote_number' => 'INV-TEST-' . uniqid(),
            'quote_date' => '2026-01-01',
            'customer_name' => 'Acme Pty Ltd',
            'customer_email' => 'accounts@acme.example',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'type' => 'invoice',
            'status' => 'unpaid',
            'due_date' => now()->addDays(14)->toDateString(),
        ]);
    }

    private function superAdmin(): User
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

    public function test_payment_status_is_computed_for_all_states(): void
    {
        $unpaid = $this->invoice(500);
        $this->assertSame('unpaid', $unpaid->payment_status);

        $partial = $this->invoice(500);
        Payment::create([
            'invoice_id' => $partial->id,
            'amount' => 200,
            'method' => 'cash',
            'paid_at' => now(),
        ]);
        $partial->refresh();
        $this->assertSame('partial', $partial->payment_status);
        $this->assertEquals(200, $partial->amount_paid);
        $this->assertEquals(300, $partial->balance_remaining);

        $paid = $this->invoice(500);
        Payment::create([
            'invoice_id' => $paid->id,
            'amount' => 500,
            'method' => 'cash',
            'paid_at' => now(),
        ]);
        $paid->refresh();
        $this->assertSame('paid', $paid->payment_status);
        $this->assertEquals(0, $paid->balance_remaining);

        $overdue = Quote::create([
            'quote_number' => 'INV-TEST-' . uniqid(),
            'quote_date' => '2020-01-01',
            'customer_name' => 'Acme Pty Ltd',
            'subtotal' => 500,
            'tax' => 0,
            'total' => 500,
            'type' => 'invoice',
            'status' => 'unpaid',
            'due_date' => '2020-01-15',
        ]);
        $this->assertSame('overdue', $overdue->payment_status);
    }

    public function test_partial_payment_updates_status_and_balance(): void
    {
        $user = $this->superAdmin();
        $invoice = $this->invoice(500);

        $response = $this->actingAs($user)->post(route('quote.payments.store', $invoice->id), [
            'amount' => 150,
            'method' => 'bank_transfer',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertRedirect(route('quote.showInvoice', $invoice->id));

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'amount' => 150,
            'method' => 'bank_transfer',
        ]);

        $invoice->refresh();
        $this->assertSame('partial', $invoice->payment_status);
        $this->assertEquals(350, $invoice->balance_remaining);
        $this->assertSame('unpaid', $invoice->status); // only flips to 'paid' once fully settled
    }

    public function test_full_payment_marks_invoice_paid(): void
    {
        $user = $this->superAdmin();
        $invoice = $this->invoice(500);

        $this->actingAs($user)->post(route('quote.payments.store', $invoice->id), [
            'amount' => 500,
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('paid', $invoice->payment_status);
    }

    public function test_overpayment_is_rejected(): void
    {
        $user = $this->superAdmin();
        $invoice = $this->invoice(500);

        $response = $this->actingAs($user)->post(route('quote.payments.store', $invoice->id), [
            'amount' => 600,
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseMissing('payments', ['invoice_id' => $invoice->id]);
    }

    public function test_stripe_webhook_rejects_bad_signature(): void
    {
        config(['payments.stripe.webhook_secret' => 'whsec_test_secret']);

        $payload = json_encode([
            'id' => 'evt_test_1',
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['metadata' => ['invoice_id' => 1], 'amount_total' => 50000]],
        ]);

        $before = Payment::count();

        $response = $this->postJson('/api/webhooks/stripe', json_decode($payload, true), [
            'Stripe-Signature' => 't=1700000000,v1=invalidsignature',
        ]);

        $response->assertStatus(400);
        $this->assertSame($before, Payment::count());
    }

    public function test_stripe_webhook_is_idempotent(): void
    {
        $secret = 'whsec_test_secret';
        config(['payments.stripe.webhook_secret' => $secret]);

        $invoice = $this->invoice(500);

        $payload = json_encode([
            'id' => 'evt_test_unique_1',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'metadata' => ['invoice_id' => (string) $invoice->id],
                    'amount_total' => 50000,
                    'payment_intent' => 'pi_test_1',
                    'payment_status' => 'paid',
                    'currency' => 'aud',
                ],
            ],
        ]);

        $header = $this->stripeSignatureHeader($payload, $secret);

        $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'HTTP_Stripe-Signature' => $header,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'HTTP_Stripe-Signature' => $header,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->assertSame(1, Payment::where('stripe_event_id', 'evt_test_unique_1')->count());

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
    }

    public function test_pay_online_page_loads_via_signed_url(): void
    {
        $invoice = $this->invoice(500);

        $url = URL::temporarySignedRoute('pay.show', now()->addDays(30), ['invoice' => $invoice->id]);

        $response = $this->get($url);

        $response->assertOk();
        $response->assertSee($invoice->quote_number);
    }

    public function test_pay_online_page_rejects_unsigned_url(): void
    {
        $invoice = $this->invoice(500);

        $response = $this->get('/pay/' . $invoice->id);

        $response->assertStatus(403);
    }

    private function stripeSignatureHeader(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $signedPayload = $timestamp . '.' . $payload;
        $signature = hash_hmac('sha256', $signedPayload, $secret);

        return "t={$timestamp},v1={$signature}";
    }
}
