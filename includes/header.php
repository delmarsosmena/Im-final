<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: index.php");
    exit;
}

$role = $_SESSION['role'];
$full_name = $_SESSION['full_name'] ?? 'User';
$current_page = basename($_SERVER['PHP_SELF']);

$nav_items = [];
if ($role === 'Customer') {
    $nav_items = [
        ['href' => 'customer_dashboard.php', 'label' => 'Order & Track', 'icon' => 'droplets'],
        ['href' => 'customer_profile.php', 'label' => 'Delivery Profile', 'icon' => 'map-pin'],
    ];
} elseif ($role === 'Delivery Rider') {
    $nav_items = [
        ['href' => 'rider_dashboard.php', 'label' => 'Delivery Manifest', 'icon' => 'bike'],
        ['href' => 'reports.php', 'label' => 'Daily Remittance', 'icon' => 'wallet'],
    ];
} else {
    $nav_items = [
        ['href' => 'admin_dashboard.php', 'label' => 'Operations', 'icon' => 'layout-grid'],
        ['href' => 'manage_products.php', 'label' => 'Inventory', 'icon' => 'package'],
        ['href' => 'manage_customers.php', 'label' => 'Customers', 'icon' => 'users'],
        ['href' => 'reports.php', 'label' => 'Remittance', 'icon' => 'bar-chart-3'],
        ['href' => 'db_demo.php', 'label' => 'SQL Lab', 'icon' => 'database'],
    ];
    if ($role === 'Administrator') {
        $nav_items[] = ['href' => 'manage_staff.php', 'label' => 'Staff', 'icon' => 'shield-check'];
    }
}

$home_href = $role === 'Customer'
    ? 'customer_dashboard.php'
    : ($role === 'Delivery Rider' ? 'rider_dashboard.php' : 'admin_dashboard.php');

$role_meta = match($role) {
    'Administrator' => ['dot' => 'bg-sky-400', 'text' => 'text-sky-300', 'portal' => 'Admin Portal'],
    'Station Staff' => ['dot' => 'bg-cyan-300', 'text' => 'text-cyan-300', 'portal' => 'Station Portal'],
    'Delivery Rider' => ['dot' => 'bg-amber-400', 'text' => 'text-amber-300', 'portal' => 'Rider Portal'],
    default => ['dot' => 'bg-emerald-400', 'text' => 'text-emerald-300', 'portal' => 'Customer Portal'],
};

function renderPageHeader(string $title, string $subtitle, ?string $eyebrow = null, string $action_html = ''): void {
    ?>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
        <div>
            <?php if ($eyebrow): ?>
                <div class="text-[11px] font-bold uppercase tracking-wider text-sky-400 mb-1"><?= htmlspecialchars($eyebrow) ?></div>
            <?php endif; ?>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white"><?= htmlspecialchars($title) ?></h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1"><?= htmlspecialchars($subtitle) ?></p>
        </div>
        <?php if ($action_html !== ''): ?>
            <div class="flex items-center gap-2.5 shrink-0"><?= $action_html ?></div>
        <?php endif; ?>
    </div>
    <?php
}

