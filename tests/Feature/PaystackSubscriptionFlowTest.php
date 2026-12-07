<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaystackSubscriptionFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_signup_lands_on_dashboard_and_can_checkout_via_paystack(): void
    {
        Mail::fake();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/pro-monthly-123',
                    'reference' => 'SUB-1-ABC',
                ],
            ], 200),
        ]);

        $response = $this->post(route('register'), [
            'store_name' => 'Plateau Threads',
            'name' => 'John Danjuma',
            'email' => 'john@plateauthreads.ng',
            'phone' => '08012345678',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'plan' => 'pro',
            'billing_cycle' => 'monthly',
        ]);

        $response->assertRedirect(route('admin.dashboard', absolute: false));

        $tenant = Tenant::where('slug', 'plateau-threads')->first();
        $this->assertNotNull($tenant);
        $this->assertSame('pending', $tenant->status);
        $this->assertSame('pro', $tenant->plan);

        // Merchant can preview their dashboard before paying
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pay with Paystack');

        // When ready, merchant initiates Paystack checkout
        $this->post(route('admin.billing.checkout'), [
            'plan' => 'pro',
            'billing_cycle' => 'monthly',
        ])->assertRedirect('https://checkout.paystack.com/pro-monthly-123');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.paystack.co/transaction/initialize'
                && $request['plan'] === config('services.paystack.plans.pro.monthly.code')
                && $request['amount'] === 1000000
                && $request['email'] === 'john@plateauthreads.ng';
        });
    }

    public function test_billing_callback_verifies_payment_and_activates_tenant(): void
    {
        $tenant = Tenant::factory()->create([
            'plan' => 'starter',
            'status' => 'pending',
            'subscription_expires_at' => null,
        ]);

        $merchant = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
            'email' => 'merchant@shop.ng',
        ]);

        Http::fake([
            'https://api.paystack.co/transaction/verify/SUB-VERIFY-123' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'reference' => 'SUB-VERIFY-123',
                    'metadata' => [
                        'type' => 'platform_subscription',
                        'tenant_id' => $tenant->id,
                        'plan' => 'pro',
                        'billing_cycle' => 'annual',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($merchant)
            ->withSession(['active_tenant_id' => $tenant->id])
            ->get(route('admin.billing.callback', ['reference' => 'SUB-VERIFY-123']));

        $response->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $tenant->refresh();
        $this->assertSame('active', $tenant->status);
        $this->assertSame('pro', $tenant->plan);
        $this->assertNotNull($tenant->subscription_expires_at);
        $this->assertTrue($tenant->subscription_expires_at->greaterThan(now()->addMonths(11)));
    }

    public function test_platform_subscription_webhook_activates_tenant_with_valid_signature(): void
    {
        config(['services.paystack.secret_key' => 'sk_test_platform_secret']);

        $tenant = Tenant::factory()->create([
            'plan' => 'starter',
            'status' => 'pending',
            'subscription_expires_at' => null,
        ]);

        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'reference' => 'SUB-WEBHOOK-999',
                'status' => 'success',
                'metadata' => [
                    'type' => 'platform_subscription',
                    'tenant_id' => $tenant->id,
                    'plan' => 'starter',
                    'billing_cycle' => 'monthly',
                ],
            ],
        ]);

        $signature = hash_hmac('sha512', (string) $payload, 'sk_test_platform_secret');

        $this->call(
            'POST',
            route('paystack.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
            ],
            $payload
        )->assertOk()
            ->assertJson(['status' => 'success']);

        $tenant->refresh();
        $this->assertSame('active', $tenant->status);
        $this->assertNotNull($tenant->subscription_expires_at);
    }
}
