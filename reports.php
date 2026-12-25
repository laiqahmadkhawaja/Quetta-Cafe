<?php
$pageTitle = 'Daily Reports & Closing — رپورٹس';
require_once __DIR__ . '/includes/header.php';

$cur = $settings['currency'];
$fromDate = $_GET['from'] ?? date('Y-m-d');
$toDate = $_GET['to'] ?? date('Y-m-d');

// Total Sales
$salesStmt = $pdo->prepare("
    SELECT COUNT(*) AS cnt,
           COALESCE(SUM(total_amount),0) AS total,
           COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN total_amount ELSE 0 END),0) AS paid_total,
           COALESCE(SUM(CASE WHEN payment_status = 'Pending' THEN total_amount ELSE 0 END),0) AS udhaar_total
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$salesStmt->execute([$fromDate, $toDate]);
$sales = $salesStmt->fetch();

// Expenses & Supplier Payments
$expStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?");
$expStmt->execute([$fromDate, $toDate]);
$expTotal = (float)$expStmt->fetchColumn();

$supStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM supplier_payments WHERE payment_date BETWEEN ? AND ?");
$supStmt->execute([$fromDate, $toDate]);
$supTotal = (float)$supStmt->fetchColumn();

$custRecStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM customer_payments WHERE payment_date BETWEEN ? AND ?");
$custRecStmt->execute([$fromDate, $toDate]);
$custRecTotal = (float)$custRecStmt->fetchColumn();

// Category Breakdown
$catStmt = $pdo->prepare("
    SELECT COALESCE(c.name, 'Other') AS cat_name, SUM(oi.qty) AS qty_sold, SUM(oi.line_total) AS revenue
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    LEFT JOIN menu_items m ON m.id = oi.menu_item_id
    LEFT JOIN categories c ON c.id = m.category_id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY cat_name
    ORDER BY revenue DESC
");
$catStmt->execute([$fromDate, $toDate]);
$catRows = $catStmt->fetchAll();

// Item-wise Sales Ranking
$itemStmt = $pdo->prepare("
    SELECT oi.item_name, SUM(oi.qty) AS qty_sold, SUM(oi.line_total) AS revenue
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY oi.item_name
    ORDER BY qty_sold DESC
");
$itemStmt->execute([$fromDate, $toDate]);
$itemRows = $itemStmt->fetchAll();

$netCash = ((float)$sales['paid_total'] + $custRecTotal) - ($expTotal + $supTotal);
?>

<div class="card no-print" style="margin-bottom:18px;">
    <form method="GET" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
        <div class="form-group" style="margin-bottom:0;">
            <label>From Date</label>
            <input type="date" name="from" class="form-control" value="<?= h($fromDate) ?>">
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label>To Date</label>
            <input type="date" name="to" class="form-control" value="<?= h($toDate) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Generate Report</button>
        <a href="reports.php" class="btn btn-outline">Today</a>
        <button type="button" class="btn btn-outline" onclick="window.print()">🖨️ Print Closing</button>
    </form>
</div>

<div class="grid-4" style="margin-bottom:18px;">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Sales</div>
            <div class="kpi-value"><?= formatMoney((float)$sales['total'], $cur) ?></div>
            <div class="kpi-sub"><?= (int)$sales['cnt'] ?> orders</div>
        </div>
        <div class="kpi-icon">💰</div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Cash + Digital Received</div>
            <div class="kpi-value" style="color:var(--success);"><?= formatMoney((float)$sales['paid_total'] + $custRecTotal, $cur) ?></div>
            <div class="kpi-sub">Udhaar Given: <?= formatMoney((float)$sales['udhaar_total'], $cur) ?></div>
        </div>
        <div class="kpi-icon">📥</div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Expenses + Suppliers</div>
            <div class="kpi-value" style="color:var(--danger);"><?= formatMoney($expTotal + $supTotal, $cur) ?></div>
            <div class="kpi-sub">Exp: <?= formatMoney($expTotal, $cur) ?> | Sup: <?= formatMoney($supTotal, $cur) ?></div>
        </div>
        <div class="kpi-icon">📤</div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Net Cash in Hand</div>
            <div class="kpi-value"><?= formatMoney($netCash, $cur) ?></div>
            <div class="kpi-sub">Closing Balance</div>
        </div>
        <div class="kpi-icon">🔐</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><span class="card-title">Category-wise Breakdown (چائے بمقابلہ پراٹھا)</span></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Category</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php if ($catRows): foreach ($catRows as $cr): ?>
                    <tr>
                        <td><strong><?= h($cr['cat_name']) ?></strong></td>
                        <td><?= (int)$cr['qty_sold'] ?></td>
                        <td><strong><?= formatMoney((float)$cr['revenue'], $cur) ?></strong></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="3" style="color:var(--muted);">No data in selected range.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Item-wise Sales Ranking (سب سے زیادہ بکنے والے آئٹمز)</span></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>Item Name</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php if ($itemRows): $rank = 1; foreach ($itemRows as $ir): ?>
                    <tr>
                        <td><?= $rank++ ?></td>
                        <td><strong><?= h($ir['item_name']) ?></strong></td>
                        <td><span class="badge badge-warning"><?= (int)$ir['qty_sold'] ?></span></td>
                        <td><?= formatMoney((float)$ir['revenue'], $cur) ?></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="4" style="color:var(--muted);">No items sold in selected range.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
