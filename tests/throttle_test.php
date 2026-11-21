<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/throttle_test.php  (needs the local DB with the throttle table)

$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__ . '/../includes/auth.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

$key = 'test:' . bin2hex(random_bytes(4));
check('starts at zero', throttle_count('login', $key, 900) === 0);
throttle_hit('login', $key);
throttle_hit('login', $key);
check('counts hits', throttle_count('login', $key, 900) === 2);
check('kinds are separate', throttle_count('register', $key, 900) === 0);
check('keys are separate', throttle_count('login', $key . 'x', 900) === 0);
db()->prepare('UPDATE throttle SET attempted_at = NOW() - INTERVAL 20 MINUTE WHERE throttle_key = ?')->execute([$key]);
check('old hits leave the window', throttle_count('login', $key, 900) === 0);

db()->prepare('DELETE FROM throttle WHERE throttle_key = ?')->execute([$key]);
exit($fails ? 1 : 0);
