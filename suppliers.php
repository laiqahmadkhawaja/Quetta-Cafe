<?php
$pageTitle = 'Suppliers & Bulk Stock — سپلائرز';
require_once __DIR__ . '/includes/header.php';

$cur = $settings['currency'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_supplier') {
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, supplies_note) VALUES (?, ?, ?, ?)")
                ->execute([$name, trim($_POST['contact_person'] ?? ''), trim($_POST['phone'] ?? ''), trim($_POST['supplies_note'] ?? '')]);
            flash('main', 'Supplier added successfully!');
        }
    } elseif ($action === 'add_purchase') {
        $supId = (int)$_POST['supplier_id'];
        $matId = !empty($_POST['material_id']) ? (int)$_POST['material_id'] : null;
        $menuItemId = !empty($_POST['menu_item_id']) ? (int)$_POST['menu_item_id'] : null;
        $itemName = trim($_POST['item_name'] ?? '');
        $qty = max(0.01, (float)$_POST['qty']);
        $unit = trim($_POST['unit'] ?? 'kg');
        $packSize = max(1, (int)($_POST['pack_size'] ?? 1));
        $totalUnits = $qty * $packSize;
        $unitPrice = max(0, (float)$_POST['unit_price']);
        $total = $qty * $unitPrice;
        $paid = max(0, min($total, (float)$_POST['paid_amount']));
        $date = $_POST['purchase_date'] ?: date('Y-m-d');
        $notes = trim($_POST['notes'] ?? '');

        if ($matId && $itemName === '') {
            $mRow = $pdo->prepare("SELECT name, unit FROM raw_materials WHERE id = ?");
            $mRow->execute([$matId]);
            if ($mr = $mRow->fetch()) {
                $itemName = $mr['name'];
                $unit = $mr['unit'];
            }
        } elseif ($menuItemId && $itemName === '') {
            $miRow = $pdo->prepare("SELECT name FROM menu_items WHERE id = ?");
            $miRow->execute([$menuItemId]);
            if ($mir = $miRow->fetch()) {
                $itemName = $mir['name'];
            }
        }

        if ($supId && $itemName !== '') {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO supplier_purchases (supplier_id, material_id, menu_item_id, item_name, qty, unit, pack_size, total_units, unit_price, total_amount, paid_amount, purchase_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$supId, $matId, $menuItemId, $itemName, $qty, $unit, $packSize, $totalUnits, $unitPrice, $total, $paid, $date, $notes]);

            $due = $total - $paid;
            if ($due > 0) {
                $pdo->prepare("UPDATE suppliers SET balance_due = balance_due + ? WHERE id = ?")->execute([$due, $supId]);
            }
            if ($paid > 0) {
                $pm = $_POST['payment_method'] ?? 'Cash';
                $accId = resolveAccountId($pdo, $pm, !empty($_POST['account_id']) ? (int)$_POST['account_id'] : null);
                $pdo->prepare("INSERT INTO supplier_payments (supplier_id, amount, payment_method, account_id, payment_date, notes) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$supId, $paid, $pm, $accId, $date, 'Purchase: ' . $itemName]);
                $spId = (int)$pdo->lastInsertId();
                recordAccountTransaction($pdo, $accId, 'OUT', $paid, 'supplier_payment', $spId, 'Supplier Purchase: ' . $itemName, $date);
            }
            if ($matId) {
                $pdo->prepare("UPDATE raw_materials SET current_stock = current_stock + ? WHERE id = ?")->execute([$qty, $matId]);
            }
            if ($menuItemId) {
                $pdo->prepare("UPDATE menu_items SET track_stock = 1, stock_qty = stock_qty + ? WHERE id = ?")->execute([$totalUnits, $menuItemId]);
            }
            $pdo->commit();
            flash('main', 'Bulk purchase recorded & stock updated (' . $totalUnits . ' units added)!');
        }
    } elseif ($action === 'pay_supplier') {
        $supId = (int)$_POST['supplier_id'];
        $amount = max(0, (float)$_POST['amount']);
        $method = $_POST['payment_method'] ?? 'Cash';
        $accId = resolveAccountId($pdo, $method, !empty($_POST['account_id']) ? (int)$_POST['account_id'] : null);
        $date = $_POST['payment_date'] ?: date('Y-m-d');
        $notes = trim($_POST['notes'] ?? 'Balance payment');

        if ($supId && $amount > 0) {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO supplier_payments (supplier_id, amount, payment_method, account_id, payment_date, notes) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$supId, $amount, $method, $accId, $date, $notes]);
            $spId = (int)$pdo->lastInsertId();
            $pdo->prepare("UPDATE suppliers SET balance_due = GREATEST(0, balance_due - ?) WHERE id = ?")
                ->execute([$amount, $supId]);
            recordAccountTransaction($pdo, $accId, 'OUT', $amount, 'supplier_payment', $spId, 'Supplier Payment: ' . $notes, $date);
            $pdo->commit();
            flash('main', 'Supplier payment recorded!');
        }
    } elseif ($action === 'adjust_stock') {
        $matId = (int)$_POST['material_id'];
        $newStock = max(0, (float)$_POST['current_stock']);
        $pdo->prepare("UPDATE raw_materials SET current_stock = ? WHERE id = ?")->execute([$newStock, $matId]);
        flash('main', 'Stock level updated!');
    }

    header('Location: suppliers.php');
    exit;
}

