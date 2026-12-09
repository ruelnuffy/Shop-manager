<x-super-admin-layout title="WhatsApp Scripts">
    <script>
        window.shopManagerScriptsPage = function (config) {
            return {
                templates: config.templates,
                leads: config.leads,
                defaultLink: config.defaultLink,
                csrfToken: config.csrfToken,
                storeUrl: config.storeUrl,
                reorderUrl: config.reorderUrl,
                quickSaveLeadUrl: config.quickSaveLeadUrl,
                placeholders: config.placeholders,

            searchQuery: '',
            sendMode: 'lead',
            leadSearch: '',
            leadDropdownOpen: false,
            selectedLeadId: null,
            manualPhone: '',
            manualName: '',
            showSaveAsLead: false,
            savingLead: false,
            savedLeadNotice: null,

            addOpen: false,
            newTitle: '',
            newBody: '',
            creatingScript: false,

            editingId: null,
            editTitle: '',
            editBody: '',
            savingEdit: false,
            historyOpenId: null,

            previewIds: {},
            copiedId: null,
            draggingId: null,
            dragOverId: null,
            toast: '',

            showToast(msg) {
                this.toast = msg;
                setTimeout(() => { if (this.toast === msg) this.toast = ''; }, 2400);
            },

            get selectedLead() {
                if (!this.selectedLeadId) return null;
                return this.leads.find((l) => l.id === this.selectedLeadId) || null;
            },

            get filteredLeads() {
                const q = this.leadSearch.trim().toLowerCase();
                if (!q) return this.leads.slice(0, 30);
                return this.leads.filter((l) =>
                    (l.name || '').toLowerCase().includes(q) ||
                    (l.business_name || '').toLowerCase().includes(q) ||
                    (l.phone || '').toLowerCase().includes(q)
                ).slice(0, 30);
            },

            get sortedFilteredTemplates() {
                const q = this.searchQuery.trim().toLowerCase();
                const list = [...this.templates].sort((a, b) => {
                    if (a.is_favorite !== b.is_favorite) return a.is_favorite ? -1 : 1;
                    if (a.sort_order !== b.sort_order) return a.sort_order - b.sort_order;
                    return a.id - b.id;
                });
                if (!q) return list;
                return list.filter((t) =>
                    (t.title || '').toLowerCase().includes(q) ||
                    (t.body || '').toLowerCase().includes(q) ||
                    (t.step_key || '').toLowerCase().includes(q)
                );
            },

            normalizePhone(raw) {
                const digits = String(raw || '').replace(/\D+/g, '');
                if (!digits) return '';
                if (digits.startsWith('2340') && digits.length === 14) {
                    return '234' + digits.slice(4);
                }
                if (digits.startsWith('0') && digits.length === 11) {
                    return '234' + digits.slice(1);
                }
                return digits;
            },

            get activePhone() {
                if (this.sendMode === 'lead') {
                    return this.selectedLead ? this.normalizePhone(this.selectedLead.phone) : '';
                }
                return this.normalizePhone(this.manualPhone);
            },

            renderText(body) {
                if (this.sendMode === 'lead' && this.selectedLead) {
                    const l = this.selectedLead;
                    const priceText = l.price_quoted && Number(l.price_quoted) > 0
                        ? '₦' + Number(l.price_quoted).toLocaleString()
                        : '@{{price}}';
                    return String(body || '')
                        .replaceAll('@{{name}}', l.name && l.name.trim() ? l.name.trim() : '@{{name}}')
                        .replaceAll('@{{business}}', l.business_name && l.business_name.trim() ? l.business_name.trim() : '@{{business}}')
                        .replaceAll('@{{tool}}', l.tool_they_used && l.tool_they_used.trim() ? l.tool_they_used.trim() : '@{{tool}}')
                        .replaceAll('@{{pain}}', l.pain_point && l.pain_point.trim() ? l.pain_point.trim() : '@{{pain}}')
                        .replaceAll('@{{price}}', priceText)
                        .replaceAll('@{{link}}', this.defaultLink);
                }
                if (this.sendMode === 'manual' && this.manualName.trim()) {
                    return String(body || '')
                        .replaceAll('@{{name}}', this.manualName.trim())
                        .replaceAll('@{{link}}', this.defaultLink);
                }
                return String(body || '');
            },

            displayBody(tpl) {
                if (this.previewIds[tpl.id]) {
                    return this.renderText(tpl.body);
                }
                return tpl.body;
            },

            togglePreview(id) {
                this.previewIds[id] = !this.previewIds[id];
            },

            selectLead(lead) {
                this.selectedLeadId = lead.id;
                this.leadSearch = lead.name + (lead.business_name ? ' (' + lead.business_name + ')' : '');
                this.leadDropdownOpen = false;
                this.showSaveAsLead = false;
            },

            clearLead() {
                this.selectedLeadId = null;
                this.leadSearch = '';
            },

            async copyScript(tpl) {
                const text = this.renderText(tpl.body);
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(text);
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = text;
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
                    this.trackUsage(tpl, 'copy');
                } catch (e) {
                    console.error('Copy failed', e);
                }
            },

            sendScript(tpl) {
                const phone = this.activePhone;
                if (!phone) {
                    this.showToast(this.sendMode === 'lead' ? 'Pick a lead first or switch to Manual Number' : 'Type a WhatsApp phone number first');
                    return;
                }
                const text = this.renderText(tpl.body);
                const url = `https://wa.me/${phone}?text=${encodeURIComponent(text)}`;
                window.open(url, '_blank', 'noopener,noreferrer');
                this.trackUsage(tpl, 'send');

                if (this.sendMode === 'manual') {
                    this.showSaveAsLead = true;
                    this.savedLeadNotice = null;
                }
            },

            async trackUsage(tpl, action) {
                try {
                    const res = await fetch(`/super-admin/scripts/${tpl.id}/track-usage`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ action }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        tpl.usage_count = data.usage_count;
                    }
                } catch (e) {
                    console.error('Usage track failed', e);
                }
            },

            async saveManualAsLead() {
                if (!this.manualPhone.trim() || this.savingLead) return;
                this.savingLead = true;
                try {
                    const res = await fetch(this.quickSaveLeadUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            phone: this.manualPhone.trim(),
                            name: this.manualName.trim() || null,
                        }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.leads.unshift(data.lead);
                        this.showSaveAsLead = false;
                        this.savedLeadNotice = { name: data.lead.name, url: data.lead_url };
                        this.showToast('Saved as lead!');
                    }
                } finally {
                    this.savingLead = false;
                }
            },

            startEdit(tpl) {
                this.editingId = tpl.id;
                this.editTitle = tpl.title;
                this.editBody = tpl.body;
                this.historyOpenId = null;
            },

            cancelEdit() {
                this.editingId = null;
                this.editTitle = '';
                this.editBody = '';
            },

            insertPlaceholder(chip, targetRefName, modelProp) {
                const el = this.$refs[targetRefName];
                if (!el) {
                    this[modelProp] = (this[modelProp] || '') + chip;
                    return;
                }
                const start = el.selectionStart ?? this[modelProp].length;
                const end = el.selectionEnd ?? this[modelProp].length;
                const current = this[modelProp] || '';
                this[modelProp] = current.slice(0, start) + chip + current.slice(end);
                this.$nextTick(() => {
                    el.focus();
                    const pos = start + chip.length;
                    el.setSelectionRange(pos, pos);
                });
            },

            async saveEdit(tpl) {
                if (!this.editTitle.trim() || !this.editBody.trim() || this.savingEdit) return;
                this.savingEdit = true;
                try {
                    const res = await fetch(`/super-admin/scripts/${tpl.id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            title: this.editTitle.trim(),
                            body: this.editBody.trim(),
                        }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.replaceTemplate(data.template);
                        this.cancelEdit();
                        this.showToast('Script saved');
                    }
                } finally {
                    this.savingEdit = false;
                }
            },

            async createScript() {
                if (!this.newTitle.trim() || !this.newBody.trim() || this.creatingScript) return;
                this.creatingScript = true;
                try {
                    const res = await fetch(this.storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            title: this.newTitle.trim(),
                            body: this.newBody.trim(),
                        }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.templates.push(data.template);
                        this.newTitle = '';
                        this.newBody = '';
                        this.addOpen = false;
                        this.showToast('New script added');
                    }
                } finally {
                    this.creatingScript = false;
                }
            },

            async duplicateScript(tpl) {
                const res = await fetch(`/super-admin/scripts/${tpl.id}/duplicate`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });
                if (res.ok) {
                    const data = await res.json();
                    this.templates.push(data.template);
                    this.showToast('Script duplicated');
                }
            },

            async toggleFavorite(tpl) {
                const res = await fetch(`/super-admin/scripts/${tpl.id}/favorite`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });
                if (res.ok) {
                    const data = await res.json();
                    this.replaceTemplate(data.template);
                    this.showToast(data.template.is_favorite ? 'Pinned to top ★' : 'Unpinned');
                }
            },

            async restoreVersion(tpl, version) {
                const res = await fetch(`/super-admin/scripts/${tpl.id}/restore/${version.id}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });
                if (res.ok) {
                    const data = await res.json();
                    this.replaceTemplate(data.template);
                    this.historyOpenId = null;
                    this.showToast('Previous version restored');
                }
            },

            async deleteScript(tpl) {
                if (!confirm(`Delete "${tpl.title}"?`)) return;
                const res = await fetch(`/super-admin/scripts/${tpl.id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });
                if (res.ok) {
                    this.templates = this.templates.filter((t) => t.id !== tpl.id);
                    if (this.editingId === tpl.id) this.cancelEdit();
                    this.showToast('Script deleted');
                }
            },

            replaceTemplate(updated) {
                const idx = this.templates.findIndex((t) => t.id === updated.id);
                if (idx !== -1) {
                    this.templates.splice(idx, 1, updated);
                }
            },

            startDrag(id) {
                this.draggingId = id;
            },

            async dropOnCard(targetId) {
                this.dragOverId = null;
                if (!this.draggingId || this.draggingId === targetId) {
                    this.draggingId = null;
                    return;
                }
                const ordered = [...this.sortedFilteredTemplates];
                const fromIdx = ordered.findIndex((t) => t.id === this.draggingId);
                const toIdx = ordered.findIndex((t) => t.id === targetId);
                this.draggingId = null;
                if (fromIdx === -1 || toIdx === -1) return;

                const [moved] = ordered.splice(fromIdx, 1);
                ordered.splice(toIdx, 0, moved);

                ordered.forEach((t, idx) => {
                    t.sort_order = idx + 1;
                });

                await fetch(this.reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({ order: ordered.map((t) => t.id) }),
                });
                this.showToast('Order updated');
            }
            };
        };
    </script>

    <div
        x-data="window.shopManagerScriptsPage(@js([
            'templates' => $initialTemplates,
            'leads' => $initialLeads,
            'defaultLink' => $defaultLink,
            'csrfToken' => csrf_token(),
            'storeUrl' => route('super-admin.scripts.store'),
            'reorderUrl' => route('super-admin.scripts.reorder'),
            'quickSaveLeadUrl' => route('super-admin.scripts.quick-save-lead'),
            'placeholders' => ['{{name}}', '{{business}}', '{{tool}}', '{{pain}}', '{{price}}', '{{link}}'],
        ]))"
        class="space-y-5 pb-20 lg:pb-6"
    >
        <!-- Toast Notification -->
        <div
            x-show="toast !== ''"
            x-transition
            class="fixed bottom-20 lg:bottom-6 right-4 z-50 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-lg"
            style="display: none;"
            x-text="toast"
        ></div>

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">WhatsApp Scripts</h1>
                <p class="text-xs text-slate-500 mt-0.5">Copy, edit inline, or send manually via WhatsApp — no lead required</p>
            </div>

            <button
                type="button"
                @click="addOpen = !addOpen"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
                <span>Add Script</span>
            </button>
        </div>

        <!-- Sending To Selector Card -->
        <div class="rounded-xl bg-white border border-slate-200 shadow-xs p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="text-xs font-bold text-slate-900">Sending to</div>
                <div class="inline-flex rounded-lg bg-slate-100 p-1 text-xs font-medium self-start sm:self-auto">
                    <button
                        type="button"
                        @click="sendMode = 'lead'"
                        :class="sendMode === 'lead' ? 'bg-white text-slate-900 shadow-xs font-semibold' : 'text-slate-600'"
                        class="px-3 py-1.5 rounded-md transition cursor-pointer"
                    >
                        Existing Lead
                    </button>
                    <button
                        type="button"
                        @click="sendMode = 'manual'"
                        :class="sendMode === 'manual' ? 'bg-white text-slate-900 shadow-xs font-semibold' : 'text-slate-600'"
                        class="px-3 py-1.5 rounded-md transition cursor-pointer"
                    >
                        Manual Number
                    </button>
                </div>
            </div>

            <!-- Mode 1: Existing Lead Searchable Dropdown -->
            <div x-show="sendMode === 'lead'" class="relative" @click.outside="leadDropdownOpen = false">
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <input
                            type="text"
                            x-model="leadSearch"
                            @focus="leadDropdownOpen = true"
                            @input="leadDropdownOpen = true; if (!leadSearch.trim()) selectedLeadId = null;"
                            placeholder="Search lead by name, business, or phone..."
                            class="w-full rounded-lg border-slate-200 text-sm py-2.5 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                        <div
                            x-show="leadDropdownOpen"
                            class="absolute left-0 right-0 mt-1 rounded-xl bg-white border border-slate-200 shadow-lg max-h-60 overflow-y-auto z-30 divide-y divide-slate-100"
                            style="display: none;"
                        >
                            <template x-if="filteredLeads.length === 0">
                                <div class="p-3 text-xs text-slate-400 text-center">No matching leads</div>
                            </template>
                            <template x-for="lead in filteredLeads" :key="lead.id">
                                <button
                                    type="button"
                                    @click="selectLead(lead)"
                                    class="w-full text-left px-3 py-2.5 hover:bg-indigo-50 flex items-center justify-between gap-2 text-xs cursor-pointer"
                                >
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 truncate" x-text="lead.name"></div>
                                        <div class="text-[11px] text-slate-500 truncate" x-text="(lead.business_name || 'No business') + ' • ' + lead.phone"></div>
                                    </div>
                                    <span class="shrink-0 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600" x-text="lead.stage_label"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <button
                        type="button"
                        x-show="selectedLead"
                        @click="clearLead()"
                        class="px-3 py-2.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer shrink-0"
                    >
                        Clear
                    </button>
                </div>

                <template x-if="selectedLead">
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-1.5">
                        <span class="font-semibold">Auto-filling placeholders for <span x-text="selectedLead.name"></span></span>
                        <span>&bull;</span>
                        <span class="font-mono" x-text="'wa.me/' + activePhone"></span>
                    </div>
                </template>
            </div>

            <!-- Mode 2: Manual Phone + Optional Name -->
            <div x-show="sendMode === 'manual'" class="space-y-2.5" style="display: none;">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Phone Number (Nigerian 0803... auto-normalized)</label>
                        <input
                            type="tel"
                            x-model="manualPhone"
                            placeholder="08031234567"
                            class="w-full rounded-lg border-slate-200 text-sm py-2.5 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Name (optional, fills @{{name}})</label>
                        <input
                            type="text"
                            x-model="manualName"
                            placeholder="e.g. Chidi"
                            class="w-full rounded-lg border-slate-200 text-sm py-2.5 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </div>
                </div>

                <div x-show="activePhone !== ''" class="text-[11px] text-slate-500">
                    WhatsApp target: <span class="font-mono font-semibold text-emerald-700" x-text="'https://wa.me/' + activePhone"></span>
                </div>

                <!-- Save as Lead prompt after sending -->
                <div
                    x-show="showSaveAsLead"
                    class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs"
                    style="display: none;"
                >
                    <span class="text-indigo-900 font-medium">
                        Sent to <span class="font-mono font-semibold" x-text="manualPhone"></span> — save them to your Leads CRM?
                    </span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="saveManualAsLead()"
                            :disabled="savingLead"
                            class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer"
                        >
                            <span x-text="savingLead ? 'Saving...' : 'Save as Lead'"></span>
                        </button>
                        <button
                            type="button"
                            @click="showSaveAsLead = false"
                            class="px-2.5 py-1.5 rounded-lg text-slate-500 hover:text-slate-700 cursor-pointer"
                        >
                            Dismiss
                        </button>
                    </div>
                </div>

                <div
                    x-show="savedLeadNotice"
                    class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between text-xs text-emerald-800"
                    style="display: none;"
                >
                    <span>Saved <strong x-text="savedLeadNotice?.name"></strong> as a lead (stage: Contacted, follow-up +2 days).</span>
                    <a :href="savedLeadNotice?.url" class="font-semibold underline">Open Lead &rarr;</a>
                </div>
            </div>
        </div>

        <!-- Add New Script Inline Card -->
        <div x-show="addOpen" x-cloak class="rounded-xl bg-white border-2 border-indigo-200 shadow-xs p-4 space-y-3" style="display: none;">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Add New Script</h2>
                <button type="button" @click="addOpen = false" class="text-slate-400 hover:text-slate-700 text-lg leading-none cursor-pointer">&times;</button>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Script Title *</label>
                    <input
                        type="text"
                        x-model="newTitle"
                        placeholder="e.g. 11. Quick Check-In"
                        class="w-full rounded-lg border-slate-200 text-sm py-2.5 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Message Body *</label>
                    <div class="flex flex-wrap gap-1.5 mb-2">
                        <template x-for="chip in placeholders" :key="'new-' + chip">
                            <button
                                type="button"
                                @click="insertPlaceholder(chip, 'newBodyInput', 'newBody')"
                                class="px-2.5 py-1 rounded-full bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 font-mono text-[11px] font-semibold cursor-pointer"
                                x-text="chip"
                            ></button>
                        </template>
                    </div>
                    <textarea
                        x-ref="newBodyInput"
                        x-model="newBody"
                        rows="4"
                        placeholder="Hey @{{name}}, ..."
                        class="w-full rounded-lg border-slate-200 text-sm py-2.5 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="addOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 cursor-pointer">
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="createScript()"
                        :disabled="creatingScript"
                        class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer"
                    >
                        <span x-text="creatingScript ? 'Saving...' : 'Save Script'"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Search Scripts Input -->
        <div class="flex items-center gap-2">
            <div class="relative flex-1">
                <input
                    type="search"
                    x-model="searchQuery"
                    placeholder="Filter scripts by text or title..."
                    class="w-full rounded-xl border-slate-200 bg-white text-sm py-2.5 px-3.5 shadow-xs focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>
            <span class="text-xs text-slate-500 shrink-0" x-text="sortedFilteredTemplates.length + ' scripts'"></span>
        </div>

        <!-- Scripts Card List -->
        <div class="space-y-3">
            <template x-if="sortedFilteredTemplates.length === 0">
                <div class="rounded-xl bg-white border border-slate-200 p-8 text-center text-xs text-slate-500">
                    No scripts match your search.
                </div>
            </template>

            <template x-for="tpl in sortedFilteredTemplates" :key="tpl.id">
                <div
                    draggable="true"
                    @dragstart="startDrag(tpl.id)"
                    @dragover.prevent="dragOverId = tpl.id"
                    @dragleave="if (dragOverId === tpl.id) dragOverId = null"
                    @drop.prevent="dropOnCard(tpl.id)"
                    :class="[
                        dragOverId === tpl.id ? 'ring-2 ring-indigo-500' : '',
                        tpl.is_favorite ? 'border-amber-300 bg-amber-50/20' : 'border-slate-200 bg-white'
                    ]"
                    class="rounded-xl border shadow-xs p-4 space-y-3 transition"
                >
                    <!-- Card Header -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span title="Drag to reorder" class="text-slate-300 hover:text-slate-500 cursor-grab select-none text-base leading-none">&#8942;&#8942;</span>

                            <button
                                type="button"
                                @click="toggleFavorite(tpl)"
                                :title="tpl.is_favorite ? 'Unpin favorite' : 'Pin to top'"
                                class="text-base leading-none cursor-pointer transition"
                                :class="tpl.is_favorite ? 'text-amber-500' : 'text-slate-300 hover:text-amber-400'"
                            >
                                <span x-text="tpl.is_favorite ? '★' : '☆'"></span>
                            </button>

                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900 truncate" x-text="tpl.title"></h3>
                                <div class="flex items-center gap-2 text-[11px] text-slate-400">
                                    <span class="font-mono" x-text="tpl.step_key"></span>
                                    <span>&bull;</span>
                                    <span class="text-slate-500 font-medium" x-text="'Used ' + (tpl.usage_count || 0) + '×'"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Secondary Card Actions: Duplicate, History, Delete -->
                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                x-show="tpl.versions && tpl.versions.length > 0"
                                @click="historyOpenId = (historyOpenId === tpl.id ? null : tpl.id)"
                                class="px-2 py-1 rounded-lg border border-slate-200 text-[11px] font-medium text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                History (<span x-text="tpl.versions.length"></span>)
                            </button>
                            <button
                                type="button"
                                @click="duplicateScript(tpl)"
                                title="Duplicate script"
                                class="px-2 py-1 rounded-lg border border-slate-200 text-[11px] font-medium text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                Duplicate
                            </button>
                            <button
                                type="button"
                                @click="deleteScript(tpl)"
                                title="Delete script"
                                class="px-2 py-1 rounded-lg border border-rose-200 text-[11px] font-medium text-rose-600 hover:bg-rose-50 cursor-pointer"
                            >
                                Delete
                            </button>
                        </div>
                    </div>

                    <!-- Edit History Panel (last 5 versions) -->
                    <div
                        x-show="historyOpenId === tpl.id"
                        class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-2"
                        style="display: none;"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-slate-700">Previous Versions (last 5)</span>
                            <button type="button" @click="historyOpenId = null" class="text-xs text-slate-400 hover:text-slate-600 cursor-pointer">Close</button>
                        </div>
                        <template x-for="ver in tpl.versions" :key="ver.id">
                            <div class="p-2.5 rounded-lg bg-white border border-slate-200 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-slate-800" x-text="ver.title"></span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] text-slate-400" x-text="ver.created_at_human"></span>
                                        <button
                                            type="button"
                                            @click="restoreVersion(tpl, ver)"
                                            class="px-2.5 py-1 rounded-md bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-semibold cursor-pointer"
                                        >
                                            Restore
                                        </button>
                                    </div>
                                </div>
                                <p class="text-xs text-slate-600 whitespace-pre-line" x-text="ver.body"></p>
                            </div>
                        </template>
                    </div>

                    <!-- View Mode: Full Message Text Visible -->
                    <div x-show="editingId !== tpl.id" class="space-y-3">
                        <div class="relative p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                            <span
                                x-show="previewIds[tpl.id]"
                                class="inline-block mb-1.5 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide bg-indigo-100 text-indigo-700"
                                style="display: none;"
                            >
                                Live Preview
                            </span>
                            <p class="text-sm text-slate-800 whitespace-pre-line leading-relaxed" x-text="displayBody(tpl)"></p>
                        </div>

                        <!-- Four Large Mobile-First Action Buttons (Always Visible) -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <button
                                type="button"
                                @click="copyScript(tpl)"
                                class="py-2.5 px-3 rounded-xl text-xs font-semibold transition cursor-pointer flex items-center justify-center gap-1.5"
                                :class="copiedId === tpl.id ? 'bg-emerald-600 text-white' : 'bg-slate-900 hover:bg-slate-800 text-white'"
                            >
                                <span x-text="copiedId === tpl.id ? 'Copied ✓' : 'Copy'"></span>
                            </button>

                            <button
                                type="button"
                                @click="sendScript(tpl)"
                                class="py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition cursor-pointer flex items-center justify-center gap-1.5"
                            >
                                <span>Send &nearr;</span>
                            </button>

                            <button
                                type="button"
                                @click="togglePreview(tpl.id)"
                                class="py-2.5 px-3 rounded-xl border text-xs font-semibold transition cursor-pointer flex items-center justify-center gap-1.5"
                                :class="previewIds[tpl.id] ? 'bg-indigo-50 border-indigo-300 text-indigo-700' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                            >
                                <span x-text="previewIds[tpl.id] ? 'Preview: On' : 'Preview'"></span>
                            </button>

                            <button
                                type="button"
                                @click="startEdit(tpl)"
                                class="py-2.5 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer flex items-center justify-center gap-1.5"
                            >
                                <span>Edit</span>
                            </button>
                        </div>
                    </div>

                    <!-- Inline Edit Mode -->
                    <div x-show="editingId === tpl.id" class="space-y-3" style="display: none;">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Title</label>
                            <input
                                type="text"
                                x-model="editTitle"
                                class="w-full rounded-lg border-slate-200 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1.5">Tap a placeholder to insert at cursor:</label>
                            <div class="flex flex-wrap gap-1.5 mb-2">
                                <template x-for="chip in placeholders" :key="tpl.id + '-' + chip">
                                    <button
                                        type="button"
                                        @click="insertPlaceholder(chip, 'editTextarea', 'editBody')"
                                        class="px-2.5 py-1 rounded-full bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 font-mono text-[11px] font-semibold cursor-pointer"
                                        x-text="chip"
                                    ></button>
                                </template>
                            </div>
                            <textarea
                                x-ref="editTextarea"
                                x-model="editBody"
                                rows="4"
                                class="w-full rounded-lg border-slate-200 text-sm py-2.5 px-3 focus:border-indigo-500 focus:ring-indigo-500"
                            ></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2">
                            <button
                                type="button"
                                @click="cancelEdit()"
                                class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                @click="saveEdit(tpl)"
                                :disabled="savingEdit"
                                class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer"
                            >
                                <span x-text="savingEdit ? 'Saving...' : 'Save'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</x-super-admin-layout>
