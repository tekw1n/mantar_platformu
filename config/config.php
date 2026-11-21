<?php
declare(strict_types=1);

$env = require __DIR__ . '/env.local.php';

$host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

// Exact match only: an arbitrary Host header must never select production.
if ($host === 'fef.ogu.edu.tr') {
    define('APP_ENV', 'production');
    define('BASE_URL', 'https://fef.ogu.edu.tr/webler/821620241072');
    define('DB_NAME', 'db_821620241072');
    define('DB_USER', '821620241072');
    // Never show errors or exception traces (they carry DB_PASS in the PDO constructor args).
    ini_set('display_errors', '0');
    ini_set('zend.exception_ignore_args', '1');
} else {
    define('APP_ENV', 'local');
    define('BASE_URL', $scheme . '://localhost/mantar_platformu');
    define('DB_NAME', $env['dbname']);
    define('DB_USER', $env['user']);
}

define('DB_HOST', $env['host']);
define('DB_PASS', $env['pass']);

function db(): PDO
{
    static $pdo = null;
    return $pdo ??= new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
}
