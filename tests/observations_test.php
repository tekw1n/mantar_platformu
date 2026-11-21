<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/observations_test.php  (no DB needed)

$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/observations.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

$today = new DateTimeImmutable('2026-11-21');
$good  = ['decimal_latitude' => '39,766193', 'decimal_longitude' => '30.5', 'event_date' => '2026-11-20'];
[$row, $err] = validate_observation($good, $today);
check('obs: valid passes', $err === []);
check('obs: comma decimal normalised', $row['decimal_latitude'] === '39.766193');
foreach ([['decimal_latitude', '91'], ['decimal_latitude', 'abc'], ['decimal_longitude', '-181'], ['event_date', '2026-11-22'],
          ['event_date', '2026-02-30'], ['event_date', ''], ['substrate_notes', str_repeat('x', 2001)]] as [$k, $v]) {
    [, $err] = validate_observation([$k => $v] + $good, $today);
    check("obs: rejects $k=" . substr($v, 0, 12), isset($err[$k]));
}

$uuid = uuid_v4();
check('uuid v4 format', (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid));

// Real files: MIME must come from content, not name.
$dir = sys_get_temp_dir() . '/obs_test_' . bin2hex(random_bytes(4));
mkdir($dir);
$png = $dir . '/a.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
$php = $dir . '/evil.png'; // image extension, PHP content
file_put_contents($php, '<?php echo 1;');
$big = $dir . '/big.png';
file_put_contents($big, str_repeat('A', PHOTO_MAX_BYTES + 1));
$f = static fn(string $p, int $err = UPLOAD_ERR_OK): array => ['tmp_name' => $p, 'size' => (int)@filesize($p), 'error' => $err];

check('photo: real png accepted', validate_photo($f($png), true) === ['png', null]);
check('photo: php disguised as png rejected', validate_photo($f($php), true)[0] === null);
check('photo: oversize rejected', validate_photo($f($big), true)[0] === null);
check('photo: missing required rejected', validate_photo(['error' => UPLOAD_ERR_NO_FILE], true)[1] !== null);
check('photo: missing optional ok', validate_photo(['error' => UPLOAD_ERR_NO_FILE], false) === [null, null]);
check('photo: upload error rejected', validate_photo($f($png, UPLOAD_ERR_PARTIAL), true)[1] !== null);

$all = array_fill_keys(array_keys(ANGLES), $f($png));
[$ok, $err] = validate_photos($all);
check('photos: all five accepted', $err === [] && count($ok) === 5);
unset($all['bisection'], $all['habitat']);
[$ok, $err] = validate_photos($all);
check('photos: missing bisection rejects record', isset($err['bisection']) && !isset($err['habitat']));
[, $err] = validate_photos(array_diff_key($all, ['habitat' => 1]) + ['bisection' => $f($php)]);
check('photos: bad content in required angle rejects', isset($err['bisection']));

check('filename: random + ext only from arg', preg_match('/^[0-9a-f]{32}\.jpg$/', photo_filename('jpg')) === 1 && photo_filename('jpg') !== photo_filename('jpg'));

check('review: verify needs taxon', validate_review('verify', '')[2] !== null);
check('review: verify + taxon', validate_review('verify', '7') === ['verified', 7, null]);
check('review: dispute without taxon ok', validate_review('dispute', '') === ['disputed', null, null]);
check('review: client cannot pick status', validate_review('verified', '7')[0] === null);
check('review: negative taxon rejected', validate_review('verify', '-3')[2] !== null);

check('role: user cannot review', !role_allows('user', ['mycologist', 'admin']));
check('role: mycologist can', role_allows('mycologist', ['mycologist', 'admin']));
check('role: anonymous cannot', !role_allows(null, ['mycologist', 'admin']));

array_map('unlink', glob($dir . '/*'));
rmdir($dir);
exit($fails ? 1 : 0);
