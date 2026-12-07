<?php
declare(strict_types=1);

/**
 * Centralized Security Helpers:
 * - Hardened PHP session startup
 * - HTTP security & CORS headers
 * - Safe production error formatting
 */
final class Security
{
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'https') {
                return true;
            }
        }
        return (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isSecure = self::isHttps();
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function sendPageHeaders(bool $noStore = false): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
        if ($noStore) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
    }

    public static function sendApiHeaders(
        string $allowedMethods,
        string $allowedHeaders = 'Content-Type, X-CSRF-Token',
        bool $noStore = true
    ): void {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: DENY');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            if ($noStore) {
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            }

            // Restrict CORS to same-origin or explicitly configured ALLOWED_ORIGIN (no wildcard '*')
            $requestOrigin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
            if ($requestOrigin !== '' && self::isAllowedOrigin($requestOrigin)) {
                header("Access-Control-Allow-Origin: {$requestOrigin}");
                header('Access-Control-Allow-Credentials: true');
                header('Vary: Origin');
            }

            header("Access-Control-Allow-Methods: {$allowedMethods}");
            header("Access-Control-Allow-Headers: {$allowedHeaders}");
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    private static function isAllowedOrigin(string $origin): bool
    {
        $parsed = parse_url($origin);
        if (!is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return false;
        }
        if (!in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $config = require __DIR__ . '/../config/config.php';
        $configured = trim((string)($config['security']['allowed_origin'] ?? ''));
        if ($configured !== '') {
            $allowedList = array_filter(array_map('trim', explode(',', $configured)));
            foreach ($allowedList as $allowed) {
                if (hash_equals(rtrim($allowed, '/'), rtrim($origin, '/'))) {
                    return true;
                }
            }
        }

        // Allow exact same-host origin
        $hostHeader = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
        if ($hostHeader === '') {
            return false;
        }
        $originHost = strtolower($parsed['host']) . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
        return hash_equals($hostHeader, $originHost);
    }

    public static function jsonErrorMessage(Throwable $e, ?array $config = null): string
    {
        $config = $config ?? (require __DIR__ . '/../config/config.php');
        return !empty($config['app']['debug'])
            ? $e->getMessage()
            : 'Internal server error. Please try again.';
    }
}
