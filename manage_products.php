<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$msg = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role !== 'Manager') {
    try {
        if (isset($_POST['add_product'])) {
            $stmt = $pdo->prepare("INSERT INTO product (product_name, container_type, price, stock_quantity) VALUES (?, ?, ?, ?)");
            $stmt->execute([trim($_POST['product_name']), $_POST['container_type'], (float)$_POST['price'], (int)$_POST['stock_quantity']]);
            $msg = "New water product added.";
        } elseif (isset($_POST['restock_product'])) {
            $stmt = $pdo->prepare("CALL sp_restock_gallon_inventory(?, ?)");
            $stmt->execute([(int)$_POST['product_id'], (int)$_POST['added_qty']]);
            $res = $stmt->fetch();
            $stmt->closeCursor();
            $msg = "Restocked {$res['product_name']} ({$res['container_type']}). New stock: {$res['updated_stock']} gallons.";
        } elseif (isset($_POST['update_price'])) {
            $stmt = $pdo->prepare("UPDATE product SET price = ? WHERE product_id = ?");
            $stmt->execute([(float)$_POST['price'], (int)$_POST['product_id']]);
            $msg = "Product price updated.";
        } elseif (isset($_POST['delete_product'])) {
            $stmt = $pdo->prepare("DELETE FROM product WHERE product_id = ?");
            $stmt->execute([(int)$_POST['product_id']]);
            $msg = "Product deleted.";
        }
    } catch (PDOException $e) {
        $msg = "Action blocked: " . $e->getMessage();
        $msg_type = 'danger';
    }
}

$products = $pdo->query("SELECT * FROM product ORDER BY product_id")->fetchAll();
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Gallon Inventory & Pricing</h1>
    <p class="text-sm text-slate-500">Manage Purified, Alkaline, and Mineral water variants (Slim & Round)</p>
</div>

<?php if ($msg): ?>
    <div class="mb-6 p-4 rounded-2xl border text-sm font-medium flex items-center gap-2.5 <?= $msg_type==='success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
        <i data-lucide="<?= $msg_type==='success' ? 'check-circle-2' : 'alert-triangle' ?>" class="w-5 h-5 shrink-0"></i>
        <span><?= htmlspecialchars($msg) ?></span>
    </div>
<?php endif; ?>

<?php if ($role !== 'Manager'): ?>
<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm mb-6">
    <h3 class="text-base font-bold text-slate-900 mb-4">Add New Water Product</h3>
    <form method="POST">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Product Name</label>
                <input type="text" name="product_name" required placeholder="e.g. Purified Water Refill (5 Gal)" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Container Type</label>
                <select name="container_type" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
                    <option value="Slim">Slim</option>
                    <option value="Round">Round</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Price (₱)</label>
                <input type="number" step="0.01" name="price" required value="25.00" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Initial Stock</label>
                <input type="number" name="stock_quantity" required value="50" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
            </div>
        </div>
        <button type="submit" name="add_product" class="mt-4 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm flex items-center gap-2 transition">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Add Product</span>
        </button>
    </form>
</div>
<?php endif; ?>

<div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm overflow-hidden">
    <div class="mb-4">
        <h3 class="text-base font-bold text-slate-900">Product Stock & Restocking</h3>
        <p class="text-xs text-slate-500">Restocking executes <code class="text-blue-600">sp_restock_gallon_inventory(product_id, added_qty)</code></p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-xs font-bold uppercase text-slate-500 bg-slate-50">
                    <th class="py-3 px-4">ID</th>
                    <th class="py-3 px-4">Product Name</th>
                    <th class="py-3 px-4">Container</th>
                    <th class="py-3 px-4">Retail Price</th>
                    <th class="py-3 px-4">Available Stock</th>
                    <th class="py-3 px-4">Restock / Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($products as $p): ?>
                <tr class="hover:bg-slate-50">
                    <td class="py-3.5 px-4 font-bold text-slate-500">#<?= $p['product_id'] ?></td>
                    <td class="py-3.5 px-4 font-bold text-slate-900"><?= htmlspecialchars($p['product_name']) ?></td>
                    <td class="py-3.5 px-4">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= strtolower($p['container_type'])==='slim' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' ?>">
                            <?= htmlspecialchars($p['container_type']) ?>
                        </span>
                    </td>
                    <td class="py-3.5 px-4">
                        <?php if ($role !== 'Manager'): ?>
                        <form method="POST" class="flex items-center gap-1.5">
                            <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                            <input type="number" step="0.01" name="price" value="<?= $p['price'] ?>" class="w-24 px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold">
                            <button type="submit" name="update_price" class="px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition">Save</button>
                        </form>
                        <?php else: ?>
                            ₱<?= number_format($p['price'], 2) ?>
                        <?php endif; ?>
                    </td>
                    <td class="py-3.5 px-4"><strong class="text-slate-900"><?= $p['stock_quantity'] ?></strong> gallons</td>
                    <td class="py-3.5 px-4">
                        <?php if ($role !== 'Manager'): ?>
                        <div class="flex items-center gap-2">
                            <form method="POST" class="flex items-center gap-1.5">
                                <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                <input type="number" name="added_qty" min="1" value="25" class="w-20 px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold">
                                <button type="submit" name="restock_product" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center gap-1 transition">
                                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Restock
                                </button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Delete product?');">
                                <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                <button type="submit" name="delete_product" class="p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
