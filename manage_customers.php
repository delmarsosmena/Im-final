<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role !== 'Manager') {
    if (isset($_POST['add_customer'])) {
        $stmt = $pdo->prepare("INSERT INTO customer (full_name, contact_number, purok_address, nearest_landmark, username, password) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([trim($_POST['full_name']), trim($_POST['contact_number']), trim($_POST['purok_address']), trim($_POST['nearest_landmark']), trim($_POST['username']), hash('sha256', $_POST['password'])]);
        $msg = "Resident customer profile registered.";
    } elseif (isset($_POST['delete_customer'])) {
        $stmt = $pdo->prepare("DELETE FROM customer WHERE customer_id = ?");
        $stmt->execute([(int)$_POST['customer_id']]);
        $msg = "Customer deleted (cascaded to orders).";
    }
}

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM customer WHERE full_name LIKE ? OR purok_address LIKE ? OR nearest_landmark LIKE ? ORDER BY customer_id DESC");
    $like = "%$search%";
    $stmt->execute([$like, $like, $like]);
    $customers = $stmt->fetchAll();
} else {
    $customers = $pdo->query("SELECT * FROM customer ORDER BY customer_id DESC")->fetchAll();
}
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Customer Profiles</h1>
    <p class="text-sm text-slate-500">Resident directory indexed by Full Name, Purok Address, and Nearest Landmark</p>
</div>

<?php if ($msg): ?>
    <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2.5">
        <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0"></i>
        <span><?= htmlspecialchars($msg) ?></span>
    </div>
<?php endif; ?>

<?php if ($role !== 'Manager'): ?>
<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm mb-6">
    <h3 class="text-base font-bold text-slate-900 mb-4">Register Resident Profile</h3>
    <form method="POST">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div><label class="block text-xs font-bold text-slate-700 mb-1">Full Name</label><input type="text" name="full_name" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"></div>
            <div><label class="block text-xs font-bold text-slate-700 mb-1">Contact Number</label><input type="text" name="contact_number" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"></div>
            <div><label class="block text-xs font-bold text-slate-700 mb-1">Purok Address</label><input type="text" name="purok_address" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"></div>
            <div><label class="block text-xs font-bold text-slate-700 mb-1">Nearest Landmark</label><input type="text" name="nearest_landmark" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"></div>
            <div><label class="block text-xs font-bold text-slate-700 mb-1">Username</label><input type="text" name="username" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"></div>
            <div><label class="block text-xs font-bold text-slate-700 mb-1">Password</label><input type="password" name="password" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"></div>
        </div>
        <button type="submit" name="add_customer" class="mt-4 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm flex items-center gap-2 transition">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Save Customer</span>
        </button>
    </form>
</div>
<?php endif; ?>

<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm overflow-hidden">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <h3 class="text-base font-bold text-slate-900">Registered Residents (<?= count($customers) ?>)</h3>
        <form method="GET" class="flex items-center gap-2">
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, purok, or landmark..." class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm w-64 outline-none focus:border-blue-500">
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold flex items-center gap-1.5 transition">
                <i data-lucide="search" class="w-3.5 h-3.5"></i> Search
            </button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-xs font-bold uppercase text-slate-500 bg-slate-50">
                    <th class="py-3 px-4">ID</th>
                    <th class="py-3 px-4">Full Name</th>
                    <th class="py-3 px-4">Contact</th>
                    <th class="py-3 px-4">Purok Address</th>
                    <th class="py-3 px-4">Nearest Landmark</th>
                    <th class="py-3 px-4">Username</th>
                    <th class="py-3 px-4">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($customers as $c): ?>
                <tr class="hover:bg-slate-50">
                    <td class="py-3.5 px-4 font-bold text-slate-500">#<?= $c['customer_id'] ?></td>
                    <td class="py-3.5 px-4 font-bold text-slate-900"><?= htmlspecialchars($c['full_name']) ?></td>
                    <td class="py-3.5 px-4 text-slate-600"><?= htmlspecialchars($c['contact_number']) ?></td>
                    <td class="py-3.5 px-4 text-slate-700"><?= htmlspecialchars($c['purok_address']) ?></td>
                    <td class="py-3.5 px-4 text-slate-600"><?= htmlspecialchars($c['nearest_landmark']) ?></td>
                    <td class="py-3.5 px-4"><code class="text-xs bg-slate-100 px-2 py-1 rounded"><?= htmlspecialchars($c['username']) ?></code></td>
                    <td class="py-3.5 px-4">
                        <?php if ($role === 'Administrator'): ?>
                        <form method="POST" onsubmit="return confirm('Delete customer and cascade delete their orders?');">
                            <input type="hidden" name="customer_id" value="<?= $c['customer_id'] ?>">
                            <button type="submit" name="delete_customer" class="p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
