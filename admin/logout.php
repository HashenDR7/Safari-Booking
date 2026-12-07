<?php
require __DIR__ . '/../config/config.php';

AppLogger::log('INFO', 'Admin logout succeeded.', [
    'admin_id' => $_SESSION['admin_id'] ?? null
]);

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: ' . rtrim(BASE_URL, '/') . '/admin/login.php');
exit;
