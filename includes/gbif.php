<?php
declare(strict_types=1);
// Pure helpers for GBIF occurrence records (no network). Used by scripts/import_gbif.php.

const GBIF_MAX_UNCERTAINTY_M = 10000;
// licence URL as GBIF sends it => label; records under anything else are not imported
const GBIF_LICENSES = [
    'http://creativecommons.org/licenses/by/4.0/legalcode'       => 'CC BY 4.0',
    'http://creativecommons.org/licenses/by-nc/4.0/legalcode'    => 'CC BY-NC 4.0',
    'http://creativecommons.org/publicdomain/zero/1.0/legalcode' => 'CC0 1.0',
];

/**
 * One GBIF occurrence -> row for gbif_occurrences, or null when it must not be shown: another species than asked for,
 * not a field observation, outside Türkiye, no full date, too vague a position, or no open licence.
 */
function gbif_occurrence_row(mixed $r, string $species): ?array
{
    if (!is_array($r) || ($r['species'] ?? null) !== $species || ($r['basisOfRecord'] ?? null) !== 'HUMAN_OBSERVATION') {
        return null;
    }
    $key = $r['key'] ?? null;
    $key = is_string($key) && ctype_digit($key) ? (int)$key : $key;
    $lat = $r['decimalLatitude'] ?? null;
    $lon = $r['decimalLongitude'] ?? null;
    $unc = $r['coordinateUncertaintyInMeters'] ?? null;
    [$y, $m, $d] = [$r['year'] ?? null, $r['month'] ?? null, $r['day'] ?? null];
    if (!is_int($key) || $key < 1 || !is_numeric($lat) || !is_numeric($lon) || $lat < 35.5 || $lat > 42.5 || $lon < 25.5 || $lon > 45
        || !is_int($y) || !is_int($m) || !is_int($d) || !checkdate($m, $d, $y)
        || ($unc !== null && (!is_numeric($unc) || $unc > GBIF_MAX_UNCERTAINTY_M))
        || !isset(GBIF_LICENSES[$r['license'] ?? ''])) {
        return null;
    }
    $text = static fn(string $k): string => is_string($r[$k] ?? null) ? trim(preg_replace('/\s+/u', ' ', $r[$k]) ?? '') : '';
    $place = $text('locality') ?: ($text('verbatimLocality') ?: $text('stateProvince'));
    return [
        'gbif_key'          => $key,
        'decimal_latitude'  => round((float)$lat, 6),
        'decimal_longitude' => round((float)$lon, 6),
        'uncertainty_m'     => $unc === null ? null : (int)round((float)$unc),
        'event_date'        => sprintf('%04d-%02d-%02d', $y, $m, $d),
        'locality_name'     => $place === '' ? null : mb_substr($place, 0, 255),
        'recorded_by'       => mb_substr($text('recordedBy') ?: 'Bilinmiyor', 0, 150),
        'license'           => GBIF_LICENSES[$r['license']],
    ];
}
