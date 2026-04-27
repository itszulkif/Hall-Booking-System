<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?next=' . urlencode('../index.html'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Book Venue</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-slate-100/80 text-slate-800" x-data="myBookings()" x-init="load()">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <header class="mb-6 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Account</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">My Booking History</h1>
                    <p class="mt-2 max-w-2xl text-sm text-slate-500">A cleaner timeline of your requests, pricing, selected services, and confirmation progress.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="../index.html" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:border-primary/35 hover:text-primary">
                        <span>New booking</span>
                    </a>
                    <a href="logout.php" class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">
                        <span>Logout</span>
                    </a>
                </div>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Total</p>
                    <p class="mt-1 text-xl font-extrabold text-slate-900" x-text="filteredRows.length"></p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Pending</p>
                    <p class="mt-1 text-xl font-extrabold text-amber-700" x-text="countByStatus('pending')"></p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Confirmed</p>
                    <p class="mt-1 text-xl font-extrabold text-emerald-700" x-text="countByStatus('confirmed')"></p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Cancelled</p>
                    <p class="mt-1 text-xl font-extrabold text-slate-700" x-text="countByStatus('cancelled')"></p>
                </div>
            </div>
        </header>

        <section class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <input x-model="searchQuery" type="text" placeholder="Search hall, category, id..." class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                <select x-model="statusFilter" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                    <option value="all">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="payment_pending">Payment Pending</option>
                    <option value="completed">Completed</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
                <select x-model="timeFilter" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                    <option value="all">All dates</option>
                    <option value="upcoming">Upcoming</option>
                    <option value="past">Past</option>
                </select>
                <button type="button" @click="resetFilters()" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">Reset filters</button>
            </div>
        </section>

        <section class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h3 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Profile security</h3>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                <input type="password" x-model="pwd.current" placeholder="Current password" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                <input type="password" x-model="pwd.next" placeholder="New password (min 6)" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                <button type="button" @click="changePassword()" class="rounded-xl bg-primary px-3 py-2.5 text-sm font-bold text-white hover:bg-primary-dark">Change password</button>
            </div>
        </section>

        <section class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:block">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Booking #</th>
                        <th class="px-4 py-3">Hall</th>
                        <th class="px-4 py-3">Event</th>
                        <th class="px-4 py-3">Services</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="b in filteredRows" :key="b.id">
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs text-slate-600" x-text="'#' + b.id"></td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900" x-text="b.venue_name"></p>
                                <p class="text-xs text-slate-500" x-text="b.category_name"></p>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <p><span class="font-semibold text-slate-700">Start:</span> <span x-text="b.booking_date"></span></p>
                                <p><span class="font-semibold text-slate-700">End:</span> <span x-text="b.event_end_date || b.booking_date"></span></p>
                                <p><span class="font-semibold text-slate-700">Time:</span> <span x-text="formatTime(b.booking_time)"></span></p>
                                <p><span class="font-semibold text-slate-700">Guests:</span> <span x-text="b.guest_count"></span></p>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <p x-text="addonSummary(b)"></p>
                                <template x-if="b.addons && b.addons.length">
                                    <div class="mt-2 space-y-1">
                                        <template x-for="(a, idx) in b.addons" :key="idx">
                                            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-2 py-1.5">
                                                <span class="font-semibold text-slate-700" x-text="a.add_on_name"></span>
                                                <span class="font-bold text-primary" x-text="'RS ' + Number(a.price_applied).toLocaleString()"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800" x-text="'RS ' + Number(b.total_price).toLocaleString()"></p>
                                <p class="text-xs text-indigo-700" x-show="Number(b.discount_amount || 0) > 0">
                                    Discount:
                                    <span class="font-bold" x-text="'-RS ' + Number(b.discount_amount || 0).toLocaleString()"></span>
                                    <span class="text-slate-500" x-text="(b.discount_type === 'percent' ? '(' + Number(b.discount_value || 0) + '%)' : '(fixed)')"></span>
                                </p>
                                <p class="text-xs text-slate-500">Advance: <span class="font-semibold" x-text="'RS ' + Number(b.advance_payment || 0).toLocaleString()"></span></p>
                                <p class="text-xs text-emerald-700">Due: <span class="font-bold" x-text="'RS ' + Number(b.due_amount || 0).toLocaleString()"></span></p>
                                <p class="text-xs text-slate-500" x-text="formatDateOnly(b.created_at)"></p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold uppercase" :class="statusClass(b.status)" x-text="b.status || 'pending'"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </section>

        <section class="space-y-3 lg:hidden">
            <template x-for="b in filteredRows" :key="b.id">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <p class="font-mono text-xs text-slate-500" x-text="'#' + b.id"></p>
                            <h3 class="font-bold text-slate-900" x-text="b.venue_name"></h3>
                            <p class="text-xs text-slate-500" x-text="b.category_name"></p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-bold uppercase" :class="statusClass(b.status)" x-text="b.status || 'pending'"></span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs text-slate-600">
                        <p><span class="font-semibold text-slate-700">Start:</span> <span x-text="b.booking_date"></span></p>
                        <p><span class="font-semibold text-slate-700">End:</span> <span x-text="b.event_end_date || b.booking_date"></span></p>
                        <p><span class="font-semibold text-slate-700">Time:</span> <span x-text="formatTime(b.booking_time)"></span></p>
                        <p><span class="font-semibold text-slate-700">Guests:</span> <span x-text="b.guest_count"></span></p>
                    </div>
                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-2.5 text-xs text-slate-600">
                        <p><span class="font-semibold text-slate-700">Services:</span> <span x-text="addonSummary(b)"></span></p>
                        <template x-if="b.addons && b.addons.length">
                            <div class="mt-2 space-y-1">
                                <template x-for="(a, idx) in b.addons" :key="idx">
                                    <div class="flex items-center justify-between rounded-lg bg-white px-2 py-1.5">
                                        <span class="font-semibold text-slate-700" x-text="a.add_on_name"></span>
                                        <span class="font-bold text-primary" x-text="'RS ' + Number(a.price_applied).toLocaleString()"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                        <p class="text-xs text-slate-500" x-text="'Booked: ' + formatDateOnly(b.created_at)"></p>
                        <div class="text-right">
                            <p class="text-sm font-extrabold text-slate-900" x-text="'RS ' + Number(b.total_price).toLocaleString()"></p>
                            <p class="text-[11px] font-bold text-indigo-700" x-show="Number(b.discount_amount || 0) > 0" x-text="'Disc: -RS ' + Number(b.discount_amount || 0).toLocaleString()"></p>
                            <p class="text-[11px] font-semibold text-slate-500" x-text="'Adv: RS ' + Number(b.advance_payment || 0).toLocaleString()"></p>
                            <p class="text-[11px] font-extrabold text-emerald-700" x-text="'Due: RS ' + Number(b.due_amount || 0).toLocaleString()"></p>
                        </div>
                    </div>
                </article>
            </template>
        </section>

        <div x-show="filteredRows.length===0" class="rounded-2xl border border-slate-200 bg-white px-4 py-12 text-center text-sm text-slate-500 shadow-sm">
            No bookings found for the selected filters.
        </div>
    </div>
