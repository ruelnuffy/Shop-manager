<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CpanelDeployController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\Store;
use App\Http\Controllers\StoreDirectoryController;
use App\Http\Controllers\SuperAdmin;
use App\Http\Controllers\WalletController;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsAdminOrStaff;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\TrackSiteVisit;
use App\Models\Product;
use App\Models\ShopLocation;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CurrentTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Jessi's ClassiQ Store
|--------------------------------------------------------------------------
*/

// Staging & cPanel Web Deployment Suite
Route::match(['get', 'post'], '/cpanel-deploy', CpanelDeployController::class)->name('cpanel.deploy');

// Paystack Multi-Tenant Webhook
// Raised to 600/min per IP to prevent dropping high-volume webhook bursts during payroll batch transfers or sales spikes.
// The HMAC-SHA512 tenant secret key signature verification is the cryptographic gate for payload authenticity.
Route::post('/paystack/webhook', PaystackWebhookController::class.'@handle')
    ->middleware('throttle:600,1')
    ->name('paystack.webhook');

// Platform Welcome Landing Page (Always renders platform landing page)
Route::get('/', function () {
    return view('platform.welcome');
})->name('home');

// Registered Stores & Boutiques Directory
Route::get('/stores', [StoreDirectoryController::class, 'index'])->name('stores.index');

// Legal Pages
Route::view('/terms', 'platform.terms')->name('legal.terms');
Route::view('/privacy', 'platform.privacy')->name('legal.privacy');

// Progressive Web App (Manifest & Offline Fallback)
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])
    ->withoutMiddleware([ResolveTenant::class, TrackSiteVisit::class])
    ->name('pwa.manifest');
Route::get('/offline', [PwaController::class, 'offline'])
    ->withoutMiddleware([ResolveTenant::class, TrackSiteVisit::class])
    ->name('pwa.offline');

