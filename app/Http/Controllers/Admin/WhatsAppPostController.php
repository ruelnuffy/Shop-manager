<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CurrentTenant;
use App\Services\WhatsAppDailyPostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppPostController extends Controller
{
    public function __construct(public WhatsAppDailyPostService $dailyPostService) {}

    /**
     * Show today's system-picked products ready to post on WhatsApp.
     */
    public function index(): View
    {
        /** @var Tenant $tenant */
        $tenant = app(CurrentTenant::class)->get();
        $dailyPost = $this->dailyPostService->getOrCreateForDate($tenant, now());
        $products = $this->dailyPostService->loadProducts($dailyPost);

        $currency = (string) $tenant->setting('currency_symbol', '₦');
        $storeName = (string) $tenant->setting('branding.name', $tenant->name);

        $cards = $products->map(function (Product $product) use ($tenant, $dailyPost, $currency): array {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price_formatted' => $currency.number_format((float) $product->base_price),
                'image_url' => $product->featured_image_url,
                'product_url' => route('products.show', $product->slug),
                'stock' => $product->totalStock(),
                'caption' => $this->dailyPostService->buildCaption($tenant, $product),
                'is_posted' => $dailyPost->isProductPosted($product->id),
            ];
        })->values();

        return view('admin.whatsapp-posts.index', compact(
            'dailyPost',
            'cards',
            'storeName'
        ));
    }

    /**
     * Pick a fresh set of products for today.
     */
    public function shuffle(): RedirectResponse
    {
        /** @var Tenant $tenant */
        $tenant = app(CurrentTenant::class)->get();
        $this->dailyPostService->getOrCreateForDate($tenant, now(), reshuffle: true);

        return redirect()
            ->route('admin.whatsapp-posts.index')
            ->with('success', 'Picked a fresh set of products for today!');
    }

    /**
     * Mark a picked product as posted to WhatsApp today.
     */
    public function markPosted(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        /** @var Tenant $tenant */
        $tenant = app(CurrentTenant::class)->get();
        $dailyPost = $this->dailyPostService->getOrCreateForDate($tenant, now());

        $postedIds = array_values(array_unique(array_merge(
            array_map('intval', $dailyPost->posted_product_ids ?? []),
            [(int) $validated['product_id']]
        )));

        $dailyPost->update([
            'posted_product_ids' => $postedIds,
            'posted_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'posted_product_ids' => $postedIds,
            ]);
        }

        return redirect()->route('admin.whatsapp-posts.index');
    }

    /**
     * Send today's ready-to-post email + in-app notification to the store admin(s).
     */
    public function sendEmail(): RedirectResponse
    {
        /** @var Tenant $tenant */
        $tenant = app(CurrentTenant::class)->get();
        $dailyPost = $this->dailyPostService->getOrCreateForDate($tenant, now());

        $sent = $this->dailyPostService->sendDailyReadyNotification($tenant, $dailyPost);

        if (! $sent) {
            return redirect()
                ->route('admin.whatsapp-posts.index')
                ->with('error', 'Add at least one active product first before sending daily picks.');
        }

        return redirect()
            ->route('admin.whatsapp-posts.index')
            ->with('success', "Sent today's WhatsApp post notification to your store email & alerts.");
    }
}
