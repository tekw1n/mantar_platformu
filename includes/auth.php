<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

const ROLES = ['user', 'mycologist', 'admin'];

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => parse_url(BASE_URL, PHP_URL_PATH) ?: '/',
        'secure'   => str_starts_with(BASE_URL, 'https://'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

/** Current user row (id, username, role) or null. Re-read from DB so role changes apply at once. */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['uid'])) {
            $st = db()->prepare('SELECT id, username, email, role FROM users WHERE id = ?');
            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

/**
 * Attempts of $kind recorded for $key in the last $window seconds.
 * shortcut: keyed by REMOTE_ADDR, so users behind one shared proxy/NAT share a budget; upgrade if that bites.
 */
function throttle_count(string $kind, string $key, int $window): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM throttle WHERE kind = ? AND throttle_key = ? AND attempted_at > NOW() - INTERVAL ' . $window . ' SECOND');
    $st->execute([$kind, substr($key, 0, 190)]);
    return (int)$st->fetchColumn();
}

function throttle_hit(string $kind, string $key): void
{
    db()->prepare('INSERT INTO throttle (kind, throttle_key) VALUES (?, ?)')->execute([$kind, substr($key, 0, 190)]);
    db()->exec('DELETE FROM throttle WHERE attempted_at < NOW() - INTERVAL 1 DAY');
}

function client_key(): string
{
    return 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        unset($p['lifetime']); // setcookie() rejects this key on PHP 8
        setcookie(session_name(), '', ['expires' => time() - 3600] + $p);
    }
    session_destroy();
}

function require_login(): array
{
    $u = current_user();
    if ($u === null) {
        redirect('login.php');
    }
    return $u;
}

/** True if $role is one of $allowed (strict, whitelist only). */
function role_allows(?string $role, array $allowed): bool
{
    return $role !== null && in_array($role, $allowed, true);
}

/** Gate a page. Anonymous -> login; wrong role -> 403. Enforce server-side on every write. */
function require_role(string ...$allowed): array
{
    $u = require_login();
    if (!role_allows($u['role'], $allowed)) {
        http_response_code(403);
        exit('403 Forbidden');
    }
    return $u;
}

/** Validate registration input. Returns field => message errors (empty = valid). */
function validate_registration(string $username, string $email, string $password, string $confirm): array
{
    $err = [];
    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $err['username'] = 'Kullanıcı adı 3-50 karakter olmalı (harf, rakam, alt çizgi).';
    }
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err['email'] = 'Geçerli bir e-posta girin.';
    }
    // bcrypt ignores bytes past 72, so cap there.
    if (strlen($password) < 8 || strlen($password) > 72) {
        $err['password'] = 'Parola 8-72 bayt arasında olmalı.';
    }
    if ($password !== $confirm) {
        $err['confirm'] = 'Parolalar eşleşmiyor.';
    }
    return $err;
}

function flash(string $msg, string $type = 'info'): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function flash_take(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
