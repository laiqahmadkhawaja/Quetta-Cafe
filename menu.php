<?php
$pageTitle = 'Menu Management — مینو';
require_once __DIR__ . '/includes/header.php';

$cur = $settings['currency'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_category') {
        $name = trim($_POST['cat_name'] ?? '');
        $nameUr = trim($_POST['cat_name_ur'] ?? '');
        $groupType = in_array($_POST['group_type'] ?? '', ['chai', 'paratha', 'nashta', 'sides', 'deals', 'other'], true)
            ? $_POST['group_type']
            : 'other';
        $icon = trim($_POST['icon'] ?? '🍽️') ?: '🍽️';
        if ($name !== '') {
            $nextSort = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories")->fetchColumn();
            $pdo->prepare("INSERT INTO categories (name, name_ur, group_type, icon, sort_order) VALUES (?, ?, ?, ?, ?)")
                ->execute([$name, $nameUr, $groupType, $icon, $nextSort]);
            flash('main', 'Category "' . $name . '" added!');
        }
    } elseif ($action === 'add_item') {
        $catId = (int)$_POST['category_id'];
        $name = trim($_POST['name'] ?? '');
        $nameUr = trim($_POST['name_ur'] ?? '');
        $price = max(0, (float)$_POST['price']);
        $saleUnit = trim($_POST['sale_unit'] ?? 'piece') ?: 'piece';
        $trackStock = isset($_POST['track_stock']) ? 1 : 0;
        $packSize = max(1, (int)($_POST['pack_size'] ?? 1));
        $stockQty = max(0, (float)($_POST['stock_qty'] ?? 0));
        if ($catId && $name !== '') {
            $pdo->prepare("INSERT INTO menu_items (category_id, name, name_ur, price, sale_unit, track_stock, stock_qty, pack_size, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)")
                ->execute([$catId, $name, $nameUr, $price, $saleUnit, $trackStock, $stockQty, $packSize]);
            flash('main', 'Menu item added!');
        }
    } elseif ($action === 'update_price') {
        $id = (int)$_POST['id'];
        $price = max(0, (float)$_POST['price']);
        $saleUnit = trim($_POST['sale_unit'] ?? 'piece') ?: 'piece';
        $packSize = max(1, (int)($_POST['pack_size'] ?? 1));
        $stockQty = max(0, (float)($_POST['stock_qty'] ?? 0));
        $trackStock = isset($_POST['track_stock']) ? 1 : 0;
        $pdo->prepare("UPDATE menu_items SET price = ?, sale_unit = ?, pack_size = ?, stock_qty = ?, track_stock = ? WHERE id = ?")
            ->execute([$price, $saleUnit, $packSize, $stockQty, $trackStock, $id]);
        flash('main', 'Item updated!');
    } elseif ($action === 'toggle_active') {
        $id = (int)$_POST['id'];
        $pdo->prepare("UPDATE menu_items SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
        flash('main', 'Item status updated!');
    }
    header('Location: menu.php');
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, id")->fetchAll();
$items = $pdo->query("SELECT m.*, c.name AS cat_name FROM menu_items m JOIN categories c ON c.id = m.category_id ORDER BY c.sort_order, m.name")->fetchAll();
?>

<div class="grid-2" style="margin-bottom:18px;">
    <div class="card">
        <div class="card-header"><span class="card-title">➕ Add New Menu Item</span></div>
        <form method="POST">
            <input type="hidden" name="action" value="add_item">
            <div class="form-grid">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= h($c['icon']) ?> <?= h($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Price (<?= h($cur) ?>)</label>
                    <input type="number" step="1" name="price" class="form-control" required min="1" placeholder="e.g. 120">
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Item Name (English)</label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Tuc Biscuit / Karak Chai">
                </div>
                <div class="form-group">
                    <label>Item Name (Urdu - Optional)</label>
                    <input type="text" name="name_ur" class="form-control" placeholder="e.g. ٹک بسکٹ">
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Sale Unit (یونٹ)</label>
                    <select name="sale_unit" class="form-control">
                        <option value="cup">cup</option>
                        <option value="piece" selected>piece</option>
                        <option value="packet">packet (پیکٹ)</option>
                        <option value="bottle">bottle (بوتل)</option>
                        <option value="plate">plate</option>
                        <option value="half">half</option>
                        <option value="full">full</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>1 Box / Dabba = ? Units</label>
                    <input type="number" name="pack_size" class="form-control" value="1" min="1" placeholder="e.g. 24 for biscuit box">
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Opening Stock (in Sale Units)</label>
                    <input type="number" step="1" name="stock_qty" class="form-control" value="0" min="0">
                </div>
                <div class="form-group" style="justify-content:center; padding-top:16px;">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" name="track_stock" value="1" style="width:18px; height:18px;">
                        Track Stock (Biscuits / Drinks)
                    </label>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Add to Menu</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">🗂️ Add New Category (کیٹیگری شامل کریں)</span></div>
        <form method="POST">
            <input type="hidden" name="action" value="add_category">
            <div class="form-grid">
                <div class="form-group">
                    <label>Category Name (English)</label>
                    <input type="text" name="cat_name" class="form-control" required placeholder="e.g. Cold Drinks / Shakes">
                </div>
                <div class="form-group">
                    <label>Category Name (Urdu - Optional)</label>
                    <input type="text" name="cat_name_ur" class="form-control" placeholder="e.g. کولڈ ڈرنکس">
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Report Group</label>
                    <select name="group_type" class="form-control">
                        <option value="other">Other / General</option>
                        <option value="chai">Chai / Beverages (چائے کاؤنٹ)</option>
                        <option value="paratha">Parathas (پراٹھا کاؤنٹ)</option>
                        <option value="nashta">Eggs &amp; Nashta</option>
                        <option value="sides">Kabab &amp; Sides</option>
                        <option value="deals">Combos &amp; Deals</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Icon (Emoji)</label>
                    <input type="text" name="icon" class="form-control" value="🍽️" maxlength="8" placeholder="☕ 🫓 🥤">
                </div>
            </div>
            <button type="submit" class="btn btn-outline">Add Category</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">All Menu Items (<?= count($items) ?>)</span></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Category</th><th>Item Name</th><th>Unit / Pack / Stock</th><th>Price</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= h($it['cat_name']) ?></td>
                    <td>
                        <strong><?= h($it['name']) ?></strong>
                        <?php if ($it['name_ur']): ?><br><span class="urdu" style="color:var(--muted); font-size:12.5px;"><?= h($it['name_ur']) ?></span><?php endif; ?>
                    </td>
                    <td colspan="2">
                        <form method="POST" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                            <input type="hidden" name="action" value="update_price">
                            <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                            <input type="text" name="sale_unit" value="<?= h($it['sale_unit']) ?>" title="Sale Unit" class="form-control" style="width:72px; min-height:34px; padding:4px 6px;">
                            <input type="number" name="pack_size" value="<?= (int)$it['pack_size'] ?>" min="1" title="Units per Box" class="form-control" style="width:62px; min-height:34px; padding:4px 6px;">
                            <input type="number" step="1" name="stock_qty" value="<?= (float)$it['stock_qty'] ?>" min="0" title="Stock Qty" class="form-control" style="width:68px; min-height:34px; padding:4px 6px;">
                            <label title="Track Stock?" style="font-size:11px; display:flex; align-items:center; gap:3px;">
                                <input type="checkbox" name="track_stock" value="1" <?= $it['track_stock'] ? 'checked' : '' ?>> Stk
                            </label>
                            <input type="number" step="1" name="price" value="<?= (float)$it['price'] ?>" title="Price" class="form-control" style="width:78px; min-height:34px; padding:4px 8px;">
                            <button type="submit" class="btn btn-outline btn-sm">Save</button>
                        </form>
                    </td>
                    <td>
                        <span class="badge <?= $it['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                            <?= $it['is_active'] ? 'Active' : 'Hidden' ?>
                        </span>
                    </td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-sm"><?= $it['is_active'] ? 'Hide' : 'Enable' ?></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
