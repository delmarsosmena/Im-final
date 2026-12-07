<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$demo_output = '';
$demo_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $test = $_POST['test'] ?? '';

    if ($test === 'txn1_commit') {
        $stmt = $pdo->prepare("CALL txn_place_water_order(1, 2, 1, 2, 100.00, @oid, @msg)");
        $stmt->execute();
        $stmt->closeCursor();
        $res = $pdo->query("SELECT @oid AS oid, @msg AS msg")->fetch();
        $demo_output = "Txn 1 (COMMIT): {$res['msg']} — Created Order ID #{$res['oid']} and deducted 2 gallons from Product #1.";
        $demo_type = 'success';
    } elseif ($test === 'txn1_rollback') {
        $stmt = $pdo->prepare("CALL txn_place_water_order(1, 2, 1, 99999, 500.00, @oid, @msg)");
        $stmt->execute();
        $stmt->closeCursor();
        $res = $pdo->query("SELECT @oid AS oid, @msg AS msg")->fetch();
        $demo_output = "Txn 1 (ROLLBACK): {$res['msg']} — Neither `order` nor `order_detail` was inserted.";
        $demo_type = 'danger';
    } elseif ($test === 'txn2_rollback') {
        $stmt = $pdo->prepare("CALL txn_dispatch_rider_order(1, 1, @msg)");
        $stmt->execute();
        $stmt->closeCursor();
        $res = $pdo->query("SELECT @msg AS msg")->fetch();
        $demo_output = "Txn 2 (ROLLBACK): {$res['msg']}";
        $demo_type = 'danger';
    } elseif ($test === 'txn3_rollback') {
        $stmt = $pdo->prepare("CALL txn_complete_delivery_remittance(1, 1.00, @msg)");
        $stmt->execute();
        $stmt->closeCursor();
        $res = $pdo->query("SELECT @msg AS msg")->fetch();
        $demo_output = "Txn 3 (ROLLBACK): {$res['msg']}";
        $demo_type = 'danger';
    }
}
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">SQL Database Objects & Rollback Verification</h1>
    <p class="text-sm text-slate-500">Live defense test bench for all 3 Transactions, 3 Stored Procedures, 3 Triggers, and 3 Functions</p>
</div>

<?php if ($demo_output): ?>
    <div class="mb-6 p-4 rounded-2xl border text-sm font-medium flex items-center gap-2.5 <?= $demo_type==='success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
        <i data-lucide="<?= $demo_type==='success' ? 'check-circle-2' : 'rotate-ccw' ?>" class="w-5 h-5 shrink-0"></i>
        <span><?= htmlspecialchars($demo_output) ?></span>
    </div>
<?php endif; ?>

<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm mb-6">
    <h3 class="text-base font-bold text-slate-900 mb-3">Interactive Transaction Commit & Rollback Triggers</h3>
    <div class="flex flex-wrap gap-3">
        <form method="POST" class="flex flex-wrap gap-2.5">
            <button type="submit" name="test" value="txn1_commit" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center gap-1.5 transition">
                <i data-lucide="check" class="w-4 h-4"></i> 1A. txn_place_water_order (COMMIT: 2 Gal)
            </button>
            <button type="submit" name="test" value="txn1_rollback" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold flex items-center gap-1.5 transition">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i> 1B. txn_place_water_order (ROLLBACK: 99,999 Gal)
            </button>
            <button type="submit" name="test" value="txn2_rollback" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold flex items-center gap-1.5 transition">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i> 2. txn_dispatch_rider_order (ROLLBACK: Non-Rider)
            </button>
            <button type="submit" name="test" value="txn3_rollback" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold flex items-center gap-1.5 transition">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i> 3. txn_complete_delivery_remittance (ROLLBACK: Underpaid COD)
            </button>
        </form>
    </div>
</div>

<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm overflow-hidden">
    <h3 class="text-base font-bold text-slate-900 mb-4">12 Required Database Objects Mapping</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-xs font-bold uppercase text-slate-500 bg-slate-50">
                    <th class="py-3 px-4">Type</th>
                    <th class="py-3 px-4">Object Name</th>
                    <th class="py-3 px-4">Application Trigger / Screen</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">Transaction 1</span></td><td class="py-3 px-4"><code>txn_place_water_order</code></td><td class="py-3 px-4 text-slate-600">Customer Order Screen, Admin New Order Form, & Demo 1A/1B</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">Transaction 2</span></td><td class="py-3 px-4"><code>txn_dispatch_rider_order</code></td><td class="py-3 px-4 text-slate-600">Admin Dashboard "Dispatch" Button & Demo 2</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">Transaction 3</span></td><td class="py-3 px-4"><code>txn_complete_delivery_remittance</code></td><td class="py-3 px-4 text-slate-600">Rider Manifest "Complete Delivery" Button & Demo 3</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-700">Procedure 1</span></td><td class="py-3 px-4"><code>sp_create_customer_booking</code></td><td class="py-3 px-4 text-slate-600">Customer & Admin Order Submission</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-700">Procedure 2</span></td><td class="py-3 px-4"><code>sp_restock_gallon_inventory</code></td><td class="py-3 px-4 text-slate-600">Gallon Inventory "+ Restock" Button</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-700">Procedure 3</span></td><td class="py-3 px-4"><code>sp_generate_daily_remittance_report</code></td><td class="py-3 px-4 text-slate-600">Remittance Report Screen</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Trigger 1</span></td><td class="py-3 px-4"><code>trg_before_order_detail_insert</code></td><td class="py-3 px-4 text-slate-600">Fires before inserting into <code>order_detail</code> (validates stock & subtotal)</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Trigger 2</span></td><td class="py-3 px-4"><code>trg_after_order_detail_insert</code></td><td class="py-3 px-4 text-slate-600">Fires after inserting into <code>order_detail</code> (deducts stock & updates total)</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Trigger 3</span></td><td class="py-3 px-4"><code>trg_after_logistics_update</code></td><td class="py-3 px-4 text-slate-600">Fires after rider updates delivery status (syncs parent order status)</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Function 1</span></td><td class="py-3 px-4"><code>fn_compute_subtotal</code></td><td class="py-3 px-4 text-slate-600">Used inside <code>trg_before_order_detail_insert</code></td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Function 2</span></td><td class="py-3 px-4"><code>fn_calculate_rider_change</code></td><td class="py-3 px-4 text-slate-600">Displayed on Customer Orders, Admin Dashboard, & Rider Manifest</td></tr>
                <tr><td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Function 3</span></td><td class="py-3 px-4"><code>fn_get_rider_daily_remittance</code></td><td class="py-3 px-4 text-slate-600">Displayed on Rider Manifest KPI & Daily Remittance Report</td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
