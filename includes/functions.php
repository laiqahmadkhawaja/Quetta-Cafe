<?php
function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function getSettings(PDO $pdo): array {
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $row = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
    $settings = $row ?: [
        'cafe_name'      => 'Quetta Cafe',
        'cafe_tagline'   => 'Chai & Paratha',
        'phone'          => '',
        'address'        => '',
        'currency'       => 'Rs.',
        'receipt_footer' => 'Shukriya!',
        'enable_udhaar'  => 1,
    ];
    return $settings;
}

function formatMoney(float $amount, string $currency = 'Rs.'): string {
    return $currency . ' ' . number_format($amount, 0);
}

function flash(string $key, ?string $message = null, string $type = 'success'): ?array {
    if ($message !== null) {
        $_SESSION['flash_' . $key] = ['msg' => $message, 'type' => $type];
        return null;
    }
    if (!empty($_SESSION['flash_' . $key])) {
        $data = $_SESSION['flash_' . $key];
        unset($_SESSION['flash_' . $key]);
        return $data;
    }
    return null;
}

function getActiveAccounts(PDO $pdo): array {
    return $pdo->query("SELECT * FROM accounts WHERE is_active = 1 ORDER BY FIELD(account_type, 'Cash','JazzCash','EasyPaisa','Bank'), is_default DESC, id ASC")->fetchAll();
}

function resolveAccountId(PDO $pdo, string $paymentMethod, ?int $explicitAccountId = null): ?int {
    if ($explicitAccountId) {
        $stmt = $pdo->prepare("SELECT id FROM accounts WHERE id = ? AND is_active = 1");
        $stmt->execute([$explicitAccountId]);
        $found = $stmt->fetchColumn();
        if ($found) {
            return (int)$found;
        }
    }
    $stmt = $pdo->prepare("SELECT id FROM accounts WHERE account_type = ? AND is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1");
    $stmt->execute([$paymentMethod]);
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }
    $fallback = $pdo->query("SELECT id FROM accounts WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
    return $fallback ? (int)$fallback : null;
}

function recordAccountTransaction(PDO $pdo, ?int $accountId, string $txnType, float $amount, string $refType, ?int $refId, string $desc, ?string $date = null): void {
    if (!$accountId || $amount <= 0) {
        return;
    }
    $txnDate = $date ?: date('Y-m-d');
    $pdo->prepare("INSERT INTO account_transactions (account_id, txn_type, amount, reference_type, reference_id, description, txn_date) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([$accountId, $txnType, $amount, $refType, $refId, $desc, $txnDate]);
    $delta = ($txnType === 'IN') ? $amount : -$amount;
    $pdo->prepare("UPDATE accounts SET current_balance = current_balance + ? WHERE id = ?")->execute([$delta, $accountId]);
}

