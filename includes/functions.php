<?php

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'] ?? '', $token)
    ) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page and try again.');
    }
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        AppLogger::log('WARNING', 'Unauthorized access: authentication required.', [
            'path' => $_SERVER['REQUEST_URI'] ?? null
        ]);
        $_SESSION['redirect_after_login'] =
            $_SERVER['REQUEST_URI'] ?? url('index.php');

        redirect('account/login.php');
    }
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . url('admin/login.php'));
        exit;
    }
}

function current_user(PDO $pdo): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT id, username, first_name, last_name, email, phone
        FROM users
        WHERE id = ? AND is_active = 1
        LIMIT 1
    ");

    $stmt->execute([$_SESSION['user_id']]);

    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

function tour_name(string $type): string
{
    $names = [
        'whale_watching' => 'Whale Watching',
        'fishing' => 'Fishing Trips',
        'river_safari' => 'River Safari'
    ];

    return $names[$type] ?? 'Unknown Tour';
}

function tour_label(string $type): string
{
    return tour_name($type);
}

function safari_price(string $tour): float
{
    $prices = [
        'whale_watching' => 10000,
        'fishing'        => 5000,
        'river_safari'   => 7500
    ];

    return (float)($prices[$tour] ?? 0);
}