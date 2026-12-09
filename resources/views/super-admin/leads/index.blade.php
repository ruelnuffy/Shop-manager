<x-super-admin-layout title="Leads CRM">
    <div x-data="{ addModalOpen: {{ $errors->any() ? 'true' : 'false' }} }" class="space-y-5">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Leads CRM</h1>
                <p class="text-xs text-slate-500 mt-0.5">Track WhatsApp outreach, follow-ups, and conversions</p>
            </div>

            <button
                type="button"
                @click="addModalOpen = true"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
                <span>Add Lead</span>
            </button>
        </div>

        <!-- Sub-navigation -->
        @include('super-admin.leads._subnav', ['dueTodayCount' => $metrics['due_today_count']])

        <!-- Dashboard Metrics Card -->
        @include('super-admin.leads._dashboard-card', [
            'metrics' => $metrics,
            'filterRoute' => route('super-admin.leads.index'),
            'dateFromInput' => $dateFromInput,
            'dateToInput' => $dateToInput,
        ])

        <!-- Search & Stage Filter -->
        <form method="GET" action="{{ route('super-admin.leads.index') }}" class="rounded-xl bg-white border border-slate-200 shadow-xs p-3.5 flex flex-col sm:flex-row gap-2.5">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if ($dateFromInput)
                <input type="hidden" name="date_from" value="{{ $dateFromInput }}">
            @endif
            @if ($dateToInput)
                <input type="hidden" name="date_to" value="{{ $dateToInput }}">
            @endif

            <div class="flex-1">
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search name, phone, or business..."
                    class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div class="sm:w-48">
                <select
                    name="stage"
                    onchange="this.form.submit()"
                    class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All Stages</option>
                    @foreach ($stages as $stage)
                        <option value="{{ $stage->value }}" @selected($stageFilter === $stage->value)>
                            {{ $stage->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="flex-1 sm:flex-none px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer"
                >
                    Search
                </button>
                @if ($search !== '' || filled($stageFilter))
                    <a
                        href="{{ route('super-admin.leads.index', ['tab' => $tab]) }}"
                        class="px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-600 hover:bg-slate-50 transition"
                    >
                        Clear
                    </a>
                @endif
            </div>
        </form>

        <!-- Leads List (Mobile Cards + Desktop Table) -->
        <div class="rounded-xl bg-white border border-slate-200 shadow-xs overflow-hidden">
            @if ($leads->isEmpty())
                <div class="p-10 text-center space-y-2">
                    <div class="text-sm font-semibold text-slate-800">
                        {{ $tab === 'due_today' ? 'No follow-ups due right now!' : 'No leads found' }}
                    </div>
                    <p class="text-xs text-slate-500">
                        {{ $tab === 'due_today' ? 'You are all caught up on today’s WhatsApp follow-ups.' : 'Tap "Add Lead" to log your first shop owner.' }}
                    </p>
                </div>
            @else
                <!-- Mobile Card List -->
                <div class="divide-y divide-slate-100 md:hidden">
                    @foreach ($leads as $lead)
                        @php
                            $overdue = $lead->isOverdue();
                        @endphp
                        <a
                            href="{{ route('super-admin.leads.show', $lead) }}"
                            class="block p-4 space-y-2 transition hover:bg-slate-50 {{ $overdue ? 'bg-rose-50/60 border-l-4 border-l-rose-500' : '' }}"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-semibold text-sm text-slate-900 truncate">{{ $lead->name }}</div>
                                    <div class="text-xs text-slate-500 truncate">
                                        {{ $lead->business_name ?: 'No business name' }} &bull; {{ $lead->phone }}
                                    </div>
                                </div>
                                <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $lead->stage->badgeClasses() }}">
                                    {{ $lead->stage->label() }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-xs">
                                <div class="{{ $overdue ? 'text-rose-700 font-semibold' : 'text-slate-500' }}">
                                    @if ($lead->next_follow_up_at)
                                        {{ $overdue ? 'Overdue: ' : 'Follow-up: ' }}{{ $lead->next_follow_up_at->format('M j, g:ia') }}
                                    @else
                                        No follow-up set
                                    @endif
                                </div>
                                <div class="font-semibold text-slate-700">
                                    @if ($lead->amount_paid > 0)
                                        <span class="text-emerald-700">Paid ₦{{ number_format($lead->amount_paid) }}</span>
                                    @else
                                        ₦{{ number_format($lead->price_quoted) }}
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                <!-- Desktop Table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-4">Lead / Business</th>
                                <th class="py-3 px-4">Phone</th>
                                <th class="py-3 px-4">Stage</th>
                                <th class="py-3 px-4">Follow-Up</th>
                                <th class="py-3 px-4">Quoted / Paid</th>
                                <th class="py-3 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach ($leads as $lead)
                                @php
                                    $overdue = $lead->isOverdue();
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition {{ $overdue ? 'bg-rose-50/50' : '' }}">
                                    <td class="py-3 px-4">
                                        <a href="{{ route('super-admin.leads.show', $lead) }}" class="font-semibold text-slate-900 hover:text-indigo-600">
                                            {{ $lead->name }}
                                        </a>
                                        <div class="text-[11px] text-slate-500">
                                            {{ $lead->business_name ?: '—' }}
                                            @if ($lead->source)
                                                &bull; {{ $lead->source }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 font-mono text-slate-700">{{ $lead->phone }}</td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $lead->stage->badgeClasses() }}">
                                            {{ $lead->stage->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        @if ($lead->next_follow_up_at)
                                            <span class="{{ $overdue ? 'text-rose-700 font-semibold' : 'text-slate-600' }}">
                                                {{ $lead->next_follow_up_at->format('M j, Y g:ia') }}
                                            </span>
                                            @if ($overdue)
                                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700">
                                                    OVERDUE
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-slate-800">₦{{ number_format($lead->price_quoted) }}</div>
                                        @if ($lead->amount_paid > 0)
                                            <div class="text-[11px] text-emerald-700 font-medium">Paid ₦{{ number_format($lead->amount_paid) }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <a
                                            href="{{ route('super-admin.leads.show', $lead) }}"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold transition"
                                        >
                                            Open &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($leads->hasPages())
                    <div class="p-4 border-t border-slate-100">
                        {{ $leads->links() }}
                    </div>
                @endif
            @endif
        </div>

        <!-- Add Lead Modal -->
        <div
            x-show="addModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 p-0 sm:p-4"
            style="display: none;"
        >
            <div
                @click.outside="addModalOpen = false"
                class="w-full sm:max-w-lg bg-white rounded-t-2xl sm:rounded-2xl shadow-xl border border-slate-200 max-h-[90vh] overflow-y-auto"
            >
                <div class="flex items-center justify-between p-4 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Add New Lead</h2>
                    <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-700 text-lg leading-none cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('super-admin.leads.store') }}" class="p-4 space-y-3.5 text-xs">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Name *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Chidinma" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                            @error('name') <p class="text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Phone (WhatsApp) *</label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="08031234567" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                            @error('phone') <p class="text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Business Name</label>
                            <input type="text" name="business_name" value="{{ old('business_name') }}" placeholder="e.g. ChiChi Wears" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Source</label>
                            <input type="text" name="source" value="{{ old('source') }}" placeholder="Instagram, WhatsApp, Referral" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Stage</label>
                            <select name="stage" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($stages as $stage)
                                    <option value="{{ $stage->value }}" @selected(old('stage', 'new') === $stage->value)>{{ $stage->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Tool Used</label>
                            <input type="text" name="tool_they_used" value="{{ old('tool_they_used') }}" placeholder="e.g. Bumpa" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Price Quoted (₦)</label>
                            <input type="number" name="price_quoted" value="{{ old('price_quoted', 5000) }}" min="0" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Pain Point</label>
                        <input type="text" name="pain_point" value="{{ old('pain_point') }}" placeholder="e.g. Stressful taking orders on WhatsApp DM" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Notes</label>
                        <textarea name="notes" rows="2" placeholder="Any quick context..." class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-medium cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer">
                            Save Lead
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-super-admin-layout>
