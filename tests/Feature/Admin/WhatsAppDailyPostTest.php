<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WhatsAppDailyPost;
use App\Notifications\StoreActivityNotification;
use App\Services\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WhatsAppDailyPostTest extends TestCase
{
    use RefreshDatabase;

    private function createStoreWithProducts(string $slug, int $productCount = 5): array
    {
        $tenant = Tenant::factory()->create([
            'slug' => $slug,
            'subdomain' => $slug,
            'status' => 'active',
        ]);

        $admin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $category = Category::create([
            'tenant_id' => $tenant->id,
            'name' => 'Apparel',
            'slug' => "apparel-{$slug}",
            'is_active' => true,
        ]);

        $products = [];
        for ($i = 1; $i <= $productCount; $i++) {
            $product = Product::create([
                'tenant_id' => $tenant->id,
                'category_id' => $category->id,
                'name' => "Item {$i} {$slug}",
                'slug' => "item-{$i}-{$slug}",
                'description' => "Stylish item {$i}",
                'base_price' => 5000 * $i,
                'status' => 'active',
                'is_featured' => $i <= 2,
            ]);

            ProductVariant::create([
                'tenant_id' => $tenant->id,
                'product_id' => $product->id,
                'sku' => "SKU-{$slug}-{$i}",
                'size' => 'M',
                'color' => 'Black',
                'stock_quantity' => 10,
                'is_active' => true,
            ]);

            $products[] = $product;
        }

        return [$tenant, $admin, $products];
    }

    public function test_store_admin_can_view_auto_picked_posts_shuffle_and_mark_posted(): void
    {
        [$tenant, $admin, $products] = $this->createStoreWithProducts('chi-boutique', 6);
        [$otherTenant] = $this->createStoreWithProducts('other-shop', 2);

        app(CurrentTenant::class)->set($tenant);

        $this->actingAs($admin)
            ->withHeaders(['X-Tenant' => $tenant->slug])
            ->withSession(['active_tenant_id' => $tenant->id])
            ->get(route('admin.whatsapp-posts.index'))
            ->assertOk()
            ->assertSee("Today's WhatsApp Posts", false)
            ->assertDontSee('other-shop');

        $dailyPost = WhatsAppDailyPost::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        $this->assertCount(4, $dailyPost->product_ids);
        $firstPickedId = $dailyPost->product_ids[0];

        // Mark first product as posted
        $this->actingAs($admin)
            ->withHeaders(['X-Tenant' => $tenant->slug])
            ->withSession(['active_tenant_id' => $tenant->id])
            ->postJson(route('admin.whatsapp-posts.mark-posted'), [
                'product_id' => $firstPickedId,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertContains($firstPickedId, $dailyPost->fresh()->posted_product_ids);

        // Shuffle picks
        $this->actingAs($admin)
            ->withHeaders(['X-Tenant' => $tenant->slug])
            ->withSession(['active_tenant_id' => $tenant->id])
            ->post(route('admin.whatsapp-posts.shuffle'))
            ->assertRedirect(route('admin.whatsapp-posts.index'));

        $this->assertSame([], $dailyPost->fresh()->posted_product_ids);
    }

    public function test_daily_command_notifies_store_admin_once_per_day_and_skips_stores_without_active_products(): void
    {
        Notification::fake();

        [$tenant, $admin] = $this->createStoreWithProducts('ramah-store', 3);
        [$emptyTenant, $emptyAdmin] = $this->createStoreWithProducts('empty-store', 0);

        $this->artisan('whatsapp:send-daily-picks')
            ->assertExitCode(0);

        Notification::assertSentTo(
            $admin,
            StoreActivityNotification::class,
            function (StoreActivityNotification $notification): bool {
                return $notification->eventType === 'whatsapp_daily_posts'
                    && str_contains($notification->title, "Today's WhatsApp Posts Ready")
                    && str_contains($notification->actionUrl, '/admin/whatsapp-posts');
            }
        );

        Notification::assertNotSentTo($emptyAdmin, StoreActivityNotification::class);
        $this->assertDatabaseMissing('whatsapp_daily_posts', ['tenant_id' => $emptyTenant->id]);

        $dailyPost = WhatsAppDailyPost::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        $this->assertNotNull($dailyPost->notified_at);

        // Running again today without --force skips already-notified stores
        Notification::fake();
        $this->artisan('whatsapp:send-daily-picks')
            ->assertExitCode(0);

        Notification::assertNothingSent();
    }
}
