<x-admin-layout>
    <div class="max-w-5xl mx-auto space-y-8" x-data="{ cycle: '{{ request('cycle', data_get($tenant?->settings, 'subscription.billing_cycle', 'monthly')) === 'annual' ? 'annual' : 'monthly' }}' }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Subscription &amp; Billing</span>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 mt-1">
                    Choose or Renew Your Plan
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Instant activation via Paystack (Card, Bank Transfer, or USSD). Cancel anytime.
                </p>
            </div>

            <div class="inline-flex items-center p-1 rounded-full bg-white border border-slate-200 shadow-xs self-start">
                <button
                    type="button"
                    @click="cycle = 'monthly'"
                    :class="cycle === 'monthly' ? 'bg-blue-600 text-white font-bold' : 'text-slate-600 font-semibold'"
                    class="px-4 py-1.5 rounded-full text-xs transition cursor-pointer"
                >
                    Monthly
                </button>
                <button
                    type="button"
                    @click="cycle = 'annual'"
                    :class="cycle === 'annual' ? 'bg-blue-600 text-white font-bold' : 'text-slate-600 font-semibold'"
                    class="px-4 py-1.5 rounded-full text-xs transition flex items-center gap-1.5 cursor-pointer"
                >
                    <span>Annually</span>
                    <span class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">-20%</span>
                </button>
            </div>
        </div>

        @if ($tenant)
            <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Current Store Status</div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="text-lg font-extrabold text-slate-900 capitalize">{{ $tenant->plan ?? 'Starter' }} Plan</span>
                        @if ($tenant->isActive())
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold uppercase">Active</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold uppercase">Pending Payment</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500">
                        @if ($tenant->isActive() && $tenant->subscription_expires_at)
                            Active until <strong class="text-slate-800">{{ $tenant->subscription_expires_at->format('M j, Y') }}</strong>.
                        @else
                            Complete payment below to unlock POS, online storefront, products, stock, and analytics immediately.
                        @endif
                    </p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @php
                $cardFeatures = [
                    'starter' => [
                        'subtitle' => 'For small & solo shops',
                        'items' => [
                            'POS & online storefront',
                            'Up to 150 products & 2 staff logins',
                            '58mm Bluetooth slip printing',
                            'Cash + transfer split pay',
                            'Daily sales totals & WhatsApp receipts',
                        ],
                    ],
                    'pro' => [
                        'subtitle' => 'For growing shops',
                        'popular' => true,
                        'items' => [
                            'Everything in Starter',
                            'Unlimited products & staff',
                            'Product click & time analytics',
                            'Paper receipt scanning (OCR)',
                            'Share to WhatsApp Status',
                        ],
                    ],
                    'enterprise' => [
                        'subtitle' => 'For multiple branches',
                        'items' => [
                            'Everything in Pro',
                            'Up to 5 shop branches',
                            'Shared stock & staff payroll',
                            'Custom domain & priority support',
                        ],
                    ],
                ];
            @endphp

            @foreach (['starter', 'pro', 'enterprise'] as $planKey)
                @php
                    $planInfo = $plans[$planKey] ?? null;
                    $meta = $cardFeatures[$planKey];
                    $isPopular = ! empty($meta['popular']);
                @endphp
                @if ($planInfo)
                    <div class="bg-white rounded-3xl p-7 flex flex-col justify-between space-y-6 {{ $isPopular ? 'border-2 border-blue-600 shadow-xl shadow-blue-600/10 relative' : 'border border-slate-200 shadow-sm' }}">
                        @if ($isPopular)
                            <span class="absolute -top-3 left-1/2 -translate-x-1/2 px-3 py-0.5 rounded-full bg-blue-600 text-white text-[10px] font-extrabold uppercase tracking-wider">Popular</span>
                        @endif

                        <div class="space-y-5">
                            <div>
                                <h2 class="font-display font-bold text-xl text-slate-900">{{ $planInfo['name'] }}</h2>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $meta['subtitle'] }}</p>
                            </div>

                            <div>
                                <div class="font-display font-extrabold text-3xl {{ $isPopular ? 'text-blue-600' : 'text-slate-950' }}" x-text="cycle === 'annual' ? '{{ $planInfo['annual']['display'] }}' : '{{ $planInfo['monthly']['display'] }}'">
                                    {{ $planInfo['monthly']['display'] }}
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1" x-text="cycle === 'annual' ? 'Save 20% with annual billing' : 'Billed monthly • cancel anytime'">
                                    Billed monthly • cancel anytime
                                </p>
                            </div>

                            <ul class="space-y-2.5 text-xs text-slate-600">
                                @foreach ($meta['items'] as $feature)
                                    <li class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 {{ $isPopular ? 'text-blue-600' : 'text-emerald-600' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <form method="POST" action="{{ route('admin.billing.checkout') }}">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $planKey }}">
                            <input type="hidden" name="billing_cycle" :value="cycle">
                            <button
                                type="submit"
                                class="w-full py-3 rounded-full font-bold text-xs uppercase tracking-wider transition cursor-pointer {{ $isPopular ? 'bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/20' : 'bg-slate-900 hover:bg-slate-800 text-white' }}"
                            >
                                Pay with Paystack &rarr;
                            </button>
                        </form>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</x-admin-layout>
