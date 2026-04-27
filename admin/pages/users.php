<div x-data="usersManager()" x-init="init()" class="space-y-8">
    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-glow">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 class="font-extrabold text-slate-900">Super admins</h3>
            <p class="mt-1 text-xs text-slate-500">Create and edit super admin accounts, including your own profile.</p>
        </div>
        <form @submit.prevent="createSuperAdmin" class="grid gap-3 border-b border-slate-100 p-5 sm:grid-cols-3 sm:px-6">
            <input x-model="superAdminForm.username" placeholder="Username" required class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
            <input type="password" x-model="superAdminForm.password" placeholder="Password" required class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
            <button type="submit" class="rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-primary-dark">Create super admin</button>
        </form>
        <div class="max-h-[260px] overflow-auto divide-y divide-slate-100">
            <template x-for="a in superAdmins" :key="a.id">
                <div class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900" x-text="a.username"></p>
                        <p class="text-xs text-slate-500">
                            Super admin
                            <span x-show="Number(a.id) === currentAdminId" class="ml-1 rounded-md bg-primary-light px-1.5 py-0.5 font-bold text-primary">You</span>
                        </p>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="openEditSuperAdmin(a)" class="rounded-lg p-2 text-slate-700 hover:bg-slate-100" title="Edit">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <button type="button" @click="deleteSuperAdmin(a.id)" class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Delete">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            </template>
            <div x-show="superAdmins.length===0" class="px-6 py-10 text-center text-sm text-slate-500">No super admins found.</div>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-glow">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="font-extrabold text-slate-900">Registered users</h3>
                <p class="mt-1 text-xs text-slate-500">Customers who can log in and place bookings.</p>
            </div>
            <div class="max-h-[520px] overflow-auto divide-y divide-slate-100">
                <template x-for="u in users" :key="u.id">
                    <div class="px-5 py-4 sm:px-6">
                        <p class="font-bold text-slate-900" x-text="u.full_name"></p>
                        <p class="text-xs text-slate-500" x-text="u.email"></p>
                        <p class="text-xs text-slate-400" x-text="u.phone || '—'"></p>
                    </div>
                </template>
                <div x-show="users.length===0" class="px-6 py-12 text-center text-sm text-slate-500">No users yet.</div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-glow">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="font-extrabold text-slate-900">Hall partners</h3>
                <p class="mt-1 text-xs text-slate-500">Create and manage hall-specific login accounts.</p>
            </div>
            <form @submit.prevent="createPartner" class="grid gap-3 border-b border-slate-100 p-5 sm:grid-cols-3 sm:px-6">
                <input x-model="form.username" placeholder="Username" required class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
                <input type="password" x-model="form.password" placeholder="Password" required class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
                <select x-model.number="form.venue_id" required class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
                    <option value="0">Assign hall…</option>
                    <template x-for="v in venues" :key="v.id"><option :value="Number(v.id)" x-text="v.name"></option></template>
                </select>
                <button type="submit" class="sm:col-span-3 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-primary-dark">Create partner login</button>
            </form>
            <div class="max-h-[360px] overflow-auto divide-y divide-slate-100">
                <template x-for="p in partners" :key="p.id">
                    <div class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900" x-text="p.username"></p>
                            <p class="truncate text-xs text-slate-500" x-text="p.venue_name || 'No hall assigned'"></p>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="openEditPartner(p)" class="rounded-lg p-2 text-slate-700 hover:bg-slate-100" title="Edit">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" @click="deletePartner(p.id)" class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Delete">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </template>
                <div x-show="partners.length===0" class="px-6 py-10 text-center text-sm text-slate-500">No hall partners yet.</div>
            </div>
        </section>
    </div>

    <div x-show="isEditModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display:none;">
        <div class="absolute inset-0 bg-slate-900/55 backdrop-blur-sm" @click="isEditModalOpen = false" x-transition.opacity></div>
        <div class="relative z-10 flex w-full max-h-[min(92dvh,640px)] flex-col rounded-t-2xl border border-slate-200/80 bg-white shadow-glow-lg sm:max-w-md sm:rounded-2xl" x-transition>
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-lg font-extrabold text-slate-900" x-text="editType === 'super_admin' ? 'Edit super admin' : 'Edit hall partner'"></h3>
                <button type="button" @click="isEditModalOpen = false" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form @submit.prevent="saveEdit" class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Username</label>
                    <input type="text" x-model="editForm.username" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
                </div>
                <div x-show="editType === 'partner'">
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Assigned hall</label>
                    <select x-model.number="editForm.venue_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
                        <option value="0">Assign hall…</option>
                        <template x-for="v in venues" :key="v.id"><option :value="Number(v.id)" x-text="v.name"></option></template>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">New password (optional)</label>
                    <input type="password" x-model="editForm.password" minlength="6" placeholder="Leave blank to keep current password" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:gap-3">
                    <button type="button" @click="isEditModalOpen = false" class="w-full rounded-xl border border-slate-200 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50 sm:flex-1">Cancel</button>
                    <button type="submit" class="w-full rounded-xl bg-primary py-2.5 text-sm font-bold text-white hover:bg-primary-dark sm:flex-1">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function usersManager() {
    return {
        users: [],
        partners: [],
        superAdmins: [],
        currentAdminId: 0,
        venues: [],
        form: { username: '', password: '', venue_id: 0 },
        superAdminForm: { username: '', password: '' },
        isEditModalOpen: false,
        editType: '',
        editForm: { id: 0, username: '', venue_id: 0, password: '' },
        async init() {
            await Promise.all([this.fetchAll(), this.fetchVenues()]);
        },
        async fetchAll() {
            const r = await fetch('../api/admin/api_users.php');
            const d = await r.json().catch(() => ({}));
            if (!r.ok) {
                alert(d.error || 'Could not load users and partners.');
                this.users = [];
                this.partners = [];
                this.superAdmins = [];
                return;
            }
            this.users = d.users || [];
            this.partners = d.partners || [];
            this.superAdmins = d.super_admins || [];
            this.currentAdminId = Number(d.current_admin_id || 0);
        },
        async fetchVenues() {
            const r = await fetch('../api/admin/api_venues.php');
            const d = await r.json();
            this.venues = Array.isArray(d) ? d : [];
        },
        async createPartner() {
            const r = await fetch('../api/admin/api_users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'create_partner', ...this.form })
            });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) return alert(d.error || 'Could not create partner.');
            this.form = { username: '', password: '', venue_id: 0 };
            await this.fetchAll();
        },
        async deletePartner(id) {
            if (!confirm('Delete this hall partner?')) return;
            const r = await fetch('../api/admin/api_users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete_partner', id })
            });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) return alert(d.error || 'Could not delete partner.');
            await this.fetchAll();
        },
        async createSuperAdmin() {
            const r = await fetch('../api/admin/api_users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'create_super_admin', ...this.superAdminForm })
            });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) return alert(d.error || 'Could not create super admin.');
            this.superAdminForm = { username: '', password: '' };
            await this.fetchAll();
        },
        async deleteSuperAdmin(id) {
            if (!confirm('Delete this super admin account?')) return;
            const r = await fetch('../api/admin/api_users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete_super_admin', id })
            });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) return alert(d.error || 'Could not delete super admin.');
            await this.fetchAll();
        },
        openEditSuperAdmin(admin) {
            this.editType = 'super_admin';
            this.editForm = {
                id: Number(admin.id || 0),
                username: admin.username || '',
                venue_id: 0,
                password: ''
            };
            this.isEditModalOpen = true;
        },
        openEditPartner(partner) {
            this.editType = 'partner';
            this.editForm = {
                id: Number(partner.id || 0),
                username: partner.username || '',
                venue_id: Number(partner.venue_id || 0),
                password: ''
            };
            this.isEditModalOpen = true;
        },
        async saveEdit() {
            if (this.editType === 'super_admin') {
                const payload = {
                    action: 'update_super_admin',
                    id: this.editForm.id,
                    username: (this.editForm.username || '').trim()
                };
                if ((this.editForm.password || '').trim() !== '') payload.password = this.editForm.password;
                const r = await fetch('../api/admin/api_users.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const d = await r.json().catch(() => ({}));
                if (!r.ok) return alert(d.error || 'Could not update super admin.');
            } else if (this.editType === 'partner') {
                const payload = {
                    action: 'update_partner',
                    id: this.editForm.id,
                    username: (this.editForm.username || '').trim(),
                    venue_id: Number(this.editForm.venue_id || 0)
                };
                if ((this.editForm.password || '').trim() !== '') payload.password = this.editForm.password;
                const r = await fetch('../api/admin/api_users.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const d = await r.json().catch(() => ({}));
                if (!r.ok) return alert(d.error || 'Could not update partner account.');
            }
            this.isEditModalOpen = false;
            await this.fetchAll();
        }
    };
}
</script>
