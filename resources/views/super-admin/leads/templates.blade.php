<x-super-admin-layout title="WhatsApp Script Templates">
    <div x-data="{ addOpen: false }" class="space-y-5">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">WhatsApp Script Templates</h1>
                <p class="text-xs text-slate-500 mt-0.5">Edit, reorder, activate/deactivate, or add outreach steps</p>
            </div>

            <button
                type="button"
                @click="addOpen = !addOpen"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
            >
                <span>+ Add Template</span>
            </button>
        </div>

        <!-- Sub-navigation -->
        @include('super-admin.leads._subnav')

        <!-- Placeholders Cheatsheet -->
        <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 text-xs text-indigo-900 flex flex-wrap items-center gap-2">
            <span class="font-semibold">Supported placeholders:</span>
            @foreach (['{{name}}', '{{business}}', '{{tool}}', '{{pain}}', '{{price}}', '{{link}}'] as $ph)
                <code class="px-1.5 py-0.5 rounded bg-white border border-indigo-200 font-mono text-[11px]">{{ $ph }}</code>
            @endforeach
            <span class="text-indigo-700">({{ '{{link}}' }} defaults to <code>https://shopmanager.name.ng/</code>)</span>
        </div>

        <!-- Add Template Form -->
        <div x-show="addOpen" x-cloak class="rounded-xl bg-white border border-indigo-200 shadow-xs p-4 space-y-3" style="display: none;">
            <h2 class="text-sm font-bold text-slate-900">Add New Template</h2>
            <form method="POST" action="{{ route('super-admin.lead-templates.store') }}" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Title *</label>
                        <input type="text" name="title" required placeholder="e.g. 11. Custom Follow-Up" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Step Key (optional, auto-generated)</label>
                        <input type="text" name="step_key" placeholder="e.g. follow_up_custom" class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 font-mono focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Message Body *</label>
                    <textarea name="body" rows="3" required placeholder="Hey {{name}}, ..." class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                </div>
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-slate-700">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Active (show on lead detail page)</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="addOpen = false" class="px-3.5 py-2 rounded-lg border border-slate-200 text-slate-600 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer">Save Template</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Existing Templates List -->
        <div class="space-y-3">
            @php
                $orderedIds = $templates->pluck('id')->values()->all();
            @endphp

            @foreach ($templates as $index => $template)
                @php
                    $moveUpOrder = $orderedIds;
                    if ($index > 0) {
                        [$moveUpOrder[$index - 1], $moveUpOrder[$index]] = [$moveUpOrder[$index], $moveUpOrder[$index - 1]];
                    }

                    $moveDownOrder = $orderedIds;
                    if ($index < count($orderedIds) - 1) {
                        [$moveDownOrder[$index + 1], $moveDownOrder[$index]] = [$moveDownOrder[$index], $moveDownOrder[$index + 1]];
                    }
                @endphp

                <div class="rounded-xl bg-white border border-slate-200 shadow-xs p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-bold">#{{ $index + 1 }}</span>
                            <span class="text-xs font-bold text-slate-900 truncate">{{ $template->title }}</span>
                            @if (! $template->is_active)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">Inactive</span>
                            @endif
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @if ($index > 0)
                                <form method="POST" action="{{ route('super-admin.lead-templates.reorder') }}">
                                    @csrf
                                    @foreach ($moveUpOrder as $id)
                                        <input type="hidden" name="order[]" value="{{ $id }}">
                                    @endforeach
                                    <button type="submit" title="Move up" class="px-2 py-1 rounded border border-slate-200 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer">&uarr;</button>
                                </form>
                            @endif

                            @if ($index < count($orderedIds) - 1)
                                <form method="POST" action="{{ route('super-admin.lead-templates.reorder') }}">
                                    @csrf
                                    @foreach ($moveDownOrder as $id)
                                        <input type="hidden" name="order[]" value="{{ $id }}">
                                    @endforeach
                                    <button type="submit" title="Move down" class="px-2 py-1 rounded border border-slate-200 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer">&darr;</button>
                                </form>
                            @endif

                            <form
                                method="POST"
                                action="{{ route('super-admin.lead-templates.destroy', $template) }}"
                                onsubmit="return confirm('Delete this template?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 text-xs text-rose-600 hover:bg-rose-50 cursor-pointer">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('super-admin.lead-templates.update', $template) }}" class="space-y-3 text-xs">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="sort_order" value="{{ $template->sort_order }}">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-medium text-slate-600 mb-1">Title</label>
                                <input type="text" name="title" value="{{ $template->title }}" required class="w-full rounded-lg border-slate-200 text-sm py-1.5 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block font-medium text-slate-600 mb-1">Step Key</label>
                                <input type="text" name="step_key" value="{{ $template->step_key }}" required class="w-full rounded-lg border-slate-200 text-sm py-1.5 px-3 font-mono focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>

                        <div>
                            <label class="block font-medium text-slate-600 mb-1">Message Body</label>
                            <textarea name="body" rows="3" required class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">{{ $template->body }}</textarea>
                        </div>

                        <div class="flex items-center justify-between">
                            <label class="inline-flex items-center gap-2 text-slate-700">
                                <input type="checkbox" name="is_active" value="1" @checked($template->is_active) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span>Active</span>
                            </label>

                            <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</x-super-admin-layout>
