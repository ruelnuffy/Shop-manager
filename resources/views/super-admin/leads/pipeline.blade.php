<x-super-admin-layout title="Leads Pipeline">
    <div
        x-data="{
            draggingLeadId: null,
            draggingFromStage: null,
            dragOverStage: null,
            paidModalOpen: false,
            pendingLeadId: null,
            pendingAmount: 5000,
            toastMessage: '',
            csrfToken: '{{ csrf_token() }}',

            startDrag(leadId, stage) {
                this.draggingLeadId = leadId;
                this.draggingFromStage = stage;
            },

            async dropOnStage(targetStage) {
                this.dragOverStage = null;
                if (!this.draggingLeadId || this.draggingFromStage === targetStage) {
                    this.draggingLeadId = null;
                    return;
                }

                const leadId = this.draggingLeadId;
                const cardEl = document.querySelector(`[data-lead-id='${leadId}']`);
                const quoted = cardEl ? parseInt(cardEl.dataset.priceQuoted || '5000', 10) : 5000;

                this.draggingLeadId = null;

                if (targetStage === 'paid') {
                    this.pendingLeadId = leadId;
                    this.pendingAmount = quoted;
                    this.paidModalOpen = true;
                    return;
                }

                await this.commitStageChange(leadId, targetStage, null);
            },

            async onCardStageSelect(leadId, targetStage, priceQuoted) {
                if (targetStage === 'paid') {
                    this.pendingLeadId = leadId;
                    this.pendingAmount = priceQuoted;
                    this.paidModalOpen = true;
                    return;
                }
                await this.commitStageChange(leadId, targetStage, null);
            },

            async confirmPaidMove() {
                if (!this.pendingLeadId) return;
                const leadId = this.pendingLeadId;
                const amount = parseInt(this.pendingAmount || '0', 10);
                this.paidModalOpen = false;
                this.pendingLeadId = null;
                await this.commitStageChange(leadId, 'paid', amount);
            },

            async commitStageChange(leadId, stage, amountPaid) {
                try {
                    const payload = { stage };
                    if (amountPaid !== null) {
                        payload.amount_paid = amountPaid;
                    }

                    const res = await fetch(`/super-admin/leads/${leadId}/stage`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify(payload),
                    });

                    if (!res.ok) {
                        throw new Error('Failed to update stage');
                    }

                    const data = await res.json();
                    const cardEl = document.querySelector(`[data-lead-id='${leadId}']`);
                    const targetCol = document.querySelector(`[data-stage-list='${stage}']`);

                    if (cardEl && targetCol) {
                        cardEl.dataset.stage = stage;
                        const selectEl = cardEl.querySelector('select');
                        if (selectEl) selectEl.value = stage;
                        targetCol.prepend(cardEl);
                        this.refreshColumnCounts();
                    }

                    this.toastMessage = `Moved to ${data.lead.stage_label}`;
                    setTimeout(() => { this.toastMessage = ''; }, 2400);
                } catch (e) {
                    console.error(e);
                    window.location.reload();
                }
            },

            refreshColumnCounts() {
                document.querySelectorAll('[data-stage-list]').forEach((listEl) => {
                    const stage = listEl.dataset.stageList;
                    const countEl = document.querySelector(`[data-stage-count='${stage}']`);
                    if (countEl) {
                        countEl.textContent = listEl.querySelectorAll('[data-lead-id]').length;
                    }
                });
            }
        }"
        class="space-y-5"
    >
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Leads Pipeline</h1>
                <p class="text-xs text-slate-500 mt-0.5">Drag cards across stages (or use the stage dropdown on mobile)</p>
            </div>

            <form method="GET" action="{{ route('super-admin.leads.pipeline') }}" class="flex items-center gap-2">
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Filter leads..."
                    class="rounded-lg border-slate-200 text-xs py-2 px-3 w-48 sm:w-56 focus:border-indigo-500 focus:ring-indigo-500"
                >
                <button type="submit" class="px-3 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                    Filter
                </button>
            </form>
        </div>

        <!-- Sub-navigation -->
        @include('super-admin.leads._subnav', ['dueTodayCount' => $dueTodayCount])

        <!-- Live Toast -->
        <div
            x-show="toastMessage !== ''"
            x-transition
            class="fixed bottom-5 right-5 z-50 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-lg"
            style="display: none;"
            x-text="toastMessage"
        ></div>

        <!-- Kanban Columns -->
        <div class="flex gap-3.5 overflow-x-auto pb-4 -mx-2 px-2">
            @foreach ($stages as $stage)
                @php
                    $stageLeads = $leadsByStage[$stage->value] ?? collect();
                @endphp
                <div
                    @dragover.prevent="dragOverStage = '{{ $stage->value }}'"
                    @dragleave="if (dragOverStage === '{{ $stage->value }}') dragOverStage = null"
                    @drop.prevent="dropOnStage('{{ $stage->value }}')"
                    :class="dragOverStage === '{{ $stage->value }}' ? 'ring-2 ring-indigo-500 bg-indigo-50/40' : 'bg-slate-100/80'"
                    class="w-72 shrink-0 rounded-xl border border-slate-200 border-t-4 {{ $stage->columnHeaderClasses() }} flex flex-col max-h-[75vh] transition"
                >
                    <div class="p-3 flex items-center justify-between border-b border-slate-200/70">
                        <span class="text-xs font-bold text-slate-800">{{ $stage->label() }}</span>
                        <span
                            data-stage-count="{{ $stage->value }}"
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white text-slate-700 border border-slate-200"
                        >
                            {{ $stageLeads->count() }}
                        </span>
                    </div>

                    <div
                        data-stage-list="{{ $stage->value }}"
                        class="p-2.5 space-y-2.5 overflow-y-auto flex-1 min-h-[120px]"
                    >
                        @foreach ($stageLeads as $lead)
                            @php
                                $overdue = $lead->isOverdue();
                            @endphp
                            <div
                                draggable="true"
                                data-lead-id="{{ $lead->id }}"
                                data-stage="{{ $stage->value }}"
                                data-price-quoted="{{ $lead->price_quoted }}"
                                @dragstart="startDrag({{ $lead->id }}, $el.dataset.stage)"
                                class="p-3 rounded-xl bg-white border {{ $overdue ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }} shadow-xs space-y-2 cursor-grab active:cursor-grabbing hover:border-indigo-300 transition"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <a href="{{ route('super-admin.leads.show', $lead) }}" class="font-semibold text-xs text-slate-900 hover:text-indigo-600 leading-snug">
                                        {{ $lead->name }}
                                    </a>
                                    <span class="text-[11px] font-semibold {{ $lead->amount_paid > 0 ? 'text-emerald-700' : 'text-slate-600' }} shrink-0">
                                        ₦{{ number_format($lead->amount_paid > 0 ? $lead->amount_paid : $lead->price_quoted) }}
                                    </span>
                                </div>

                                <div class="text-[11px] text-slate-500 truncate">
                                    {{ $lead->business_name ?: $lead->phone }}
                                </div>

                                @if ($lead->next_follow_up_at)
                                    <div class="text-[10px] {{ $overdue ? 'text-rose-700 font-bold' : 'text-slate-500' }}">
                                        {{ $overdue ? 'Overdue: ' : 'Due: ' }}{{ $lead->next_follow_up_at->format('M j, g:ia') }}
                                    </div>
                                @endif

                                <!-- Mobile-friendly stage move dropdown -->
                                <div class="pt-1 border-t border-slate-100 flex items-center justify-between gap-2">
                                    <select
                                        aria-label="Move stage for {{ $lead->name }}"
                                        @change="onCardStageSelect({{ $lead->id }}, $event.target.value, {{ $lead->price_quoted }})"
                                        class="w-full rounded-md border-slate-200 text-[11px] py-1 px-2 text-slate-700 focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        @foreach ($stages as $optStage)
                                            <option value="{{ $optStage->value }}" @selected($lead->stage === $optStage)>
                                                {{ $optStage->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <a href="{{ route('super-admin.leads.show', $lead) }}" class="text-[11px] font-semibold text-indigo-600 shrink-0 hover:underline">
                                        Open
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Paid Amount Prompt Modal -->
        <div
            x-show="paidModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
            style="display: none;"
        >
            <div @click.outside="paidModalOpen = false; pendingLeadId = null;" class="w-full max-w-sm bg-white rounded-2xl shadow-xl border border-slate-200 p-5 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Record Payment Amount</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Moving to Paid sets a renewal reminder 7 days before the 2-month mark.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Amount Paid (₦) *</label>
                    <input
                        type="number"
                        x-model="pendingAmount"
                        min="0"
                        class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="paidModalOpen = false; pendingLeadId = null; window.location.reload();"
                        class="px-3.5 py-2 rounded-lg border border-slate-200 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="confirmPaidMove()"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer"
                    >
                        Save &amp; Move to Paid
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-super-admin-layout>
