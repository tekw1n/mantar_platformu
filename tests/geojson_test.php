<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/geojson_test.php  (no DB needed)

$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/geojson.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

// Filters
[$w, $p, $e] = geojson_filters([]);
check('filter: default excludes disputed', $e === null && $p === [] && str_contains($w, "'verified', 'unverified'") && !str_contains($w, 'disputed'));
[$w, $p, $e] = geojson_filters(['status' => 'verified', 'taxon_id' => '7', 'edibility' => 'deadly']);
check('filter: all three bound', $e === null && $p === ['verified', 7, 'deadly'] && substr_count($w, '?') === 3);
check('filter: values never in SQL', !str_contains($w, 'deadly') && !str_contains($w, 'verified'));
foreach ([['status' => 'disputed'], ['status' => "x' OR 1=1"], ['taxon_id' => '0'], ['taxon_id' => 'abc'], ['taxon_id' => '1 OR 1'], ['edibility' => 'tasty']] as $bad) {
    check('filter: rejects ' . json_encode($bad), geojson_filters($bad)[2] !== null);
}
[$w, $p, $e] = geojson_filters(['month' => '6']);
check('filter: month bound', $e === null && $p === [6] && str_contains($w, 'MONTH(o.event_date) = ?'));
foreach ([['month' => '0'], ['month' => '13'], ['month' => 'abc'], ['month' => '6 OR 1']] as $bad) {
    check('filter: rejects ' . json_encode($bad), geojson_filters($bad)[2] !== null);
}
foreach (['spring' => '3, 4, 5', 'summer' => '6, 7, 8', 'autumn' => '9, 10, 11', 'winter' => '1, 2, 12'] as $s => $months) {
    [$w, $p, $e] = geojson_filters(['season' => $s]);
    check("filter: season $s is its three months", $e === null && $p === [] && str_ends_with($w, "MONTH(o.event_date) IN ($months)"));
}
check('filter: empty season means all', geojson_filters(['season' => '']) === geojson_filters([]));
foreach ([['season' => 'all'], ['season' => 'monsoon'], ['season' => '1) OR (1=1'], ['season' => ['spring']]] as $bad) {
    check('filter: rejects ' . json_encode($bad), geojson_filters($bad)[2] !== null);
}
check('feature: taxon_id is int or null', geojson_feature(['id' => '1', 'occurrence_id' => 'u', 'taxon_id' => '3', 'verification_status' => 'unverified', 'decimal_latitude' => '1', 'decimal_longitude' => '2', 'locality_name' => null, 'event_date' => '2026-11-01', 'scientific_name' => null, 'common_name_tr' => null, 'edibility' => null, 'photo' => null], '')['properties']['taxon_id'] === 3);
check('sql: has limit and joins', str_contains(geojson_sql('1=1'), 'LIMIT ' . GEOJSON_LIMIT) && str_contains(geojson_sql('1=1'), "p.angle = 'cap_top'"));

// Features
$row = ['id' => '5', 'occurrence_id' => 'u-1', 'taxon_id' => '3', 'verification_status' => 'verified', 'decimal_latitude' => '39.766193',
        'decimal_longitude' => '30.526714', 'locality_name' => 'Eskişehir', 'event_date' => '2026-11-01', 'scientific_name' => 'Boletus edulis',
        'common_name_tr' => 'Porcini', 'edibility' => 'edible', 'photo' => 'ab.jpg'];
$fc = geojson_collection([$row], 'http://x/b');
$f  = $fc['features'][0];
check('geojson: FeatureCollection', $fc['type'] === 'FeatureCollection' && $f['type'] === 'Feature' && $f['geometry']['type'] === 'Point');
check('geojson: [lon, lat] order', $f['geometry']['coordinates'] === [30.526714, 39.766193]);
check('geojson: numeric coords', is_float($f['geometry']['coordinates'][0]) && is_float($f['geometry']['coordinates'][1]));
check('geojson: urls built from base', $f['properties']['photo_url'] === 'http://x/b/uploads/ab.jpg' && $f['properties']['taxon_url'] === 'http://x/b/taxon_detail.php?id=3');
check('geojson: verified keeps edibility', $f['properties']['edibility'] === 'edible');
$un = geojson_feature(['verification_status' => 'unverified', 'taxon_id' => '3', 'photo' => null, 'edibility' => 'edible'] + $row, 'b');
check('geojson: unverified hides edibility + taxon link', $un['properties']['edibility'] === null && $un['properties']['taxon_url'] === null && $un['properties']['photo_url'] === null);
check('geojson: empty collection encodes features as []', str_contains(json_encode(geojson_collection([], 'b')), '"features":[]'));

exit($fails ? 1 : 0);
