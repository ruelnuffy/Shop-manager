<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PwaController extends Controller
{
    /**
     * Serve a dynamic Web App Manifest tailored to the active tenant or platform.
     */
    public function manifest(Request $request): Response
    {
        $tenant = $this->resolveTenant($request);
        $platformName = (string) config('app.platform_name', 'ShopManager');

        $name = $tenant
            ? (string) $tenant->setting('branding.name', $tenant->name)
            : $platformName;

        $shortName = Str::limit($name, 14, '');

        $description = $tenant
            ? (string) $tenant->setting('branding.tagline', "{$name} — Online Storefront & Boutique")
            : 'Modern Retail POS, Online Storefront & Inventory OS for boutiques and retail shops.';

        $themeColor = $tenant
            ? (string) $tenant->setting('branding.palette.primary', '#1d4ed8')
            : '#1d4ed8';

        $startUrl = $tenant
            ? route('store.share', ['slug' => $tenant->slug], false).'?source=pwa'
            : '/?source=pwa';

        $icons = [
            [
                'src' => asset('images/icons/icon-192x192.png'),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => asset('images/icons/icon-512x512.png'),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => asset('images/icons/icon-maskable-512x512.png'),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
        ];

        $shortcuts = $tenant
            ? [
                [
                    'name' => 'Browse Store',
                    'short_name' => 'Store',
                    'url' => route('store.share', ['slug' => $tenant->slug], false),
                    'icons' => [['src' => asset('images/icons/icon-192x192.png'), 'sizes' => '192x192']],
                ],
            ]
            : [
                [
                    'name' => 'Merchant Console',
                    'short_name' => 'Console',
                    'url' => '/admin',
                    'icons' => [['src' => asset('images/icons/icon-192x192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name' => 'POS Terminal',
                    'short_name' => 'POS',
                    'url' => '/admin/sales/create',
                    'icons' => [['src' => asset('images/icons/icon-192x192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Browse Stores',
                    'short_name' => 'Stores',
                    'url' => '/stores',
                    'icons' => [['src' => asset('images/icons/icon-192x192.png'), 'sizes' => '192x192']],
                ],
            ];

        $manifest = [
            'id' => $tenant ? "/?tenant={$tenant->slug}" : '/',
            'name' => $name,
            'short_name' => $shortName,
            'description' => $description,
            'start_url' => $startUrl,
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => '#fbfcfe',
            'theme_color' => $themeColor,
            'categories' => ['business', 'shopping', 'productivity'],
            'icons' => $icons,
            'shortcuts' => $shortcuts,
        ];

        return response(
            json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            200,
            [
                'Content-Type' => 'application/manifest+json; charset=UTF-8',
                'Cache-Control' => 'public, max-age=3600',
            ]
        );
    }

    /**
     * Render the offline fallback page cached by the service worker.
     */
    public function offline(): View
    {
        return view('pwa.offline');
    }

    private function resolveTenant(Request $request): ?Tenant
    {
        $tenantSlug = trim((string) $request->query('tenant', ''));
        if ($tenantSlug === '') {
            return null;
        }

        return Tenant::query()
            ->where('slug', $tenantSlug)
            ->where('status', 'active')
            ->first();
    }
}
