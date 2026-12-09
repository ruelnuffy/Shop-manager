<x-super-admin-layout title="{{ $lead->name }} • Lead">
    @php
        $initialActivities = $lead->activities->map(fn ($activity) => [
            'id' => $activity->id,
            'type' => $activity->type->value,
            'type_label' => $activity->type->label(),
            'body' => $activity->body,
            'created_at_human' => $activity->created_at?->diffForHumans() ?? 'just now',
        ])->values();
    @endphp

    <div
        x-data="{
            currentStage: '{{ $lead->stage->value }}',
            paidModalOpen: false,
            paidAmount: {{ $lead->amount_paid > 0 ? $lead->amount_paid : $lead->price_quoted }},
            copiedId: null,
            activities: @js($initialActivities),
            templates: @js($preparedTemplates),
            csrfToken: '{{ csrf_token() }}',
            copyUrl: '{{ route('super-admin.leads.copy-template', $lead) }}',
            stageFormRef: null,

            onStageSelectChange(event) {
                const nextStage = event.target.value;
                if (nextStage === 'paid' && this.currentStage !== 'paid') {
                    this.paidModalOpen = true;
                    return;
                }
                event.target.form.submit();
            },

            async copyTemplate(tpl) {
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(tpl.rendered);
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = tpl.rendered;
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.focus();
                        ta.select();
                        document.execCommand('copy');
                        document.body.removeChild(ta);
                    }
                    this.copiedId = tpl.id;
                    setTimeout(() => { if (this.copiedId === tpl.id) this.copiedId = null; }, 2200);
                } catch (e) {
                    console.error('Copy failed', e);
                }

                this.logCopiedActivity(tpl);
            },

            async logCopiedActivity(tpl) {
                try {
                    const res = await fetch(this.copyUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            template_id: tpl.id,
                            rendered_message: tpl.rendered,
                        }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data.activity) {
                            this.activities.unshift(data.activity);
                        }
                    }
                } catch (e) {
                    console.error('Failed to log activity', e);
                }
            },

            activityBadgeClass(type) {
                switch (type) {
                    case 'stage_change': return 'bg-indigo-50 text-indigo-700 border-indigo-200';
                    case 'message_copied': return 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    case 'payment': return 'bg-amber-50 text-amber-800 border-amber-200';
                    default: return 'bg-slate-100 text-slate-700 border-slate-200';
                }
            }
        }"
        class="space-y-5"
    >
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
            <div class="min-w-0">
                <a href="{{ route('super-admin.leads.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-indigo-600 mb-1">
                    &larr; Back to Leads
                </a>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 truncate">{{ $lead->name }}</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $lead->stage->badgeClasses() }}">
                        {{ $lead->stage->label() }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ $lead->business_name ?: 'No business name yet' }} &bull;
                    <span class="font-mono">{{ $lead->phone }}</span>
                    @if ($normalizedPhone)
                        <span class="text-slate-400">(wa.me/{{ $normalizedPhone }})</span>
                    @endif
                </p>
            </div>

            <!-- Quick Stage Switcher -->
            <div class="flex items-center gap-2 flex-wrap">
                <form method="POST" action="{{ route('super-admin.leads.stage', $lead) }}" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <label for="quick-stage" class="text-xs font-medium text-slate-500">Stage:</label>
                    <select
                        id="quick-stage"
                        name="stage"
                        @change="onStageSelectChange($event)"
                        class="rounded-lg border-slate-200 text-xs font-semibold py-2 pl-3 pr-8 text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        @foreach ($stages as $stage)
                            <option value="{{ $stage->value }}" @selected($lead->stage === $stage)>
                                {{ $stage->label() }}
                            </option>
                        @endforeach
                    </select>
                </form>

                <form
                    method="POST"
                    action="{{ route('super-admin.leads.destroy', $lead) }}"
                    onsubmit="return confirm('Permanently delete this lead and all its activity history? This cannot be undone.');"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="px-3 py-2 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition cursor-pointer"
                    >
                        Delete Lead
                    </button>
                </form>
            </div>
        </div>

        <!-- Tip Banner -->
        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-center gap-2.5">
            <span class="text-base leading-none">💡</span>
            <span><strong>Tip:</strong> Ask for payment (or part-payment) before doing the full setup.</span>
        </div>

        <!-- Main Grid: Templates & Follow-Up first on mobile, 2 columns on desktop -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Right / Top on Mobile: Follow-Up + Script Templates Panel -->
            <div class="lg:col-span-7 space-y-5 order-1 lg:order-2">
                <!-- Next Follow-Up Card -->
                <div class="rounded-xl bg-white border {{ $lead->isOverdue() ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }} shadow-xs p-4 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Next Follow-Up</h2>
                            <p class="text-xs mt-0.5 {{ $lead->isOverdue() ? 'text-rose-700 font-semibold' : 'text-slate-500' }}">
                                @if ($lead->next_follow_up_at)
                                    {{ $lead->isOverdue() ? 'Overdue — ' : 'Scheduled for ' }}{{ $lead->next_follow_up_at->format('D, M j, Y \a\t g:ia') }}
                                @else
                                    No follow-up scheduled yet
                                @endif
                            </p>
                        </div>

                        <!-- Quick Follow-Up Buttons -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @foreach (['1_day' => '+1 day', '2_days' => '+2 days', '1_week' => '+1 week'] as $presetKey => $presetLabel)
                                <form method="POST" action="{{ route('super-admin.leads.follow-up', $lead) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="preset" value="{{ $presetKey }}">
                                    <button
                                        type="submit"
                                        class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold transition cursor-pointer"
                                    >
                                        {{ $presetLabel }}
                                    </button>
                                </form>
                            @endforeach

                            @if ($lead->next_follow_up_at)
                                <form method="POST" action="{{ route('super-admin.leads.follow-up', $lead) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="preset" value="clear">
                                    <button
                                        type="submit"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-medium transition cursor-pointer"
                                    >
                                        Clear
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <!-- Custom Date Picker -->
                    <form method="POST" action="{{ route('super-admin.leads.follow-up', $lead) }}" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <input
                            type="datetime-local"
                            name="next_follow_up_at"
                            value="{{ $lead->next_follow_up_at?->format('Y-m-d\TH:i') }}"
                            class="flex-1 rounded-lg border-slate-200 text-xs py-1.5 px-2.5 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                        <button
                            type="submit"
                            class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer"
                        >
                            Set Date
                        </button>
                    </form>
                </div>

                <!-- WhatsApp Script Templates Panel -->
                <div class="rounded-xl bg-white border border-slate-200 shadow-xs p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">WhatsApp Script Templates</h2>
                            <p class="text-[11px] text-slate-500">Tap Copy or open directly in WhatsApp (manual send). Empty placeholders stay visible.</p>
                        </div>
                        <a href="{{ route('super-admin.lead-templates.index') }}" class="text-xs font-medium text-indigo-600 hover:underline shrink-0">
                            Edit Scripts
                        </a>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="tpl in templates" :key="tpl.id">
                            <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="font-semibold text-xs text-slate-900" x-text="tpl.title"></div>
                                    <span class="text-[10px] font-mono text-slate-400" x-text="tpl.step_key"></span>
                                </div>

                                <p class="text-xs text-slate-700 whitespace-pre-line leading-relaxed bg-white p-2.5 rounded-lg border border-slate-100" x-text="tpl.rendered"></p>

                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="copyTemplate(tpl)"
                                        class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                                        :class="copiedId === tpl.id ? 'bg-emerald-600 text-white' : 'bg-slate-900 hover:bg-slate-800 text-white'"
                                    >
                                        <span x-text="copiedId === tpl.id ? 'Copied ✓' : 'Copy'"></span>
                                    </button>

                                    <a
                                        :href="tpl.whatsapp_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        @click="logCopiedActivity(tpl)"
                                        class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition"
                                    >
                                        <span>Open WhatsApp &nearr;</span>
                                    </a>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Left / Bottom on Mobile: Lead Details Form + Activity Timeline -->
            <div class="lg:col-span-5 space-y-5 order-2 lg:order-1">
                <!-- Editable Lead Details -->
                <form method="POST" action="{{ route('super-admin.leads.update', $lead) }}" class="rounded-xl bg-white border border-slate-200 shadow-xs p-4 space-y-3.5 text-xs">
                    @csrf
                    @method('PUT')

                    <h2 class="text-sm font-bold text-slate-900">Lead Details</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Name *</label>
                            <input type="text" name="name" value="{{ old('name', $lead->name) }}" required class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Phone *</label>
                            <input type="tel" name="phone" value="{{ old('phone', $lead->phone) }}" required class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Business Name</label>
                            <input type="text" name="business_name" value="{{ old('business_name', $lead->business_name) }}" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Source</label>
                            <input type="text" name="source" value="{{ old('source', $lead->source) }}" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Stage</label>
                            <select name="stage" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($stages as $stage)
                                    <option value="{{ $stage->value }}" @selected(old('stage', $lead->stage->value) === $stage->value)>{{ $stage->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Tool They Used</label>
                            <input type="text" name="tool_they_used" value="{{ old('tool_they_used', $lead->tool_they_used) }}" placeholder="e.g. Bumpa" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Price Quoted (₦)</label>
                            <input type="number" name="price_quoted" value="{{ old('price_quoted', $lead->price_quoted) }}" min="0" required class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Amount Paid (₦)</label>
                            <input type="number" name="amount_paid" value="{{ old('amount_paid', $lead->amount_paid) }}" min="0" required class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Pain Point</label>
                        <textarea name="pain_point" rows="2" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">{{ old('pain_point', $lead->pain_point) }}</textarea>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Next Follow-Up Date</label>
                        <input type="datetime-local" name="next_follow_up_at" value="{{ old('next_follow_up_at', $lead->next_follow_up_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Notes</label>
                        <textarea name="notes" rows="3" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes', $lead->notes) }}</textarea>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        Save Changes
                    </button>
                </form>

                <!-- Activity Timeline -->
                <div class="rounded-xl bg-white border border-slate-200 shadow-xs p-4 space-y-4">
                    <h2 class="text-sm font-bold text-slate-900">Activity Timeline</h2>

                    <!-- Add Note Form -->
                    <form method="POST" action="{{ route('super-admin.leads.notes.store', $lead) }}" class="flex gap-2">
                        @csrf
                        <input
                            type="text"
                            name="body"
                            required
                            placeholder="Log a quick note..."
                            class="flex-1 rounded-lg border-slate-200 text-xs py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                        <button
                            type="submit"
                            class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer shrink-0"
                        >
                            Add Note
                        </button>
                    </form>

                    <!-- Timeline Items -->
                    <div class="space-y-2.5 max-h-96 overflow-y-auto pr-1">
                        <template x-if="activities.length === 0">
                            <p class="text-xs text-slate-400 text-center py-4">No activity recorded yet.</p>
                        </template>

                        <template x-for="item in activities" :key="item.id">
                            <div class="p-3 rounded-lg bg-slate-50 border border-slate-100 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                                        :class="activityBadgeClass(item.type)"
                                        x-text="item.type_label"
                                    ></span>
                                    <span class="text-[10px] text-slate-400" x-text="item.created_at_human"></span>
                                </div>
                                <p class="text-xs text-slate-700 whitespace-pre-line" x-text="item.body"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Paid Amount Prompt Modal -->
        <div
            x-show="paidModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
            style="display: none;"
        >
            <div @click.outside="paidModalOpen = false; document.getElementById('quick-stage').value = currentStage;" class="w-full max-w-sm bg-white rounded-2xl shadow-xl border border-slate-200 p-5 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Record Payment &amp; Mark Paid</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Enter the amount paid. Renewal reminder will automatically be set 7 days before the 2-month mark.
                    </p>
                </div>

                <form method="POST" action="{{ route('super-admin.leads.stage', $lead) }}" class="space-y-3.5">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="stage" value="paid">

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Amount Paid (₦) *</label>
                        <input
                            type="number"
                            name="amount_paid"
                            x-model="paidAmount"
                            min="0"
                            required
                            class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button
                            type="button"
                            @click="paidModalOpen = false; document.getElementById('quick-stage').value = currentStage;"
                            class="px-3.5 py-2 rounded-lg border border-slate-200 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer"
                        >
                            Confirm Paid
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-super-admin-layout>
