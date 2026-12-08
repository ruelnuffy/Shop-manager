<?php

namespace Tests\Feature\SuperAdmin;

use App\Http\Controllers\Admin\BillingController;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_record_whatsapp_payment_and_activate_store(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'tenant_id' => null,
        ]);

        $tenant = Tenant::create([
            'name' => 'Lagos Boutique',
            'slug' => 'lagos-boutique',
            'subdomain' => 'lagos-boutique',
            'plan' => 'starter',
            'status' => 'pending',
        ]);

        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Adaeze Nwosu',
            'email' => 'adaeze@example.com',
            'phone' => '08012345678',
            'role' => 'admin',
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.payments.store'), [
                'tenant_id' => $tenant->id,
                'payer_name' => $owner->name,
                'payer_email' => $owner->email,
                'payer_phone' => $owner->phone,
                'payment_channel' => 'whatsapp',
                'plan' => 'pro',
                'billing_cycle' => 'monthly',
                'amount' => 10000,
                'paid_at' => now()->format('Y-m-d'),
                'reference' => 'WA-TRANSFER-001',
                'notes' => 'Confirmed bank receipt on WhatsApp',
                'activate_store' => '1',
            ])
            ->assertRedirect(route('super-admin.payments.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('subscription_payments', [
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'recorded_by' => $superAdmin->id,
            'payer_name' => 'Adaeze Nwosu',
            'payment_channel' => 'whatsapp',
            'plan' => 'pro',
            'billing_cycle' => 'monthly',
            'amount' => 10000.00,
            'reference' => 'WA-TRANSFER-001',
        ]);

        $tenant->refresh();
        $this->assertSame('active', $tenant->status);
        $this->assertSame('pro', $tenant->plan);
        $this->assertNotNull($tenant->subscription_expires_at);
        $this->assertTrue($tenant->subscription_expires_at->isFuture());
    }

    public function test_super_admin_can_record_standalone_paystack_payment_and_filter_by_channel(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'tenant_id' => null,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.payments.store'), [
                'payer_name' => 'Tunde Bakare',
                'payer_email' => 'tunde@example.com',
                'payer_phone' => '08099998888',
                'payment_channel' => 'paystack',
                'plan' => 'starter',
                'billing_cycle' => 'annual',
                'amount' => 48000,
                'reference' => 'PSK-MANUAL-77',
            ])
            ->assertRedirect(route('super-admin.payments.index'));

        SubscriptionPayment::factory()->create([
            'payer_name' => 'WhatsApp Buyer',
            'payment_channel' => 'whatsapp',
            'amount' => 5000,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.payments.index', ['channel' => 'paystack']))
            ->assertOk()
            ->assertSee('Tunde Bakare')
            ->assertDontSee('WhatsApp Buyer');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.payments.index', ['channel' => 'whatsapp']))
            ->assertOk()
            ->assertSee('WhatsApp Buyer')
            ->assertDontSee('Tunde Bakare');
    }

    public function test_paystack_subscription_activation_auto_logs_payment_idempotently(): void
    {
        $tenant = Tenant::create([
            'name' => 'Auto Paystack Store',
            'slug' => 'auto-paystack-store',
            'subdomain' => 'auto-paystack-store',
            'plan' => 'starter',
            'status' => 'pending',
        ]);

        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Kemi Adeyemi',
            'email' => 'kemi@example.com',
            'role' => 'admin',
        ]);

        BillingController::activateTenantSubscription($tenant, 'pro', 'monthly', 'SUB-AUTO-12345');
        BillingController::activateTenantSubscription($tenant->fresh(), 'pro', 'monthly', 'SUB-AUTO-12345');

        $this->assertDatabaseCount('subscription_payments', 1);
        $this->assertDatabaseHas('subscription_payments', [
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'payer_name' => 'Kemi Adeyemi',
            'payer_email' => 'kemi@example.com',
            'payment_channel' => 'paystack',
            'plan' => 'pro',
            'billing_cycle' => 'monthly',
            'amount' => 10000.00,
            'reference' => 'SUB-AUTO-12345',
        ]);
    }

    public function test_super_admin_can_delete_payment_and_non_super_admin_is_forbidden(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'tenant_id' => null,
        ]);

        $tenant = Tenant::create([
            'name' => 'Regular Store',
            'slug' => 'regular-store',
            'subdomain' => 'regular-store',
            'plan' => 'starter',
            'status' => 'active',
        ]);

        $storeAdmin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $payment = SubscriptionPayment::factory()->create([
            'payer_name' => 'Mistaken Entry',
            'payment_channel' => 'whatsapp',
            'amount' => 5000,
        ]);

        $this->actingAs($storeAdmin)
            ->get(route('super-admin.payments.index'))
            ->assertForbidden();

        $this->actingAs($storeAdmin)
            ->post(route('super-admin.payments.store'), [
                'payer_name' => 'Unauthorized',
                'payment_channel' => 'whatsapp',
                'plan' => 'starter',
                'billing_cycle' => 'monthly',
                'amount' => 5000,
            ])
            ->assertForbidden();

        $this->actingAs($storeAdmin)
            ->delete(route('super-admin.payments.destroy', $payment))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->delete(route('super-admin.payments.destroy', $payment))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('subscription_payments', ['id' => $payment->id]);
    }
}
