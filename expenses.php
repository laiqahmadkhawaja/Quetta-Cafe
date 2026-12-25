<?php
$pageTitle = 'Expenses & Cashbook — خرچہ اور پیمنٹس';
require_once __DIR__ . '/includes/header.php';

$cur = $settings['currency'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_expense') {
    $cat = trim($_POST['category'] ?? 'Miscellaneous');
    $amt = max(0, (float)($_POST['amount'] ?? 0));
    $method = $_POST['payment_method'] ?? 'Cash';
    $accountId = resolveAccountId($pdo, $method, !empty($_POST['account_id']) ? (int)$_POST['account_id'] : null);
    $paidTo = trim($_POST['paid_to'] ?? '');
    $date = $_POST['expense_date'] ?: date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');

    if ($amt > 0) {
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO expenses (category, amount, payment_method, account_id, paid_to, expense_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$cat, $amt, $method, $accountId, $paidTo, $date, $notes]);
        $expId = (int)$pdo->lastInsertId();
        recordAccountTransaction($pdo, $accountId, 'OUT', $amt, 'expense', $expId, 'Expense: ' . $cat . ($paidTo ? ' (' . $paidTo . ')' : ''), $date);
        $pdo->commit();
        flash('main', 'Expense recorded!');
    }
    header('Location: expenses.php?date=' . urlencode($date));
    exit;
}

$filterDate = $_GET['date'] ?? date('Y-m-d');
$accounts = getActiveAccounts($pdo);

$expStmt = $pdo->prepare("SELECT * FROM expenses WHERE expense_date = ? ORDER BY id DESC");
$expStmt->execute([$filterDate]);
$expenses = $expStmt->fetchAll();

// Money In & Money Out for Cashbook
$salesInStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at) = ? AND payment_status = 'Paid'");
$salesInStmt->execute([$filterDate]);
$salesIn = (float)$salesInStmt->fetchColumn();

$custInStmt = $pdo->prepare("SELECT cp.*, c.name AS customer_name FROM customer_payments cp JOIN customers c ON c.id = cp.customer_id WHERE cp.payment_date = ?");
$custInStmt->execute([$filterDate]);
$custPayments = $custInStmt->fetchAll();
$custIn = array_sum(array_column($custPayments, 'amount'));

$supOutStmt = $pdo->prepare("SELECT sp.*, s.name AS supplier_name FROM supplier_payments sp JOIN suppliers s ON s.id = sp.supplier_id WHERE sp.payment_date = ?");
$supOutStmt->execute([$filterDate]);
$supPayments = $supOutStmt->fetchAll();
$supOut = array_sum(array_column($supPayments, 'amount'));

$expOut = array_sum(array_column($expenses, 'amount'));
$totalIn = $salesIn + $custIn;
$totalOut = $expOut + $supOut;
$netCash = $totalIn - $totalOut;
?>

