<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/observations_test.php  (the last block needs the local DB; it rolls its writes back)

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

// --- sanitize_image: metadata stripping, orientation, alpha, refusals ---
function skip(string $name): void
{
    echo "SKIP  $name\n";
}

/** JPEG (left half red, right half blue) carrying EXIF Orientation + GPS refs, an XMP block and a COM block. */
function jpeg_with_metadata(string $path, int $w, int $h, int $orientation): void
{
    $im = imagecreatetruecolor($w, $h);
    imagefilledrectangle($im, 0, 0, intdiv($w, 2) - 1, $h - 1, imagecolorallocate($im, 255, 0, 0));
    imagefilledrectangle($im, intdiv($w, 2), 0, $w - 1, $h - 1, imagecolorallocate($im, 0, 0, 255));
    ob_start();
    imagejpeg($im, null, 95);
    $jpeg = (string)ob_get_clean();

    $tiff = 'II' . pack('vV', 42, 8)
        . pack('v', 2) . pack('vvVvv', 0x0112, 3, 1, $orientation, 0) . pack('vvVV', 0x8825, 4, 1, 38) . pack('V', 0)
        . pack('v', 2) . pack('vvV', 1, 2, 2) . "N\0\0\0" . pack('vvV', 3, 2, 2) . "E\0\0\0" . pack('V', 0);
    $exif = "Exif\0\0" . $tiff;
    $xmp  = "http://ns.adobe.com/xap/1.0/\0<x:xmpmeta>GPSMARK-XMP</x:xmpmeta>";
    $com  = 'GPSMARK-COM';
    $seg  = static fn(string $marker, string $data): string => "\xFF" . $marker . pack('n', strlen($data) + 2) . $data;
    file_put_contents($path, substr($jpeg, 0, 2) . $seg("\xE1", $exif) . $seg("\xE1", $xmp) . $seg("\xFE", $com) . substr($jpeg, 2));
}

/** PNG with one 50%-transparent pixel plus a tEXt chunk carrying a marker. */
function png_with_metadata(string $path): void
{
    $im = imagecreatetruecolor(4, 4);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 10, 20, 30, 64));
    ob_start();
    imagepng($im);
    $png  = (string)ob_get_clean();
    $data = "Comment\0GPSMARK-PNG";
    $chunk = pack('N', strlen($data)) . 'tEXt' . $data . pack('N', crc32('tEXt' . $data));
    file_put_contents($path, substr($png, 0, 33) . $chunk . substr($png, 33)); // after signature + IHDR
}

$sdir = sys_get_temp_dir() . '/obs_san_' . bin2hex(random_bytes(4));
mkdir($sdir);
$leftovers = static fn(string $d): array => array_values(array_diff(scandir($d), ['.', '..']));
$hasExif = function_exists('exif_read_data');

// JPEG: metadata gone, pixels kept, format kept
jpeg_with_metadata($sdir . '/in.jpg', 32, 16, 1);
check('sanitize: fixture really carries GPS markers', str_contains((string)file_get_contents($sdir . '/in.jpg'), 'GPSMARK-XMP'));
if ($hasExif) {
    check('sanitize: fixture EXIF has GPS ref', (@exif_read_data($sdir . '/in.jpg')['GPSLatitudeRef'] ?? null) === 'N');
}
check('sanitize: jpeg ok', sanitize_image($sdir . '/in.jpg', 'image/jpeg', $sdir . '/out.jpg') === null);
$out = (string)file_get_contents($sdir . '/out.jpg');
check('sanitize: jpeg has no Exif/XMP/COM bytes',
    !str_contains($out, 'Exif') && !str_contains($out, 'GPSMARK') && !str_contains($out, 'ns.adobe.com'));
if ($hasExif) {
    check('sanitize: jpeg has no GPS in exif_read_data', !isset((@exif_read_data($sdir . '/out.jpg') ?: [])['GPSLatitudeRef']));
}
check('sanitize: jpeg stays jpeg', (new finfo(FILEINFO_MIME_TYPE))->file($sdir . '/out.jpg') === 'image/jpeg');
check('sanitize: jpeg size kept', array_slice(getimagesize($sdir . '/out.jpg'), 0, 2) === [32, 16]);
check('sanitize: output mode 0644', (fileperms($sdir . '/out.jpg') & 0777) === 0644);
check('sanitize: no temp leftovers', $leftovers($sdir) === ['in.jpg', 'out.jpg']);

