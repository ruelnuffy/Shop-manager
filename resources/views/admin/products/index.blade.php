<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-extrabold text-2xl tracking-tight text-slate-900">
                    Manage Products ({{ $products->total() }})
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">Quickly browse, filter, and edit your store catalog.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.product-analytics.index') }}" class="px-4 py-2 rounded-full bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-bold transition">
                    Best Sellers &rarr;
                </a>
                @if(Auth::user()->isAdmin())
                    <a href="{{ route('admin.products.create') }}" class="px-4 py-2 rounded-full bg-slate-900 text-white hover:bg-indigo-600 text-xs font-bold transition shadow-xs">
                        + Add Product
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    @php
        $productPayloads = $products->getCollection()->mapWithKeys(function ($prod) {
            return [
                $prod->id => [
                    'id' => $prod->id,
                    'name' => $prod->name,
                    'category_id' => (string) ($prod->category_id ?? ''),
                    'base_price' => (float) $prod->base_price,
                    'status' => $prod->status,
                    'description' => (string) ($prod->description ?? ''),
                    'is_featured' => (bool) $prod->is_featured,
                    'image_url' => $prod->featured_image_url ?: ($prod->featured_image ? asset($prod->featured_image) : ''),
                    'update_url' => route('admin.products.update', $prod->id),
                    'full_edit_url' => route('admin.products.edit', $prod->id),
                ],
            ];
        });
    @endphp

    <div
        x-data="{
            productsMap: @js($productPayloads),
            editModalOpen: false,
            editing: {
                id: null,
                name: '',
                category_id: '',
                base_price: 0,
                status: 'active',
                description: '',
                is_featured: false,
                image_url: '',
                update_url: '',
                full_edit_url: '',
            },
            openEdit(id) {
                const item = this.productsMap[id];
                if (!item) return;
                this.editing = { ...item };
                this.editModalOpen = true;
            },
            closeEdit() {
                this.editModalOpen = false;
            }
        }"
        class="space-y-6"
    >
        <!-- Compact Filter Toolbar -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
            <form method="GET" action="{{ route('admin.products.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search products..."
                    class="px-3.5 py-2 bg-slate-100 border-transparent focus:bg-white focus:border-slate-300 focus:ring-0 rounded-xl text-xs"
                >

                <select name="category_id" class="px-3.5 py-2 bg-slate-100 border-transparent focus:bg-white focus:border-slate-300 focus:ring-0 rounded-xl text-xs">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="px-3.5 py-2 bg-slate-100 border-transparent focus:bg-white focus:border-slate-300 focus:ring-0 rounded-xl text-xs">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="w-full py-2 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                        Filter
                    </button>
                    @if(request()->hasAny(['q', 'category_id', 'status']))
                        <a href="{{ route('admin.products.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition" title="Clear filters">
                            &times;
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Products Grid -->
        @if ($products->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center space-y-3">
                <div class="text-sm font-bold text-slate-800">No products found</div>
                <p class="text-xs text-slate-500">Try clearing your filters or add your first product.</p>
                @if(Auth::user()->isAdmin())
                    <a href="{{ route('admin.products.create') }}" class="inline-flex items-center px-4 py-2 rounded-full bg-slate-900 text-white text-xs font-bold">
                        + Add Product
                    </a>
                @endif
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3.5 sm:gap-5">
                @foreach ($products as $prod)
                    @php
                        $stock = $prod->totalStock();
                        $imgSrc = $prod->featured_image_url ?: ($prod->featured_image ? asset($prod->featured_image) : '');
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <!-- Product Image -->
                            <div class="relative aspect-[4/5] bg-slate-100 overflow-hidden">
                                @if ($imgSrc)
                                    <img src="{{ $imgSrc }}" alt="{{ $prod->name }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-xs font-bold text-slate-400">No Image</div>
                                @endif

                                <div class="absolute top-2.5 left-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $prod->status === 'active' ? 'bg-slate-900 text-white' : 'bg-white/95 text-slate-700 border border-slate-200' }}">
                                        {{ $prod->status }}
                                    </span>
                                </div>

                                <div class="absolute top-2.5 right-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $stock <= 5 ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white' }}">
                                        {{ $stock }} left
                                    </span>
                                </div>

                                @if (($prod->link_clicks ?? 0) > 0)
                                    <div class="absolute bottom-2.5 left-2.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-black/75 text-white">
                                            WA: {{ number_format($prod->whatsapp_clicks ?? 0) }} &bull; Web: {{ number_format($prod->website_clicks ?? 0) }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <!-- Card Body -->
                            <div class="p-3.5 space-y-1">
                                <div class="text-[11px] font-medium text-slate-400 truncate">
                                    {{ $prod->category->name ?? 'Uncategorized' }} &bull; {{ $prod->variants->count() }} {{ Str::plural('variant', $prod->variants->count()) }}
                                </div>
                                <h2 class="font-bold text-xs sm:text-sm text-slate-900 line-clamp-2 leading-snug">
                                    {{ $prod->name }}
                                </h2>
                                <div class="text-sm font-extrabold text-slate-900 pt-0.5">
                                    ₦{{ number_format($prod->base_price, 0) }}
                                </div>
                            </div>
                        </div>

                        <!-- Card Actions -->
                        @php
                            $productUrl = route('products.show', $prod->slug);
                            $priceLabel = '₦'.number_format($prod->base_price, 0);
                        @endphp
                        <div class="px-3.5 pb-3.5 space-y-2">
                            <button
                                type="button"
                                onclick="window.shareProductToWhatsApp({{ \Illuminate\Support\Js::from($prod->name) }}, {{ \Illuminate\Support\Js::from($priceLabel) }}, {{ \Illuminate\Support\Js::from($productUrl) }}, {{ \Illuminate\Support\Js::from($imgSrc ?: null) }})"
                                class="w-full py-2 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                            >
                                Share to WhatsApp
                            </button>

                            @if(Auth::user()->isAdmin())
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openEdit({{ $prod->id }})"
                                        class="flex-1 py-2 px-3 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold transition cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.products.destroy', $prod->id) }}"
                                        onsubmit="return confirm('Are you sure you want to delete this product?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition cursor-pointer"
                                            title="Delete product"
                                        >
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($products->hasPages())
                <div class="pt-2">
                    {{ $products->links() }}
                </div>
            @endif
        @endif

        <!-- Quick Edit Product Modal -->
        @if(Auth::user()->isAdmin())
            <template x-teleport="body">
                <div
                    x-show="editModalOpen"
                    x-cloak
                    class="fixed inset-0 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-3 sm:p-4"
                    style="display: none; z-index: 9999;"
                >
                    <div
                        @click.outside="closeEdit()"
                        class="w-full sm:max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden"
                        style="max-height: 85dvh; display: flex; flex-direction: column;"
                    >
                        <div class="flex items-center justify-between p-4 sm:p-5 border-b border-slate-100 bg-white" style="flex-shrink: 0;">
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-900">Edit Product</h2>
                                <p class="text-[11px] text-slate-500">Update price, title, category, image, or status</p>
                            </div>
                            <button type="button" @click="closeEdit()" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 text-xl leading-none cursor-pointer">&times;</button>
                        </div>

                        <form :action="editing.update_url" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; flex: 1 1 0%; min-height: 0;">
                            @csrf
                            @method('PUT')

                            <div class="p-4 sm:p-5 space-y-4 text-xs" style="flex: 1 1 0%; min-height: 0; overflow-y: auto; -webkit-overflow-scrolling: touch; overscroll-behavior: contain;">

                        <div class="flex items-center gap-3.5 p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                            <div class="w-16 h-16 rounded-xl bg-white border border-slate-200 overflow-hidden shrink-0">
                                <template x-if="editing.image_url">
                                    <img :src="editing.image_url" :alt="editing.name" class="w-full h-full object-cover">
                                </template>
                            </div>
                            <div class="min-w-0 flex-1 space-y-1">
                                <label class="block font-bold text-slate-700">Replace Featured Image (optional)</label>
                                <input
                                    type="file"
                                    name="featured_image_file"
                                    accept="image/*"
                                    class="block w-full text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 cursor-pointer"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Product Name *</label>
                            <input
                                type="text"
                                name="name"
                                x-model="editing.name"
                                required
                                class="w-full rounded-xl border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Price (₦) *</label>
                                <input
                                    type="number"
                                    name="base_price"
                                    x-model="editing.base_price"
                                    min="0"
                                    step="1"
                                    required
                                    class="w-full rounded-xl border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Category *</label>
                                <select
                                    name="category_id"
                                    x-model="editing.category_id"
                                    required
                                    class="w-full rounded-xl border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Status *</label>
                                <select
                                    name="status"
                                    x-model="editing.status"
                                    required
                                    class="w-full rounded-xl border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="active">Active</option>
                                    <option value="draft">Draft</option>
                                    <option value="archived">Archived</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Description</label>
                            <textarea
                                name="description"
                                x-model="editing.description"
                                rows="3"
                                class="w-full rounded-xl border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                            ></textarea>
                        </div>

                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-5 py-3.5 border-t border-slate-100 bg-white" style="flex-shrink: 0;">
                            <a :href="editing.full_edit_url" class="text-xs font-bold text-indigo-600 hover:underline">
                                Full Edit (Variants &amp; Gallery) &rarr;
                            </a>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="closeEdit()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">
                                    Cancel
                                </button>
                                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white font-bold cursor-pointer">
                                    Save Changes
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            </template>
        @endif
    </div>

    @include('partials.whatsapp-share-script')
</x-admin-layout>
