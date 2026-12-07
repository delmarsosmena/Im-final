<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$report_date = $_GET['date'] ?? date('Y-m-d');

$stmt = $pdo->prepare("CALL sp_generate_daily_remittance_report(?)");
$stmt->execute([$report_date]);
$rows = $stmt->fetchAll();
$stmt->closeCursor();

$grand_total = array_sum(array_column($rows, 'total_cash_remitted'));
$grand_gallons = array_sum(array_column($rows, 'total_gallons_delivered'));
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Daily Cash Remittance Report</h1>
        <p class="text-sm text-slate-500">Reconciles physical COD cash collected via <code class="text-blue-600">sp_generate_daily_remittance_report()</code></p>
    </div>
    <form method="GET" class="flex items-center gap-2">
        <input type="date" name="date" value="<?= htmlspecialchars($report_date) ?>" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium outline-none focus:border-blue-500">
        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold flex items-center gap-1.5 transition">
            <i data-lucide="filter" class="w-3.5 h-3.5"></i> Filter Date
        </button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-xs font-bold uppercase text-slate-500 bg-slate-50">
                    <th class="py-3 px-4">Rider ID</th>
                    <th class="py-3 px-4">Delivery Rider Name</th>
                    <th class="py-3 px-4">Completed Orders</th>
                    <th class="py-3 px-4">Total Gallons Delivered</th>
                    <th class="py-3 px-4">Total Cash Remitted (₱)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($rows as $r): ?>
                <tr class="hover:bg-slate-50">
                    <td class="py-3.5 px-4 font-bold text-slate-500">#<?= $r['rider_id'] ?></td>
                    <td class="py-3.5 px-4 font-bold text-slate-900"><?= htmlspecialchars($r['rider_name']) ?></td>
                    <td class="py-3.5 px-4 text-slate-700"><?= (int)$r['total_orders_completed'] ?> orders</td>
                    <td class="py-3.5 px-4 text-slate-700"><?= (int)$r['total_gallons_delivered'] ?> gallons</td>
                    <td class="py-3.5 px-4 font-extrabold text-emerald-600">₱<?= number_format($r['total_cash_remitted'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="bg-slate-50 font-extrabold border-t-2 border-slate-200">
                    <td colspan="3" class="py-3.5 px-4 text-slate-900">TOTAL DAILY REMITTANCE (<?= htmlspecialchars($report_date) ?>)</td>
                    <td class="py-3.5 px-4 text-slate-900"><?= $grand_gallons ?> gallons</td>
                    <td class="py-3.5 px-4 text-emerald-700 text-base">₱<?= number_format($grand_total, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
