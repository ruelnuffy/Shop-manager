<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @php
            $currentTenant = app(\App\Services\CurrentTenant::class)->get();
            $brandName = $currentTenant ? $currentTenant->setting('branding.name', $currentTenant->name) : "Jessi's ClassiQ Store";
            $brandTagline = $currentTenant ? $currentTenant->setting('branding.tagline', 'Curated Boutique & Ready-to-Wear') : 'Curated Boutique & Ready-to-Wear';
            $primaryColor = $currentTenant ? $currentTenant->setting('branding.palette.primary', '#111827') : '#111827';
            $secondaryColor = $currentTenant ? $currentTenant->setting('branding.palette.secondary', '#1a1a1a') : '#1a1a1a';
            $accentColor = $currentTenant ? $currentTenant->setting('branding.palette.accent', '#f3f4f6') : '#f3f4f6';
            $logoUrl = $currentTenant ? $currentTenant->setting('branding.logo_url') : null;
            $resolvedLogo = $logoUrl ? ((str_starts_with($logoUrl, 'http://') || str_starts_with($logoUrl, 'https://')) ? $logoUrl : asset($logoUrl)) : asset('images/shopmanager-logo.png');
            $storeSeoDesc = $brandName.' — '.$brandTagline.'. Browse our curated catalog and order online.';
            $storeSeoUrl = $currentTenant ? route('store.share', $currentTenant->slug) : url()->current();

            $customHeroImage = $currentTenant ? $currentTenant->setting('storefront.hero_image') : null;
            $heroTitle = $currentTenant ? $currentTenant->setting('storefront.hero_title', $brandName) : $brandName;
            $heroSubtitle = $currentTenant ? $currentTenant->setting('storefront.hero_subtitle', $brandTagline) : $brandTagline;
            $heroBadge = $currentTenant ? $currentTenant->setting('storefront.hero_badge', 'New Season Collection') : 'New Season Collection';
            $storefrontFeaturing = $currentTenant ? $currentTenant->setting('storefront.featuring', []) : [];

            $whatsappNum = $currentTenant ? $currentTenant->whatsappNumber() : '';
            $whatsappMsg = $currentTenant ? $currentTenant->whatsappGreeting() : "Hello {$brandName}, I'd like to inquire about your collection";
            $whatsappUrl = $whatsappNum !== '' ? ('https://wa.me/' . $whatsappNum . '?text=' . rawurlencode($whatsappMsg)) : '';
            $conciergeChatLabel = $currentTenant ? $currentTenant->conciergeChatLabel() : 'WhatsApp';
            $isConciergeEnabled = $currentTenant ? $currentTenant->isConciergeChatEnabled() : true;
            $aboutText = $currentTenant ? $currentTenant->aboutText() : $brandTagline;

            $categories = \App\Models\Category::withCount('products')
                ->orderBy('sort_order')
                ->get()
                ->filter(fn ($cat) => $cat->products_count > 0)
                ->values();

            $products = \App\Models\Product::with(['category', 'variants'])
                ->where('status', 'active')
                ->latest()
                ->take(12)
                ->get();

            $location = \App\Models\ShopLocation::where('is_primary', true)->first();
            $cartCount = array_sum(array_column(session('cart', []), 'quantity'));
        @endphp
        <title>{{ $brandName }} &mdash; {{ $brandTagline }}</title>
        <meta name="description" content="{{ $storeSeoDesc }}">
        <meta name="robots" content="index, follow">
        <link rel="canonical" href="{{ $storeSeoUrl }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $brandName }}">
        <meta property="og:title" content="{{ $brandName }} — {{ $brandTagline }}">
        <meta property="og:description" content="{{ $storeSeoDesc }}">
        <meta property="og:url" content="{{ $storeSeoUrl }}">
        <meta property="og:image" content="{{ $resolvedLogo }}">
        <meta property="og:image:secure_url" content="{{ $resolvedLogo }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $brandName }} — {{ $brandTagline }}">
        <meta name="twitter:description" content="{{ $storeSeoDesc }}">
        <meta name="twitter:image" content="{{ $resolvedLogo }}">
        <link rel="icon" type="image/png" href="{{ $logoUrl ? $resolvedLogo : asset('images/shopmanager-icon.png').'?v=3' }}">
        @include('partials.pwa-head', ['pwaTheme' => $primaryColor, 'pwaTitle' => $brandName])

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root {
                --brand-primary: {{ $primaryColor }};
                --brand-secondary: {{ $secondaryColor }};
                --brand-accent: {{ $accentColor }};
            }
            .modern-accent-bg { background-color: var(--brand-primary); }
            .modern-accent-text { color: var(--brand-primary); }
        </style>
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900 min-h-screen flex flex-col pb-20 md:pb-0">
        <!-- Top Announcement Strip -->
        <div class="bg-slate-900 text-white text-[11px] font-medium py-2 px-4 text-center">
            <span>{{ $brandName }} &bull; Fast Nationwide Delivery &bull; Card, Bank Transfer &amp; WhatsApp Orders</span>
        </div>

        <!-- Sticky Modern Header -->
        <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="{{ $currentTenant ? route('store.share', $currentTenant->slug) : route('storefront') }}" class="flex items-center gap-2.5 shrink-0">
                    <x-application-logo />
                </a>

                <form action="{{ route('products.index') }}" method="GET" class="hidden sm:flex flex-1 max-w-md">
                    <div class="relative w-full">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search', request('q')) }}"
                            placeholder="Search products in {{ $brandName }}..."
                            class="w-full pl-9 pr-4 py-2 rounded-full bg-slate-100 border-transparent focus:bg-white focus:border-slate-300 focus:ring-0 text-xs"
                        >
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </form>

                <div class="flex items-center gap-2.5">
                    <a href="{{ route('products.index') }}" class="hidden md:inline-flex px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900">
                        Catalog
                    </a>
                    @if ($location)
                        <a href="{{ route('store.location') }}" class="hidden md:inline-flex px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900">
                            Location
                        </a>
                    @endif
                    <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-900 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span>Cart ({{ $cartCount }})</span>
                    </a>
                    @auth
                        @if (Auth::user()->isAdmin())
                            <a href="{{ route('admin.storefront.edit') }}" class="hidden sm:inline-flex px-3.5 py-2 rounded-full bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition">
                                Customize
                            </a>
                        @endif
                    @endauth
                </div>
            </div>
        </header>

        <main class="flex-1">
            <!-- Split Hero Showcase -->
            <section class="bg-white border-b border-slate-200/80">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-14">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                        <div class="lg:col-span-6 space-y-5 text-center lg:text-left">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                {{ $heroBadge }}
                            </span>

                            <h1 class="font-extrabold text-3xl sm:text-5xl lg:text-6xl tracking-tight text-slate-900 leading-[1.08]">
                                {{ $heroTitle }}
                            </h1>

                            <p class="text-sm sm:text-base text-slate-600 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                                {{ $heroSubtitle }}
                            </p>

                            <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3 pt-1">
                                <a href="#shop-grid" class="px-6 py-3 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-slate-900/15">
                                    Shop Now &rarr;
                                </a>
                                @if ($whatsappUrl !== '')
                                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="px-6 py-3 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold uppercase tracking-wider transition">
                                        Order on WhatsApp
                                    </a>
                                @endif
                            </div>

                            <div class="flex items-center justify-center lg:justify-start gap-6 pt-3 text-xs text-slate-500">
                                <div><strong class="text-slate-900">{{ \App\Models\Product::where('status', 'active')->count() }}</strong> Active Products</div>
                                <div><strong class="text-slate-900">{{ $categories->count() }}</strong> Collections</div>
                                <div><strong class="text-slate-900">100%</strong> Verified</div>
                            </div>
                        </div>

                        <div class="lg:col-span-6">
                            <div class="relative rounded-3xl overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-slate-950 aspect-[16/11] shadow-2xl border border-slate-200">
                                @if ($customHeroImage)
                                    <img
                                        src="{{ str_starts_with($customHeroImage, 'http') ? $customHeroImage : asset($customHeroImage) }}"
                                        alt="{{ $heroTitle }}"
                                        class="w-full h-full object-cover"
                                    >
                                @elseif ($products->first()?->featured_image_url)
                                    <img
                                        src="{{ $products->first()->featured_image_url }}"
                                        alt="{{ $brandName }}"
                                        class="w-full h-full object-cover"
                                    >
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center text-white p-8 text-center">
                                        <span class="text-4xl font-black tracking-tight">{{ strtoupper(substr($brandName, 0, 2)) }}</span>
                                        <span class="text-xs text-white/70 mt-2">{{ $brandName }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Trust Strip (SVG icons) -->
                    <div class="mt-8 grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            </span>
                            <div class="text-xs font-bold text-slate-900">Verified Store</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            </span>
                            <div class="text-xs font-bold text-slate-900">Fast Delivery</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                            </span>
                            <div class="text-xs font-bold text-slate-900">Secure Checkout</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                            </span>
                            <div class="text-xs font-bold text-slate-900">{{ $conciergeChatLabel }} Support</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Interactive Shoppable Product Grid -->
            <section
                id="shop-grid"
                x-data="{ activeCat: 'all' }"
                class="py-12 sm:py-16"
            >
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Shop Catalog</span>
                            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-0.5">Latest Drops</h2>
                        </div>

                        <!-- Category Quick-Filter Pills -->
                        <div class="flex items-center gap-2 overflow-x-auto pb-1">
                            <button
                                type="button"
                                @click="activeCat = 'all'"
                                :class="activeCat === 'all' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                                class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                            >
                                All
                            </button>
                            @foreach ($categories as $cat)
                                <button
                                    type="button"
                                    @click="activeCat = '{{ $cat->slug }}'"
                                    :class="activeCat === '{{ $cat->slug }}' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                                    class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                                >
                                    {{ $cat->name }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- 2-Column Mobile / 4-Column Desktop Grid -->
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5 sm:gap-5">
                        @foreach ($products as $prod)
                            @php
                                $productUrl = route('products.show', $prod->slug);
                                $productPriceLabel = '₦'.number_format($prod->base_price, 0);
                                $productImageUrl = $prod->featured_image_url ?? '';
                                $whatsappShareText = $prod->name.' — '.$productPriceLabel."\nCheck website for more details:\n".$productUrl;
                                $catSlug = $prod->category?->slug ?? 'all';
                                $stockQty = $prod->totalStock();
                            @endphp
                            <div
                                x-show="activeCat === 'all' || activeCat === '{{ $catSlug }}'"
                                class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs hover:shadow-lg transition flex flex-col"
                            >
                                <a href="{{ $productUrl }}" class="relative aspect-[4/5] bg-slate-100 block overflow-hidden group">
                                    @if ($prod->featured_image_url)
                                        <img src="{{ $prod->featured_image_url }}" alt="{{ $prod->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                    @endif

                                    <div class="absolute top-2.5 right-2.5">
                                        @if ($prod->inStock())
                                            @if ($stockQty <= 5)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white">Only {{ $stockQty }} left!</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-900 text-white">In Stock</span>
                                            @endif
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white">Sold Out</span>
                                        @endif
                                    </div>

                                    @if (($prod->link_clicks ?? 0) > 0)
                                        <span class="absolute bottom-2.5 left-2.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-black/75 text-white">Popular</span>
                                    @endif
                                </a>

                                <div class="p-3 sm:p-4 flex flex-col flex-1 justify-between space-y-2.5">
                                    <div>
                                        <a href="{{ $productUrl }}" class="font-bold text-xs sm:text-sm text-slate-900 line-clamp-2 hover:underline">
                                            {{ $prod->name }}
                                        </a>
                                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $productPriceLabel }}</div>
                                    </div>

                                    <div class="flex flex-col sm:flex-row gap-1.5">
                                        <a href="{{ $productUrl }}" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold text-center transition">
                                            Order
                                        </a>
                                        <a
                                            href="https://wa.me/?text={{ rawurlencode($whatsappShareText) }}"
                                            target="_blank"
                                            rel="noopener"
                                            onclick="if (window.shareProductToWhatsApp) { event.preventDefault(); window.shareProductToWhatsApp({{ \Illuminate\Support\Js::from($prod->name) }}, {{ \Illuminate\Support\Js::from($productPriceLabel) }}, {{ \Illuminate\Support\Js::from($productUrl) }}, {{ \Illuminate\Support\Js::from($productImageUrl) }}); }"
                                            class="py-2 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold text-center transition"
                                        >
                                            Post to WhatsApp
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="text-center pt-4">
                        <a href="{{ route('products.index') }}" class="inline-flex items-center px-6 py-3 rounded-full bg-white border border-slate-200 hover:bg-slate-100 text-xs font-bold text-slate-900 transition">
                            View Full Catalog &rarr;
                        </a>
                    </div>
                </div>
            </section>

            <!-- VIP WhatsApp Lead Capture -->
            @if ($whatsappNum !== '')
                <section class="pb-14 px-4 sm:px-6 lg:px-8">
                    <div
                        x-data="{ vipName: '', vipPhone: '' }"
                        class="max-w-3xl mx-auto rounded-3xl bg-slate-900 text-white p-6 sm:p-8 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6"
                    >
                        <div class="space-y-1.5 md:max-w-xs">
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-300">
                                VIP Drop Alerts
                            </span>
                            <h3 class="font-extrabold text-lg sm:text-xl">Get New Drops &amp; Restocks First</h3>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Join {{ $brandName }}&apos;s VIP WhatsApp list for early access before pieces sell out.
                            </p>
                        </div>

                        <form
                            @submit.prevent="
                                const msg = `Hi {{ addslashes($brandName) }}, please add me to your VIP Drop & Restock Alerts! Name: ${vipName || 'Customer'}, WhatsApp: ${vipPhone || 'N/A'}`;
                                window.open('https://wa.me/{{ $whatsappNum }}?text=' + encodeURIComponent(msg), '_blank', 'noopener,noreferrer');
                            "
                            class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-2.5"
                        >
                            <input type="text" x-model="vipName" required placeholder="Your name" class="rounded-full bg-white/10 border-white/15 text-xs text-white placeholder-slate-400 py-2.5 px-4 focus:border-white focus:ring-0">
                            <input type="tel" x-model="vipPhone" required placeholder="WhatsApp number" class="rounded-full bg-white/10 border-white/15 text-xs text-white placeholder-slate-400 py-2.5 px-4 focus:border-white focus:ring-0">
                            <button type="submit" class="sm:col-span-2 py-2.5 px-5 rounded-full bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-extrabold uppercase tracking-wider transition cursor-pointer">
                                Join VIP WhatsApp Alerts &rarr;
                            </button>
                        </form>
                    </div>
                </section>
            @endif
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 py-8 px-4 sm:px-6 lg:px-8 text-xs text-slate-500">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3">
                <div>
                    <strong class="text-slate-900">{{ $brandName }}</strong> &mdash; {{ Str::limit($aboutText, 90) }}
                </div>
                <div>
                    Powered by <a href="{{ route('home') }}" class="font-bold text-slate-900 hover:underline">ShopManager</a>
                </div>
            </div>
        </footer>

        <!-- Mobile Bottom Nav -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-slate-200 z-40 px-3 py-2 flex items-center justify-around text-[10px] font-bold text-slate-600">
            <a href="{{ $currentTenant ? route('store.share', $currentTenant->slug) : route('storefront') }}" class="flex flex-col items-center gap-0.5 text-slate-900">
                <span>Home</span>
            </a>
            <a href="{{ route('products.index') }}" class="flex flex-col items-center gap-0.5">
                <span>Catalog</span>
            </a>
            <a href="{{ route('cart.index') }}" class="flex flex-col items-center gap-0.5">
                <span>Cart ({{ $cartCount }})</span>
            </a>
            @if ($whatsappUrl !== '')
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center gap-0.5 text-emerald-700">
                    <span>WhatsApp</span>
                </a>
            @endif
        </nav>

        @include('partials.whatsapp-share-script')
        @include('partials.pwa-scripts')
    </body>
</html>
