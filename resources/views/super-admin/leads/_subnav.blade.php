@php
    $dueCount = $dueTodayCount ?? \App\Models\Lead::dueToday()->count();
@endphp

<div class="flex items-center gap-1.5 overflow-x-auto pb-1">
    <a
        href="{{ route('super-admin.leads.index') }}"
        class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('super-admin.leads.index') && request('tab') !== 'due_today' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}"
    >
        All Leads
    </a>

    <a
        href="{{ route('super-admin.leads.index', ['tab' => 'due_today']) }}"
        class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('super-admin.leads.index') && request('tab') === 'due_today' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}"
    >
        <span>Due Today</span>
        @if ($dueCount > 0)
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ request()->routeIs('super-admin.leads.index') && request('tab') === 'due_today' ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-700' }}">
                {{ $dueCount }}
            </span>
        @endif
    </a>

    <a
        href="{{ route('super-admin.leads.pipeline') }}"
        class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('super-admin.leads.pipeline') ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}"
    >
        Pipeline (Kanban)
    </a>

    <a
        href="{{ route('super-admin.lead-templates.index') }}"
        class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('super-admin.lead-templates.*') ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}"
    >
        Script Templates
    </a>
</div>
