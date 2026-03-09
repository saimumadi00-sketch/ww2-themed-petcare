<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

function db(): mysqli
{
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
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
}

function require_vet_login(): void
{
    if (empty($_SESSION['dname'])) {
        redirect('index.php');
    }
}

function require_admin_login(): void
{
    if (empty($_SESSION['admin_username'])) {
        redirect('index.php');
    }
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