// JPEG orientation 6 (rotate 90 CW): 32x16 -> 16x32, red half ends up on top
if ($hasExif) {
    jpeg_with_metadata($sdir . '/rot.jpg', 32, 16, 6);
    check('sanitize: orientation 6 ok', sanitize_image($sdir . '/rot.jpg', 'image/jpeg', $sdir . '/rot_out.jpg') === null);
    check('sanitize: orientation 6 rotates to 16x32', array_slice(getimagesize($sdir . '/rot_out.jpg'), 0, 2) === [16, 32]);
    $im  = imagecreatefromjpeg($sdir . '/rot_out.jpg');
    $top = imagecolorat($im, 8, 4);
    $bot = imagecolorat($im, 8, 28);
    check('sanitize: orientation 6 puts red on top', (($top >> 16) & 255) > 200 && (($bot & 255) > 200));
} else {
    skip('sanitize: orientation (exif extension missing)');
}

// PNG: chunk gone, alpha kept
png_with_metadata($sdir . '/in.png');
check('sanitize: png fixture has marker', str_contains((string)file_get_contents($sdir . '/in.png'), 'GPSMARK-PNG'));
check('sanitize: png ok', sanitize_image($sdir . '/in.png', 'image/png', $sdir . '/out.png') === null);
check('sanitize: png marker gone', !str_contains((string)file_get_contents($sdir . '/out.png'), 'GPSMARK'));
check('sanitize: png stays png', (new finfo(FILEINFO_MIME_TYPE))->file($sdir . '/out.png') === 'image/png');
$px = imagecolorat(imagecreatefrompng($sdir . '/out.png'), 1, 1);
check('sanitize: png alpha kept', (($px >> 24) & 127) === 64 && (($px >> 16) & 255) === 10);

// WebP: only where this GD build can do it; otherwise it must be refused
$wp = imagecreatetruecolor(4, 4);
if (function_exists('imagewebp') && function_exists('imagecreatefromwebp')) {
    imagealphablending($wp, false);
    imagesavealpha($wp, true);
    imagefill($wp, 0, 0, imagecolorallocatealpha($wp, 10, 20, 30, 64));
    imagewebp($wp, $sdir . '/in.webp', 90);
    check('sanitize: webp ok', sanitize_image($sdir . '/in.webp', 'image/webp', $sdir . '/out.webp') === null);
    check('sanitize: webp stays webp', (new finfo(FILEINFO_MIME_TYPE))->file($sdir . '/out.webp') === 'image/webp');
    $a = (imagecolorat(imagecreatefromwebp($sdir . '/out.webp'), 1, 1) >> 24) & 127;
    check('sanitize: webp alpha kept', abs($a - 64) <= 4);
} else {
    skip('sanitize: webp encode (GD without WebP)');
    file_put_contents($sdir . '/in.webp', 'RIFF....WEBPVP8 '); // content irrelevant: refusal happens before decoding
    check('sanitize: webp refused when GD lacks it', sanitize_image($sdir . '/in.webp', 'image/webp', $sdir . '/out.webp') !== null && !file_exists($sdir . '/out.webp'));
}

