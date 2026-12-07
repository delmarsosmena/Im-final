<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if (!in_array($role, ['Administrator', 'Station Staff', 'Manager'])) {
    header("Location: index.php");
    exit;
}

$msg = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role !== 'Manager') {
    if (isset($_POST['create_order'])) {
        $cust_id = (int)$_POST['customer_id'];
        $prod_id = (int)$_POST['product_id'];
        $qty = (int)$_POST['quantity'];
        $change_for = $_POST['change_required_for'] !== '' ? (float)$_POST['change_required_for'] : null;

        $stmt = $pdo->prepare("CALL sp_create_customer_booking(?, ?, ?, ?, ?)");
        $stmt->execute([$cust_id, $_SESSION['user_id'], $prod_id, $qty, $change_for]);
        $res = $stmt->fetch();
        $stmt->closeCursor();

        $msg = $res['transaction_result'];
        $msg_type = $res['generated_order_id'] ? 'success' : 'danger';
    }

    if (isset($_POST['dispatch_rider'])) {
        $order_id = (int)$_POST['order_id'];
        $rider_id = (int)$_POST['rider_id'];

        $stmt = $pdo->prepare("CALL txn_dispatch_rider_order(?, ?, @out_msg)");
        $stmt->execute([$order_id, $rider_id]);
        $stmt->closeCursor();

        $out = $pdo->query("SELECT @out_msg AS msg")->fetch();
        $msg = $out['msg'];
        $msg_type = strpos($msg, 'COMMITTED') !== false ? 'success' : 'danger';
    }

    if (isset($_POST['delete_order'])) {
        $del_id = (int)$_POST['delete_order_id'];
        $stmt = $pdo->prepare("DELETE FROM `order` WHERE order_id = ?");
        $stmt->execute([$del_id]);
        $msg = "Order #" . str_pad($del_id, 4, '0', STR_PAD_LEFT) . " deleted (cascaded to order_detail & rider_logistics).";
    }
}

$pending_count = $pdo->query("SELECT COUNT(*) FROM `order` WHERE order_status = 'Pending'")->fetchColumn();
$transit_count = $pdo->query("SELECT COUNT(*) FROM `order` WHERE order_status = 'Out for Delivery'")->fetchColumn();
$total_stock   = $pdo->query("SELECT IFNULL(SUM(stock_quantity),0) FROM product")->fetchColumn();

$customers = $pdo->query("SELECT customer_id, full_name, purok_address FROM customer ORDER BY full_name")->fetchAll();
$products  = $pdo->query("SELECT * FROM product ORDER BY product_id")->fetchAll();
$riders    = $pdo->query("SELECT staff_id, full_name FROM staff WHERE role = 'Delivery Rider'")->fetchAll();

