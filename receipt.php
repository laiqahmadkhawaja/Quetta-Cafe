<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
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
$waLines = ["*{$settings['cafe_name']}*", "Bill #: {$order['order_no']}", "Date: " . date('d-M-Y h:i A', strtotime($order['created_at'])), "---"];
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
        @page {
            size: 80mm auto;
            margin: 2mm;
        }
        * {
            box-sizing: border-box;
            color: #000000 !important;
        }
        body {
            font-family: "Consolas", "Courier New", monospace;
            background: #EAEAEA;
            margin: 0;
            padding: 18px 10px;
            color: #000000;
            font-size: 12px;
            line-height: 1.35;
        }
        .ticket {
            width: 80mm;
            max-width: 100%;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 4mm;
            border: 1px solid #000000;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .cafe-title {
            font-size: 16px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }
        .sub-info {
            font-size: 11px;
            font-weight: 600;
        }
        .divider {
            border-top: 1px dashed #000000;
            margin: 7px 0;
        }
        .divider-solid {
            border-top: 2px solid #000000;
            margin: 7px 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
        }
        .meta-table td {
            padding: 1.5px 0;
            vertical-align: top;
        }
        .meta-label {
            font-weight: 700;
            width: 72px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            table-layout: fixed;
        }
        .items-table th {
            border-bottom: 1px solid #000000;
            padding: 4px 0;
            font-weight: 900;
            text-align: left;
        }
        .items-table td {
            padding: 4px 0;
            vertical-align: top;
            word-wrap: break-word;
            border-bottom: 1px dotted #000000;
        }
        .items-table tr:last-child td {
            border-bottom: none;
        }
        .col-item { width: 46%; }
        .col-qty  { width: 14%; text-align: center !important; }
        .col-rate { width: 18%; text-align: right !important; }
        .col-amt  { width: 22%; text-align: right !important; font-weight: 700; }
        .item-note {
            display: block;
            font-size: 10.5px;
            font-weight: 700;
        }
        .totals-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .totals-table td {
            padding: 2.5px 0;
        }
        .grand-total td {
            border-top: 2px solid #000000;
            border-bottom: 2px solid #000000;
            padding: 5px 0;
            font-size: 15px;
            font-weight: 900;
        }
        .footer-note {
            margin-top: 8px;
            font-size: 11.5px;
            font-weight: 700;
        }
        .actions {
            width: 80mm;
            max-width: 100%;
            margin: 14px auto 0;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn {
            flex: 1;
            padding: 10px;
            border: 1px solid #000000;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
            font-family: sans-serif;
            font-size: 13px;
            background: #FFFFFF;
            color: #000000 !important;
        }
        .btn-print { background: #000000; color: #FFFFFF !important; }
        .btn-wa { background: #15803D; color: #FFFFFF !important; border-color: #15803D; }

        @media print {
            body {
                background: #FFFFFF;
                padding: 0;
            }
            .ticket {
                border: none;
                width: 100%;
                padding: 0;
            }
            .actions { display: none; }
        }
    </style>
</head>
<body>
<div class="ticket">
    <div class="center">
        <div class="cafe-title"><?= h($settings['cafe_name']) ?></div>
        <?php if ($settings['address']): ?>
            <div class="sub-info"><?= h($settings['address']) ?></div>
        <?php endif; ?>
        <?php if ($settings['phone']): ?>
            <div class="sub-info">Tel: <?= h($settings['phone']) ?></div>
        <?php endif; ?>
    </div>

    <div class="divider-solid"></div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Bill #:</td>
            <td><strong><?= h($order['order_no']) ?></strong></td>
        </tr>
        <tr>
            <td class="meta-label">Date:</td>
            <td><?= date('d-M-Y h:i A', strtotime($order['created_at'])) ?></td>
        </tr>
        <tr>
            <td class="meta-label">Order:</td>
            <td><?= h($order['order_type']) ?><?= $order['table_no'] ? ' (' . h($order['table_no']) . ')' : '' ?></td>
        </tr>
        <tr>
            <td class="meta-label">Payment:</td>
            <td><strong><?= h($order['payment_method']) ?></strong> [<?= h($order['payment_status']) ?>]</td>
        </tr>
        <?php if ($order['customer_name']): ?>
        <tr>
            <td class="meta-label">Customer:</td>
            <td><strong><?= h($order['customer_name']) ?></strong></td>
        </tr>
        <?php endif; ?>
    </table>

    <div class="divider"></div>

    <table class="items-table">
        <thead>
            <tr>
                <th class="col-item">ITEM</th>
                <th class="col-qty">QTY</th>
                <th class="col-rate">RATE</th>
                <th class="col-amt">AMT</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
                <td class="col-item">
                    <strong><?= h($it['item_name']) ?></strong>
                    <?php if ($it['notes']): ?>
                        <span class="item-note">* <?= h($it['notes']) ?></span>
                    <?php endif; ?>
                </td>
                <td class="col-qty"><?= (int)$it['qty'] ?></td>
                <td class="col-rate"><?= number_format((float)$it['unit_price'], 0) ?></td>
                <td class="col-amt"><?= number_format((float)$it['line_total'], 0) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="divider"></div>

    <table class="totals-table">
        <tr>
            <td>Subtotal</td>
            <td class="right"><?= formatMoney((float)$order['subtotal'], $cur) ?></td>
        </tr>
        <?php if ((float)$order['discount'] > 0): ?>
        <tr>
            <td>Discount</td>
            <td class="right">- <?= formatMoney((float)$order['discount'], $cur) ?></td>
        </tr>
        <?php endif; ?>
        <tr class="grand-total">
            <td>TOTAL</td>
            <td class="right"><?= formatMoney((float)$order['total_amount'], $cur) ?></td>
        </tr>
    </table>

    <div class="center footer-note">
        <?= h($settings['receipt_footer']) ?>
    </div>
</div>

<div class="actions">
    <button onclick="window.print()" class="btn btn-print">🖨️ Print Bill</button>
    <a href="<?= h($waUrl) ?>" target="_blank" class="btn btn-wa">WhatsApp</a>
    <a href="pos.php" class="btn">← Back to POS</a>
</div>
</body>
</html>
