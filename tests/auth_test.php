<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/auth_test.php  (no DB needed)

$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__ . '/../includes/auth.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

// CSRF
$_SESSION = [];
$t = csrf_token();
check('csrf: valid token accepted', csrf_valid($t));
check('csrf: wrong token rejected', !csrf_valid('x' . $t));
check('csrf: null rejected', !csrf_valid(null));
$_SESSION = [];
check('csrf: no session token rejected', !csrf_valid($t));

// Roles
check('role: admin allowed', role_allows('admin', ['admin']));
check('role: user denied for admin page', !role_allows('user', ['admin']));
check('role: mycologist allowed for verify', role_allows('mycologist', ['mycologist', 'admin']));
check('role: anonymous denied', !role_allows(null, ['admin']));
check('role: unknown string denied', !role_allows('ADMIN', ['admin']));

// Registration validation
check('reg: good input', validate_registration('ali_k', 'a@b.co', 'password1', 'password1') === []);
check('reg: bad username', isset(validate_registration('a b', 'a@b.co', 'password1', 'password1')['username']));
check('reg: bad email', isset(validate_registration('ali', 'nope', 'password1', 'password1')['email']));
check('reg: short password', isset(validate_registration('ali', 'a@b.co', 'short', 'short')['password']));
check('reg: long password', isset(validate_registration('ali', 'a@b.co', str_repeat('a', 73), str_repeat('a', 73))['password']));
check('reg: mismatch', isset(validate_registration('ali', 'a@b.co', 'password1', 'password2')['confirm']));

// Escaping
check('e(): escapes quotes and tags', e('<a href="x">\'') === '&lt;a href=&quot;x&quot;&gt;&#039;');

exit($fails ? 1 : 0);
