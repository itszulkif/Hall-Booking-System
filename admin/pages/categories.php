<div x-data="categoriesManager()" x-init="fetchData()">
    <header class="mb-6 flex flex-col gap-4 sm:mb-8 lg:flex-row lg:items-end lg:justify-between lg:gap-6">
        <div class="min-w-0">
            <h2 class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">Event categories</h2>
            <p class="mt-1 text-sm text-slate-500">Names and descriptions shown on the public booking flow.</p>
        </div>
        <button type="button" @click="openModal()" class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-bold text-white shadow-md shadow-primary/25 transition hover:bg-primary-dark sm:w-auto sm:py-2.5">
            <i class="fa-solid fa-plus text-xs"></i>
            Add category
        </button>
    </header>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-glow">
        <div class="-mx-px overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/95 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="hidden px-6 py-4 lg:table-cell">Image</th>
                        <th class="px-4 py-3.5 sm:px-6 sm:py-4">Name</th>
                        <th class="hidden px-6 py-4 md:table-cell">Description</th>
                        <th class="px-4 py-3.5 text-right sm:px-6 sm:py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="cat in categories" :key="cat.id">
                        <tr class="transition hover:bg-slate-50/80">
                            <td class="hidden px-6 py-4 align-middle lg:table-cell">
                                <template x-if="cat.image_path">
                                    <img :src="'../' + cat.image_path" alt="" class="h-12 w-16 rounded-lg border border-slate-200 object-cover">
                                </template>
                                <template x-if="!cat.image_path">
                                    <div class="flex h-12 w-16 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 text-[10px] font-semibold uppercase tracking-wide text-slate-400">No image</div>
                                </template>
                            </td>
                            <td class="px-4 py-4 align-middle font-bold text-slate-900 sm:px-6">
                                <span x-text="cat.name"></span>
                                <p class="mt-1 text-xs font-normal text-slate-500 md:hidden line-clamp-2" x-text="cat.description"></p>
                            </td>
                            <td class="hidden max-w-md px-6 py-4 align-middle text-slate-600 md:table-cell">
                                <span class="line-clamp-2" x-text="cat.description"></span>
                            </td>
                            <td class="px-4 py-4 text-right align-middle sm:px-6">
                                <div class="inline-flex flex-wrap justify-end gap-1">
                                    <button type="button" @click="openModal(cat)" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-primary/40 hover:bg-primary-light hover:text-primary" title="Edit">
                                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                                    </button>
                                    <button type="button" @click="deleteCat(cat.id)" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-red-600 transition hover:border-red-200 hover:bg-red-50" title="Delete">
                                        <i class="fa-solid fa-trash text-sm"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="categories.length === 0">
                        <td colspan="4" class="px-6 py-14 text-center text-slate-400">
                            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-300"><i class="fa-solid fa-layer-group"></i></div>
                            <p class="text-sm font-semibold text-slate-600">No categories yet</p>
                            <p class="mt-1 text-xs text-slate-400">Create one to organize your venues.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display: none;">
        <div class="absolute inset-0 bg-slate-900/55 backdrop-blur-sm" @click="isModalOpen = false" x-transition.opacity></div>
        <div class="relative z-10 flex max-h-[min(92dvh,640px)] w-full flex-col rounded-t-2xl border border-slate-200/80 bg-white shadow-glow-lg sm:max-w-md sm:rounded-2xl" x-transition>
            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-lg font-extrabold text-slate-900" x-text="formData.id ? 'Edit category' : 'New category'"></h3>
                <button type="button" @click="isModalOpen = false" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form @submit.prevent="saveData" class="flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Name</label>
                    <input type="text" x-model="formData.name" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm font-medium text-slate-900 outline-none transition focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Description</label>
                    <textarea x-model="formData.description" rows="3" class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/15"></textarea>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Category image</label>
                    <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" @change="onImageChange($event)" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-light file:px-3 file:py-2 file:text-xs file:font-bold file:text-primary hover:file:bg-primary-light/80">
                    <p class="mt-1 text-xs text-slate-400">JPG, PNG, WEBP, or GIF. Max 5MB.</p>
                    <template x-if="imagePreview">
                        <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <img :src="imagePreview" alt="Category preview" class="h-28 w-full rounded-lg object-cover sm:h-32">
                            <button type="button" @click="clearImage()" class="mt-2 text-xs font-bold text-red-600 hover:underline">Remove image</button>
                        </div>
                    </template>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:gap-3">
                    <button type="button" @click="isModalOpen = false" class="w-full rounded-xl border border-slate-200 py-3 text-sm font-bold text-slate-600 transition hover:bg-slate-50 sm:flex-1">Cancel</button>
                    <button type="submit" class="w-full rounded-xl bg-primary py-3 text-sm font-bold text-white shadow-md shadow-primary/20 transition hover:bg-primary-dark sm:flex-1">Save category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function categoriesManager() {
    return {
        categories: [],
        isModalOpen: false,
        formData: { id: null, name: '', description: '' },
        imageFile: null,
        imagePreview: '',
        removeImage: false,
        async fetchData() {
            const res = await fetch('../api/admin/api_categories.php');
            this.categories = await res.json();
        },
        openModal(cat = null) {
            if (cat) {
                this.formData = { ...cat };
                this.imagePreview = cat.image_path ? ('../' + cat.image_path) : '';
            } else {
                this.formData = { id: null, name: '', description: '' };
                this.imagePreview = '';
            }
            this.imageFile = null;
            this.removeImage = false;
            this.isModalOpen = true;
        },
        onImageChange(event) {
            const file = event.target.files && event.target.files[0] ? event.target.files[0] : null;
            this.imageFile = file;
            this.removeImage = false;
            if (!file) return;
            this.imagePreview = URL.createObjectURL(file);
        },
        clearImage() {
            this.imageFile = null;
            this.imagePreview = '';
            this.removeImage = true;
        },
        async deleteCat(id) {
            if (!confirm('Are you sure you want to delete this category? By deleting it, any associated venues and bookings will also be deleted (cascade).')) return;
            await fetch('../api/admin/api_categories.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id })
            });
            this.fetchData();
        },
        async saveData() {
            const payload = new FormData();
            payload.append('name', (this.formData.name || '').trim());
            payload.append('description', (this.formData.description || '').trim());
            if (this.formData.id) payload.append('id', String(this.formData.id));
            if (this.removeImage) payload.append('clear_image', '1');
            if (this.imageFile) payload.append('image', this.imageFile);
            const r = await fetch('../api/admin/api_categories.php', {
                method: 'POST',
                body: payload
            });
            const data = await r.json().catch(() => ({}));
            if (!r.ok) {
                alert(data.error || 'Could not save category.');
                return;
            }
            this.isModalOpen = false;
            this.fetchData();
        }
    }
}
</script>
