<?php
require_once 'auth_check.php';

$page = $_GET['page'] ?? 'dashboard';
$admin_role = $_SESSION['admin_role'] ?? 'super_admin';
$is_super_admin = $admin_role === 'super_admin';
$is_venue_partner = $admin_role === 'venue_partner';

$valid_pages = $is_super_admin
    ? ['dashboard', 'categories', 'service_catalog', 'venues', 'bookings', 'users']
    : ['dashboard', 'venues', 'bookings', 'partner_booking', 'account'];
if (!in_array($page, $valid_pages)) {
    $page = 'dashboard';
}

$page_labels = [
    'dashboard' => 'Dashboard',
    'categories' => 'Categories',
    'venues' => 'Halls',
    'service_catalog' => 'Service catalog',
    'bookings' => 'Bookings',
    'users' => 'Users & Partners',
    'partner_booking' => 'Create Booking',
    'account' => 'My Account',
];
$page_label = $page_labels[$page] ?? ucfirst($page);
$page_descriptions = [
    'dashboard' => 'Overview of bookings, halls, and revenue.',
    'categories' => 'Organize event types shown to customers.',
    'venues' => 'Add and edit bookable halls and media.',
    'service_catalog' => 'Service categories and bookable add-ons with prices.',
    'bookings' => 'Search, filter, and review reservations.',
    'users' => 'Registered users and hall partner accounts.',
    'partner_booking' => 'Create a new booking for your assigned hall.',
    'account' => 'Update your login profile and password.',
];
$page_desc = $page_descriptions[$page] ?? '';
$page_include = ($is_venue_partner && $page === 'dashboard')
    ? __DIR__ . "/pages/partner_dashboard.php"
    : __DIR__ . "/pages/{$page}.php";
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?php echo htmlspecialchars($page_label); ?> — Book Venue Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: { DEFAULT: '#a67508', light: '#fff4d6', dark: '#7f5906', muted: '#e6b820' },
                        surface: { DEFAULT: '#ffffff', subtle: '#f8fafc', elevated: '#ffffff' },
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Inter', 'system-ui', 'sans-serif'],
                    },
                    boxShadow: {
                        'glow': '0 0 0 1px rgba(166, 117, 8, 0.08), 0 4px 24px -4px rgba(15, 23, 42, 0.08)',
                        'glow-lg': '0 0 0 1px rgba(166, 117, 8, 0.06), 0 24px 48px -12px rgba(15, 23, 42, 0.12)',
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.35s ease-out',
                    },
                    keyframes: {
                        fadeIn: { '0%': { opacity: '0', transform: 'translateY(6px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } },
                    },
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif; }
        .admin-mesh {
            background-color: #f1f5f9;
            background-image:
                radial-gradient(at 0% 0%, rgba(166, 117, 8, 0.11) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(230, 184, 32, 0.12) 0px, transparent 45%),
                radial-gradient(at 100% 100%, rgba(166, 117, 8, 0.08) 0px, transparent 40%),
                radial-gradient(at 0% 100%, rgba(148, 163, 184, 0.12) 0px, transparent 45%);
        }
        .sidebar-scroll { scrollbar-width: thin; scrollbar-color: rgba(148, 163, 184, 0.35) transparent; }
        .sidebar-scroll::-webkit-scrollbar { width: 6px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.35); border-radius: 9999px; }
        .content-scroll { scrollbar-width: thin; scrollbar-color: rgba(148, 163, 184, 0.4) transparent; }
        .content-scroll::-webkit-scrollbar { width: 8px; height: 8px; }
        .content-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.4); border-radius: 9999px; }
        .nav-item {
            display: flex; align-items: center; gap: 0.75rem;
            border-radius: 0.75rem; padding: 0.625rem 0.75rem;
            font-size: 0.875rem; font-weight: 600;
            transition: color 0.2s, background 0.2s, border-color 0.2s, box-shadow 0.2s;
        }
        .nav-item:not(.nav-item-active) { color: #111827; }
        .nav-item:not(.nav-item-active):hover { color: #111827; background: rgba(255,255,255,0.24); }
        .nav-item-active {
            color: #111827;
            border: 1px solid rgba(255,255,255,0.22);
            box-shadow: 0 2px 12px rgba(0,0,0,0.22);
            background: linear-gradient(110deg, rgba(230,184,32,0.45) 0%, rgba(255,255,255,0.1) 100%);
        }
    </style>
</head>
<body class="admin-mesh text-slate-800 antialiased h-full min-h-0" x-data="{ sidebarOpen: false }">

    <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm md:hidden" @click="sidebarOpen = false" x-transition.opacity></div>

    <div class="flex h-[100dvh] min-h-0 overflow-hidden">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-[min(17.5rem,88vw)] flex-col border-r border-white/20 bg-[#a67508] shadow-2xl shadow-[#7f5906]/50 transition-transform duration-300 ease-out md:static md:translate-x-0 md:w-64 md:shrink-0 lg:w-72"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            role="navigation"
            aria-label="Admin navigation"
        >
            <div class="relative shrink-0 overflow-hidden px-5 pt-6 pb-5">
                <div class="pointer-events-none absolute -right-16 -top-16 h-40 w-40 rounded-full bg-[#e6b820]/35 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-8 left-0 h-24 w-24 rounded-full bg-[#e6b820]/25 blur-2xl"></div>
                <div class="relative flex items-center justify-between gap-3">
                    <a href="?page=dashboard" class="group flex min-w-0 items-center" @click="sidebarOpen = false">
                        <span class="min-w-0 truncate text-lg font-extrabold tracking-tight text-white">
                            Book<span class="text-primary-muted">Venue</span>
                        </span>
                    </a>
                    <button type="button" @click="sidebarOpen = false" class="flex h-9 w-9 items-center justify-center rounded-lg text-black/80 transition hover:bg-white/15 hover:text-black md:hidden" aria-label="Close menu">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                <p class="relative mt-3 text-xs font-medium leading-relaxed text-black/75">Book Venue admin control center</p>
            </div>

            <nav class="sidebar-scroll flex-1 space-y-6 overflow-y-auto px-3 pb-4 pt-2">
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-black/70">Overview</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="?page=dashboard" @click="sidebarOpen = false" class="nav-item <?php echo $page === 'dashboard' ? 'nav-item-active' : ''; ?>">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-[13px]"><i class="fa-solid fa-gauge-high"></i></span>
                                <span>Dashboard</span>
                            </a>
                        </li>
                    </ul>
                </div>
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-black/70">Catalog</p>
                    <ul class="space-y-1">
                        <?php if ($is_super_admin): ?>
                        <li>
                            <a href="?page=categories" @click="sidebarOpen = false" class="nav-item <?php echo $page === 'categories' ? 'nav-item-active' : ''; ?>">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-[13px]"><i class="fa-solid fa-layer-group"></i></span>
                                <span>Categories</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <li>
                            <a href="?page=venues" @click="sidebarOpen = false" class="nav-item <?php echo $page === 'venues' ? 'nav-item-active' : ''; ?>">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-[13px]"><i class="fa-solid fa-building"></i></span>
                                <span><?php echo $is_venue_partner ? 'My Hall' : 'Halls'; ?></span>
                            </a>
                        </li>
                        <?php if ($is_super_admin): ?>
                        <li>
                            <a href="?page=service_catalog" @click="sidebarOpen = false" class="nav-item <?php echo $page === 'service_catalog' ? 'nav-item-active' : ''; ?>">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-[13px]"><i class="fa-solid fa-puzzle-piece"></i></span>
                                <span>Service catalog</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-black/70">Operations</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="?page=bookings" @click="sidebarOpen = false" class="nav-item <?php echo $page === 'bookings' ? 'nav-item-active' : ''; ?>">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-[13px]"><i class="fa-solid fa-book-open"></i></span>
                                <span>Bookings</span>
                            </a>
                        </li>
                        <?php if ($is_venue_partner): ?>
                        <li>
                            <a href="?page=partner_booking" @click="sidebarOpen = false" class="nav-item <?php echo $page === 'partner_booking' ? 'nav-item-active' : ''; ?>">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-[13px]"><i class="fa-solid fa-file-circle-plus"></i></span>
                                <span>Create Booking</span>
                            </a>
                        </li>
                        <li>
                            <a href="?page=account" @click="sidebarOpen = false" class="nav-item <?php echo $page === 'account' ? 'nav-item-active' : ''; ?>">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-[13px]"><i class="fa-solid fa-user-gear"></i></span>
                                <span>My Account</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ($is_super_admin): ?>
                        <li>
                            <a href="?page=users" @click="sidebarOpen = false" class="nav-item <?php echo $page === 'users' ? 'nav-item-active' : ''; ?>">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-[13px]"><i class="fa-solid fa-users"></i></span>
                                <span>Users & Partners</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </nav>

            <div class="shrink-0 border-t border-white/20 p-4">
                <div class="mb-3 flex items-center gap-3 rounded-xl border border-white/25 bg-gradient-to-r from-[#a67508] to-[#e6b820]/70 p-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#e6b820] to-[#a67508] text-sm font-bold text-white ring-2 ring-white/20">
                        <?php echo strtoupper(substr(htmlspecialchars($_SESSION['username'] ?? 'A'), 0, 1)); ?>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-black"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></p>
                        <p class="truncate text-xs font-medium text-black/75"><?php echo $is_super_admin ? 'Super Admin' : 'Hall Partner'; ?></p>
                    </div>
                </div>
                <a href="logout.php" class="flex w-full items-center justify-center gap-2 rounded-xl border border-red-500/20 bg-red-500/10 py-2.5 text-sm font-bold text-red-300 transition hover:bg-red-500/20 hover:text-red-100">
                    <i class="fa-solid fa-arrow-right-from-bracket text-xs opacity-90"></i>
                    Log out
                </a>
            </div>
        </aside>

        <!-- Main -->
        <main class="relative flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex shrink-0 flex-col gap-3 border-b border-slate-200/80 bg-white/75 px-4 py-3 backdrop-blur-xl sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:py-4 lg:px-8">
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200/80 bg-white text-slate-600 shadow-sm transition hover:border-primary/30 hover:text-primary md:hidden" aria-label="Open menu">
                        <i class="fa-solid fa-bars-staggered"></i>
                    </button>
                    <div class="min-w-0">
                        <nav class="mb-0.5 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold text-slate-400" aria-label="Breadcrumb">
                            <span>Admin</span>
                            <i class="fa-solid fa-chevron-right text-[8px] opacity-60"></i>
                            <span class="text-primary"><?php echo htmlspecialchars($page_label); ?></span>
                        </nav>
                        <h1 class="truncate text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl"><?php echo htmlspecialchars($page_label); ?></h1>
                        <?php if ($page_desc): ?>
                        <p class="mt-0.5 hidden text-sm text-slate-500 sm:block"><?php echo htmlspecialchars($page_desc); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <time class="hidden items-center gap-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm lg:inline-flex" datetime="<?php echo date('Y-m-d'); ?>">
                        <i class="fa-regular fa-calendar text-primary"></i>
                        <?php echo date('M j, Y'); ?>
                    </time>
                    <a href="../" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200/80 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:border-primary/40 hover:text-primary">
                        <span class="hidden sm:inline">View site</span>
                        <span class="sm:hidden">Site</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-xs opacity-70"></i>
                    </a>
                </div>
            </header>

            <div class="content-scroll flex-1 overflow-auto">
                <div class="mx-auto w-full max-w-[1600px] animate-fade-in px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:py-10">
                    <?php
                    if (file_exists($page_include)) {
                        include $page_include;
                    } else {
                        echo "<div class='rounded-2xl border border-slate-200 bg-white p-12 text-center text-slate-500 shadow-glow'>Module \"" . htmlspecialchars($page) . "\" is under construction.</div>";
                    }
                    ?>
                </div>
            </div>
        </main>
    </div>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
</body>
</html>
