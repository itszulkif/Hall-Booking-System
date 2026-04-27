<div x-data="partnerAccountSettings()" x-init="load()" class="mx-auto max-w-3xl space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-md sm:p-6">
        <h2 class="text-xl font-extrabold text-slate-900">My Account</h2>
        <p class="mt-1 text-sm text-slate-500">Update your profile details and password here. These settings were moved out of the dashboard for a cleaner operations view.</p>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-md sm:p-6">
        <form @submit.prevent="save" class="space-y-4">
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Username</label>
                <input type="text" x-model="form.username" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Current password</label>
                    <input type="password" x-model="form.current_password" placeholder="Required to save changes" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">New password (optional)</label>
                    <input type="password" x-model="form.new_password" minlength="6" placeholder="Leave blank to keep current password" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm outline-none focus:border-primary">
                </div>
            </div>
            <div class="flex justify-end border-t border-slate-100 pt-4">
                <button type="submit" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-dark">Save account changes</button>
            </div>
        </form>
    </section>
</div>

<script>
function partnerAccountSettings() {
    return {
        form: { username: '', current_password: '', new_password: '' },
        async load() {
            const r = await fetch('../api/admin/api_account.php');
            const d = await r.json().catch(() => ({}));
            if (!r.ok) {
                alert(d.error || 'Could not load account details.');
                return;
            }
            this.form.username = d.username || '';
        },
        async save() {
            if ((this.form.current_password || '').trim() === '') {
                alert('Current password is required.');
                return;
            }
            const r = await fetch('../api/admin/api_account.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(this.form)
            });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) {
                alert(d.error || 'Could not update account.');
                return;
            }
            this.form.current_password = '';
            this.form.new_password = '';
            alert('Account updated successfully.');
        }
    };
}
</script>