$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY balance_due DESC, name ASC")->fetchAll();
$materials = $pdo->query("SELECT * FROM raw_materials ORDER BY name")->fetchAll();
$packagedItems = $pdo->query("SELECT id, name, sale_unit, pack_size, stock_qty FROM menu_items WHERE is_active = 1 ORDER BY name")->fetchAll();
$accounts = getActiveAccounts($pdo);
$recentPurchases = $pdo->query("
    SELECT sp.*, s.name AS supplier_name
    FROM supplier_purchases sp
    JOIN suppliers s ON s.id = sp.supplier_id
    ORDER BY sp.id DESC LIMIT 12
")->fetchAll();
?>

<div class="grid-2" style="margin-bottom:18px;">
    <!-- Record Bulk Purchase -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">📦 Record Bulk Purchase (انڈے، آٹا، دودھ، پتی)</span>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_purchase">
            <div class="form-grid">
                <div class="form-group">
                    <label>Supplier</label>
                    <select name="supplier_id" class="form-control" required>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= h($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Raw Material (Kitchen)</label>
                    <select name="material_id" id="matSelect" class="form-control" onchange="syncMatName()">
                        <option value="">-- None / Custom --</option>
                        <?php foreach ($materials as $m): ?>
                            <option value="<?= (int)$m['id'] ?>" data-name="<?= h($m['name']) ?>" data-unit="<?= h($m['unit']) ?>">
                                <?= h($m['name']) ?> (<?= (float)$m['current_stock'] ?> <?= h($m['unit']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Or Retail / Packaged Menu Item (e.g. Biscuit Dabba → Packets)</label>
                <select name="menu_item_id" id="menuItemSelect" class="form-control" onchange="syncMenuItem()">
                    <option value="">-- Not a Menu Item --</option>
                    <?php foreach ($packagedItems as $pi): ?>
                        <option value="<?= (int)$pi['id'] ?>" data-name="<?= h($pi['name']) ?>" data-pack="<?= (int)$pi['pack_size'] ?>" data-unit="<?= h($pi['sale_unit']) ?>">
                            <?= h($pi['name']) ?> (1 box = <?= (int)$pi['pack_size'] ?> <?= h($pi['sale_unit']) ?>, Stock: <?= (float)$pi['stock_qty'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Item Name</label>
                    <input type="text" name="item_name" id="itemNameInput" class="form-control" required placeholder="e.g. Tuc Biscuit / Eggs">
                </div>
                <div class="form-group">
                    <label>Purchase Unit (e.g. dabba, tray, kg)</label>
                    <input type="text" name="unit" id="unitInput" class="form-control" value="dabba" required>
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Qty (Boxes / Trays / Kg)</label>
                    <input type="number" step="0.01" name="qty" id="pQty" class="form-control" value="1" required oninput="calcPurTotal()">
                </div>
                <div class="form-group">
                    <label>Units per Box (e.g. 24 or 12)</label>
                    <input type="number" name="pack_size" id="pPack" class="form-control" value="1" min="1" oninput="calcPurTotal()">
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Rate per Box/Unit (<?= h($cur) ?>)</label>
                    <input type="number" step="0.01" name="unit_price" id="pRate" class="form-control" value="0" required oninput="calcPurTotal()">
                </div>
                <div class="form-group">
                    <label>Paid Now (<?= h($cur) ?>)</label>
                    <input type="number" step="0.01" name="paid_amount" id="pPaid" class="form-control" value="0" required>
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" id="supPurMethod" class="form-control">
                        <option value="Cash">Cash</option>
                        <option value="JazzCash">JazzCash</option>
                        <option value="EasyPaisa">EasyPaisa</option>
                        <option value="Bank">Bank</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Paid From Account</label>
                    <select name="account_id" id="supPurAccount" class="form-control">
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= (int)$acc['id'] ?>" data-type="<?= h($acc['account_type']) ?>" data-default="<?= (int)$acc['is_default'] ?>">
                                <?= h($acc['name']) ?> (<?= formatMoney((float)$acc['current_balance'], $cur) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="purchase_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Total Sale Units Added</label>
                    <input type="text" id="pTotalUnits" class="form-control" value="1" readonly style="background:var(--surface-soft);">
                </div>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:4px;">
                <strong>Total: <span id="pTotalLabel" style="color:var(--primary-dark);"><?= h($cur) ?> 0</span></strong>
                <button type="submit" class="btn btn-primary">Save Purchase</button>
            </div>
        </form>
    </div>

    <!-- Pay Supplier & Add Supplier -->
    <div style="display:flex; flex-direction:column; gap:18px;">
        <div class="card">
            <div class="card-header">
                <span class="card-title">💳 Pay Supplier Balance (سپلائر پیمنٹ)</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="pay_supplier">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Supplier</label>
                        <select name="supplier_id" class="form-control" required>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?= (int)$s['id'] ?>"><?= h($s['name']) ?> (Due: <?= formatMoney((float)$s['balance_due'], $cur) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Amount (<?= h($cur) ?>)</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required min="1">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Method</label>
                        <select name="payment_method" id="supPayMethod" class="form-control">
                            <option value="Cash">Cash</option>
                            <option value="JazzCash">JazzCash</option>
                            <option value="EasyPaisa">EasyPaisa</option>
                            <option value="Bank">Bank</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Paid From Account</label>
                        <select name="account_id" id="supPayAccount" class="form-control">
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?= (int)$acc['id'] ?>" data-type="<?= h($acc['account_type']) ?>" data-default="<?= (int)$acc['is_default'] ?>">
                                    <?= h($acc['name']) ?> (<?= formatMoney((float)$acc['current_balance'], $cur) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <button type="submit" class="btn btn-success">Record Payment</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <span class="card-title">➕ Add New Supplier</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_supplier">
                <div class="form-grid">
                    <div class="form-group"><label>Supplier Name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
                </div>
                <div class="form-grid">
                    <div class="form-group"><label>Contact Person</label><input type="text" name="contact_person" class="form-control"></div>
                    <div class="form-group"><label>Supplies</label><input type="text" name="supplies_note" class="form-control" placeholder="e.g. Milk, Eggs"></div>
                </div>
                <button type="submit" class="btn btn-outline">Add Supplier</button>
            </form>
        </div>
    </div>
</div>

<!-- Suppliers List & Raw Stock -->
<div class="grid-2" style="margin-bottom:18px;">
    <div class="card">
        <div class="card-header"><span class="card-title">Suppliers &amp; Balances</span></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Supplier</th><th>Supplies</th><th>Balance Due</th></tr></thead>
                <tbody>
                    <?php foreach ($suppliers as $s): ?>
                    <tr>
                        <td><strong><?= h($s['name']) ?></strong><br><small style="color:var(--muted);"><?= h($s['phone']) ?></small></td>
                        <td><?= h($s['supplies_note']) ?></td>
                        <td>
                            <span class="badge <?= (float)$s['balance_due'] > 0 ? 'badge-danger' : 'badge-success' ?>">
                                <?= formatMoney((float)$s['balance_due'], $cur) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Kitchen Raw Stock (کچن اسٹاک)</span></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Material</th><th>Current Stock</th><th>Update</th></tr></thead>
                <tbody>
                    <?php foreach ($materials as $m): ?>
                    <tr>
                        <td>
                            <strong><?= h($m['name']) ?></strong>
                            <?php if ((float)$m['current_stock'] <= (float)$m['min_stock']): ?>
                                <span class="badge badge-danger">Low</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (float)$m['current_stock'] ?> <?= h($m['unit']) ?></td>
                        <td>
                            <form method="POST" style="display:flex; gap:6px;">
                                <input type="hidden" name="action" value="adjust_stock">
                                <input type="hidden" name="material_id" value="<?= (int)$m['id'] ?>">
                                <input type="number" step="0.5" name="current_stock" value="<?= (float)$m['current_stock'] ?>" class="form-control" style="width:85px; min-height:34px; padding:4px 8px;">
                                <button type="submit" class="btn btn-outline btn-sm">Set</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Recent Purchases -->
<div class="card">
    <div class="card-header"><span class="card-title">Recent Bulk Purchases</span></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Supplier</th><th>Item</th><th>Qty</th><th>Total</th><th>Paid</th></tr></thead>
            <tbody>
                <?php foreach ($recentPurchases as $rp): ?>
                <tr>
                    <td><?= h($rp['purchase_date']) ?></td>
                    <td><?= h($rp['supplier_name']) ?></td>
                    <td><strong><?= h($rp['item_name']) ?></strong></td>
                    <td><?= (float)$rp['qty'] ?> <?= h($rp['unit']) ?></td>
                    <td><?= formatMoney((float)$rp['total_amount'], $cur) ?></td>
                    <td><?= formatMoney((float)$rp['paid_amount'], $cur) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function syncMatName() {
    const sel = document.getElementById('matSelect');
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.name) {
        document.getElementById('menuItemSelect').value = '';
        document.getElementById('itemNameInput').value = opt.dataset.name;
        document.getElementById('unitInput').value = opt.dataset.unit;
        document.getElementById('pPack').value = 1;
        calcPurTotal();
    }
}
function syncMenuItem() {
    const sel = document.getElementById('menuItemSelect');
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.name) {
        document.getElementById('matSelect').value = '';
        document.getElementById('itemNameInput').value = opt.dataset.name;
        document.getElementById('unitInput').value = 'dabba';
        document.getElementById('pPack').value = opt.dataset.pack || 1;
        calcPurTotal();
    }
}
function calcPurTotal() {
    const q = Number(document.getElementById('pQty').value || 0);
    const p = Math.max(1, Number(document.getElementById('pPack').value || 1));
    const r = Number(document.getElementById('pRate').value || 0);
    const tot = Math.round(q * r);
    document.getElementById('pTotalLabel').textContent = <?= json_encode($cur) ?> + ' ' + tot.toLocaleString();
    document.getElementById('pPaid').value = tot;
    document.getElementById('pTotalUnits').value = (q * p) + ' units';
}
document.addEventListener('DOMContentLoaded', () => {
    linkMethodToAccount('supPayMethod', 'supPayAccount');
    linkMethodToAccount('supPurMethod', 'supPurAccount');
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
