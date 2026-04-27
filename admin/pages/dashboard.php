<?php
require_once '../api/db.php';
$db = (new Database())->getConnection();
$admin_role = $_SESSION['admin_role'] ?? 'super_admin';
$partner_hall_id = isset($_SESSION['partner_venue_id']) ? (int) $_SESSION['partner_venue_id'] : 0;
$is_partner = $admin_role === 'venue_partner' && $partner_hall_id > 0;

$hasAdvance = (bool) $db->query("SHOW COLUMNS FROM bookings WHERE Field = 'advance_payment'")->fetch(PDO::FETCH_ASSOC);
if (!$hasAdvance) {
    $db->exec("ALTER TABLE bookings ADD COLUMN advance_payment DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total_price");
}

$bookingScope = $is_partner ? " WHERE b.venue_id = {$partner_hall_id}" : "";
$hallScope = $is_partner ? " WHERE id = {$partner_hall_id}" : "";
$userScope = $is_partner ? " WHERE role = 'venue_partner' AND venue_id = {$partner_hall_id}" : "";

$totalBookings = (int) $db->query("SELECT COUNT(*) FROM bookings b{$bookingScope}")->fetchColumn();
$pendingRequests = (int) $db->query("SELECT COUNT(*) FROM bookings b" . ($bookingScope ? "{$bookingScope} AND b.status IN ('pending','in_progress','payment_pending')" : " WHERE b.status IN ('pending','in_progress','payment_pending')"))->fetchColumn();
$activeHalls = (int) $db->query("SELECT COUNT(*) FROM venues{$hallScope}")->fetchColumn();
$totalUsers = $is_partner
    ? (int) $db->query("SELECT COUNT(DISTINCT user_id) FROM bookings WHERE venue_id = {$partner_hall_id} AND user_id IS NOT NULL")->fetchColumn()
    : (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalPartners = $is_partner
    ? 1
    : (int) $db->query("SELECT COUNT(*) FROM admins WHERE role = 'venue_partner'")->fetchColumn();
$revenueTotalSql = "SELECT COALESCE(SUM(CASE
                        WHEN b.status IN ('confirmed','completed') THEN b.total_price
                        ELSE LEAST(COALESCE(b.advance_payment, 0), b.total_price)
                    END),0)
                    FROM bookings b";
if ($is_partner) {
    $revenueTotalSql .= " WHERE b.venue_id = " . $partner_hall_id;
}
$totalRevenue = (float) $db->query($revenueTotalSql)->fetchColumn();
$todayDate = date('Y-m-d');
$todayEventsSql = "SELECT COUNT(*) FROM bookings b WHERE ? BETWEEN b.booking_date AND COALESCE(b.event_end_date, b.booking_date)";
$todayParams = [$todayDate];
if ($is_partner) {
    $todayEventsSql .= " AND b.venue_id = ?";
    $todayParams[] = $partner_hall_id;
}
$todayStmt = $db->prepare($todayEventsSql);
$todayStmt->execute($todayParams);
$todayEvents = (int) $todayStmt->fetchColumn();
$pendingPaymentsAmountSql = "SELECT COALESCE(SUM(GREATEST(0, b.total_price - COALESCE(b.advance_payment,0))),0) FROM bookings b";
if ($is_partner) {
    $pendingPaymentsAmountSql .= " WHERE b.venue_id = " . $partner_hall_id;
}
$pendingPaymentsAmount = (float) $db->query($pendingPaymentsAmountSql)->fetchColumn();

