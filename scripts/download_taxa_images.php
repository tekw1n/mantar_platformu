<?php
declare(strict_types=1);
// Fetch one open-licence photo per taxon from Wikimedia Commons into assets/img/taxa/<slug>.jpg.
//   /opt/lampp/bin/php scripts/download_taxa_images.php [--force]
//   /opt/lampp/bin/php scripts/download_taxa_images.php --recipes   (hand-picked dish photos into assets/img/recipes/)
//   /opt/lampp/bin/php scripts/download_taxa_images.php --picked    (hand-picked species photos, TAXON_FILES)
// Re-running skips taxa whose image_path points at a valid file. Local DB only (config/config.php).

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/commons.php';
require_once __DIR__ . '/../includes/taxa.php';

const UA = 'MycologyFieldAtlas/1.0 (https://github.com/tekw1n/mantar_platformu)';
const RECIPE_UA = 'MushroomDishPhotoFetcher/1.0';
// Amanita caesarea, Agaricus campestris and Terfezia boudieri have no open-licence dish photo of the right species on Commons:
// they show the mushroom itself, and taxa.recipe_image_subject says so on the page.
const RECIPE_FILES = [
    'Amanita caesarea' => 'File:Oronges.jpg',
    'Boletus edulis' => 'File:Linguine with porcini mushrooms - Flickr - McPig.jpg',
    'Cantharellus cibarius' => 'File:Omelette aux girolles 0002.jpg',
    'Agaricus campestris' => 'File:2010-08-07 Agaricus campestris cropped.jpg',
    'Lactarius deliciosus' => 'File:Frying red pine mushrooms in a pan (54064465568).jpg',
    'Pleurotus ostreatus' => 'File:Neutari-bokkeum.jpg',
    'Morchella esculenta' => 'File:Omelette aux morilles et pensées 01.jpg',
    'Armillaria mellea' => 'File:Honey mushrooms cooked.jpg',
    'Terfezia boudieri' => 'File:Trueffel Wuesten (4).JPG',
];
// The search below ranks by name and size only. These two were chosen by eye because its pick hid the traits that identify the species.
// The cultivated species below were also chosen by eye, among files whose title or category names the species.
const TAXON_FILES = [
    'Amanita muscaria' => 'File:Fliegenpilz fly agaric Amanita muscaria.JPG',
    'Cantharellus cibarius' => 'File:2007-07-14 Cantharellus cibarius cropped.jpg',
    'Agaricus bisporus' => 'File:Agaricus bisporus 1.jpg',
    'Lentinula edodes' => 'File:Shiitake Lentinula edodes.jpg',
    'Hericium erinaceus' => 'File:2006-11-03 Hericium erinaceus crop.jpg',
    'Cyclocybe aegerita' => 'File:Agrocybe aegerita. Galicia (Spain).jpg',
    'Flammulina filiformis' => 'File:Flammulina filiformis 252492058.jpg',
];
const MAX_WIDTH = 800;
ini_set('memory_limit', '512M');
$dir   = __DIR__ . '/../assets/img/taxa';
$force = in_array('--force', $argv, true);

/** GET with timeout, 429/5xx retry and a size cap. Returns body or null. */
function http_get(string $url, bool $binary = false, string $ua = UA): ?string
{
    for ($try = 1; $try <= 3; $try++) {
        $got = 0;
        $ch  = curl_init($url);
        $opt = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_USERAGENT      => $ua,
            CURLOPT_NOPROGRESS     => false,
            CURLOPT_PROGRESSFUNCTION => static function ($ch, $dt, $d) use (&$got): int { $got = (int)$d; return $d > COMMONS_MAX_BYTES ? 1 : 0; },
        ];
        if (is_file('/etc/ssl/certs/ca-certificates.crt')) {
            $opt[CURLOPT_CAINFO] = '/etc/ssl/certs/ca-certificates.crt';
        }
        curl_setopt_array($ch, $opt);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($body !== false && $code === 200) {
            return (string)$body;
        }
        if ($code !== 429 && ($code < 500 || $code > 599) && $body !== false) {
            return null;
        }
        sleep($try * 2);
    }
    return null;
}

