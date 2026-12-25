<?php
/**
 * Migration 005: Seed default Cash, JazzCash, EasyPaisa, and Bank accounts
 * and backfill existing paid orders, expenses, and supplier/customer payments.
 */
return function (PDO $pdo): void {
    $exists = (int)$pdo->query("SELECT COUNT(*) FROM accounts")->fetchColumn();
    if ($exists > 0) {
        return;
    }

    $defaultAccounts = [
        ['Cash Drawer (Galla)', 'Cash', 'Shop Counter', 10000, 1],
        ['JazzCash Account', 'JazzCash', '0300-1234567', 0, 1],
        ['EasyPaisa Account', 'EasyPaisa', '0345-1234567', 0, 1],
        ['Bank Account (Meezan)', 'Bank', 'PK00MEZN000123456789', 0, 1],
    ];

    $accIds = [];
    $stmtAcc = $pdo->prepare("INSERT INTO accounts (name, account_type, account_number, opening_balance, current_balance, is_default, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $stmtTxn = $pdo->prepare("INSERT INTO account_transactions (account_id, txn_type, amount, reference_type, reference_id, description, txn_date) VALUES (?, ?, ?, ?, ?, ?, ?)");

    foreach ($defaultAccounts as $a) {
        $stmtAcc->execute([$a[0], $a[1], $a[2], $a[3], $a[3], $a[4]]);
        $id = (int)$pdo->lastInsertId();
        $accIds[$a[1]] = $id;
        if ($a[3] > 0) {
            $stmtTxn->execute([$id, 'IN', $a[3], 'opening', null, 'Opening Balance', date('Y-m-d')]);
        }
    }

    // Backfill Paid Orders
    $orders = $pdo->query("SELECT id, order_no, payment_method, total_amount, DATE(created_at) AS dt FROM orders WHERE payment_status = 'Paid' AND account_id IS NULL")->fetchAll();
    foreach ($orders as $o) {
        $aid = $accIds[$o['payment_method']] ?? $accIds['Cash'];
        $pdo->prepare("UPDATE orders SET account_id = ? WHERE id = ?")->execute([$aid, $o['id']]);
        $stmtTxn->execute([$aid, 'IN', $o['total_amount'], 'order', $o['id'], 'Order ' . $o['order_no'], $o['dt']]);
        $pdo->prepare("UPDATE accounts SET current_balance = current_balance + ? WHERE id = ?")->execute([$o['total_amount'], $aid]);
    }

    // Backfill Expenses
    $expenses = $pdo->query("SELECT id, category, amount, payment_method, expense_date FROM expenses WHERE account_id IS NULL")->fetchAll();
    foreach ($expenses as $e) {
        $aid = $accIds[$e['payment_method']] ?? $accIds['Cash'];
        $pdo->prepare("UPDATE expenses SET account_id = ? WHERE id = ?")->execute([$aid, $e['id']]);
        $stmtTxn->execute([$aid, 'OUT', $e['amount'], 'expense', $e['id'], 'Expense: ' . $e['category'], $e['expense_date']]);
        $pdo->prepare("UPDATE accounts SET current_balance = current_balance - ? WHERE id = ?")->execute([$e['amount'], $aid]);
    }

    // Backfill Supplier Payments
    $supPays = $pdo->query("SELECT id, amount, payment_method, payment_date, notes FROM supplier_payments WHERE account_id IS NULL")->fetchAll();
    foreach ($supPays as $sp) {
        $aid = $accIds[$sp['payment_method']] ?? $accIds['Cash'];
        $pdo->prepare("UPDATE supplier_payments SET account_id = ? WHERE id = ?")->execute([$aid, $sp['id']]);
        $stmtTxn->execute([$aid, 'OUT', $sp['amount'], 'supplier_payment', $sp['id'], $sp['notes'] ?: 'Supplier Payment', $sp['payment_date']]);
        $pdo->prepare("UPDATE accounts SET current_balance = current_balance - ? WHERE id = ?")->execute([$sp['amount'], $aid]);
    }

    // Backfill Customer Payments
    $custPays = $pdo->query("SELECT id, amount, payment_method, payment_date, notes FROM customer_payments WHERE account_id IS NULL")->fetchAll();
    foreach ($custPays as $cp) {
        $aid = $accIds[$cp['payment_method']] ?? $accIds['Cash'];
        $pdo->prepare("UPDATE customer_payments SET account_id = ? WHERE id = ?")->execute([$aid, $cp['id']]);
        $stmtTxn->execute([$aid, 'IN', $cp['amount'], 'customer_payment', $cp['id'], $cp['notes'] ?: 'Customer Udhaar Recovery', $cp['payment_date']]);
        $pdo->prepare("UPDATE accounts SET current_balance = current_balance + ? WHERE id = ?")->execute([$cp['amount'], $aid]);
    }
};