// Last 6 months trend + revenue
$trendLabels = [];
$trendBookings = [];
$trendRevenue = [];
for ($i = 5; $i >= 0; $i--) {
    $start = date('Y-m-01', strtotime("-{$i} months"));
    $end = date('Y-m-t', strtotime($start));
    $label = date('M Y', strtotime($start));
    $trendLabels[] = $label;

    $bSql = "SELECT COUNT(*) FROM bookings b WHERE b.booking_date BETWEEN ? AND ?";
    $rSql = "SELECT COALESCE(SUM(CASE
                WHEN b.status IN ('confirmed','completed') THEN b.total_price
                ELSE LEAST(COALESCE(b.advance_payment, 0), b.total_price)
            END),0)
            FROM bookings b
            WHERE b.booking_date BETWEEN ? AND ?";
    $params = [$start, $end];
    if ($is_partner) {
        $bSql .= " AND b.venue_id = ?";
        $rSql .= " AND b.venue_id = ?";
        $params[] = $partner_hall_id;
    }
    $stmt = $db->prepare($bSql);
    $stmt->execute($params);
    $trendBookings[] = (int) $stmt->fetchColumn();

    $stmt = $db->prepare($rSql);
    $stmt->execute($params);
    $trendRevenue[] = (float) $stmt->fetchColumn();
}

// Category popularity
$catSql = "SELECT c.name, COUNT(*) as total
           FROM bookings b
           JOIN categories c ON c.id = b.category_id";
if ($is_partner) {
    $catSql .= " WHERE b.venue_id = " . $partner_hall_id;
}
$catSql .= " GROUP BY c.id, c.name ORDER BY total DESC LIMIT 6";
$catRows = $db->query($catSql)->fetchAll(PDO::FETCH_ASSOC);
$catLabels = array_map(fn($r) => $r['name'], $catRows);
$catValues = array_map(fn($r) => (int) $r['total'], $catRows);

// Pending payments (modeled as pending bookings for now)
$paymentSql = "SELECT b.id, b.total_price, COALESCE(b.advance_payment,0) AS advance_payment, (b.total_price - COALESCE(b.advance_payment,0)) AS due_amount, b.contact_name
               FROM bookings b";
if ($is_partner) {
    $paymentSql .= " WHERE b.venue_id = " . $partner_hall_id . " AND (b.total_price - COALESCE(b.advance_payment,0)) > 0";
} else {
    $paymentSql .= " WHERE (b.total_price - COALESCE(b.advance_payment,0)) > 0";
}
$paymentSql .= " ORDER BY b.created_at DESC LIMIT 8";
$pendingPayments = $db->query($paymentSql)->fetchAll(PDO::FETCH_ASSOC);

// Recent bookings
$recentSql = "SELECT b.id, b.contact_name, b.status, b.booking_date, b.booking_time, v.name AS hall_name
              FROM bookings b
              JOIN venues v ON v.id = b.venue_id";
