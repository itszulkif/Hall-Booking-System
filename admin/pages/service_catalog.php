<?php $is_super_admin = (($_SESSION['admin_role'] ?? 'super_admin') === 'super_admin'); ?>
<div class="space-y-10" x-data="serviceCatalog()" x-init="init()">
    <header class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">Service catalog</h2>
            <p class="mt-1 text-sm text-slate-500">Service categories and priced add-ons. Link categories and add-ons to each hall from Halls.</p>
        </div>
    </header>

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-glow">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="font-extrabold text-slate-900">Service categories</h3>
                <?php if ($is_super_admin): ?>
                <button type="button" @click="openCatModal()" class="inline-flex items-center gap-2 rounded-xl bg-primary px-3 py-2 text-xs font-bold text-white shadow-md shadow-primary/20 hover:bg-primary-dark">
                    <i class="fa-solid fa-plus"></i> Add
                </button>
                <?php endif; ?>
            </div>
            <div class="divide-y divide-slate-100">
                <template x-for="(c, idx) in sortedCategories" :key="c.id">
                    <div
                        role="button"
                        tabindex="0"
                        @click="selectCategory(c)"
                        @keydown.enter.prevent="selectCategory(c)"
                        @keydown.space.prevent="selectCategory(c)"
                        class="flex w-full items-center gap-4 px-5 py-4 text-left transition hover:bg-slate-50 sm:px-6"
                        :class="selected && selected.id === c.id ? 'bg-primary-light/50' : ''"
                    >
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-extrabold text-slate-500" :title="'Sort: ' + (c.sort_order ?? 0)" x-text="idx + 1"></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900" x-text="c.name"></p>
                            <p class="truncate text-xs text-slate-500" x-text="c.description || '—'"></p>
                        </div>
                        <?php if ($is_super_admin): ?>
                        <span class="flex gap-1" @click.stop>
                            <button type="button" @click="moveCategory(idx, -1)" :disabled="orderingCats || idx === 0" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40" title="Move up"><i class="fa-solid fa-chevron-up text-xs"></i></button>
                            <button type="button" @click="moveCategory(idx, 1)" :disabled="orderingCats || idx === sortedCategories.length - 1" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40" title="Move down"><i class="fa-solid fa-chevron-down text-xs"></i></button>
                            <button type="button" @click="openCatModal(c)" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-primary" title="Edit"><i class="fa-solid fa-pen text-sm"></i></button>
                            <button type="button" @click="deleteCategory(c.id)" class="rounded-lg p-2 text-red-500 hover:bg-red-50" title="Delete"><i class="fa-solid fa-trash text-sm"></i></button>
                        </span>
                        <?php endif; ?>
                    </div>
                </template>
                <div x-show="categories.length === 0" class="px-6 py-12 text-center text-sm text-slate-500">No service categories yet.</div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-glow">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h3 class="font-extrabold text-slate-900">Add-ons</h3>
                    <p class="text-xs text-slate-500" x-text="selected ? selected.name : 'Select a category'"></p>
                </div>
                <button type="button" @click="openAddonModal()" :disabled="!selected" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-3 py-2 text-xs font-bold text-white shadow-md shadow-primary/20 hover:bg-primary-dark disabled:cursor-not-allowed disabled:opacity-50">
                    <i class="fa-solid fa-plus"></i> Add add-on
                </button>
            </div>
            <div class="max-h-[480px] overflow-y-auto divide-y divide-slate-100">
                <template x-for="(a, idx) in filteredAddons" :key="a.id">
                    <div class="flex items-start gap-4 px-5 py-4 sm:px-6">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-500" :title="'Sort: ' + (a.sort_order ?? 0)" x-text="idx + 1"></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900" x-text="a.name"></p>
                            <p class="text-xs text-slate-500 line-clamp-2" x-text="a.description || ''"></p>
                            <p class="mt-1 text-sm font-extrabold text-primary">RS <span x-text="Number(a.price).toLocaleString()"></span></p>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <button type="button" @click="moveAddon(idx, -1)" :disabled="orderingAddons || idx === 0" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40" title="Move up"><i class="fa-solid fa-chevron-up text-xs"></i></button>
                            <button type="button" @click="moveAddon(idx, 1)" :disabled="orderingAddons || idx === filteredAddons.length - 1" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40" title="Move down"><i class="fa-solid fa-chevron-down text-xs"></i></button>
                            <button type="button" @click="openAddonModal(a)" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-primary"><i class="fa-solid fa-pen text-sm"></i></button>
                            <button type="button" @click="deleteAddon(a.id)" class="rounded-lg p-2 text-red-500 hover:bg-red-50"><i class="fa-solid fa-trash text-sm"></i></button>
                        </div>
                    </div>
                </template>
                <div x-show="selected && filteredAddons.length === 0" class="px-6 py-12 text-center text-sm text-slate-500">No add-ons in this category.</div>
                <div x-show="!selected" class="px-6 py-12 text-center text-sm text-slate-500">Choose a category to manage add-ons.</div>
            </div>
        </section>
    </div>

    <?php if ($is_super_admin): ?>
    <template x-if="catModalOpen">
        <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
            <div class="absolute inset-0 bg-slate-900/55 backdrop-blur-sm" @click="catModalOpen=false"></div>
            <div class="relative z-10 w-full max-h-[90dvh] overflow-y-auto rounded-t-2xl border border-slate-200 bg-white shadow-glow-lg sm:max-w-md sm:rounded-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h4 class="font-extrabold text-slate-900" x-text="catForm.id ? 'Edit category' : 'New category'"></h4>
                    <button type="button" @click="catModalOpen=false" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form @submit.prevent="saveCategory" class="space-y-4 p-5">
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Name</label>
                        <input x-model="catForm.name" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Description</label>
                        <textarea x-model="catForm.description" rows="2" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Sort order</label>
                        <input type="number" x-model.number="catForm.sort_order" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" @click="catModalOpen=false" class="flex-1 rounded-xl border border-slate-200 py-3 text-sm font-bold text-slate-600 hover:bg-slate-50">Cancel</button>
                        <button type="submit" class="flex-1 rounded-xl bg-primary py-3 text-sm font-bold text-white shadow-md shadow-primary/20 hover:bg-primary-dark">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
    <?php endif; ?>

    <template x-if="addonModalOpen">
        <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
            <div class="absolute inset-0 bg-slate-900/55 backdrop-blur-sm" @click="addonModalOpen=false"></div>
            <div class="relative z-10 w-full max-h-[90dvh] overflow-y-auto rounded-t-2xl border border-slate-200 bg-white shadow-glow-lg sm:max-w-md sm:rounded-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h4 class="font-extrabold text-slate-900" x-text="addonForm.id ? 'Edit add-on' : 'New add-on'"></h4>
                    <button type="button" @click="addonModalOpen=false" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form @submit.prevent="saveAddon" class="space-y-4 p-5">
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Service category</label>
                        <select x-model.number="addonForm.service_category_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                            <template x-for="c in categories" :key="c.id">
                                <option :value="Number(c.id)" x-text="c.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Name</label>
                        <input x-model="addonForm.name" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Details</label>
                        <textarea x-model="addonForm.description" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Price (RS)</label>
                            <input type="number" step="0.01" x-model.number="addonForm.price" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Sort</label>
                            <input type="number" x-model.number="addonForm.sort_order" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                        </div>
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" @click="addonModalOpen=false" class="flex-1 rounded-xl border border-slate-200 py-3 text-sm font-bold text-slate-600 hover:bg-slate-50">Cancel</button>
                        <button type="submit" class="flex-1 rounded-xl bg-primary py-3 text-sm font-bold text-white shadow-md shadow-primary/20 hover:bg-primary-dark">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>

