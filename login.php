
<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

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
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">

            <div class="card shadow-sm">
                <div class="card-body p-4">

                    <h2>Customer Login</h2>
                    <p class="text-secondary">
                        Log in to book your safari adventure.
                    </p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <?= e($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">

                        <input type="hidden" name="csrf"
                               value="<?= e(csrf_token()) ?>">

                        <label class="form-label">Username or Email</label>
                        <input class="form-control mb-3"
                               name="identity" required
                               value="<?= e($_POST['identity'] ?? '') ?>">

                        <label class="form-label">Password</label>
                        <input class="form-control mb-3"
                               type="password" name="password" required>

                        <button class="btn btn-primary w-100" type="submit">
                            Login
                        </button>

                    </form>

                    <p class="text-center mt-3 mb-0">
                        Don't have an account?
                        <a href="<?= e(url('register.php')) ?>">Register</a>
                    </p>

                </div>
            </div>

        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
