<?php
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'Customer') header("Location: customer_dashboard.php");
    elseif ($_SESSION['role'] === 'Delivery Rider') header("Location: rider_dashboard.php");
    else header("Location: admin_dashboard.php");
    exit;
}

$error = '';
$success = '';
$active_tab = $_POST['action'] ?? 'login';
$should_open_modal = false;

$reg_full_name = '';
$reg_contact = '';
$reg_purok = '';
$reg_landmark = '';
$reg_username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $should_open_modal = true;

    if ($active_tab === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $login_type = $_POST['login_type'] ?? 'staff';
        $hashed = hash('sha256', $password);

        if ($login_type === 'customer') {
            $stmt = $pdo->prepare("SELECT * FROM customer WHERE username = ? AND password = ?");
            $stmt->execute([$username, $hashed]);
            $user = $stmt->fetch();
            if ($user) {
                $_SESSION['user_id'] = $user['customer_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = 'Customer';
                header("Location: customer_dashboard.php");
                exit;
            }
        } else {
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE username = ? AND password = ?");
            $stmt->execute([$username, $hashed]);
            $user = $stmt->fetch();
            if ($user) {
                $_SESSION['user_id'] = $user['staff_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                if ($user['role'] === 'Delivery Rider') {
                    header("Location: rider_dashboard.php");
                } else {
                    header("Location: admin_dashboard.php");
                }
                exit;
            }
        }
        $error = "Invalid username or password for the selected account portal.";
    } elseif ($active_tab === 'register') {
        $reg_full_name = trim($_POST['full_name'] ?? '');
        $reg_contact = trim($_POST['contact_number'] ?? '');
        $reg_purok = trim($_POST['purok_address'] ?? '');
        $reg_landmark = trim($_POST['nearest_landmark'] ?? '');
        $reg_username = trim($_POST['username'] ?? '');
        $raw_password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (strlen($raw_password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } elseif ($raw_password !== $confirm_password) {
            $error = "Passwords do not match. Please re-enter and confirm your password.";
        } else {
            $hashed = hash('sha256', $raw_password);
            try {
                $stmt = $pdo->prepare("INSERT INTO customer (full_name, contact_number, purok_address, nearest_landmark, username, password) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$reg_full_name, $reg_contact, $reg_purok, $reg_landmark, $reg_username, $hashed]);
                $success = "Account created. Sign in with your new credentials.";
                $active_tab = 'login';
                $reg_full_name = $reg_contact = $reg_purok = $reg_landmark = $reg_username = '';
            } catch (PDOException $e) {
                $error = "Registration failed. That username may already be taken.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cherith Express — Purified Water Refill &amp; Delivery | Toril, Babak, IGACOS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        #hydration-stage { width: 100%; height: 100%; display: block; cursor: grab; }
        #hydration-stage:active { cursor: grabbing; }

        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        @keyframes pulseGlow {
            0%, 100% { opacity: 0.4; transform: scale(1); }
            50% { opacity: 0.75; transform: scale(1.06); }
        }
        @keyframes modalIn {
            from { opacity: 0; transform: translateY(10px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .animate-float-slow { animation: floatSlow 5s ease-in-out infinite; }
        .animate-pulse-glow { animation: pulseGlow 6s ease-in-out infinite; }
        .animate-modal-in { animation: modalIn 0.22s cubic-bezier(0.22, 1, 0.36, 1) both; }
    </style>
</head>
<body class="bg-slate-950 text-white antialiased selection:bg-sky-500 selection:text-white overflow-x-hidden">

<div class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
    <div class="absolute -top-32 -left-24 w-96 h-96 rounded-full bg-sky-500/15 blur-3xl animate-pulse-glow"></div>
    <div class="absolute top-1/3 -right-28 w-[28rem] h-[28rem] rounded-full bg-blue-600/15 blur-3xl animate-pulse-glow" style="animation-delay: 2s;"></div>
</div>

<header class="fixed top-0 inset-x-0 z-30 bg-slate-950/85 backdrop-blur-xl border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <a href="#" class="flex items-center gap-3 group">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-400 to-blue-600 flex items-center justify-center text-white shadow-lg shadow-sky-500/25 group-hover:scale-105 transition">
                <i data-lucide="droplets" class="w-5 h-5"></i>
            </div>
            <div class="leading-tight">
                <span class="font-extrabold text-base tracking-tight text-white">Cherith Express</span>
                <span class="hidden sm:inline-block ml-2 text-[11px] text-sky-400 font-semibold bg-sky-500/10 border border-sky-400/20 px-2 py-0.5 rounded-full">IGACOS</span>
            </div>
        </a>

        <nav class="hidden md:flex items-center gap-7 text-xs font-semibold text-slate-300">
            <a href="#purification" class="hover:text-white transition">Purification</a>
            <a href="#containers" class="hover:text-white transition">Gallon Refills</a>
            <a href="#how-it-works" class="hover:text-white transition">How Delivery Works</a>
        </nav>

        <div class="flex items-center gap-2.5">
            <button type="button" onclick="openAuthModal('login')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-200 hover:text-white hover:bg-white/10 transition flex items-center gap-1.5">
                <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                <span>Sign In</span>
            </button>
            <button type="button" onclick="openAuthModal('register')" class="px-4 py-2 rounded-xl text-xs font-bold bg-sky-400 hover:bg-sky-300 text-slate-950 shadow-lg shadow-sky-500/20 transition flex items-center gap-1.5">
                <span>Order Refill</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    </div>
</header>

<main class="relative z-10 pt-16">
    <section class="min-h-[calc(100vh-4rem)] flex items-center py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 w-full grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-6 space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-sky-500/10 border border-sky-400/25 text-sky-300 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-sky-400 animate-ping"></span>
                    <span>Doorstep Refill Service &bull; Toril, Babak, IGACOS</span>
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.08]">
                    Crisp Purified Water, <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-400 via-cyan-200 to-blue-400">Delivered to Your Door.</span>
                </h1>

                <p class="text-slate-400 text-base sm:text-lg leading-relaxed max-w-xl">
                    Reliable gallon refills for homes, offices, and businesses across Toril, Babak. Order online with transparent Cash-on-Delivery change calculation and live status tracking.
                </p>

                <div class="flex flex-wrap items-center gap-3.5 pt-1">
                    <button type="button" onclick="openAuthModal('register')" class="px-6 py-3.5 rounded-2xl bg-sky-400 hover:bg-sky-300 text-slate-950 font-extrabold text-sm shadow-xl shadow-sky-500/20 hover:-translate-y-0.5 transition flex items-center gap-2">
                        <i data-lucide="droplets" class="w-4 h-4"></i>
                        <span>Schedule a Refill</span>
                    </button>
                    <button type="button" onclick="openAuthModal('login')" class="px-6 py-3.5 rounded-2xl bg-white/5 hover:bg-white/10 border border-white/15 text-slate-200 font-bold text-sm hover:-translate-y-0.5 transition flex items-center gap-2">
                        <i data-lucide="log-in" class="w-4 h-4 text-sky-400"></i>
                        <span>Customer &amp; Staff Portal</span>
                    </button>
                </div>

                <div class="pt-3 flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-slate-500 font-semibold mr-1">Interactive 3D:</span>
                    <button type="button" onclick="setHydrationModel('droplet')" id="btn-droplet" class="px-3.5 py-1.5 rounded-xl font-bold bg-sky-400 text-slate-950 transition">
                        Pure Droplet
                    </button>
                    <button type="button" onclick="setHydrationModel('molecule')" id="btn-molecule" class="px-3.5 py-1.5 rounded-xl font-bold bg-white/10 text-slate-300 hover:bg-white/15 transition">
                        H₂O Molecule
                    </button>
                    <button type="button" onclick="setHydrationModel('crystal')" id="btn-crystal" class="px-3.5 py-1.5 rounded-xl font-bold bg-white/10 text-slate-300 hover:bg-white/15 transition">
                        Aqua Gyro
                    </button>
                    <button type="button" onclick="toggleAutoSpin()" id="btn-spin" class="px-3.5 py-1.5 rounded-xl font-bold bg-white/10 text-sky-300 hover:bg-white/15 border border-sky-400/20 transition flex items-center gap-1.5">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                        <span id="spin-label">Orbit: ON</span>
                    </button>
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="animate-float-slow relative w-full h-[430px] sm:h-[490px] rounded-3xl bg-gradient-to-b from-sky-500/15 via-blue-950/30 to-slate-950/90 border border-white/15 backdrop-blur-md overflow-hidden shadow-2xl shadow-sky-950/60">
                    <canvas id="hydration-stage"></canvas>

                    <div class="pointer-events-none absolute top-4 left-4 inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-950/75 border border-white/10 text-[11px] font-semibold text-sky-300">
                        <i data-lucide="move-3d" class="w-3.5 h-3.5"></i>
                        <span>Drag to Rotate &bull; Scroll to Zoom</span>
                    </div>

                    <div class="absolute bottom-4 inset-x-4 flex items-center justify-between bg-slate-950/85 backdrop-blur-md border border-white/10 px-4 py-3 rounded-2xl">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span class="text-xs font-semibold text-slate-200" id="model-label">3D Interactive Pure Water Droplet</span>
                        </div>
                        <button type="button" onclick="resetCamera3D()" class="px-3 py-1 rounded-lg text-xs font-semibold bg-white/10 text-slate-200 hover:bg-white/20 transition">
                            Reset View
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="purification" class="py-20 border-t border-white/10 bg-slate-900/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="max-w-2xl mb-12">
                <span class="text-xs font-bold uppercase tracking-wider text-sky-400">Water Quality</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight mt-1">Multi-Stage Filtration You Can Trust</h2>
                <p class="text-slate-400 text-sm sm:text-base mt-2">
                    Every gallon is sanitized, filtered, and quality-checked for clean, crisp everyday hydration.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="p-6 rounded-3xl bg-slate-900/90 border border-white/10 space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-sky-400/10 border border-sky-400/20 text-sky-400 flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white">Multi-Stage Purification</h3>
                    <p class="text-sm text-slate-400 leading-relaxed">
                        Sediment, carbon, and fine membrane filtration remove impurities while preserving clean, refreshing taste.
                    </p>
                </div>

                <div class="p-6 rounded-3xl bg-slate-900/90 border border-white/10 space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-sky-400/10 border border-sky-400/20 text-sky-400 flex items-center justify-center">
                        <i data-lucide="sparkles" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white">Sanitized Containers</h3>
                    <p class="text-sm text-slate-400 leading-relaxed">
                        Both Slim and Round gallon containers undergo thorough rinsing and sanitation prior to filling and sealing.
                    </p>
                </div>

                <div class="p-6 rounded-3xl bg-slate-900/90 border border-white/10 space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-sky-400/10 border border-sky-400/20 text-sky-400 flex items-center justify-center">
                        <i data-lucide="coins" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white">Exact COD Change Ready</h3>
                    <p class="text-sm text-slate-400 leading-relaxed">
                        Specify your bill denomination when ordering so riders arrive prepared with the exact change needed.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section id="containers" class="py-20 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
            <div class="space-y-5">
                <span class="text-xs font-bold uppercase tracking-wider text-sky-400">Container Variants</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Slim &amp; Round Gallons for Any Setup</h2>
                <p class="text-slate-400 text-sm sm:text-base leading-relaxed">
                    Whether you use a countertop dispenser, floor standing dispenser, or ceramic crock, order your preferred gallon format directly from your customer dashboard.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div class="p-5 rounded-2xl bg-white/5 border border-white/10">
                        <div class="text-xs font-bold uppercase tracking-wider text-indigo-300">Slim Gallon</div>
                        <div class="text-base font-bold text-white mt-1">Dispenser Friendly</div>
                        <p class="text-xs text-slate-400 mt-1.5">Compact profile designed for standard water dispensers and tight spaces.</p>
                    </div>
                    <div class="p-5 rounded-2xl bg-white/5 border border-white/10">
                        <div class="text-xs font-bold uppercase tracking-wider text-sky-300">Round Gallon</div>
                        <div class="text-base font-bold text-white mt-1">Classic Household Jug</div>
                        <p class="text-xs text-slate-400 mt-1.5">Sturdy round gallon format ideal for home kitchens, crocks, and bulk refills.</p>
                    </div>
                </div>
            </div>

            <div id="how-it-works" class="p-7 rounded-3xl bg-slate-900 border border-white/10 space-y-5">
                <div class="text-xs font-bold uppercase tracking-wider text-sky-400">Simple 3-Step Flow</div>
                <h3 class="text-2xl font-extrabold text-white">From Order to Doorstep</h3>
                <div class="space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="w-8 h-8 rounded-xl bg-sky-400 text-slate-950 font-extrabold text-xs flex items-center justify-center shrink-0">01</div>
                        <div>
                            <div class="font-bold text-sm text-white">Select Gallon &amp; Quantity</div>
                            <p class="text-xs text-slate-400 mt-0.5">Choose your water variant, gallon count, and optional cash bill for change.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-8 h-8 rounded-xl bg-sky-400/20 text-sky-300 border border-sky-400/30 font-extrabold text-xs flex items-center justify-center shrink-0">02</div>
                        <div>
                            <div class="font-bold text-sm text-white">Station Prepares &amp; Dispatches</div>
                            <p class="text-xs text-slate-400 mt-0.5">Station staff logs your booking and assigns a delivery rider to your Purok.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-8 h-8 rounded-xl bg-sky-400/20 text-sky-300 border border-sky-400/30 font-extrabold text-xs flex items-center justify-center shrink-0">03</div>
                        <div>
                            <div class="font-bold text-sm text-white">Track Status &amp; Pay on Delivery</div>
                            <p class="text-xs text-slate-400 mt-0.5">Follow your order progress online and settle Cash-on-Delivery upon arrival.</p>
                        </div>
                    </div>
                </div>
                <button type="button" onclick="openAuthModal('register')" class="w-full py-3 rounded-2xl bg-sky-400 hover:bg-sky-300 text-slate-950 font-extrabold text-sm transition">
                    Create Customer Account
                </button>
            </div>
        </div>
    </section>
</main>

<footer class="border-t border-white/10 py-7 text-center text-xs text-slate-500 bg-slate-950">
    Cherith Express (Rebledo's Corporation) &bull; Water Delivery Management System &bull; Toril, Babak, IGACOS
</footer>

<div id="authModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="authModalTitle"
     class="fixed inset-0 z-50 <?= $should_open_modal ? 'flex' : 'hidden' ?> items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md">

    <div class="animate-modal-in relative w-full max-w-[420px] bg-slate-900/95 text-slate-100 rounded-2xl p-7 shadow-2xl shadow-black/80 border border-white/10 max-h-[90vh] overflow-y-auto">
        <button type="button"
                onclick="closeAuthModal()"
                aria-label="Close modal"
                class="absolute top-5 right-5 w-8 h-8 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 flex items-center justify-center transition">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>

        <div class="mb-6 pr-8">
            <div class="inline-flex items-center gap-2 text-sky-400 text-xs font-semibold tracking-wide uppercase mb-2">
                <i data-lucide="droplets" class="w-3.5 h-3.5"></i>
                <span>Cherith Express</span>
            </div>
            <h2 id="authModalTitle" class="text-xl font-bold tracking-tight text-white">
                <?= $active_tab === 'register' ? 'Create account' : 'Welcome back' ?>
            </h2>
            <p id="authModalSubtitle" class="text-xs text-slate-400 mt-1">
                <?= $active_tab === 'register' ? 'Enter your delivery details to get started.' : 'Sign in to access your portal.' ?>
            </p>
        </div>

        <div class="flex border-b border-white/10 mb-6 gap-6">
            <button type="button" id="modalTabLogin" onclick="switchAuthTab('login')"
                    class="pb-2.5 text-xs font-semibold border-b-2 transition <?= $active_tab === 'login' ? 'border-sky-400 text-white' : 'border-transparent text-slate-500 hover:text-slate-300' ?>">
                Sign In
            </button>
            <button type="button" id="modalTabRegister" onclick="switchAuthTab('register')"
                    class="pb-2.5 text-xs font-semibold border-b-2 transition <?= $active_tab === 'register' ? 'border-sky-400 text-white' : 'border-transparent text-slate-500 hover:text-slate-300' ?>">
                Create Account
            </button>
        </div>

        <?php if ($error): ?>
            <div class="mb-5 px-3.5 py-2.5 rounded-xl bg-rose-500/10 border border-rose-500/25 text-rose-300 text-xs font-medium flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 text-rose-400"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="mb-5 px-3.5 py-2.5 rounded-xl bg-sky-500/10 border border-sky-400/25 text-sky-300 text-xs font-medium flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0 text-sky-400"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <form id="modalLoginForm" method="POST" class="space-y-4" style="display: <?= $active_tab === 'login' ? 'block' : 'none' ?>;">
            <input type="hidden" name="action" value="login">
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Portal</label>
                <select name="login_type" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-slate-100 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
                    <option value="staff">Station Personnel (Admin / Staff / Rider)</option>
                    <option value="customer">Customer Account</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Username</label>
                <input type="text" name="username" required placeholder="Enter username"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Password</label>
                <div class="relative">
                    <input type="password" id="loginPassword" name="password" required placeholder="••••••••"
                           class="w-full pl-3.5 pr-10 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
                    <button type="button"
                            onclick="togglePasswordVisibility('loginPassword', this)"
                            aria-label="Show password"
                            aria-pressed="false"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition">
                        <i data-lucide="eye" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 mt-1 rounded-xl bg-sky-400 hover:bg-sky-300 text-slate-950 font-bold text-sm transition flex items-center justify-center gap-2">
                <span>Sign In</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>

            <details class="pt-2 group">
                <summary class="text-[11px] font-medium text-slate-500 hover:text-slate-300 cursor-pointer list-none flex items-center justify-between">
                    <span>Demo credentials</span>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform group-open:rotate-180"></i>
                </summary>
                <div class="mt-2.5 p-3 rounded-xl bg-slate-950/70 border border-white/5 text-[11px] text-slate-400 space-y-1">
                    <div>Admin: <span class="text-sky-300 font-mono">admin_raiko / admin123</span></div>
                    <div>Staff: <span class="text-sky-300 font-mono">staff_marneil / staff123</span></div>
                    <div>Rider: <span class="text-sky-300 font-mono">rider_carlo / rider123</span></div>
                    <div>Customer: <span class="text-sky-300 font-mono">urstrulydawgs / pass1234</span></div>
                </div>
            </details>
        </form>

        <form id="modalRegisterForm" method="POST" onsubmit="return validateRegisterPasswords()" class="space-y-3.5" style="display: <?= $active_tab === 'register' ? 'block' : 'none' ?>;">
            <input type="hidden" name="action" value="register">
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Full Name</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($reg_full_name) ?>" required placeholder="Juan Dela Cruz"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Contact</label>
                    <input type="text" name="contact_number" value="<?= htmlspecialchars($reg_contact) ?>" required placeholder="09XX XXX XXXX"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Purok</label>
                    <input type="text" name="purok_address" value="<?= htmlspecialchars($reg_purok) ?>" required placeholder="Purok 5, Toril"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Nearest Landmark</label>
                    <input type="text" name="nearest_landmark" value="<?= htmlspecialchars($reg_landmark) ?>" required placeholder="Near Sari-Sari Store"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Username</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($reg_username) ?>" required placeholder="Choose username"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Password</label>
                    <div class="relative">
                        <input type="password" id="regPassword" name="password" minlength="6" required placeholder="••••••••" oninput="checkPasswordMatch()"
                               class="w-full pl-3.5 pr-10 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
                        <button type="button"
                                onclick="togglePasswordVisibility('regPassword', this)"
                                aria-label="Show password"
                                aria-pressed="false"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Confirm Password</label>
                    <div class="relative">
                        <input type="password" id="regConfirmPassword" name="confirm_password" minlength="6" required placeholder="••••••••" oninput="checkPasswordMatch()"
                               class="w-full pl-3.5 pr-10 py-2.5 rounded-xl bg-slate-950/80 border border-white/10 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:ring-1 focus:ring-sky-400/40 outline-none transition">
                        <button type="button"
                                onclick="togglePasswordVisibility('regConfirmPassword', this)"
                                aria-label="Show confirm password"
                                aria-pressed="false"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 text-[11px] min-h-[1rem]">
                <span class="text-slate-500">Min. 6 characters</span>
                <p id="passwordMatchHint" class="text-slate-400"></p>
            </div>
            <button type="submit" class="w-full py-2.5 mt-1 rounded-xl bg-sky-400 hover:bg-sky-300 text-slate-950 font-bold text-sm transition flex items-center justify-center gap-2">
                <span>Create Account</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </form>
    </div>
</div>

<script>
    lucide.createIcons();

    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input || !btn) return;

        const willShow = input.type === 'password';
        input.type = willShow ? 'text' : 'password';
        btn.setAttribute('aria-pressed', willShow ? 'true' : 'false');

        const baseLabel = inputId === 'regConfirmPassword' ? 'confirm password' : 'password';
        btn.setAttribute('aria-label', willShow ? `Hide ${baseLabel}` : `Show ${baseLabel}`);
        btn.classList.toggle('text-sky-400', willShow);
        btn.classList.toggle('text-slate-400', !willShow);

        btn.innerHTML = `<i data-lucide="${willShow ? 'eye-off' : 'eye'}" class="w-4 h-4"></i>`;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons({ nodes: [btn] });
        }
    }

    function checkPasswordMatch() {
        const pw = document.getElementById('regPassword');
        const cpw = document.getElementById('regConfirmPassword');
        const hint = document.getElementById('passwordMatchHint');
        if (!pw || !cpw || !hint) return;

        if (!cpw.value) {
            hint.innerText = '';
            hint.className = 'text-[11px] text-slate-400 min-h-[1rem]';
            cpw.setCustomValidity('');
            return;
        }

        if (pw.value !== cpw.value) {
            hint.innerText = 'Passwords do not match.';
            hint.className = 'text-[11px] font-medium text-rose-400 min-h-[1rem]';
            cpw.setCustomValidity('Passwords do not match.');
        } else {
            hint.innerText = 'Passwords match.';
            hint.className = 'text-[11px] font-medium text-emerald-400 min-h-[1rem]';
            cpw.setCustomValidity('');
        }
    }

    function validateRegisterPasswords() {
        const pw = document.getElementById('regPassword');
        const cpw = document.getElementById('regConfirmPassword');
        const hint = document.getElementById('passwordMatchHint');
        if (pw.value !== cpw.value) {
            hint.innerText = 'Passwords do not match. Please confirm your password.';
            hint.className = 'text-[11px] font-medium text-rose-400 min-h-[1rem]';
            cpw.focus();
            return false;
        }
        return true;
    }

    function openAuthModal(tab) {
        switchAuthTab(tab);
        const modal = document.getElementById('authModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function closeAuthModal() {
        const modal = document.getElementById('authModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    function switchAuthTab(tab) {
        document.getElementById('modalLoginForm').style.display = tab === 'login' ? 'block' : 'none';
        document.getElementById('modalRegisterForm').style.display = tab === 'register' ? 'block' : 'none';

        const loginBtn = document.getElementById('modalTabLogin');
        const regBtn = document.getElementById('modalTabRegister');
        const title = document.getElementById('authModalTitle');
        const sub = document.getElementById('authModalSubtitle');

        if (tab === 'login') {
            loginBtn.className = 'pb-2.5 text-xs font-semibold border-b-2 transition border-sky-400 text-white';
            regBtn.className = 'pb-2.5 text-xs font-semibold border-b-2 transition border-transparent text-slate-500 hover:text-slate-300';
            title.innerText = 'Welcome back';
            sub.innerText = 'Sign in to access your portal.';
        } else {
            regBtn.className = 'pb-2.5 text-xs font-semibold border-b-2 transition border-sky-400 text-white';
            loginBtn.className = 'pb-2.5 text-xs font-semibold border-b-2 transition border-transparent text-slate-500 hover:text-slate-300';
            title.innerText = 'Create account';
            sub.innerText = 'Enter your delivery details to get started.';
        }
    }

    document.getElementById('authModal').addEventListener('click', function(e) {
        if (e.target === this) closeAuthModal();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeAuthModal();
    });

    const canvas = document.getElementById('hydration-stage');
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(42, canvas.clientWidth / canvas.clientHeight, 0.1, 100);
    const defaultCamPos = new THREE.Vector3(0, 0.4, 5.2);
    camera.position.copy(defaultCamPos);

    scene.add(new THREE.AmbientLight(0xffffff, 0.8));
    const keyLight = new THREE.DirectionalLight(0x38bdf8, 1.8);
    keyLight.position.set(4, 6, 5);
    scene.add(keyLight);
    const rimLight = new THREE.DirectionalLight(0x818cf8, 1.2);
    rimLight.position.set(-4, -3, -4);
    scene.add(rimLight);
    const pointLight = new THREE.PointLight(0x22d3ee, 1.5, 10);
    pointLight.position.set(0, 1.5, 2);
    scene.add(pointLight);

    const particleCount = 110;
    const pPositions = new Float32Array(particleCount * 3);
    for (let i = 0; i < particleCount; i++) {
        pPositions[i * 3] = (Math.random() - 0.5) * 9;
        pPositions[i * 3 + 1] = (Math.random() - 0.5) * 7;
        pPositions[i * 3 + 2] = (Math.random() - 0.5) * 7;
    }
    const pGeo = new THREE.BufferGeometry();
    pGeo.setAttribute('position', new THREE.BufferAttribute(pPositions, 3));
    const pMat = new THREE.PointsMaterial({ color: 0x7dd3fc, size: 0.055, transparent: true, opacity: 0.75 });
    const particles = new THREE.Points(pGeo, pMat);
    scene.add(particles);

    const stageGroup = new THREE.Group();
    scene.add(stageGroup);

    const dropletGroup = new THREE.Group();
    const dropPoints = [];
    for (let i = 0; i <= 32; i++) {
        const t = i / 32;
        const angle = t * Math.PI;
        const r = Math.sin(angle) * Math.pow(1 - t, 0.42) * 1.18;
        const y = (t - 0.42) * 2.55;
        dropPoints.push(new THREE.Vector2(Math.max(0.001, r), y));
    }
    const dropGeo = new THREE.LatheGeometry(dropPoints, 48);
    const dropMat = new THREE.MeshPhysicalMaterial({
        color: 0x0ea5e9,
        emissive: 0x0369a1,
        emissiveIntensity: 0.25,
        roughness: 0.06,
        metalness: 0.05,
        transparent: true,
        opacity: 0.85,
        clearcoat: 1.0,
        clearcoatRoughness: 0.05
    });
    const mainDroplet = new THREE.Mesh(dropGeo, dropMat);

    const innerCore = new THREE.Mesh(
        new THREE.SphereGeometry(0.42, 32, 32),
        new THREE.MeshBasicMaterial({ color: 0xbae6fd, transparent: true, opacity: 0.55 })
    );
    innerCore.position.y = -0.35;

    const halo1 = new THREE.Mesh(
        new THREE.TorusGeometry(1.45, 0.025, 16, 64),
        new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.5 })
    );
    halo1.rotation.x = Math.PI / 2.6;

    const halo2 = new THREE.Mesh(
        new THREE.TorusGeometry(1.75, 0.018, 16, 64),
        new THREE.MeshBasicMaterial({ color: 0x22d3ee, transparent: true, opacity: 0.35 })
    );
    halo2.rotation.x = -Math.PI / 3;
    halo2.rotation.y = Math.PI / 5;

    dropletGroup.add(mainDroplet, innerCore, halo1, halo2);
    stageGroup.add(dropletGroup);

    const moleculeGroup = new THREE.Group();
    const oxygenMat = new THREE.MeshPhysicalMaterial({ color: 0x0284c7, roughness: 0.15, clearcoat: 1.0 });
    const hydrogenMat = new THREE.MeshPhysicalMaterial({ color: 0x7dd3fc, roughness: 0.12, clearcoat: 1.0 });
    const bondMat = new THREE.MeshStandardMaterial({ color: 0xe0f2fe, roughness: 0.25, metalness: 0.2 });

    const oxygenAtom = new THREE.Mesh(new THREE.SphereGeometry(0.72, 36, 36), oxygenMat);
    moleculeGroup.add(oxygenAtom);

    const halfAngle = (104.5 / 2) * (Math.PI / 180);
    const bondLen = 1.45;
    [-1, 1].forEach(dir => {
        const vx = Math.sin(halfAngle) * dir;
        const vy = -Math.cos(halfAngle);

        const hAtom = new THREE.Mesh(new THREE.SphereGeometry(0.42, 32, 32), hydrogenMat);
        hAtom.position.set(vx * bondLen, vy * bondLen, 0);
        moleculeGroup.add(hAtom);

        const bond = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, bondLen, 20), bondMat);
        bond.position.set(vx * (bondLen / 2), vy * (bondLen / 2), 0);
        bond.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), new THREE.Vector3(vx, vy, 0).normalize());
        moleculeGroup.add(bond);
    });

    const molOrbit = new THREE.Mesh(
        new THREE.TorusGeometry(2.05, 0.02, 16, 72),
        new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.45 })
    );
    molOrbit.rotation.x = Math.PI / 2.2;
    moleculeGroup.add(molOrbit);
    moleculeGroup.visible = false;
    stageGroup.add(moleculeGroup);

    const crystalGroup = new THREE.Group();
    const crystalCore = new THREE.Mesh(
        new THREE.IcosahedronGeometry(0.82, 1),
        new THREE.MeshPhysicalMaterial({
            color: 0x22d3ee,
            emissive: 0x0284c7,
            emissiveIntensity: 0.3,
            roughness: 0.1,
            transparent: true,
            opacity: 0.85,
            clearcoat: 1.0
        })
    );
    const wireShell = new THREE.Mesh(
        new THREE.IcosahedronGeometry(0.95, 1),
        new THREE.MeshBasicMaterial({ color: 0xbae6fd, wireframe: true, transparent: true, opacity: 0.35 })
    );
    const gyro1 = new THREE.Mesh(
        new THREE.TorusGeometry(1.35, 0.04, 16, 64),
        new THREE.MeshStandardMaterial({ color: 0x38bdf8, metalness: 0.3, roughness: 0.2 })
    );
    const gyro2 = new THREE.Mesh(
        new THREE.TorusGeometry(1.68, 0.035, 16, 64),
        new THREE.MeshStandardMaterial({ color: 0x60a5fa, metalness: 0.3, roughness: 0.2 })
    );
    gyro2.rotation.x = Math.PI / 2;
    const gyro3 = new THREE.Mesh(
        new THREE.TorusGeometry(1.98, 0.025, 16, 64),
        new THREE.MeshStandardMaterial({ color: 0x22d3ee, metalness: 0.3, roughness: 0.2 })
    );
    gyro3.rotation.y = Math.PI / 2;

    crystalGroup.add(crystalCore, wireShell, gyro1, gyro2, gyro3);
    crystalGroup.visible = false;
    stageGroup.add(crystalGroup);

    let activeModel = 'droplet';
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let autoSpin = !prefersReducedMotion;
    if (!autoSpin) {
        const spinLbl = document.getElementById('spin-label');
        if (spinLbl) spinLbl.innerText = 'Orbit: OFF';
    }

    function setHydrationModel(mode) {
        activeModel = mode;
        dropletGroup.visible = (mode === 'droplet');
        moleculeGroup.visible = (mode === 'molecule');
        crystalGroup.visible = (mode === 'crystal');

        const labels = {
            droplet: '3D Interactive Pure Water Droplet',
            molecule: '3D H₂O Molecular Hydration Structure',
            crystal: '3D Aqua Gyro Filtration Core'
        };
        document.getElementById('model-label').innerText = labels[mode];

        ['droplet', 'molecule', 'crystal'].forEach(m => {
            const btn = document.getElementById('btn-' + m);
            btn.className = (m === mode)
                ? 'px-3.5 py-1.5 rounded-xl font-bold bg-sky-400 text-slate-950 transition'
                : 'px-3.5 py-1.5 rounded-xl font-bold bg-white/10 text-slate-300 hover:bg-white/15 transition';
        });
    }

    function toggleAutoSpin() {
        autoSpin = !autoSpin;
        document.getElementById('spin-label').innerText = autoSpin ? 'Orbit: ON' : 'Orbit: OFF';
    }

    function resetCamera3D() {
        camera.position.copy(defaultCamPos);
        stageGroup.rotation.set(0, 0, 0);
    }

    let isDragging = false, prevX = 0, prevY = 0;
    canvas.addEventListener('pointerdown', e => { isDragging = true; prevX = e.clientX; prevY = e.clientY; });
    window.addEventListener('pointerup', () => isDragging = false);
    window.addEventListener('pointermove', e => {
        if (!isDragging) return;
        stageGroup.rotation.y += (e.clientX - prevX) * 0.012;
        stageGroup.rotation.x += (e.clientY - prevY) * 0.006;
        prevX = e.clientX; prevY = e.clientY;
    });
    canvas.addEventListener('wheel', e => {
        e.preventDefault();
        camera.position.z = Math.max(3.0, Math.min(8.5, camera.position.z + e.deltaY * 0.002));
    }, { passive: false });

    function resizeRenderer() {
        const w = canvas.clientWidth, h = canvas.clientHeight;
        if (canvas.width !== w || canvas.height !== h) {
            renderer.setSize(w, h, false);
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
        }
    }

    let t = 0;
    function animate() {
        requestAnimationFrame(animate);
        resizeRenderer();
        t += 0.02;

        if (!isDragging && autoSpin) {
            stageGroup.rotation.y += 0.009;
        }
        stageGroup.position.y = Math.sin(t * 1.4) * 0.09;
        particles.rotation.y += 0.0015;

        halo1.rotation.z += 0.012;
        halo2.rotation.z -= 0.009;
        molOrbit.rotation.z += 0.015;
        gyro1.rotation.x += 0.014;
        gyro2.rotation.y += 0.018;
        gyro3.rotation.z += 0.012;
        wireShell.rotation.y -= 0.008;

        renderer.render(scene, camera);
    }
    animate();
</script>
</body>
</html>
