<?php

namespace Tests\Feature;

use App\Mail\MerchantStoreSetupMail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SuperAdminQuickSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_quick_setup_merchant_with_business_name_and_email(): void
    {
        Mail::fake();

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
        $this->assertSame('active', $tenant->status);
        $this->assertSame('starter', $tenant->plan);

        $user = User::withoutTenancy()->where('email', 'owner@josstyle.com')->first();
        $this->assertNotNull($user);
        $this->assertSame($tenant->id, $user->tenant_id);
        $this->assertSame('admin', $user->role);

        Mail::assertSent(MerchantStoreSetupMail::class, function (MerchantStoreSetupMail $mail) use ($tenant): bool {
            return $mail->hasTo('owner@josstyle.com')
                && $mail->hasCc('ruelnuffy@gmail.com')
                && $mail->tenant->id === $tenant->id
                && str_contains($mail->render(), 'shopmanager19')
                && str_contains($mail->render(), 'ShopManager19');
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
