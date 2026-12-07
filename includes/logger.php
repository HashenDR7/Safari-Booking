<?php

final class AppLogger
{
    public static function log(
        string $level,
        string $message,
        array $context = []
    ): void {
        $timezone = new DateTimeZone('Asia/Colombo');
        $timestamp = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:s.v');

        $level = strtoupper(trim($level));
        $level = $level === 'WARNING' ? 'WARN' : $level;
        if (!in_array($level, ['DEBUG', 'INFO', 'WARN', 'ERROR', 'CRITICAL'], true)) {
            $level = 'INFO';
        }

        $requestId = (string)($GLOBALS['APP_REQUEST_ID'] ?? '');
        $requestId = $requestId !== '' ? substr($requestId, 0, 8) : '-';

        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'CLI'));
        $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        } elseif ($path[0] !== '/') {
            $path = '/' . $path;
        }

        $message = self::formatRuntimeMessage($message, $context);
        $message = self::oneLine($message);

        $parts = [
            sprintf('%-5s', $level),
            '[' . self::oneLine($requestId) . ']',
            '[' . self::oneLine($method) . ' ' . self::oneLine($path) . ']'
        ];

        $line = $timestamp . ' ' . implode(' ', $parts) . ' - ' . $message;
        $formattedContext = self::formatContext($context);
        if ($formattedContext !== '') {
            $line .= ' | ' . $formattedContext;
        }

        $stream = fopen('php://stderr', 'wb');
        if ($stream === false) {
            error_log('AppLogger: failed to open php://stderr');
            return;
        }

        $written = fwrite($stream, $line . PHP_EOL);
        if ($written === false) {
            error_log('AppLogger: failed to write log event');
        }
        fclose($stream);
    }

    private static function formatRuntimeMessage(string $message, array $context): string
    {
        if ($message === 'PHP runtime warning' && isset($context['error'])) {
            return 'PHP warning: ' . self::oneLine((string)$context['error']);
        }

        if ($message === 'Request completed') {
            return 'Request completed';
        }

        if ($message === 'Uncaught exception' && isset($context['message'])) {
            return 'Uncaught exception: ' . self::oneLine((string)$context['message']);
        }

        if ($message === 'Fatal PHP error' && isset($context['error'])) {
            return 'Fatal PHP error: ' . self::oneLine((string)$context['error']);
        }

        return $message;
    }

    private static function formatContext(array $context): string
    {
        $values = [];

        foreach ($context as $key => $value) {
            $key = self::oneLine((string)$key);

            if ($key === 'duration_ms') {
                $key = 'duration';
                $value = is_numeric($value) ? (string)$value . 'ms' : self::safeValue($value);
            } elseif ($key === 'error' && isset($context['error'])) {
                continue;
            } elseif ($key === 'message' && isset($context['message']) && count($context) >= 2) {
                continue;
            }

            if (self::isSensitiveKey($key)) {
                $formattedValue = '[REDACTED]';
            } else {
                $formattedValue = self::safeValue($value);
            }

            $key = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $key) ?: 'context';
            $values[] = $key . '=' . $formattedValue;
        }

        return implode(' | ', $values);
    }

    private static function safeValue($value): string
    {
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_int($value) || is_float($value)) {
            return (string)$value;
        }
        if (is_string($value)) {
            return self::oneLine($value);
        }

        return '[REDACTED]';
    }

    private static function isSensitiveKey(string $key): bool
    {
        return preg_match(
            '/password|pass(hash)?|secret|token|authorization|cookie|csrf|api.?key|card|cvv|session|database.?password/i',
            $key
        ) === 1;
    }

    private static function oneLine(string $value): string
    {
        $value = str_replace(["\r", "\n", "\t", "\v", "\f"], ' ', $value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
        return trim(preg_replace('/ +/', ' ', $value) ?? $value);
    }
}

