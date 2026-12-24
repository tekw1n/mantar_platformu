<?php
declare(strict_types=1);
require_once __DIR__ . '/season.php';

// Public map data. 'disputed' is never exposed. 'gbif' and 'province' are records from outside the platform, kept in their own tables.
const MAP_STATUSES  = ['verified', 'unverified', 'gbif', 'province'];
const GEOJSON_LIMIT = 5000;

/**
 * Validate GET filters (trust boundary). Returns [where SQL, params, error|null].
 * Only constant SQL fragments are emitted; every value is bound.
 */
function geojson_filters(array $get): array
{
    $where  = [];
    $params = [];

    $status = (string)($get['status'] ?? '');
    if ($status === '') {
        $where[] = "o.verification_status IN ('verified', 'unverified')";
    } elseif (in_array($status, MAP_STATUSES, true)) {
        $where[]  = 'o.verification_status = ?';
        $params[] = $status;
    } else {
        return ['', [], 'Invalid status.'];
    }

    $taxon = $get['taxon_id'] ?? '';
    if ($taxon !== '' && $taxon !== null) {
        $tid = filter_var($taxon, FILTER_VALIDATE_INT);
        if ($tid === false || $tid < 1) {
            return ['', [], 'Invalid taxon_id.'];
        }
        $where[]  = 'o.taxon_id = ?';
        $params[] = $tid;
    }

    $month = $get['month'] ?? '';
    if ($month !== '' && $month !== null) {
        $m = filter_var($month, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
        if ($m === false) {
            return ['', [], 'Invalid month.'];
        }
        $where[]  = 'MONTH(o.event_date) = ?';
        $params[] = $m;
    }

    $season = $get['season'] ?? '';
    if ($season !== '' && $season !== null) {
        if (!is_string($season) || !isset(SEASONS[$season])) {
            return ['', [], 'Invalid season.'];
        }
        $where[] = 'MONTH(o.event_date) IN (' . season_months_sql($season) . ')';
    }

    $edib = (string)($get['edibility'] ?? '');
    if ($edib !== '') {
        if (!array_key_exists($edib, EDIBILITY)) {
            return ['', [], 'Invalid edibility.'];
        }
        $where[]  = 't.edibility = ?';
        $params[] = $edib;
    }
    return [implode(' AND ', $where), $params, null];
}

/** "3, 4, 5" for a known season. */
function season_months_sql(string $season): string
{
    return implode(', ', array_filter(range(1, 12), static fn(int $m): bool => season_of_month($m) === $season));
}

/**
 * Queries for the two outside sources: list of [SQL, params, feature function]. Only for filters geojson_filters() accepted.
 * No expert of the platform checked these records, so an edibility filter leaves them out.
 */
function geojson_external_queries(array $get): array
{
    $status = (string)($get['status'] ?? '');
    $taxon  = (int)($get['taxon_id'] ?? 0);
    $month  = (int)($get['month'] ?? 0);
    $season = (string)($get['season'] ?? '');
    if (($get['edibility'] ?? '') !== '') {
        return [];
    }
    $base = $taxon ? [['x.taxon_id = ?'], [$taxon]] : [['1 = 1'], []];
    $sql  = static fn(string $table, array $where): string => "SELECT x.*, t.scientific_name, t.common_name_tr FROM $table x JOIN taxa t ON t.id = x.taxon_id WHERE "
        . implode(' AND ', $where) . ' LIMIT ' . GEOJSON_LIMIT;
    $out = [];
    if ($status === '' || $status === 'gbif') {
        [$where, $params] = $base;
        if ($month) {
            $where[]  = 'MONTH(x.event_date) = ?';
            $params[] = $month;
        }
        if ($season !== '') {
            $where[] = 'MONTH(x.event_date) IN (' . season_months_sql($season) . ')';
        }
        $out[] = [$sql('gbif_occurrences', $where), $params, 'geojson_gbif_feature'];
    }
    if ($status === '' || $status === 'province') {
        [$where, $params] = $base;
        // These records have a season, not a date; a month filter asks for the season of that month.
        foreach (array_filter([$season, $month ? season_of_month($month) : '']) as $s) {
            $where[]  = 'FIND_IN_SET(?, x.seasons) > 0';
            $params[] = $s;
        }
        $out[] = [$sql('province_records', $where), $params, 'geojson_province_feature'];
    }
    return $out;
}

/** Full SELECT for the given validated WHERE. cap_top photo is the preview. */
function geojson_sql(string $where): string
{
    return 'SELECT o.id, o.occurrence_id, o.taxon_id, o.verification_status, o.decimal_latitude, o.decimal_longitude,
                   o.locality_name, o.event_date, COALESCE(t.scientific_name, o.scientific_name) AS scientific_name,
                   t.common_name_tr, t.edibility, p.file_name AS photo
            FROM observations o
            LEFT JOIN taxa t ON t.id = o.taxon_id
            LEFT JOIN observation_photos p ON p.observation_id = o.id AND p.angle = \'cap_top\'
            WHERE ' . $where . ' ORDER BY o.id DESC LIMIT ' . GEOJSON_LIMIT;
}

/** One DB row -> GeoJSON Feature. RFC 7946: coordinates are [longitude, latitude]. */
function geojson_feature(array $r, string $baseUrl): array
{
    $verified = $r['verification_status'] === 'verified';
    return [
        'type'     => 'Feature',
        'geometry' => ['type' => 'Point', 'coordinates' => [(float)$r['decimal_longitude'], (float)$r['decimal_latitude']]],
        'properties' => [
            'id'              => (int)$r['id'],
            'occurrence_id'   => $r['occurrence_id'],
            'taxon_id'        => $r['taxon_id'] !== null ? (int)$r['taxon_id'] : null,
            'status'          => $r['verification_status'],
            'scientific_name' => $r['scientific_name'],
            'common_name_tr'  => $r['common_name_tr'],
            // Edibility only comes from an expert-assigned taxon, never from the observer's guess.
            'edibility'       => ($verified && $r['edibility'] !== null) ? $r['edibility'] : null,
            'locality_name'   => $r['locality_name'],
            'event_date'      => $r['event_date'],
            'photo_url'       => $r['photo'] !== null ? $baseUrl . '/uploads/' . $r['photo'] : null,
            'taxon_url'       => ($verified && $r['taxon_id'] !== null) ? $baseUrl . '/taxon_detail.php?id=' . (int)$r['taxon_id'] : null,
        ],
    ];
}

/** What both outside sources share. Edibility and the species link stay empty: the identification was not checked here. */
function geojson_external_feature(array $r, string $id, string $status, array $properties): array
{
    return [
        'type'     => 'Feature',
        'geometry' => ['type' => 'Point', 'coordinates' => [(float)$r['decimal_longitude'], (float)$r['decimal_latitude']]],
        'properties' => $properties + [
            'id'              => $id,
            'taxon_id'        => (int)$r['taxon_id'],
            'status'          => $status,
            'scientific_name' => $r['scientific_name'],
            'common_name_tr'  => $r['common_name_tr'],
            'edibility'       => null,
            'photo_url'       => null,
            'taxon_url'       => null,
        ],
    ];
}

function geojson_gbif_feature(array $r): array
{
    return geojson_external_feature($r, 'gbif-' . (int)$r['gbif_key'], 'gbif', [
        'locality_name' => $r['locality_name'],
        'event_date'    => $r['event_date'],
        'uncertainty_m' => $r['uncertainty_m'] !== null ? (int)$r['uncertainty_m'] : null,
        'recorded_by'   => $r['recorded_by'],
        'license'       => $r['license'],
        'source_url'    => 'https://www.gbif.org/occurrence/' . (int)$r['gbif_key'],
    ]);
}

function geojson_province_feature(array $r): array
{
    $unconfirmed = $r['reported_name'] !== null;
    return geojson_external_feature($r, 'province-' . (int)$r['id'], 'province', ($unconfirmed ? ['scientific_name' => $r['reported_name'], 'common_name_tr' => null] : []) + [
        'species_unconfirmed' => $unconfirmed,
        'province'            => $r['province'], // the map shades this province
        'locality_name'       => $r['province'] . ' (il geneli)',
        'seasons'             => implode(', ', array_map(static fn(string $s): string => SEASONS[$s], season_set($r['seasons']))),
        'source_name'         => $r['source_name'],
        'source_url'          => preg_match('#^https://[^\s"<>]+\z#', $r['source_url']) ? $r['source_url'] : null,
    ]);
}

function geojson_collection(array $rows, string $baseUrl): array
{
    return ['type' => 'FeatureCollection', 'features' => array_map(static fn(array $r) => geojson_feature($r, $baseUrl), $rows)];
}