<script>
function serviceCatalog() {
    return {
        categories: [],
        addons: [],
        selected: null,
        catModalOpen: false,
        addonModalOpen: false,
        orderingCats: false,
        orderingAddons: false,
        catForm: { id: null, name: '', description: '', sort_order: 0 },
        addonForm: { id: null, service_category_id: 0, name: '', description: '', price: 0, sort_order: 0 },
        get sortedCategories() {
            return [...this.categories].sort((a, b) => {
                const sa = Number(a.sort_order ?? 0);
                const sb = Number(b.sort_order ?? 0);
                if (sa !== sb) return sa - sb;
                return Number(a.id) - Number(b.id);
            });
        },
        get filteredAddons() {
            if (!this.selected) return [];
            return this.addons
                .filter(a => Number(a.service_category_id) === Number(this.selected.id))
                .sort((a, b) => {
                    const sa = Number(a.sort_order ?? 0);
                    const sb = Number(b.sort_order ?? 0);
                    if (sa !== sb) return sa - sb;
                    return Number(a.id) - Number(b.id);
                });
        },
        async init() {
            await this.fetchCategories();
            await this.fetchAddons();
            if (this.categories.length && !this.selected) this.selected = this.categories[0];
        },
        async fetchCategories() {
            const r = await fetch('../api/admin/api_service_categories.php');
            const data = await r.json();
            if (!Array.isArray(data)) return;
            this.categories = data;
        },
        async fetchAddons() {
            const r = await fetch('../api/admin/api_add_ons.php');
            const data = await r.json();
            if (!Array.isArray(data)) return;
            this.addons = data;
        },
        selectCategory(c) { this.selected = c; },
        openCatModal(c = null) {
            this.catForm = c
                ? { id: c.id, name: c.name || '', description: c.description || '', sort_order: c.sort_order ?? 0 }
                : { id: null, name: '', description: '', sort_order: 0 };
            this.catModalOpen = true;
        },
        async saveCategory() {
            const payload = {
                name: (this.catForm.name || '').trim(),
                description: (this.catForm.description || '').trim(),
                sort_order: Number(this.catForm.sort_order) || 0
            };
            if (this.catForm.id) payload.id = Number(this.catForm.id);
            const r = await fetch('../api/admin/api_service_categories.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const rawText = await r.text();
            let data = {};
            try { data = JSON.parse(rawText); } catch (_) { /* not JSON */ }
            if (!r.ok) {
                alert(data.error || 'Could not save category.');
                return;
            }
            this.catModalOpen = false;
            await this.fetchCategories();
            if (this.selected) {
                this.selected = this.categories.find(x => Number(x.id) === Number(this.selected.id)) || this.categories[0] || null;
            }
        },
        async deleteCategory(id) {
            if (!confirm('Delete this category and all its add-ons?')) return;
            const r = await fetch('../api/admin/api_service_categories.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id })
            });
            if (!r.ok) {
                const data = await r.json().catch(() => ({}));
                alert(data.error || 'Could not delete.');
                return;
            }
            this.selected = null;
            await this.fetchCategories();
            await this.fetchAddons();
            if (this.categories.length) this.selected = this.categories[0];
        },
        openAddonModal(a = null) {
            const cid = this.selected ? Number(this.selected.id) : 0;
            if (a) {
                this.addonForm = {
                    id: Number(a.id),
                    service_category_id: Number(a.service_category_id),
                    name: a.name || '',
                    description: a.description || '',
                    price: Number(a.price),
                    sort_order: a.sort_order ?? 0
                };
            } else {
                this.addonForm = {
                    id: null,
                    service_category_id: cid,
                    name: '',
                    description: '',
                    price: 0,
                    sort_order: 0
                };
            }
            this.addonModalOpen = true;
        },
        async saveAddon() {
            const scid = Number(this.addonForm.service_category_id);
            if (!scid || scid < 1) {
                alert('Please choose a service category.');
                return;
            }
            const payload = {
                service_category_id: scid,
                name: (this.addonForm.name || '').trim(),
                description: (this.addonForm.description || '').trim(),
                price: Number(this.addonForm.price),
                sort_order: Number(this.addonForm.sort_order) || 0
            };
            if (this.addonForm.id) payload.id = Number(this.addonForm.id);
            const r = await fetch('../api/admin/api_add_ons.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await r.json().catch(() => ({}));
            if (!r.ok) {
                alert(data.error || 'Could not save add-on.');
                return;
            }
            this.addonModalOpen = false;
            await this.fetchAddons();
        },
        async deleteAddon(id) {
            if (!confirm('Delete this add-on?')) return;
            const r = await fetch('../api/admin/api_add_ons.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id })
            });
            if (!r.ok) {
                const data = await r.json().catch(() => ({}));
                alert(data.error || 'Could not delete.');
                return;
            }
            await this.fetchAddons();
        },
        async moveCategory(index, direction) {
            const ordered = this.sortedCategories.slice();
            const next = index + direction;
            if (next < 0 || next >= ordered.length) return;
            [ordered[index], ordered[next]] = [ordered[next], ordered[index]];
            this.orderingCats = true;
            try {
                for (let i = 0; i < ordered.length; i++) {
                    const c = ordered[i];
                    const payload = {
                        id: Number(c.id),
                        name: (c.name || '').trim(),
                        description: (c.description || '').trim(),
                        sort_order: (i + 1) * 10
                    };
                    await fetch('../api/admin/api_service_categories.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                }
                await this.fetchCategories();
                if (this.selected) {
                    this.selected = this.categories.find(x => Number(x.id) === Number(this.selected.id)) || this.categories[0] || null;
                }
            } finally {
                this.orderingCats = false;
            }
        },
        async moveAddon(index, direction) {
            if (!this.selected) return;
            const ordered = this.filteredAddons.slice();
            const next = index + direction;
            if (next < 0 || next >= ordered.length) return;
            [ordered[index], ordered[next]] = [ordered[next], ordered[index]];
            this.orderingAddons = true;
            try {
                for (let i = 0; i < ordered.length; i++) {
                    const a = ordered[i];
                    const payload = {
                        id: Number(a.id),
                        service_category_id: Number(a.service_category_id),
                        name: (a.name || '').trim(),
                        description: (a.description || '').trim(),
                        price: Number(a.price),
                        sort_order: (i + 1) * 10
                    };
                    await fetch('../api/admin/api_add_ons.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                }
                await this.fetchAddons();
            } finally {
                this.orderingAddons = false;
            }
        }
    };
}
</script>
