
<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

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

    if (!$errors) {
        $stmt = $pdo->prepare("
            SELECT id FROM users
            WHERE username = ? OR email = ?
            LIMIT 1
        ");

        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {
            $errors[] = 'Username or email is already registered.';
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

                $_SESSION['user_id'] = (int)$pdo->lastInsertId();

                session_regenerate_id(true);

                redirect('index.php');

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors[] = 'Could not create your account. Please try again.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">

            <div class="card shadow-sm">
                <div class="card-body p-4">

                    <h2 class="mb-2">Create Your Account</h2>
                    <p class="text-secondary">
                        Register to book your next adventure.
                    </p>

                    <?php foreach ($errors as $error): ?>
                        <div class="alert alert-danger">
                            <?= e($error) ?>
                        </div>
                    <?php endforeach; ?>

                    <form method="post">

                        <input type="hidden" name="csrf"
                               value="<?= e(csrf_token()) ?>">

                        <label class="form-label">Username</label>
                        <input class="form-control mb-3"
                               name="username" required
                               value="<?= e($_POST['username'] ?? '') ?>">

                        <label class="form-label">First Name</label>
                        <input class="form-control mb-3"
                               name="first_name" required
                               value="<?= e($_POST['first_name'] ?? '') ?>">

                        <label class="form-label">Last Name</label>
                        <input class="form-control mb-3"
                               name="last_name" required
                               value="<?= e($_POST['last_name'] ?? '') ?>">

                        <label class="form-label">Email Address</label>
                        <input class="form-control mb-3"
                               type="email" name="email" required
                               value="<?= e($_POST['email'] ?? '') ?>">

                        <label class="form-label">Phone Number</label>
                        <input class="form-control mb-3"
                               name="phone"
                               value="<?= e($_POST['phone'] ?? '') ?>">

                        <label class="form-label">Password</label>
                        <input class="form-control mb-3"
                               type="password" name="password"
                               minlength="8" required>

                        <label class="form-label">Confirm Password</label>
                        <input class="form-control mb-3"
                               type="password" name="confirm_password"
                               minlength="8" required>

                        <button class="btn btn-primary w-100" type="submit">
                            Create Account
                        </button>

                    </form>

                    <p class="text-center mt-3 mb-0">
                        Already registered?
                        <a href="<?= e(url('login.php')) ?>">Login</a>
                    </p>

                </div>
            </div>

        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