<script>
function myBookings(){
    return {
        rows: [],
        searchQuery: '',
        statusFilter: 'all',
        timeFilter: 'all',
        pwd: { current: '', next: '' },
        get filteredRows() {
            const q = this.searchQuery.trim().toLowerCase();
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            return this.rows.filter((b) => {
                const status = (b.status || 'pending').toLowerCase();
                if (this.statusFilter !== 'all' && status !== this.statusFilter) return false;
                const start = new Date(`${b.booking_date}T00:00:00`);
                if (this.timeFilter === 'upcoming' && start < today) return false;
                if (this.timeFilter === 'past' && start >= today) return false;
                if (!q) return true;
                return String(b.id).includes(q)
                    || String(b.venue_name || '').toLowerCase().includes(q)
                    || String(b.category_name || '').toLowerCase().includes(q);
            });
        },
        resetFilters() {
            this.searchQuery = '';
            this.statusFilter = 'all';
            this.timeFilter = 'all';
        },
        countByStatus(s) {
            return this.filteredRows.filter(b => (b.status || 'pending').toLowerCase() === s).length;
        },
        statusClass(status) {
            const s = (status || 'pending').toLowerCase();
            if (s === 'in_progress') return 'bg-indigo-100 text-indigo-700';
            if (s === 'payment_pending') return 'bg-yellow-100 text-yellow-700';
            if (s === 'completed') return 'bg-emerald-100 text-emerald-700';
            if (s === 'confirmed') return 'bg-emerald-100 text-emerald-700';
            if (s === 'cancelled') return 'bg-slate-200 text-slate-700';
            return 'bg-amber-100 text-amber-700';
        },
        formatTime(t){
            if (!t) return '—';
            const [hh, mm] = String(t).split(':');
            const h = Number(hh);
            if (!Number.isFinite(h)) return t;
            const suffix = h >= 12 ? 'PM' : 'AM';
            const hr = h % 12 || 12;
            return `${hr}:${mm || '00'} ${suffix}`;
        },
        formatDateOnly(d){
            if (!d) return '—';
            const dt = new Date(d);
            if (Number.isNaN(dt.getTime())) return String(d).slice(0, 10);
            return dt.toLocaleDateString();
        },
        formatDateRange(start, end){
            if (!start) return '—';
            if (!end || end === start) return start;
            return `${start} to ${end}`;
        },
        addonSummary(b){
            const list = Array.isArray(b.addons) ? b.addons : [];
            if (!list.length) return 'None';
            const names = list.map(x => x.add_on_name).filter(Boolean);
            return names.length ? names.join(', ') : `${list.length} selected`;
        },
        async load(){
            const r = await fetch('../api/user_bookings.php');
            this.rows = r.ok ? await r.json() : [];
        },
        async changePassword() {
            const r = await fetch('../api/user_change_password.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ current_password: this.pwd.current, new_password: this.pwd.next })
            });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) { alert(d.error || 'Could not change password.'); return; }
            this.pwd = { current: '', next: '' };
            alert('Password updated successfully.');
        }
    }
}
</script>
</body>
</html>
