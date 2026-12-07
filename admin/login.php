<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
// if (is_admin()) { header('Location: ' . url('admin/dashboard.php')); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?');
    $stmt->execute([trim((string)($_POST['username'] ?? ''))]);
    $admin = $stmt->fetch();
    if ($admin && password_verify((string)($_POST['password'] ?? ''), $admin['password_hash'])) {
        AppLogger::log('INFO', 'Admin login succeeded.', ['admin_id' => (int)$admin['id']]);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: ' . url('admin/dashboard.php')); exit;
    }
    if (!$admin || !password_verify((string)($_POST['password'] ?? ''), $admin['password_hash'])) {
        AppLogger::log('WARNING', 'Admin authentication failed.', [
            'username_present' => trim((string)($_POST['username'] ?? '')) !== ''
        ]);
    }
    $error = 'Incorrect username or password.';
}
$pageTitle = 'Admin login';
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-login"><div class="admin-box"><span class="eyebrow dark-eyebrow">MANAGEMENT PORTAL</span><h1>Admin login</h1><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label class="form-label">Username</label><input class="form-control mb-3" name="username" required autocomplete="username"><label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required autocomplete="current-password"><button class="btn btn-accent w-100">Sign in</button></form><a class="text-link d-inline-block mt-3" href="<?= e(url('index.php')) ?>">← Back to website</a></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
