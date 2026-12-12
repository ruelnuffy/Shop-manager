<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @php
            $currentTenant = app(\App\Services\CurrentTenant::class)->get();
            $brandName = $currentTenant ? $currentTenant->setting('branding.name', $currentTenant->name) : "Jessi's ClassiQ Store";
            $brandTagline = $currentTenant ? $currentTenant->setting('branding.tagline', 'Curated Boutique & Ready-to-Wear') : 'Curated Boutique & Ready-to-Wear';
            $primaryColor = $currentTenant ? $currentTenant->setting('branding.palette.primary', '#c5a880') : '#c5a880';
            $secondaryColor = $currentTenant ? $currentTenant->setting('branding.palette.secondary', '#1a1a1a') : '#1a1a1a';
            $accentColor = $currentTenant ? $currentTenant->setting('branding.palette.accent', '#e8d8c8') : '#e8d8c8';
            $logoUrl = $currentTenant ? $currentTenant->setting('branding.logo_url') : null;
            $resolvedLogo = $logoUrl ? ((str_starts_with($logoUrl, 'http://') || str_starts_with($logoUrl, 'https://')) ? $logoUrl : asset($logoUrl)) : asset('images/shopmanager-logo.png');
            $storeSeoDesc = $brandName.' — '.$brandTagline.'. Browse our curated catalog and order online.';
            $storeSeoUrl = $currentTenant ? route('store.share', $currentTenant->slug) : url()->current();

            $customHeroImage = $currentTenant ? $currentTenant->setting('storefront.hero_image') : null;
            $heroTitle = $currentTenant ? $currentTenant->setting('storefront.hero_title', $brandName) : $brandName;
            $heroSubtitle = $currentTenant ? $currentTenant->setting('storefront.hero_subtitle', $brandTagline) : $brandTagline;
            $heroBadge = $currentTenant ? $currentTenant->setting('storefront.hero_badge', 'Physical Boutique Experience') : 'Physical Boutique Experience';
            $storefrontFeaturing = $currentTenant ? $currentTenant->setting('storefront.featuring', []) : [];

            // Dynamic Customer Care, Chats & Editorial Badges
            $whatsappNum = $currentTenant ? $currentTenant->whatsappNumber() : '';
            $whatsappMsg = $currentTenant ? $currentTenant->whatsappGreeting() : "Hello {$brandName}, I'd like to inquire about your collection";
            $whatsappUrl = $whatsappNum !== '' ? ('https://wa.me/' . $whatsappNum . '?text=' . rawurlencode($whatsappMsg)) : '';
            $customerCarePhone = $currentTenant ? $currentTenant->customerCarePhone() : '+234 906 949 8376';
            $customerCareEmail = $currentTenant ? $currentTenant->customerCareEmail() : 'support@shopmanager.test';
            $conciergeChatLabel = $currentTenant ? $currentTenant->conciergeChatLabel() : 'WhatsApp';
            $isConciergeEnabled = $currentTenant ? $currentTenant->isConciergeChatEnabled() : true;
            $storefrontAddress = $currentTenant ? $currentTenant->storefrontAddress() : 'Across Chrisbest Plaza, West of Mines, Jos, Plateau State, Nigeria';
            $storefrontOpeningHours = $currentTenant ? $currentTenant->storefrontOpeningHours() : 'Open Mon – Sat';
            $seasonBadge = $currentTenant ? $currentTenant->seasonBadge() : 'SS / 2026 Collection';
            $locationBadge = $currentTenant ? $currentTenant->locationBadge() : 'Flagship Atelier • West of Mines, Jos';
            $leadName = $currentTenant ? $currentTenant->leadName() : 'Jessi O.';
            $leadRole = $currentTenant ? $currentTenant->leadRole() : 'Lead';
            $leadStatus = $currentTenant ? $currentTenant->leadStatus() : 'Jos Atelier Open';
            $aboutText = $currentTenant ? $currentTenant->aboutText() : 'High-fashion atelier and boutique brand based across Chrisbest Plaza in West of Mines, Jos, Plateau State. Specializing in silk dresses, artisan leather handbags, and handcrafted footwear.';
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

        <!-- Google Fonts: Plus Jakarta Sans & Poppins (Sans-serif) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Favicon -->
        <link rel="icon" type="image/png" href="{{ $resolvedLogo }}">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root {
                --brand-primary: {{ $primaryColor }};
                --brand-secondary: {{ $secondaryColor }};
                --brand-accent: {{ $accentColor }};
            }
            .text-brand-pink, a:hover.hover\:text-brand-pink, .hover\:text-brand-pink:hover {
                color: var(--brand-primary) !important;
            }
            .bg-brand-pink, a:hover.hover\:bg-brand-pink, button:hover.hover\:bg-brand-pink, .hover\:bg-brand-pink:hover {
                background-color: var(--brand-primary) !important;
            }
            .border-brand-pink, .hover\:border-brand-pink\/50:hover {
                border-color: var(--brand-primary) !important;
            }
        </style>
    </head>
    <body class="font-sans antialiased bg-[#fbfbfb] text-brand-charcoal selection:bg-brand-pink-100 selection:text-brand-pink-900 min-h-screen flex flex-col relative pb-20">

        <!-- Awwwards-Style Minimalist Top Header -->
        <header class="w-full bg-white/95 backdrop-blur-md border-b border-black/[0.06] sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16 sm:h-20 gap-4">
                    <!-- Left: Logo & Micro Links -->
                    <div class="flex items-center gap-6 sm:gap-8">
                        <a href="{{ $currentTenant ? route('store.share', $currentTenant->slug) : route('storefront') }}" class="group">
                            <x-application-logo />
                        </a>

                        <nav class="hidden md:flex items-center space-x-6 text-xs font-semibold tracking-wider uppercase text-brand-charcoal/70">
                            <a href="{{ route('products.index') }}" class="hover:text-black transition duration-150">
                                Catalog
                            </a>
                            <a href="#categories" class="hover:text-black transition duration-150 flex items-center gap-1">
                                Collections <span class="text-[9px]">▾</span>
                            </a>
                            <a href="{{ route('store.location') }}" class="hover:text-black transition duration-150">
                                Store Location
                            </a>
                        </nav>
                    </div>

                    <!-- Center: Awwwards-Style Sleek Search Pill -->
                    <div class="hidden sm:flex flex-1 max-w-md mx-4">
                        <form action="{{ route('products.index') }}" method="GET" class="relative w-full">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-brand-charcoal/40">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input type="text" name="search" value="{{ request('search', request('q')) }}" placeholder="Search products..." class="w-full pl-9 pr-4 py-2 bg-[#f0f0f0] hover:bg-[#eaeaea] focus:bg-white border-transparent focus:border-black/15 focus:ring-0 rounded-full text-xs font-medium placeholder-brand-charcoal/45 text-brand-charcoal transition duration-150">
                        </form>
                    </div>

                    <!-- Right: Auth & Cart Actions -->
                    <div class="flex items-center space-x-3">
                        <!-- Shopping Cart Button -->
                        @php
                            $cartCount = array_sum(array_column(session('cart', []), 'quantity'));
                        @endphp
                        <a href="{{ route('cart.index') }}" class="relative p-2 rounded-full hover:bg-black/5 text-brand-charcoal transition duration-150" title="Shopping Bag">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                            @if ($cartCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 w-4 h-4 rounded-full bg-brand-pink text-white text-[10px] font-bold flex items-center justify-center">
                                    {{ $cartCount }}
                                </span>
                            @endif
                        </a>

                        <a href="{{ route('products.index') }}" class="inline-flex items-center px-4 py-2 rounded-full bg-black text-white hover:bg-brand-pink hover:text-white text-xs font-bold tracking-wider uppercase transition duration-150 shadow-sm">
                            Shop Now
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-grow">
            <!-- HERO SECTION: Statement Typography (Inspired by "NOHO") -->
            <section class="pt-8 sm:pt-16 pb-12 sm:pb-24 border-b border-black/[0.06] bg-white">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                    <!-- Editorial Pill Badges -->
                    <div class="flex items-center justify-center flex-wrap gap-2 mb-4 sm:mb-6">
                        @if ($seasonBadge)
                            <span class="px-3 py-1 rounded-full text-[10px] sm:text-[11px] font-bold tracking-wider uppercase bg-brand-pink-50 text-brand-pink-800 border border-brand-pink-200">
                                {{ $seasonBadge }}
                            </span>
                        @endif
                        @if ($locationBadge)
                            <span class="px-3 py-1 rounded-full text-[10px] sm:text-[11px] font-bold tracking-wider uppercase bg-[#f4f4f4] text-brand-charcoal/80 border border-black/5">
                                {{ $locationBadge }}
                            </span>
                        @endif
                    </div>

                    <!-- Statement Oversized Title -->
                    <h1 class="font-display font-extrabold text-4xl sm:text-6xl md:text-8xl lg:text-[104px] tracking-tight text-brand-charcoal leading-[1.05] sm:leading-[0.9] select-none hover:tracking-tighter transition-all duration-700">
                        <span class="block text-xs sm:text-xl md:text-2xl font-bold uppercase tracking-[0.25em] text-brand-charcoal/40 mb-1 sm:mb-3">{{ $brandTagline }}</span>
                        {{ $brandName }}
                    </h1>

                    <!-- Above-the-fold Conversion CTAs -->
                    <div class="mt-6 sm:mt-8 flex flex-wrap items-center justify-center gap-3">
                        <a
                            href="{{ route('products.index') }}"
                            class="px-6 py-3 rounded-full bg-black hover:bg-brand-pink text-white text-xs font-bold uppercase tracking-wider transition duration-150 shadow-lg shadow-black/15"
                        >
                            Shop New Drops &rarr;
                        </a>
                        @if ($whatsappUrl !== '')
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="px-6 py-3 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold uppercase tracking-wider transition duration-150"
                            >
                                Order on WhatsApp
                            </a>
                        @endif
                    </div>

                    <!-- Hero Visual Showcase (Editable from Store Admin -> Storefront) -->
                    <div class="mt-8 sm:mt-14 max-w-5xl mx-auto">
                        <div class="relative rounded-2xl sm:rounded-3xl overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-black border border-black/[0.08] shadow-2xl shadow-black/10 aspect-[16/10] sm:aspect-[21/9] group">
                            @if ($customHeroImage)
                                <img
                                    src="{{ str_starts_with($customHeroImage, 'http') ? $customHeroImage : asset($customHeroImage) }}"
                                    alt="{{ $heroTitle }}"
                                    class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-700"
                                />
                            @else
                                <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.14),transparent_55%)]"></div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent pointer-events-none"></div>

                            <div class="absolute top-3 sm:top-4 left-3 sm:left-4 z-20">
                                <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full text-[9px] sm:text-[10px] font-bold uppercase tracking-wider bg-black/75 backdrop-blur-md text-white border border-white/15 shadow-sm">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                    {{ $heroBadge }}
                                </span>
                            </div>

                            <div class="absolute bottom-3 sm:bottom-6 left-3 sm:left-6 right-3 sm:right-6 text-white text-left z-20 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                                <div>
                                    <span class="text-[9px] sm:text-[10px] tracking-[0.2em] uppercase font-bold text-brand-pink-200 block mb-0.5 sm:mb-1">
                                        {{ $heroSubtitle }}
                                    </span>
                                    <h3 class="font-display font-extrabold text-base sm:text-2xl md:text-3xl uppercase tracking-tight text-white drop-shadow-md">
                                        {{ $heroTitle }}
                                    </h3>
                                </div>
                                <a
                                    href="{{ route('products.index') }}"
                                    class="inline-flex items-center justify-center gap-1.5 px-4 sm:px-5 py-2 sm:py-2.5 rounded-full bg-white text-black hover:bg-brand-pink hover:text-white text-xs font-bold uppercase tracking-wider transition duration-150 shadow-md shrink-0 w-fit"
                                >
                                    <span>Shop Collection</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Trust & Traction Strip -->
                    <div class="mt-8 sm:mt-10 max-w-5xl mx-auto grid grid-cols-2 lg:grid-cols-4 gap-3 text-left">
                        <div class="p-3.5 rounded-2xl bg-[#fafafa] border border-black/[0.06] flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-brand-charcoal truncate">Verified Store</div>
                                <div class="text-[11px] text-brand-charcoal/55 truncate">100% Authentic Pieces</div>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#fafafa] border border-black/[0.06] flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-brand-charcoal truncate">Fast Delivery</div>
                                <div class="text-[11px] text-brand-charcoal/55 truncate">Nationwide Dispatch</div>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#fafafa] border border-black/[0.06] flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-brand-charcoal truncate">Secure Checkout</div>
                                <div class="text-[11px] text-brand-charcoal/55 truncate">Card &amp; Bank Transfer</div>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#fafafa] border border-black/[0.06] flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-brand-charcoal truncate">Instant Support</div>
                                <div class="text-[11px] text-brand-charcoal/55 truncate">Direct {{ $conciergeChatLabel }} Help</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- CURATED FEATURING HIGHLIGHTS (Configurable by Store Admin) -->
            @php
                $hasCustomFeaturing = !empty(array_filter(array_column($storefrontFeaturing, 'image')));
                if (!$hasCustomFeaturing && empty($storefrontFeaturing)) {
                    $storefrontFeaturing = [
                        [
                            'image' => null,
                            'title' => 'New Arrivals',
                            'subtitle' => 'Explore the latest additions to our store catalog',
                            'badge' => 'Featured 01',
                            'link' => route('products.index'),
                        ],
                        [
                            'image' => null,
                            'title' => 'Signature Picks',
                            'subtitle' => 'Customer favorites curated for everyday style',
                            'badge' => 'Featured 02',
                            'link' => route('products.index'),
                        ],
                        [
                            'image' => null,
                            'title' => 'Best Sellers',
                            'subtitle' => 'Top-requested pieces ready for immediate order',
                            'badge' => 'Featured 03',
                            'link' => route('products.index'),
                        ],
                    ];
                }
            @endphp
            <section class="py-12 sm:py-16 bg-white border-b border-black/[0.06]">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center justify-between gap-3 mb-8 border-b border-black/[0.06] pb-4">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-[0.2em] text-brand-charcoal/50">Storefront Highlights</span>
                            <h2 class="font-display font-extrabold text-2xl sm:text-4xl uppercase tracking-tight text-brand-charcoal mt-1">
                                Featured Collections
                            </h2>
                        </div>
                        <div class="flex items-center gap-3">
                            @auth
                                @if (Auth::user()->isAdmin() && (! $currentTenant || (int) Auth::user()->tenant_id === (int) $currentTenant->id))
                                    <a href="{{ route('admin.storefront.edit', ['tab' => 'featured']) }}" class="px-3.5 py-1.5 rounded-full bg-slate-900 text-white hover:bg-brand-pink text-[11px] font-bold uppercase tracking-wider transition">
                                        Edit Pictures
                                    </a>
                                @endif
                            @endauth
                            <a href="{{ route('products.index') }}" class="text-xs font-bold uppercase tracking-wider text-brand-charcoal hover:text-brand-pink transition">
                                View All &rarr;
                            </a>
                        </div>
                    </div>

                    @php
                        $fallbackFeatureImages = \App\Models\Product::where('status', 'active')
                            ->whereNotNull('featured_image')
                            ->latest()
                            ->take(3)
                            ->pluck('featured_image')
                            ->values();
                    @endphp
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
                        @foreach ($storefrontFeaturing as $idx => $feat)
                            @php
                                $featImage = ! empty($feat['image']) ? $feat['image'] : ($fallbackFeatureImages[$idx] ?? null);
                            @endphp
                            @if (!empty($featImage) || !empty($feat['title']))
                                <a href="{{ $feat['link'] ?? route('products.index') }}" class="group relative rounded-2xl overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-black border border-black/10 shadow-lg hover:shadow-2xl transition duration-500 aspect-[4/3] flex flex-col justify-end p-5 sm:p-6">
                                    @if (!empty($featImage))
                                        <img
                                            src="{{ str_starts_with($featImage, 'http') ? $featImage : asset($featImage) }}"
                                            alt="{{ $feat['title'] ?? 'Feature' }}"
                                            onerror="this.style.display='none'"
                                            class="absolute inset-0 w-full h-full object-cover object-center group-hover:scale-105 transition duration-700 opacity-80 group-hover:opacity-95"
                                        />
                                    @else
                                        <div class="absolute top-5 right-5 w-12 h-12 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center font-display font-extrabold text-lg text-white/70">
                                            {{ strtoupper(substr($feat['title'] ?? $brandName, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-transparent"></div>
                                    <div class="relative z-10 text-white space-y-1">
                                        @if (!empty($feat['badge']))
                                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/20 backdrop-blur-md text-white border border-white/20 mb-1">
                                                {{ $feat['badge'] }}
                                            </span>
                                        @endif
                                        <h3 class="font-display font-extrabold text-xl sm:text-2xl uppercase tracking-tight text-white group-hover:text-brand-pink transition">
                                            {{ $feat['title'] }}
                                        </h3>
                                        @if (!empty($feat['subtitle']))
                                            <p class="text-xs text-white/70 line-clamp-2">
                                                {{ $feat['subtitle'] }}
                                            </p>
                                        @endif
                                    </div>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- BOUTIQUE VIDEO REELS (WATCH & SHOP) -->
            @php
                $videoProducts = \App\Models\Product::with(['category', 'variants'])
                    ->whereNotNull('video_url')
                    ->where('status', 'active')
                    ->take(8)
                    ->get();
            @endphp
            @if ($videoProducts->count() > 0)
                <section class="py-16 bg-[#111215] text-white border-b border-white/10 overflow-hidden">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-8">
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-brand-pink animate-ping"></span>
                                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-brand-pink-400">ClassiQ In Motion</span>
                                </div>
                                <h2 class="font-display font-extrabold text-2xl sm:text-4xl lg:text-5xl uppercase tracking-tight">
                                    BOUTIQUE REELS &amp; REAL DROPS
                                </h2>
                            </div>
                            <p class="text-xs text-white/60 max-w-sm mt-2 sm:mt-0 font-medium">
                                Watch product highlights and real clips from {{ $brandName }}.
                            </p>
                        </div>

                        <!-- Horizontal Reels Grid -->
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                            @foreach ($videoProducts as $vp)
                                <div class="group relative rounded-2xl overflow-hidden bg-[#1d1f24] border border-white/10 hover:border-brand-pink/50 transition-all duration-300 flex flex-col justify-between aspect-[9/16]">
                                    <!-- Video Element with Hover Play -->
                                    <video
                                        src="{{ asset($vp->video_url) }}"
                                        poster="{{ asset($vp->featured_image) }}"
                                        class="w-full h-full object-cover object-center group-hover:scale-105 transition duration-700"
                                        autoplay
                                        muted
                                        loop
                                        playsinline
                                    ></video>

                                    <!-- Dark Gradient Overlay -->
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-black/30 pointer-events-none"></div>

                                    <!-- Top Pill -->
                                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between z-10">
                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase tracking-wider bg-black/60 backdrop-blur-md text-white border border-white/15">
                                            {{ $vp->category->name ?? 'Drop' }}
                                        </span>
                                        <span class="w-6 h-6 rounded-full bg-brand-pink/80 text-white flex items-center justify-center text-[10px] font-bold shadow-md">
                                            ▶
                                        </span>
                                    </div>

                                    <!-- Bottom Details & Quick Shop Button -->
                                    <div class="absolute bottom-0 inset-x-0 p-3 sm:p-4 z-10 flex flex-col justify-end space-y-2">
                                        <div>
                                            <h3 class="font-display font-bold text-xs sm:text-sm text-white line-clamp-2 leading-snug">
                                                {{ $vp->name }}
                                            </h3>
                                            <p class="text-xs font-extrabold text-brand-pink-400 mt-1">
                                                ₦{{ number_format($vp->base_price, 0) }}
                                            </p>
                                        </div>

                                        <a
                                            href="{{ route('products.show', $vp->slug) }}"
                                            class="w-full py-2 px-3 rounded-xl bg-white text-black hover:bg-brand-pink hover:text-white text-[11px] font-bold uppercase tracking-wider text-center transition duration-150 shadow-md block"
                                        >
                                            View Piece &rarr;
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <!-- SECTION 2: "NOMINEES" STYLE ARRIVALS GRID -->
            <section id="arrivals" class="py-20 sm:py-28 bg-[#fafafa]">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <!-- Header -->
                    <div class="text-center max-w-2xl mx-auto mb-14">
                        <h2 class="font-display font-extrabold text-4xl sm:text-6xl md:text-7xl tracking-tightest uppercase text-brand-charcoal">
                            NEW DROPS
                        </h2>
                    </div>

                    @php
                        $products = \App\Models\Product::with(['category', 'variants'])->where('status', 'active')->latest()->take(6)->get();
                    @endphp

                    <!-- Products Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 sm:gap-10">
                        @foreach ($products as $index => $prod)
                            <div class="group bg-white rounded-2xl overflow-hidden border border-black/[0.06] hover:border-black/20 hover:shadow-xl hover:shadow-black/5 transition-all duration-300 flex flex-col">
                                <!-- Image Frame with Video Indicator -->
                                <a href="{{ route('products.show', $prod->slug) }}" class="aspect-[4/5] relative overflow-hidden bg-[#f2f2f2] block">
                                    <img src="{{ asset($prod->featured_image) }}" alt="{{ $prod->name }}" class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500">

                                    <div class="absolute top-3 left-3 flex gap-2">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/95 text-brand-charcoal border border-black/5 shadow-sm">
                                            0{{ $index + 1 }} &bull; {{ $prod->category->name ?? 'ClassiQ' }}
                                        </span>
                                    </div>

                                    <div class="absolute top-3 right-3 flex items-center gap-1.5">
                                        @if ($prod->video_url)
                                            <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-black/80 backdrop-blur-md text-brand-pink border border-white/20 shadow-sm flex items-center gap-1">
                                                <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                                Video
                                            </span>
                                        @endif
                                        @if ($prod->inStock())
                                            @php $stockQty = $prod->totalStock(); @endphp
                                            @if ($stockQty <= 5)
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-500 text-white shadow-sm">
                                                    Only {{ $stockQty }} left!
                                                </span>
                                            @else
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-black text-white shadow-sm">
                                                    In Stock
                                                </span>
                                            @endif
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-brand-pink text-white shadow-sm">
                                                Sold Out
                                            </span>
                                        @endif
                                    </div>

                                    @if (($prod->link_clicks ?? 0) > 0)
                                        <div class="absolute bottom-3 left-3">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-black/75 backdrop-blur-md text-white border border-white/15">
                                                Popular
                                            </span>
                                        </div>
                                    @endif
                                </a>

                                <!-- Product Metadata -->
                                <div class="p-6 flex flex-col flex-grow">
                                    <div class="flex items-start justify-between gap-2 mb-3">
                                        <a href="{{ route('products.show', $prod->slug) }}">
                                            <h3 class="font-display font-bold text-lg text-brand-charcoal group-hover:underline underline-offset-4 transition duration-150 leading-snug">
                                                {{ $prod->name }}
                                            </h3>
                                        </a>
                                        <span class="font-bold text-base text-brand-charcoal shrink-0">
                                            ₦{{ number_format($prod->base_price, 0) }}
                                        </span>
                                    </div>

                                    <p class="text-xs text-brand-charcoal/60 line-clamp-2 leading-relaxed mb-5 flex-grow">
                                        {{ $prod->description }}
                                    </p>

                                    @php
                                        $productUrl = route('products.show', $prod->slug);
                                        $productPriceLabel = '₦'.number_format($prod->base_price, 0);
                                        $productImageUrl = $prod->featured_image
                                            ? (str_starts_with($prod->featured_image, 'http') ? $prod->featured_image : asset($prod->featured_image))
                                            : '';
                                        $whatsappShareText = $prod->name.' — '.$productPriceLabel."\nCheck website for more details:\n".$productUrl;
                                    @endphp
                                    <div class="pt-4 border-t border-black/[0.06] space-y-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <button
                                                type="button"
                                                onclick="event.preventDefault(); navigator.clipboard?.writeText('{{ $productUrl }}'); this.textContent = 'Copied!'; setTimeout(() => this.textContent = 'Copy Link', 1500);"
                                                class="px-3 py-1.5 rounded-full border border-black/15 hover:border-black text-brand-charcoal text-[11px] font-bold transition cursor-pointer"
                                            >
                                                Copy Link
                                            </button>
                                            <a
                                                href="https://wa.me/?text={{ rawurlencode($whatsappShareText) }}"
                                                target="_blank"
                                                rel="noopener"
                                                onclick="if (window.shareProductToWhatsApp) { event.preventDefault(); window.shareProductToWhatsApp({{ \Illuminate\Support\Js::from($prod->name) }}, {{ \Illuminate\Support\Js::from($productPriceLabel) }}, {{ \Illuminate\Support\Js::from($productUrl) }}, {{ \Illuminate\Support\Js::from($productImageUrl) }}); }"
                                                class="px-3 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold transition inline-flex items-center gap-1"
                                            >
                                                <span>Post to WhatsApp</span>
                                            </a>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ $productUrl }}" class="flex-1 px-4 py-2.5 rounded-full bg-black hover:bg-brand-pink text-white text-xs font-bold uppercase tracking-wider transition duration-150 flex items-center justify-center">
                                                Select &amp; Order
                                            </a>
                                            @if ($whatsappNum !== '')
                                                <a
                                                    href="https://wa.me/{{ $whatsappNum }}?text={{ rawurlencode("Hello {$brandName}, I want to order {$prod->name} ({$productPriceLabel}): {$productUrl}") }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="px-3.5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shrink-0"
                                                    title="Order via WhatsApp"
                                                >
                                                    WhatsApp
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Call To Action Under Nominees -->
                    <div class="text-center mt-14">
                        <p class="text-xs font-medium text-brand-charcoal/60">
                            Check out all released creations &rarr; <a href="{{ route('products.index') }}" class="font-bold text-brand-charcoal underline underline-offset-4 hover:text-brand-pink transition duration-150">View Full Catalog ({{ \App\Models\Product::count() }} Pieces)</a>
                        </p>
                    </div>

                    <!-- VIP WhatsApp Lead Capture -->
                    @if ($whatsappNum !== '')
                        <div
                            x-data="{ vipName: '', vipPhone: '' }"
                            class="mt-14 max-w-3xl mx-auto rounded-3xl bg-white border border-black/[0.08] shadow-lg p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6"
                        >
                            <div class="space-y-1.5 md:max-w-xs">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    VIP Drop Alerts
                                </span>
                                <h3 class="font-display font-extrabold text-lg sm:text-xl text-brand-charcoal">
                                    Get New Drops &amp; Restocks First
                                </h3>
                                <p class="text-xs text-brand-charcoal/60 leading-relaxed">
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
                                <input
                                    type="text"
                                    x-model="vipName"
                                    required
                                    placeholder="Your name"
                                    class="rounded-full border-black/15 text-xs py-2.5 px-4 focus:border-black focus:ring-0"
                                >
                                <input
                                    type="tel"
                                    x-model="vipPhone"
                                    required
                                    placeholder="WhatsApp number"
                                    class="rounded-full border-black/15 text-xs py-2.5 px-4 focus:border-black focus:ring-0"
                                >
                                <button
                                    type="submit"
                                    class="sm:col-span-2 py-2.5 px-5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider transition cursor-pointer"
                                >
                                    Join VIP WhatsApp Alerts &rarr;
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </section>

            <!-- SECTION 3: CATEGORY EDITORIAL TILES -->
            @php
                $categories = \App\Models\Category::withCount('products')
                    ->orderBy('sort_order')
                    ->get()
                    ->filter(fn ($cat) => $cat->products_count > 0)
                    ->values();
            @endphp
            @if ($categories->count() > 0)
            <section id="categories" class="py-20 sm:py-28 bg-white border-t border-black/[0.06]">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-12 border-b border-black/[0.08] pb-6">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-[0.2em] text-brand-charcoal/50">Departments</span>
                            <h2 class="font-display font-extrabold text-3xl sm:text-5xl uppercase tracking-tightest text-brand-charcoal mt-1">
                                THE COLLECTIONS
                            </h2>
                        </div>
                        <div class="mt-3 sm:mt-0 text-xs font-semibold text-brand-charcoal/60 uppercase tracking-wider">
                            {{ $categories->count() }} {{ Str::plural('Department', $categories->count()) }} &bull; 100% Curated
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-6">
                        @foreach ($categories as $index => $cat)
                            <a href="{{ route('products.index', ['category' => $cat->slug]) }}" class="group relative rounded-2xl overflow-hidden bg-[#f4f4f4] border border-black/[0.06] p-5 hover:shadow-xl transition-all duration-300 flex flex-col justify-between min-h-[340px]">
                                <div class="flex items-center justify-between mb-3 z-10">
                                    <span class="font-display font-extrabold text-xl text-brand-charcoal/40 group-hover:text-black transition duration-200">
                                        0{{ $index + 1 }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/90 text-brand-charcoal border border-black/5 shadow-sm">
                                        {{ $cat->products_count }} {{ Str::plural('piece', $cat->products_count) }}
                                    </span>
                                </div>

                                <div class="my-auto overflow-hidden rounded-xl aspect-[4/3] bg-gradient-to-br from-slate-100 to-slate-200/70 mb-3 flex items-center justify-center">
                                    @if (!empty($cat->image))
                                        <img src="{{ str_starts_with($cat->image, 'http') ? $cat->image : asset($cat->image) }}" alt="{{ $cat->name }}" onerror="this.style.display='none'" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    @else
                                        <span class="font-display font-extrabold text-3xl text-brand-charcoal/25 uppercase">
                                            {{ substr($cat->name, 0, 2) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="z-10">
                                    <h3 class="font-display font-extrabold text-lg text-brand-charcoal uppercase tracking-tight mb-1 group-hover:text-brand-pink transition duration-150">
                                        {{ $cat->name }}
                                    </h3>
                                    <p class="text-[11px] text-brand-charcoal/60 line-clamp-2 leading-relaxed">
                                        {{ $cat->description }}
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
            @endif

            <!-- SECTION 4: JOS BOUTIQUE PHYSICAL LOCATION & VIDEO WALKTHROUGH -->
            @php
                $location = \App\Models\ShopLocation::where('is_primary', true)->first();
            @endphp
            @if ($location)
                <section id="boutique" class="py-20 bg-[#fafafa] border-t border-black/[0.06]">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="bg-black text-white rounded-3xl p-6 sm:p-12 shadow-2xl relative overflow-hidden">
                            <div class="absolute -right-20 -top-20 w-72 h-72 rounded-full bg-brand-pink/20 blur-3xl pointer-events-none"></div>

                            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                                <div class="lg:col-span-6 space-y-4">
                                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/10 text-brand-pink-200 border border-white/15">
                                        <svg class="w-3 h-3 text-brand-pink" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        {{ $locationBadge }}
                                    </div>
                                    <h2 class="font-display font-extrabold text-3xl sm:text-5xl uppercase tracking-tightest">
                                        {{ $location->name }}
                                    </h2>
                                    <p class="text-sm text-white/70 max-w-xl leading-relaxed">
                                        {{ $aboutText }}
                                    </p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-white/80 pt-2">
                                        <div>
                                            <span class="text-white/40 uppercase tracking-wider block text-[10px]">Location</span>
                                            <span class="font-semibold">{{ $location->address }}, {{ $location->city }}</span>
                                        </div>
                                        <div>
                                            <span class="text-white/40 uppercase tracking-wider block text-[10px]">Hours</span>
                                            <span class="font-semibold">{{ $location->opening_hours }}</span>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap gap-3 pt-4">
                                        <a href="{{ route('store.location') }}" class="px-6 py-3.5 rounded-full bg-brand-pink hover:bg-brand-pink-600 text-white font-bold text-xs uppercase tracking-wider transition duration-150 text-center shadow-lg shadow-brand-pink/30">
                                            Interactive GPS Map &amp; Tour &rarr;
                                        </a>
                                        @if ($location->phone)
                                            <a href="tel:{{ $location->phone }}" class="px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white font-semibold text-xs uppercase tracking-wider border border-white/20 transition duration-150 text-center">
                                                Call Store
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                <!-- Storefront Visual Card -->
                                <div class="lg:col-span-6">
                                    <div class="rounded-2xl overflow-hidden border border-white/20 bg-gradient-to-br from-slate-900 to-neutral-900 shadow-2xl relative aspect-[16/10] flex items-center justify-center">
                                        @if ($customHeroImage)
                                            <img
                                                src="{{ str_starts_with($customHeroImage, 'http') ? $customHeroImage : asset($customHeroImage) }}"
                                                alt="{{ $brandName }}"
                                                class="w-full h-full object-cover"
                                            />
                                        @else
                                            <div class="text-center p-6 space-y-2">
                                                <div class="mx-auto w-14 h-14 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center font-display font-extrabold text-xl text-white">
                                                    {{ strtoupper(substr($brandName, 0, 2)) }}
                                                </div>
                                                <div class="font-display font-bold text-lg text-white">{{ $brandName }}</div>
                                                <div class="text-xs text-white/60">{{ $location->address }}, {{ $location->city }}</div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            @endif
        </main>

        <!-- LUXURY STORE MOBILE BOTTOM BAR (< 768px) -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-black/[0.08] z-40 px-3 py-2 flex items-center justify-around shadow-xl">
            <a href="/" class="flex flex-col items-center gap-0.5 text-brand-charcoal hover:text-brand-pink transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span class="text-[9px] font-bold uppercase tracking-wider">Home</span>
            </a>
            <a href="{{ route('products.index') }}" class="flex flex-col items-center gap-0.5 text-brand-charcoal/70 hover:text-brand-pink transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                <span class="text-[9px] font-bold uppercase tracking-wider">Catalog</span>
            </a>
            <a href="{{ route('store.location') }}" class="flex flex-col items-center gap-0.5 text-brand-charcoal/70 hover:text-brand-pink transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span class="text-[9px] font-bold uppercase tracking-wider">Atelier</span>
            </a>
            <a href="{{ route('cart.index') }}" class="flex flex-col items-center gap-0.5 text-brand-charcoal/70 hover:text-brand-pink transition relative">
                <div class="relative">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    @if ($cartCount > 0)
                        <span class="absolute -top-1 -right-2 px-1.5 py-0.2 rounded-full bg-brand-pink text-white text-[9px] font-bold leading-none">{{ $cartCount }}</span>
                    @endif
                </div>
                <span class="text-[9px] font-bold uppercase tracking-wider">Bag</span>
            </a>
            @if ($whatsappUrl !== '')
                <a href="{{ $whatsappUrl }}" target="_blank" class="flex flex-col items-center gap-0.5 text-emerald-600 hover:text-emerald-700 transition">
                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M12.01 2.002C6.49 2.002 2.01 6.48 2.01 12c0 1.8.48 3.55 1.39 5.09L2 22l5.06-1.33c1.49.82 3.17 1.25 4.95 1.25 5.52 0 10-4.48 10-10 0-5.52-4.48-9.998-10-9.998zm0 18.28c-1.57 0-3.1-.42-4.44-1.21l-.32-.19-3.3.87.88-3.21-.21-.33C3.78 14.84 3.34 13.45 3.34 12c0-4.78 3.89-8.67 8.67-8.67 4.78 0 8.67 3.89 8.67 8.67 0 4.78-3.89 8.67-8.67 8.67zm4.76-6.49c-.26-.13-1.54-.76-1.78-.85-.24-.09-.41-.13-.59.13-.17.26-.68.85-.83 1.02-.15.17-.31.2-.57.07-.26-.13-1.1-.41-2.1-1.3-.78-.7-1.3-1.56-1.45-1.82-.15-.26-.02-.4.11-.53.12-.12.26-.31.39-.46.13-.15.17-.26.26-.43.09-.17.04-.33-.02-.46-.07-.13-.59-1.42-.81-1.95-.21-.51-.43-.44-.59-.45h-.51c-.17 0-.46.07-.7.33-.24.26-.92.9-.92 2.2 0 1.3 1.13 2.56 1.28 2.74.15.17 2.19 3.34 5.3 4.69.74.32 1.32.51 1.77.65.74.24 1.42.2 1.96.12.6-.09 1.54-.63 1.76-1.24.22-.61.22-1.13.15-1.24-.07-.11-.24-.17-.5-.3z"/></svg>
                    <span class="text-[9px] font-bold uppercase tracking-wider">WhatsApp</span>
                </a>
            @endif
        </nav>

        <!-- DESKTOP CONCIERGE FLOATING BUTTONS (>= 768px) -->
        <aside class="hidden md:flex fixed bottom-8 right-8 z-40 items-center gap-3">
            @if ($isConciergeEnabled && $whatsappUrl !== '')
                <a href="{{ $whatsappUrl }}" target="_blank" class="px-4 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs uppercase tracking-wider flex items-center gap-2 shadow-2xl shadow-emerald-600/30 transition duration-150 group" title="Chat on WhatsApp ({{ $customerCarePhone ?: $whatsappNum }})">
                    <svg class="w-5 h-5 fill-current group-hover:scale-110 transition-transform shrink-0" viewBox="0 0 24 24"><path d="M12.01 2.002C6.49 2.002 2.01 6.48 2.01 12c0 1.8.48 3.55 1.39 5.09L2 22l5.06-1.33c1.49.82 3.17 1.25 4.95 1.25 5.52 0 10-4.48 10-10 0-5.52-4.48-9.998-10-9.998zm0 18.28c-1.57 0-3.1-.42-4.44-1.21l-.32-.19-3.3.87.88-3.21-.21-.33C3.78 14.84 3.34 13.45 3.34 12c0-4.78 3.89-8.67 8.67-8.67 4.78 0 8.67 3.89 8.67 8.67 0 4.78-3.89 8.67-8.67 8.67zm4.76-6.49c-.26-.13-1.54-.76-1.78-.85-.24-.09-.41-.13-.59.13-.17.26-.68.85-.83 1.02-.15.17-.31.2-.57.07-.26-.13-1.1-.41-2.1-1.3-.78-.7-1.3-1.56-1.45-1.82-.15-.26-.02-.4.11-.53.12-.12.26-.31.39-.46.13-.15.17-.26.26-.43.09-.17.04-.33-.02-.46-.07-.13-.59-1.42-.81-1.95-.21-.51-.43-.44-.59-.45h-.51c-.17 0-.46.07-.7.33-.24.26-.92.9-.92 2.2 0 1.3 1.13 2.56 1.28 2.74.15.17 2.19 3.34 5.3 4.69.74.32 1.32.51 1.77.65.74.24 1.42.2 1.96.12.6-.09 1.54-.63 1.76-1.24.22-.61.22-1.13.15-1.24-.07-.11-.24-.17-.5-.3z"/></svg>
                    @if (!empty($conciergeChatLabel))
                        <span>{{ $conciergeChatLabel }}</span>
                    @endif
                </a>
            @endif
            <a href="#" class="w-10 h-10 rounded-full bg-black/90 hover:bg-black text-white flex items-center justify-center transition duration-150 shadow-xl" title="Back to top">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                </svg>
            </a>
        </aside>

        <!-- Minimalist Editorial Footer -->
        <footer class="bg-white border-t border-black/[0.08] text-brand-charcoal text-xs py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-8 mb-12">
                    <div class="md:col-span-2 space-y-3">
                        <x-application-logo class="h-14 sm:h-16 md:h-18" />
                        <p class="text-xs text-brand-charcoal/60 max-w-sm leading-relaxed mt-3">
                            {{ $aboutText }}
                        </p>
                    </div>
                    <div>
                        <h4 class="font-bold text-xs uppercase tracking-widest text-brand-charcoal/50 mb-3">Explore</h4>
                        <ul class="space-y-2 font-medium">
                            <li><a href="#arrivals" class="hover:text-black transition">New Drops</a></li>
                            <li><a href="#categories" class="hover:text-black transition">Collections</a></li>
                            <li><a href="#boutique" class="hover:text-black transition">Flagship Store</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-bold text-xs uppercase tracking-widest text-brand-charcoal/50 mb-3">Account</h4>
                        <ul class="space-y-2 font-medium">
                            <li><a href="{{ route('login') }}" class="hover:text-black transition">Sign In</a></li>
                            <li><a href="{{ route('register') }}" class="hover:text-black transition">Create Account</a></li>
                            <li><a href="{{ url('/dashboard') }}" class="hover:text-black transition">My Orders</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-bold text-xs uppercase tracking-widest text-brand-charcoal/50 mb-3">Location & Care</h4>
                        <p class="text-brand-charcoal/60 leading-relaxed font-medium">
                            {!! nl2br(e($storefrontAddress)) !!}<br>
                            {{ $storefrontOpeningHours }}
                        </p>
                        @if ($whatsappUrl !== '')
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 mt-2.5 text-emerald-700 hover:text-emerald-800 font-bold text-xs transition"
                            >
                                <svg class="w-4 h-4 fill-current shrink-0 text-emerald-600" viewBox="0 0 24 24"><path d="M12.01 2.002C6.49 2.002 2.01 6.48 2.01 12c0 1.8.48 3.55 1.39 5.09L2 22l5.06-1.33c1.49.82 3.17 1.25 4.95 1.25 5.52 0 10-4.48 10-10 0-5.52-4.48-9.998-10-9.998zm0 18.28c-1.57 0-3.1-.42-4.44-1.21l-.32-.19-3.3.87.88-3.21-.21-.33C3.78 14.84 3.34 13.45 3.34 12c0-4.78 3.89-8.67 8.67-8.67 4.78 0 8.67 3.89 8.67 8.67 0 4.78-3.89 8.67-8.67 8.67zm4.76-6.49c-.26-.13-1.54-.76-1.78-.85-.24-.09-.41-.13-.59.13-.17.26-.68.85-.83 1.02-.15.17-.31.2-.57.07-.26-.13-1.1-.41-2.1-1.3-.78-.7-1.3-1.56-1.45-1.82-.15-.26-.02-.4.11-.53.12-.12.26-.31.39-.46.13-.15.17-.26.26-.43.09-.17.04-.33-.02-.46-.07-.13-.59-1.42-.81-1.95-.21-.51-.43-.44-.59-.45h-.51c-.17 0-.46.07-.7.33-.24.26-.92.9-.92 2.2 0 1.3 1.13 2.56 1.28 2.74.15.17 2.19 3.34 5.3 4.69.74.32 1.32.51 1.77.65.74.24 1.42.2 1.96.12.6-.09 1.54-.63 1.76-1.24.22-.61.22-1.13.15-1.24-.07-.11-.24-.17-.5-.3z"/></svg>
                                <span>WhatsApp: {{ $customerCarePhone ?: $whatsappNum }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="pt-8 border-t border-black/[0.06] flex flex-col sm:flex-row items-center justify-between text-[11px] text-brand-charcoal/50">
                    <p>&copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.</p>
                </div>
            </div>
        </footer>

        @include('partials.whatsapp-share-script')
        @include('partials.pwa-scripts')
    </body>
</html>
