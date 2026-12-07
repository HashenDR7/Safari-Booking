<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$pageTitle = 'Customer Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("
        SELECT id, password_hash
        FROM users
        WHERE (username = ? OR email = ?)
        AND is_active = 1
        LIMIT 1
    ");

    $stmt->execute([$identity, $identity]);

    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {

        AppLogger::log('INFO', 'User login succeeded.', ['user_id' => (int)$user['id']]);

        session_regenerate_id(true);

        $_SESSION['user_id'] = (int)$user['id'];

        $destination = $_SESSION['redirect_after_login'] ?? 'index.php';
        unset($_SESSION['redirect_after_login']);

        // Only allow redirects inside this website.
        if (
            is_string($destination) &&
            str_starts_with($destination, BASE_URL . '/')
        ) {
            header('Location: ' . $destination);
            exit;
        }

        redirect('index.php');

    } else {
        $error = 'Incorrect username/email or password.';
        AppLogger::log('Error', $error);
    }
}

require __DIR__ . '/../includes/header.php';
?>

<section class="login-section">
    <div class="login-card">

        <!-- Left: photo panel (image is set in CSS via .login-visual) -->
        <aside class="login-visual" aria-hidden="true">
            <span class="login-brand">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9c2.5 0 2.5-2 5-2s2.5 2 5 2 2.5-2 5-2 2.5 2 5 2"/><path d="M2 15c2.5 0 2.5-2 5-2s2.5 2 5 2 2.5-2 5-2 2.5 2 5 2"/></svg>
                Ocean Adventures
            </span>
            <div class="login-visual-copy">
                <h2>Pick up where you left off.</h2>
                <p>Manage your bookings and plan your next ocean or river safari in Sri Lanka.</p>
            </div>
        </aside>

        <!-- Right: form panel -->
        <div class="login-panel">
            <h1 class="login-title">Customer Login</h1>
            <p class="login-sub">Log in to book your safari adventure.</p>

            <?php if ($error): ?>
                <div class="login-alert" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <div class="login-group">
                    <label class="login-label" for="identity">Username or email</label>
                    <div class="login-field">
                        <svg class="login-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input class="login-input" id="identity" type="text" name="identity"
                               placeholder="you@example.com" autocomplete="username" required
                               value="<?= e($_POST['identity'] ?? '') ?>">
                    </div>
                </div>

                <div class="login-group">
                    <label class="login-label" for="password">Password</label>
                    <div class="login-field">
                        <svg class="login-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input class="login-input" id="password" type="password" name="password"
                               placeholder="Enter your password" autocomplete="current-password" required>
                        <button type="button" class="login-toggle" id="togglePassword"
                                aria-label="Show password" aria-pressed="false">
                            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <div class="login-options">
                    <label class="login-check">
                        <input type="checkbox" name="remember" value="1">
                        Remember me
                    </label>
                    <a class="login-forgot" href="<?= e(url('account/forgot-password.php')) ?>">Forgot password?</a>
                </div>

                <button class="login-btn" type="submit">Log in</button>
            </form>

            <p class="login-footer">
                Don't have an account?
                <a href="<?= e(url('account/register.php')) ?>">Register</a>
            </p>
        </div>

    </div>
</section>

<script>
    (function () {
        var btn = document.getElementById('togglePassword');
        var input = document.getElementById('password');
        if (!btn || !input) return;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    })();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>