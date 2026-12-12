<x-admin-layout>
    <div
        x-data="{
            cards: @js($cards),
            csrfToken: '{{ csrf_token() }}',
            markPostedUrl: '{{ route('admin.whatsapp-posts.mark-posted') }}',
            copiedId: null,
            toast: '',

            showToast(msg) {
                this.toast = msg;
                setTimeout(() => { if (this.toast === msg) this.toast = ''; }, 2400);
            },

            async copyCaption(card) {
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(card.caption);
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = card.caption;
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.focus();
                        ta.select();
                        document.execCommand('copy');
                        document.body.removeChild(ta);
                    }
                    this.copiedId = card.id;
                    setTimeout(() => { if (this.copiedId === card.id) this.copiedId = null; }, 2200);
                } catch (e) {
                    console.error('Copy failed', e);
                }
            },

            async postToWhatsApp(card) {
                // Try mobile native share with product image + caption first
                if (navigator.share && card.image_url) {
                    try {
                        const res = await fetch(card.image_url);
                        if (res.ok) {
                            const blob = await res.blob();
                            const ext = (blob.type && blob.type.split('/')[1]) || 'jpg';
                            const file = new File([blob], `${card.slug || 'product'}.${ext}`, { type: blob.type || 'image/jpeg' });
                            if (!navigator.canShare || navigator.canShare({ files: [file] })) {
                                await navigator.share({
                                    files: [file],
                                    text: card.caption,
                                });
                                await this.markAsPosted(card);
                                return;
                            }
                        }
                    } catch (err) {
                        if (err && err.name === 'AbortError') {
                            return;
                        }
                    }
                }

                // Fallback: open WhatsApp with pre-filled caption
                const waUrl = `https://wa.me/?text=${encodeURIComponent(card.caption)}`;
                window.open(waUrl, '_blank', 'noopener,noreferrer');
                await this.markAsPosted(card);
            },

            async markAsPosted(card) {
                card.is_posted = true;
                try {
                    await fetch(this.markPostedUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ product_id: card.id }),
                    });
                    this.showToast('Marked as posted ✓');
                } catch (e) {
                    console.error(e);
                }
            }
        }"
        class="max-w-5xl mx-auto space-y-6"
    >
        <!-- Toast -->
        <div
            x-show="toast !== ''"
            x-transition
            class="fixed bottom-20 md:bottom-6 right-4 z-50 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-lg"
            style="display: none;"
            x-text="toast"
        ></div>

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-extrabold text-2xl text-slate-900">Today's WhatsApp Posts</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Picked automatically for {{ $dailyPost->post_date->format('l, M j') }} &bull; Edit any caption and tap <strong>Post to WhatsApp</strong>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.whatsapp-posts.shuffle') }}">
                    @csrf
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-full bg-white border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-xs transition cursor-pointer"
                    >
                        Shuffle Picks
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.whatsapp-posts.send-email') }}">
                    @csrf
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition cursor-pointer"
                    >
                        Email Me Today's Picks
                    </button>
                </form>
            </div>
        </div>

        @if ($cards->isEmpty())
            <div class="rounded-2xl bg-white border border-slate-200 p-10 text-center space-y-3">
                <div class="text-sm font-bold text-slate-800">No active products to pick yet</div>
                <p class="text-xs text-slate-500">Add active products to your catalog and we'll automatically pick fresh ones for you every day.</p>
                <a href="{{ route('admin.products.index') }}" class="inline-flex items-center px-4 py-2 rounded-full bg-slate-900 text-white text-xs font-bold">
                    Go to Products &rarr;
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <template x-for="card in cards" :key="card.id">
                    <div
                        class="rounded-2xl bg-white border shadow-xs overflow-hidden flex flex-col justify-between transition"
                        :class="card.is_posted ? 'border-emerald-300 ring-1 ring-emerald-200' : 'border-slate-200/80'"
                    >
                        <div>
                            <!-- Product Image + Meta -->
                            <div class="flex gap-3.5 p-4 border-b border-slate-100">
                                <div class="w-20 h-20 rounded-xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200/70">
                                    <template x-if="card.image_url">
                                        <img :src="card.image_url" :alt="card.name" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!card.image_url">
                                        <div class="w-full h-full flex items-center justify-center text-[10px] font-bold text-slate-400">No Image</div>
                                    </template>
                                </div>

                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h2 class="font-bold text-sm text-slate-900 leading-snug" x-text="card.name"></h2>
                                        <span
                                            x-show="card.is_posted"
                                            class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700"
                                            style="display: none;"
                                        >
                                            Posted ✓
                                        </span>
                                    </div>
                                    <div class="text-sm font-extrabold text-emerald-700" x-text="card.price_formatted"></div>
                                    <div class="text-[11px] text-slate-400" x-text="card.stock > 0 ? card.stock + ' in stock' : 'Out of stock'"></div>
                                </div>
                            </div>

                            <!-- Editable Caption -->
                            <div class="p-4 space-y-2">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">WhatsApp Caption</label>
                                <textarea
                                    x-model="card.caption"
                                    rows="5"
                                    class="w-full rounded-xl border-slate-200 text-xs text-slate-800 leading-relaxed focus:border-emerald-500 focus:ring-emerald-500"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="px-4 pb-4 grid grid-cols-2 gap-2.5">
                            <button
                                type="button"
                                @click="copyCaption(card)"
                                class="py-2.5 px-3 rounded-xl text-xs font-bold transition cursor-pointer"
                                :class="copiedId === card.id ? 'bg-slate-900 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-800'"
                            >
                                <span x-text="copiedId === card.id ? 'Copied ✓' : 'Copy Caption'"></span>
                            </button>

                            <button
                                type="button"
                                @click="postToWhatsApp(card)"
                                class="py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer"
                            >
                                Post to WhatsApp &nearr;
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        @endif
    </div>
</x-admin-layout>
