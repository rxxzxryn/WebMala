<?php
declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('mala_session');
session_set_cookie_params([
    'httponly' => true,
    'secure' => $isHttps,
    'samesite' => 'Lax',
    'path' => '/',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(
    getenv('DB_HOST') ?: 'db',
    getenv('DB_USER') ?: 'admin',
    getenv('DB_PASSWORD') ?: 'admin123',
    getenv('DB_NAME') ?: 'maladb'
);
$db->set_charset('utf8mb4');

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $provided = $_POST['csrf_token'] ?? '';
    if (!is_string($provided) || !hash_equals(csrf_token(), $provided)) {
        http_response_code(400);
        exit('Invalid form token. Please reload and try again.');
    }
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_customer(): array
{
    $user = current_user();
    if ($user === null) {
        flash('กรุณาเข้าสู่ระบบก่อนดำเนินการต่อ', 'error');
        redirect('/login.php');
    }
    if ($user['role'] !== 'customer') {
        http_response_code(403);
        exit('หน้านี้สำหรับบัญชีลูกค้าเท่านั้น');
    }

    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if ($user === null || $user['role'] !== 'admin') {
        flash('กรุณาเข้าสู่ระบบแอดมิน', 'error');
        redirect('/admin/login.php');
    }

    return $user;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($message) ? $message : null;
}

function money(mixed $amount): string
{
    return number_format((float) $amount, 2);
}
