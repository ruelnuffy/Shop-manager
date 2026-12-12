<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $currentTenant = app(\App\Services\CurrentTenant::class)->get();
        $platformName = config('app.platform_name', 'ShopManager');
        $storeName = $currentTenant ? $currentTenant->setting('branding.name', $currentTenant->name) : $platformName;
        $planActive = ! $currentTenant || $currentTenant->isActive();
    @endphp

    <title>{{ $storeName }} &bull; {{ $platformName }} Console</title>
    <link rel="icon" type="image/png" href="{{ asset('images/shopmanager-icon.png') }}?v=3">
    @include('partials.pwa-head', ['pwaTitle' => $storeName])

    <!-- Modern Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{ mobileMenuOpen: false }"
    class="font-sans antialiased bg-[#fbfcfe] text-slate-900 min-h-screen selection:bg-slate-900 selection:text-white flex flex-col"
>

    <!-- Impersonation / Masquerade Notification Banner -->
    @if (session()->has('impersonator_id'))
        <div class="bg-gradient-to-r from-indigo-950 via-slate-900 to-indigo-900 text-white border-b border-indigo-700/50 px-4 sm:px-6 py-2.5 text-xs sticky top-0 z-[60] shadow-md flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-400 text-amber-950 shadow-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-900 animate-pulse"></span>
                    {{ session('impersonator_role') === 'super_admin' ? 'Super Admin Masquerade' : 'Staff View Active' }}
                </span>
                <span class="text-slate-200">
                    Operating as <strong>{{ Auth::user()->name }}</strong> ({{ ucfirst(Auth::user()->role) }}) &bull; <span class="text-indigo-300 font-semibold">{{ $storeName }}</span>
                </span>
            </div>
            <form method="POST" action="{{ route('impersonate.leave') }}" class="inline">
                @csrf
                <button
                    type="submit"
                    class="px-3 py-1 rounded-full bg-white hover:bg-slate-100 text-indigo-950 font-extrabold text-[11px] uppercase tracking-wider transition shadow-xs flex items-center gap-1.5 cursor-pointer active:scale-95"
                >
                    <span>&larr;</span>
                    <span>Return to {{ session('impersonator_role') === 'super_admin' ? 'Super Admin Cockpit' : 'Admin Dashboard' }}</span>
                </button>
            </form>
        </div>
    @endif

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- TOP NAVIGATION BAR (Desktop >= 768px)                       -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <header class="hidden md:block sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">

            <!-- Left: Store Logo & Brand -->
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 group">
                    <div class="w-8 h-8 rounded-xl bg-slate-900 text-white flex items-center justify-center font-extrabold text-xs shadow-xs group-hover:scale-105 transition-transform">
                        {{ strtoupper(substr($storeName, 0, 2)) }}
                    </div>
                    <span class="text-xs font-extrabold text-slate-900 tracking-tight hidden xl:inline truncate max-w-[150px]">
                        {{ $storeName }}
                    </span>
                </a>
            </div>

            <!-- Center: Clean Non-Wrapping Navigation -->
            <nav class="flex items-center gap-1 text-xs font-semibold">
                <a
                    href="{{ route('admin.dashboard') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('admin.dashboard') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    Home
                </a>

                @if(Auth::user()->isAdmin())
                    <a
                        href="{{ route('admin.billing.index') }}"
                        class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('admin.billing.*') ? 'bg-blue-600 text-white font-bold' : (! $planActive ? 'bg-amber-100 text-amber-900 font-bold hover:bg-amber-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100') }}"
                    >
                        Billing
                    </a>
                @endif

                @if ($planActive)
                <a
                    href="{{ route('admin.sales.create') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('admin.sales.*') ? 'bg-emerald-600 text-white font-bold' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100 font-bold' }}"
                >
                    POS
                </a>

                <a
                    href="{{ route('admin.orders.index') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap inline-flex items-center gap-1.5 transition {{ request()->routeIs('admin.orders.*') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    <span>Orders</span>
                    <span data-orders-badge class="hidden min-w-[18px] h-[18px] px-1 rounded-full bg-emerald-600 text-white text-[10px] font-extrabold inline-flex items-center justify-center">0</span>
                </a>

                <a
                    href="{{ route('admin.products.index') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('admin.products.*') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    Products
                </a>

                <a
                    href="{{ route('admin.stock.index') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('admin.stock.*') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    Stock
                </a>

                @if(Auth::user()->isAdmin())
                    <a
                        href="{{ route('admin.storefront.edit') }}"
                        class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('admin.storefront.*') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                    >
                        Storefront
                    </a>

                    <a
                        href="{{ route('admin.reports.index') }}"
                        class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('admin.reports.*') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                    >
                        Reports
                    </a>

                    <div x-data="{ moreOpen: false }" class="relative">
                        <button
                            type="button"
                            @click="moreOpen = !moreOpen"
                            @click.outside="moreOpen = false"
                            class="px-3 py-1.5 rounded-lg whitespace-nowrap inline-flex items-center gap-1 transition cursor-pointer {{ request()->routeIs('admin.staff.*') || request()->routeIs('admin.payroll.*') || request()->routeIs('admin.ocr.*') || request()->routeIs('admin.visitors.*') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                        >
                            <span>More</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div
                            x-show="moreOpen"
                            x-cloak
                            x-transition
                            class="absolute left-0 mt-2 w-48 bg-white rounded-xl shadow-xl border border-slate-200/80 py-1.5 z-50"
                        >
                            <a href="{{ route('admin.product-analytics.index') }}" class="block px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50">Product Clicks &amp; Best Sellers</a>
                            <a href="{{ route('admin.whatsapp-posts.index') }}" class="block px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Daily WhatsApp Posts</a>
                            <a href="{{ route('admin.staff.index') }}" class="block px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50">Staff &amp; Team</a>
                            <a href="{{ route('admin.payroll.index') }}" class="block px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50">Salaries &amp; Payroll</a>
                            <a href="{{ route('admin.ocr.index') }}" class="block px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50">Scan Receipts</a>
                            <a href="{{ route('admin.visitors.index') }}" class="block px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50">Store Visitors</a>
                        </div>
                    </div>
                @else
                    <a
                        href="{{ route('admin.ocr.index') }}"
                        class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('admin.ocr.*') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                    >
                        Receipts
                    </a>
                @endif
                @else
                    <span class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 font-bold whitespace-nowrap">
                        Plan Pending Activation
                    </span>
                @endif
            </nav>

            <!-- Right: Actions & Sign Out -->
            <div class="flex items-center gap-2 shrink-0">
                @if (Auth::user()?->isSuperAdmin())
                    <a href="{{ route('super-admin.dashboard') }}" class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 transition hidden xl:inline">
                        Super Admin &nearr;
                    </a>
                @endif

                @if ($planActive && $currentTenant && $currentTenant->hasFeature('storefront'))
                    <a
                        href="{{ $currentTenant ? route('store.share', $currentTenant->slug) : route('storefront') }}"
                        target="_blank"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-600 hover:text-slate-900 transition shadow-xs"
                        title="View Live Storefront"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                    </a>
                @endif

                <!-- Notification Bell (Desktop) -->
                <div
                    x-data="{ open: false }"
                    @click.outside="open = false"
                    class="relative"
                >
                    <button
                        type="button"
                        @click="open = !open"
                        class="relative w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-600 hover:text-slate-900 transition shadow-xs cursor-pointer"
                        title="Notifications"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span
                            data-notif-badge
                            class="hidden absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold flex items-center justify-center"
                        >0</span>
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        x-transition
                        class="absolute right-0 mt-3 w-80 bg-white rounded-2xl shadow-2xl border border-slate-200/80 overflow-hidden z-50"
                    >
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Notifications</span>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    onclick="if (window.requestStoreNotificationPermission) window.requestStoreNotificationPermission()"
                                    data-notif-perm-btn
                                    class="hidden text-[11px] font-bold text-blue-600 hover:underline cursor-pointer"
                                >
                                    Enable Alerts
                                </button>
                                <a href="{{ route('admin.notifications.index') }}" class="text-[11px] font-bold text-slate-500 hover:text-slate-900">
                                    View All
                                </a>
                            </div>
                        </div>

                        <div data-notif-list class="max-h-72 overflow-y-auto divide-y divide-slate-100 text-xs">
                            <div class="p-4 text-center text-slate-400">Loading...</div>
                        </div>
                    </div>
                </div>

                @if ($planActive && Auth::user()->isAdmin() && !session()->has('impersonator_id'))
                    <form method="POST" action="{{ route('admin.impersonate-staff') }}" class="inline">
                        @csrf
                        <button
                            type="submit"
                            class="px-3 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-700 text-[11px] font-bold uppercase tracking-wider transition shadow-xs flex items-center gap-1 cursor-pointer"
                            title="Switch directly to Staff Till view"
                        >
                            <span>Staff Till &nearr;</span>
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="px-3.5 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold uppercase tracking-wider transition shadow-sm cursor-pointer"
                    >
                        SIGN OUT
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- MOBILE TOP BAR & DRAWER (< 768px)                           -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div class="md:hidden sticky top-0 z-50 bg-white/95 backdrop-blur-md px-4 py-3 flex items-center justify-between shadow-md shadow-slate-900/5">
        <div class="flex items-center gap-2.5">
            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                class="p-2 -ml-1 rounded-xl text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                title="Navigation Menu"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-slate-900 text-white flex items-center justify-center font-bold text-xs shadow-xs">
                    {{ strtoupper(substr($storeName, 0, 2)) }}
                </div>
                <span class="text-xs font-bold text-slate-900 truncate max-w-[140px]">{{ $storeName }}</span>
            </a>
        </div>

        <div class="flex items-center gap-2">
            @if ($planActive)
            <a
                href="{{ route('admin.notifications.index') }}"
                class="relative p-2 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200 transition"
                title="Notifications"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <span
                    data-notif-badge
                    class="hidden absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold flex items-center justify-center"
                >0</span>
            </a>

            <a
                href="{{ route('admin.sales.create') }}"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-emerald-600 text-white text-[11px] font-bold uppercase tracking-wider shadow-sm"
            >
                POS
            </a>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-2.5 py-1.5 rounded-full bg-slate-900 text-[10px] font-bold text-white uppercase shadow-xs cursor-pointer">
                    Sign Out
                </button>
            </form>
        </div>
    </div>

    <!-- Mobile Drawer Menu -->
    <div
        x-show="mobileMenuOpen"
        x-transition
        @click.away="mobileMenuOpen = false"
        class="md:hidden bg-white px-4 py-4 space-y-2 shadow-2xl rounded-b-3xl"
        style="display: none;"
    >
        <div class="grid grid-cols-2 gap-2 text-xs font-semibold">
            <a href="{{ route('admin.dashboard') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-900 shadow-xs">Dashboard</a>
            @if ($planActive)
            <a href="{{ route('admin.sales.create') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 shadow-xs">Make Sale (POS)</a>
            <a href="{{ route('admin.orders.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-900 shadow-xs">Orders</a>
            <a href="{{ route('admin.products.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-900 shadow-xs">Products</a>
            <a href="{{ route('admin.product-analytics.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-900 font-bold shadow-xs">Clicks &amp; Best Sellers</a>
            <a href="{{ route('admin.stock.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-900 shadow-xs">Stock Inventory</a>
            <a href="{{ route('admin.ocr.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-900 shadow-xs">Scan Receipts</a>
            @if(Auth::user()->isAdmin())
                <a href="{{ route('admin.storefront.edit') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-900 font-bold shadow-xs">Storefront &amp; Hero</a>

                <a href="{{ route('admin.reports.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-900 shadow-xs">Sales Reports</a>
                <a href="{{ route('admin.staff.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-900 shadow-xs">Staff &amp; Team</a>
                <a href="{{ route('admin.payroll.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-900 shadow-xs">Salaries &amp; Payroll</a>
                <a href="{{ route('admin.whatsapp-posts.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold shadow-xs">Today's WhatsApp Posts</a>
                @if (!session()->has('impersonator_id'))
                    <form method="POST" action="{{ route('admin.impersonate-staff') }}">
                        @csrf
                        <button type="submit" class="w-full text-left p-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold shadow-xs">
                            Login as Staff &nearr;
                        </button>
                    </form>
                @endif
            @endif
            @endif
        </div>
        <div class="pt-2 border-t border-slate-100">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full p-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold uppercase tracking-wider text-center cursor-pointer">
                    Sign Out
                </button>
            </form>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- MAIN CANVAS WORKSPACE                                       -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 pt-3 pb-24 md:pb-16">
        @isset($header)
            <div class="mb-6 pb-2">
                {{ $header }}
            </div>
        @endisset

        <!-- Flash Notifications -->
        @if(session('success'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 text-emerald-800 text-xs font-semibold flex items-center justify-between gap-3 shadow-md shadow-emerald-950/5">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold shrink-0">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 rounded-2xl bg-red-50 text-red-800 text-xs font-semibold flex items-center justify-between gap-3 shadow-md shadow-red-950/5">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-900 font-bold shrink-0">&times;</button>
            </div>
        @endif

        @isset($slot)
            {{ $slot }}
        @else
            @yield('content')
        @endisset
    </main>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- MOBILE BOTTOM NAVBAR (< 768px) WITH LIVE NOTIFICATION COUNTS -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <nav class="md:hidden fixed bottom-0 inset-x-0 z-50 bg-white/95 backdrop-blur-md border-t border-slate-200/80 shadow-[0_-8px_30px_rgba(15,23,42,0.08)]">
        <div class="grid grid-cols-5 items-center h-16 px-2 text-[10px] font-bold">
            <a
                href="{{ route('admin.dashboard') }}"
                class="flex flex-col items-center justify-center gap-1 py-1 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'text-slate-900' : 'text-slate-400 hover:text-slate-700' }}"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span>Home</span>
            </a>

            @if ($planActive)
                <a
                    href="{{ route('admin.orders.index') }}"
                    class="relative flex flex-col items-center justify-center gap-1 py-1 rounded-xl transition {{ request()->routeIs('admin.orders.*') ? 'text-slate-900' : 'text-slate-400 hover:text-slate-700' }}"
                >
                    <div class="relative">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span
                            data-orders-badge
                            class="hidden absolute -top-1.5 -right-2.5 min-w-[16px] h-4 px-1 rounded-full bg-emerald-600 text-white text-[9px] font-extrabold flex items-center justify-center shadow-xs"
                        >0</span>
                    </div>
                    <span>Orders</span>
                </a>

                <a
                    href="{{ route('admin.sales.create') }}"
                    class="flex flex-col items-center justify-center gap-0.5 py-1 transition"
                >
                    <span class="w-10 h-10 -mt-4 rounded-full bg-emerald-600 text-white flex items-center justify-center shadow-lg shadow-emerald-600/30 border-2 border-white">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </span>
                    <span class="text-emerald-700 font-extrabold">POS</span>
                </a>

                <a
                    href="{{ route('admin.notifications.index') }}"
                    class="relative flex flex-col items-center justify-center gap-1 py-1 rounded-xl transition {{ request()->routeIs('admin.notifications.*') ? 'text-slate-900' : 'text-slate-400 hover:text-slate-700' }}"
                >
                    <div class="relative">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span
                            data-notif-badge
                            class="hidden absolute -top-1.5 -right-2.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center shadow-xs"
                        >0</span>
                    </div>
                    <span>Alerts</span>
                </a>
            @else
                <span class="flex flex-col items-center justify-center gap-1 py-1 text-slate-300">Orders</span>
                <span class="flex flex-col items-center justify-center gap-1 py-1 text-slate-300">POS</span>
                <span class="flex flex-col items-center justify-center gap-1 py-1 text-slate-300">Alerts</span>
            @endif

            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen; window.scrollTo({ top: 0, behavior: 'smooth' });"
                class="flex flex-col items-center justify-center gap-1 py-1 rounded-xl text-slate-500 hover:text-slate-900 transition cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <span>Menu</span>
            </button>
        </div>
    </nav>

    <script>
        (function () {
            var pollUrl = @json(route('admin.notifications.poll'));
            var indexUrl = @json(route('admin.notifications.index'));
            var seenIds = new Set();
            var initialized = false;

            window.updateAdminNavBadges = function (unreadCount, pendingOrdersCount) {
                if (typeof unreadCount === 'number') {
                    document.querySelectorAll('[data-notif-badge]').forEach(function (badge) {
                        if (unreadCount > 0) {
                            badge.textContent = unreadCount > 99 ? '99+' : unreadCount;
                            badge.classList.remove('hidden');
                        } else {
                            badge.classList.add('hidden');
                        }
                    });
                }

                if (typeof pendingOrdersCount === 'number') {
                    document.querySelectorAll('[data-orders-badge]').forEach(function (badge) {
                        if (pendingOrdersCount > 0) {
                            badge.textContent = pendingOrdersCount > 99 ? '99+' : pendingOrdersCount;
                            badge.classList.remove('hidden');
                        } else {
                            badge.classList.add('hidden');
                        }
                    });
                }
            };

            window.requestStoreNotificationPermission = function () {
                if (!('Notification' in window)) return;
                Notification.requestPermission().then(function (perm) {
                    if (perm === 'granted') {
                        document.querySelectorAll('[data-notif-perm-btn]').forEach(function (el) {
                            el.classList.add('hidden');
                        });
                        new Notification(@json($storeName), {
                            body: 'System notifications enabled for staff logins, POS sales & storefront orders.'
                        });
                    }
                });
            };

            function renderNotifications(data) {
                window.updateAdminNavBadges(data.unread_count, data.pending_orders_count);

                var list = document.querySelector('[data-notif-list]');
                if (list) {
                    if (!data.notifications || data.notifications.length === 0) {
                        list.innerHTML = '<div class="p-5 text-center text-slate-400">No notifications yet.</div>';
                    } else {
                        list.innerHTML = data.notifications.map(function (item) {
                            var bg = item.read ? 'bg-white' : 'bg-blue-50/40';
                            return '<a href="' + indexUrl + '" class="block px-4 py-3 hover:bg-slate-50 transition ' + bg + '">' +
                                '<div class="flex items-center justify-between gap-2">' +
                                    '<span class="font-bold text-slate-900 truncate">' + escapeHtml(item.title) + '</span>' +
                                    '<span class="text-[10px] text-slate-400 shrink-0">' + escapeHtml(item.time_ago) + '</span>' +
                                '</div>' +
                                '<p class="text-slate-600 mt-0.5 line-clamp-2">' + escapeHtml(item.message) + '</p>' +
                            '</a>';
                        }).join('');
                    }
                }

                if (initialized && 'Notification' in window && Notification.permission === 'granted' && data.notifications) {
                    data.notifications.forEach(function (item) {
                        if (!item.read && !seenIds.has(item.id)) {
                            var n = new Notification(item.title, { body: item.message });
                            n.onclick = function () {
                                window.focus();
                                window.location.href = item.action_url || indexUrl;
                            };
                        }
                    });
                }

                if (data.notifications) {
                    data.notifications.forEach(function (item) {
                        seenIds.add(item.id);
                    });
                }
                initialized = true;
            }

            function escapeHtml(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function poll() {
                fetch(pollUrl, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) { if (data) renderNotifications(data); })
                    .catch(function () {});
            }

            document.addEventListener('DOMContentLoaded', function () {
                if ('Notification' in window && Notification.permission === 'default') {
                    document.querySelectorAll('[data-notif-perm-btn]').forEach(function (el) {
                        el.classList.remove('hidden');
                    });
                }
                poll();
                setInterval(poll, 20000);
            });
        })();
    </script>

    @include('partials.pwa-scripts')
</body>
</html>
