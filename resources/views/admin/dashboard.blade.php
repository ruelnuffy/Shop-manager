<x-admin-layout>
    @php
        $currentTenant = app(\App\Services\CurrentTenant::class)->get();
        $storeName = $currentTenant ? $currentTenant->setting('branding.name', $currentTenant->name) : config('app.platform_name', 'ShopManager');
        $planActive = ! $currentTenant || $currentTenant->isActive();
        $pendingWhatsappText = $currentTenant
            ? rawurlencode("Hello ShopManager! Please activate my {$currentTenant->plan} plan for \"{$storeName}\" (Phone: ".(Auth::user()->phone ?: $currentTenant->setting('contact.phone', '')).").")
            : '';
    @endphp

    <div class="max-w-6xl mx-auto space-y-8">
        @if (session('whatsapp_onboarding'))
            @php
                $onboarding = session('whatsapp_onboarding');
            @endphp
            <div
                x-data="{ open: true }"
                x-show="open"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
            >
                <div
                    @click.outside="open = false"
                    class="w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 p-6 sm:p-7 space-y-5"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.391c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.453 1.344-2 1.422-.516.078-1.156.109-1.875-.109-.438-.141-1-.328-1.719-.641-3.031-1.313-5-4.375-5.156-4.578-.156-.203-1.234-1.641-1.234-3.125s.781-2.219 1.063-2.516c.281-.297.609-.375.813-.375.203 0 .406 0 .578.016.188.016.438-.078.688.516.25.609.859 2.094.938 2.25.078.156.125.344.016.547-.109.203-.156.344-.313.516-.156.172-.328.391-.469.531-.156.156-.328.328-.141.641.188.313.844 1.391 1.813 2.25 1.25 1.109 2.297 1.453 2.609 1.609.313.156.5.125.688-.078.188-.203.797-.922 1.016-1.234.219-.313.422-.266.719-.156.297.109 1.875.891 2.203 1.047.328.156.547.234.625.359.078.125.078.734-.172 1.438z"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-display font-extrabold text-lg text-slate-900">
                                    Activate Your Plan on WhatsApp
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $onboarding['store_name'] ?? 'Your store' }} is ready
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="open = false"
                            class="text-slate-400 hover:text-slate-600 transition cursor-pointer"
                            aria-label="Close"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <p class="text-sm text-slate-600 leading-relaxed">
                        Send us a quick message on WhatsApp to complete billing and activate your <strong class="text-slate-900 uppercase">{{ $onboarding['plan'] ?? 'selected' }}</strong> plan, or we will reach out to <strong class="text-slate-900">{{ $onboarding['phone'] ?? 'your number' }}</strong>.
                    </p>

                    <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
                        <a
                            href="{{ $onboarding['whatsapp_url'] ?? 'https://wa.me/2349046686176' }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            @click="open = false"
                            class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs uppercase tracking-wider shadow-lg shadow-emerald-600/20 transition"
                        >
                            <span>Message on WhatsApp</span>
                            <span>&rarr;</span>
                        </a>
                        <button
                            type="button"
                            @click="open = false"
                            class="px-4 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition cursor-pointer"
                        >
                            Later
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- Welcome Greeting -->
        <div class="pt-2">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Welcome back</span>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-slate-900 tracking-tight">
                    {{ $storeName }}
                </h2>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white text-slate-600 text-[11px] font-semibold shadow-sm border border-slate-200/70">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Live &bull; <span data-live-updated>just now</span></span>
                        <button
                            type="button"
                            id="dashboard-live-refresh-btn"
                            class="ml-1 text-indigo-600 hover:text-indigo-800 font-bold cursor-pointer"
                            title="Refresh dashboard stats"
                        >
                            Refresh
                        </button>
                    </div>
                    @if ($planActive && $currentTenant && $currentTenant->hasFeature('storefront'))
                        @php
                            $shareStoreUrl = route('store.share', $currentTenant->slug);
                        @endphp
                        <a href="{{ $shareStoreUrl }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white text-slate-700 text-xs font-semibold shadow-md shadow-slate-900/5 hover:shadow-lg transition">
                            <span>View Storefront</span>
                            <span class="text-slate-400">&nearr;</span>
                        </a>
                        <button
                            type="button"
                            onclick="navigator.clipboard?.writeText('{{ $shareStoreUrl }}'); this.querySelector('span').textContent = 'Copied!'; setTimeout(() => { this.querySelector('span').textContent = 'Copy Store Link'; }, 2000);"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition cursor-pointer"
                            title="{{ $shareStoreUrl }}"
                        >
                            <span>Copy Store Link</span>
                        </button>
                    @endif

                    @if ($planActive && Auth::user()->isAdmin() && !session()->has('impersonator_id'))
                        <form method="POST" action="{{ route('admin.impersonate-staff') }}" class="inline">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-md shadow-emerald-950/15 hover:shadow-lg transition cursor-pointer"
                                title="Login directly to Staff Walk-In POS Till"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                                <span>Login to Staff Dashboard &nearr;</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        @if (! $planActive)
            <div class="p-5 sm:p-6 rounded-2xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                <div class="space-y-1">
                    <div class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-amber-800">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span>Plan Pending Payment</span>
                    </div>
                    <p class="text-sm text-amber-950 font-medium">
                        Complete your <strong class="uppercase">{{ $currentTenant->plan ?? 'selected' }}</strong> plan payment via Paystack to unlock your POS, online storefront, products, and reports immediately.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a
                        href="{{ route('admin.billing.index') }}"
                        class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider shadow-md shadow-blue-600/20 transition"
                    >
                        <span>Pay with Paystack</span>
                        <span>&rarr;</span>
                    </a>
                    <a
                        href="https://wa.me/2349046686176?text={{ $pendingWhatsappText }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-amber-200 font-semibold text-xs transition"
                    >
                        <span>Need Help?</span>
                    </a>
                </div>
            </div>
        @endif

        <div class="{{ $planActive ? 'space-y-6' : 'space-y-6 pointer-events-none opacity-45 select-none grayscale' }}" @if (! $planActive) aria-disabled="true" @endif>
        <!-- Row 1: 4 Crisp Live KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('admin.reports.index') }}" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:border-slate-300 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Today's Revenue</span>
                    <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="font-display font-extrabold text-2xl text-slate-900 mt-2" data-live-today-revenue>
                    ₦{{ number_format($todayRevenue, 0) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    <span data-live-month-revenue class="font-semibold text-slate-700">₦{{ number_format($monthRevenue, 0) }}</span> this month &bull;
                    <span data-live-week-revenue>₦{{ number_format($weekRevenue, 0) }}</span> wk
                </div>
            </a>

            <a href="{{ route('admin.orders.index') }}" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:border-slate-300 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pending Orders</span>
                    <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </span>
                </div>
                <div class="font-display font-extrabold text-2xl text-slate-900 mt-2" data-live-pending-orders>
                    {{ $pendingOrdersCount }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    <span data-live-processing-orders class="font-semibold text-slate-700">{{ $processingOrdersCount }}</span> processing &bull;
                    <span data-live-total-orders>{{ $totalOrdersCount }}</span> total
                </div>
            </a>

            <a href="{{ route('admin.stock.index') }}" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:border-slate-300 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Inventory Worth</span>
                    <span class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                </div>
                <div class="font-display font-extrabold text-2xl text-slate-900 mt-2" data-live-inventory-valuation>
                    ₦{{ number_format($totalInventoryValuation, 0) }}
                </div>
                <div class="mt-1" data-live-low-stock-status>
                    @if ($lowStockVariants->count() > 0)
                        <div class="text-rose-600 font-semibold text-[11px]">{{ $lowStockVariants->count() }} variants low on stock</div>
                    @else
                        <div class="text-emerald-600 font-semibold text-[11px]">All stock levels healthy</div>
                    @endif
                </div>
            </a>

            <a href="{{ route('admin.visitors.index') }}" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:border-slate-300 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Store Visitors</span>
                    <span class="w-8 h-8 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </span>
                </div>
                <div class="font-display font-extrabold text-2xl text-slate-900 mt-2" data-live-visits-today>
                    {{ number_format($storefrontVisitsToday ?? 0) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    <span data-live-unique-visitors class="font-semibold text-slate-700">{{ number_format($storefrontUniqueVisitors ?? 0) }}</span> unique &bull;
                    <span data-live-visits-total>{{ number_format($storefrontVisitsTotal ?? 0) }}</span> views
                </div>
            </a>
        </div>

        <!-- Row 2: Quick Actions Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <a href="{{ route('admin.sales.create') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white transition shadow-xs">
                <span class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                </span>
                <span class="text-xs font-bold leading-tight">Make a Sale</span>
            </a>

            <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 text-slate-800 transition shadow-xs">
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </span>
                <span class="text-xs font-bold leading-tight">Orders</span>
            </a>

            <a href="{{ Auth::user()->isAdmin() ? route('admin.products.create') : route('admin.products.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 text-slate-800 transition shadow-xs">
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                </span>
                <span class="text-xs font-bold leading-tight">{{ Auth::user()->isAdmin() ? 'Add Product' : 'Products' }}</span>
            </a>

            <a href="{{ route('admin.ocr.create') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 text-slate-800 transition shadow-xs">
                <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/></svg>
                </span>
                <span class="text-xs font-bold leading-tight">Scan Receipt</span>
            </a>

            @if(Auth::user()->isAdmin())
                <a href="{{ route('admin.storefront.edit') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 text-slate-800 transition shadow-xs">
                    <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6z"/></svg>
                    </span>
                    <span class="text-xs font-bold leading-tight">Storefront</span>
                </a>

                <a href="{{ route('admin.staff.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 text-slate-800 transition shadow-xs">
                    <span class="w-8 h-8 rounded-lg bg-lime-50 text-lime-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <span class="text-xs font-bold leading-tight">Staff &amp; Team</span>
                </a>
            @else
                <a href="{{ route('admin.stock.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 text-slate-800 transition shadow-xs">
                    <span class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <span class="text-xs font-bold leading-tight">Check Stock</span>
                </a>

                <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 text-slate-800 transition shadow-xs">
                    <span class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    </span>
                    <span class="text-xs font-bold leading-tight">Reports</span>
                </a>
            @endif
        </div>

        <!-- Store Admins Directory Section (Super Admin Only - Staff & Customers nested under each Admin) -->
        @if(Auth::user()->isSuperAdmin())
            <div id="stores-section" x-data="{ activeTier: 'all' }" class="bg-white rounded-2xl p-5 sm:p-7 shadow-xl shadow-slate-900/5 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-base text-slate-900">Store Admin Accounts</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 uppercase">
                                {{ $subscribedUsersCount }} Subscribed
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-700 uppercase">
                                {{ $freeUsersCount }} Free
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 mt-0.5">Primary merchant users on the platform. Staff members and customers are organized directly under each store admin.</p>
                    </div>

                    <!-- Quick Segment Tabs -->
                    <div class="flex items-center gap-1.5 overflow-x-auto">
                        <button
                            type="button"
                            @click="activeTier = 'all'"
                            :class="activeTier === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer"
                        >
                            All Admins ({{ $totalAdminUsersCount }})
                        </button>
                        <button
                            type="button"
                            @click="activeTier = 'subscribed'"
                            :class="activeTier === 'subscribed' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'"
                            class="px-3 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer flex items-center gap-1"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            <span>Subscribed ({{ $subscribedUsersCount }})</span>
                        </button>
                        <button
                            type="button"
                            @click="activeTier = 'free'"
                            :class="activeTier === 'free' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100'"
                            class="px-3 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer flex items-center gap-1"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                            <span>Free Users ({{ $freeUsersCount }})</span>
                        </button>


                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-400 uppercase font-extrabold text-[10px] tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Store Admin User</th>
                                <th class="px-3 py-3">Store &amp; Subdomain</th>
                                <th class="px-3 py-3">Subscription Tier</th>
                                <th class="px-3 py-3">Team &amp; Customers</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse ($storeAdmins as $adminUser)
                                @php
                                    $tenant = $adminUser->tenant;
                                    $isSubscribed = $tenant && in_array($tenant->plan, ['starter', 'pro', 'enterprise'], true);
                                    $tierType = $isSubscribed ? 'subscribed' : 'free';
                                    $staffList = $tenant?->users->where('role', 'staff') ?? collect();
                                    $customerList = $tenant?->users->where('role', 'customer') ?? collect();
                                @endphp
                                <tr
                                    x-show="activeTier === 'all' || activeTier === '{{ $tierType }}'"
                                    x-data="{ showMembers: false }"
                                    class="hover:bg-slate-50/70 transition"
                                >
                                    <!-- Store Admin User -->
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-slate-900 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-xs">
                                                {{ strtoupper(substr($adminUser->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                                                    <span>{{ $adminUser->name }}</span>
                                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-extrabold bg-indigo-50 text-indigo-700 uppercase">
                                                        Store Admin
                                                    </span>
                                                </div>
                                                <div class="text-[11px] text-slate-500 font-mono">
                                                    {{ $adminUser->email }}
                                                    @if($adminUser->phone)
                                                        &bull; {{ $adminUser->phone }}
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Store & Subdomain -->
                                    <td class="px-3 py-3.5">
                                        <div class="font-bold text-slate-800">{{ $tenant?->name ?? 'No store attached' }}</div>
                                        <div class="text-[11px] text-slate-400 font-mono">
                                            {{ $tenant?->slug ?? 'local' }} &bull; {{ $tenant?->subdomain ? $tenant->subdomain . '.shopmanager.test' : 'apex' }}
                                        </div>
                                    </td>

                                    <!-- Subscription Tier -->
                                    <td class="px-3 py-3.5">
                                        @if ($isSubscribed)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-50 text-emerald-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Subscribed &bull; {{ $tenant->plan }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-50 text-amber-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Free Tier &bull; {{ $tenant?->plan ?? 'standard' }}
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Team & Customers Under This Admin -->
                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                                {{ $staffList->count() }} Staff
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                                {{ $customerList->count() }} Customers
                                            </span>
                                        </div>

                                        <!-- Expandable Drawer for Staff and Customers -->
                                        @if($staffList->isNotEmpty() || $customerList->isNotEmpty())
                                            <div class="mt-1">
                                                <button
                                                    type="button"
                                                    @click="showMembers = !showMembers"
                                                    class="text-[10px] font-bold text-indigo-600 hover:text-indigo-800 transition cursor-pointer flex items-center gap-0.5"
                                                >
                                                    <span x-text="showMembers ? 'Hide accounts ▲' : 'View under this admin ▼'"></span>
                                                </button>

                                                <div
                                                    x-show="showMembers"
                                                    x-collapse
                                                    class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-100 space-y-2 text-[11px]"
                                                    style="display: none;"
                                                >
                                                    @if($staffList->isNotEmpty())
                                                        <div>
                                                            <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">
                                                                Staff Tills Under This Admin:
                                                            </div>
                                                            <div class="space-y-1">
                                                                @foreach($staffList as $staffUser)
                                                                    <div class="flex items-center justify-between gap-2 p-1.5 rounded-lg bg-white border border-slate-100 shadow-2xs">
                                                                        <div class="truncate">
                                                                            <strong class="text-slate-800">{{ $staffUser->name }}</strong>
                                                                            <span class="text-slate-400 font-mono text-[10px]">({{ $staffUser->email }})</span>
                                                                        </div>
                                                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700">Cashier</span>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endif

                                                    @if($customerList->isNotEmpty())
                                                        <div>
                                                            <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">
                                                                Customers Under This Admin:
                                                            </div>
                                                            <div class="space-y-1">
                                                                @foreach($customerList->take(4) as $custUser)
                                                                    <div class="flex items-center justify-between gap-2 p-1 rounded-md bg-white text-slate-600">
                                                                        <span class="truncate">{{ $custUser->name }}</span>
                                                                        <span class="text-slate-400 font-mono text-[10px]">{{ $custUser->email }}</span>
                                                                    </div>
                                                                @endforeach
                                                                @if($customerList->count() > 4)
                                                                    <div class="text-[10px] text-slate-400 italic pl-1">
                                                                        + {{ $customerList->count() - 4 }} more shoppers
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Status -->
                                    <td class="px-3 py-3.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ ($tenant?->status ?? 'active') === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ $tenant?->status ?? 'active' }}
                                        </span>
                                    </td>

                                    <!-- Action -->
                                    <td class="px-4 py-3.5 text-right">
                                        @if($tenant)
                                            <a
                                                href="{{ url('/admin?tenant=' . $tenant->slug) }}"
                                                class="px-2.5 py-1 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold transition shadow-xs inline-flex items-center gap-1"
                                            >
                                                <span>Switch &nearr;</span>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-slate-400">
                                        No store admin accounts found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Gentle Low Stock Notice (If Any Items Need Restock - Borderless with Soft Shadow) -->
        @if ($lowStockVariants->count() > 0)
            <div class="bg-amber-50/90 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-lg shadow-amber-950/5">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </span>
                    <div>
                        <div class="font-bold text-sm text-slate-900">
                            {{ $lowStockVariants->count() }} {{ Str::plural('item', $lowStockVariants->count()) }} running low on stock
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            @foreach($lowStockVariants->take(3) as $v)
                                {{ $v->product->name }} ({{ $v->size ?? $v->color ?? 'variant' }}: {{ $v->stock_quantity }} left){{ !$loop->last ? ' &bull; ' : '' }}
                            @endforeach
                            @if($lowStockVariants->count() > 3)
                                and {{ $lowStockVariants->count() - 3 }} more...
                            @endif
                        </div>
                    </div>
                </div>

                <a href="{{ route('admin.stock.index') }}" class="px-4 py-2 rounded-xl bg-white text-amber-900 hover:bg-amber-100 text-xs font-bold transition shadow-md shadow-amber-950/5 shrink-0 self-start sm:self-center">
                    Review Stock &rarr;
                </a>
            </div>
        @endif

        <!-- Recent Customer Purchases (Borderless with Soft Shadow) -->
        <div class="bg-white rounded-2xl p-5 sm:p-7 shadow-xl shadow-slate-900/5 space-y-4">
            <div class="flex items-center justify-between pb-3">
                <div>
                    <h3 class="font-bold text-base text-slate-900">Recent Customer Purchases</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Latest sales made at the counter and online</p>
                </div>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 transition">
                    View all (<span data-live-total-orders>{{ $totalOrdersCount }}</span>) &rarr;
                </a>
            </div>

            <div data-live-recent-orders>
            @if ($recentOrders->count() > 0)
                <div class="divide-y divide-slate-100/80">
                    @foreach ($recentOrders as $order)
                        <div class="py-3.5 first:pt-0 last:pb-0 flex items-center justify-between gap-4 text-xs">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="font-bold text-slate-900 hover:text-indigo-600 transition">
                                        #{{ $order->order_number }}
                                    </a>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-slate-600 font-medium truncate">{{ $order->shipping_name ?? 'Walk-in Customer' }}</span>
                                </div>
                                <div class="text-slate-400 text-[11px] mt-0.5">
                                    {{ $order->items->count() }} {{ Str::plural('item', $order->items->count()) }} &bull; {{ $order->created_at->diffForHumans() }}
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <span class="font-bold text-sm text-slate-900">₦{{ number_format($order->total_amount, 0) }}</span>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $order->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $order->status }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-10">
                    <div class="w-12 h-12 rounded-full bg-slate-50 text-slate-400 flex items-center justify-center mx-auto mb-2 shadow-xs">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </div>
                    <div class="text-sm font-semibold text-slate-700">No orders recorded yet</div>
                    <p class="text-xs text-slate-400 mt-1">When transactions occur, they will display here in real time.</p>
                </div>
            @endif
            </div>
        </div>
        </div>
    </div>

    <script>
        (function () {
            var liveUrl = @json(route('admin.dashboard.live-data'));
            var refreshBtn = document.getElementById('dashboard-live-refresh-btn');
            var updatedEl = document.querySelector('[data-live-updated]');
            var isFetching = false;

            function formatNaira(amount) {
                return '₦' + Math.round(Number(amount || 0)).toLocaleString('en-US');
            }

            function escapeHtml(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function setText(selector, value) {
                document.querySelectorAll(selector).forEach(function (el) {
                    el.textContent = value;
                });
            }

            function applyDashboardData(data) {
                setText('[data-live-today-revenue]', formatNaira(data.today_revenue));
                setText('[data-live-week-revenue]', formatNaira(data.week_revenue));
                setText('[data-live-month-revenue]', formatNaira(data.month_revenue));
                setText('[data-live-pending-orders]', data.pending_orders_count);
                setText('[data-live-processing-orders]', data.processing_orders_count);
                setText('[data-live-total-orders]', data.total_orders_count);
                setText('[data-live-inventory-valuation]', formatNaira(data.total_inventory_valuation));
                setText('[data-live-visits-today]', Number(data.storefront_visits_today || 0).toLocaleString('en-US'));
                setText('[data-live-unique-visitors]', Number(data.storefront_unique_visitors || 0).toLocaleString('en-US'));
                setText('[data-live-visits-total]', Number(data.storefront_visits_total || 0).toLocaleString('en-US'));

                var lowStockStatus = document.querySelector('[data-live-low-stock-status]');
                if (lowStockStatus) {
                    if (data.low_stock_count > 0) {
                        lowStockStatus.innerHTML = '<div class="text-rose-700 font-bold pl-3.5 text-[11px]">&bull; ' + data.low_stock_count + ' variants low on stock</div>';
                    } else {
                        lowStockStatus.innerHTML = '<div class="text-emerald-700 font-semibold pl-3.5 text-[11px]">&bull; All item quantities healthy</div>';
                    }
                }

                var ordersWrap = document.querySelector('[data-live-recent-orders]');
                if (ordersWrap && Array.isArray(data.recent_orders)) {
                    if (data.recent_orders.length === 0) {
                        ordersWrap.innerHTML = '<div class="text-center py-10"><div class="text-sm font-semibold text-slate-700">No orders recorded yet</div><p class="text-xs text-slate-400 mt-1">When transactions occur, they will display here in real time.</p></div>';
                    } else {
                        ordersWrap.innerHTML = '<div class="divide-y divide-slate-100/80">' + data.recent_orders.map(function (order) {
                            var badgeClass = order.payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800';
                            return '<div class="py-3.5 first:pt-0 last:pb-0 flex items-center justify-between gap-4 text-xs">' +
                                '<div class="min-w-0 flex-1">' +
                                    '<div class="flex items-center gap-2">' +
                                        '<a href="' + escapeHtml(order.show_url) + '" class="font-bold text-slate-900 hover:text-indigo-600 transition">#' + escapeHtml(order.order_number) + '</a>' +
                                        '<span class="text-slate-300">&bull;</span>' +
                                        '<span class="text-slate-600 font-medium truncate">' + escapeHtml(order.customer_name) + '</span>' +
                                    '</div>' +
                                    '<div class="text-slate-400 text-[11px] mt-0.5">' + order.items_count + ' ' + escapeHtml(order.items_label) + ' &bull; ' + escapeHtml(order.time_ago) + '</div>' +
                                '</div>' +
                                '<div class="flex items-center gap-3 shrink-0">' +
                                    '<span class="font-bold text-sm text-slate-900">' + formatNaira(order.total_amount) + '</span>' +
                                    '<span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider ' + badgeClass + '">' + escapeHtml(order.status) + '</span>' +
                                '</div>' +
                            '</div>';
                        }).join('') + '</div>';
                    }
                }

                if (window.updateAdminNavBadges) {
                    window.updateAdminNavBadges(data.unread_notifications_count, data.pending_orders_count);
                }
                if (updatedEl && data.updated_at) {
                    updatedEl.textContent = data.updated_at;
                }
            }

            function fetchLiveDashboard() {
                if (isFetching) return;
                isFetching = true;
                if (refreshBtn) refreshBtn.textContent = 'Syncing...';

                fetch(liveUrl, { headers: { 'Accept': 'application/json' } })
                    .then(function (res) { return res.ok ? res.json() : null; })
                    .then(function (data) { if (data) applyDashboardData(data); })
                    .catch(function () {})
                    .finally(function () {
                        isFetching = false;
                        if (refreshBtn) refreshBtn.textContent = 'Refresh';
                    });
            }

            if (refreshBtn) {
                refreshBtn.addEventListener('click', fetchLiveDashboard);
            }
            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'visible') fetchLiveDashboard();
            });
            setInterval(fetchLiveDashboard, 15000);
        })();
    </script>
</x-admin-layout>
