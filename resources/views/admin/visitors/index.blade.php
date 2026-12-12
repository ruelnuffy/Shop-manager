<x-admin-layout>
    <div class="max-w-6xl mx-auto space-y-6">
        <!-- Header & Period Filter -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-slate-900">Storefront Visitors</h1>
                <p class="text-xs text-slate-500 mt-1">Track shoppers visiting your store website, top products, devices, and traffic sources.</p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl">
                    @foreach (['all' => 'All Time', 'today' => 'Today', '7_days' => '7D', '30_days' => '30D', 'this_month' => 'This Month'] as $k => $label)
                        <a
                            href="{{ route('admin.visitors.index', array_filter(['period' => $k, 'search' => $search !== '' ? $search : null])) }}"
                            class="px-2.5 py-1 rounded-lg text-xs font-medium transition {{ $period === $k ? 'bg-white text-slate-900 shadow-xs font-semibold' : 'text-slate-600 hover:text-slate-900' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white border border-slate-200 shadow-xs text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                    &larr; Dashboard
                </a>
            </div>
        </div>

        <!-- KPI Cloud Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl p-5 bg-gradient-to-br from-white via-cyan-50/40 to-cyan-100/50 border border-white/90 shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-cyan-800">Today</span>
                <div class="font-display font-extrabold text-3xl text-slate-900 mt-1">{{ number_format($visitsToday) }}</div>
                <div class="text-xs text-slate-500 mt-1">Store visits today</div>
            </div>
            <div class="rounded-2xl p-5 bg-gradient-to-br from-white via-sky-50/40 to-sky-100/50 border border-white/90 shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-sky-800">Last 7 Days</span>
                <div class="font-display font-extrabold text-3xl text-slate-900 mt-1">{{ number_format($visitsLast7Days) }}</div>
                <div class="text-xs text-slate-500 mt-1">Weekly page views</div>
            </div>
            <div class="rounded-2xl p-5 bg-gradient-to-br from-white via-indigo-50/40 to-indigo-100/50 border border-white/90 shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-800">Unique</span>
                <div class="font-display font-extrabold text-3xl text-slate-900 mt-1">{{ number_format($uniqueVisitors) }}</div>
                <div class="text-xs text-slate-500 mt-1">Unique visitor sessions</div>
            </div>
            <div class="rounded-2xl p-5 bg-gradient-to-br from-white via-emerald-50/40 to-emerald-100/50 border border-white/90 shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">Total Views</span>
                <div class="font-display font-extrabold text-3xl text-slate-900 mt-1">{{ number_format($totalVisits) }}</div>
                <div class="text-xs text-slate-500 mt-1">Selected period views</div>
            </div>
        </div>

        <!-- 7-Day Trend + Top Pages & Sources -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <!-- 7-Day Daily Bar Chart -->
            <div class="lg:col-span-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Last 7 Days Traffic</h2>
                    <span class="text-[11px] font-semibold text-slate-400">Daily visits</span>
                </div>
                <div class="grid grid-cols-7 gap-2 items-end h-36 pt-4">
                    @foreach ($dailyTrend as $day)
                        @php
                            $pct = $day['views'] > 0 ? max(12, (int) round(($day['views'] / $maxDailyViews) * 100)) : 4;
                        @endphp
                        <div class="flex flex-col items-center gap-1.5 h-full justify-end" title="{{ $day['date'] }}: {{ $day['views'] }} visits">
                            <span class="text-[10px] font-bold text-slate-600">{{ $day['views'] }}</span>
                            <div class="w-full max-w-[32px] bg-slate-100 rounded-t-lg h-24 flex items-end overflow-hidden">
                                <div
                                    class="w-full rounded-t-lg transition-all {{ $day['views'] > 0 ? 'bg-indigo-600' : 'bg-slate-200' }}"
                                    style="height: {{ $pct }}%"
                                ></div>
                            </div>
                            <span class="text-[10px] font-medium text-slate-500">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Top Pages -->
            <div class="lg:col-span-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs p-5 space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Top Visited Pages</h2>
                <div class="space-y-2 text-xs">
                    @forelse ($topPages as $page)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50">
                            <span class="font-mono text-[11px] text-slate-700 truncate">{{ $page->path }}</span>
                            <span class="font-bold text-slate-900 shrink-0">{{ number_format($page->views) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-4 text-center">No page views yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- Traffic Sources -->
            <div class="lg:col-span-3 rounded-2xl bg-white border border-slate-200/80 shadow-xs p-5 space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Traffic Sources</h2>
                <div class="space-y-2 text-xs">
                    @forelse ($topSources as $source => $count)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50">
                            <span class="font-semibold text-slate-700 truncate">{{ $source }}</span>
                            <span class="font-bold text-indigo-700 shrink-0">{{ number_format($count) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-4 text-center">No sources yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Search -->
        <form method="GET" action="{{ route('admin.visitors.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="period" value="{{ $period }}">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search by page path, device, IP address, or referrer..."
                class="flex-1 rounded-full border-slate-200 bg-white px-4 py-2.5 text-xs focus:border-cyan-500 focus:ring-cyan-500 shadow-xs"
            />
            <div class="flex items-center gap-2">
                <button type="submit" class="px-5 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                    Search
                </button>
                @if ($search !== '' || $period !== 'all')
                    <a href="{{ route('admin.visitors.index') }}" class="px-4 py-2.5 rounded-full bg-white border border-slate-200 text-slate-600 text-xs font-semibold hover:bg-slate-50">
                        Clear
                    </a>
                @endif
            </div>
        </form>

        <!-- Visitors Log -->
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Mobile Card View -->
            <div class="md:hidden divide-y divide-slate-100">
                @forelse ($visits as $visit)
                    @php
                        $deviceInfo = $visit->deviceSummary();
                    @endphp
                    <div class="p-4 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-semibold text-slate-800 break-all">{{ $visit->path }}</span>
                            <span class="text-[11px] text-slate-400 shrink-0">{{ $visit->created_at?->format('M d, g:i A') }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">{{ $deviceInfo['device'] }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-50 text-slate-500">{{ $deviceInfo['os'] }} &bull; {{ $deviceInfo['browser'] }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-medium">{{ $visit->sourceLabel() }}</span>
                        </div>
                        <div class="text-[11px] text-slate-400">IP: {{ $visit->ip_address ?: 'Unknown' }}</div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-slate-400">
                        No storefront visitors recorded yet.
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5">Page Path</th>
                            <th class="px-6 py-3.5">Device &amp; Browser</th>
                            <th class="px-6 py-3.5">Source</th>
                            <th class="px-6 py-3.5">IP Address</th>
                            <th class="px-6 py-3.5 text-right">Visited</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($visits as $visit)
                            @php
                                $deviceInfo = $visit->deviceSummary();
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-3.5 font-mono text-[11px] font-semibold text-slate-800">{{ $visit->path }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap" title="{{ $visit->user_agent }}">
                                    <div class="font-semibold text-slate-800">{{ $deviceInfo['device'] }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $deviceInfo['os'] }} &bull; {{ $deviceInfo['browser'] }}</div>
                                </td>
                                <td class="px-6 py-3.5 text-slate-600 max-w-[180px] truncate" title="{{ $visit->referer ?: 'Direct' }}">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-[11px] font-medium text-slate-700">{{ $visit->sourceLabel() }}</span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-500 font-mono text-[11px] whitespace-nowrap">{{ $visit->ip_address ?: 'Unknown' }}</td>
                                <td class="px-6 py-3.5 text-right text-slate-400 whitespace-nowrap">
                                    {{ $visit->created_at?->format('M d, g:i A') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                                    No storefront visitors recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($visits->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">
                    {{ $visits->links() }}
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>
