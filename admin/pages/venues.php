<?php
$is_super_admin = (($_SESSION['admin_role'] ?? 'super_admin') === 'super_admin');
?>
<div x-data="venuesAdvanced()" x-init="initData()">
    <header class="mb-6 flex flex-col gap-4 sm:mb-8 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">Halls</h2>
            <p class="mt-1 text-sm text-slate-500">Main event category, pricing, gallery, map, video, active status, and which service catalog items this hall offers.</p>
        </div>
        <?php if ($is_super_admin): ?>
        <button type="button" @click="openModal()" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-bold text-white shadow-md shadow-primary/25 hover:bg-primary-dark sm:w-auto sm:py-2.5">
            <i class="fa-solid fa-plus text-xs"></i> Add hall
        </button>
        <?php endif; ?>
    </header>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-glow">
        <div class="-mx-px overflow-x-auto">
            <table class="w-full min-w-[800px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/95 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3.5 sm:px-6">Hall</th>
                        <th class="hidden px-6 lg:table-cell">Main category</th>
                        <th class="px-4 sm:px-6">Status</th>
                        <th class="px-4 sm:px-6">Price</th>
                        <th class="px-4 text-right sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="v in venues" :key="v.id">
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <div class="h-12 w-16 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                                        <img :src="'../' + (v.featured_image || (v.images && v.images[0]) || 'https://placehold.co/120x80/e8f0fc/0056b3?text=V')" class="h-full w-full object-cover" alt="">
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900" x-text="v.name"></p>
                                        <p class="text-xs text-slate-500 lg:hidden" x-text="eventCatNames(v.event_category_ids || [v.category_id])"></p>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden px-6 lg:table-cell">
                                <span class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-semibold" x-text="eventCatNames(v.event_category_ids || [v.category_id])"></span>
                            </td>
                            <td class="px-4 sm:px-6">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase" :class="Number(v.is_active) ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'" x-text="Number(v.is_active) ? 'Active' : 'Inactive'"></span>
                            </td>
                            <td class="whitespace-nowrap px-4 font-extrabold text-primary sm:px-6">RS <span x-text="v.price"></span></td>
                            <td class="px-4 py-4 text-right sm:px-6">
                                <button type="button" @click="openModal(v)" class="mr-1 inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:border-primary/40 hover:bg-primary-light hover:text-primary"><i class="fa-solid fa-pen text-sm"></i></button>
                                <?php if ($is_super_admin): ?>
                                <button type="button" @click="deleteVenue(v.id)" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-red-600 hover:bg-red-50"><i class="fa-solid fa-trash text-sm"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="venues.length === 0">
                        <td colspan="5" class="px-6 py-14 text-center text-slate-500">No halls yet.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display:none;">
        <div class="absolute inset-0 bg-slate-900/55 backdrop-blur-sm" @click="isModalOpen = false"></div>
        <div class="relative z-10 flex max-h-[min(96dvh,900px)] w-full flex-col rounded-t-2xl border border-slate-200 bg-white shadow-glow-lg sm:max-w-3xl sm:rounded-2xl">
            <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-lg font-extrabold text-slate-900" x-text="formData.id ? 'Edit hall' : 'New hall'"></h3>
                <button type="button" @click="isModalOpen = false" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="venueForm" @submit.prevent="saveData" class="flex-1 space-y-6 overflow-y-auto px-5 py-5 sm:px-6" enctype="multipart/form-data">
                <input type="hidden" name="id" :value="formData.id || ''">

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Hall name</label>
                        <input name="name" x-model="formData.name" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Main event categories</label>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-3">
                            <div class="flex flex-wrap gap-2">
                                <template x-for="c in eventCategories" :key="c.id">
                                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition"
                                        :class="selectedEventCategoryIds.includes(Number(c.id)) ? 'border-primary bg-primary-light text-primary' : 'border-slate-200 bg-white text-slate-700'">
                                        <input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300 text-primary" :value="c.id" x-model="selectedEventCategoryIds">
                                        <span x-text="c.name"></span>
                                    </label>
                                </template>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-500">Select one or more. The first selected will be stored as primary.</p>
                        </div>
                        <input type="hidden" name="category_id" :value="selectedEventCategoryIds.length ? selectedEventCategoryIds[0] : ''">
                    </div>
                    <div class="flex items-end gap-4">
                        <input type="hidden" name="is_active" :value="formData.is_active ? '1' : '0'">
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-bold text-slate-700">
                            <input type="checkbox" :checked="Number(formData.is_active) === 1" @change="formData.is_active = $event.target.checked ? 1 : 0" class="h-4 w-4 rounded border-slate-300 text-primary">
                            Active (visible on public site)
                        </label>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Base price (RS)</label>
                        <input type="number" step="0.01" name="price" x-model="formData.price" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Capacity (guests)</label>
                        <input type="number" name="capacity" x-model="formData.capacity" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Description</label>
                        <textarea name="description" x-model="formData.description" rows="3" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Address (text)</label>
                        <input name="address" x-model="formData.address" placeholder="Street, city…" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Google Maps embed HTML</label>
                        <textarea name="map_embed" x-model="formData.map_embed" rows="3" placeholder="Paste full &lt;iframe&gt;… from Google Maps → Share → Embed" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 font-mono text-xs outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-500">Video URL (YouTube / Vimeo)</label>
                        <input type="url" name="video_url" x-model="formData.video_url" placeholder="https://…" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                    </div>
                </div>

                <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 p-5">
                    <label class="mb-2 block text-xs font-bold uppercase text-slate-500">Featured image</label>
                    <input type="file" name="featured_image" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" class="block w-full text-sm text-slate-500 file:mr-4 file:rounded-xl file:border-0 file:bg-primary-light file:px-4 file:py-2 file:text-sm file:font-bold file:text-primary">
                    <p class="mt-1 text-[11px] text-slate-400">Shown first on cards and hero. Optional if gallery exists.</p>
                </div>

                <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 p-5">
                    <label class="mb-2 block text-xs font-bold uppercase text-slate-500">Gallery images</label>
                    <input type="file" name="images[]" multiple accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" x-ref="galleryInput" class="block w-full text-sm text-slate-500 file:mr-4 file:rounded-xl file:border-0 file:bg-primary-light file:px-4 file:py-2 file:text-sm file:font-bold file:text-primary">
                    <div class="mt-3 flex flex-wrap gap-2" x-show="formData.images && formData.images.length">
                        <template x-for="img in formData.images" :key="img">
                            <div class="h-16 w-16 overflow-hidden rounded-lg border border-slate-200">
                                <img :src="'../' + img" class="h-full w-full object-cover" alt="">
                            </div>
                        </template>
                    </div>
                </div>

                <div>
                    <h4 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Service catalog — link categories to this hall</h4>
                    <p class="mb-3 text-xs text-slate-500">Add-ons can only be offered if their category is checked.</p>
                    <div class="flex flex-wrap gap-3">
                        <template x-for="sc in serviceCategories" :key="sc.id">
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2 text-sm font-semibold transition" :class="selectedServiceCatIds.includes(Number(sc.id)) ? 'border-primary bg-primary-light text-primary' : 'border-slate-200 bg-white text-slate-700'">
                                <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-primary" :value="sc.id" x-model="selectedServiceCatIds">
                                <span x-text="sc.name"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <div>
                    <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Hall add-ons &amp; prices</h4>
                        <button type="button" @click="addAddonRow()" class="text-xs font-bold text-primary hover:underline">+ Add row</button>
                    </div>
                    <p class="mb-3 text-xs text-slate-500">Pick an add-on from your catalog and set the price for this hall (can match or override list price).</p>
                    <div class="space-y-2">
                        <template x-for="(row, idx) in venueAddonRows" :key="idx">
                            <div class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50/50 p-3 sm:flex-row sm:items-center">
                                <select x-model.number="row.add_on_id" class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option value="0">— Select add-on —</option>
                                    <template x-for="a in addOnOptionsForVenue" :key="a.id">
                                        <option :value="a.id" x-text="a.service_category_name + ' · ' + a.name + ' (list RS ' + Number(a.price).toLocaleString() + ')'"></option>
                                    </template>
                                </select>
                                <input type="number" step="0.01" x-model.number="row.price" placeholder="Price" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm sm:w-36">
                                <button type="button" @click="venueAddonRows.splice(idx,1)" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-red-600 hover:bg-red-50 sm:shrink-0">Remove</button>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:gap-3">
                    <button type="button" @click="isModalOpen = false" class="w-full rounded-xl border border-slate-200 py-3 text-sm font-bold text-slate-600 hover:bg-slate-50 sm:flex-1">Cancel</button>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary py-3 text-sm font-bold text-white shadow-md shadow-primary/20 hover:bg-primary-dark sm:flex-1" :disabled="isSaving">
                        <span x-show="!isSaving">Save hall</span>
                        <span x-show="isSaving"><i class="fa-solid fa-spinner animate-spin"></i> Saving…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function venuesAdvanced() {
    return {
        venues: [],
        eventCategories: [],
        serviceCategories: [],
        allAddOns: [],
        isModalOpen: false,
        isSaving: false,
        selectedServiceCatIds: [],
        selectedEventCategoryIds: [],
        venueAddonRows: [],
        formData: { id: null, category_id: '', name: '', description: '', capacity: '', price: '', video_url: '', address: '', map_embed: '', is_active: 1, images: [] },
        get addOnOptionsForVenue() {
            const ids = this.selectedServiceCatIds.map(Number);
            return this.allAddOns.filter(a => ids.includes(Number(a.service_category_id)));
        },
        eventCatName(id) {
            const c = this.eventCategories.find(x => Number(x.id) === Number(id));
            return c ? c.name : '—';
        },
        eventCatNames(ids) {
            const arr = Array.isArray(ids) ? ids.map(Number) : [];
            if (!arr.length) return this.eventCatName(this.formData?.category_id);
            return arr
                .map(id => this.eventCategories.find(x => Number(x.id) === id))
                .filter(Boolean)
                .map(x => x.name)
                .join(', ');
        },
        async initData() {
            await Promise.all([
                fetch('../api/admin/api_categories.php').then(r => r.json()).then(d => { this.eventCategories = d; }),
                fetch('../api/admin/api_service_categories.php').then(r => r.json()).then(d => { this.serviceCategories = d; }),
                fetch('../api/admin/api_add_ons.php').then(r => r.json()).then(d => { this.allAddOns = d; }),
                this.fetchVenues()
            ]);
        },
        async fetchVenues() {
            const r = await fetch('../api/admin/api_venues.php');
            this.venues = await r.json();
        },
        openModal(v = null) {
            if (v) {
                this.formData = { ...v, category_id: Number(v.category_id || 0), is_active: Number(v.is_active) ? 1 : 0 };
                const ids = Array.isArray(v.event_category_ids) ? v.event_category_ids.map(Number).filter(id => id > 0) : [];
                this.selectedEventCategoryIds = ids.length ? ids : (this.formData.category_id ? [Number(this.formData.category_id)] : []);
                this.selectedServiceCatIds = (v.service_category_ids || []).map(Number);
                this.venueAddonRows = (v.venue_add_ons || []).map(x => ({ add_on_id: Number(x.add_on_id), price: Number(x.price) }));
                if (!this.venueAddonRows.length) this.venueAddonRows = [{ add_on_id: 0, price: 0 }];
            } else {
                this.formData = { id: null, category_id: this.eventCategories[0] ? Number(this.eventCategories[0].id) : '', name: '', description: '', capacity: '', price: '', video_url: '', address: '', map_embed: '', is_active: 1, images: [] };
                this.selectedEventCategoryIds = this.formData.category_id ? [Number(this.formData.category_id)] : [];
                this.selectedServiceCatIds = [];
                this.venueAddonRows = [{ add_on_id: 0, price: 0 }];
            }
            this.$nextTick(() => { if (this.$refs.galleryInput) this.$refs.galleryInput.value = ''; });
            this.isModalOpen = true;
        },
        addAddonRow() {
            this.venueAddonRows.push({ add_on_id: 0, price: 0 });
        },
        async deleteVenue(id) {
            if (!confirm('Delete this hall and its images?')) return;
            await fetch('../api/admin/api_venues.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id })
            });
            this.fetchVenues();
        },
        async saveData() {
            this.isSaving = true;
            const form = document.getElementById('venueForm');
            const fd = new FormData(form);
            const rows = this.venueAddonRows
                .filter(r => r.add_on_id > 0)
                .map(r => ({ add_on_id: r.add_on_id, price: r.price }));
            const eventCats = this.selectedEventCategoryIds.map(id => Number(id)).filter(id => id > 0);
            if (!eventCats.length) {
                alert('Please select at least one main event category.');
                this.isSaving = false;
                return;
            }
            fd.set('category_id', String(eventCats[0]));
            fd.set('event_category_ids', JSON.stringify(eventCats));
            fd.set('service_category_ids', JSON.stringify(this.selectedServiceCatIds.map(id => Number(id)).filter(id => id > 0)));
            fd.set('venue_add_ons', JSON.stringify(rows));
            try {
                const res = await fetch('../api/admin/api_venues.php', { method: 'POST', body: fd });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || data.error) {
                    alert(data.error || `Could not save hall (${res.status}).`);
                    return;
                }
                this.isModalOpen = false;
                await this.fetchVenues();
            } catch (e) {
                console.error(e);
                alert('Failed to save hall.');
            } finally {
                this.isSaving = false;
            }
        }
    };
}
</script>
