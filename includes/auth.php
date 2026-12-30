<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/repository.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $savePath = session_save_path();
    if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
        session_save_path(sys_get_temp_dir());
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 12,
        'path' => base_path() !== '' ? base_path() : '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '" />';
}

function verify_csrf(): bool
{
    start_secure_session();
    $submitted = (string) ($_POST['_csrf'] ?? '');
    $expected = (string) ($_SESSION['_csrf_token'] ?? '');
    if ($submitted === '' || $expected === '') {
        return false;
    }
    return hash_equals($expected, $submitted);
}

function has_configured_env_passcode(): bool
{
    $val = trim((string) (getenv('ADMIN_PASSCODE') ?: ''));
    return $val !== '';
}

function verify_env_passcode(string $candidate): bool
{
    $configured = trim((string) (getenv('ADMIN_PASSCODE') ?: ''));
    if ($configured === '') {
        return false;
    }
    return hash_equals($configured, $candidate);
}

function set_auth_session(array $safeUser): void
{
    start_secure_session();
    session_regenerate_id(true);
    $_SESSION['auth_user'] = [
        'id' => (int) $safeUser['id'],
        'name' => (string) $safeUser['name'],
        'username' => (string) $safeUser['username'],
        'email' => (string) $safeUser['email'],
        'role' => (string) $safeUser['role'],
        'isActive' => (bool) $safeUser['isActive'],
        'createdAt' => (string) $safeUser['createdAt'],
        'expiresAt' => time() + (60 * 60 * 12),
    ];
}

function clear_auth_session(): void
{
    start_secure_session();
    unset($_SESSION['auth_user']);
    session_regenerate_id(true);
}

function current_auth_user(): ?array
{
    start_secure_session();
    $sessionUser = $_SESSION['auth_user'] ?? null;
    if (!is_array($sessionUser)) {
        return null;
    }
    if (($sessionUser['expiresAt'] ?? 0) < time()) {
        unset($_SESSION['auth_user']);
        return null;
    }

    $userId = (int) ($sessionUser['id'] ?? -1);
    if ($userId === 0) {
        if (!has_configured_env_passcode()) {
            unset($_SESSION['auth_user']);
            return null;
        }
        return $sessionUser;
    }

    $row = find_user_by_id($userId);
    if (!$row || (int) $row['is_active'] !== 1) {
        unset($_SESSION['auth_user']);
        return null;
    }

    $fresh = map_safe_user($row);
    $fresh['expiresAt'] = $sessionUser['expiresAt'];
    $_SESSION['auth_user'] = $fresh;
    return $fresh;
}

function require_auth_user(): array
{
    $user = current_auth_user();
    if (!$user) {
        redirect_to('/login');
    }
    return $user;
}
