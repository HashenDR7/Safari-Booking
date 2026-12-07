<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$pageTitle = 'Create Account';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3-50 characters and use letters, numbers or underscores.';
    }

    if ($firstName === '' || $lastName === '') {
        $errors[] = 'Enter your first name and last name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if ($errors) {
        AppLogger::log('WARNING', 'User registration validation failed.', [
            'username_present' => $username !== ''
        ]);
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            SELECT id FROM users
            WHERE username = ? OR email = ?
            LIMIT 1
        ");

        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {
            $errors[] = 'Username or email is already registered.';
            AppLogger::log('error', $errors);
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (username, first_name, last_name, email, phone, password_hash)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $username,
                    $firstName,
                    $lastName,
                    $email,
                    $phone ?: null,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);

                AppLogger::log('info',"User registered successfully.");

                $_SESSION['user_id'] = (int)$pdo->lastInsertId();

                session_regenerate_id(true);

                redirect('index.php');

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors[] = 'Could not create your account. Please try again.';
                AppLogger::log('error', $errors);
            }
        }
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
                <h2>Your next adventure starts here.</h2>
                <p>Create an account to book ocean and river safaris across Sri Lanka.</p>
            </div>
        </aside>

        <!-- Right: form panel -->
        <div class="login-panel">
            <h1 class="login-title">Create Your Account</h1>
            <p class="login-sub">Register to book your next adventure.</p>

            <?php if ($errors): ?>
                <div class="login-alerts">
                    <?php foreach ($errors as $error): ?>
                        <div class="login-alert" role="alert">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            <span><?= e($error) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <div class="login-group">
                    <label class="login-label" for="username">Username</label>
                    <div class="login-field">
                        <svg class="login-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input class="login-input" id="username" type="text" name="username"
                               placeholder="e.g. safari_lover" autocomplete="username" required
                               value="<?= e($_POST['username'] ?? '') ?>">
                    </div>
                    <p class="login-hint">3-50 characters: letters, numbers or underscores.</p>
                </div>

                <div class="login-row">
                    <div class="login-group">
                        <label class="login-label" for="first_name">First name</label>
                        <input class="login-input login-input--plain" id="first_name" type="text" name="first_name"
                               autocomplete="given-name" required
                               value="<?= e($_POST['first_name'] ?? '') ?>">
                    </div>
                    <div class="login-group">
                        <label class="login-label" for="last_name">Last name</label>
                        <input class="login-input login-input--plain" id="last_name" type="text" name="last_name"
                               autocomplete="family-name" required
                               value="<?= e($_POST['last_name'] ?? '') ?>">
                    </div>
                </div>

                <div class="login-group">
                    <label class="login-label" for="email">Email address</label>
                    <div class="login-field">
                        <svg class="login-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                        <input class="login-input" id="email" type="email" name="email"
                               placeholder="you@example.com" autocomplete="email" required
                               value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                </div>

                <div class="login-group">
                    <label class="login-label" for="phone">Phone number <span class="login-opt">Optional</span></label>
                    <div class="login-field">
                        <svg class="login-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <input class="login-input" id="phone" type="tel" name="phone"
                               placeholder="+94 77 123 4567" autocomplete="tel"
                               value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="login-group">
                    <label class="login-label" for="password">Password</label>
                    <div class="login-field">
                        <svg class="login-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input class="login-input" id="password" type="password" name="password"
                               placeholder="At least 8 characters" minlength="8"
                               autocomplete="new-password" required>
                        <button type="button" class="login-toggle" data-toggle-password="password"
                                aria-label="Show password" aria-pressed="false">
                            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <div class="login-group">
                    <label class="login-label" for="confirm_password">Confirm password</label>
                    <div class="login-field">
                        <svg class="login-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        <input class="login-input" id="confirm_password" type="password" name="confirm_password"
                               placeholder="Re-enter your password" minlength="8"
                               autocomplete="new-password" required>
                        <button type="button" class="login-toggle" data-toggle-password="confirm_password"
                                aria-label="Show password" aria-pressed="false">
                            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <button class="login-btn login-btn--spaced" type="submit">Create Account</button>
            </form>

            <p class="login-footer">
                Already registered?
                <a href="<?= e(url('account/login.php')) ?>">Login</a>
            </p>
        </div>

    </div>
</section>

<script>
    (function () {
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        });
    })();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>