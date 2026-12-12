<x-admin-layout>
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900">
                    Best Clicks
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    See which products get the most clicks from WhatsApp and your website.
                </p>
            </div>
            <a
                href="{{ route('admin.products.index') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-xs transition self-start sm:self-auto"
            >
                &larr; Back to Products
            </a>
        </div>

        <!-- Simple 4-Card Summary -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-emerald-200/80 p-4 sm:p-5 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">WhatsApp Clicks</div>
                <div class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 mt-1.5">{{ number_format($totalWhatsappClicks) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">People from WhatsApp</div>
            </div>

            <div class="bg-white rounded-2xl border border-indigo-200/80 p-4 sm:p-5 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">Website Clicks</div>
                <div class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 mt-1.5">{{ number_format($totalWebsiteClicks) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">People on your website</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Most Clicked</div>
                <div class="font-bold text-sm text-slate-900 mt-1.5 truncate">
                    {{ $topClickedProduct ? $topClickedProduct['product']->name : 'None yet' }}
                </div>
                <div class="text-[11px] text-indigo-600 font-semibold mt-1">
                    {{ $topClickedProduct ? number_format($topClickedProduct['clicks']).' clicks' : '0 clicks' }}
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Best Selling</div>
                <div class="font-bold text-sm text-slate-900 mt-1.5 truncate">
                    {{ $topSellingProduct ? $topSellingProduct['product']->name : 'None yet' }}
                </div>
                <div class="text-[11px] text-emerald-600 font-semibold mt-1">
                    {{ $topSellingProduct ? number_format($topSellingProduct['units_sold']).' sold' : '0 sold' }}
                </div>
            </div>
        </div>

        <!-- Top Products to Post -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-xs space-y-4">
            <div>
                <h2 class="font-display font-bold text-base sm:text-lg text-slate-900">Top Products to Post</h2>
                <p class="text-xs text-slate-500 mt-0.5">Your most popular items right now. Tap to post on WhatsApp.</p>
            </div>

            @if ($suggestedProducts->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($suggestedProducts as $index => $row)
                        @php
                            $prod = $row['product'];
                            $productUrl = route('products.show', $prod->slug);
                            $waShareUrl = route('products.show', ['slug' => $prod->slug, 'ref' => 'wa']);
                            $priceLabel = '₦'.number_format($prod->base_price, 0);
                        @endphp
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 flex flex-col justify-between space-y-4">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-indigo-50 text-indigo-700">
                                        #{{ $index + 1 }} &bull; {{ $row['suggestion_label'] }}
                                    </span>
                                    <span class="text-xs font-extrabold text-slate-900">{{ $priceLabel }}</span>
                                </div>

                                <div class="flex items-center gap-3">
                                    @if ($prod->featured_image_url)
                                        <img src="{{ $prod->featured_image_url }}" alt="{{ $prod->name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-12 h-12 rounded-xl bg-slate-200/70 flex items-center justify-center text-slate-400 text-[10px] font-bold shrink-0">
                                            No Photo
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-display font-bold text-base text-slate-900 truncate">{{ $prod->name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ number_format($row['clicks']) }} total clicks</div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-2 text-center pt-1">
                                    <div class="rounded-xl bg-emerald-50 px-2 py-1.5">
                                        <div class="font-extrabold text-sm text-emerald-700">{{ number_format($row['whatsapp_clicks']) }}</div>
                                        <div class="text-[10px] font-semibold text-emerald-700/80">WhatsApp</div>
                                    </div>
                                    <div class="rounded-xl bg-indigo-50 px-2 py-1.5">
                                        <div class="font-extrabold text-sm text-indigo-700">{{ number_format($row['website_clicks']) }}</div>
                                        <div class="text-[10px] font-semibold text-indigo-700/80">Website</div>
                                    </div>
                                    <div class="rounded-xl bg-slate-100 px-2 py-1.5">
                                        <div class="font-extrabold text-sm text-slate-800">{{ number_format($row['units_sold']) }}</div>
                                        <div class="text-[10px] font-semibold text-slate-500">Sold</div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-2 border-t border-slate-200/70">
                                <button
                                    type="button"
                                    onclick="window.shareProductToWhatsApp({{ \Illuminate\Support\Js::from($prod->name) }}, {{ \Illuminate\Support\Js::from($priceLabel) }}, {{ \Illuminate\Support\Js::from($productUrl) }}, {{ \Illuminate\Support\Js::from($prod->featured_image_url) }})"
                                    class="flex-1 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-xs font-bold text-white transition cursor-pointer text-center"
                                >
                                    Post to WhatsApp
                                </button>
                                <button
                                    type="button"
                                    onclick="navigator.clipboard?.writeText('{{ $waShareUrl }}'); this.textContent = 'Copied!'; setTimeout(() => this.textContent = 'Copy Link', 1500);"
                                    class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-slate-400 text-xs font-bold text-slate-700 transition cursor-pointer"
                                >
                                    Copy Link
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-xs text-slate-400 py-4">Add products to see your top clicks here.</div>
            @endif
        </div>

        <!-- Simple Product List -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-slate-900">All Products</h2>
                <span class="text-xs text-slate-400">Most popular first</span>
            </div>

            <!-- Mobile Cards -->
            <div class="divide-y divide-slate-100 md:hidden">
                @forelse ($products as $row)
                    @php
                        $prod = $row['product'];
                        $productUrl = route('products.show', $prod->slug);
                        $priceLabel = '₦'.number_format($prod->base_price, 0);
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($prod->featured_image_url)
                                    <img src="{{ $prod->featured_image_url }}" alt="{{ $prod->name }}" class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0">
                                @endif
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-slate-900 truncate">{{ $prod->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $priceLabel }}</div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold shrink-0">
                                {{ $row['suggestion_label'] }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2 text-xs">
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold">
                                WhatsApp: {{ number_format($row['whatsapp_clicks']) }}
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-bold">
                                Website: {{ number_format($row['website_clicks']) }}
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-bold">
                                {{ number_format($row['units_sold']) }} sold
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                onclick="window.shareProductToWhatsApp({{ \Illuminate\Support\Js::from($prod->name) }}, {{ \Illuminate\Support\Js::from($priceLabel) }}, {{ \Illuminate\Support\Js::from($productUrl) }}, {{ \Illuminate\Support\Js::from($prod->featured_image_url) }})"
                                class="flex-1 px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-xs font-bold text-white text-center cursor-pointer"
                            >
                                Post to WhatsApp
                            </button>
                            <a href="{{ $productUrl }}" target="_blank" class="px-3 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">
                                View
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center text-xs text-slate-400">No products found.</div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Product</th>
                            <th class="px-4 py-3">WhatsApp Clicks</th>
                            <th class="px-4 py-3">Website Clicks</th>
                            <th class="px-4 py-3">Sold</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($products as $row)
                            @php
                                $prod = $row['product'];
                                $productUrl = route('products.show', $prod->slug);
                                $priceLabel = '₦'.number_format($prod->base_price, 0);
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if ($prod->featured_image_url)
                                            <img src="{{ $prod->featured_image_url }}" alt="{{ $prod->name }}" class="w-9 h-9 rounded-lg object-cover border border-slate-200 shrink-0">
                                        @endif
                                        <div>
                                            <div class="font-bold text-slate-900">{{ $prod->name }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $priceLabel }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold">
                                        {{ number_format($row['whatsapp_clicks']) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-bold">
                                        {{ number_format($row['website_clicks']) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 font-bold text-slate-800">{{ number_format($row['units_sold']) }}</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    <button
                                        type="button"
                                        onclick="window.shareProductToWhatsApp({{ \Illuminate\Support\Js::from($prod->name) }}, {{ \Illuminate\Support\Js::from($priceLabel) }}, {{ \Illuminate\Support\Js::from($productUrl) }}, {{ \Illuminate\Support\Js::from($prod->featured_image_url) }})"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold cursor-pointer transition"
                                    >
                                        Post to WhatsApp
                                    </button>
                                    <a href="{{ $productUrl }}" target="_blank" class="text-indigo-600 hover:underline font-semibold">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-slate-400">No products found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('partials.whatsapp-share-script')
</x-admin-layout>
