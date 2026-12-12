<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\SiteVisit;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteVisitTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_storefront_and_platform_visits_are_recorded_and_shown_on_dashboards(): void
    {
        $tenant = Tenant::factory()->create(['status' => 'active', 'name' => 'Alpha Boutique']);
        $storeAdmin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);
        $superAdmin = User::factory()->create([
            'tenant_id' => null,
            'role' => 'super_admin',
        ]);

        // Visit platform home as a regular browser user -> attributed to platform (tenant_id = null)
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0)'])
            ->get('/')
            ->assertOk();

        $this->assertDatabaseHas('site_visits', [
            'path' => '/',
            'tenant_id' => null,
        ]);

        // Visit shareable store URL /s/{slug} -> attributed specifically to Alpha Boutique
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Mobile) Chrome/120.0',
            'Referer' => 'https://l.instagram.com/',
        ])
            ->get(route('store.share', $tenant->slug))
            ->assertOk();

        $this->assertDatabaseHas('site_visits', [
            'tenant_id' => $tenant->id,
            'path' => '/s/'.$tenant->slug,
        ]);

        // Store admin sees Store Visitors cloud card and dedicated Storefront Visitors page with analytics
        app(CurrentTenant::class)->set($tenant);
        $this->actingAs($storeAdmin)
            ->withSession(['active_tenant_id' => $tenant->id])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Store Visitors')
            ->assertSee('unique');

        $this->actingAs($storeAdmin)
            ->withSession(['active_tenant_id' => $tenant->id])
            ->get(route('admin.visitors.index'))
            ->assertOk()
            ->assertSee('Storefront Visitors')
            ->assertSee('/s/'.$tenant->slug)
            ->assertSee('Instagram')
            ->assertSee('Last 7 Days Traffic');

        // Super admin sees per-store breakdown and can filter by store
        $this->actingAs($superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('Site Visitors');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.visitors.index'))
            ->assertOk()
            ->assertSee('Visitors by Store Website')
            ->assertSee('Alpha Boutique')
            ->assertSee('/s/'.$tenant->slug);
    }

    public function test_direct_product_visits_attribute_to_store_and_store_admins_only_see_their_own_visits(): void
    {
        $storeA = Tenant::factory()->create(['status' => 'active', 'name' => 'Store Alpha', 'slug' => 'store-alpha']);
        $storeB = Tenant::factory()->create(['status' => 'active', 'name' => 'Store Beta', 'slug' => 'store-beta']);

        $adminA = User::factory()->create(['tenant_id' => $storeA->id, 'role' => 'admin']);

        $categoryB = Category::create([
            'tenant_id' => $storeB->id,
            'name' => 'Bags',
            'slug' => 'bags-beta',
            'is_active' => true,
        ]);

        $productB = Product::create([
            'tenant_id' => $storeB->id,
            'category_id' => $categoryB->id,
            'name' => 'Beta Tote',
            'slug' => 'beta-tote',
            'base_price' => 15000,
            'status' => 'active',
        ]);

        // Direct visit to Store B product page attributes to Store B
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0', 'X-Tenant' => $storeB->slug])
            ->get(route('products.show', $productB->slug))
            ->assertOk();

        $this->assertDatabaseHas('site_visits', [
            'tenant_id' => $storeB->id,
            'path' => '/products/beta-tote',
        ]);

        // Platform page visit after visiting a store still attributes to platform (tenant_id = null)
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0'])
            ->withSession(['active_tenant_id' => $storeB->id])
            ->get(route('stores.index'))
            ->assertOk();

        $this->assertDatabaseHas('site_visits', [
            'tenant_id' => null,
            'path' => '/stores',
        ]);

        // Login page is excluded from visitor tracking
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0'])
            ->get(route('login'))
            ->assertOk();

        $this->assertDatabaseMissing('site_visits', [
            'path' => '/login',
        ]);

        // Store A admin must NOT see Store B's visits
        SiteVisit::create([
            'tenant_id' => $storeA->id,
            'session_id' => 'sess-a',
            'ip_address' => '10.0.0.1',
            'path' => '/s/store-alpha',
            'visited_on' => now()->toDateString(),
        ]);

        app(CurrentTenant::class)->set($storeA);
        $this->actingAs($adminA)
            ->withHeaders(['X-Tenant' => $storeA->slug])
            ->withSession(['active_tenant_id' => $storeA->id])
            ->get(route('admin.visitors.index'))
            ->assertOk()
            ->assertSee('/s/store-alpha')
            ->assertDontSee('/products/beta-tote');
    }
}
