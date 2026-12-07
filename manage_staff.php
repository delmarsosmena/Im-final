<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if ($role !== 'Administrator') {
    header("Location: admin_dashboard.php");
    exit;
}

$msg = '';
$msg_type = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_staff'])) {
        $stmt = $pdo->prepare("INSERT INTO staff (full_name, role, username, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([trim($_POST['full_name']), $_POST['role'], trim($_POST['username']), hash('sha256', $_POST['password'])]);
        $msg = "Personnel account added.";
    } elseif (isset($_POST['delete_staff'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM staff WHERE staff_id = ?");
            $stmt->execute([(int)$_POST['staff_id']]);
            $msg = "Staff member removed.";
        } catch (PDOException $e) {
            $msg = "Cannot delete staff linked to historical orders/deliveries (ON DELETE RESTRICT).";
            $msg_type = 'danger';
        }
    }
}

$staff_list = $pdo->query("SELECT * FROM staff ORDER BY staff_id")->fetchAll();
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Staff & Delivery Riders</h1>
    <p class="text-sm text-slate-500">Role-based access control for Administrators, Station Staff, Managers, and Riders</p>
</div>

<?php if ($msg): ?>
    <div class="mb-6 p-4 rounded-2xl border text-sm font-medium flex items-center gap-2.5 <?= $msg_type==='success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
        <i data-lucide="<?= $msg_type==='success' ? 'check-circle-2' : 'alert-triangle' ?>" class="w-5 h-5 shrink-0"></i>
        <span><?= htmlspecialchars($msg) ?></span>
    </div>
<?php endif; ?>

<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm mb-6">
    <h3 class="text-base font-bold text-slate-900 mb-4">Add Personnel Account</h3>
    <form method="POST">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div><label class="block text-xs font-bold text-slate-700 mb-1">Full Name</label><input type="text" name="full_name" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"></div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Role</label>
                <select name="role" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
                    <option value="Delivery Rider">Delivery Rider</option>
                    <option value="Station Staff">Station Staff</option>
                    <option value="Manager">Manager</option>
                    <option value="Administrator">Administrator</option>
                </select>
            </div>
            <div><label class="block text-xs font-bold text-slate-700 mb-1">Username</label><input type="text" name="username" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"></div>
            <div><label class="block text-xs font-bold text-slate-700 mb-1">Password</label><input type="password" name="password" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"></div>
        </div>
        <button type="submit" name="add_staff" class="mt-4 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm flex items-center gap-2 transition">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Add Staff</span>
        </button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm overflow-hidden">
    <h3 class="text-base font-bold text-slate-900 mb-4">Station Personnel Directory</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-xs font-bold uppercase text-slate-500 bg-slate-50">
                    <th class="py-3 px-4">ID</th>
                    <th class="py-3 px-4">Full Name</th>
                    <th class="py-3 px-4">Assigned Role</th>
                    <th class="py-3 px-4">Username</th>
                    <th class="py-3 px-4">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($staff_list as $s): ?>
                <tr class="hover:bg-slate-50">
                    <td class="py-3.5 px-4 font-bold text-slate-500">#<?= $s['staff_id'] ?></td>
                    <td class="py-3.5 px-4 font-bold text-slate-900"><?= htmlspecialchars($s['full_name']) ?></td>
                    <td class="py-3.5 px-4">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700"><?= htmlspecialchars($s['role']) ?></span>
                    </td>
                    <td class="py-3.5 px-4"><code class="text-xs bg-slate-100 px-2 py-1 rounded"><?= htmlspecialchars($s['username']) ?></code></td>
                    <td class="py-3.5 px-4">
                        <form method="POST" onsubmit="return confirm('Delete staff member?');">
                            <input type="hidden" name="staff_id" value="<?= $s['staff_id'] ?>">
                            <button type="submit" name="delete_staff" class="p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
