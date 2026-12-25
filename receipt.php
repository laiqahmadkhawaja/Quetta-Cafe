<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$settings = getSettings($pdo);
$cur = $settings['currency'];

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT o.*, c.name AS customer_name FROM orders o LEFT JOIN customers c ON c.id = o.customer_id WHERE o.id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    die('Order not found.');
}

$stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();

// Build WhatsApp share text
$waLines = ["*{$settings['cafe_name']}*", "Order: {$order['order_no']}", "Date: " . date('d-M-Y h:i A', strtotime($order['created_at'])), "---"];
foreach ($items as $it) {
    $waLines[] = "{$it['qty']}x {$it['item_name']} = {$cur} " . number_format($it['line_total'], 0);
}
$waLines[] = "---";
$waLines[] = "*Total: {$cur} " . number_format($order['total_amount'], 0) . "* ({$order['payment_method']})";
$waUrl = "https://wa.me/?text=" . rawurlencode(implode("\n", $waLines));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt <?= h($order['order_no']) ?></title>
    <style>
        body { font-family: 'Courier New', monospace; background: #F3EFEA; padding: 20px; }
        .ticket {
            width: 300px;
            margin: 0 auto;
            background: #FFF;
            padding: 16px;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
        }
        .center { text-align: center; }
        .divider { border-top: 1px dashed #333; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 4px 0; text-align: left; }
        .right { text-align: right; }
        .actions { width: 300px; margin: 14px auto 0; display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { flex: 1; padding: 10px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; text-align: center; text-decoration: none; font-family: sans-serif; font-size: 13px; }
        .btn-print { background: #C86D1A; color: #FFF; }
        .btn-wa { background: #15803D; color: #FFF; }
        .btn-back { background: #E5E7EB; color: #111; }
        @media print {
            body { background: #FFF; padding: 0; }
            .ticket { box-shadow: none; width: 100%; max-width: 80mm; padding: 4px; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
<div class="ticket">
    <div class="center">
        <strong style="font-size:16px;"><?= h($settings['cafe_name']) ?></strong><br>
        <?php if ($settings['address']): ?><small><?= h($settings['address']) ?></small><br><?php endif; ?>
        <?php if ($settings['phone']): ?><small>Tel: <?= h($settings['phone']) ?></small><br><?php endif; ?>
    </div>
    <div class="divider"></div>
    <div style="font-size:12px;">
        <strong>Bill #:</strong> <?= h($order['order_no']) ?><br>
        <strong>Date:</strong> <?= date('d-M-Y h:i A', strtotime($order['created_at'])) ?><br>
        <strong>Type:</strong> <?= h($order['order_type']) ?> <?= $order['table_no'] ? '(' . h($order['table_no']) . ')' : '' ?><br>
        <strong>Payment:</strong> <?= h($order['payment_method']) ?> (<?= h($order['payment_status']) ?>)
        <?php if ($order['customer_name']): ?><br><strong>Customer:</strong> <?= h($order['customer_name']) ?><?php endif; ?>
    </div>
    <div class="divider"></div>
    <table>
        <thead>
            <tr><th>Item</th><th class="right">Qty</th><th class="right">Amt</th></tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
                <td>
                    <?= h($it['item_name']) ?>
                    <?php if ($it['notes']): ?><br><small style="color:#555;">(<?= h($it['notes']) ?>)</small><?php endif; ?>
                </td>
                <td class="right"><?= (int)$it['qty'] ?></td>
                <td class="right"><?= number_format((float)$it['line_total'], 0) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="divider"></div>
    <table>
        <tr><td>Subtotal</td><td class="right"><?= formatMoney((float)$order['subtotal'], $cur) ?></td></tr>
        <?php if ((float)$order['discount'] > 0): ?>
        <tr><td>Discount</td><td class="right">- <?= formatMoney((float)$order['discount'], $cur) ?></td></tr>
        <?php endif; ?>
        <tr style="font-size:15px; font-weight:bold;">
            <td>TOTAL</td>
            <td class="right"><?= formatMoney((float)$order['total_amount'], $cur) ?></td>
        </tr>
    </table>
    <div class="divider"></div>
    <div class="center" style="font-size:12px;">
        <?= h($settings['receipt_footer']) ?>
    </div>
</div>

<div class="actions">
    <button onclick="window.print()" class="btn btn-print">🖨️ Print Bill</button>
    <a href="<?= h($waUrl) ?>" target="_blank" class="btn btn-wa">WhatsApp</a>
    <a href="pos.php" class="btn btn-back">← Back to POS</a>
</div>
</body>
</html>
