<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if ($role !== 'Customer') {
    header("Location: admin_dashboard.php");
    exit;
}

$customer_id = $_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $contact = trim($_POST['contact_number']);
    $purok = trim($_POST['purok_address']);
    $landmark = trim($_POST['nearest_landmark']);

    $stmt = $pdo->prepare("UPDATE customer SET full_name=?, contact_number=?, purok_address=?, nearest_landmark=? WHERE customer_id=?");
    $stmt->execute([$full_name, $contact, $purok, $landmark, $customer_id]);
    $_SESSION['full_name'] = $full_name;
    $msg = "Delivery details and profile saved successfully.";
}

$stmt = $pdo->prepare("SELECT * FROM customer WHERE customer_id = ?");
$stmt->execute([$customer_id]);
$cust = $stmt->fetch();
?>

<div class="max-w-lg mx-auto">
    <?php if ($msg): ?>
        <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2.5">
            <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0"></i>
            <span><?= htmlspecialchars($msg) ?></span>
        </div>
    <?php endif; ?>

    <div class="bg-gradient-to-br from-blue-500 to-blue-700 rounded-3xl p-7 text-center text-white mb-6 shadow-lg shadow-blue-600/20">
        <div class="w-16 h-16 rounded-full bg-white/20 mx-auto mb-3 flex items-center justify-center">
            <i data-lucide="user" class="w-8 h-8 text-white"></i>
        </div>
        <h2 class="text-xl font-extrabold"><?= htmlspecialchars($cust['full_name']) ?></h2>
        <p class="text-xs text-blue-100 mt-1">Customer &bull; @<?= htmlspecialchars($cust['username']) ?></p>
    </div>

    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
        <form method="POST" class="space-y-4">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Account Information</div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Full Name</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($cust['full_name']) ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Contact Number</label>
                <input type="text" name="contact_number" value="<?= htmlspecialchars($cust['contact_number']) ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-blue-500 outline-none">
            </div>

            <div class="text-xs font-bold uppercase tracking-wider text-slate-400 pt-2">Delivery Details</div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Saved Purok Address</label>
                <input type="text" name="purok_address" value="<?= htmlspecialchars($cust['purok_address']) ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nearest Landmark</label>
                <input type="text" name="nearest_landmark" value="<?= htmlspecialchars($cust['nearest_landmark']) ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-blue-500 outline-none">
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md shadow-blue-600/20 flex items-center justify-center gap-2 transition">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Save Changes</span>
            </button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