<div class="grid-3" style="margin-bottom:18px;">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Money In (پیمنٹ آئی)</div>
            <div class="kpi-value" style="color:var(--success);"><?= formatMoney($totalIn, $cur) ?></div>
            <div class="kpi-sub">Sales: <?= formatMoney($salesIn, $cur) ?> | Udhaar Rec: <?= formatMoney($custIn, $cur) ?></div>
        </div>
        <div class="kpi-icon">📥</div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Money Out (پیمنٹ دی)</div>
            <div class="kpi-value" style="color:var(--danger);"><?= formatMoney($totalOut, $cur) ?></div>
            <div class="kpi-sub">Expenses: <?= formatMoney($expOut, $cur) ?> | Suppliers: <?= formatMoney($supOut, $cur) ?></div>
        </div>
        <div class="kpi-icon">📤</div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Net Cash Balance</div>
            <div class="kpi-value"><?= formatMoney($netCash, $cur) ?></div>
            <div class="kpi-sub">For <?= h(date('d M Y', strtotime($filterDate))) ?></div>
        </div>
        <div class="kpi-icon">💼</div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:18px;">
    <div class="card">
        <div class="card-header"><span class="card-title">➕ Add Daily Expense (خرچہ درج کریں)</span></div>
        <form method="POST">
            <input type="hidden" name="action" value="add_expense">
            <div class="form-grid">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" class="form-control">
                        <option>Gas / Cylinder</option>
                        <option>Staff Wage / Chaiwala</option>
                        <option>Electricity / Generator</option>
                        <option>Ice &amp; Disposable Cups</option>
                        <option>Shop Rent</option>
                        <option>Repair / Maintenance</option>
                        <option>Miscellaneous</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount (<?= h($cur) ?>)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required min="1">
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Paid To (کس کو دی)</label>
                    <input type="text" name="paid_to" class="form-control" placeholder="e.g. Master Gul / Gas Wala">
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" id="expMethod" class="form-control">
                        <option value="Cash">Cash</option>
                        <option value="JazzCash">JazzCash</option>
                        <option value="EasyPaisa">EasyPaisa</option>
                        <option value="Bank">Bank</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Paid From Account (اکاؤنٹ)</label>
                <select name="account_id" id="expAccount" class="form-control">
                    <?php foreach ($accounts as $acc): ?>
                        <option value="<?= (int)$acc['id'] ?>" data-type="<?= h($acc['account_type']) ?>" data-default="<?= (int)$acc['is_default'] ?>">
                            <?= h($acc['name']) ?> (<?= formatMoney((float)$acc['current_balance'], $cur) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="expense_date" class="form-control" value="<?= h($filterDate) ?>">
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <input type="text" name="notes" class="form-control" placeholder="Optional details">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Expense</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">📅 Cashbook Date Filter</span>
        </div>
        <form method="GET" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap; margin-bottom:16px;">
            <div class="form-group" style="margin-bottom:0;">
                <label>Select Date</label>
                <input type="date" name="date" class="form-control" value="<?= h($filterDate) ?>">
            </div>
            <button type="submit" class="btn btn-primary">View</button>
            <a href="expenses.php" class="btn btn-outline">Today</a>
        </form>

        <div class="card-title" style="margin-bottom:8px;">Payments Made &amp; Received (<?= h($filterDate) ?>)</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Type</th><th>Party</th><th>Method</th><th>Amount</th></tr></thead>
                <tbody>
                    <?php foreach ($supPayments as $sp): ?>
                    <tr>
                        <td><span class="badge badge-danger">Paid Out</span></td>
                        <td><?= h($sp['supplier_name']) ?> <small style="color:var(--muted);">(Supplier)</small></td>
                        <td><?= h($sp['payment_method']) ?></td>
                        <td><strong>- <?= formatMoney((float)$sp['amount'], $cur) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php foreach ($custPayments as $cp): ?>
                    <tr>
                        <td><span class="badge badge-success">Received</span></td>
                        <td><?= h($cp['customer_name']) ?> <small style="color:var(--muted);">(Customer)</small></td>
                        <td><?= h($cp['payment_method']) ?></td>
                        <td><strong>+ <?= formatMoney((float)$cp['amount'], $cur) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$supPayments && !$custPayments): ?>
                    <tr><td colspan="4" style="color:var(--muted);">No supplier/customer payments on this date.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Daily Expenses List (<?= h($filterDate) ?>)</span></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Category</th><th>Paid To</th><th>Method</th><th>Notes</th><th>Amount</th></tr></thead>
            <tbody>
                <?php if ($expenses): foreach ($expenses as $e): ?>
                <tr>
                    <td><strong><?= h($e['category']) ?></strong></td>
                    <td><?= h($e['paid_to'] ?: '-') ?></td>
                    <td><?= h($e['payment_method']) ?></td>
                    <td><?= h($e['notes']) ?></td>
                    <td><strong style="color:var(--danger);"><?= formatMoney((float)$e['amount'], $cur) ?></strong></td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="5" style="color:var(--muted);">No expenses recorded for this date.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => linkMethodToAccount('expMethod', 'expAccount'));
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
