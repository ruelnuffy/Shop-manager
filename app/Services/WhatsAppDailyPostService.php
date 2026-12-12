<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\WhatsAppDailyPost;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class WhatsAppDailyPostService
{
    public function __construct(public StoreNotificationService $notificationService) {}

    /**
     * Get or create today's picked products for a store.
     */
    public function getOrCreateForDate(Tenant $tenant, ?Carbon $date = null, bool $reshuffle = false): WhatsAppDailyPost
    {
        return $this->runForTenant($tenant, function () use ($tenant, $date, $reshuffle): WhatsAppDailyPost {
            $postDate = ($date ?? now())->toDateString();

            $existing = WhatsAppDailyPost::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->whereDate('post_date', $postDate)
                ->first();

            if ($existing && ! $reshuffle && ! empty($existing->product_ids)) {
                return $existing;
            }

            $excludeIds = $reshuffle && $existing ? ($existing->product_ids ?? []) : [];
            $picked = $this->pickProductsForDate($tenant, $date ?? now(), 4, $excludeIds);
            $productIds = $picked->pluck('id')->values()->all();

            if ($existing) {
                $existing->update([
                    'product_ids' => $productIds,
                    'posted_product_ids' => [],
                    'posted_at' => null,
                ]);

                return $existing->refresh();
            }

            return WhatsAppDailyPost::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'post_date' => $postDate,
                'product_ids' => $productIds,
                'posted_product_ids' => [],
            ]);
        });
    }

    /**
     * Pick active products for a store, avoiding products picked in the last 7 days when possible.
     *
     * @param  list<int>  $excludeIds
     * @return Collection<int, Product>
     */
    public function pickProductsForDate(Tenant $tenant, Carbon $date, int $limit = 4, array $excludeIds = []): Collection
    {
        $recentIds = WhatsAppDailyPost::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereDate('post_date', '>=', $date->copy()->subDays(7)->toDateString())
            ->whereDate('post_date', '<', $date->toDateString())
            ->pluck('product_ids')
            ->flatten()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $avoidIds = array_values(array_unique(array_merge($recentIds, $excludeIds)));

        $baseQuery = Product::withoutTenancy()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->withSum(['activeVariants as total_stock' => fn ($q) => $q->withoutTenancy()], 'stock_quantity');

        $fresh = (clone $baseQuery)
            ->when($avoidIds !== [], fn ($q) => $q->whereNotIn('id', $avoidIds))
            ->orderByDesc('is_featured')
            ->orderByDesc('total_stock')
            ->inRandomOrder()
            ->limit($limit)
            ->get();

        if ($fresh->count() >= $limit) {
            return $fresh;
        }

        $remaining = $limit - $fresh->count();
        $alreadySelected = $fresh->pluck('id')->all();

        $fallback = (clone $baseQuery)
            ->when($alreadySelected !== [], fn ($q) => $q->whereNotIn('id', $alreadySelected))
            ->orderByDesc('is_featured')
            ->inRandomOrder()
            ->limit($remaining)
            ->get();

        return $fresh->concat($fallback)->values();
    }

    /**
     * Load the ordered Product models for a daily post record.
     *
     * @return Collection<int, Product>
     */
    public function loadProducts(WhatsAppDailyPost $post): Collection
    {
        $ids = array_values(array_filter(array_map('intval', $post->product_ids ?? [])));
        if ($ids === []) {
            return collect();
        }

        $products = $this->runForTenant($post->tenant, function () use ($post, $ids) {
            return Product::withoutTenancy()
                ->where('tenant_id', $post->tenant_id)
                ->whereIn('id', $ids)
                ->with(['activeVariants' => fn ($q) => $q->withoutTenancy()])
                ->get()
                ->keyBy('id');
        });

        return collect($ids)
            ->map(fn (int $id): ?Product => $products->get($id))
            ->filter()
            ->values();
    }

    /**
     * Build a ready-to-post WhatsApp caption for a product.
     */
    public function buildCaption(Tenant $tenant, Product $product): string
    {
        $storeName = (string) $tenant->setting('branding.name', $tenant->name);
        $currency = (string) $tenant->setting('currency_symbol', '₦');
        $price = $currency.number_format((float) $product->base_price);
        $url = route('products.show', ['slug' => $product->slug, 'ref' => 'wa']);

        $lines = [
            "✨ *{$product->name}* — {$price}",
        ];

        $desc = trim(strip_tags((string) $product->description));
        if ($desc !== '') {
            $lines[] = Str::limit($desc, 120);
        }

        $lines[] = '';
        $lines[] = "Order directly from {$storeName}:";
        $lines[] = $url;

        return implode("\n", $lines);
    }

    /**
     * Send email + in-app notification to the store admin(s) that today's WhatsApp posts are ready.
     */
    public function sendDailyReadyNotification(Tenant $tenant, WhatsAppDailyPost $post): bool
    {
        $products = $this->loadProducts($post);
        if ($products->isEmpty()) {
            return false;
        }

        $currency = (string) $tenant->setting('currency_symbol', '₦');
        $previewList = $products->take(3)
            ->map(fn (Product $p): string => "{$p->name} ({$currency}".number_format((float) $p->base_price).')')
            ->implode(', ');

        $extraCount = max(0, $products->count() - 3);
        $suffix = $extraCount > 0 ? " + {$extraCount} more" : '';

        $actionUrl = route('admin.whatsapp-posts.index', ['tenant' => $tenant->slug]);

        $this->notificationService->notifyTenantAdmins(
            tenant: $tenant,
            eventType: 'whatsapp_daily_posts',
            title: "Today's WhatsApp Posts Ready ({$products->count()} products)",
            message: "We picked {$products->count()} products for you to post on WhatsApp today: {$previewList}{$suffix}. Tap below to preview and post in one click.",
            actionUrl: $actionUrl,
            actionLabel: 'View & Post to WhatsApp',
            meta: [
                'post_date' => $post->post_date->toDateString(),
                'product_count' => $products->count(),
            ],
        );

        $post->update(['notified_at' => now()]);

        return true;
    }

    /**
     * Temporarily bind CurrentTenant when running inside an HTTP cron or multi-tenant loop.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function runForTenant(Tenant $tenant, callable $callback): mixed
    {
        $currentTenant = app(CurrentTenant::class);
        $previous = $currentTenant->get();

        $currentTenant->set($tenant);

        try {
            return $callback();
        } finally {
            if ($previous) {
                $currentTenant->set($previous);
            } else {
                $currentTenant->forget();
            }
        }
    }
}
