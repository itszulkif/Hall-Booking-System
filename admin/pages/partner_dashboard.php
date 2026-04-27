<?php
require_once '../api/db.php';
$db = (new Database())->getConnection();

function booking_shift_column_exists(PDO $db): bool
{
    static $hasColumn = null;
    if ($hasColumn !== null) {
        return $hasColumn;
    }
    try {
        $hasColumn = (bool) $db->query("SHOW COLUMNS FROM bookings WHERE Field = 'booking_shift'")->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $hasColumn = false;
    }
    return $hasColumn;
}

$partnerHallId = isset($_SESSION['partner_venue_id']) ? (int) $_SESSION['partner_venue_id'] : 0;
if ($partnerHallId < 1) {
    echo '<div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-800">No hall is assigned to this partner account yet.</div>';
    return;
}

$totalBookingsStmt = $db->prepare("SELECT COUNT(*) FROM bookings WHERE venue_id = ?");
$totalBookingsStmt->execute([$partnerHallId]);
$totalBookings = (int) $totalBookingsStmt->fetchColumn();

$pendingPaymentsStmt = $db->prepare("
    SELECT COALESCE(SUM(GREATEST(0, total_price - COALESCE(advance_payment, 0))), 0)
    FROM bookings
    WHERE venue_id = ?
");
$pendingPaymentsStmt->execute([$partnerHallId]);
$pendingPayments = (float) $pendingPaymentsStmt->fetchColumn();

$revenueStmt = $db->prepare("
    SELECT COALESCE(SUM(CASE
        WHEN status IN ('confirmed', 'completed') THEN total_price
        ELSE LEAST(COALESCE(advance_payment, 0), total_price)
    END), 0)
    FROM bookings
    WHERE venue_id = ?
");
$revenueStmt->execute([$partnerHallId]);
$totalRevenue = (float) $revenueStmt->fetchColumn();

$hallStmt = $db->prepare("SELECT name FROM venues WHERE id = ? LIMIT 1");
$hallStmt->execute([$partnerHallId]);
$hallRow = $hallStmt->fetch(PDO::FETCH_ASSOC) ?: [];
$hallName = (string) ($hallRow['name'] ?? 'My Hall');

$year = (int) date('Y');
$month = (int) date('n');
$startMonthDate = DateTime::createFromFormat('Y-n-j', $year . '-' . $month . '-1');
$endMonthDate = $startMonthDate ? clone $startMonthDate : new DateTime(date('Y-m-01'));
$endMonthDate->modify('+11 months');
$from = $startMonthDate ? $startMonthDate->format('Y-m-01') : date('Y-m-01');
$to = $endMonthDate->format('Y-m-t');
$selectShift = booking_shift_column_exists($db)
    ? "booking_shift"
    : "NULL AS booking_shift";
$calendarStmt = $db->prepare("
    SELECT
        id,
        booking_date,
        booking_time,
        {$selectShift},
        status,
        contact_name,
        guest_count,
        total_price
    FROM bookings
    WHERE venue_id = ?
      AND booking_date BETWEEN ? AND ?
    ORDER BY booking_date ASC, booking_time ASC, id ASC
");
$calendarStmt->execute([$partnerHallId, $from, $to]);
$calendarRows = $calendarStmt->fetchAll(PDO::FETCH_ASSOC);

$normalizedRows = [];
foreach ($calendarRows as $r) {
    $shiftRaw = strtolower(trim((string) ($r['booking_shift'] ?? '')));
    if ($shiftRaw !== 'morning' && $shiftRaw !== 'evening') {
        $hour = (int) explode(':', (string) ($r['booking_time'] ?? '00:00:00'))[0];
        $shiftRaw = $hour < 12 ? 'morning' : 'evening';
    }
    $r['booking_shift'] = $shiftRaw;
    $normalizedRows[] = $r;
}
?>

<div x-data="partnerCalendarDashboard()" x-init="init()" class="space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-md sm:p-6">
        <h2 class="text-xl font-extrabold text-slate-900 sm:text-2xl">Partner Dashboard</h2>
        <p class="mt-1 text-sm text-slate-500">Calendar operations for <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($hallName); ?></span>.</p>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total bookings</p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl"><?php echo $totalBookings; ?></p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pending payments</p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">RS <?php echo number_format($pendingPayments, 2); ?></p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total revenue</p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">RS <?php echo number_format($totalRevenue, 2); ?></p>
        </article>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-md sm:p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wide text-slate-500">Monthly booking board (next 12 months)</h3>
                <p class="mt-1 text-xs text-slate-500">Past months are hidden. Click a month card to expand its day-by-day calendar.</p>
            </div>
            <div class="inline-flex flex-wrap items-center gap-2 text-xs text-slate-600">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-amber-400"></span> Morning booked
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-indigo-500"></span> Evening booked
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Both booked
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Confirmed
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-amber-500 ml-1"></span> Pending
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-indigo-500 ml-1"></span> In progress
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-rose-500 ml-1"></span> Cancelled
                </span>
            </div>
        </div>
        <div id="partner-month-cards" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"></div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-md sm:p-5">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h3 class="text-sm font-bold uppercase tracking-wide text-slate-500">Bookings on <span class="text-slate-700" x-text="selectedDateLabel"></span></h3>
            <div class="text-xs text-slate-500">
                Morning slot: <span class="font-bold" x-text="daySlotState().morning"></span> ·
                Evening slot: <span class="font-bold" x-text="daySlotState().evening"></span>
            </div>
        </div>
        <div class="space-y-3" x-show="selectedBookings().length > 0">
            <template x-for="b in selectedBookings()" :key="b.id">
                <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-900">#<span x-text="b.id"></span> · <span x-text="b.contact_name || 'Guest'"></span></p>
                            <p class="text-xs text-slate-500">Guests: <span x-text="b.guest_count"></span> · Total: RS <span x-text="Number(b.total_price || 0).toLocaleString()"></span></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold uppercase"
                                  :class="b.booking_shift === 'morning' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800'"
                                  x-text="b.booking_shift"></span>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold uppercase"
                                  :class="statusClass(b.status)"
                                  x-text="(b.status || 'pending')"></span>
                        </div>
                    </div>
                </article>
            </template>
        </div>
        <div x-show="selectedBookings().length === 0" class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-10 text-center text-sm text-slate-500">
            No bookings for this date.
        </div>
    </section>
</div>

<script>
function partnerCalendarDashboard() {
    return {
        year: <?php echo (int) $year; ?>,
        startMonthDate: new Date('<?php echo $from; ?>T00:00:00'),
        bookings: <?php echo json_encode($normalizedRows, JSON_UNESCAPED_SLASHES); ?>,
        dayMap: {},
        monthMap: {},
        visibleMonths: [],
        selectedDate: '',
        selectedDateLabel: '',
        expandedMonth: '',
        init() {
            this.buildVisibleMonths();
            this.buildDayMap();
            this.buildMonthMap();
            this.selectedDate = this.defaultSelectedDate();
            this.selectedDateLabel = this.formatDateLabel(this.selectedDate);
            this.expandedMonth = this.visibleMonths.length ? this.visibleMonths[0].key : '';
            this.renderMonthCards();
        },
        buildVisibleMonths() {
            const months = [];
            const base = new Date(this.startMonthDate);
            for (let i = 0; i < 12; i++) {
                const d = new Date(base.getFullYear(), base.getMonth() + i, 1);
                const y = d.getFullYear();
                const m = d.getMonth();
                months.push({
                    year: y,
                    month: m,
                    key: `${y}-${String(m + 1).padStart(2, '0')}`,
                    label: `${d.toLocaleString('en-US', { month: 'long' })} ${y}`
                });
            }
            this.visibleMonths = months;
        },
        defaultSelectedDate() {
            const today = new Date();
            const isoToday = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
            if (this.dayMap[isoToday]) return isoToday;
            const firstBooked = Object.keys(this.dayMap).sort()[0];
            if (firstBooked) return firstBooked;
            return this.visibleMonths.length ? `${this.visibleMonths[0].key}-01` : `${this.year}-01-01`;
        },
        buildDayMap() {
            const map = {};
            for (const b of this.bookings) {
                const d = String(b.booking_date || '').trim();
                if (!d) continue;
                if (!map[d]) map[d] = [];
                map[d].push(b);
            }
            this.dayMap = map;
        },
        buildMonthMap() {
            const map = {};
            for (const vm of this.visibleMonths) map[vm.key] = [];
            for (const b of this.bookings) {
                const date = String(b.booking_date || '');
                if (!date) continue;
                const key = date.slice(0, 7);
                if (map[key]) {
                    map[key].push(b);
                }
            }
            this.monthMap = map;
        },
        slotStateForDate(dateIso) {
            const list = this.dayMap[dateIso] || [];
            let morning = false;
            let evening = false;
            for (const b of list) {
                const s = String(b.booking_shift || '').toLowerCase();
                if (s === 'morning') morning = true;
                if (s === 'evening') evening = true;
            }
            return { morning, evening };
        },
        daySlotState() {
            const s = this.slotStateForDate(this.selectedDate);
            return {
                morning: s.morning ? 'Booked' : 'Available',
                evening: s.evening ? 'Booked' : 'Available'
            };
        },
        selectedBookings() {
            return (this.dayMap[this.selectedDate] || []).slice().sort((a, b) => {
                const t1 = String(a.booking_time || '');
                const t2 = String(b.booking_time || '');
                return t1.localeCompare(t2);
            });
        },
        formatDateLabel(iso) {
            if (!iso) return '—';
            const d = new Date(`${iso}T00:00:00`);
            return d.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
        },
        statusClass(status) {
            const s = String(status || 'pending').toLowerCase();
            if (s === 'confirmed' || s === 'completed') return 'bg-emerald-100 text-emerald-800';
            if (s === 'in_progress') return 'bg-indigo-100 text-indigo-800';
            if (s === 'payment_pending') return 'bg-yellow-100 text-yellow-800';
            if (s === 'cancelled') return 'bg-slate-200 text-slate-700';
            return 'bg-amber-100 text-amber-800';
        },
        monthStatusDots(monthKey) {
            const list = this.monthMap[monthKey] || [];
            const has = {
                confirmed: false,
                pending: false,
                in_progress: false,
                cancelled: false
            };
            for (const b of list) {
                const s = String(b.status || 'pending').toLowerCase();
                if (s === 'confirmed' || s === 'completed') has.confirmed = true;
                else if (s === 'in_progress' || s === 'payment_pending') has.in_progress = true;
                else if (s === 'cancelled') has.cancelled = true;
                else has.pending = true;
            }
            const dots = [];
            if (has.confirmed) dots.push('bg-emerald-500');
            if (has.pending) dots.push('bg-amber-500');
            if (has.in_progress) dots.push('bg-indigo-500');
            if (has.cancelled) dots.push('bg-rose-500');
            return dots.length ? dots : ['bg-slate-300'];
        },
        selectDate(iso) {
            this.selectedDate = iso;
            this.selectedDateLabel = this.formatDateLabel(iso);
            this.renderMonthCards();
        },
        toggleMonth(monthKey) {
            this.expandedMonth = this.expandedMonth === monthKey ? '' : monthKey;
            this.renderMonthCards();
        },
        renderMonthCards() {
            const container = document.getElementById('partner-month-cards');
            if (!container) return;
            container.innerHTML = '';
            const weekdayLabels = ['S','M','T','W','T','F','S'];

            for (const vm of this.visibleMonths) {
                const monthCard = document.createElement('section');
                monthCard.className = 'rounded-xl border border-slate-200 bg-white p-3 shadow-sm';

                const headWrap = document.createElement('button');
                headWrap.type = 'button';
                headWrap.className = 'mb-2 flex w-full items-center justify-between rounded-lg px-1 py-1 text-left hover:bg-slate-50';
                headWrap.addEventListener('click', () => this.toggleMonth(vm.key));

                const titleBlock = document.createElement('div');
                const title = document.createElement('h4');
                title.className = 'text-xs font-extrabold uppercase tracking-wide text-slate-500';
                title.textContent = vm.label;
                const sub = document.createElement('p');
                sub.className = 'text-[11px] text-slate-400';
                sub.textContent = `${(this.monthMap[vm.key] || []).length} bookings`;
                titleBlock.appendChild(title);
                titleBlock.appendChild(sub);

                const dotWrap = document.createElement('div');
                dotWrap.className = 'flex items-center gap-1.5';
                const dots = this.monthStatusDots(vm.key);
                for (const cls of dots) {
                    const d = document.createElement('span');
                    d.className = `inline-block h-2.5 w-2.5 rounded-full ${cls}`;
                    dotWrap.appendChild(d);
                }

                headWrap.appendChild(titleBlock);
                headWrap.appendChild(dotWrap);
                monthCard.appendChild(headWrap);

                if (this.expandedMonth !== vm.key) {
                    container.appendChild(monthCard);
                    continue;
                }

                const head = document.createElement('div');
                head.className = 'grid grid-cols-7 gap-1 mb-1';
                weekdayLabels.forEach((w) => {
                    const c = document.createElement('div');
                    c.className = 'text-[10px] font-bold text-center text-slate-400';
                    c.textContent = w;
                    head.appendChild(c);
                });
                monthCard.appendChild(head);

                const grid = document.createElement('div');
                grid.className = 'grid grid-cols-7 gap-1';
                const firstDay = new Date(vm.year, vm.month, 1).getDay();
                const daysInMonth = new Date(vm.year, vm.month + 1, 0).getDate();

                for (let i = 0; i < firstDay; i++) {
                    const empty = document.createElement('div');
                    empty.className = 'h-7';
                    grid.appendChild(empty);
                }

                for (let day = 1; day <= daysInMonth; day++) {
                    const iso = `${vm.year}-${String(vm.month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                    const slot = this.slotStateForDate(iso);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'relative h-8 rounded-md border text-[11px] font-semibold transition';
                    if (iso === this.selectedDate) {
                        btn.classList.add('ring-2', 'ring-primary/30');
                    }
                    if (slot.morning && slot.evening) {
                        btn.classList.add('border-emerald-200', 'bg-emerald-100', 'text-emerald-800');
                    } else if (slot.morning) {
                        btn.classList.add('border-amber-200', 'bg-amber-100', 'text-amber-800');
                    } else if (slot.evening) {
                        btn.classList.add('border-indigo-200', 'bg-indigo-100', 'text-indigo-800');
                    } else {
                        btn.classList.add('border-slate-200', 'bg-slate-50', 'text-slate-600', 'hover:bg-slate-100');
                    }
                    btn.textContent = String(day);
                    btn.addEventListener('click', () => this.selectDate(iso));
                    grid.appendChild(btn);
                }

                monthCard.appendChild(grid);
                container.appendChild(monthCard);
            }
        }
    };
}
</script>
