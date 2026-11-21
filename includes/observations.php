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
