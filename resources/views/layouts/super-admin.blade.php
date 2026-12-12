<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Super Admin Cockpit' }} &bull; {{ config('app.platform_name', 'ShopManager') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/shopmanager-icon.png') }}?v=3">
    @include('partials.pwa-head')

    <!-- Proper Compiled Tailwind CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen flex flex-col selection:bg-indigo-500 selection:text-white" x-data="{ mobileMenuOpen: false }">

    @php
        $platformName = config('app.platform_name', 'ShopManager');
        $allStoresList = \App\Models\Tenant::where('status', 'active')->orderBy('name')->get();
        $navDueLeadsCount = \App\Models\Lead::dueToday()->count();
    @endphp

    <!-- ========================================================= -->
    <!-- DESKTOP HORIZONTAL TOP NAVBAR (>= 1024px)                 -->
    <!-- ========================================================= -->
    <header class="hidden lg:flex sticky top-0 z-50 w-full bg-white/95 backdrop-blur-md border-b border-slate-200/80">
        <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">

            <!-- Left: Brand -->
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('super-admin.dashboard') }}" class="flex items-center gap-2.5 group">
                    <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-slate-900 text-xs tracking-tight">{{ $platformName }}</span>
                        <span class="text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-100 px-1.5 py-0.5 rounded-md">
                            Super Admin
                        </span>
                    </div>
                </a>
            </div>

            <!-- Center: Horizontal Non-Wrapping Navigation -->
            <nav class="flex items-center gap-1 text-xs font-semibold">
                <a
                    href="{{ route('super-admin.dashboard') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('super-admin.dashboard') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    Overview
                </a>

                <a
                    href="{{ route('super-admin.tenants.index') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('super-admin.tenants.index') || request()->routeIs('super-admin.tenants.show') || request()->routeIs('super-admin.tenants.edit') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    Stores
                </a>

                <a
                    href="{{ route('super-admin.users.index') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('super-admin.users.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    Users
                </a>

                <a
                    href="{{ route('super-admin.payments.index') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('super-admin.payments.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    Subscribers
                </a>

                <a
                    href="{{ route('super-admin.leads.index') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap inline-flex items-center gap-1.5 transition {{ request()->routeIs('super-admin.leads.*') || request()->routeIs('super-admin.lead-templates.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    <span>Leads</span>
                    @if ($navDueLeadsCount > 0)
                        <span class="min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-extrabold inline-flex items-center justify-center {{ request()->routeIs('super-admin.leads.*') || request()->routeIs('super-admin.lead-templates.*') ? 'bg-white/25 text-white' : 'bg-rose-600 text-white' }}">
                            {{ $navDueLeadsCount }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('super-admin.scripts.index') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('super-admin.scripts.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    Scripts
                </a>

                <a
                    href="{{ route('super-admin.visitors.index') }}"
                    class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('super-admin.visitors.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    Visitors
                </a>

                <!-- Tools Dropdown -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button
                        type="button"
                        @click="open = !open"
                        class="px-3 py-1.5 rounded-lg whitespace-nowrap inline-flex items-center gap-1 text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer"
                    >
                        <span>Tools</span>
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div
                        x-show="open"
                        x-transition
                        class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-xl border border-slate-200/80 py-1.5 z-50"
                        style="display: none;"
                    >
                        <a href="{{ route('super-admin.tenants.create') }}" class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-indigo-600 hover:bg-indigo-50">
                            <span>+ Provision Store</span>
                        </a>
                        <a href="{{ route('super-admin.export-report') }}" class="block px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50">
                            Export CSV Report
                        </a>
                        <form method="POST" action="{{ route('super-admin.clear-cache') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Clear App Cache
                            </button>
                        </form>
                        <div class="my-1 border-t border-slate-100"></div>
                        <a href="{{ route('home') }}" target="_blank" class="flex items-center justify-between px-3.5 py-2 text-xs text-slate-600 hover:bg-slate-50 hover:text-indigo-600">
                            <span>Platform Site</span>
                            <span>&nearr;</span>
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Right: Quick Store Jump & User -->
            <div class="flex items-center gap-2 shrink-0">
                <!-- Quick Store Jump -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button
                        @click="open = !open"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 transition cursor-pointer"
                    >
                        <span>Jump</span>
                        <span class="text-[10px] text-slate-500">({{ $allStoresList->count() }})</span>
                        <svg class="w-3 h-3 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div
                        x-show="open"
                        x-transition
                        class="absolute right-0 mt-2 w-56 rounded-xl bg-white border border-slate-200 shadow-xl p-1.5 z-50 space-y-0.5 max-h-64 overflow-y-auto"
                        style="display: none;"
                    >
                        <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            Active Stores
                        </div>
                        @forelse ($allStoresList as $storeOption)
                            <a
                                href="{{ url('/admin?tenant=' . $storeOption->slug) }}"
                                class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-indigo-50 text-xs text-slate-700 hover:text-indigo-600 transition"
                            >
                                <span class="truncate">{{ $storeOption->name }}</span>
                                <span class="text-[10px] text-indigo-500 shrink-0">&rarr;</span>
                            </a>
                        @empty
                            <div class="text-xs text-slate-400 p-2">No active stores</div>
                        @endforelse
                    </div>
                </div>

                <a
                    href="{{ route('super-admin.tenants.create') }}"
                    class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold whitespace-nowrap transition shadow-xs"
                >
                    + Store
                </a>

                <div class="h-5 w-px bg-slate-200 mx-0.5"></div>

                <div class="flex items-center gap-2">
                    <div
                        class="w-8 h-8 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shrink-0"
                        title="{{ Auth::user()->name }} ({{ Auth::user()->email }})"
                    >
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            title="Sign Out"
                            class="p-1.5 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <!-- ========================================================= -->
    <!-- MOBILE TOP BAR & DRAWER (< 1024px)                        -->
    <!-- ========================================================= -->
    <header class="lg:hidden sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                class="p-2 -ml-1 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer shrink-0"
                aria-label="Toggle Menu"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <a href="{{ route('super-admin.dashboard') }}" class="flex items-center gap-2 min-w-0">
                <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <span class="font-extrabold text-slate-900 text-xs truncate">{{ $platformName }}</span>
                <span class="text-[9px] font-bold text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded shrink-0">SA</span>
            </a>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a
                href="{{ route('super-admin.tenants.create') }}"
                class="px-2.5 py-1.5 rounded-full bg-indigo-600 text-white text-[11px] font-bold shadow-xs"
            >
                + Store
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-2.5 py-1.5 rounded-full bg-slate-900 text-[10px] font-bold text-white uppercase cursor-pointer">
                    Sign Out
                </button>
            </form>
        </div>
    </header>

    <!-- Mobile Drawer Menu (2-Column Grid) -->
    <div
        x-show="mobileMenuOpen"
        x-transition
        @click.outside="mobileMenuOpen = false"
        class="lg:hidden bg-white border-b border-slate-200 px-4 py-4 space-y-3 shadow-xl z-40"
        style="display: none;"
    >
        <div class="grid grid-cols-2 gap-2 text-xs font-semibold">
            <a href="{{ route('super-admin.dashboard') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl {{ request()->routeIs('super-admin.dashboard') ? 'bg-indigo-600 text-white' : 'bg-slate-50 text-slate-800 hover:bg-slate-100' }}">Overview</a>
            <a href="{{ route('super-admin.tenants.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl {{ request()->routeIs('super-admin.tenants.index') ? 'bg-indigo-600 text-white' : 'bg-slate-50 text-slate-800 hover:bg-slate-100' }}">Stores &amp; Plans</a>
            <a href="{{ route('super-admin.users.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl {{ request()->routeIs('super-admin.users.*') ? 'bg-indigo-600 text-white' : 'bg-slate-50 text-slate-800 hover:bg-slate-100' }}">Platform Users</a>
            <a href="{{ route('super-admin.payments.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl {{ request()->routeIs('super-admin.payments.*') ? 'bg-indigo-600 text-white' : 'bg-slate-50 text-slate-800 hover:bg-slate-100' }}">Paid Subscribers</a>
            <a href="{{ route('super-admin.leads.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl flex items-center justify-between {{ request()->routeIs('super-admin.leads.*') ? 'bg-indigo-600 text-white' : 'bg-slate-50 text-slate-800 hover:bg-slate-100' }}">
                <span>Leads CRM</span>
                @if ($navDueLeadsCount > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ request()->routeIs('super-admin.leads.*') ? 'bg-white/25 text-white' : 'bg-rose-100 text-rose-700' }}">{{ $navDueLeadsCount }}</span>
                @endif
            </a>
            <a href="{{ route('super-admin.leads.pipeline') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 text-slate-800 hover:bg-slate-100">Leads Pipeline</a>
            <a href="{{ route('super-admin.scripts.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl {{ request()->routeIs('super-admin.scripts.*') ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-800 hover:bg-indigo-100' }}">Scripts</a>
            <a href="{{ route('super-admin.visitors.index') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl {{ request()->routeIs('super-admin.visitors.*') ? 'bg-indigo-600 text-white' : 'bg-slate-50 text-slate-800 hover:bg-slate-100' }}">Site Visitors</a>
            <a href="{{ route('super-admin.export-report') }}" @click="mobileMenuOpen = false" class="p-2.5 rounded-xl bg-slate-50 text-slate-700 hover:bg-slate-100">Export CSV</a>
            <form method="POST" action="{{ route('super-admin.clear-cache') }}">
                @csrf
                <button type="submit" class="w-full text-left p-2.5 rounded-xl bg-slate-50 text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Clear Cache
                </button>
            </form>
        </div>

        @if ($allStoresList->isNotEmpty())
            <div class="pt-2 border-t border-slate-100">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Jump to Store</label>
                <select
                    onchange="if (this.value) window.location.href = this.value;"
                    class="w-full rounded-xl border-slate-200 text-xs font-medium text-slate-700 bg-slate-50 py-2"
                >
                    <option value="">Select an active store ({{ $allStoresList->count() }})...</option>
                    @foreach ($allStoresList as $storeOption)
                        <option value="{{ url('/admin?tenant=' . $storeOption->slug) }}">{{ $storeOption->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    <!-- ========================================================= -->
    <!-- MAIN CONTENT WORKSPACE                                    -->
    <!-- ========================================================= -->
    <main class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 pb-24 lg:pb-10 space-y-6">
        @if (session('status'))
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between">
                <span>{{ session('status') }}</span>
                <button type="button" @click="$el.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 text-sm cursor-pointer">&times;</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium space-y-1">
                @foreach ($errors->all() as $error)
                    <div>&bull; {{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{ $slot }}
    </main>

    <!-- ========================================================= -->
    <!-- MOBILE HORIZONTAL BOTTOM NAVIGATION (< 1024px)            -->
    <!-- ========================================================= -->
    <nav
        class="lg:hidden fixed bottom-0 inset-x-0 z-50 bg-white/95 backdrop-blur-md border-t border-slate-200/80 shadow-[0_-8px_30px_rgba(15,23,42,0.06)] flex flex-row items-stretch justify-around text-[11px] font-medium"
        style="padding-bottom: env(safe-area-inset-bottom);"
    >
        <a
            href="{{ route('super-admin.dashboard') }}"
            class="flex-1 flex flex-col items-center justify-center py-2.5 gap-0.5 {{ request()->routeIs('super-admin.dashboard') ? 'text-indigo-600 font-semibold' : 'text-slate-500' }}"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span>Overview</span>
        </a>

        <a
            href="{{ route('super-admin.leads.index') }}"
            class="flex-1 flex flex-col items-center justify-center py-2.5 gap-0.5 {{ request()->routeIs('super-admin.leads.*') ? 'text-indigo-600 font-semibold' : 'text-slate-500' }}"
        >
            <div class="relative">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                </svg>
                @if ($navDueLeadsCount > 0)
                    <span class="absolute -top-1.5 -right-2.5 px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-rose-600 text-white leading-none">{{ $navDueLeadsCount }}</span>
                @endif
            </div>
            <span>Leads</span>
        </a>

        <a
            href="{{ route('super-admin.scripts.index') }}"
            class="flex-1 flex flex-col items-center justify-center py-2.5 gap-0.5 {{ request()->routeIs('super-admin.scripts.*') ? 'text-indigo-600 font-semibold' : 'text-slate-500' }}"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>Scripts</span>
        </a>

        <a
            href="{{ route('super-admin.tenants.index') }}"
            class="flex-1 flex flex-col items-center justify-center py-2.5 gap-0.5 {{ request()->routeIs('super-admin.tenants.*') ? 'text-indigo-600 font-semibold' : 'text-slate-500' }}"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
            <span>Stores</span>
        </a>
    </nav>

    @include('partials.pwa-scripts')
</body>
</html>
