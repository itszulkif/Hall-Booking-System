<div x-data="bookingsManager()" x-init="fetchBookings()">
    <header class="mb-6 flex flex-col gap-4 sm:mb-8 lg:gap-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <h2 class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">Bookings</h2>
                <p class="mt-1 text-sm text-slate-500">Search, filter by date, and open full reservation details.</p>
            </div>
            <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center lg:w-auto lg:min-w-0">
                <div class="relative min-w-0 flex-1 lg:max-w-sm">
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input type="text" x-model="searchQuery" placeholder="Name, email, hall…" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-4 text-sm font-medium text-slate-900 shadow-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15" autocomplete="off">
                </div>
                <select x-model="filterStatus" class="w-full shrink-0 cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-800 shadow-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15 sm:w-40">
                    <option value="all">All dates</option>
                    <option value="upcoming">Upcoming</option>
                    <option value="past">Past</option>
                </select>
                <select x-model="approvalFilter" class="w-full shrink-0 cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-800 shadow-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15 sm:w-44">
                    <option value="all">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="payment_pending">Payment Pending</option>
                    <option value="completed">Completed</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
        </div>
    </header>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-glow">
        <div class="-mx-px overflow-x-auto">
            <table class="w-full min-w-[960px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/95 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3.5 sm:px-6 sm:py-4">ID</th>
                        <th class="px-4 py-3.5 sm:px-6 sm:py-4">Client</th>
                        <th class="hidden px-6 py-4 xl:table-cell">Event</th>
                        <th class="px-4 py-3.5 sm:px-6 sm:py-4">When</th>
                        <th class="px-4 py-3.5 sm:px-6 sm:py-4">Status</th>
                        <th class="px-4 py-3.5 text-right sm:px-6 sm:py-4">Total</th>
                        <th class="px-4 py-3.5 text-center sm:px-6 sm:py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="b in filteredBookings()" :key="b.id">
                        <tr class="transition hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-4 py-4 align-top sm:px-6">
                                <span class="inline-flex items-center rounded-lg border border-primary/20 bg-primary-light px-2 py-1 text-xs font-extrabold text-primary" x-text="'#' + b.id.toString().padStart(4, '0')"></span>
                                <div class="mt-1 text-[10px] font-medium text-slate-400" x-text="formatDate(b.created_at, true)"></div>
                            </td>
                            <td class="px-4 py-4 align-top sm:px-6">
                                <p class="font-bold text-slate-900" x-text="b.contact_name"></p>
                                <p class="mt-0.5 text-xs text-slate-500"><i class="fa-regular fa-envelope mr-1 opacity-70"></i><span class="break-all" x-text="b.contact_email"></span></p>
                                <p class="mt-0.5 text-xs text-slate-500"><i class="fa-solid fa-phone mr-1 opacity-70"></i><span x-text="b.contact_phone"></span></p>
                                <div class="mt-3 border-t border-slate-100 pt-3 xl:hidden">
                                    <p class="text-xs font-bold text-slate-900" x-text="b.venue_name"></p>
                                    <p class="text-xs text-slate-500" x-text="b.category_name"></p>
                                    <p class="mt-1 text-xs text-slate-500"><i class="fa-solid fa-users mr-1"></i><span x-text="b.guest_count"></span> guests</p>
                                </div>
                            </td>
                            <td class="hidden align-top px-6 py-4 xl:table-cell">
                                <p class="font-bold text-slate-900" x-text="b.venue_name"></p>
                                <p class="text-xs text-slate-500" x-text="b.category_name"></p>
                                <p class="mt-1 text-xs text-slate-500"><i class="fa-solid fa-users mr-1"></i><span x-text="b.guest_count"></span> guests</p>
                            </td>
                            <td class="px-4 py-4 align-top sm:px-6">
                                <p class="font-semibold text-slate-800" x-text="formatDate(b.booking_date)"></p>
                                <p class="text-xs text-slate-500">
                                    Ends: <span class="font-semibold text-slate-700" x-text="formatDate(b.event_end_date || b.booking_date)"></span>
                                </p>
                                <p class="text-xs text-slate-500">
                                    Shift: <span class="font-semibold text-slate-700" x-text="formatShift(b.booking_shift, b.booking_time)"></span>
                                </p>
                                <template x-if="new Date(b.booking_date) >= new Date(new Date().setHours(0,0,0,0))">
                                    <span class="mt-2 inline-flex rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-emerald-700">Upcoming</span>
                                </template>
                                <template x-if="new Date(b.booking_date) < new Date(new Date().setHours(0,0,0,0))">
                                    <span class="mt-2 inline-flex rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-600">Past</span>
                                </template>
                            </td>
                            <td class="px-4 py-4 align-top sm:px-6">
                                <span class="inline-flex rounded-md border px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide"
                                    :class="statusBadgeClass(b.status)"
                                    x-text="statusLabel(b.status)"></span>
                            </td>
                            <td class="px-4 py-4 text-right align-top sm:px-6">
                                <p class="font-extrabold text-primary">RS <span x-text="Number(b.total_price).toLocaleString()"></span></p>
                                <p class="text-[11px] font-bold text-indigo-700" x-show="Number(b.discount_amount || 0) > 0">
                                    Disc: -RS <span x-text="Number(b.discount_amount || 0).toLocaleString()"></span>
                                </p>
                                <p class="text-[11px] font-semibold text-slate-500">Adv: RS <span x-text="Number(b.advance_payment || 0).toLocaleString()"></span></p>
                                <p class="text-[11px] font-bold text-emerald-700">Due: RS <span x-text="Number(b.due_amount || 0).toLocaleString()"></span></p>
                                <p class="mt-1 text-[10px] font-semibold uppercase tracking-wide text-slate-400" x-text="serviceSummary(b)"></p>
                            </td>
                            <td class="px-4 py-4 text-center align-top sm:px-6">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" @click="viewDetails(b)" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-primary shadow-sm transition hover:border-primary/40 hover:bg-primary-light">
                                        View
                                    </button>
                                    <button type="button" @click="printBooking(b)" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
                                        <i class="fa-solid fa-print mr-1 text-[10px]"></i> Print
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredBookings().length === 0">
                        <td colspan="7" class="px-6 py-14 text-center text-slate-400">
                            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-300"><i class="fa-regular fa-folder-open"></i></div>
                            <p class="text-sm font-semibold text-slate-600">No bookings match</p>
                            <p class="mt-1 text-xs text-slate-400">Try another search or date filter.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display: none;">
        <div class="absolute inset-0 bg-slate-900/55 backdrop-blur-sm" @click="isModalOpen = false" x-transition.opacity></div>
        <div class="relative z-10 flex max-h-[min(94dvh,720px)] w-full flex-col overflow-hidden rounded-t-2xl border border-slate-200/80 bg-white shadow-glow-lg sm:max-w-lg sm:rounded-2xl" x-transition>
            <div class="relative shrink-0 overflow-hidden bg-gradient-to-br from-primary to-blue-800 px-6 pb-8 pt-8 text-center text-white">
                <div class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-white/10 blur-2xl"></div>
                <button type="button" @click="isModalOpen = false" class="absolute right-4 top-4 flex h-9 w-9 items-center justify-center rounded-lg bg-white/15 text-white transition hover:bg-white/25" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <div class="relative mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-white/20 text-2xl ring-2 ring-white/25">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <h3 class="relative text-xl font-extrabold">Booking details</h3>
                <p class="relative mt-1 text-sm text-white/85" x-text="'Ref #' + (activeBooking?.id || '').toString().padStart(4, '0')"></p>
            </div>
            <div class="flex-1 overflow-y-auto p-6" x-show="activeBooking">
                <h4 class="mb-3 border-b border-slate-100 pb-2 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Client</h4>
                <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Name</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="activeBooking?.contact_name"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Phone</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="activeBooking?.contact_phone"></div>
                    </div>
                    <div class="sm:col-span-2">
                        <div class="text-xs font-semibold text-slate-400">Email</div>
                        <div class="mt-0.5 break-all font-bold text-slate-900" x-text="activeBooking?.contact_email"></div>
                    </div>
                </div>
                <h4 class="mb-3 border-b border-slate-100 pb-2 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Event</h4>
                <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Type</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="activeBooking?.category_name"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Hall</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="activeBooking?.venue_name"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Event dates</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="formatDateRange(activeBooking)"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Event end date</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="formatDate(activeBooking?.event_end_date || activeBooking?.booking_date)"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Shift</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="formatShift(activeBooking?.booking_shift, activeBooking?.booking_time)"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Start time</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="formatTimeSafe(activeBooking?.booking_time, activeBooking?.booking_shift)"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Guests</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="activeBooking?.guest_count"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Approval</div>
                        <div class="mt-1">
                            <span class="inline-flex rounded-md border px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wide"
                                :class="statusBadgeClass(activeBooking?.status)"
                                x-text="statusLabel(activeBooking?.status)"></span>
                        </div>
                    </div>
                </div>
                <h4 class="mb-3 border-b border-slate-100 pb-2 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Selected services</h4>
                <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                    <template x-if="!activeBooking?.services || activeBooking.services.length === 0">
                        <p class="text-xs font-semibold text-slate-500">No add-on services selected.</p>
                    </template>
                    <template x-if="activeBooking?.services && activeBooking.services.length > 0">
                        <div class="space-y-2">
                            <template x-for="(s, idx) in activeBooking.services" :key="idx">
                                <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                                    <span class="font-semibold text-slate-700" x-text="s.add_on_name"></span>
                                    <span class="font-bold text-primary" x-text="'RS ' + Number(s.price_applied).toLocaleString()"></span>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
                <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <div>
                        <span class="text-sm font-bold text-slate-600">Total</span>
                        <span class="mt-1 block text-xl font-extrabold text-primary">RS <span x-text="Number(activeBooking?.total_price || 0).toLocaleString()"></span></span>
                    </div>
                    <div class="text-right text-xs">
                        <p class="font-semibold text-indigo-700" x-show="Number(activeBooking?.discount_amount || 0) > 0">
                            Discount: -RS <span x-text="Number(activeBooking?.discount_amount || 0).toLocaleString()"></span>
                            <span class="text-slate-500" x-text="activeBooking?.discount_type === 'percent' ? '(' + Number(activeBooking?.discount_value || 0) + '%)' : '(fixed)'"></span>
                        </p>
                        <p class="font-semibold text-slate-500">Advance: RS <span x-text="Number(activeBooking?.advance_payment || 0).toLocaleString()"></span></p>
                        <p class="font-extrabold text-emerald-700">Due: RS <span x-text="Number(activeBooking?.due_amount || 0).toLocaleString()"></span></p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                        <label class="mb-1 block text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Update status</label>
                        <select x-model="statusDraft" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-800">
                            <option value="pending">Pending</option>
                            <option value="in_progress">In Progress</option>
                            <option value="payment_pending">Payment Pending</option>
                            <option value="completed">Completed</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <button type="button" @click="updateStatus(activeBooking?.id)" class="mt-2 w-full rounded-lg bg-primary px-3 py-2 text-xs font-extrabold text-white hover:bg-primary-dark">Save status</button>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                        <label class="mb-1 block text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Advance payment</label>
                        <input type="number" min="0" step="0.01" x-model.number="advanceDraft" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-800">
                        <button type="button" @click="updateAdvance(activeBooking?.id)" class="mt-2 w-full rounded-lg bg-emerald-600 px-3 py-2 text-xs font-extrabold text-white hover:bg-emerald-700">Apply advance</button>
                    </div>
                </div>
                <div class="mt-3 rounded-xl border border-slate-200 bg-white p-3">
                    <label class="mb-1 block text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Edit booking price (discount)</label>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <select x-model="discountTypeDraft" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-800">
                            <option value="percent">Percentage (%)</option>
                            <option value="fixed">Fixed amount (RS)</option>
                        </select>
                        <input type="number" min="0" step="0.01" x-model.number="discountValueDraft" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-800" placeholder="Discount value">
                        <button type="button" @click="updatePricing(activeBooking?.id)" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-extrabold text-white hover:bg-indigo-700">Apply discount</button>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-500">Apply discount as percentage or fixed amount.</p>
                </div>
            </div>
            <div class="shrink-0 space-y-2 border-t border-slate-100 bg-slate-50 p-4">
                <button type="button"
                    x-show="isPending(activeBooking?.status)"
                    @click="confirmBooking(activeBooking?.id)"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 py-3.5 text-sm font-extrabold text-white shadow-md shadow-emerald-600/25 transition hover:bg-emerald-700">
                    <i class="fa-solid fa-circle-check text-sm"></i> Confirm booking
                </button>
                <p x-show="isPending(activeBooking?.status)" class="px-1 text-center text-[11px] font-medium leading-relaxed text-slate-500">Confirming blocks this hall for these dates for everyone else.</p>
                <div class="grid grid-cols-2 gap-2 sm:gap-3">
                    <button type="button" @click="deleteBooking(activeBooking?.id)" class="rounded-xl border border-red-200 bg-white py-3 text-sm font-bold text-red-600 transition hover:bg-red-50">
                        <i class="fa-solid fa-trash mr-1 text-xs"></i> Delete
                    </button>
                    <button type="button" @click="isModalOpen = false" class="rounded-xl border border-slate-200 bg-white py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-100">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function bookingsManager() {
    return {
        bookings: [],
        searchQuery: '',
        filterStatus: 'all',
        approvalFilter: 'all',
        isModalOpen: false,
        activeBooking: null,
        statusDraft: 'pending',
        advanceDraft: 0,
        discountTypeDraft: 'percent',
        discountValueDraft: 0,
        async fetchBookings() {
            const res = await fetch('../api/admin/api_bookings.php');
            this.bookings = await res.json();
        },
        filteredBookings() {
            let result = this.bookings;
            if (this.searchQuery) {
                const q = this.searchQuery.toLowerCase();
                result = result.filter(b =>
                    (b.contact_name || '').toLowerCase().includes(q) ||
                    (b.contact_email || '').toLowerCase().includes(q) ||
                    (b.venue_name || '').toLowerCase().includes(q)
                );
            }
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            if (this.filterStatus === 'upcoming') {
                result = result.filter(b => new Date(b.booking_date) >= today);
            } else if (this.filterStatus === 'past') {
                result = result.filter(b => new Date(b.booking_date) < today);
            }
            if (this.approvalFilter === 'pending') {
                result = result.filter(b => (b.status || 'pending').toLowerCase() === 'pending');
            } else if (this.approvalFilter === 'in_progress') {
                result = result.filter(b => (b.status || '').toLowerCase() === 'in_progress');
            } else if (this.approvalFilter === 'payment_pending') {
                result = result.filter(b => (b.status || '').toLowerCase() === 'payment_pending');
            } else if (this.approvalFilter === 'completed') {
                result = result.filter(b => (b.status || '').toLowerCase() === 'completed');
            } else if (this.approvalFilter === 'confirmed') {
                result = result.filter(b => (b.status || '').toLowerCase() === 'confirmed');
            } else if (this.approvalFilter === 'cancelled') {
                result = result.filter(b => (b.status || '').toLowerCase() === 'cancelled');
            }
            return result;
        },
        isPending(status) {
            return (status || 'pending').toLowerCase() === 'pending';
        },
        statusLabel(status) {
            const s = (status || 'pending').toLowerCase();
            if (s === 'in_progress') return 'In Progress';
            if (s === 'payment_pending') return 'Payment Pending';
            if (s === 'completed') return 'Completed';
            if (s === 'confirmed') return 'Confirmed';
            if (s === 'cancelled') return 'Cancelled';
            return 'Pending';
        },
        statusBadgeClass(status) {
            const s = (status || 'pending').toLowerCase();
            if (s === 'in_progress') return 'border-indigo-200 bg-indigo-50 text-indigo-800';
            if (s === 'payment_pending') return 'border-yellow-200 bg-yellow-50 text-yellow-800';
            if (s === 'completed') return 'border-emerald-200 bg-emerald-50 text-emerald-800';
            if (s === 'confirmed') return 'border-emerald-200 bg-emerald-50 text-emerald-800';
            if (s === 'cancelled') return 'border-slate-200 bg-slate-100 text-slate-600';
            return 'border-amber-200 bg-amber-50 text-amber-900';
        },
        serviceSummary(b) {
            const count = Number(b?.services_count || 0);
            if (count <= 0) return 'No add-ons';
            const first = b?.services?.[0]?.add_on_name || '';
            if (count === 1 && first) return first;
            return first ? `${first} +${count - 1} more` : `${count} add-ons`;
        },
        formatDateRange(b) {
            if (!b?.booking_date) return '';
            const start = this.formatDate(b.booking_date);
            const end = b.event_end_date && b.event_end_date !== b.booking_date ? this.formatDate(b.event_end_date) : null;
            return end ? `${start} → ${end}` : start;
        },
        thermalStatus(status) {
            const s = (status || 'pending').toLowerCase();
            if (s === 'in_progress') return 'In Progress';
            if (s === 'payment_pending') return 'Payment Pending';
            if (s === 'completed') return 'Completed';
            if (s === 'confirmed') return 'Confirmed';
            if (s === 'cancelled') return 'Cancelled';
            return 'Pending';
        },
        printBooking(booking) {
            if (!booking) return;
            const services = Array.isArray(booking.services) ? booking.services : [];
            const serviceRows = services.length
                ? services.map(s => `
                    <div class="row">
                        <span>${(s.add_on_name || 'Service').toString()}</span>
                        <span>RS ${Number(s.price_applied || 0).toFixed(2)}</span>
                    </div>
                `).join('')
                : `<div class="muted">No add-on services selected.</div>`;

            const safe = (v) => (v ?? '').toString();
            const printHtml = `<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Booking Receipt #${safe(booking.id)}</title>
    <style>
        @page { size: 80mm auto; margin: 4mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Courier New", monospace; font-size: 11px; color: #000; }
        .receipt { width: 72mm; margin: 0 auto; }
        .center { text-align: center; }
        .title { font-weight: 700; font-size: 13px; margin-bottom: 2px; }
        .muted { color: #222; font-size: 10px; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; gap: 8px; margin: 2px 0; }
        .row span:last-child { text-align: right; white-space: nowrap; }
        .section { margin: 6px 0; }
        .bold { font-weight: 700; }
        @media screen { body { background: #f3f4f6; padding: 10px 0; } .receipt { background: #fff; padding: 8px; box-shadow: 0 2px 10px rgba(0,0,0,.12); } }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="center">
            <div class="title">Hall Booking Receipt</div>
            <div class="muted">Ref #${safe(booking.id).padStart(4, '0')}</div>
            <div class="muted">${new Date().toLocaleString()}</div>
        </div>
        <div class="line"></div>
        <div class="section">
            <div class="row"><span>Client</span><span>${safe(booking.contact_name)}</span></div>
            <div class="row"><span>Phone</span><span>${safe(booking.contact_phone)}</span></div>
            <div class="row"><span>Status</span><span>${this.thermalStatus(booking.status)}</span></div>
        </div>
        <div class="line"></div>
        <div class="section">
            <div class="row"><span>Hall</span><span>${safe(booking.venue_name)}</span></div>
            <div class="row"><span>Category</span><span>${safe(booking.category_name)}</span></div>
            <div class="row"><span>Date</span><span>${safe(booking.booking_date)}</span></div>
            <div class="row"><span>End</span><span>${safe(booking.event_end_date || booking.booking_date)}</span></div>
            <div class="row"><span>Time</span><span>${safe(booking.booking_time)}</span></div>
            <div class="row"><span>Guests</span><span>${safe(booking.guest_count)}</span></div>
        </div>
        <div class="line"></div>
        <div class="section">
            <div class="bold">Services</div>
            ${serviceRows}
        </div>
        <div class="line"></div>
        <div class="section">
            <div class="row"><span>Total</span><span>RS ${Number(booking.total_price || 0).toFixed(2)}</span></div>
            <div class="row"><span>Discount</span><span>${Number(booking.discount_amount || 0) > 0 ? ('-RS ' + Number(booking.discount_amount || 0).toFixed(2)) : 'RS 0.00'}</span></div>
            <div class="row"><span>Advance</span><span>RS ${Number(booking.advance_payment || 0).toFixed(2)}</span></div>
            <div class="row bold"><span>Due</span><span>RS ${Number(booking.due_amount || 0).toFixed(2)}</span></div>
        </div>
        <div class="line"></div>
        <div class="center muted">Thank you</div>
    </div>
</body>
</html>`;

            const win = window.open('', '_blank', 'width=420,height=700');
            if (!win) {
                alert('Please allow pop-ups to print receipt.');
                return;
            }
            win.document.open();
            win.document.write(printHtml);
            win.document.close();
            win.onload = function () {
                win.focus();
                win.print();
                setTimeout(function () { win.close(); }, 250);
            };
        },
        async confirmBooking(id) {
            if (!id) return;
            const res = await fetch('../api/admin/api_bookings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'confirm', id })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                alert(data.error || 'Could not confirm this booking.');
                return;
            }
            this.isModalOpen = false;
            await this.fetchBookings();
        },
        viewDetails(booking) {
            this.activeBooking = booking;
            this.statusDraft = (booking?.status || 'pending').toLowerCase();
            this.advanceDraft = Number(booking?.advance_payment || 0);
            this.discountTypeDraft = (booking?.discount_type === 'fixed' ? 'fixed' : 'percent');
            this.discountValueDraft = Number(booking?.discount_value || 0);
            this.isModalOpen = true;
        },
        async updateStatus(id) {
            if (!id) return;
            const res = await fetch('../api/admin/api_bookings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_status', id, status: this.statusDraft })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) { alert(data.error || 'Could not update status.'); return; }
            await this.fetchBookings();
            this.activeBooking = this.bookings.find(b => Number(b.id) === Number(id)) || this.activeBooking;
        },
        async updateAdvance(id) {
            if (!id) return;
            const res = await fetch('../api/admin/api_bookings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_advance', id, advance_payment: Number(this.advanceDraft || 0) })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) { alert(data.error || 'Could not update advance.'); return; }
            await this.fetchBookings();
            this.activeBooking = this.bookings.find(b => Number(b.id) === Number(id)) || this.activeBooking;
            this.advanceDraft = Number(this.activeBooking?.advance_payment || 0);
        },
        async updatePricing(id) {
            if (!id) return;
            const res = await fetch('../api/admin/api_bookings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'update_pricing',
                    id,
                    discount_type: this.discountTypeDraft,
                    discount_value: Number(this.discountValueDraft || 0)
                })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) { alert(data.error || 'Could not update booking price.'); return; }
            await this.fetchBookings();
            this.activeBooking = this.bookings.find(b => Number(b.id) === Number(id)) || this.activeBooking;
            this.advanceDraft = Number(this.activeBooking?.advance_payment || 0);
            this.discountTypeDraft = (this.activeBooking?.discount_type === 'fixed' ? 'fixed' : 'percent');
            this.discountValueDraft = Number(this.activeBooking?.discount_value || 0);
        },
        async deleteBooking(id) {
            if (!id) return;
            if (!confirm('Permanently delete this booking record?')) return;
            await fetch('../api/admin/api_bookings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id })
            });
            this.isModalOpen = false;
            this.fetchBookings();
        },
        formatDate(dstr, short = false) {
            if (!dstr) return '';
            const d = new Date(dstr + (dstr.includes(' ') ? '' : 'T00:00:00'));
            if (short) return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
        },
        formatTime(tstr) {
            if (!tstr) return '';
            const [h, m] = tstr.split(':');
            let hour = parseInt(h, 10);
            const ampm = hour >= 12 ? 'PM' : 'AM';
            hour = hour % 12 || 12;
            return `${hour}:${m} ${ampm}`;
        },
        formatTimeSafe(tstr, shift) {
            const time = this.formatTime(tstr);
            if (time) return time;
            const s = this.formatShift(shift, tstr);
            return s && s !== '—' ? s : 'Not specified';
        },
        formatShift(shift, bookingTime) {
            const s = String(shift || '').toLowerCase().trim();
            if (s === 'morning') return 'Morning';
            if (s === 'evening') return 'Evening';
            const hour = parseInt(String(bookingTime || '').split(':')[0] || '', 10);
            if (!Number.isFinite(hour)) return '—';
            return hour < 12 ? 'Morning' : 'Evening';
        }
    }
}
</script>
