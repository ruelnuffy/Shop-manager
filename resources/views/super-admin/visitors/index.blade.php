<x-super-admin-layout title="Site & Store Visitors">
    <div class="space-y-6">
        <!-- Header & Period Filter -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 border-b border-slate-200">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                    {{ $selectedTenant ? $selectedTenant->name . ' — Visitors' : 'Site & Store Visitors' }}
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">Track website traffic across every merchant storefront and the main platform.</p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl">
                    @foreach (['all' => 'All Time', 'today' => 'Today', '7_days' => '7D', '30_days' => '30D', 'this_month' => 'This Month'] as $k => $label)
                        <a
                            href="{{ route('super-admin.visitors.index', array_filter(['period' => $k, 'scope' => $scope !== 'all' ? $scope : null, 'search' => $search !== '' ? $search : null])) }}"
                            class="px-2.5 py-1 rounded-lg text-xs font-medium transition {{ $period === $k ? 'bg-white text-slate-900 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                @if ($selectedTenant)
                    <a
                        href="{{ route('super-admin.visitors.index', ['period' => $period]) }}"
                        class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 transition"
                    >
                        &larr; All Stores
                    </a>
                @endif
            </div>
        </div>

        <!-- KPI Row -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 sm:p-5 rounded-xl bg-white border border-slate-200 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Page Visits</div>
                <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($totalVisits) }}</div>
            </div>
            <div class="p-4 sm:p-5 rounded-xl bg-white border border-slate-200 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Unique Visitors</div>
                <div class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($uniqueVisitors) }}</div>
            </div>
            <div class="p-4 sm:p-5 rounded-xl bg-white border border-slate-200 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Visits Today</div>
                <div class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($todayVisits) }}</div>
            </div>
            <div class="p-4 sm:p-5 rounded-xl bg-white border border-slate-200 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Stores vs Platform</div>
                <div class="text-sm font-bold text-slate-900 mt-2">
                    <span class="text-emerald-700">{{ number_format($storeVisitsTotal) }} Stores</span>
                    &bull;
                    <span class="text-indigo-700">{{ number_format($platformVisits) }} Platform</span>
                </div>
            </div>
        </div>

        <!-- Traffic by Store Website Breakdown -->
        <div class="rounded-xl bg-white border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Visitors by Store Website</h2>
                    <p class="text-[11px] text-slate-500">Click any store to inspect its pages, devices, and referrers</p>
                </div>
                <span class="text-xs font-semibold text-slate-500">{{ $storeStats->count() }} stores</span>
            </div>

            <!-- Mobile Store Breakdown Cards -->
            <div class="md:hidden divide-y divide-slate-100">
                @forelse ($storeStats as $store)
                    <a
                        href="{{ route('super-admin.visitors.index', ['scope' => $store['id'], 'period' => $period]) }}"
                        class="block p-4 space-y-2 hover:bg-slate-50 transition {{ (string) $scope === (string) $store['id'] ? 'bg-indigo-50/60 border-l-4 border-l-indigo-600' : '' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-sm text-slate-900 truncate">{{ $store['name'] }}</div>
                                <div class="text-[11px] font-mono text-slate-400">/s/{{ $store['slug'] }}</div>
                            </div>
                            <span class="text-sm font-bold text-indigo-600 shrink-0">{{ number_format($store['total_visits']) }} visits</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500">
                            <span>Today: <strong class="text-emerald-700">{{ number_format($store['today_visits']) }}</strong> &bull; 7D: <strong>{{ number_format($store['week_visits']) }}</strong> &bull; Unique: <strong>{{ number_format($store['unique_visitors']) }}</strong></span>
                            <span>{{ $store['last_visited_at'] ? $store['last_visited_at']->diffForHumans() : 'Never' }}</span>
                        </div>
                    </a>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">No stores found.</div>
                @endforelse
            </div>

            <!-- Desktop Store Breakdown Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Store Website</th>
                            <th class="px-4 py-3 text-right">Today</th>
                            <th class="px-4 py-3 text-right">Last 7D</th>
                            <th class="px-4 py-3 text-right">Unique</th>
                            <th class="px-4 py-3 text-right">Total Visits</th>
                            <th class="px-4 py-3">Last Visit</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($storeStats as $store)
                            <tr class="hover:bg-slate-50/70 transition {{ (string) $scope === (string) $store['id'] ? 'bg-indigo-50/50' : '' }}">
                                <td class="px-5 py-3">
                                    <div class="font-semibold text-slate-900">{{ $store['name'] }}</div>
                                    <a href="{{ route('store.share', $store['slug']) }}" target="_blank" class="text-[11px] font-mono text-indigo-600 hover:underline">
                                        /s/{{ $store['slug'] }} &nearr;
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold {{ $store['today_visits'] > 0 ? 'text-emerald-700' : 'text-slate-400' }}">
                                    {{ number_format($store['today_visits']) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-700">
                                    {{ number_format($store['week_visits']) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-indigo-600">
                                    {{ number_format($store['unique_visitors']) }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">
                                    {{ number_format($store['total_visits']) }}
                                </td>
                                <td class="px-4 py-3 text-slate-500 whitespace-nowrap">
                                    {{ $store['last_visited_at'] ? $store['last_visited_at']->diffForHumans() : 'No visits yet' }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a
                                        href="{{ route('super-admin.visitors.index', ['scope' => $store['id'], 'period' => $period]) }}"
                                        class="inline-flex items-center px-3 py-1 rounded-lg text-[11px] font-semibold transition {{ (string) $scope === (string) $store['id'] ? 'bg-indigo-600 text-white' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700' }}"
                                    >
                                        {{ (string) $scope === (string) $store['id'] ? 'Viewing' : 'View Logs →' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-slate-400">No stores found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Pages & Traffic Sources -->
        @if ($topPages->isNotEmpty() || ! empty($topSources))
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="rounded-xl bg-white border border-slate-200 shadow-xs p-4 space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Top Visited Pages</h2>
                    <div class="space-y-2 text-xs">
                        @foreach ($topPages as $page)
                            <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50">
                                <span class="font-mono text-slate-700 truncate">{{ $page->path }}</span>
                                <span class="font-bold text-slate-900 shrink-0">{{ number_format($page->views) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-xl bg-white border border-slate-200 shadow-xs p-4 space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Top Traffic Sources</h2>
                    <div class="space-y-2 text-xs">
                        @foreach ($topSources as $source => $count)
                            <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50">
                                <span class="font-semibold text-slate-700 truncate">{{ $source }}</span>
                                <span class="font-bold text-indigo-700 shrink-0">{{ number_format($count) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- Filters -->
        <form method="GET" action="{{ route('super-admin.visitors.index') }}" class="p-4 rounded-xl bg-white border border-slate-200 shadow-xs flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="period" value="{{ $period }}">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search by path, IP address, device, or referrer..."
                class="flex-1 px-3.5 py-2 rounded-lg border border-slate-200 bg-slate-50/50 text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-indigo-500"
            />
            <select name="scope" class="px-3.5 py-2 rounded-lg border border-slate-200 bg-slate-50/50 text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-indigo-500">
                <option value="all" {{ $scope === 'all' ? 'selected' : '' }}>All Traffic</option>
                <option value="stores" {{ $scope === 'stores' ? 'selected' : '' }}>All Store Websites</option>
                <option value="platform" {{ $scope === 'platform' ? 'selected' : '' }}>Platform Site Only</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" {{ (string) $scope === (string) $tenant->id ? 'selected' : '' }}>
                        {{ $tenant->name }}
                    </option>
                @endforeach
            </select>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition cursor-pointer">
                    Filter
                </button>
                @if ($search !== '' || $scope !== 'all' || $period !== 'all')
                    <a href="{{ route('super-admin.visitors.index') }}" class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                        Clear
                    </a>
                @endif
            </div>
        </form>

        <!-- Detailed Visitors Log -->
        <div class="rounded-xl bg-white border border-slate-200 shadow-xs overflow-hidden">
            <!-- Mobile Card View (< 768px) -->
            <div class="md:hidden divide-y divide-slate-100">
                @forelse ($visits as $visit)
                    @php
                        $deviceInfo = $visit->deviceSummary();
                    @endphp
                    <div class="p-4 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $visit->tenant ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700' }}">
                                {{ $visit->tenant ? $visit->tenant->name : 'Platform' }}
                            </span>
                            <span class="text-[11px] text-slate-400">{{ $visit->created_at?->format('M d, g:i A') }}</span>
                        </div>
                        <div class="font-mono text-[11px] text-slate-800 break-all">{{ $visit->path }}</div>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">
                                {{ $deviceInfo['device'] }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-50 text-slate-500">
                                {{ $deviceInfo['os'] }} &bull; {{ $deviceInfo['browser'] }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-medium">
                                {{ $visit->sourceLabel() }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                            <span>IP: {{ $visit->ip_address ?: 'Unknown' }}</span>
                            <span class="truncate max-w-[180px]">{{ $visit->referer ?: 'Direct' }}</span>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center text-xs text-slate-400">
                        No visitor records found.
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table View (>= 768px) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Destination</th>
                            <th class="px-5 py-3">Page Path</th>
                            <th class="px-5 py-3">Device &amp; Browser</th>
                            <th class="px-5 py-3">Source</th>
                            <th class="px-5 py-3">IP Address</th>
                            <th class="px-5 py-3 text-right">Visited</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($visits as $visit)
                            @php
                                $deviceInfo = $visit->deviceSummary();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $visit->tenant ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700' }}">
                                        {{ $visit->tenant ? $visit->tenant->name : 'Platform' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 font-mono text-[11px] text-slate-700 max-w-[200px] truncate" title="{{ $visit->path }}">
                                    {{ $visit->path }}
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap" title="{{ $visit->user_agent }}">
                                    <div class="font-semibold text-slate-800">{{ $deviceInfo['device'] }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $deviceInfo['os'] }} &bull; {{ $deviceInfo['browser'] }}</div>
                                </td>
                                <td class="px-5 py-3 text-slate-600 max-w-[160px] truncate" title="{{ $visit->referer ?: 'Direct' }}">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-[11px] font-medium text-slate-700">{{ $visit->sourceLabel() }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-500 whitespace-nowrap font-mono text-[11px]">{{ $visit->ip_address ?: 'Unknown' }}</td>
                                <td class="px-5 py-3 text-right text-slate-400 whitespace-nowrap">
                                    {{ $visit->created_at?->format('M d, g:i A') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                    No visitor records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($visits->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $visits->links() }}
                </div>
            @endif
        </div>
    </div>
</x-super-admin-layout>