if ($is_partner) {
    $recentSql .= " WHERE b.venue_id = " . $partner_hall_id;
}
$recentSql .= " ORDER BY b.created_at DESC LIMIT 5";
$recentBookings = $db->query($recentSql)->fetchAll(PDO::FETCH_ASSOC);
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<div id="elite-dashboard" class="space-y-6">
    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-md transition hover:-translate-y-0.5 sm:p-5 dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Dashboard Overview</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400">Real-time visual performance and operational insights.</p>
            </div>
            <button id="theme-toggle-btn" type="button" class="inline-flex items-center gap-2 self-start rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                <i id="theme-toggle-icon" class="fa-solid fa-moon"></i>
                <span id="theme-toggle-label">Dark mode</span>
            </button>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Bookings</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 dark:text-slate-100"><?php echo $totalBookings; ?></p>
                </div>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300"><i class="fa-solid fa-calendar"></i></span>
            </div>
        </article>
        <article class="rounded-xl border border-yellow-200 bg-yellow-50 p-5 shadow-md transition hover:-translate-y-0.5 dark:border-yellow-500/30 dark:bg-yellow-500/10">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-yellow-800 dark:text-yellow-200"><?php echo $is_partner ? "Today's Events" : "Pending Requests"; ?></p>
                    <p class="mt-2 text-3xl font-extrabold text-yellow-900 dark:text-yellow-100"><?php echo $is_partner ? $todayEvents : $pendingRequests; ?></p>
                </div>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-yellow-200 text-yellow-800 dark:bg-yellow-500/20 dark:text-yellow-200"><i class="fa-solid <?php echo $is_partner ? 'fa-calendar-day' : 'fa-clock'; ?>"></i></span>
            </div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400"><?php echo $is_partner ? "Total Earnings" : "Active Halls"; ?></p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 dark:text-slate-100"><?php echo $is_partner ? ('RS ' . number_format($totalRevenue, 2)) : $activeHalls; ?></p>
                </div>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300"><i class="fa-solid <?php echo $is_partner ? 'fa-sack-dollar' : 'fa-building'; ?>"></i></span>
            </div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400"><?php echo $is_partner ? "Pending Payments" : "Total Users"; ?></p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 dark:text-slate-100"><?php echo $is_partner ? ('RS ' . number_format($pendingPaymentsAmount, 2)) : $totalUsers; ?></p>
                </div>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300"><i class="fa-solid <?php echo $is_partner ? 'fa-wallet' : 'fa-users'; ?>"></i></span>
            </div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 dark:border-slate-700 dark:bg-slate-900 <?php echo $is_partner ? 'hidden' : ''; ?>">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Partners</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 dark:text-slate-100"><?php echo $totalPartners; ?></p>
                </div>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300"><i class="fa-solid fa-user-tie"></i></span>
            </div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Revenue</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900 dark:text-slate-100">RS <?php echo number_format($totalRevenue, 2); ?></p>
                </div>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300"><i class="fa-solid fa-sack-dollar"></i></span>
            </div>
        </article>
    </section>

    <section class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 dark:border-slate-700 dark:bg-slate-900">
            <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Booking Trends (6 months)</h3>
            <canvas id="bookingTrendChart" height="120"></canvas>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 dark:border-slate-700 dark:bg-slate-900">
            <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Revenue Graph (Processed Payments)</h3>
            <canvas id="revenueChart" height="120"></canvas>
        </article>
    </section>

    <section class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 xl:col-span-1 dark:border-slate-700 dark:bg-slate-900">
            <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Category Popularity</h3>
            <canvas id="categoryChart" height="140"></canvas>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 xl:col-span-2 dark:border-slate-700 dark:bg-slate-900">
            <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Pending Payments</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="pb-3 pr-4">User Name</th>
                            <th class="pb-3 pr-4">Amount</th>
                            <th class="pb-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if (empty($pendingPayments)): ?>
                            <tr><td colspan="3" class="py-6 text-center text-slate-500 dark:text-slate-400">No pending payments.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pendingPayments as $p): ?>
                                <tr>
                                    <td class="py-3 pr-4 font-semibold text-slate-800 dark:text-slate-200"><?php echo htmlspecialchars($p['contact_name'] ?: 'Guest'); ?></td>
                                    <td class="py-3 pr-4 font-bold text-slate-900 dark:text-slate-100">
                                        <div>Due: RS <?php echo number_format((float) $p['due_amount'], 2); ?></div>
                                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Advance: RS <?php echo number_format((float) $p['advance_payment'], 2); ?></div>
                                    </td>
                                    <td class="py-3"><button type="button" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-indigo-700">Remind</button></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-md transition hover:-translate-y-0.5 dark:border-slate-700 dark:bg-slate-900">
        <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Recent Bookings</h3>
        <div class="space-y-2">
            <?php if (empty($recentBookings)): ?>
                <p class="py-2 text-sm text-slate-500 dark:text-slate-400">No recent bookings.</p>
            <?php else: ?>
                <?php foreach ($recentBookings as $r): ?>
                    <?php
                    $status = strtolower((string) ($r['status'] ?? 'pending'));
                    $badge = ($status === 'confirmed' || $status === 'completed')
                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'
                        : (($status === 'in_progress')
                            ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300'
                            : (($status === 'payment_pending')
                                ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-500/20 dark:text-yellow-300'
                                : (($status === 'cancelled')
                            ? 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200'
                            : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300')));
                    ?>
                    <div class="flex flex-col gap-2 rounded-lg border border-slate-100 bg-slate-50/80 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-800/60">
                        <div>
                            <p class="font-semibold text-slate-800 dark:text-slate-200">#<?php echo (int) $r['id']; ?> · <?php echo htmlspecialchars($r['contact_name'] ?: 'Guest'); ?></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                <?php
                                $timeRaw = trim((string) ($r['booking_time'] ?? ''));
                                $timeOut = '';
                                if ($timeRaw !== '') {
                                    $ts = strtotime($timeRaw);
                                    $timeOut = $ts ? date('g:i A', $ts) : $timeRaw;
                                }
                                ?>
                                <?php echo htmlspecialchars($r['hall_name']); ?> · <?php echo htmlspecialchars($r['booking_date']); ?><?php echo $timeOut !== '' ? (' · ' . htmlspecialchars($timeOut)) : ''; ?>
                            </p>
                        </div>
                        <span class="inline-flex w-fit rounded-full px-2.5 py-1 text-xs font-bold uppercase <?php echo $badge; ?>"><?php echo htmlspecialchars($status); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<script>
(function(){
    const root = document.documentElement;
    const btn = document.getElementById('theme-toggle-btn');
    const icon = document.getElementById('theme-toggle-icon');
    const label = document.getElementById('theme-toggle-label');
    const key = 'elite_dashboard_theme';

    function applyTheme(mode){
        if (mode === 'dark') {
            root.classList.add('dark');
            if (icon) icon.className = 'fa-solid fa-sun';
            if (label) label.textContent = 'Light mode';
        } else {
            root.classList.remove('dark');
            if (icon) icon.className = 'fa-solid fa-moon';
            if (label) label.textContent = 'Dark mode';
        }
    }

    const saved = localStorage.getItem(key) || 'light';
    applyTheme(saved);
    btn?.addEventListener('click', function(){
        const next = root.classList.contains('dark') ? 'light' : 'dark';
        localStorage.setItem(key, next);
        applyTheme(next);
    });

    const labels = <?php echo json_encode($trendLabels); ?>;
    const bookingData = <?php echo json_encode($trendBookings); ?>;
    const revenueData = <?php echo json_encode($trendRevenue); ?>;
    const catLabels = <?php echo json_encode($catLabels); ?>;
    const catValues = <?php echo json_encode($catValues); ?>;

    const commonGrid = { color: 'rgba(148,163,184,0.25)' };
    const commonTicks = { color: '#64748b', font: { size: 11, weight: '600' } };

    const trendCtx = document.getElementById('bookingTrendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Bookings',
                    data: bookingData,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79,70,229,0.12)',
                    tension: 0.35,
                    fill: true,
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { x: { grid: commonGrid, ticks: commonTicks }, y: { grid: commonGrid, ticks: commonTicks, beginAtZero: true } }
            }
        });
    }

    const revenueCtx = document.getElementById('revenueChart');
    if (revenueCtx) {
        new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Revenue',
                    data: revenueData,
                    borderRadius: 8,
                    backgroundColor: '#6366f1'
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { x: { grid: commonGrid, ticks: commonTicks }, y: { grid: commonGrid, ticks: commonTicks, beginAtZero: true } }
            }
        });
    }

    const catCtx = document.getElementById('categoryChart');
    if (catCtx) {
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: catLabels,
                datasets: [{
                    data: catValues,
                    backgroundColor: ['#4f46e5', '#6366f1', '#818cf8', '#a5b4fc', '#c7d2fe', '#e0e7ff'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#64748b', boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle' }
                    }
                }
            }
        });
    }
})();
</script>
