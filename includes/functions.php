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