/** Decode, fix EXIF orientation, scale to MAX_WIDTH (never up), flatten onto archive paper, strip metadata, write atomically. */
function save_jpeg(string $bytes, string $dest): bool
{
    $info = @getimagesizefromstring($bytes);
    if ($info === false || $info[0] * $info[1] > COMMONS_MAX_PIXELS || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        return false;
    }
    $src = @imagecreatefromstring($bytes);
    if ($src === false) {
        return false;
    }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
        $deg  = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
        if ($deg !== 0 && ($rot = imagerotate($src, $deg, 0)) !== false) {
            $src = $rot;
        }
    }
    [$w, $h] = [imagesx($src), imagesy($src)];
    $nw = min($w, MAX_WIDTH);
    $nh = max(1, (int)round($h * $nw / $w));
    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 0xF6, 0xF4, 0xEE));
    imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $tmp = $dest . '.tmp' . getmypid();
    $ok  = imagejpeg($out, $tmp, 82) && chmod($tmp, 0644) && rename($tmp, $dest);
    if (!$ok && is_file($tmp)) {
        unlink($tmp);
    }
    return $ok;
}

/** These photos were chosen by eye, so the exact Commons file is named here; licence, host and size are still checked. */
function download_picked_photos(array $files, string $rel, PDOStatement $upd): bool
{
    $dir = __DIR__ . '/../' . $rel;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $ok  = true;
    foreach ($files as $name => $title) {
        $slug = taxon_slug($name);
        $body = http_get('https://commons.wikimedia.org/w/api.php?' . http_build_query([
            'action' => 'query', 'format' => 'json', 'titles' => $title, 'prop' => 'imageinfo', 'iiprop' => 'url|extmetadata|size|mime',
            'iiextmetadatafilter' => 'Artist|LicenseShortName',
        ]), false, RECIPE_UA);
        $pages = json_decode((string)$body, true)['query']['pages'] ?? [];
        $ii    = (reset($pages) ?: [])['imageinfo'][0] ?? null;
        $lic   = (string)($ii['extmetadata']['LicenseShortName']['value'] ?? '');
        usleep(2_000_000); // Commons answers 429 to anything faster from a generic client
        $img = $ii !== null && $ii['mime'] === 'image/jpeg' && $ii['size'] <= COMMONS_MAX_BYTES && commons_license_ok($lic) && commons_url_ok($ii['url'])
            ? http_get($ii['url'], true, RECIPE_UA) : null;
        if ($img === null || !save_jpeg($img, "$dir/$slug.jpg")) {
            echo "FAIL  $name  $title\n";
            $ok = false;
            continue;
        }
        $upd->execute(["$rel/$slug.jpg", commons_credit(commons_clean_artist((string)($ii['extmetadata']['Artist']['value'] ?? '')), $lic), $name]);
        echo "OK    $name  $lic  $title\n";
        usleep(2_000_000);
    }
    return $ok;
}

if (in_array('--recipes', $argv, true)) {
    exit(download_picked_photos(RECIPE_FILES, 'assets/img/recipes', db()->prepare("UPDATE taxa SET recipe_image_path = ?, recipe_image_credit = ? WHERE scientific_name = ? AND edibility = 'edible'")) ? 0 : 1);
}
if (in_array('--picked', $argv, true)) {
    exit(download_picked_photos(TAXON_FILES, 'assets/img/taxa', db()->prepare('UPDATE taxa SET image_path = ?, image_credit = ? WHERE scientific_name = ?')) ? 0 : 1);
}

if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}
$upd = db()->prepare('UPDATE taxa SET image_path = ?, image_credit = ? WHERE id = ?');
$report = [];

foreach (db()->query('SELECT id, scientific_name, image_path FROM taxa ORDER BY id ASC')->fetchAll() as $t) {
    $name = $t['scientific_name'];
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)) ?? '', '-');
    $rel  = "assets/img/taxa/$slug.jpg";
    $dest = "$dir/$slug.jpg";

    if ((!$force || isset(TAXON_FILES[$name])) && $t['image_path'] === $rel && is_file($dest) && @getimagesize($dest) !== false) {
        echo "SKIP  $name (already present)\n";
        continue;
    }

    $q = 'https://commons.wikimedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrsearch' => $name . ' filetype:bitmap',
        'gsrnamespace' => 6, 'gsrlimit' => 20, 'prop' => 'imageinfo', 'iiprop' => 'url|extmetadata|size|mime',
        'iiextmetadatafilter' => 'Artist|LicenseShortName|Categories',
    ]);
    usleep(700_000);
    $pick = ($body = http_get($q)) === null ? null : commons_pick(json_decode($body, true), $name);
    if ($pick === null) {
        echo "NONE  $name (no suitable open-licence photo)\n";
        continue;
    }
    usleep(700_000);
    $img = http_get($pick['url'], true);
    if ($img === null || !save_jpeg($img, $dest)) {
        echo "FAIL  $name (download or decode)\n";
        continue;
    }
    $upd->execute([$rel, $pick['credit'], $t['id']]);
    $report[] = [$slug, filesize($dest), $pick['license'], $pick['title']];
    echo sprintf("OK    %s  %d B  %s  %s\n", $name, filesize($dest), $pick['license'], $pick['title']);
}
