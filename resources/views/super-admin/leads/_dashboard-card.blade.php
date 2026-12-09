@php
    $filterRoute = $filterRoute ?? route('super-admin.leads.index');
    $dateFromValue = $dateFromInput ?? request('date_from', '');
    $dateToValue = $dateToInput ?? request('date_to', '');
    $allStages = \App\Enums\LeadStage::cases();
@endphp

<div class="rounded-xl bg-white border border-slate-200 shadow-xs p-4 sm:p-5 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-bold text-slate-900">WhatsApp Outreach Leads</h2>
                @if (($metrics['due_today_count'] ?? 0) > 0)
                    <a
                        href="{{ route('super-admin.leads.index', ['tab' => 'due_today']) }}"
                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-700 hover:bg-rose-200 transition"
                    >
                        {{ $metrics['due_today_count'] }} due today
                    </a>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-0.5">Funnel performance, conversion rates, and revenue</p>
        </div>

        <form method="GET" action="{{ $filterRoute }}" class="flex flex-wrap items-center gap-2 text-xs">
            @if (request()->filled('tab'))
                <input type="hidden" name="tab" value="{{ request('tab') }}">
            @endif
            @if (request()->filled('stage'))
                <input type="hidden" name="stage" value="{{ request('stage') }}">
            @endif
            @if (request()->filled('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            @if (request()->filled('period'))
                <input type="hidden" name="period" value="{{ request('period') }}">
            @endif

            <input
                type="date"
                name="date_from"
                value="{{ $dateFromValue }}"
                aria-label="From date"
                class="rounded-lg border-slate-200 text-xs py-1.5 px-2.5 text-slate-700 focus:border-indigo-500 focus:ring-indigo-500"
            >
            <span class="text-slate-400">to</span>
            <input
                type="date"
                name="date_to"
                value="{{ $dateToValue }}"
                aria-label="To date"
                class="rounded-lg border-slate-200 text-xs py-1.5 px-2.5 text-slate-700 focus:border-indigo-500 focus:ring-indigo-500"
            >
            <button
                type="submit"
                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-medium transition cursor-pointer"
            >
                Filter
            </button>
            @if ($dateFromValue !== '' || $dateToValue !== '')
                <a
                    href="{{ $filterRoute }}"
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition"
                >
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Funnel Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
            <div class="text-[11px] font-medium text-slate-500">Contacted</div>
            <div class="text-xl font-bold text-slate-900 mt-0.5">{{ number_format($metrics['contacted_count']) }}</div>
            <div class="text-[11px] text-sky-700 font-medium mt-0.5">
                {{ $metrics['contacted_rate'] }}% of {{ number_format($metrics['total_leads']) }} leads
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
            <div class="text-[11px] font-medium text-slate-500">Replied</div>
            <div class="text-xl font-bold text-slate-900 mt-0.5">{{ number_format($metrics['replied_count']) }}</div>
            <div class="text-[11px] text-indigo-700 font-medium mt-0.5">
                {{ $metrics['replied_rate'] }}% of contacted
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
            <div class="text-[11px] font-medium text-slate-500">Paid</div>
            <div class="text-xl font-bold text-emerald-700 mt-0.5">{{ number_format($metrics['paid_count']) }}</div>
            <div class="text-[11px] text-emerald-600 font-medium mt-0.5">
                {{ $metrics['paid_rate'] }}% of replied ({{ $metrics['overall_paid_rate'] }}% overall)
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-100">
            <div class="text-[11px] font-medium text-emerald-700">Total Leads Revenue</div>
            <div class="text-xl font-bold text-emerald-900 mt-0.5">₦{{ number_format($metrics['total_revenue']) }}</div>
            <div class="text-[11px] text-emerald-700 mt-0.5">
                <a href="{{ route('super-admin.leads.index') }}" class="underline hover:no-underline">Open Leads CRM &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Counts by Stage -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2 pt-1">
        @foreach ($allStages as $stage)
            <a
                href="{{ route('super-admin.leads.index', ['stage' => $stage->value]) }}"
                class="flex flex-col justify-between p-2.5 rounded-lg border text-xs transition hover:shadow-xs {{ $stage->badgeClasses() }}"
            >
                <span class="text-[10px] font-medium truncate">{{ $stage->label() }}</span>
                <span class="text-base font-bold mt-0.5">{{ $metrics['stage_counts'][$stage->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>
</div>
