<?php
$pageTitle = 'Accounts & Wallets — اکاؤنٹس کا مکمل حساب';
require_once __DIR__ . '/includes/header.php';

$cur = $settings['currency'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_account') {
        $name = trim($_POST['name'] ?? '');
        $type = in_array($_POST['account_type'] ?? '', ['Cash', 'JazzCash', 'EasyPaisa', 'Bank'], true) ? $_POST['account_type'] : 'Cash';
        $num = trim($_POST['account_number'] ?? '');
        $opening = (float)($_POST['opening_balance'] ?? 0);
        $isDefault = isset($_POST['is_default']) ? 1 : 0;

        if ($name !== '') {
            $pdo->beginTransaction();
            if ($isDefault) {
                $pdo->prepare("UPDATE accounts SET is_default = 0 WHERE account_type = ?")->execute([$type]);
            }
            $pdo->prepare("INSERT INTO accounts (name, account_type, account_number, opening_balance, current_balance, is_default, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)")
                ->execute([$name, $type, $num, $opening, $opening, $isDefault]);
            $newId = (int)$pdo->lastInsertId();
            if ($opening != 0.0) {
                $pdo->prepare("INSERT INTO account_transactions (account_id, txn_type, amount, reference_type, reference_id, description, txn_date) VALUES (?, ?, ?, 'opening', NULL, 'Opening Balance', CURDATE())")
                    ->execute([$newId, $opening > 0 ? 'IN' : 'OUT', abs($opening)]);
            }
            $pdo->commit();
            flash('main', 'Account "' . $name . '" added!');
        }
    } elseif ($action === 'transfer') {
        $fromId = (int)$_POST['from_account_id'];
        $toId = (int)$_POST['to_account_id'];
        $amt = max(0, (float)($_POST['amount'] ?? 0));
        $date = $_POST['txn_date'] ?: date('Y-m-d');
        $note = trim($_POST['note'] ?? 'Account Transfer');

        if ($fromId && $toId && $fromId !== $toId && $amt > 0) {
            $fromName = $pdo->query("SELECT name FROM accounts WHERE id = " . $fromId)->fetchColumn();
            $toName = $pdo->query("SELECT name FROM accounts WHERE id = " . $toId)->fetchColumn();
            $pdo->beginTransaction();
            recordAccountTransaction($pdo, $fromId, 'OUT', $amt, 'transfer', $toId, 'Transfer to ' . $toName . ($note ? " ($note)" : ''), $date);
            recordAccountTransaction($pdo, $toId, 'IN', $amt, 'transfer', $fromId, 'Transfer from ' . $fromName . ($note ? " ($note)" : ''), $date);
            $pdo->commit();
            flash('main', 'Transfer of ' . formatMoney($amt, $cur) . ' completed!');
        } else {
            flash('main', 'Select two different accounts and a valid amount.', 'danger');
        }
    }
    header('Location: accounts.php');
    exit;
}

$accounts = getActiveAccounts($pdo);
$filterAccId = (int)($_GET['account_id'] ?? 0);
$filterDate = $_GET['date'] ?? '';

