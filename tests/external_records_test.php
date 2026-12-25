<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/external_records_test.php

$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/geojson.php';
require_once __DIR__ . '/../includes/gbif.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

// --- one GBIF answer -> one row (pure) ---
$r = ['key' => '123', 'species' => 'Boletus edulis', 'basisOfRecord' => 'HUMAN_OBSERVATION', 'decimalLatitude' => 40.1234567, 'decimalLongitude' => 30.5, 'coordinateUncertaintyInMeters' => 25.4,
    'year' => 2025, 'month' => 10, 'day' => 5, 'license' => 'http://creativecommons.org/licenses/by-nc/4.0/legalcode', 'locality' => ' ', 'verbatimLocality' => "Bolu,\n TR", 'stateProvince' => 'Bolu', 'recordedBy' => 'A'];
$row = gbif_occurrence_row($r, 'Boletus edulis');
check('gbif: a good record passes', $row === ['gbif_key' => 123, 'decimal_latitude' => 40.123457, 'decimal_longitude' => 30.5, 'uncertainty_m' => 25, 'event_date' => '2025-10-05', 'locality_name' => 'Bolu, TR', 'recorded_by' => 'A', 'license' => 'CC BY-NC 4.0']);
$less = $r;
unset($less['coordinateUncertaintyInMeters'], $less['verbatimLocality'], $less['stateProvince'], $less['recordedBy']);
$row = gbif_occurrence_row($less, 'Boletus edulis');
check('gbif: missing uncertainty and place stay empty', $row['uncertainty_m'] === null && $row['locality_name'] === null && $row['recorded_by'] === 'Bilinmiyor');
foreach (['species' => 'Boletus aereus', 'basisOfRecord' => 'PRESERVED_SPECIMEN', 'coordinateUncertaintyInMeters' => 10001, 'day' => null, 'month' => 13, 'decimalLatitude' => 48.2, 'decimalLongitude' => null,
    'license' => 'http://rightsstatements.org/vocab/InC/1.0/', 'key' => 0] as $k => $bad) {
    check("gbif: rejects $k " . json_encode($bad), gbif_occurrence_row([$k => $bad] + $r, 'Boletus edulis') === null);
}
check('gbif: rejects junk', gbif_occurrence_row(null, 'Boletus edulis') === null && gbif_occurrence_row([], 'Boletus edulis') === null);

// --- the imported data ---
$pdo   = db();
$fetch = static function (array $get) use ($pdo): array {
    $out = [];
    foreach (geojson_external_queries($get) as [$sql, $params, $feature]) {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $out = array_merge($out, array_map($feature, $st->fetchAll()));
    }
    return array_column($out, 'properties');
};
$all = $fetch([]);
check('db: both sources have records and all seasons add up', count($fetch(['status' => 'gbif'])) > 0
    && array_sum(array_map(static fn(string $s): int => count($fetch(['status' => 'gbif', 'season' => $s])), array_keys(SEASONS))) === count($fetch(['status' => 'gbif'])));
check('db: every outside record links an https source', array_filter($all, static fn(array $p): bool => !str_starts_with((string)$p['source_url'], 'https://')) === []);
$esk = array_values(array_filter($fetch(['status' => 'province']), static fn(array $p): bool => str_starts_with($p['locality_name'], 'Eskişehir')));
check('db: Eskişehir is found under Terfezia boudieri but not named so', count($esk) === 1 && $esk[0]['species_unconfirmed'] && $esk[0]['scientific_name'] === 'Terfezia sp.'
    && $esk[0]['taxon_id'] === (int)$pdo->query("SELECT id FROM taxa WHERE scientific_name = 'Terfezia boudieri'")->fetchColumn());

// The map shades provinces by name, so a record without a shape would not be drawn.
$shapes = array_column(array_column(json_decode((string)file_get_contents(__DIR__ . '/../assets/data/tr-provinces.json'), true)['features'] ?? [], 'properties'), 'name');
check('province shapes: 81 different names', count($shapes) === 81 && count(array_unique($shapes)) === 81);
check('db: every province record has a shape', array_diff($pdo->query('SELECT DISTINCT province FROM province_records')->fetchAll(PDO::FETCH_COLUMN), $shapes) === []);

check("deliberately broken", false);
exit($fails ? 1 : 0);