function renderDatePill(bool $show_time = true): void {
    ?>
    <div data-realtime-date-pill class="inline-flex items-center gap-2.5 px-5 py-2.5 rounded-full bg-[#0b1322] border border-white/10 text-sm font-bold text-slate-200 shadow-md w-fit">
        <i data-lucide="calendar" class="w-4 h-4 text-blue-500 shrink-0"></i>
        <span data-realtime-date><?= date('l, F j, Y') ?></span>
        <span class="text-slate-500">&bull;</span>
        <span data-realtime-clock class="font-mono text-xs font-bold text-sky-400"><?= date('h:i:s A') ?></span>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cherith Express — Purified Water &amp; Delivery Operations</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        @keyframes pulseGlow {
            0%, 100% { opacity: 0.3; transform: scale(1); }
            50% { opacity: 0.55; transform: scale(1.04); }
        }
        .animate-pulse-glow { animation: pulseGlow 7s ease-in-out infinite; }

        /* Standard Landing Page Palette (#040811 canvas, #0b1322 cards, white/10 borders, sky-400 accents) */
        body {
            background-color: #040811 !important;
            color: #f8fafc !important;
        }
        body .bg-white,
        body .bg-slate-50,
        body .bg-slate-100,
        body .bg-slate-900,
        body .bg-slate-900\/40,
        body .bg-slate-900\/80,
        body .bg-slate-900\/85,
        body .bg-slate-900\/90,
        body .bg-slate-900\/95 {
            background-color: #0b1322 !important;
            color: #f8fafc !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        body .bg-slate-950,
        body .bg-slate-950\/50,
        body .bg-slate-950\/60,
        body .bg-slate-950\/70,
        body .bg-slate-950\/75,
        body .bg-slate-950\/80,
        body .bg-slate-950\/85,
        body .bg-slate-950\/90 {
            background-color: #040811 !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        body .text-slate-900,
        body .text-slate-800 {
            color: #ffffff !important;
        }
        body .text-slate-700,
        body .text-slate-600 {
            color: #cbd5e1 !important;
        }
        body .text-slate-500,
        body .text-slate-400 {
            color: #94a3b8 !important;
        }
        body .border-slate-200,
        body .border-slate-200\/90,
        body .border-slate-200\/80,
        body .border-slate-200\/70,
        body .border-slate-100,
        body .border-slate-800 {
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        body input,
        body select,
        body textarea {
            background-color: #070e1a !important;
            color: #f8fafc !important;
            border-color: rgba(255, 255, 255, 0.10) !important;
        }
        body input::placeholder,
        body textarea::placeholder {
            color: #64748b !important;
        }
        body table thead tr,
        body table thead th {
            background-color: #070e1a !important;
            color: #94a3b8 !important;
        }
        body table tbody tr {
            border-color: rgba(255, 255, 255, 0.06) !important;
        }
        body table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.03) !important;
        }
    </style>
</head>
<body class="antialiased min-h-screen selection:bg-sky-400 selection:text-slate-950 overflow-x-hidden">

<!-- Landing Page Ambient Glow -->
<div class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
    <div class="absolute -top-32 -left-24 w-96 h-96 rounded-full bg-sky-500/12 blur-3xl animate-pulse-glow"></div>
    <div class="absolute top-1/3 -right-28 w-[28rem] h-[28rem] rounded-full bg-blue-600/12 blur-3xl animate-pulse-glow" style="animation-delay: 2s;"></div>
</div>

<!-- Mobile Top Header -->
<header class="md:hidden sticky top-0 z-40 bg-slate-950/85 backdrop-blur-xl border-b border-white/10 px-4 h-14 flex items-center justify-between gap-3">
    <a href="<?= $home_href ?>" class="flex items-center gap-2.5 min-w-0">
        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-400 to-blue-600 text-white flex items-center justify-center shadow-lg shadow-sky-500/20 shrink-0">
            <i data-lucide="droplets" class="w-4 h-4"></i>
        </div>
        <div class="truncate">
            <span class="font-extrabold text-sm tracking-tight text-white">Cherith Express</span>
        </div>
    </a>

    <div class="flex items-center gap-1.5 shrink-0">
        <button type="button"
                onclick="toggleMobileSidebar()"
                aria-label="Toggle navigation menu"
                class="p-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-slate-200 transition">
            <i data-lucide="menu" class="w-4 h-4"></i>
        </button>
        <a href="logout.php"
           aria-label="Sign out"
           class="p-2 rounded-xl text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 transition">
            <i data-lucide="log-out" class="w-4 h-4"></i>
        </a>
    </div>
</header>

<!-- Mobile Drawer Backdrop -->
<div id="mobileSidebarBackdrop"
     onclick="toggleMobileSidebar(false)"
     class="md:hidden fixed inset-0 z-40 bg-slate-950/80 backdrop-blur-md hidden transition-opacity"></div>

<div class="relative z-10 min-h-screen flex">
    <!-- Left Navigation Sidebar -->
    <aside id="leftSidebar"
           class="fixed md:sticky top-0 left-0 z-50 md:z-20 h-screen w-64 shrink-0 bg-slate-950/85 backdrop-blur-xl border-r border-white/10 flex flex-col justify-between -translate-x-full md:translate-x-0 transition-transform duration-200 ease-out">

        <div class="p-4 space-y-6 overflow-y-auto">
            <!-- Brand Block -->
            <div class="flex items-center justify-between gap-2 px-1">
                <a href="<?= $home_href ?>" class="flex items-center gap-3 group min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 text-white flex items-center justify-center shadow-lg shadow-sky-500/20 group-hover:scale-105 transition shrink-0">
                        <i data-lucide="droplets" class="w-5 h-5"></i>
                    </div>
                    <div class="leading-tight min-w-0">
                        <div class="font-extrabold text-sm tracking-tight text-white truncate">Cherith Express</div>
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-sky-400 truncate"><?= $role_meta['portal'] ?> &bull; IGACOS</div>
                    </div>
                </a>
                <button type="button"
                        onclick="toggleMobileSidebar(false)"
                        aria-label="Close navigation menu"
                        class="md:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Navigation Links -->
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    Navigation
                </div>
                <nav class="space-y-1" aria-label="Primary Sidebar Navigation">
                    <?php foreach ($nav_items as $item):
                        $active = ($current_page === $item['href']);
                    ?>
                    <a href="<?= $item['href'] ?>"
                       class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center gap-3 transition <?= $active ? 'bg-sky-400 text-slate-950 shadow-lg shadow-sky-500/20' : 'text-slate-300 hover:text-white hover:bg-white/10' ?>">
                        <i data-lucide="<?= $item['icon'] ?>" class="w-4 h-4 shrink-0 <?= $active ? 'text-slate-950' : 'text-sky-400' ?>"></i>
                        <span class="truncate"><?= $item['label'] ?></span>
                    </a>
                    <?php endforeach; ?>
                </nav>
            </div>
        </div>

        <!-- User Account & Sign Out Footer -->
        <div class="p-4 border-t border-white/10 bg-slate-950/85 space-y-3">
            <div class="flex items-center gap-3 px-2">
                <div class="w-8 h-8 rounded-xl bg-sky-500/10 border border-sky-400/25 text-sky-300 font-extrabold text-xs flex items-center justify-center shrink-0">
                    <?= strtoupper(substr($full_name, 0, 1)) ?>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-white truncate"><?= htmlspecialchars($full_name) ?></div>
                    <div class="flex items-center gap-1.5 text-[11px] font-semibold <?= $role_meta['text'] ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= $role_meta['dot'] ?>"></span>
                        <span class="truncate"><?= htmlspecialchars($role) ?></span>
                    </div>
                </div>
            </div>

            <a href="logout.php"
               class="w-full px-3.5 py-2 rounded-xl text-xs font-bold text-slate-300 hover:text-rose-300 hover:bg-rose-500/10 border border-white/10 hover:border-rose-400/30 bg-white/5 transition flex items-center justify-center gap-2">
                <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                <span>Sign Out</span>
            </a>
        </div>
    </aside>

    <!-- Right Content Shell -->
    <div class="flex-1 min-w-0 flex flex-col">
        <main class="flex-1 px-4 sm:px-6 lg:px-8 pt-6">
<script>
    (function() {
        function syncDatePills() {
            const now = new Date();
            const formattedDate = now.toLocaleDateString('en-US', {
                weekday: 'long',
                month: 'long',
                day: 'numeric',
                year: 'numeric'
            });
            const formattedTime = now.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            });

            document.querySelectorAll('[data-realtime-date-pill]').forEach(pill => {
                if (!pill.querySelector('[data-realtime-clock]')) {
                    const sep = document.createElement('span');
                    sep.className = 'text-slate-500';
                    sep.textContent = '•';
                    const clk = document.createElement('span');
                    clk.setAttribute('data-realtime-clock', '');
                    clk.className = 'font-mono text-xs font-bold text-sky-400';
                    clk.textContent = formattedTime;
                    pill.appendChild(sep);
                    pill.appendChild(clk);
                }
            });
            document.querySelectorAll('[data-realtime-date]').forEach(el => {
                el.textContent = formattedDate;
            });
            document.querySelectorAll('[data-realtime-clock]').forEach(el => {
                el.textContent = formattedTime;
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const mainEl = document.querySelector('main');
            if (!mainEl) return;
            const existingPills = Array.from(mainEl.querySelectorAll('[data-realtime-date-pill]'));
            if (existingPills.length > 1) {
                const targetPill = existingPills[existingPills.length - 1];
                if (!targetPill.querySelector('[data-realtime-clock]')) {
                    const sep = document.createElement('span');
                    sep.className = 'text-slate-500';
                    sep.textContent = '•';
                    const clk = document.createElement('span');
                    clk.setAttribute('data-realtime-clock', '');
                    clk.className = 'font-mono text-xs font-bold text-sky-400';
                    targetPill.appendChild(sep);
                    targetPill.appendChild(clk);
                }
                for (let i = 0; i < existingPills.length - 1; i++) {
                    const parentWrap = existingPills[i].parentElement;
                    existingPills[i].remove();
                    if (parentWrap && parentWrap.children.length === 0 && parentWrap.classList.contains('flex')) {
                        parentWrap.remove();
                    }
                }
            }
            syncDatePills();
        });

        syncDatePills();
        setInterval(syncDatePills, 1000);
    })();
</script>
