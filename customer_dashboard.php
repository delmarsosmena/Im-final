<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if ($role !== 'Customer') {
    header("Location: admin_dashboard.php");
    exit;
}

$customer_id = $_SESSION['user_id'];
$msg = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    $change_for = $_POST['change_required_for'] !== '' ? (float)$_POST['change_required_for'] : null;

    $staff_stmt = $pdo->query("SELECT staff_id FROM staff WHERE role IN ('Station Staff', 'Administrator') ORDER BY staff_id ASC LIMIT 1");
    $staff_id = (int)$staff_stmt->fetchColumn();

    $stmt = $pdo->prepare("CALL sp_create_customer_booking(?, ?, ?, ?, ?)");
    $stmt->execute([$customer_id, $staff_id, $product_id, $quantity, $change_for]);
    $res = $stmt->fetch();
    $stmt->closeCursor();

    $msg = $res['transaction_result'];
    if ($res['generated_order_id']) {
        $msg .= " (Order #" . str_pad($res['generated_order_id'], 4, '0', STR_PAD_LEFT) . ")";
        $msg_type = 'success';
    } else {
        $msg_type = 'danger';
    }
}

$cust_stmt = $pdo->prepare("SELECT purok_address, nearest_landmark, contact_number FROM customer WHERE customer_id = ?");
$cust_stmt->execute([$customer_id]);
$cust_info = $cust_stmt->fetch() ?: ['purok_address' => 'Toril, Babak', 'nearest_landmark' => 'Not set', 'contact_number' => ''];

$products = $pdo->query("SELECT * FROM product ORDER BY product_id")->fetchAll();

