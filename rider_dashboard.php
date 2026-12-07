<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if ($role !== 'Delivery Rider') {
    header("Location: admin_dashboard.php");
    exit;
}

$rider_id = $_SESSION['user_id'];
$msg = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_delivery'])) {
    $delivery_id = (int)$_POST['delivery_id'];
    $cash_collected = (float)$_POST['cash_collected'];

    $stmt = $pdo->prepare("CALL txn_complete_delivery_remittance(?, ?, @out_msg)");
    $stmt->execute([$delivery_id, $cash_collected]);
    $stmt->closeCursor();

    $out = $pdo->query("SELECT @out_msg AS msg")->fetch();
    $msg = $out['msg'];
    $msg_type = strpos($msg, 'COMMITTED') !== false ? 'success' : 'danger';
}

$remit_stmt = $pdo->prepare("SELECT fn_get_rider_daily_remittance(?, CURDATE())");
$remit_stmt->execute([$rider_id]);
$today_remittance = $remit_stmt->fetchColumn();

$tasks_stmt = $pdo->prepare("
    SELECT rl.delivery_id, rl.order_id, rl.status, rl.cash_collected, rl.delivery_time,
           o.total_amount, fn_calculate_rider_change(o.order_id) AS change_to_bring,
           c.full_name AS customer_name, c.contact_number, c.purok_address, c.nearest_landmark,
           p.product_name, p.container_type, od.quantity
    FROM rider_logistics rl
    JOIN `order` o ON rl.order_id = o.order_id
    JOIN customer c ON o.customer_id = c.customer_id
    LEFT JOIN order_detail od ON o.order_id = od.order_id
    LEFT JOIN product p ON od.product_id = p.product_id
    WHERE rl.staff_id = ?
    ORDER BY FIELD(rl.status, 'Out for Delivery', 'Pending', 'Completed'), rl.delivery_id DESC
");
$tasks_stmt->execute([$rider_id]);
$tasks = $tasks_stmt->fetchAll();
$active_tasks = array_filter($tasks, fn($t) => $t['status'] !== 'Completed');
?>

<div class="max-w-xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Rider Logistics & Delivery Manifest</h1>
        <p class="text-sm text-slate-500">Active delivery routes and Cash-on-Delivery remittance</p>
    </div>

    <?php if ($msg): ?>
        <div class="mb-5 p-4 rounded-2xl border text-sm font-medium flex items-center gap-2.5 <?= $msg_type==='success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
            <i data-lucide="<?= $msg_type==='success' ? 'check-circle-2' : 'alert-triangle' ?>" class="w-5 h-5 shrink-0"></i>
            <span><?= htmlspecialchars($msg) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-500 mb-1">
                <i data-lucide="package" class="w-4 h-4 text-blue-600"></i>
                <span>Active Tasks</span>
            </div>
            <div class="text-3xl font-extrabold text-blue-600"><?= count($active_tasks) ?></div>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-500 mb-1">
                <i data-lucide="wallet" class="w-4 h-4 text-emerald-600"></i>
                <span>Total Remittance Today</span>
            </div>
            <div class="text-3xl font-extrabold text-emerald-600">₱<?= number_format($today_remittance, 2) ?></div>
        </div>
    </div>

    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-3">Active Deliveries</h3>

    <?php if (empty($active_tasks)): ?>
        <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-slate-500 text-sm">
            No active deliveries assigned right now.
        </div>
    <?php endif; ?>

    <?php foreach ($active_tasks as $t): ?>
    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm mb-4">
        <div class="flex items-start justify-between mb-3">
            <div>
                <div class="font-extrabold text-lg text-slate-900"><?= htmlspecialchars($t['customer_name']) ?></div>
                <div class="text-xs font-bold text-blue-600 mt-0.5">
                    <?= (int)$t['quantity'] ?> <?= htmlspecialchars($t['container_type']) ?> &mdash; ₱<?= number_format($t['total_amount'], 2) ?>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700">
                <?= htmlspecialchars($t['status']) ?>
            </span>
        </div>

        <div class="bg-slate-50 rounded-2xl p-4 text-xs space-y-2 mb-4 text-slate-700">
            <div class="flex items-center gap-2">
                <i data-lucide="map-pin" class="w-4 h-4 text-blue-600 shrink-0"></i>
                <span><strong>Purok Address:</strong> <?= htmlspecialchars($t['purok_address']) ?></span>
            </div>
            <div class="flex items-center gap-2">
                <i data-lucide="landmark" class="w-4 h-4 text-indigo-600 shrink-0"></i>
                <span><strong>Nearest Landmark:</strong> <?= htmlspecialchars($t['nearest_landmark']) ?></span>
            </div>
            <div class="flex items-center gap-2">
                <i data-lucide="phone" class="w-4 h-4 text-slate-600 shrink-0"></i>
                <span><strong>Contact:</strong> <?= htmlspecialchars($t['contact_number']) ?></span>
            </div>
            <div class="flex items-center gap-2 text-amber-700 font-bold">
                <i data-lucide="coins" class="w-4 h-4 text-amber-600 shrink-0"></i>
                <span>Change to Prepare: ₱<?= number_format($t['change_to_bring'], 2) ?></span>
            </div>
        </div>

        <form method="POST" class="space-y-3">
            <input type="hidden" name="delivery_id" value="<?= $t['delivery_id'] ?>">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Actual Cash Collected (₱)</label>
                <input type="number" step="0.01" name="cash_collected" value="<?= $t['total_amount'] ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold focus:border-emerald-500 outline-none">
            </div>
            <button type="submit" name="complete_delivery" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md shadow-emerald-600/20 flex items-center justify-center gap-2 transition">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                <span>Stamp Delivery Time & Complete Delivery</span>
            </button>
        </form>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
