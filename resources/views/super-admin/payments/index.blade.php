<x-super-admin-layout title="Paid Subscribers">
    @php
        $planPrices = [
            'starter' => ['monthly' => 5000, 'annual' => 48000],
            'pro' => ['monthly' => 10000, 'annual' => 96000],
            'enterprise' => ['monthly' => 25000, 'annual' => 240000],
            'standard' => ['monthly' => 0, 'annual' => 0],
        ];
        $currentChannel = request('channel', 'all');
    @endphp

    <div
        x-data="{
            addModalOpen: {{ $errors->any() ? 'true' : 'false' }},
            tenants: {{ Js::from($tenantOptions) }},
            planPrices: {{ Js::from($planPrices) }},
            form: {
                tenant_id: '{{ old('tenant_id', '') }}',
                payer_name: '{{ addslashes((string) old('payer_name', '')) }}',
                payer_email: '{{ addslashes((string) old('payer_email', '')) }}',
                payer_phone: '{{ addslashes((string) old('payer_phone', '')) }}',
                payment_channel: '{{ old('payment_channel', 'whatsapp') }}',
                plan: '{{ old('plan', 'starter') }}',
                billing_cycle: '{{ old('billing_cycle', 'monthly') }}',
                amount: '{{ old('amount', '5000') }}',
                paid_at: '{{ old('paid_at', now()->format('Y-m-d')) }}',
                reference: '{{ addslashes((string) old('reference', '')) }}',
                notes: '{{ addslashes((string) old('notes', '')) }}',
                activate_store: true
            },
            syncFromTenant() {
                const selected = this.tenants.find((t) => String(t.id) === String(this.form.tenant_id));
                if (!selected) {
                    return;
                }
                this.form.payer_name = selected.owner_name || selected.name;
                this.form.payer_email = selected.owner_email || '';
                this.form.payer_phone = selected.owner_phone || '';
                this.form.plan = selected.plan || 'starter';
                this.syncAmount();
            },
            syncAmount() {
                const tier = this.planPrices[this.form.plan];
                if (tier && tier[this.form.billing_cycle] !== undefined) {
                    this.form.amount = tier[this.form.billing_cycle];
                }
            }
        }"
        class="space-y-6"
    >
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Paid Subscribers &amp; Service Payments</h1>
                <p class="text-xs text-slate-500 mt-0.5">Track everyone who actually paid for the service via Paystack or directly on WhatsApp</p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('super-admin.users.index') }}"
                    class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition shadow-xs"
                >
                    Platform Users
                </a>

                <button
                    type="button"
                    @click="addModalOpen = true"
                    class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition shadow-xs flex items-center gap-1.5 cursor-pointer shrink-0"
                >
                    <span>+ Add Paid Customer</span>
                </button>
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Total Collected</span>
                    <div class="text-2xl font-extrabold text-slate-900 mt-1">₦{{ number_format($totalRevenue, 2) }}</div>
                    <span class="text-[11px] text-slate-400 mt-0.5 block">{{ number_format($totalPaymentsCount) }} recorded payment{{ $totalPaymentsCount === 1 ? '' : 's' }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-indigo-600 uppercase tracking-wider block">Paid via Paystack</span>
                    <div class="text-2xl font-extrabold text-slate-900 mt-1">₦{{ number_format($paystackRevenue, 2) }}</div>
                    <span class="text-[11px] text-indigo-600 font-medium mt-0.5 block">{{ number_format($paystackCount) }} payment{{ $paystackCount === 1 ? '' : 's' }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-emerald-600 uppercase tracking-wider block">Paid via WhatsApp</span>
                    <div class="text-2xl font-extrabold text-slate-900 mt-1">₦{{ number_format($whatsappRevenue, 2) }}</div>
                    <span class="text-[11px] text-emerald-600 font-medium mt-0.5 block">{{ number_format($whatsappCount) }} payment{{ $whatsappCount === 1 ? '' : 's' }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-amber-600 uppercase tracking-wider block">Total Paid Entries</span>
                    <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($totalPaymentsCount) }}</div>
                    <span class="text-[11px] text-slate-400 mt-0.5 block">Auto + manual records</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </div>
            </div>
        </div>

        <!-- Channel Filter Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <a
                href="{{ route('super-admin.payments.index', array_merge(request()->except(['page', 'channel']), ['channel' => 'all'])) }}"
                class="px-4 py-2 rounded-xl text-xs font-semibold transition whitespace-nowrap {{ $currentChannel === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80' }}"
            >
                All Payments ({{ $totalPaymentsCount }})
            </a>

            <a
                href="{{ route('super-admin.payments.index', array_merge(request()->except(['page', 'channel']), ['channel' => 'paystack'])) }}"
                class="px-4 py-2 rounded-xl text-xs font-semibold transition whitespace-nowrap flex items-center gap-1.5 {{ $currentChannel === 'paystack' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-indigo-700 hover:bg-indigo-50 border border-indigo-200' }}"
            >
                <span class="w-1.5 h-1.5 rounded-full {{ $currentChannel === 'paystack' ? 'bg-white' : 'bg-indigo-500' }}"></span>
                <span>Paystack ({{ $paystackCount }})</span>
            </a>

            <a
                href="{{ route('super-admin.payments.index', array_merge(request()->except(['page', 'channel']), ['channel' => 'whatsapp'])) }}"
                class="px-4 py-2 rounded-xl text-xs font-semibold transition whitespace-nowrap flex items-center gap-1.5 {{ $currentChannel === 'whatsapp' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white text-emerald-700 hover:bg-emerald-50 border border-emerald-200' }}"
            >
                <span class="w-1.5 h-1.5 rounded-full {{ $currentChannel === 'whatsapp' ? 'bg-white' : 'bg-emerald-500' }}"></span>
                <span>WhatsApp ({{ $whatsappCount }})</span>
            </a>
        </div>

        <!-- Search & Plan Filter Bar -->
        <form method="GET" action="{{ route('super-admin.payments.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-xs flex flex-col md:flex-row items-center gap-3">
            <input type="hidden" name="channel" value="{{ request('channel', 'all') }}">

            <div class="relative flex-1 w-full">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search by payer name, email, phone, store, reference, or notes..."
                    class="w-full pl-10 pr-4 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-900 placeholder-slate-400 focus:outline-none focus:border-indigo-600 focus:bg-white transition"
                />
            </div>

            <div class="flex items-center gap-2.5 w-full md:w-auto">
                <select
                    name="plan"
                    class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:outline-none focus:border-indigo-600"
                    onchange="this.form.submit()"
                >
                    <option value="all" {{ request('plan', 'all') === 'all' ? 'selected' : '' }}>All Plans</option>
                    <option value="starter" {{ request('plan') === 'starter' ? 'selected' : '' }}>Starter</option>
                    <option value="pro" {{ request('plan') === 'pro' ? 'selected' : '' }}>Pro</option>
                    <option value="enterprise" {{ request('plan') === 'enterprise' ? 'selected' : '' }}>Multi-Store</option>
                    <option value="standard" {{ request('plan') === 'standard' ? 'selected' : '' }}>Standard</option>
                </select>

                <button
                    type="submit"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer"
                >
                    Filter
                </button>

                @if (request()->hasAny(['search', 'plan', 'channel']))
                    <a href="{{ route('super-admin.payments.index') }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-700 transition" title="Clear filters">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                @endif
            </div>
        </form>

        <!-- Payments Table -->
        <div class="rounded-2xl bg-white border border-slate-200/90 overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-bold text-[10px] tracking-wider">
                        <tr>
                            <th class="px-6 py-4">Payer &amp; Contact</th>
                            <th class="px-4 py-4">Store</th>
                            <th class="px-4 py-4">Channel</th>
                            <th class="px-4 py-4">Plan &amp; Cycle</th>
                            <th class="px-4 py-4">Amount</th>
                            <th class="px-4 py-4">Reference / Notes</th>
                            <th class="px-4 py-4">Paid Date</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($payments as $payment)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900 text-sm">{{ $payment->payer_name }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono">
                                        @if ($payment->payer_email)
                                            {{ $payment->payer_email }}
                                        @endif
                                        @if ($payment->payer_phone)
                                            @if ($payment->payer_email) &bull; @endif
                                            <span class="text-slate-400">{{ $payment->payer_phone }}</span>
                                        @endif
                                        @if (! $payment->payer_email && ! $payment->payer_phone)
                                            <span class="italic text-slate-400">No contact info</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-4">
                                    @if ($payment->tenant)
                                        <a href="{{ route('super-admin.tenants.show', $payment->tenant) }}" class="font-bold text-slate-900 hover:text-indigo-600 transition">
                                            {{ $payment->tenant->name }}
                                        </a>
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $payment->tenant->slug }}</div>
                                    @else
                                        <span class="text-slate-400 italic">Standalone / Unlinked</span>
                                    @endif
                                </td>

                                <td class="px-4 py-4">
                                    @if ($payment->payment_channel === 'whatsapp')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            WhatsApp
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                            Paystack
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-4">
                                    <div class="font-bold text-slate-800 uppercase text-[11px]">
                                        {{ $payment->plan === 'enterprise' ? 'Multi-Store' : ucfirst($payment->plan) }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 capitalize">{{ $payment->billing_cycle }}</div>
                                </td>

                                <td class="px-4 py-4 font-extrabold text-slate-900">
                                    ₦{{ number_format((float) $payment->amount, 2) }}
                                </td>

                                <td class="px-4 py-4 max-w-xs">
                                    @if ($payment->reference)
                                        <div class="font-mono text-[11px] text-slate-700 truncate" title="{{ $payment->reference }}">{{ $payment->reference }}</div>
                                    @endif
                                    @if ($payment->notes)
                                        <div class="text-[11px] text-slate-500 line-clamp-2">{{ $payment->notes }}</div>
                                    @endif
                                    @if (! $payment->reference && ! $payment->notes)
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>

                                <td class="px-4 py-4 text-[11px] text-slate-500 whitespace-nowrap">
                                    {{ $payment->paid_at ? $payment->paid_at->format('M d, Y') : 'N/A' }}
                                    <div class="text-[10px] text-slate-400">{{ $payment->paid_at ? $payment->paid_at->diffForHumans() : '' }}</div>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <form method="POST" action="{{ route('super-admin.payments.destroy', $payment) }}" class="inline" onsubmit="return confirm('Delete this payment record for {{ addslashes($payment->payer_name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="px-2.5 py-1.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-600 hover:text-white text-xs font-semibold transition cursor-pointer"
                                            title="Delete Payment Record"
                                        >
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No paid subscriber records yet. Click <strong>+ Add Paid Customer</strong> to log a Paystack or WhatsApp payment.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="p-4 border-t border-slate-200 bg-slate-50">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>

        <!-- Add Paid Customer Modal -->
        <div
            x-show="addModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
            style="display: none;"
        >
            <div
                @click.outside="addModalOpen = false"
                class="w-full max-w-xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-base text-slate-900">Record Paid Customer</h3>
                        <p class="text-[11px] text-slate-500">Log a verified service payment from WhatsApp or Paystack</p>
                    </div>
                    <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('super-admin.payments.store') }}" class="p-6 space-y-4 overflow-y-auto">
                    @csrf

                    <!-- Payment Channel Selector -->
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Payment Channel</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label
                                @click="form.payment_channel = 'whatsapp'"
                                :class="form.payment_channel === 'whatsapp' ? 'border-emerald-500 bg-emerald-50 text-emerald-800 ring-1 ring-emerald-500' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                class="flex items-center justify-center gap-2 p-3 rounded-xl border text-xs font-bold cursor-pointer transition"
                            >
                                <input type="radio" name="payment_channel" value="whatsapp" x-model="form.payment_channel" class="sr-only">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Paid on WhatsApp</span>
                            </label>

                            <label
                                @click="form.payment_channel = 'paystack'"
                                :class="form.payment_channel === 'paystack' ? 'border-indigo-500 bg-indigo-50 text-indigo-800 ring-1 ring-indigo-500' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                class="flex items-center justify-center gap-2 p-3 rounded-xl border text-xs font-bold cursor-pointer transition"
                            >
                                <input type="radio" name="payment_channel" value="paystack" x-model="form.payment_channel" class="sr-only">
                                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                <span>Paid via Paystack</span>
                            </label>
                        </div>
                    </div>

                    <!-- Optional Store Link -->
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Link to Existing Store (Optional)</label>
                        <select
                            name="tenant_id"
                            x-model="form.tenant_id"
                            @change="syncFromTenant()"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                        >
                            <option value="">-- Not linked to a store yet (enter manually) --</option>
                            @foreach ($tenantOptions as $tenantOption)
                                <option value="{{ $tenantOption['id'] }}">
                                    {{ $tenantOption['name'] }} ({{ $tenantOption['owner_email'] ?: $tenantOption['slug'] }}) — {{ strtoupper($tenantOption['status']) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Payer Details -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Customer / Payer Name *</label>
                            <input
                                type="text"
                                name="payer_name"
                                x-model="form.payer_name"
                                required
                                placeholder="e.g. Chinedu Okafor"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                            />
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Phone / WhatsApp</label>
                            <input
                                type="text"
                                name="payer_phone"
                                x-model="form.payer_phone"
                                placeholder="e.g. 08012345678"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Email Address</label>
                        <input
                            type="email"
                            name="payer_email"
                            x-model="form.payer_email"
                            placeholder="customer@example.com"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                        />
                    </div>

                    <!-- Plan, Cycle & Amount -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Plan *</label>
                            <select
                                name="plan"
                                x-model="form.plan"
                                @change="syncAmount()"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                            >
                                <option value="starter">Starter</option>
                                <option value="pro">Pro</option>
                                <option value="enterprise">Multi-Store</option>
                                <option value="standard">Standard</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Billing Cycle *</label>
                            <select
                                name="billing_cycle"
                                x-model="form.billing_cycle"
                                @change="syncAmount()"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                            >
                                <option value="monthly">Monthly</option>
                                <option value="annual">Annual</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Amount Paid (₦) *</label>
                            <input
                                type="number"
                                name="amount"
                                x-model="form.amount"
                                step="0.01"
                                min="0"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                            />
                        </div>
                    </div>

                    <!-- Date & Reference -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Payment Date</label>
                            <input
                                type="date"
                                name="paid_at"
                                x-model="form.paid_at"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                            />
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Reference / Receipt ID</label>
                            <input
                                type="text"
                                name="reference"
                                x-model="form.reference"
                                placeholder="Paystack ref or bank/WhatsApp ref"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Notes</label>
                        <textarea
                            name="notes"
                            x-model="form.notes"
                            rows="2"
                            placeholder="Optional note (e.g. Sent transfer receipt on WhatsApp)"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:border-indigo-600"
                        ></textarea>
                    </div>

                    <!-- Activate Store Option -->
                    <div x-show="form.tenant_id !== ''" class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input
                                type="checkbox"
                                name="activate_store"
                                value="1"
                                x-model="form.activate_store"
                                class="mt-0.5 rounded border-emerald-300 text-emerald-600 focus:ring-emerald-500"
                            />
                            <span class="text-xs text-emerald-900">
                                <span class="font-bold block">Activate / renew this store's subscription</span>
                                <span class="text-[11px] text-emerald-700">Sets the store status to Active, updates its plan, and extends expiry by 1 month (or 1 year for annual).</span>
                            </span>
                        </label>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            Save Payment Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-super-admin-layout>
