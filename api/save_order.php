<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['items']) || !is_array($input['items'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Cart is empty']);
    exit;
}

$pdo = getPDO();
$user = currentUser();

$orderType = in_array($input['order_type'] ?? '', ['Dine-In', 'Takeaway', 'Delivery']) ? $input['order_type'] : 'Dine-In';
$tableNo = trim((string)($input['table_no'] ?? ''));
$paymentMethod = in_array($input['payment_method'] ?? '', ['Cash', 'JazzCash', 'EasyPaisa', 'Bank', 'Udhaar']) ? $input['payment_method'] : 'Cash';
$accountId = ($paymentMethod === 'Udhaar') ? null : resolveAccountId($pdo, $paymentMethod, !empty($input['account_id']) ? (int)$input['account_id'] : null);
$customerId = !empty($input['customer_id']) ? (int)$input['customer_id'] : null;
$discount = max(0, (float)($input['discount'] ?? 0));

if ($paymentMethod === 'Udhaar' && !$customerId) {
    echo json_encode(['ok' => false, 'error' => 'Please select a customer for Udhaar']);
    exit;
}

$paymentStatus = ($paymentMethod === 'Udhaar') ? 'Pending' : 'Paid';

try {
    $pdo->beginTransaction();

    $subtotal = 0;
    $cleanItems = [];
    $stmtPrice = $pdo->prepare("SELECT id, name, price, track_stock FROM menu_items WHERE id = ? AND is_active = 1");

    foreach ($input['items'] as $item) {
        $id = (int)($item['id'] ?? 0);
        $qty = max(1, (int)($item['qty'] ?? 1));
        $notes = trim((string)($item['notes'] ?? ''));

        $stmtPrice->execute([$id]);
        $row = $stmtPrice->fetch();
        if (!$row) {
            continue;
        }
        $lineTotal = (float)$row['price'] * $qty;
        $subtotal += $lineTotal;
        $cleanItems[] = [
            'menu_item_id' => $row['id'],
            'item_name'    => $row['name'],
            'qty'          => $qty,
            'unit_price'   => (float)$row['price'],
            'line_total'   => $lineTotal,
            'notes'        => $notes,
            'track_stock'  => (int)$row['track_stock'],
        ];
    }

    if (empty($cleanItems)) {
        throw new Exception('No valid items in order');
    }

    $total = max(0, $subtotal - $discount);
    $todayCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $orderNo = 'QC-' . date('ymd') . '-' . str_pad((string)($todayCount + 1), 3, '0', STR_PAD_LEFT);

    $stmtOrd = $pdo->prepare("
        INSERT INTO orders (order_no, order_type, table_no, payment_method, payment_status, account_id, customer_id, subtotal, discount, total_amount, user_id, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmtOrd->execute([$orderNo, $orderType, $tableNo, $paymentMethod, $paymentStatus, $accountId, $customerId, $subtotal, $discount, $total, $user['id']]);
    $orderId = (int)$pdo->lastInsertId();

    $stmtItem = $pdo->prepare("
        INSERT INTO order_items (order_id, menu_item_id, item_name, qty, unit_price, line_total, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmtDeduct = $pdo->prepare("UPDATE menu_items SET stock_qty = GREATEST(0, stock_qty - ?) WHERE id = ? AND track_stock = 1");
    foreach ($cleanItems as $ci) {
        $stmtItem->execute([$orderId, $ci['menu_item_id'], $ci['item_name'], $ci['qty'], $ci['unit_price'], $ci['line_total'], $ci['notes']]);
        if (!empty($ci['track_stock'])) {
            $stmtDeduct->execute([$ci['qty'], $ci['menu_item_id']]);
        }
    }

    if ($paymentMethod === 'Udhaar' && $customerId) {
        $pdo->prepare("UPDATE customers SET balance_due = balance_due + ? WHERE id = ?")->execute([$total, $customerId]);
    } elseif ($paymentStatus === 'Paid' && $accountId) {
        recordAccountTransaction($pdo, $accountId, 'IN', $total, 'order', $orderId, 'Order ' . $orderNo);
    }

    $pdo->commit();
    echo json_encode(['ok' => true, 'order_id' => $orderId, 'order_no' => $orderNo]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
