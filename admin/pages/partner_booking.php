<?php
require_once '../api/db.php';
$db = (new Database())->getConnection();
$partnerHallId = isset($_SESSION['partner_venue_id']) ? (int) $_SESSION['partner_venue_id'] : 0;
if ($partnerHallId < 1) {
    echo '<div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-800">No hall is assigned to this partner account yet.</div>';
    return;
}
$hallStmt = $db->prepare("SELECT name, price FROM venues WHERE id = ? LIMIT 1");
$hallStmt->execute([$partnerHallId]);
$hallRow = $hallStmt->fetch(PDO::FETCH_ASSOC) ?: [];
$hallName = (string) ($hallRow['name'] ?? 'My Hall');
$hallBasePrice = (float) ($hallRow['price'] ?? 0);
?>

<div x-data="partnerBookingPage()" x-init="init()" class="mx-auto max-w-5xl space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-md sm:p-6">
        <h2 class="text-xl font-extrabold text-slate-900">Create Booking</h2>
        <p class="mt-1 text-sm text-slate-500">Submit a booking directly for <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($hallName); ?></span>.</p>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-md sm:p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-sm font-bold uppercase tracking-wide text-slate-500">Booking form</h3>
            <span class="rounded-full border border-primary/20 bg-primary-light px-3 py-1 text-xs font-bold text-primary">
                Hall base: RS <?php echo number_format($hallBasePrice, 2); ?>
            </span>
        </div>
        <form @submit.prevent="submitBooking" class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <select x-model.number="form.category_id" required class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-primary">
                <option value="0">Select category…</option>
                <template x-for="cat in categories" :key="cat.id">
                    <option :value="Number(cat.id)" x-text="cat.name"></option>
                </template>
            </select>
            <input type="date" x-model="form.booking_date" required class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-primary">
            <select x-model="form.booking_shift" required class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-primary">
                <option value="morning">Morning (09:00)</option>
                <option value="evening">Evening (17:00)</option>
            </select>
            <input type="number" min="1" x-model.number="form.guest_count" required class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-primary" placeholder="Guest count">
        </form>

        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-3">
            <div class="mb-2 flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Add-ons (optional)</p>
                <p class="text-xs font-semibold text-slate-500">Estimated total: <span class="font-extrabold text-primary" x-text="'RS ' + estimatedTotal().toLocaleString()"></span></p>
            </div>
            <div class="max-h-52 space-y-2 overflow-auto pr-1" x-show="addons.length > 0">
                <template x-for="addon in addons" :key="addon.id">
                    <label class="flex cursor-pointer items-center justify-between rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                        <span>
                            <span class="font-semibold text-slate-800" x-text="addon.name"></span>
                            <span class="ml-2 text-xs text-slate-500" x-text="addon.category_name || ''"></span>
                        </span>
                        <span class="flex items-center gap-3">
                            <span class="text-xs font-bold text-primary" x-text="'RS ' + Number(addon.price || 0).toLocaleString()"></span>
                            <input type="checkbox" :value="addon.id" :checked="form.addons.includes(Number(addon.id))" @change="toggleAddon(addon.id, $event.target.checked)" class="h-4 w-4 rounded border-slate-300 text-primary focus:ring-primary/30">
                        </span>
                    </label>
                </template>
            </div>
            <p x-show="addons.length === 0" class="text-xs text-slate-500">No add-ons configured for this hall yet.</p>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
            <button type="button" @click="resetForm" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">Reset</button>
            <button type="button" @click="submitBooking" :disabled="submitting" class="rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-primary-dark disabled:cursor-not-allowed disabled:opacity-70">
                <span x-text="submitting ? 'Submitting…' : 'Submit booking'"></span>
            </button>
        </div>
    </section>
</div>

<script>
function partnerBookingPage() {
    return {
        venueId: <?php echo (int) $partnerHallId; ?>,
        hallBasePrice: <?php echo (float) $hallBasePrice; ?>,
        categories: [],
        addons: [],
        form: {
            category_id: 0,
            booking_date: '',
            booking_shift: 'morning',
            guest_count: 100,
            addons: []
        },
        submitting: false,
        init() {
            this.prefillDate();
            this.loadData();
        },
        prefillDate() {
            const d = new Date();
            this.form.booking_date = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        },
        async loadData() {
            try {
                const [catsRes, addonsRes] = await Promise.all([
                    fetch('../api/get_categories.php'),
                    fetch(`../api/get_venue_addons.php?venue_id=${encodeURIComponent(this.venueId)}`)
                ]);
                const categories = await catsRes.json().catch(() => []);
                const addonPayload = await addonsRes.json().catch(() => ({ categories: [] }));
                this.categories = Array.isArray(categories) ? categories : [];
                const addonRows = [];
                for (const group of (addonPayload.categories || [])) {
                    for (const addon of (group.add_ons || [])) {
                        addonRows.push({
                            id: Number(addon.id || 0),
                            name: addon.name || 'Add-on',
                            price: Number(addon.price || 0),
                            category_name: group.name || ''
                        });
                    }
                }
                this.addons = addonRows;
            } catch (e) {
                this.categories = [];
                this.addons = [];
            }
        },
        toggleAddon(addonId, checked) {
            const id = Number(addonId || 0);
            if (!id) return;
            const set = new Set((this.form.addons || []).map(Number));
            if (checked) set.add(id); else set.delete(id);
            this.form.addons = Array.from(set);
        },
        estimatedTotal() {
            let total = Number(this.hallBasePrice || 0);
            const selected = new Set((this.form.addons || []).map(Number));
            for (const addon of this.addons) {
                if (selected.has(Number(addon.id || 0))) total += Number(addon.price || 0);
            }
            return total;
        },
        resetForm() {
            const keepDate = this.form.booking_date;
            this.form = { category_id: 0, booking_date: keepDate, booking_shift: 'morning', guest_count: 100, addons: [] };
        },
        shiftTime(shift) {
            return String(shift || '').toLowerCase() === 'evening' ? '17:00:00' : '09:00:00';
        },
        async submitBooking() {
            if (this.submitting) return;
            if (!Number(this.form.category_id || 0)) return alert('Please select a category.');
            if (!String(this.form.booking_date || '')) return alert('Please select a booking date.');
            if (!Number(this.form.guest_count || 0)) return alert('Please enter guest count.');
            this.submitting = true;
            try {
                const payload = {
                    category_id: Number(this.form.category_id),
                    booking_date: this.form.booking_date,
                    event_end_date: this.form.booking_date,
                    booking_shift: this.form.booking_shift,
                    booking_time: this.shiftTime(this.form.booking_shift),
                    guest_count: Number(this.form.guest_count),
                    venue_id: Number(this.venueId),
                    addons: (this.form.addons || []).map(Number),
                    total_price: this.estimatedTotal()
                };
                const res = await fetch('../api/book.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    alert(data.message || 'Could not submit booking.');
                    return;
                }
                alert('Booking submitted successfully.');
                window.location.href = '?page=bookings';
            } finally {
                this.submitting = false;
            }
        }
    };
}
</script>
