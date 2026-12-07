<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
$count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$message = '';
if ($count > 0) {
    AppLogger::log('WARNING', 'Admin setup access denied: an administrator already exists.', []);
    http_response_code(403); exit('An administrator already exists. For security, this setup page is disabled.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9_]{4,40}$/', $username) || strlen($password) < 12) {
        AppLogger::log('WARNING', 'Admin setup rejected: validation requirements not met.', []);
        $message = 'Use a username of 4–40 letters/numbers/underscores and a password of at least 12 characters.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        AppLogger::log('INFO', 'Initial admin account created successfully.', ['username' => $username]);
        $message = 'Admin account created. Delete admin/setup.php now, then sign in.';
    }
}
$pageTitle = 'Create admin account';
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-login"><div class="admin-box"><span class="eyebrow dark-eyebrow">FIRST-TIME SETUP</span><h1>Create admin</h1><p>Create your first administrator account. This page works only while there are no admin accounts.</p><?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label class="form-label">Username</label><input class="form-control mb-3" name="username" required><label class="form-label">Password (minimum 12 characters)</label><input class="form-control mb-3" type="password" name="password" minlength="12" required><button class="btn btn-accent w-100">Create administrator</button></form><a class="text-link d-inline-block mt-3" href="<?= e(url('admin/login.php')) ?>">Go to login →</a></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
