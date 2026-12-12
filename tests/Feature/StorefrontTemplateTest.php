<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Services\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_admin_can_switch_between_classic_and_modern_storefront_templates(): void
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Velvet Boutique',
            'slug' => 'velvet-boutique',
            'status' => 'active',
        ]);

        $admin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        // Default is classic
        $this->get(route('store.share', $tenant->slug))
            ->assertOk()
            ->assertSee('NEW DROPS');

        // Switch to modern template
        app(CurrentTenant::class)->set($tenant);
        $this->actingAs($admin)
            ->withHeaders(['X-Tenant' => $tenant->slug])
            ->withSession(['active_tenant_id' => $tenant->id])
            ->put(route('admin.storefront.update'), [
                'storefront_template' => 'modern',
                'hero_title' => 'Velvet Drop 2026',
            ])
            ->assertRedirect(route('admin.storefront.edit'));

        $this->assertSame('modern', $tenant->fresh()->setting('storefront.template'));

        // Public storefront now renders Modern Boutique Grid
        $this->get(route('store.share', $tenant->slug))
            ->assertOk()
            ->assertSee('Latest Drops')
            ->assertSee('Velvet Drop 2026');

        // Switch back to classic
        $this->actingAs($admin)
            ->withHeaders(['X-Tenant' => $tenant->slug])
            ->withSession(['active_tenant_id' => $tenant->id])
            ->put(route('admin.storefront.update'), [
                'storefront_template' => 'classic',
            ])
            ->assertRedirect(route('admin.storefront.edit'));

        $this->get(route('store.share', $tenant->slug))
            ->assertOk()
            ->assertSee('NEW DROPS');
    }
}
