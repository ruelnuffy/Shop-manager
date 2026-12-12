<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tenant;
use App\Services\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with(['category', 'activeVariants'])
            ->where('status', 'active');

        // Search query (supports both `search` from storefront navbars and `q`)
        $rawSearch = trim((string) ($request->input('search') ?? $request->input('q', '')));
        if ($rawSearch !== '') {
            $searchTerm = '%'.$rawSearch.'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Price filtering
        if ($request->filled('min_price')) {
            $query->where('base_price', '>=', (float) $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('base_price', '<=', (float) $request->max_price);
        }

        // Size filter
        if ($request->filled('size')) {
            $query->whereHas('variants', function ($q) use ($request) {
                $q->where('size', $request->size)->where('is_active', true);
            });
        }

        // Color filter
        if ($request->filled('color')) {
            $query->whereHas('variants', function ($q) use ($request) {
                $q->where('color', 'like', '%'.$request->color.'%')->where('is_active', true);
            });
        }

        // In-stock only
        if ($request->boolean('in_stock')) {
            $query->whereHas('variants', function ($q) {
                $q->where('stock_quantity', '>', 0)->where('is_active', true);
            });
        }

        // Has video only
        if ($request->boolean('has_video')) {
            $query->whereNotNull('video_url');
        }

        // Sorting
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'price_low':
                $query->orderBy('base_price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('base_price', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            default:
                $query->latest();
                break;
        }

        $products = $query->paginate(9)->withQueryString();
        $categories = Category::where('is_active', true)->withCount('products')->orderBy('sort_order')->get();

        // Distinct available sizes and colors for filter badges
        $availableSizes = ProductVariant::where('is_active', true)
            ->whereNotNull('size')
            ->distinct()
            ->pluck('size');

        $availableColors = ProductVariant::where('is_active', true)
            ->whereNotNull('color')
            ->distinct()
            ->pluck('color');

        return view('store.products.index', compact(
            'products',
            'categories',
            'availableSizes',
            'availableColors'
        ));
    }

    public function show(Request $request, string $slug): View
    {
        $this->resolveTenantFromProductSlug($request, $slug);

        $product = Product::with(['category', 'activeVariants'])->where('slug', $slug)->firstOrFail();
        $product->increment('link_clicks');

        $source = strtolower((string) ($request->query('utm_source') ?? $request->query('ref') ?? ''));
        $referer = strtolower((string) $request->headers->get('referer', ''));
        $userAgent = strtolower((string) $request->userAgent());

        $isWhatsApp = in_array($source, ['whatsapp', 'wa'], true)
            || str_contains($referer, 'whatsapp')
            || str_contains($referer, 'wa.me')
            || str_contains($userAgent, 'whatsapp');

        if ($isWhatsApp) {
            $product->increment('whatsapp_clicks');
        } else {
            $product->increment('website_clicks');
        }

        $relatedProducts = Product::with(['category', 'activeVariants'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('status', 'active')
            ->take(3)
            ->get();

        return view('store.products.show', compact('product', 'relatedProducts'));
    }

    /**
     * Record active time spent on a product page (in seconds).
     */
    public function trackEngagement(Request $request, string $slug): JsonResponse
    {
        $seconds = (int) $request->input('seconds', 0);
        if ($seconds < 1) {
            return response()->json(['ok' => false], 422);
        }

        $this->resolveTenantFromProductSlug($request, $slug);

        $cappedSeconds = min($seconds, 1800);
        $product = Product::where('slug', $slug)->first();

        if (! $product) {
            return response()->json(['ok' => false], 404);
        }

        $product->increment('total_time_seconds', $cappedSeconds);

        return response()->json(['ok' => true]);
    }

    /**
     * Resolve and bind the owning tenant when a shared product link is opened without an active store session.
     */
    protected function resolveTenantFromProductSlug(Request $request, string $slug): void
    {
        $currentTenant = app(CurrentTenant::class);
        if ($currentTenant->check()) {
            return;
        }

        $product = Product::withoutGlobalScopes()->where('slug', $slug)->first();
        if (! $product) {
            abort(404);
        }

        $tenant = Tenant::find($product->tenant_id);
        if (! $tenant) {
            abort(404);
        }

        $currentTenant->set($tenant);

        if ($request->hasSession()) {
            $request->session()->put('active_tenant_id', $tenant->id);
        }

        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($tenant->id);
        }
    }
}
