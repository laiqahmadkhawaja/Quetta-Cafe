<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$pdo = getPDO();
$settings = getSettings($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pin = trim($_POST['pin'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$username]);
    $u = $stmt->fetch();

    if ($u && password_verify($pin, $u['pin_hash'])) {
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['user_name'] = $u['name'];
        $_SESSION['user_username'] = $u['username'];
        $_SESSION['user_role'] = $u['role'];
        header('Location: index.php');
        exit;
    } else {
        $error = 'Invalid username or PIN. Demo: admin / 1234 or cashier / 0000';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= h($settings['cafe_name']) ?></title>
    <link rel="manifest" href="manifest.json">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-wrap {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
            background: linear-gradient(145deg, #2F1B10 0%, #56321E 100%);
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            background: #FFF;
            border-radius: 18px;
            padding: 28px 24px;
            box-shadow: 0 20px 45px rgba(0,0,0,0.3);
        }
        .login-head { text-align: center; margin-bottom: 20px; }
        .login-head .logo {
            width: 60px; height: 60px; margin: 0 auto 10px;
            border-radius: 16px; background: var(--primary);
            display: grid; place-items: center; font-size: 30px;
        }
        .demo-box {
            margin-top: 16px; padding: 12px; border-radius: 10px;
            background: var(--surface-soft); font-size: 12.5px; color: var(--muted);
        }
        .demo-btns { display: flex; gap: 8px; margin-top: 8px; }
    </style>
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-head">
            <div class="logo">☕</div>
            <h2><?= h($settings['cafe_name']) ?></h2>
            <p style="color:var(--muted); font-size:13px;"><?= h($settings['cafe_tagline']) ?></p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" id="username" class="form-control" required autofocus placeholder="admin or cashier">
            </div>
            <div class="form-group">
                <label>PIN / Password</label>
                <input type="password" name="pin" id="pin" class="form-control" required placeholder="Enter PIN">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Sign In / لاگ ان</button>
        </form>

        <div class="demo-box">
            <strong>Quick Demo Login:</strong>
            <div class="demo-btns">
                <button type="button" class="btn btn-outline btn-sm" style="flex:1" onclick="fillDemo('admin','1234')">Owner (1234)</button>
                <button type="button" class="btn btn-outline btn-sm" style="flex:1" onclick="fillDemo('cashier','0000')">Cashier (0000)</button>
            </div>
        </div>
    </div>
</div>
<script>
function fillDemo(u, p) {
    document.getElementById('username').value = u;
    document.getElementById('pin').value = p;
    document.getElementById('loginForm').submit();
}
</script>
</body>
</html>