// Dynamic XML Sitemap for SEO
Route::get('/sitemap.xml', function () {
    $urls = [
        ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
        ['loc' => route('stores.index'), 'priority' => '0.8', 'changefreq' => 'daily'],
        ['loc' => route('register'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => route('legal.terms'), 'priority' => '0.4', 'changefreq' => 'yearly'],
        ['loc' => route('legal.privacy'), 'priority' => '0.4', 'changefreq' => 'yearly'],
    ];

    $tenants = Tenant::where('status', 'active')->get(['slug', 'updated_at']);
    foreach ($tenants as $tenant) {
        $urls[] = [
            'loc' => route('store.share', $tenant->slug),
            'lastmod' => $tenant->updated_at?->toAtomString(),
            'priority' => '0.8',
            'changefreq' => 'daily',
        ];
    }

    $products = Product::withoutTenancy()
        ->where('status', 'active')
        ->latest('updated_at')
        ->limit(500)
        ->get(['slug', 'updated_at']);

    foreach ($products as $product) {
        $urls[] = [
            'loc' => route('products.show', $product->slug),
            'lastmod' => $product->updated_at?->toAtomString(),
            'priority' => '0.7',
            'changefreq' => 'weekly',
        ];
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach ($urls as $item) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>'.e($item['loc'])."</loc>\n";
        if (! empty($item['lastmod'])) {
            $xml .= '    <lastmod>'.e($item['lastmod'])."</lastmod>\n";
        }
        $xml .= '    <changefreq>'.$item['changefreq']."</changefreq>\n";
        $xml .= '    <priority>'.$item['priority']."</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

// Storefront Route (Storefront will be on a separate folder/subsystem)
Route::get('/storefront', function (Request $request) {
    $tenant = null;

    if ($request->has('tenant')) {
        $tenant = Tenant::where('slug', $request->query('tenant'))
            ->orWhere('subdomain', $request->query('tenant'))
            ->first();
    }

    if (! $tenant && Auth::check() && Auth::user()->tenant_id) {
        $tenant = Tenant::find(Auth::user()->tenant_id);
    }

    if (! $tenant && session()->has('tenant_id')) {
        $tenant = Tenant::find(session('tenant_id'));
    }

    if (! $tenant) {
        $tenant = app(CurrentTenant::class)->get() ?: Tenant::first();
    }

    if ($tenant) {
        app(CurrentTenant::class)->set($tenant);
    }

    $template = $tenant?->setting('storefront.template', 'classic') === 'modern'
        ? 'store.templates.modern'
        : 'welcome';

    return view($template);
})->name('storefront');

Route::get('/s/{slug}', function () {
    $tenant = app(CurrentTenant::class)->get();
    $template = $tenant?->setting('storefront.template', 'classic') === 'modern'
        ? 'store.templates.modern'
        : 'welcome';

    return view($template);
})->name('store.share');

Route::get('/products', [Store\ProductController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [Store\ProductController::class, 'show'])->name('products.show');
Route::post('/products/{slug}/engagement', [Store\ProductController::class, 'trackEngagement'])->name('products.engagement');

Route::get('/cart', [Store\CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [Store\CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{variant}', [Store\CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{variant}', [Store\CartController::class, 'destroy'])->name('cart.destroy');
Route::post('/cart/clear', [Store\CartController::class, 'clear'])->name('cart.clear');

Route::get('/checkout', [Store\CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [Store\CheckoutController::class, 'process'])->name('checkout.process');
Route::get('/checkout/bank-transfer/{orderNumber}', [Store\CheckoutController::class, 'bankTransferSuccess'])->name('checkout.bank-transfer');
Route::get('/checkout/simulate-paystack', [Store\CheckoutController::class, 'simulatePaystack'])->name('checkout.simulate');
Route::get('/checkout/callback', [Store\CheckoutController::class, 'callback'])->name('checkout.callback');
Route::get('/orders/confirmation/{orderNumber}', [Store\CheckoutController::class, 'confirmation'])->name('order.confirmation');

Route::get('/store-location', [Store\ShopLocationController::class, 'index'])->name('store.location');

// Authenticated Customer Space
Route::middleware('auth')->group(function () {
    Route::get('/my-orders', [Store\CheckoutController::class, 'orders'])->name('customer.orders');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Member Dashboard Route
Route::get('/dashboard', function () {
    /** @var User $user */
    $user = Auth::user();

    // 1. If super admin, redirect to platform super admin cockpit
    if ($user?->isSuperAdmin()) {
        return redirect()->route('super-admin.dashboard');
    }

    // 1b. If store admin or staff, redirect to their Store Admin console
    if ($user?->isStaff()) {
        return redirect()->route('admin.dashboard');
    }

    // 2. Ensure active tenant is bound in context for this user
    if (! app(CurrentTenant::class)->check()) {
        $tenantId = $user?->tenant_id ?? session('active_tenant_id');
        $tenant = $tenantId ? Tenant::find($tenantId) : Tenant::first();
        if ($tenant) {
            app(CurrentTenant::class)->set($tenant);
            session(['active_tenant_id' => $tenant->id]);
        }
    }

    $orders = $user->orders()->with('items')->latest()->get();
    $curatedProducts = Product::with(['category', 'variants'])
        ->latest()
        ->take(8)
        ->get();
    $activeOrder = $orders->firstWhere('status', '!=', 'cancelled');
    $cartCount = array_sum(array_column(session('cart', []), 'quantity'));
    $primaryLocation = ShopLocation::where('is_primary', true)->first();
    $walletTransactions = $user->walletTransactions()->latest()->take(5)->get();
    $totalSpend = $orders->where('payment_status', 'paid')->sum('total_amount');
    $vipTier = $totalSpend >= 250000 ? 'Diamond Privé' : ($totalSpend >= 100000 ? 'Platinum Privé' : ($totalSpend >= 30000 ? 'Gold Privé' : 'Silver Member'));

    return view('dashboard', compact('orders', 'curatedProducts', 'activeOrder', 'cartCount', 'primaryLocation', 'walletTransactions', 'vipTier', 'totalSpend'));
})->middleware(['auth'])->name('dashboard');

// Member Wallet Funding & Management Routes
Route::middleware(['auth'])->group(function () {
    Route::post('/wallet/fund', [WalletController::class, 'fund'])->name('wallet.fund');
    Route::get('/wallet/callback', [WalletController::class, 'callback'])->name('wallet.callback');
    Route::post('/wallet/test-topup', [WalletController::class, 'testTopUp'])->name('wallet.test-topup');
});

// Admin & Staff Atelier Portal
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', EnsureUserIsAdminOrStaff::class])
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/live-data', [Admin\DashboardController::class, 'liveData'])->name('dashboard.live-data');

        // Merchant Subscription & Paystack Billing
        Route::get('/billing', [Admin\BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/checkout', [Admin\BillingController::class, 'checkout'])->name('billing.checkout');
        Route::get('/billing/callback', [Admin\BillingController::class, 'callback'])->name('billing.callback');

        // Products: Index/Catalog viewable by Admin & Staff
        Route::get('/products', [Admin\ProductController::class, 'index'])->name('products.index');
        Route::get('/product-analytics', [Admin\ProductAnalyticsController::class, 'index'])->name('product-analytics.index');

        // Stock: Audit log viewable by Admin & Staff
        Route::get('/stock', [Admin\StockController::class, 'index'])->name('stock.index');

        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');

        Route::get('/sales/create', [Admin\ManualSaleController::class, 'create'])->name('sales.create');
        Route::post('/sales', [Admin\ManualSaleController::class, 'store'])->name('sales.store');

        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [Admin\ReportController::class, 'exportCsv'])->name('reports.export');
        Route::get('/visitors', [Admin\VisitorController::class, 'index'])->name('visitors.index');

        // Daily System-Picked WhatsApp Product Posts
        Route::get('/whatsapp-posts', [Admin\WhatsAppPostController::class, 'index'])->name('whatsapp-posts.index');
        Route::post('/whatsapp-posts/shuffle', [Admin\WhatsAppPostController::class, 'shuffle'])->name('whatsapp-posts.shuffle');
        Route::post('/whatsapp-posts/mark-posted', [Admin\WhatsAppPostController::class, 'markPosted'])->name('whatsapp-posts.mark-posted');
        Route::post('/whatsapp-posts/send-email', [Admin\WhatsAppPostController::class, 'sendEmail'])->name('whatsapp-posts.send-email');

        // Store System Notifications (Web & Mobile Alerts)
        Route::get('/notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/poll', [Admin\NotificationController::class, 'poll'])->name('notifications.poll');
        Route::post('/notifications/{id}/read', [Admin\NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [Admin\NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

        // OCR Paper Ledger Imports
        Route::get('/ocr-imports', [Admin\OcrImportController::class, 'index'])->name('ocr.index');
        Route::get('/ocr-imports/upload', [Admin\OcrImportController::class, 'create'])->name('ocr.create');
        Route::post('/ocr-imports', [Admin\OcrImportController::class, 'store'])->name('ocr.store');
        Route::get('/ocr-imports/{batch}', [Admin\OcrImportController::class, 'show'])->name('ocr.show');
        Route::get('/ocr-imports/{batch}/image', [Admin\OcrImportController::class, 'image'])->name('ocr.image');
        Route::get('/ocr-imports/{batch}/review', [Admin\OcrImportController::class, 'review'])->name('ocr.review');
        Route::post('/ocr-imports/{batch}/commit', [Admin\OcrImportController::class, 'commit'])->name('ocr.commit');

        // Protected Store Management: Products mutation, Stock adjustments, Staff & Payroll (Admin Only)
        Route::middleware(EnsureUserIsAdmin::class)->group(function () {
            // Product Modification
            Route::get('/products/create', [Admin\ProductController::class, 'create'])->name('products.create');
            Route::post('/products', [Admin\ProductController::class, 'store'])->name('products.store');
            Route::get('/products/{product}/edit', [Admin\ProductController::class, 'edit'])->name('products.edit');
            Route::put('/products/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
            Route::patch('/products/{product}', [Admin\ProductController::class, 'update']);
            Route::delete('/products/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');

            // Stock Adjustments
            Route::post('/stock/adjust', [Admin\StockController::class, 'adjust'])->name('stock.adjust');

            // Staff & Payroll Management
            Route::resource('staff', Admin\StaffController::class);
            Route::post('/impersonate-staff', [ImpersonationController::class, 'adminEnterStaff'])->name('impersonate-staff');
            Route::get('/payroll', [Admin\PayrollController::class, 'index'])->name('payroll.index');
            Route::post('/payroll/disburse', [Admin\PayrollController::class, 'disburse'])->name('payroll.disburse');
            Route::post('/payroll/retry/{salaryPayment}', [Admin\PayrollController::class, 'retry'])->name('payroll.retry');
            Route::post('/payroll/verify/{salaryPayment}', [Admin\PayrollController::class, 'verifyStatus'])->name('payroll.verify');

            // Storefront Template Customization (Hero & Featuring Images)
            Route::get('/storefront-customization', [Admin\StorefrontController::class, 'edit'])->name('storefront.edit');
            Route::put('/storefront-customization', [Admin\StorefrontController::class, 'update'])->name('storefront.update');
            Route::put('/storefront-customization/bank-account', [Admin\StorefrontController::class, 'updateBankAccount'])->name('storefront.bank-account');
        });
    });

// Impersonation Exit Route (Accessible to anyone currently masquerading)
Route::post('/impersonate/leave', [ImpersonationController::class, 'leave'])->middleware('auth')->name('impersonate.leave');

// Platform Super Admin Control Plane
Route::prefix('super-admin')
    ->name('super-admin.')
    ->middleware(['auth', 'super_admin'])
    ->group(function () {
        Route::get('/', [SuperAdmin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/tenants', [SuperAdmin\TenantController::class, 'index'])->name('tenants.index');
        Route::post('/tenants/quick-setup', [SuperAdmin\TenantController::class, 'quickSetup'])->name('tenants.quick-setup');
        Route::get('/tenants/create', [SuperAdmin\TenantController::class, 'create'])->name('tenants.create');
        Route::post('/tenants', [SuperAdmin\TenantController::class, 'store'])->name('tenants.store');
        Route::get('/tenants/{tenant}', [SuperAdmin\TenantController::class, 'show'])->name('tenants.show');
        Route::get('/tenants/{tenant}/edit', [SuperAdmin\TenantController::class, 'edit'])->name('tenants.edit');
        Route::put('/tenants/{tenant}', [SuperAdmin\TenantController::class, 'update'])->name('tenants.update');
        Route::delete('/tenants/{tenant}', [SuperAdmin\TenantController::class, 'destroy'])->name('tenants.destroy');
        Route::post('/tenants/{tenant}/toggle-status', [SuperAdmin\TenantController::class, 'toggleStatus'])->name('tenants.toggle-status');
        Route::post('/tenants/{tenant}/enter', [SuperAdmin\TenantController::class, 'enter'])->name('tenants.enter');
        Route::post('/tenants/{tenant}/impersonate-admin', [ImpersonationController::class, 'superAdminEnterAdmin'])->name('tenants.impersonate-admin');
        Route::post('/tenants/{tenant}/impersonate-staff', [ImpersonationController::class, 'superAdminEnterStaff'])->name('tenants.impersonate-staff');
        Route::post('/tenants/{tenant}/admins', [SuperAdmin\TenantController::class, 'storeAdmin'])->name('tenants.admins.store');
        Route::post('/tenants/{tenant}/admins/{user}/reset-password', [SuperAdmin\TenantController::class, 'resetAdminPassword'])->name('tenants.admins.reset-password');
        Route::delete('/tenants/{tenant}/admins/{user}', [SuperAdmin\TenantController::class, 'destroyAdmin'])->name('tenants.admins.destroy');

        // Platform Users Directory & Direct Masquerade
        Route::get('/users', [SuperAdmin\UserController::class, 'index'])->name('users.index');
        Route::put('/users/{user}', [SuperAdmin\UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [SuperAdmin\UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/users/{user}/impersonate', [SuperAdmin\UserController::class, 'impersonate'])->name('users.impersonate');
        Route::delete('/users/{user}', [SuperAdmin\UserController::class, 'destroy'])->name('users.destroy');

        // Paid Subscribers & Service Payments (Paystack & WhatsApp)
        Route::get('/payments', [SuperAdmin\SubscriptionPaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments', [SuperAdmin\SubscriptionPaymentController::class, 'store'])->name('payments.store');
        Route::delete('/payments/{payment}', [SuperAdmin\SubscriptionPaymentController::class, 'destroy'])->name('payments.destroy');

        // WhatsApp Outreach Leads CRM (Super Admin Only)
        Route::get('/leads', [SuperAdmin\LeadController::class, 'index'])->name('leads.index');
        Route::get('/leads/pipeline', [SuperAdmin\LeadController::class, 'pipeline'])->name('leads.pipeline');
        Route::post('/leads', [SuperAdmin\LeadController::class, 'store'])->name('leads.store');
        Route::get('/leads/{lead}', [SuperAdmin\LeadController::class, 'show'])->name('leads.show');
        Route::put('/leads/{lead}', [SuperAdmin\LeadController::class, 'update'])->name('leads.update');
        Route::patch('/leads/{lead}/stage', [SuperAdmin\LeadController::class, 'updateStage'])->name('leads.stage');
        Route::patch('/leads/{lead}/follow-up', [SuperAdmin\LeadController::class, 'setFollowUp'])->name('leads.follow-up');
        Route::post('/leads/{lead}/notes', [SuperAdmin\LeadController::class, 'storeNote'])->name('leads.notes.store');
        Route::post('/leads/{lead}/copy-template', [SuperAdmin\LeadController::class, 'logCopy'])->name('leads.copy-template');
        Route::delete('/leads/{lead}', [SuperAdmin\LeadController::class, 'destroy'])->name('leads.destroy');

        Route::get('/lead-templates', [SuperAdmin\LeadTemplateController::class, 'index'])->name('lead-templates.index');
        Route::post('/lead-templates', [SuperAdmin\LeadTemplateController::class, 'store'])->name('lead-templates.store');
        Route::post('/lead-templates/reorder', [SuperAdmin\LeadTemplateController::class, 'reorder'])->name('lead-templates.reorder');
        Route::put('/lead-templates/{leadTemplate}', [SuperAdmin\LeadTemplateController::class, 'update'])->name('lead-templates.update');
        Route::delete('/lead-templates/{leadTemplate}', [SuperAdmin\LeadTemplateController::class, 'destroy'])->name('lead-templates.destroy');

        // Standalone WhatsApp Scripts Library (Super Admin Only)
        Route::get('/scripts', [SuperAdmin\ScriptController::class, 'index'])->name('scripts.index');
        Route::post('/scripts', [SuperAdmin\ScriptController::class, 'store'])->name('scripts.store');
        Route::post('/scripts/reorder', [SuperAdmin\ScriptController::class, 'reorder'])->name('scripts.reorder');
        Route::post('/scripts/quick-save-lead', [SuperAdmin\ScriptController::class, 'quickSaveLead'])->name('scripts.quick-save-lead');
        Route::put('/scripts/{leadTemplate}', [SuperAdmin\ScriptController::class, 'update'])->name('scripts.update');
        Route::delete('/scripts/{leadTemplate}', [SuperAdmin\ScriptController::class, 'destroy'])->name('scripts.destroy');
        Route::post('/scripts/{leadTemplate}/duplicate', [SuperAdmin\ScriptController::class, 'duplicate'])->name('scripts.duplicate');
        Route::post('/scripts/{leadTemplate}/favorite', [SuperAdmin\ScriptController::class, 'toggleFavorite'])->name('scripts.favorite');
        Route::post('/scripts/{leadTemplate}/restore/{version}', [SuperAdmin\ScriptController::class, 'restoreVersion'])->name('scripts.restore');
        Route::post('/scripts/{leadTemplate}/track-usage', [SuperAdmin\ScriptController::class, 'trackUsage'])->name('scripts.track-usage');

        Route::get('/export-report', [SuperAdmin\DashboardController::class, 'exportAuditReport'])->name('export-report');
        Route::get('/visitors', [SuperAdmin\VisitorController::class, 'index'])->name('visitors.index');
        Route::post('/clear-cache', [SuperAdmin\DashboardController::class, 'clearCache'])->name('clear-cache');
    });

require __DIR__.'/auth.php';
