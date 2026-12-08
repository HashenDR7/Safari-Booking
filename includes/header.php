<?php
$user = current_user($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle ?? APP_NAME) ?></title>

    <link rel="icon" type="image/png"
          href="<?= e(url('assets/favicon.png')) ?>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
    <link rel="icon" href="<?= e(url('images/dolphin.png')) ?>" type="image/png">
</head>

<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">

        <a class="navbar-brand" href="<?= e(url('index.php')) ?>">
            Ocean Adventures
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">
                    <a class="nav-link" href="<?= e(url('index.php')) ?>">
                        Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= e(url('index.php#experiences')) ?>">
                        Experiences
                    </a>
                </li>

                <?php if ($user): ?>

                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('booking/my-bookings.php')) ?>">
                            My Bookings
                        </a>
                    </li>

                    <li class="nav-item">
                        <span class="nav-link">
                            Welcome, <?= e($user['first_name']) ?>
                        </span>
                    </li>

                    <li class="nav-item">
                        <form action="<?= e(url('account/logout.php')) ?>" method="post">
                            <input type="hidden" name="csrf"
                                   value="<?= e(csrf_token()) ?>">
                            <button class="btn btn-outline-light btn-sm"
                                    type="submit">
                                Logout
                            </button>
                        </form>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('account/login.php')) ?>">
                            Login
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm"
                           href="<?= e(url('account/register.php')) ?>">
                            Register
                        </a>
                    </li>

                <?php endif; ?>

            </ul>

        </div>
    </div>
</nav>
