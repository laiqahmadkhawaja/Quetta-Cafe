<?php
$pageTitle = 'Dashboard — ڈیش بورڈ';
require_once __DIR__ . '/includes/header.php';

$today = date('Y-m-d');
$cur = $settings['currency'];

// Today's Sales & Orders
$salesRow = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS total FROM orders WHERE DATE(created_at) = ?");
$salesRow->execute([$today]);
$sales = $salesRow->fetch();

// Today's Chai & Paratha counts
$chaiStmt = $pdo->prepare("
    SELECT COALESCE(SUM(oi.qty), 0)
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    LEFT JOIN menu_items m ON m.id = oi.menu_item_id
    LEFT JOIN categories c ON c.id = m.category_id
    WHERE DATE(o.created_at) = ? AND c.group_type = 'chai'
");
$chaiStmt->execute([$today]);
$chaiToday = (int)$chaiStmt->fetchColumn();

$parathaStmt = $pdo->prepare("
    SELECT COALESCE(SUM(oi.qty), 0)
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    LEFT JOIN menu_items m ON m.id = oi.menu_item_id
    LEFT JOIN categories c ON c.id = m.category_id
    WHERE DATE(o.created_at) = ? AND c.group_type = 'paratha'
");
$parathaStmt->execute([$today]);
$parathaToday = (int)$parathaStmt->fetchColumn();

// Today's Expenses & Supplier Payments
$expStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date = ?");
$expStmt->execute([$today]);
$expensesToday = (float)$expStmt->fetchColumn();

$supPayStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM supplier_payments WHERE payment_date = ?");
$supPayStmt->execute([$today]);
$supPaidToday = (float)$supPayStmt->fetchColumn();

// Top Selling Item Today
$topStmt = $pdo->prepare("
    SELECT oi.item_name, SUM(oi.qty) AS total_qty, SUM(oi.line_total) AS total_rev
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE DATE(o.created_at) = ?
    GROUP BY oi.item_name
    ORDER BY total_qty DESC
    LIMIT 5
");
$topStmt->execute([$today]);
$topItems = $topStmt->fetchAll();
$bestItem = $topItems[0] ?? null;

// Payment Method Breakdown Today
$pmStmt = $pdo->prepare("
    SELECT payment_method, COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS total
    FROM orders
    WHERE DATE(created_at) = ?
    GROUP BY payment_method
");
$pmStmt->execute([$today]);
$paymentRows = $pmStmt->fetchAll();

// Recent Orders
$recentOrders = $pdo->query("
    SELECT o.*, c.name AS customer_name
    FROM orders o
    LEFT JOIN customers c ON c.id = o.customer_id
    ORDER BY o.id DESC
    LIMIT 7
")->fetchAll();

// Low Stock Alerts
$lowStock = $pdo->query("SELECT * FROM raw_materials WHERE current_stock <= min_stock ORDER BY current_stock ASC")->fetchAll();

// Total Supplier Due & Customer Udhaar
$totalSupDue = (float)$pdo->query("SELECT COALESCE(SUM(balance_due),0) FROM suppliers")->fetchColumn();
$totalCustDue = (float)$pdo->query("SELECT COALESCE(SUM(balance_due),0) FROM customers")->fetchColumn();
$accounts = getActiveAccounts($pdo);
?>

<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Today's Sales / آج کی سیل</div>
            <div class="kpi-value"><?= formatMoney((float)$sales['total'], $cur) ?></div>
            <div class="kpi-sub"><?= (int)$sales['cnt'] ?> orders today</div>
        </div>
        <div class="kpi-icon">💰</div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Chai Sold Today / آج کی چائے</div>
            <div class="kpi-value"><?= $chaiToday ?> <small style="font-size:14px; font-weight:600;">cups</small></div>
            <div class="kpi-sub">All tea &amp; kahwa</div>
        </div>
        <div class="kpi-icon">☕</div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Parathas Today / آج کے پراٹھے</div>
            <div class="kpi-value"><?= $parathaToday ?> <small style="font-size:14px; font-weight:600;">pcs</small></div>
            <div class="kpi-sub">Sada, Anda, Aloo &amp; Cheese</div>
        </div>
        <div class="kpi-icon">🫓</div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Today's Expenses / آج کا خرچہ</div>
            <div class="kpi-value" style="color:var(--danger);"><?= formatMoney($expensesToday, $cur) ?></div>
            <div class="kpi-sub">Supplier Paid: <?= formatMoney($supPaidToday, $cur) ?></div>
        </div>
        <div class="kpi-icon">💸</div>
    </div>
</div>

<!-- Quick Actions & Top Item Banner -->
<div class="grid-2" style="margin-bottom: 18px;">
    <div class="card" style="background: linear-gradient(135deg, #2F1B10 0%, #4E2D1A 100%); color: #FFF;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
            <div>
                <div style="font-size:12px; color:#FCD34D; font-weight:700; text-transform:uppercase;">Top Selling Today / آج سب سے زیادہ بکنے والی چیز</div>
                <?php if ($bestItem): ?>
                    <div style="font-size:22px; font-weight:800; margin-top:4px;"><?= h($bestItem['item_name']) ?></div>
                    <div style="font-size:13px; color:#E5D5C5; margin-top:2px;">
                        <?= (int)$bestItem['total_qty'] ?> sold &bull; <?= formatMoney((float)$bestItem['total_rev'], $cur) ?> revenue
                    </div>
                <?php else: ?>
                    <div style="font-size:18px; font-weight:700; margin-top:4px;">No orders yet today</div>
                <?php endif; ?>
            </div>
            <a href="pos.php" class="btn btn-primary">Open POS Billing →</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header" style="margin-bottom:10px;">
            <span class="card-title">Quick Actions &amp; Balances</span>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
            <a href="pos.php" class="btn btn-primary btn-sm">🧾 New Bill</a>
            <a href="expenses.php" class="btn btn-outline btn-sm">💸 Add Expense</a>
            <a href="suppliers.php" class="btn btn-outline btn-sm">🚚 Bulk Purchase</a>
            <a href="reports.php" class="btn btn-outline btn-sm">📈 Daily Closing</a>
        </div>
        <div style="display:flex; gap:16px; font-size:13px; color:var(--muted); flex-wrap:wrap; margin-bottom:10px;">
            <span>Supplier Payable: <strong style="color:var(--danger);"><?= formatMoney($totalSupDue, $cur) ?></strong></span>
            <?php if (!empty($settings['enable_udhaar'])): ?>
            <span>Customer Udhaar: <strong style="color:var(--warning);"><?= formatMoney($totalCustDue, $cur) ?></strong></span>
            <?php endif; ?>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; border-top:1px dashed var(--border); padding-top:10px;">
            <?php foreach ($accounts as $acc): ?>
                <a href="accounts.php?account_id=<?= (int)$acc['id'] ?>" class="badge badge-info" style="font-size:12px; padding:5px 10px;">
                    <?= h($acc['name']) ?>: <?= formatMoney((float)$acc['current_balance'], $cur) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Top 5 Items & Payment Breakdown -->
    <div style="display:flex; flex-direction:column; gap:18px;">
        <div class="card">
            <div class="card-header">
                <span class="card-title">Top Items Today / آج کے مشہور آئٹمز</span>
                <a href="reports.php" class="btn btn-outline btn-sm">Full Report</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Item</th><th>Qty</th><th>Revenue</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($topItems): foreach ($topItems as $ti): ?>
                        <tr>
                            <td><strong><?= h($ti['item_name']) ?></strong></td>
                            <td><span class="badge badge-warning"><?= (int)$ti['total_qty'] ?></span></td>
                            <td><?= formatMoney((float)$ti['total_rev'], $cur) ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="3" style="color:var(--muted);">No sales recorded today.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <span class="card-title">Today's Payment Breakdown</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Method</th><th>Orders</th><th>Amount</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($paymentRows): foreach ($paymentRows as $pm): ?>
                        <tr>
                            <td><strong><?= h($pm['payment_method']) ?></strong></td>
                            <td><?= (int)$pm['cnt'] ?></td>
                            <td><?= formatMoney((float)$pm['total'], $cur) ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="3" style="color:var(--muted);">No payments today.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Orders & Low Stock -->
    <div style="display:flex; flex-direction:column; gap:18px;">
        <div class="card">
            <div class="card-header">
                <span class="card-title">Recent Orders / حالیہ آرڈرز</span>
                <a href="orders.php" class="btn btn-outline btn-sm">View All</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Order #</th><th>Type</th><th>Payment</th><th>Total</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $ro): ?>
                        <tr>
                            <td><strong><?= h($ro['order_no']) ?></strong><br><small style="color:var(--muted);"><?= date('h:i A', strtotime($ro['created_at'])) ?></small></td>
                            <td><?= h($ro['order_type']) ?><?= $ro['table_no'] ? ' (' . h($ro['table_no']) . ')' : '' ?></td>
                            <td>
                                <span class="badge <?= $ro['payment_status'] === 'Paid' ? 'badge-success' : 'badge-warning' ?>">
                                    <?= h($ro['payment_method']) ?>
                                </span>
                            </td>
                            <td><strong><?= formatMoney((float)$ro['total_amount'], $cur) ?></strong></td>
                            <td><a href="receipt.php?id=<?= (int)$ro['id'] ?>" class="btn btn-outline btn-sm">Print</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($lowStock): ?>
        <div class="card" style="border-color:#F59E0B;">
            <div class="card-header">
                <span class="card-title" style="color:var(--warning);">⚠️ Low Stock Alert / کم اسٹاک</span>
                <a href="suppliers.php" class="btn btn-outline btn-sm">Restock</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Material</th><th>Current</th><th>Min</th></tr></thead>
                    <tbody>
                        <?php foreach ($lowStock as $ls): ?>
                        <tr>
                            <td><strong><?= h($ls['name']) ?></strong></td>
                            <td><span class="badge badge-danger"><?= (float)$ls['current_stock'] ?> <?= h($ls['unit']) ?></span></td>
                            <td><?= (float)$ls['min_stock'] ?> <?= h($ls['unit']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