$orders = $pdo->query("
    SELECT o.*, c.full_name AS customer_name, c.purok_address, c.nearest_landmark,
           p.product_name, p.container_type, od.quantity,
           fn_calculate_rider_change(o.order_id) AS change_needed,
           s.full_name AS rider_name
    FROM `order` o
    JOIN customer c ON o.customer_id = c.customer_id
    LEFT JOIN order_detail od ON o.order_id = od.order_id
    LEFT JOIN product p ON od.product_id = p.product_id
    LEFT JOIN rider_logistics rl ON o.order_id = rl.order_id
    LEFT JOIN staff s ON rl.staff_id = s.staff_id
    ORDER BY o.order_id DESC
")->fetchAll();

function adminStatusClass($status) {
    return match($status) {
        'Delivered', 'Completed' => 'bg-emerald-100 text-emerald-700',
        'Out for Delivery' => 'bg-indigo-100 text-indigo-700',
        'Processing' => 'bg-blue-100 text-blue-700',
        'Cancelled', 'Failed' => 'bg-red-100 text-red-700',
        default => 'bg-amber-100 text-amber-700',
    };
}
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Dashboard Overview</h1>
        <p class="text-sm text-slate-500">Monitor your water delivery operations in Toril, Babak, IGACOS</p>
    </div>
    <div class="inline-flex items-center gap-2 bg-white border border-slate-200 px-3.5 py-2 rounded-full text-xs font-semibold text-slate-600 shadow-sm">
        <i data-lucide="calendar" class="w-3.5 h-3.5 text-blue-600"></i>
        <span><?= date('l, F j, Y') ?></span>
    </div>
</div>

<?php if ($msg): ?>
    <div class="mb-6 p-4 rounded-2xl border text-sm font-medium flex items-center gap-2.5 <?= $msg_type==='success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
        <i data-lucide="<?= $msg_type==='success' ? 'check-circle-2' : 'alert-triangle' ?>" class="w-5 h-5 shrink-0"></i>
        <span><?= htmlspecialchars($msg) ?></span>
    </div>
<?php endif; ?>

<!-- 3 KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center">
                <i data-lucide="clock" class="w-5 h-5"></i>
            </div>
            <span class="text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-1 rounded-full">Queue</span>
        </div>
        <div class="text-3xl font-extrabold text-slate-900"><?= $pending_count ?></div>
        <div class="text-xs font-medium text-slate-500 mt-1">Pending Orders</div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <i data-lucide="truck" class="w-5 h-5"></i>
            </div>
            <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2.5 py-1 rounded-full">In Transit</span>
        </div>
        <div class="text-3xl font-extrabold text-slate-900"><?= $transit_count ?></div>
        <div class="text-xs font-medium text-slate-500 mt-1">Out for Delivery</div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                <i data-lucide="package-check" class="w-5 h-5"></i>
            </div>
            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full">Inventory</span>
        </div>
        <div class="text-3xl font-extrabold text-slate-900"><?= $total_stock ?></div>
        <div class="text-xs font-medium text-slate-500 mt-1">Available Gallon Stock</div>
    </div>
</div>

<?php if ($role !== 'Manager'): ?>
<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm mb-6">
    <div class="mb-4">
        <h3 class="text-base font-bold text-slate-900">Log New Walk-In / Phone Order</h3>
        <p class="text-xs text-slate-500">Executes <code class="text-blue-600">sp_create_customer_booking()</code> &rarr; <code class="text-blue-600">txn_place_water_order()</code></p>
    </div>
    <form method="POST">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Customer</label>
                <select name="customer_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-blue-500 outline-none">
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['customer_id'] ?>"><?= htmlspecialchars($c['full_name'] . ' (' . $c['purok_address'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Water Product & Container</label>
                <select name="product_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-blue-500 outline-none">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['product_id'] ?>">
                            <?= htmlspecialchars($p['product_name'] . ' [' . $p['container_type'] . ']') ?> — ₱<?= $p['price'] ?> (Stock: <?= $p['stock_quantity'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Quantity (Gallons)</label>
                <input type="number" name="quantity" min="1" value="2" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Change Required For (₱)</label>
                <input type="number" step="0.01" name="change_required_for" placeholder="e.g. 500" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-blue-500 outline-none">
            </div>
        </div>
        <button type="submit" name="create_order" class="mt-4 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-sm flex items-center gap-2 transition">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>New Order</span>
        </button>
    </form>
</div>
<?php endif; ?>

<!-- Order Processing Table -->
<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm overflow-hidden">
    <div class="mb-4">
        <h3 class="text-base font-bold text-slate-900">Order Processing</h3>
        <p class="text-xs text-slate-500">Recent orders, container variants, and rider dispatch status</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-xs font-bold uppercase text-slate-500 bg-slate-50">
                    <th class="py-3 px-4">Order ID</th>
                    <th class="py-3 px-4">Customer Name</th>
                    <th class="py-3 px-4">Container Type</th>
                    <th class="py-3 px-4">Quantity</th>
                    <th class="py-3 px-4">Total Amount</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4">Rider Dispatch / Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($orders as $o):
                    $c_init = strtoupper(substr($o['customer_name'], 0, 2));
                    $ctype = $o['container_type'] ?? 'Round';
                ?>
                <tr class="hover:bg-slate-50">
                    <td class="py-3.5 px-4 font-bold text-slate-900">#<?= str_pad($o['order_id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 font-bold text-xs flex items-center justify-center shrink-0">
                                <?= $c_init ?>
                            </div>
                            <div>
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($o['customer_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($o['purok_address']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold <?= strtolower($ctype)==='slim' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' ?>">
                            <i data-lucide="droplet" class="w-3 h-3"></i>
                            <span><?= htmlspecialchars($ctype) ?></span>
                        </span>
                    </td>
                    <td class="py-3.5 px-4 font-medium"><?= (int)$o['quantity'] ?> gallons</td>
                    <td class="py-3.5 px-4">
                        <div class="font-bold text-slate-900">₱<?= number_format($o['total_amount'], 2) ?></div>
                        <?php if ($o['change_needed'] > 0): ?>
                            <div class="text-[11px] font-semibold text-amber-600">Change: ₱<?= number_format($o['change_needed'], 2) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= adminStatusClass($o['order_status']) ?>">
                            <?= htmlspecialchars($o['order_status']) ?>
                        </span>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-2">
                            <?php if ($o['rider_name']): ?>
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-lg">
                                    <i data-lucide="bike" class="w-3.5 h-3.5"></i>
                                    <span><?= htmlspecialchars($o['rider_name']) ?></span>
                                </span>
                            <?php elseif ($role !== 'Manager'): ?>
                                <form method="POST" class="flex items-center gap-1.5">
                                    <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                    <select name="rider_id" required class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-medium bg-white">
                                        <?php foreach ($riders as $r): ?>
                                            <option value="<?= $r['staff_id'] ?>"><?= htmlspecialchars($r['full_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="dispatch_rider" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">
                                        Dispatch
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-xs text-slate-400">Unassigned</span>
                            <?php endif; ?>

                            <?php if ($role === 'Administrator'): ?>
                                <form method="POST" onsubmit="return confirm('Delete this order?');">
                                    <input type="hidden" name="delete_order_id" value="<?= $o['order_id'] ?>">
                                    <button type="submit" name="delete_order" title="Delete Order" class="p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
