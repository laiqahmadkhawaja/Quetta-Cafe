<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/functions.php';

requireLogin();
$pdo = getPDO();
$settings = getSettings($pdo);
$user = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#3E2415">
    <title><?= h($pageTitle) ?> — <?= h($settings['cafe_name']) ?></title>
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/svg+xml" href="assets/icons/icon.svg">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar(false)"></div>

<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">☕</div>
            <div class="brand-text">
                <h2><?= h($settings['cafe_name']) ?></h2>
                <span><?= h($settings['cafe_tagline']) ?></span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <a href="index.php" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span> Dashboard / ڈیش بورڈ
            </a>
            <a href="pos.php" class="nav-link <?= $currentPage === 'pos.php' ? 'active' : '' ?>">
                <span class="nav-icon">🧾</span> POS Billing / بلنگ
            </a>
            <a href="orders.php" class="nav-link <?= $currentPage === 'orders.php' ? 'active' : '' ?>">
                <span class="nav-icon">📋</span> Orders / آرڈرز
            </a>
            <a href="expenses.php" class="nav-link <?= $currentPage === 'expenses.php' ? 'active' : '' ?>">
                <span class="nav-icon">💸</span> Expenses & Cashbook
            </a>
            <a href="accounts.php" class="nav-link <?= $currentPage === 'accounts.php' ? 'active' : '' ?>">
                <span class="nav-icon">🏦</span> Accounts &amp; Wallets
            </a>
            <a href="suppliers.php" class="nav-link <?= $currentPage === 'suppliers.php' ? 'active' : '' ?>">
                <span class="nav-icon">🚚</span> Suppliers & Stock
            </a>
            <?php if (!empty($settings['enable_udhaar'])): ?>
            <a href="customers.php" class="nav-link <?= $currentPage === 'customers.php' ? 'active' : '' ?>">
                <span class="nav-icon">📒</span> Customer Udhaar
            </a>
            <?php endif; ?>
            <a href="menu.php" class="nav-link <?= $currentPage === 'menu.php' ? 'active' : '' ?>">
                <span class="nav-icon">🫓</span> Menu / مینو
            </a>
            <a href="reports.php" class="nav-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>">
                <span class="nav-icon">📈</span> Daily Reports
            </a>
            <?php if (isAdmin()): ?>
            <a href="settings.php" class="nav-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>">
                <span class="nav-icon">⚙️</span> Cafe Settings
            </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="user-chip">
                <div>
                    <strong><?= h($user['name']) ?></strong><br>
                    <small style="color:#D6C3B3; text-transform:capitalize;"><?= h($user['role']) ?></small>
                </div>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" onclick="toggleSidebar(true)" aria-label="Menu">☰</button>
                <h1 class="page-title"><?= h($pageTitle) ?></h1>
            </div>
            <div class="topbar-actions">
                <a href="pos.php" class="btn btn-primary btn-sm">+ New Order</a>
            </div>
        </header>

        <main class="content-wrap">
            <?php if ($fl = flash('main')): ?>
                <div class="alert alert-<?= h($fl['type']) ?>"><?= h($fl['msg']) ?></div>
            <?php endif; ?>
