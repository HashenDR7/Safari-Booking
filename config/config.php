
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'Ocean & River Adventures');
define('BASE_URL', '/safari-adventure-complete/safari-adventure');

date_default_timezone_set('Asia/Colombo');

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'safari_booking';
$dbUser = 'root';

// Enter your new MySQL password here.
// Do not share database passwords publicly.
$dbPass = 'hashen@123456789';

try {

    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit('Database connection failed. Check MySQL settings.');
}
