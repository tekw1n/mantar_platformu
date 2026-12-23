<?php
declare(strict_types=1);
require_once __DIR__ . '/season.php';

// Public map data. 'disputed' is never exposed.
const MAP_STATUSES  = ['verified', 'unverified'];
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
        $where[] = 'MONTH(o.event_date) IN (' . implode(', ', array_filter(range(1, 12), static fn(int $m): bool => season_of_month($m) === $season)) . ')';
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

function geojson_collection(array $rows, string $baseUrl): array
{
    return ['type' => 'FeatureCollection', 'features' => array_map(static fn(array $r) => geojson_feature($r, $baseUrl), $rows)];
}
