<?php
declare(strict_types=1);

const REQUIRED_ANGLES = ['cap_top', 'gills_pores', 'stipe_base', 'bisection'];
const ANGLES = [
    'cap_top'     => 'Şapka üstü',
    'gills_pores' => 'Lamel / gözenek altı',
    'stipe_base'  => 'Sap tabanı',
    'bisection'   => 'Kesit (ikiye bölünmüş)',
    'habitat'     => 'Habitat (opsiyonel)',
];
const PHOTO_MAX_BYTES = 5 * 1024 * 1024;
const PHOTO_MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/** RFC 4122 v4 UUID for DwC occurrenceID. */
function uuid_v4(): string
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

/** Validate observation form input. Returns [clean row, field => message errors]. */
function validate_observation(array $in, ?DateTimeImmutable $today = null): array
{
    $today ??= new DateTimeImmutable('today');
    $err = [];
    $s = static fn(string $k): string => trim((string)($in[$k] ?? ''));

    $coord = static function (string $v, float $min, float $max): ?string {
        $v = str_replace(',', '.', $v);
        return (preg_match('/^-?\d{1,3}(\.\d{1,6})?$/', $v) && (float)$v >= $min && (float)$v <= $max) ? $v : null;
    };
    $lat = $coord($s('decimal_latitude'), -90, 90);
    $lon = $coord($s('decimal_longitude'), -180, 180);
    if ($lat === null) {
        $err['decimal_latitude'] = 'Enlem -90 ile 90 arasında olmalı.';
    }
    if ($lon === null) {
        $err['decimal_longitude'] = 'Boylam -180 ile 180 arasında olmalı.';
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $s('event_date'));
    if ($date === false || $date->format('Y-m-d') !== $s('event_date') || $date > $today) {
        $err['event_date'] = 'Geçerli, gelecekte olmayan bir tarih girin (YYYY-AA-GG).';
    }

    $locality = $s('locality_name');
    $notes    = $s('substrate_notes');
    $name     = $s('scientific_name');
    if (mb_strlen($locality) > 255) {
        $err['locality_name'] = 'Lokalite en çok 255 karakter olabilir.';
    }
    if (mb_strlen($notes) > 2000) {
        $err['substrate_notes'] = 'Notlar en çok 2000 karakter olabilir.';
    }
    if (mb_strlen($name) > 190) {
        $err['scientific_name'] = 'Tür adı en çok 190 karakter olabilir.';
    }

    return [[
        'decimal_latitude'  => $lat,
        'decimal_longitude' => $lon,
        'event_date'        => $s('event_date'),
        'locality_name'     => $locality === '' ? null : $locality,
        'substrate_notes'   => $notes === '' ? null : $notes,
        'scientific_name'   => $name === '' ? null : $name,
    ], $err];
}

/**
 * Validate one $_FILES entry by content, never by client name/type.
 * Returns [extension|null, error|null]. A missing file is an error only when $required.
 */
function validate_photo(?array $f, bool $required): array
{
    if ($f === null || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, $required ? 'Bu fotoğraf zorunlu.' : null];
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return [null, $f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE
            ? 'Dosya çok büyük (en çok 5 MB).' : 'Yükleme başarısız oldu.'];
    }
    if ($f['size'] <= 0 || $f['size'] > PHOTO_MAX_BYTES) {
        return [null, 'Dosya boyutu 5 MB sınırını aşıyor.'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!is_string($mime) || !isset(PHOTO_MIME_EXT[$mime])) {
        return [null, 'Yalnızca JPEG, PNG veya WebP kabul edilir.'];
    }
    return [PHOTO_MIME_EXT[$mime], null];
}

/** Validate all photo inputs. Returns [angle => ext, angle => error]. Missing required angle => error. */
function validate_photos(array $files): array
{
    $ok = $err = [];
    foreach (array_keys(ANGLES) as $angle) {
        [$ext, $e] = validate_photo($files[$angle] ?? null, in_array($angle, REQUIRED_ANGLES, true));
        if ($e !== null) {
            $err[$angle] = $e;
        } elseif ($ext !== null) {
            $ok[$angle] = $ext;
        }
    }
    return [$ok, $err];
}

