<?php
$pageTitle = 'Cafe Settings — سیٹنگز';
require_once __DIR__ . '/includes/header.php';

if (!isAdmin()) {
    echo '<div class="alert alert-danger">Only Admin/Owner can access settings.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save_settings') {
        $pdo->prepare("UPDATE settings SET cafe_name = ?, cafe_tagline = ?, phone = ?, address = ?, currency = ?, receipt_footer = ?, enable_udhaar = ? WHERE id = 1")
            ->execute([
                trim($_POST['cafe_name']),
                trim($_POST['cafe_tagline']),
                trim($_POST['phone']),
                trim($_POST['address']),
                trim($_POST['currency'] ?: 'Rs.'),
                trim($_POST['receipt_footer']),
                isset($_POST['enable_udhaar']) ? 1 : 0,
            ]);
        flash('main', 'Cafe settings updated! (White-label branding saved)');
    } elseif ($action === 'change_pin') {
        $uid = (int)$_POST['user_id'];
        $newPin = trim($_POST['new_pin'] ?? '');
        if ($uid && strlen($newPin) >= 4) {
            $pdo->prepare("UPDATE users SET pin_hash = ? WHERE id = ?")->execute([password_hash($newPin, PASSWORD_DEFAULT), $uid]);
            flash('main', 'User PIN updated!');
        } else {
            flash('main', 'PIN must be at least 4 characters.', 'danger');
        }
    }
    header('Location: settings.php');
    exit;
}

$s = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch();
$users = $pdo->query("SELECT id, name, username, role FROM users ORDER BY id")->fetchAll();
?>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><span class="card-title">🏪 White-Label Cafe Branding</span></div>
        <form method="POST">
            <input type="hidden" name="action" value="save_settings">
            <div class="form-group">
                <label>Cafe / Hotel Name</label>
                <input type="text" name="cafe_name" class="form-control" value="<?= h($s['cafe_name']) ?>" required>
            </div>
            <div class="form-group">
                <label>Tagline</label>
                <input type="text" name="cafe_tagline" class="form-control" value="<?= h($s['cafe_tagline']) ?>">
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= h($s['phone']) ?>">
                </div>
                <div class="form-group">
                    <label>Currency Symbol</label>
                    <input type="text" name="currency" class="form-control" value="<?= h($s['currency']) ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" class="form-control" value="<?= h($s['address']) ?>">
            </div>
            <div class="form-group">
                <label>Receipt Footer Message</label>
                <input type="text" name="receipt_footer" class="form-control" value="<?= h($s['receipt_footer']) ?>">
            </div>
            <div class="form-group" style="flex-direction:row; align-items:center; gap:8px;">
                <input type="checkbox" id="enableUdhaar" name="enable_udhaar" value="1" <?= $s['enable_udhaar'] ? 'checked' : '' ?> style="width:18px; height:18px;">
                <label for="enableUdhaar" style="margin:0;">Enable Customer Udhaar (Credit) Module</label>
            </div>
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">🔐 Staff Login PINs</span></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>User</th><th>Role</th><th>New PIN</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><strong><?= h($u['name']) ?></strong><br><small style="color:var(--muted);">@<?= h($u['username']) ?></small></td>
                        <td style="text-transform:capitalize;"><?= h($u['role']) ?></td>
                        <td>
                            <form method="POST" style="display:flex; gap:6px;">
                                <input type="hidden" name="action" value="change_pin">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <input type="password" name="new_pin" class="form-control" placeholder="New PIN" style="width:110px; min-height:34px; padding:4px 8px;" required minlength="4">
                                <button type="submit" class="btn btn-outline btn-sm">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
