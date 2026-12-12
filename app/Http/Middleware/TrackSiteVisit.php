<?php

namespace App\Http\Middleware;

use App\Models\Product;
use App\Models\SiteVisit;
use App\Models\Tenant;
use App\Services\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackSiteVisit
{
    /**
     * Record public platform and storefront page visits.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldTrack($request, $response)) {
            $this->recordVisit($request);
        }

        return $response;
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return false;
        }

        if ($response->getStatusCode() >= 400) {
            return false;
        }

        if ($request->is(
            'admin',
            'admin/*',
            'super-admin',
            'super-admin/*',
            'staff',
            'staff/*',
            'dashboard',
            'my-orders',
            'profile',
            'wallet/*',
            'impersonate/*',
            'login',
            'register',
            'forgot-password',
            'reset-password*',
            'verify-email*',
            'confirm-password',
            'logout',
            'cpanel-deploy',
            'up',
            'livewire/*',
            'api/*',
            'paystack/*',
            'storage/*',
            'build/*',
            'favicon*',
            'robots.txt',
            'sitemap.xml',
            'manifest.webmanifest',
            'offline',
            'sw.js',
        )) {
            return false;
        }

        $userAgent = strtolower((string) $request->userAgent());
        foreach (['bot', 'crawler', 'spider', 'slurp', 'headless', 'wget', 'curl'] as $signature) {
            if ($userAgent !== '' && str_contains($userAgent, $signature)) {
                return false;
            }
        }

        return true;
    }

    private function recordVisit(Request $request): void
    {
        try {
            $tenantId = $this->resolveVisitTenantId($request);
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;
            $path = '/'.ltrim($request->path(), '/');
            $today = now()->toDateString();

            $attributes = [
                'tenant_id' => $tenantId,
                'session_id' => $sessionId,
                'path' => Str::limit($path, 255, ''),
                'visited_on' => $today,
            ];

            if ($sessionId !== null && SiteVisit::query()->where($attributes)->exists()) {
                return;
            }

            SiteVisit::create([
                ...$attributes,
                'ip_address' => $request->ip(),
                'referer' => $request->headers->get('referer')
                    ? Str::limit((string) $request->headers->get('referer'), 500, '')
                    : null,
                'user_agent' => $request->userAgent()
                    ? Str::limit((string) $request->userAgent(), 500, '')
                    : null,
            ]);
        } catch (\Throwable) {
            // Never interrupt page delivery if visit logging fails.
        }
    }

    /**
     * Resolve the exact store tenant_id for storefront visits, or null for platform-only pages.
     */
    private function resolveVisitTenantId(Request $request): ?int
    {
        // Platform-only pages are never attributed to a previously visited store in session
        if ($request->is('/', 'stores', 'terms', 'privacy')) {
            return null;
        }

        // Direct shareable store URL /s/{slug}
        if ($request->segment(1) === 's' && ($shareSlug = $request->segment(2))) {
            $id = Tenant::query()
                ->where('slug', $shareSlug)
                ->orWhere('subdomain', $shareSlug)
                ->value('id');

            if ($id !== null) {
                return (int) $id;
            }
        }

        // Direct shared product link /products/{slug}
        if ($request->segment(1) === 'products' && ($productSlug = $request->segment(2))) {
            $id = Product::withoutTenancy()
                ->where('slug', $productSlug)
                ->value('tenant_id');

            if ($id !== null) {
                return (int) $id;
            }
        }

        return app(CurrentTenant::class)->id();
    }
}
