<?php

namespace Tests\Feature;

use App\Mail\MerchantStoreSetupMail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SuperAdminQuickSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_quick_setup_merchant_with_paystack_payment_link(): void
    {
        Mail::fake();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/test-quick-setup',
                    'reference' => 'SUB-TEST-123',
                ],
            ], 200),
        ]);

        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
        ]);

        $response = $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.quick-setup'), [
                'business_name' => 'Jos Style Hub',
                'email' => 'Owner@JosStyle.com',
            ]);

        $response->assertRedirect(route('super-admin.tenants.index'))
            ->assertSessionHas('status');

        $tenant = Tenant::where('slug', 'jos-style-hub')->first();
        $this->assertNotNull($tenant);
        $this->assertSame('pending', $tenant->status);
        $this->assertSame('starter', $tenant->plan);

        $user = User::withoutTenancy()->where('email', 'owner@josstyle.com')->first();
        $this->assertNotNull($user);
        $this->assertSame($tenant->id, $user->tenant_id);
        $this->assertSame('admin', $user->role);

        Mail::assertSent(MerchantStoreSetupMail::class, function (MerchantStoreSetupMail $mail) use ($tenant): bool {
            $html = $mail->render();

            return $mail->hasTo('owner@josstyle.com')
                && $mail->hasCc('ruelnuffy@gmail.com')
                && $mail->hasCc('shopmanager19@gmail.com')
                && $mail->tenant->id === $tenant->id
                && str_contains($html, 'https://checkout.paystack.com/test-quick-setup')
                && str_contains($html, 'shopmanager19')
                && str_contains($html, 'ShopManager19');
        });
    }

    public function test_non_super_admin_cannot_access_quick_setup(): void
    {
        $regularUser = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->actingAs($regularUser)
            ->post(route('super-admin.tenants.quick-setup'), [
                'business_name' => 'Blocked Shop',
                'email' => 'blocked@example.com',
            ])
            ->assertForbidden();
    }
}
