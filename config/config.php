<?php


require_once __DIR__ . '/../includes/logger.php';

if (!defined('APP_LOGGING_INITIALIZED')) {
    define('APP_LOGGING_INITIALIZED', true);

    // Send PHP errors to Docker's stderr
    ini_set('log_errors', '1');
    ini_set('display_errors', '0');
    ini_set('error_log', '/proc/self/fd/2');

    error_reporting(E_ALL);

    // Give every request a unique ID
    $GLOBALS['APP_REQUEST_ID'] = bin2hex(random_bytes(8));

    // Capture PHP warnings and notices
    set_error_handler(function ($severity, $message, $file, $line) {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        AppLogger::log('WARNING', 'PHP runtime warning', [
            'severity' => $severity,
            'error' => $message,
            'file' => $file,
            'line' => $line
        ]);

        return true;
    });

    // Capture uncaught exceptions
    set_exception_handler(function (Throwable $exception) {
        AppLogger::log('ERROR', 'Uncaught exception', [
            'exception' => get_class($exception),
           'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine()
        ]);

        http_response_code(500);

        if (!headers_sent()) {
            echo 'An unexpected error occurred. Please try again later.';
        }
    });

    // Capture fatal PHP errors and request completion
    register_shutdown_function(function () {
        $error = error_get_last();

        if ($error && in_array($error['type'], [
                E_ERROR,
                E_PARSE,
                E_CORE_ERROR,
                E_COMPILE_ERROR
            ], true)) {
            AppLogger::log('CRITICAL', 'Fatal PHP error', [
                'error' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line']
            ]);
        }

        $started = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);

        AppLogger::log('INFO', 'Request completed', [
            'status' => http_response_code(),
            'duration_ms' => round(
                (microtime(true) - $started) * 1000,
                2
            )
        ]);
    });
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'Ocean & River Adventures');
define('BASE_URL', '');

date_default_timezone_set('Asia/Colombo');

// Database configuration
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'safari_booking';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: 'hashen@123456789';


try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:30'",
    ]);

} catch (PDOException $e) {
    AppLogger::log('CRITICAL', 'Database connection failed.', [
        'exception' => get_class($e),
        'reason' => $e->getMessage()
    ]);

    error_log($e->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check MySQL settings.');
}