/** Random, unguessable stored name. Extension comes from detected MIME only. */
function photo_filename(string $ext): string
{
    return bin2hex(random_bytes(16)) . '.' . $ext;
}

const PHOTO_MAX_PIXELS = 16_000_000; // keeps GD (4 bytes/pixel, doubled while rotating) inside 256M
const PHOTO_GD_FUNCS = [
    'image/jpeg' => ['imagecreatefromjpeg', 'imagejpeg', 85],
    'image/png'  => ['imagecreatefrompng', 'imagepng', 6],
    'image/webp' => ['imagecreatefromwebp', 'imagewebp', 85],
];

/**
 * Re-encode a validated upload with GD so EXIF, GPS, XMP and every other embedded block is dropped.
 * Writes $dest atomically (temp file in the same directory, then rename). Returns an error message, or null on success.
 * $fnExists is a test hook to simulate a GD build that lacks a function. Never falls back to storing the original.
 */
function sanitize_image(string $src, string $mime, string $dest, ?callable $fnExists = null): ?string
{
    $fnExists ??= 'function_exists';
    [$read, $write, $quality] = PHOTO_GD_FUNCS[$mime] ?? [null, null, 0];
    if ($read === null || !$fnExists('imagecreatetruecolor') || !$fnExists($read) || !$fnExists($write)) {
        return 'Sunucu bu görsel biçimini güvenli biçimde işleyemiyor; fotoğraf kabul edilmedi.';
    }
    $dir = dirname($dest);
    if (!is_dir($dir) || !is_writable($dir)) {
        return 'Fotoğraf kaydedilemedi.';
    }
    $info = @getimagesize($src);
    if ($info === false || $info['mime'] !== $mime) {
        return 'Görsel dosyası bozuk veya desteklenmiyor.';
    }
    if ($info[0] * $info[1] > PHOTO_MAX_PIXELS) {
        return 'Görsel çözünürlüğü çok yüksek (en çok 16 megapiksel).';
    }
    $limit = ini_parse_quantity((string)ini_get('memory_limit'));
    if ($limit !== -1 && $limit < 256 * 1048576) {
        @ini_set('memory_limit', '256M');
    }

    $img = @$read($src);
    if ($img === false) {
        return 'Görsel dosyası bozuk veya desteklenmiyor.';
    }
    if ($mime === 'image/jpeg') {
        // Re-encoding drops the Orientation tag, so bake it into the pixels first.
        $o = $fnExists('exif_read_data') && $fnExists('imagerotate') ? (int)(@exif_read_data($src)['Orientation'] ?? 1) : 1;
        if (in_array($o, [2, 5, 7], true)) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        } elseif ($o === 4) {
            imageflip($img, IMG_FLIP_VERTICAL);
        }
        $turn = [3 => 180, 5 => 90, 6 => -90, 7 => -90, 8 => 90][$o] ?? 0; // imagerotate is counter-clockwise
        if ($turn !== 0) {
            $img = imagerotate($img, $turn, 0) ?: $img;
        }
    } else {
        if (!imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);
    }

    $tmp = tempnam($dir, '.up_');
    if ($tmp === false) {
        return 'Fotoğraf kaydedilemedi.';
    }
    if (!@$write($img, $tmp, $quality) || filesize($tmp) === 0 || !@chmod($tmp, 0644) || !@rename($tmp, $dest)) {
        @unlink($tmp); // no half-written file, no temp leftover
        return 'Fotoğraf kaydedilemedi.';
    }
    return null;
}

/**
 * Decide a review. Returns [status, taxon_id|null, error|null].
 * 'verified' needs an expert-chosen taxon; 'disputed' may carry one.
 */
function validate_review(string $action, mixed $taxonId): array
{
    $tid = filter_var($taxonId, FILTER_VALIDATE_INT);
    $tid = ($tid !== false && $tid > 0) ? $tid : null;
    return match ($action) {
        'verify'  => $tid === null ? [null, null, 'Doğrulamak için tür seçin.'] : ['verified', $tid, null],
        'dispute' => ['disputed', $tid, null],
        default   => [null, null, 'Geçersiz işlem.'],
    };
}