// Refusals leave nothing behind and never store the original
file_put_contents($sdir . '/junk.jpg', random_bytes(256));
check('sanitize: corrupt file refused', sanitize_image($sdir . '/junk.jpg', 'image/jpeg', $sdir . '/junk_out.jpg') !== null && !file_exists($sdir . '/junk_out.jpg'));
check('sanitize: mime mismatch refused', sanitize_image($sdir . '/in.png', 'image/jpeg', $sdir . '/mm.jpg') !== null && !file_exists($sdir . '/mm.jpg'));
check('sanitize: unknown mime refused', sanitize_image($sdir . '/in.png', 'image/gif', $sdir . '/gif.gif') !== null && !file_exists($sdir . '/gif.gif'));
foreach (['imagecreatefromjpeg', 'imagejpeg', 'imagecreatetruecolor'] as $missing) {
    $without = static fn(string $fn): bool => $fn !== $missing && function_exists($fn);
    $name = "$missing missing";
    check("sanitize: $name -> refused, original not stored",
        sanitize_image($sdir . '/in.jpg', 'image/jpeg', $sdir . '/gd_' . $missing . '.jpg', $without) !== null && !file_exists($sdir . '/gd_' . $missing . '.jpg'));
}
check('sanitize: missing target dir refused', sanitize_image($sdir . '/in.jpg', 'image/jpeg', $sdir . '/nope/x.jpg') !== null);
mkdir($sdir . '/blocked');
file_put_contents($sdir . '/blocked/keep', 'x');
$before = $leftovers($sdir);
check('sanitize: failed final rename refused', sanitize_image($sdir . '/in.jpg', 'image/jpeg', $sdir . '/blocked') !== null);
check('sanitize: failed rename leaves no temp file', $leftovers($sdir) === $before && is_dir($sdir . '/blocked'));

foreach (glob($sdir . '/blocked/*') as $p) {
    unlink($p);
}
rmdir($sdir . '/blocked');
array_map('unlink', glob($sdir . '/*'));
rmdir($sdir);

// --- my observations: listing + delete (needs the local DB; everything runs in one transaction that is rolled back) ---
$csrfSeed = $_SESSION['csrf'] ?? null;
$_SESSION = [];
$tok = csrf_token();
check('delete: POST without token refused', !csrf_valid(null) && !csrf_valid(''));
check('delete: wrong token refused', !csrf_valid($tok . 'x'));
check('delete: right token accepted', csrf_valid($tok));
check('badges: every status has label and style', array_keys(OBSERVATION_BADGES) === ['unverified', 'verified', 'disputed']
    && OBSERVATION_BADGES['disputed'][1] === 'danger');

