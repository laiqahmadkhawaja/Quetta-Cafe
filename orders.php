<?php
$pageTitle = 'Orders History — آرڈرز';
require_once __DIR__ . '/includes/header.php';

$cur = $settings['currency'];

// Mark pending Udhaar order as paid
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_paid_id'])) {
    $oid = (int)$_POST['mark_paid_id'];
    $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND payment_status = 'Pending'");
    $ord->execute([$oid]);
    $row = $ord->fetch();
    if ($row) {
        $accId = resolveAccountId($pdo, 'Cash');
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE orders SET payment_status = 'Paid', payment_method = 'Cash', account_id = ? WHERE id = ?")->execute([$accId, $oid]);
        if ($row['customer_id']) {
            $pdo->prepare("UPDATE customers SET balance_due = GREATEST(0, balance_due - ?) WHERE id = ?")
                ->execute([$row['total_amount'], $row['customer_id']]);
            $pdo->prepare("INSERT INTO customer_payments (customer_id, amount, payment_method, account_id, payment_date, notes) VALUES (?, ?, 'Cash', ?, CURDATE(), ?)")
                ->execute([$row['customer_id'], $row['total_amount'], $accId, 'Settled order ' . $row['order_no']]);
        }
        recordAccountTransaction($pdo, $accId, 'IN', (float)$row['total_amount'], 'order', $oid, 'Settled Udhaar Order ' . $row['order_no']);
        $pdo->commit();
        flash('main', 'Order ' . $row['order_no'] . ' marked as Paid!');
    }
    header('Location: orders.php');
    exit;
}

$filterDate = $_GET['date'] ?? date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT o.*, c.name AS customer_name
    FROM orders o
    LEFT JOIN customers c ON c.id = o.customer_id
    WHERE DATE(o.created_at) = ?
    ORDER BY o.id DESC
");
$stmt->execute([$filterDate]);
$orders = $stmt->fetchAll();
?>

<div class="card" style="margin-bottom:16px;">
    <form method="GET" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
        <div class="form-group" style="margin-bottom:0;">
            <label>Filter by Date</label>
            <input type="date" name="date" class="form-control" value="<?= h($filterDate) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Show Orders</button>
        <a href="orders.php" class="btn btn-outline">Today</a>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Orders for <?= h(date('d M Y', strtotime($filterDate))) ?> (<?= count($orders) ?>)</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Time</th>
                    <th>Type / Table</th>
                    <th>Payment</th>
                    <th>Total</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders): foreach ($orders as $o): ?>
                <tr>
                    <td><strong><?= h($o['order_no']) ?></strong></td>
                    <td><?= date('h:i A', strtotime($o['created_at'])) ?></td>
                    <td>
                        <?= h($o['order_type']) ?>
                        <?= $o['table_no'] ? ' - ' . h($o['table_no']) : '' ?>
                        <?= $o['customer_name'] ? '<br><small style="color:var(--muted);">' . h($o['customer_name']) . '</small>' : '' ?>
                    </td>
                    <td>
                        <span class="badge <?= $o['payment_status'] === 'Paid' ? 'badge-success' : 'badge-warning' ?>">
                            <?= h($o['payment_method']) ?> (<?= h($o['payment_status']) ?>)
                        </span>
                    </td>
                    <td><strong><?= formatMoney((float)$o['total_amount'], $cur) ?></strong></td>
                    <td style="display:flex; gap:6px; flex-wrap:wrap;">
                        <a href="receipt.php?id=<?= (int)$o['id'] ?>" class="btn btn-outline btn-sm">Receipt</a>
                        <?php if ($o['payment_status'] === 'Pending'): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Mark this bill as Paid in Cash?')">
                            <input type="hidden" name="mark_paid_id" value="<?= (int)$o['id'] ?>">
                            <button type="submit" class="btn btn-success btn-sm">Mark Paid</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="6" style="color:var(--muted);">No orders found for this date.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
