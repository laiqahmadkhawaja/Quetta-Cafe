<?php
$pageTitle = 'Customer Udhaar — کسٹمر کھاتہ';
require_once __DIR__ . '/includes/header.php';

$cur = $settings['currency'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_customer') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($name !== '') {
            $pdo->prepare("INSERT INTO customers (name, phone, balance_due) VALUES (?, ?, 0)")->execute([$name, $phone]);
            flash('main', 'Customer added!');
        }
    } elseif ($action === 'receive_payment') {
        $cid = (int)$_POST['customer_id'];
        $amt = max(0, (float)$_POST['amount']);
        $method = $_POST['payment_method'] ?? 'Cash';
        $date = $_POST['payment_date'] ?: date('Y-m-d');
        $notes = trim($_POST['notes'] ?? 'Udhaar recovery');
        if ($cid && $amt > 0) {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO customer_payments (customer_id, amount, payment_method, payment_date, notes) VALUES (?, ?, ?, ?, ?)")
                ->execute([$cid, $amt, $method, $date, $notes]);
            $pdo->prepare("UPDATE customers SET balance_due = GREATEST(0, balance_due - ?) WHERE id = ?")
                ->execute([$amt, $cid]);
            $pdo->commit();
            flash('main', 'Payment received from customer!');
        }
    }
    header('Location: customers.php');
    exit;
}

$customers = $pdo->query("SELECT * FROM customers ORDER BY balance_due DESC, name ASC")->fetchAll();
?>

<div class="grid-2" style="margin-bottom:18px;">
    <div class="card">
        <div class="card-header"><span class="card-title">➕ Add Regular Customer</span></div>
        <form method="POST">
            <input type="hidden" name="action" value="add_customer">
            <div class="form-grid">
                <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" required placeholder="e.g. Ustad Majeed"></div>
                <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" placeholder="03xx-xxxxxxx"></div>
            </div>
            <button type="submit" class="btn btn-primary">Add Customer</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">💵 Receive Udhaar Payment (وصولی)</span></div>
        <form method="POST">
            <input type="hidden" name="action" value="receive_payment">
            <div class="form-grid">
                <div class="form-group">
                    <label>Customer</label>
                    <select name="customer_id" class="form-control" required>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?> (Due: <?= formatMoney((float)$c['balance_due'], $cur) ?>)</option>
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
                    <select name="payment_method" class="form-control">
                        <option>Cash</option>
                        <option>JazzCash</option>
                        <option>EasyPaisa</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-success">Receive Payment</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Customer Udhaar Ledger</span></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Customer</th><th>Phone</th><th>Balance Due</th></tr></thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                <tr>
                    <td><strong><?= h($c['name']) ?></strong></td>
                    <td><?= h($c['phone']) ?></td>
                    <td>
                        <span class="badge <?= (float)$c['balance_due'] > 0 ? 'badge-warning' : 'badge-success' ?>">
                            <?= formatMoney((float)$c['balance_due'], $cur) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