try {
    $pdo = db();
    $pdo->query('SELECT 1');
} catch (PDOException $ex) {
    $pdo = null;
}
check('db: reachable for observation tests', $pdo !== null);
if ($pdo !== null) {
    $pdo->beginTransaction();
    $up = sys_get_temp_dir() . '/obs_up_' . bin2hex(random_bytes(4));
    mkdir($up);
    $mkUser = static function (string $tag) use ($pdo): int {
        $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)')
            ->execute(['zz' . $tag . bin2hex(random_bytes(3)), $tag . bin2hex(random_bytes(3)) . '@test.invalid', 'x']);
        return (int)$pdo->lastInsertId();
    };
    $mkObs = static function (int $uid, string $status, array $files) use ($pdo, $up): int {
        $pdo->prepare('INSERT INTO observations (occurrence_id, user_id, decimal_latitude, decimal_longitude, event_date, recorded_by, verification_status)
                       VALUES (?, ?, 39.7, 30.5, \'2026-01-01\', \'zz\', ?)')->execute([uuid_v4(), $uid, $status]);
        $id = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO observation_photos (observation_id, angle, file_name, mime_type) VALUES (?, ?, ?, \'image/jpeg\')');
        foreach (array_values($files) as $i => $name) {
            if (!is_dir(dirname($up . '/' . $name))) {
                mkdir(dirname($up . '/' . $name), 0755, true);
            }
            file_put_contents($up . '/' . $name, 'img');
            $ins->execute([$id, array_keys(ANGLES)[$i], $name]);
        }
        return $id;
    };
    $count = static function (string $sql, array $p) use ($pdo): int {
        $st = $pdo->prepare($sql);
        $st->execute($p);
        return (int)$st->fetchColumn();
    };

    $alice = $mkUser('a');
    $bob   = $mkUser('b');
    $aU = $mkObs($alice, 'unverified', ['a1.jpg', 'a2.jpg']);
    $aV = $mkObs($alice, 'verified', ['av.jpg']);
    $aD = $mkObs($alice, 'disputed', ['ad.jpg']);
    $bU = $mkObs($bob, 'unverified', ['b1.jpg']);

    // listing
    $mine = user_observations($pdo, $alice);
    check('mine: lists only own observations', count($mine) === 3 && !in_array($bU, array_column($mine, 'id'), false));
    check('mine: attaches photos by angle', ($mine[array_search($aU, array_column($mine, 'id'))]['photos'] ?? []) === ['cap_top' => 'a1.jpg', 'gills_pores' => 'a2.jpg']);
    check('mine: other user sees only theirs', array_column(user_observations($pdo, $bob), 'id') === [$bU]);
    check('mine: user without observations gets empty list', user_observations($pdo, $mkUser('c')) === []);

    // delete refusals leave rows and files alone
    foreach ([['other user unverified', $bob, $aU, 'a1.jpg'], ['own verified', $alice, $aV, 'av.jpg'], ['own disputed', $alice, $aD, 'ad.jpg'],
              ['unknown id', $alice, 999999999, 'a1.jpg']] as [$what, $uid, $oid, $file]) {
        $err = delete_own_observation($pdo, $uid, $oid, $up);
        check("delete: refused ($what)", $err !== null && is_file($up . '/' . $file)
            && $count('SELECT COUNT(*) FROM observations WHERE id IN (?, ?, ?)', [$aU, $aV, $aD]) === 3);
    }

    // failure mid-way: 2nd photo lives in a read-only dir, so its move fails after the 1st was quarantined
    if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
        skip('delete: rollback on move failure (running as root ignores permissions)');
    } else {
        $fail = $mkObs($alice, 'unverified', ['f1.jpg', 'ro/f2.jpg']);
        chmod($up . '/ro', 0555);
        $err = delete_own_observation($pdo, $alice, $fail, $up);
        chmod($up . '/ro', 0755);
        check('delete: failing move reports error', $err !== null);
        check('delete: failing move keeps DB rows', $count('SELECT COUNT(*) FROM observations WHERE id = ?', [$fail]) === 1
            && $count('SELECT COUNT(*) FROM observation_photos WHERE observation_id = ?', [$fail]) === 2);
        check('delete: failing move restores moved file', is_file($up . '/f1.jpg') && is_file($up . '/ro/f2.jpg'));
        check('delete: failing move leaves no quarantine dir', glob($up . '/.trash_*') === []);
    }

    // path escaping uploads/ is refused before anything changes
    $outside = sys_get_temp_dir() . '/obs_outside_' . bin2hex(random_bytes(4)) . '.jpg';
    file_put_contents($outside, 'secret');
    $esc = $mkObs($alice, 'unverified', ['e1.jpg']);
    $pdo->prepare('UPDATE observation_photos SET file_name = ? WHERE observation_id = ?')->execute(['../' . basename($outside), $esc]);
    check('delete: path traversal refused', delete_own_observation($pdo, $alice, $esc, $up) !== null
        && is_file($outside) && $count('SELECT COUNT(*) FROM observations WHERE id = ?', [$esc]) === 1);
    unlink($outside);

    // success: own unverified goes, photos go, others stay
    check('delete: own unverified succeeds', delete_own_observation($pdo, $alice, $aU, $up) === null);
    check('delete: row and photo rows gone', $count('SELECT COUNT(*) FROM observations WHERE id = ?', [$aU]) === 0
        && $count('SELECT COUNT(*) FROM observation_photos WHERE observation_id = ?', [$aU]) === 0);
    check('delete: files gone, quarantine cleaned', !is_file($up . '/a1.jpg') && !is_file($up . '/a2.jpg') && glob($up . '/.trash_*') === []);
    check('delete: other records untouched', is_file($up . '/b1.jpg') && is_file($up . '/av.jpg')
        && $count('SELECT COUNT(*) FROM observations WHERE id IN (?, ?, ?)', [$aV, $aD, $bU]) === 3);
    check('delete: second attempt refused', delete_own_observation($pdo, $alice, $aU, $up) !== null);

    $pdo->rollBack();
    check('db: fixtures rolled back', $count('SELECT COUNT(*) FROM users WHERE id IN (?, ?)', [$alice, $bob]) === 0);

    exec('chmod -R u+rwX ' . escapeshellarg($up));
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($up, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($up);
}
$_SESSION = $csrfSeed === null ? [] : ['csrf' => $csrfSeed];

array_map('unlink', glob($dir . '/*'));
rmdir($dir);
exit($fails ? 1 : 0);