$orders_stmt = $pdo->prepare("
    SELECT o.order_id, o.order_date, o.total_amount, o.order_status, o.change_required_for,
           fn_calculate_rider_change(o.order_id) AS expected_change,
           p.product_name, p.container_type, od.quantity
    FROM `order` o
    LEFT JOIN order_detail od ON o.order_id = od.order_id
    LEFT JOIN product p ON od.product_id = p.product_id
    WHERE o.customer_id = ?
    ORDER BY o.order_id DESC
");
$orders_stmt->execute([$customer_id]);
$my_orders = $orders_stmt->fetchAll();
$latest_order = $my_orders[0] ?? null;

$total_orders_count = count($my_orders);
$total_gallons_ordered = array_sum(array_map(fn($o) => (int)($o['quantity'] ?? 0), $my_orders));

function statusBadgeStyle($status) {
    return match($status) {
        'Delivered', 'Completed' => ['bg' => 'bg-emerald-500/15 text-emerald-300 border-emerald-400/30', 'dot' => 'bg-emerald-500'],
        'Out for Delivery' => ['bg' => 'bg-sky-500/15 text-sky-300 border-sky-400/30', 'dot' => 'bg-sky-500 animate-ping'],
        'Processing' => ['bg' => 'bg-blue-500/15 text-blue-300 border-blue-400/30', 'dot' => 'bg-blue-500'],
        'Cancelled', 'Failed' => ['bg' => 'bg-rose-500/15 text-rose-300 border-rose-400/30', 'dot' => 'bg-rose-500'],
        default => ['bg' => 'bg-amber-500/15 text-amber-300 border-amber-400/30', 'dot' => 'bg-amber-500'],
    };
}

function trackerStepIndex($status) {
    return match($status) {
        'Pending' => 1,
        'Processing' => 2,
        'Out for Delivery' => 3,
        'Delivered', 'Completed' => 4,
        default => 0,
    };
}
?>

<div class="max-w-7xl mx-auto space-y-6 pb-8">

    <div class="relative overflow-hidden rounded-3xl bg-slate-900/80 backdrop-blur-xl text-white p-6 sm:p-8 shadow-2xl shadow-black/40 border border-white/10">
        <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-sky-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 w-64 h-64 rounded-full bg-blue-600/20 blur-3xl"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-400/10 border border-sky-400/20 text-sky-300 text-xs font-semibold">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                    <span><?= htmlspecialchars($cust_info['purok_address']) ?> &bull; <?= htmlspecialchars($cust_info['nearest_landmark']) ?></span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    Welcome back, <span class="text-sky-400"><?= htmlspecialchars(explode(' ', $full_name)[0]) ?></span>
                </h1>
                <p class="text-sm text-slate-400 max-w-lg">
                    Schedule a purified water refill in seconds and track your rider straight to your doorstep.
                </p>
            </div>

            <div class="flex flex-wrap sm:flex-nowrap items-center gap-3">
                <div class="flex-1 sm:flex-none bg-white/5 border border-white/10 backdrop-blur-md rounded-2xl px-4 py-3 min-w-[130px]">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Orders</div>
                    <div class="text-2xl font-extrabold text-white mt-0.5"><?= $total_orders_count ?></div>
                </div>
                <div class="flex-1 sm:flex-none bg-white/5 border border-white/10 backdrop-blur-md rounded-2xl px-4 py-3 min-w-[130px]">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Gallons Refilled</div>
                    <div class="text-2xl font-extrabold text-sky-400 mt-0.5"><?= $total_gallons_ordered ?></div>
                </div>
                <a href="customer_profile.php" class="bg-white/10 hover:bg-white/15 border border-white/10 rounded-2xl px-4 py-3 text-xs font-semibold text-slate-200 transition flex items-center gap-2">
                    <i data-lucide="settings-2" class="w-4 h-4 text-sky-400"></i>
                    <span>Address</span>
                </a>
            </div>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="p-4 rounded-2xl border text-sm font-medium flex items-center gap-3 shadow-sm <?= $msg_type==='success' ? 'bg-emerald-500/10 border-emerald-400/30 text-emerald-300' : 'bg-rose-500/10 border-rose-400/30 text-rose-300' ?>">
            <i data-lucide="<?= $msg_type==='success' ? 'check-circle-2' : 'alert-circle' ?>" class="w-5 h-5 shrink-0"></i>
            <span><?= htmlspecialchars($msg) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($latest_order):
        $step = trackerStepIndex($latest_order['order_status']);
        $badge = statusBadgeStyle($latest_order['order_status']);
        $steps = [
            1 => ['label' => 'Order Placed', 'icon' => 'clipboard-check'],
            2 => ['label' => 'Preparing', 'icon' => 'droplets'],
            3 => ['label' => 'Out for Delivery', 'icon' => 'bike'],
            4 => ['label' => 'Delivered', 'icon' => 'package-check'],
        ];
    ?>
    <div class="bg-slate-900/80 backdrop-blur-xl border border-white/10 rounded-3xl p-6 shadow-xl shadow-black/30">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-white/10">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-2xl bg-sky-500/15 border border-sky-400/25 text-sky-400 flex items-center justify-center">
                    <i data-lucide="navigation" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Latest Order</span>
                        <span class="text-xs font-mono font-bold text-sky-300">#<?= str_pad($latest_order['order_id'], 4, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    <div class="text-base font-bold text-white mt-0.5">
                        <?= (int)$latest_order['quantity'] ?> &times; <?= htmlspecialchars($latest_order['product_name']) ?>
                        <span class="text-slate-400 font-normal">(<?= htmlspecialchars($latest_order['container_type']) ?>)</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <div class="text-[11px] font-semibold uppercase text-slate-400">Amount Due (COD)</div>
                    <div class="text-base font-extrabold text-white">₱<?= number_format($latest_order['total_amount'], 2) ?></div>
                    <div class="text-[10px] text-slate-500">Checked <?= date('g:i A') ?></div>
                </div>
                <button type="button" onclick="window.location.reload()" title="Refresh status" aria-label="Refresh status" class="p-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-slate-300 hover:text-white transition">
                    <i data-lucide="rotate-cw" class="w-4 h-4"></i>
                </button>
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold border <?= $badge['bg'] ?>">
                    <span class="w-2 h-2 rounded-full <?= $badge['dot'] ?>"></span>
                    <span><?= htmlspecialchars($latest_order['order_status']) ?></span>
                </span>
            </div>
        </div>

        <?php if ($step > 0): ?>
        <div class="pt-5 grid grid-cols-2 sm:grid-cols-4 gap-3">
            <?php foreach ($steps as $idx => $s):
                $done = $idx <= $step;
                $current = $idx === $step;
            ?>
            <div class="flex items-center gap-3 p-3 rounded-2xl border transition <?= $current ? 'bg-sky-500/15 border-sky-400/35' : ($done ? 'bg-white/5 border-white/10' : 'bg-slate-950/50 border-white/5 opacity-55') ?>">
                <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 <?= $done ? 'bg-sky-500 text-white shadow-sm shadow-sky-500/30' : 'bg-white/10 text-slate-400' ?>">
                    <i data-lucide="<?= $s['icon'] ?>" class="w-4 h-4"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[10px] font-bold uppercase tracking-wider <?= $done ? 'text-sky-600' : 'text-slate-400' ?>">Step 0<?= $idx ?></div>
                    <div class="text-xs font-bold text-slate-100 truncate"><?= $s['label'] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="orderBuilderForm" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <div class="lg:col-span-7 bg-slate-900/80 backdrop-blur-xl border border-white/10 rounded-3xl p-6 sm:p-7 shadow-xl shadow-black/30 space-y-6">
            <div>
                <h2 class="text-lg font-extrabold text-white tracking-tight">1. Choose Water &amp; Container</h2>
                <p class="text-xs text-slate-400 mt-0.5">Select your purified water gallon variant</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <?php foreach ($products as $idx => $p):
                    $isSlim = strtolower($p['container_type']) === 'slim';
                ?>
                <label class="group relative flex flex-col justify-between p-4 rounded-2xl border border-white/10 bg-slate-950/60 hover:border-sky-400/50 has-[:checked]:border-sky-400 has-[:checked]:bg-sky-500/15 cursor-pointer transition">
                    <input type="radio"
                           name="product_id"
                           value="<?= $p['product_id'] ?>"
                           data-name="<?= htmlspecialchars($p['product_name']) ?>"
                           data-type="<?= htmlspecialchars($p['container_type']) ?>"
                           data-price="<?= (float)$p['price'] ?>"
                           data-stock="<?= (int)$p['stock_quantity'] ?>"
                           <?= $idx === 0 ? 'checked' : '' ?>
                           required
                           onchange="recalcOrderSummary()"
                           class="sr-only">

                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center <?= $isSlim ? 'bg-indigo-500/15 text-indigo-300' : 'bg-sky-500/15 text-sky-300' ?>">
                            <i data-lucide="droplet" class="w-5 h-5"></i>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $isSlim ? 'bg-indigo-500/20 text-indigo-200' : 'bg-sky-500/20 text-sky-200' ?>">
                            <?= htmlspecialchars($p['container_type']) ?>
                        </span>
                    </div>

                    <div>
                        <div class="font-bold text-white text-sm leading-snug"><?= htmlspecialchars($p['product_name']) ?></div>
                        <div class="flex items-baseline justify-between mt-2 pt-2 border-t border-white/10">
                            <span class="text-lg font-extrabold text-white">₱<?= number_format($p['price'], 2) ?></span>
                            <span class="text-[11px] font-semibold <?= $p['stock_quantity'] > 10 ? 'text-emerald-400' : 'text-amber-400' ?>">
                                <?= $p['stock_quantity'] ?> in stock
                            </span>
                        </div>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>

            <div class="pt-2 border-t border-slate-100 space-y-5">
                <div>
                    <h2 class="text-lg font-extrabold text-white tracking-tight">2. Quantity &amp; Cash-on-Delivery</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Specify gallon count and bill denomination if change is needed</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Quantity (Gallons)</label>
                            <span id="stockWarning" class="hidden text-[11px] font-semibold text-amber-300">Exceeds stock</span>
                        </div>
                        <div class="flex items-center rounded-2xl border border-white/10 bg-slate-950/80 p-1">
                            <button type="button" onclick="adjustQty(-1)" class="w-10 h-10 rounded-xl bg-white/10 border border-white/10 text-white hover:bg-white/20 font-bold flex items-center justify-center transition">
                                <i data-lucide="minus" class="w-4 h-4"></i>
                            </button>
                            <input type="number" id="qtyInput" name="quantity" min="1" value="2" required oninput="recalcOrderSummary()"
                                   class="w-full text-center bg-transparent font-extrabold text-base text-white outline-none">
                            <button type="button" onclick="adjustQty(1)" class="w-10 h-10 rounded-xl bg-white/10 border border-white/10 text-white hover:bg-white/20 font-bold flex items-center justify-center transition">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                            </button>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            <?php foreach ([1, 2, 3, 5, 10] as $presetQty): ?>
                                <button type="button" onclick="setQty(<?= $presetQty ?>)" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-slate-200 transition"><?= $presetQty ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">Pay With Bill (Optional)</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">₱</span>
                            <input type="number" step="0.01" id="billInput" name="change_required_for" placeholder="Exact cash" oninput="recalcOrderSummary()"
                                   class="w-full pl-8 pr-3.5 py-2.5 rounded-2xl border border-white/10 bg-slate-950/80 text-sm font-bold text-white placeholder-slate-500 focus:border-sky-400 outline-none transition">
                        </div>
                        <div class="flex items-center gap-1.5 mt-2">
                            <button type="button" onclick="setBill('')" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-slate-200 transition">Exact</button>
                            <button type="button" onclick="setBill(100)" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-slate-200 transition">₱100</button>
                            <button type="button" onclick="setBill(500)" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-slate-200 transition">₱500</button>
                            <button type="button" onclick="setBill(1000)" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-slate-200 transition">₱1,000</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 bg-slate-900/85 backdrop-blur-xl text-white rounded-3xl p-6 sm:p-7 shadow-2xl shadow-black/40 border border-white/15 space-y-5 lg:sticky lg:top-8">
            <div class="flex items-center justify-between border-b border-white/10 pb-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-sky-400">Order Summary</span>
                    <h3 class="text-lg font-extrabold text-white mt-0.5">Cash on Delivery</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-sky-400/10 border border-sky-400/20 text-sky-400 flex items-center justify-center">
                    <i data-lucide="receipt" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="space-y-3 text-sm">
                <div class="flex items-center justify-between text-slate-300">
                    <span>Selected Item</span>
                    <span id="sumProductName" class="font-bold text-white text-right">—</span>
                </div>
                <div class="flex items-center justify-between text-slate-300">
                    <span>Container Variant</span>
                    <span id="sumContainerType" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-sky-400/15 text-sky-300">—</span>
                </div>
                <div class="flex items-center justify-between text-slate-300">
                    <span>Unit Price &times; Qty</span>
                    <span id="sumBreakdown" class="font-semibold text-slate-200">₱0.00 &times; 2</span>
                </div>
                <div class="flex items-center justify-between text-slate-300">
                    <span>Delivery Fee</span>
                    <span class="font-bold text-emerald-400">FREE</span>
                </div>
            </div>

            <div class="border-t border-white/10 pt-4 space-y-2">
                <div class="flex items-baseline justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Payable</span>
                    <span id="sumTotal" class="text-3xl font-extrabold text-white">₱0.00</span>
                </div>
                <div class="flex items-center justify-between text-xs pt-1">
                    <span class="text-slate-400">Rider Change to Bring</span>
                    <span id="sumChange" class="font-bold text-sky-300">Exact Cash (₱0.00)</span>
                </div>
            </div>

            <button type="submit" name="place_order" class="w-full py-3.5 rounded-2xl bg-sky-400 hover:bg-sky-300 text-slate-950 font-extrabold text-sm shadow-lg shadow-sky-500/20 flex items-center justify-center gap-2 transition">
                <span>Confirm &amp; Place Order</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>

            <p class="text-[11px] text-center text-slate-400">
                Delivering to <strong class="text-slate-200"><?= htmlspecialchars($cust_info['purok_address']) ?></strong>
            </p>
        </div>
    </form>

    <div class="bg-slate-900/80 backdrop-blur-xl border border-white/10 rounded-3xl p-6 sm:p-7 shadow-xl shadow-black/30 overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
            <div>
                <h3 class="text-lg font-extrabold text-white tracking-tight">Order History</h3>
                <p class="text-xs text-slate-500">Past and active refills with automatic change computation</p>
            </div>
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 bg-white/10 border border-white/10 px-3 py-1.5 rounded-full w-fit">
                <i data-lucide="history" class="w-3.5 h-3.5 text-sky-600"></i>
                <span><?= $total_orders_count ?> total records</span>
            </span>
        </div>

        <?php if (empty($my_orders)): ?>
            <div class="py-12 text-center border-2 border-dashed border-white/15 rounded-2xl">
                <div class="w-12 h-12 rounded-2xl bg-sky-500/15 text-sky-300 mx-auto mb-3 flex items-center justify-center">
                    <i data-lucide="droplets" class="w-6 h-6"></i>
                </div>
                <div class="text-sm font-bold text-white">No orders yet</div>
                <p class="text-xs text-slate-500 mt-1">Select a water gallon above to place your first delivery order.</p>
            </div>
        <?php else: ?>
        <!-- Mobile Stacked Cards -->
        <div class="md:hidden space-y-3">
            <?php foreach ($my_orders as $o):
                $badge = statusBadgeStyle($o['order_status']);
                $isSlim = strtolower($o['container_type'] ?? '') === 'slim';
            ?>
            <div class="p-4 rounded-2xl bg-slate-950/70 border border-white/10 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-bold text-sky-300">#<?= str_pad($o['order_id'], 4, '0', STR_PAD_LEFT) ?></span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border <?= $badge['bg'] ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= $badge['dot'] ?>"></span>
                        <span><?= htmlspecialchars($o['order_status']) ?></span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <div>
                        <div class="text-sm font-bold text-white"><?= (int)$o['quantity'] ?> &times; <?= htmlspecialchars($o['product_name']) ?></div>
                        <div class="text-[11px] text-slate-400"><?= htmlspecialchars($o['container_type']) ?> Gallon &bull; <?= htmlspecialchars($o['order_date']) ?></div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-extrabold text-white">₱<?= number_format($o['total_amount'], 2) ?></div>
                        <div class="text-[11px] text-sky-300 font-semibold">
                            <?php if ($o['change_required_for']): ?>
                                Change: ₱<?= number_format($o['expected_change'], 2) ?>
                            <?php else: ?>
                                Exact Cash
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-white/10 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-slate-950/70">
                        <th class="py-3.5 px-4 rounded-tl-xl">Order</th>
                        <th class="py-3.5 px-4">Date</th>
                        <th class="py-3.5 px-4">Item &amp; Variant</th>
                        <th class="py-3.5 px-4">Qty</th>
                        <th class="py-3.5 px-4">Total</th>
                        <th class="py-3.5 px-4">COD Payment</th>
                        <th class="py-3.5 px-4 rounded-tr-xl">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    <?php foreach ($my_orders as $o):
                        $badge = statusBadgeStyle($o['order_status']);
                        $isSlim = strtolower($o['container_type'] ?? '') === 'slim';
                    ?>
                    <tr class="hover:bg-white/5 transition">
                        <td class="py-4 px-4 font-mono font-bold text-sky-300">#<?= str_pad($o['order_id'], 4, '0', STR_PAD_LEFT) ?></td>
                        <td class="py-4 px-4 text-xs font-medium text-slate-500"><?= htmlspecialchars($o['order_date']) ?></td>
                        <td class="py-4 px-4">
                            <div class="font-bold text-slate-100"><?= htmlspecialchars($o['product_name']) ?></div>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md text-[11px] font-semibold <?= $isSlim ? 'bg-indigo-50 text-indigo-700' : 'bg-sky-50 text-sky-700' ?>">
                                <?= htmlspecialchars($o['container_type']) ?> Gallon
                            </span>
                        </td>
                        <td class="py-4 px-4 font-bold text-slate-100"><?= (int)$o['quantity'] ?></td>
                        <td class="py-4 px-4 font-extrabold text-white">₱<?= number_format($o['total_amount'], 2) ?></td>
                        <td class="py-4 px-4 text-xs">
                            <?php if ($o['change_required_for']): ?>
                                <div class="font-semibold text-slate-200">Bill ₱<?= number_format($o['change_required_for'], 0) ?></div>
                                <div class="text-sky-400 font-bold">Change: ₱<?= number_format($o['expected_change'], 2) ?></div>
                            <?php else: ?>
                                <span class="text-slate-400 font-medium">Exact Cash</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-4">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border <?= $badge['bg'] ?>">
                                <span class="w-1.5 h-1.5 rounded-full <?= $badge['dot'] ?>"></span>
                                <span><?= htmlspecialchars($o['order_status']) ?></span>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function setQty(val) {
        const input = document.getElementById('qtyInput');
        input.value = Math.max(1, parseInt(val || '1', 10));
        recalcOrderSummary();
    }

    function adjustQty(delta) {
        const input = document.getElementById('qtyInput');
        const current = parseInt(input.value || '1', 10);
        input.value = Math.max(1, current + delta);
        recalcOrderSummary();
    }

    function setBill(amount) {
        document.getElementById('billInput').value = amount;
        recalcOrderSummary();
    }

    function recalcOrderSummary() {
        const selected = document.querySelector('input[name="product_id"]:checked');
        const qty = Math.max(1, parseInt(document.getElementById('qtyInput').value || '1', 10));
        const billRaw = document.getElementById('billInput').value;
        const bill = billRaw !== '' ? parseFloat(billRaw) : 0;

        if (!selected) return;

        const name = selected.dataset.name;
        const type = selected.dataset.type;
        const price = parseFloat(selected.dataset.price || '0');
        const stock = parseInt(selected.dataset.stock || '0', 10);
        const total = price * qty;

        const stockWarn = document.getElementById('stockWarning');
        if (stockWarn) {
            if (stock > 0 && qty > stock) {
                stockWarn.innerText = 'Only ' + stock + ' available';
                stockWarn.classList.remove('hidden');
            } else {
                stockWarn.classList.add('hidden');
            }
        }

        document.getElementById('sumProductName').innerText = name;
        document.getElementById('sumContainerType').innerText = type + ' Gallon';
        document.getElementById('sumBreakdown').innerText = '₱' + price.toFixed(2) + ' × ' + qty;
        document.getElementById('sumTotal').innerText = '₱' + total.toFixed(2);

        const changeEl = document.getElementById('sumChange');
        if (billRaw === '' || bill <= 0) {
            changeEl.innerText = 'Exact Cash (₱0.00)';
            changeEl.className = 'font-bold text-sky-300';
        } else if (bill < total) {
            changeEl.innerText = 'Bill is less than total';
            changeEl.className = 'font-bold text-rose-400';
        } else {
            const change = bill - total;
            changeEl.innerText = '₱' + change.toFixed(2) + ' (from ₱' + bill.toFixed(0) + ')';
            changeEl.className = 'font-bold text-emerald-400';
        }
    }

    recalcOrderSummary();
</script>

<?php require_once 'includes/footer.php'; ?>
