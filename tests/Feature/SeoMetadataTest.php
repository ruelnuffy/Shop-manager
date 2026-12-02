<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoMetadataTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_homepage_includes_logo_metadata_and_json_ld_schema(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('property="og:image"', false)
            ->assertSee('images/shopmanager-logo.png', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('info@shopmanager.name.ng', false)
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('legal.privacy'), false);
    }

    public function test_terms_and_privacy_pages_render_successfully(): void
    {
        $this->get('/terms')
            ->assertOk()
            ->assertSee('Terms of Use')
            ->assertSee('info@shopmanager.name.ng');

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Nigeria Data Protection Act');
    }

    public function test_sitemap_xml_lists_active_stores_and_products(): void
    {
        $tenant = Tenant::factory()->create([
            'status' => 'active',
            'slug' => 'seo-store',
        ]);

        $category = Category::create([
            'tenant_id' => $tenant->id,
            'name' => 'Shoes',
            'slug' => 'shoes-seo',
        ]);

        $product = Product::create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'name' => 'Classic Loafers',
            'slug' => 'classic-loafers',
            'base_price' => 30000,
            'status' => 'active',
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('store.share', $tenant->slug), false)
            ->assertSee(route('products.show', $product->slug), false);
    }
}
