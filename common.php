<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => $isHttps,
        'use_strict_mode' => true,
    ]);
}

send_security_headers();

function db(): mysqli
{
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    if (!function_exists('mysqli_connect') || !function_exists('mysqli_set_charset')) {
        http_response_code(500);
        exit('MySQLi extension is not enabled. Please enable ext-mysqli in PHP.');
    }

    $host = getenv('DB_HOST') ?: 'localhost';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';
    $name = getenv('DB_NAME') ?: 'hitlerpetcare';

    $conn = mysqli_connect($host, $user, $pass, $name);
    if (!$conn) {
        http_response_code(500);
        exit('Database connection failed.');
    }

    mysqli_set_charset($conn, 'utf8mb4');
    return $conn;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    header("Location: {$path}");
    exit;
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

function no_cache_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function post(string $key, ?string $default = null): ?string
{
    if (!isset($_POST[$key])) {
        return $default;
    }
    return trim((string) $_POST[$key]);
}

function get(string $key, ?string $default = null): ?string
{
    if (!isset($_GET[$key])) {
        return $default;
    }
    return trim((string) $_GET[$key]);
}

function require_pet_login(): void
{
    if (empty($_SESSION['pet_id'])) {
        redirect('index1.php');
    }
    no_cache_headers();
}

function require_vet_login(): void
{
    if (empty($_SESSION['dname'])) {
        redirect('registration.php');
    }
    no_cache_headers();
}

function require_admin_login(): void
{
    if (empty($_SESSION['admin_username'])) {
        redirect('registration.php');
    }
    no_cache_headers();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function require_csrf(): void
{
    $token = post('csrf_token', '');
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
        http_response_code(400);
        exit('Invalid CSRF token.');
    }
}

function verify_password_with_legacy_support(string $plain, string $stored): bool
{
    if (password_verify($plain, $stored)) {
        return true;
    }
    return hash_equals($stored, $plain);
}

function is_password_hashed(string $stored): bool
{
    $info = password_get_info($stored);
    return !empty($info['algo']);
}

function secure_login_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function pushback_key(string $action, string $identifier): string
{
    $normalizedIdentifier = strtolower(trim($identifier));
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    return hash('sha256', $action . '|' . $normalizedIdentifier . '|' . $ip);
}

function &pushback_store(): array
{
    if (!isset($_SESSION['pushback']) || !is_array($_SESSION['pushback'])) {
        $_SESSION['pushback'] = [];
    }

    return $_SESSION['pushback'];
}

function pushback_status(string $action, string $identifier): array
{
    $store = &pushback_store();
    $key = pushback_key($action, $identifier);
    $entry = $store[$key] ?? [];

    $blockedUntil = (int) ($entry['blocked_until'] ?? 0);
    $now = time();
    if ($blockedUntil > $now) {
        return [
            'blocked' => true,
            'wait_seconds' => $blockedUntil - $now,
        ];
    }

    if ($blockedUntil > 0 && $blockedUntil <= $now) {
        unset($store[$key]['blocked_until'], $store[$key]['failures']);
    }

    return [
        'blocked' => false,
        'wait_seconds' => 0,
    ];
}

function register_pushback_failure(
    string $action,
    string $identifier,
    int $lockThreshold = 5,
    int $lockSeconds = 300
): int {
    $store = &pushback_store();
    $key = pushback_key($action, $identifier);
    $entry = $store[$key] ?? [];
    $failures = ((int) ($entry['failures'] ?? 0)) + 1;
    $now = time();

    $entry['failures'] = $failures;
    $entry['last_failure'] = $now;

    if ($failures >= $lockThreshold) {
        $entry['blocked_until'] = $now + $lockSeconds;
        $entry['failures'] = 0;
    }

    $store[$key] = $entry;
    return $failures;
}

function clear_pushback(string $action, string $identifier): void
{
    $store = &pushback_store();
    $key = pushback_key($action, $identifier);
    unset($store[$key]);
}

function apply_pushback_delay(int $failures): void
{
    if ($failures <= 0) {
        return;
    }

    $delayMicros = min(2000000, 250000 * $failures);
    usleep($delayMicros);
}