$where = [];
$params = [];
if ($filterAccId > 0) {
    $where[] = "t.account_id = ?";
    $params[] = $filterAccId;
}
if ($filterDate !== '') {
    $where[] = "t.txn_date = ?";
    $params[] = $filterDate;
}
$sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmtTxns = $pdo->prepare("
    SELECT t.*, a.name AS account_name, a.account_type
    FROM account_transactions t
    JOIN accounts a ON a.id = t.account_id
    $sqlWhere
    ORDER BY t.id DESC
    LIMIT 60
");
$stmtTxns->execute($params);
$txns = $stmtTxns->fetchAll();

$typeIcons = ['Cash' => '💵', 'JazzCash' => '📱', 'EasyPaisa' => '📲', 'Bank' => '🏦'];
?>

<!-- Live Account Balances -->
<div class="grid-4" style="margin-bottom:18px;">
    <?php foreach ($accounts as $acc): ?>
    <div class="kpi-card">
        <div>
            <div class="kpi-label"><?= h($acc['name']) ?></div>
            <div class="kpi-value" style="color:<?= (float)$acc['current_balance'] >= 0 ? 'var(--text)' : 'var(--danger)' ?>;">
                <?= formatMoney((float)$acc['current_balance'], $cur) ?>
            </div>
            <div class="kpi-sub">
                <?= h($acc['account_type']) ?><?= $acc['account_number'] ? ' • ' . h($acc['account_number']) : '' ?>
                <?= $acc['is_default'] ? ' <span class="badge badge-info">Default</span>' : '' ?>
            </div>
        </div>
        <div class="kpi-icon"><?= $typeIcons[$acc['account_type']] ?? '💰' ?></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="grid-2" style="margin-bottom:18px;">
    <!-- Transfer Between Accounts -->
    <div class="card">
        <div class="card-header"><span class="card-title">🔄 Transfer Between Accounts (رقم ٹرانسفر)</span></div>
        <form method="POST">
            <input type="hidden" name="action" value="transfer">
            <div class="form-grid">
                <div class="form-group">
                    <label>From Account (کس سے)</label>
                    <select name="from_account_id" class="form-control" required>
                        <?php foreach ($accounts as $a): ?>
                            <option value="<?= (int)$a['id'] ?>"><?= h($a['name']) ?> (<?= formatMoney((float)$a['current_balance'], $cur) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>To Account (کس میں)</label>
                    <select name="to_account_id" class="form-control" required>
                        <?php foreach ($accounts as $idx => $a): ?>
                            <option value="<?= (int)$a['id'] ?>" <?= $idx === 1 ? 'selected' : '' ?>><?= h($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Amount (<?= h($cur) ?>)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required min="1">
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="txn_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Note</label>
                <input type="text" name="note" class="form-control" placeholder="e.g. Cash deposited to Bank / JazzCash withdrawal">
            </div>
            <button type="submit" class="btn btn-primary">Transfer Money</button>
        </form>
    </div>

    <!-- Add New Account -->
    <div class="card">
        <div class="card-header"><span class="card-title">➕ Add New Account / Wallet</span></div>
        <form method="POST">
            <input type="hidden" name="action" value="add_account">
            <div class="form-grid">
                <div class="form-group">
                    <label>Account Name</label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. HBL Bank / JazzCash 2">
                </div>
                <div class="form-group">
                    <label>Linked Payment Method</label>
                    <select name="account_type" class="form-control" required>
                        <option value="Cash">Cash</option>
                        <option value="JazzCash">JazzCash</option>
                        <option value="EasyPaisa">EasyPaisa</option>
                        <option value="Bank">Bank</option>
                    </select>
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Account / Mobile #</label>
                    <input type="text" name="account_number" class="form-control" placeholder="03xx-xxxxxxx or IBAN">
                </div>
                <div class="form-group">
                    <label>Opening Balance (<?= h($cur) ?>)</label>
                    <input type="number" step="0.01" name="opening_balance" class="form-control" value="0">
                </div>
            </div>
            <div class="form-group" style="flex-direction:row; align-items:center; gap:8px;">
                <input type="checkbox" id="isDefaultAcc" name="is_default" value="1" style="width:18px; height:18px;">
                <label for="isDefaultAcc" style="margin:0;">Set as Default account for this payment method</label>
            </div>
            <button type="submit" class="btn btn-outline">Add Account</button>
        </form>
    </div>
</div>

<!-- Account Statement / Ledger -->
<div class="card">
    <div class="card-header" style="flex-wrap:wrap;">
        <span class="card-title">📒 Account Ledger / کھاتہ تفصیل</span>
        <form method="GET" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <select name="account_id" class="form-control" style="width:auto; min-height:36px; padding:4px 10px;">
                <option value="0">All Accounts</option>
                <?php foreach ($accounts as $a): ?>
                    <option value="<?= (int)$a['id'] ?>" <?= $filterAccId === (int)$a['id'] ? 'selected' : '' ?>><?= h($a['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="date" class="form-control" value="<?= h($filterDate) ?>" style="width:auto; min-height:36px; padding:4px 10px;">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="accounts.php" class="btn btn-outline btn-sm">Reset</a>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Account</th>
                    <th>Description</th>
                    <th>Type</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($txns): foreach ($txns as $t): ?>
                <tr>
                    <td><?= h($t['txn_date']) ?></td>
                    <td><strong><?= h($t['account_name']) ?></strong> <small style="color:var(--muted);">(<?= h($t['account_type']) ?>)</small></td>
                    <td><?= h($t['description']) ?></td>
                    <td>
                        <span class="badge <?= $t['txn_type'] === 'IN' ? 'badge-success' : 'badge-danger' ?>">
                            <?= $t['txn_type'] === 'IN' ? 'IN (آیا)' : 'OUT (گیا)' ?>
                        </span>
                    </td>
                    <td>
                        <strong style="color:<?= $t['txn_type'] === 'IN' ? 'var(--success)' : 'var(--danger)' ?>;">
                            <?= $t['txn_type'] === 'IN' ? '+' : '-' ?> <?= formatMoney((float)$t['amount'], $cur) ?>
                        </strong>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="5" style="color:var(--muted);">No transactions found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
