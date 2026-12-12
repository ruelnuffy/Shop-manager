<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_web_app_manifest_returns_valid_pwa_json(): void
    {
        $response = $this->get(route('pwa.manifest'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/manifest+json; charset=UTF-8');

        $manifest = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(config('app.platform_name', 'ShopManager'), $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('/?source=pwa', $manifest['start_url']);
        $this->assertSame('#1d4ed8', $manifest['theme_color']);
        $this->assertCount(3, $manifest['icons']);
        $this->assertNotEmpty($manifest['shortcuts']);
    }

    public function test_manifest_adapts_branding_for_active_tenant(): void
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Velvet Atelier',
            'slug' => 'velvet-atelier',
            'status' => 'active',
            'settings' => [
                'branding' => [
                    'name' => 'Velvet Luxury',
                    'tagline' => 'Bespoke Silk & Leather',
                    'palette' => [
                        'primary' => '#9f1239',
                    ],
                ],
            ],
        ]);

        $response = $this->get(route('pwa.manifest', ['tenant' => $tenant->slug]));

        $response->assertOk();

        $manifest = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('Velvet Luxury', $manifest['name']);
        $this->assertSame('Bespoke Silk & Leather', $manifest['description']);
        $this->assertSame('#9f1239', $manifest['theme_color']);
        $this->assertStringContainsString($tenant->slug, $manifest['start_url']);
    }

    public function test_manifest_falls_back_to_platform_for_inactive_or_unknown_tenant(): void
    {
        $inactiveTenant = Tenant::factory()->create([
            'slug' => 'suspended-shop',
            'status' => 'suspended',
        ]);

        $response = $this->get(route('pwa.manifest', ['tenant' => $inactiveTenant->slug]));

        $response->assertOk();

        $manifest = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(config('app.platform_name', 'ShopManager'), $manifest['name']);
        $this->assertSame('/?source=pwa', $manifest['start_url']);
    }

    public function test_offline_fallback_page_renders_successfully(): void
    {
        $response = $this->get(route('pwa.offline'));

        $response->assertOk();
        $response->assertSee("You're currently offline", false);
        $response->assertSee('Try Again');
    }

    public function test_public_pwa_assets_and_service_worker_exist(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('images/icons/icon-192x192.png'));
        $this->assertFileExists(public_path('images/icons/icon-512x512.png'));
        $this->assertFileExists(public_path('images/icons/icon-maskable-512x512.png'));
        $this->assertFileExists(public_path('images/icons/apple-touch-icon.png'));
    }

    public function test_key_pages_include_manifest_link_and_service_worker_registration(): void
    {
        foreach (['/', '/stores', '/login'] as $uri) {
            $response = $this->get($uri);

            $response->assertOk();
            $response->assertSee('rel="manifest"', false);
            $response->assertSee('/manifest.webmanifest', false);
            $response->assertSee('apple-mobile-web-app-capable', false);
            $response->assertSee('apple-touch-icon', false);
            $response->assertSee('pwa-floating-btn', false);
            $response->assertSee('pwa-ios-guide-modal', false);
            $response->assertSee('Add to Home Screen', false);
            $response->assertSee("navigator.serviceWorker.register('/sw.js'", false);
        }
    }
}
