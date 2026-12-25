<?php
declare(strict_types=1);
// Writes the GBIF records of our species in Türkiye to an SQL file for phpMyAdmin (or the mysql client). Does not touch the DB.
//   /opt/lampp/bin/php scripts/import_gbif.php database/migrations/<date>_gbif_occurrences.sql

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}
require_once __DIR__ . '/../includes/gbif.php';

const GBIF_UA = 'MushroomOccurrenceImport/1.0';
const GBIF_PAGE = 300; // shortcut: one page per species, add offset paging when a species passes 300 records in Türkiye
// Accepted taxon keys. Terfezia boudieri (2595446) has no record in Türkiye; see province_records.
const GBIF_KEYS = [
    'Amanita caesarea' => 5240269, 'Amanita phalloides' => 5240325, 'Amanita muscaria' => 8168319, 'Boletus edulis' => 5954958,
    'Cantharellus cibarius' => 5249504, 'Omphalotus olearius' => 2538088, 'Agaricus campestris' => 5243458, 'Agaricus xanthodermus' => 5243412,
    'Lactarius deliciosus' => 5248629, 'Pleurotus ostreatus' => 2526530, 'Morchella esculenta' => 2594602, 'Gyromitra esculenta' => 5258510,
    'Macrolepiota procera' => 8914748, 'Lepiota brunneoincarnata' => 2535390, 'Armillaria mellea' => 2536891, 'Galerina marginata' => 8118872,
    'Agaricus bisporus' => 5243447, 'Lentinula edodes' => 2537743, 'Hericium erinaceus' => 5248508, 'Cyclocybe aegerita' => 7941167,
    'Flammulina filiformis' => 10418172,
];

/** SQL literal. The file is loaded without PDO, so values are quoted here: numbers as they are, text escaped. */
function sql_literal(string|int|float|null $v): string
{
    if ($v === null) {
        return 'NULL';
    }
    return is_string($v) ? "'" . strtr($v, ["\\" => "\\\\", "'" => "''", "\0" => '', "\n" => ' ', "\r" => ' ']) . "'" : (string)$v;
}

$out = $argv[1] ?? '';
if ($out === '') {
    fwrite(STDERR, "Usage: import_gbif.php <output.sql>\n");
    exit(1);
}

$sql = "-- GBIF occurrence records in Türkiye, written by scripts/import_gbif.php on " . date('Y-m-d') . ". Replaces the whole mirror; safe to run twice.\n"
     . "-- Needs the gbif_occurrences table. Species are matched by scientific name, so taxa ids may differ between databases.\n"
     . "SET NAMES utf8mb4;\nSTART TRANSACTION;\nDELETE FROM gbif_occurrences;\n";
$total = 0;
foreach (GBIF_KEYS as $species => $key) {
    if ($key < 1) { // an empty taxonKey would return every organism in the country
        fwrite(STDERR, "ABORT $species: bad key\n");
        exit(1);
    }
    $ch = curl_init('https://api.gbif.org/v1/occurrence/search?' . http_build_query(['taxonKey' => $key, 'country' => 'TR', 'hasCoordinate' => 'true',
        'hasGeospatialIssue' => 'false', 'basisOfRecord' => 'HUMAN_OBSERVATION', 'limit' => GBIF_PAGE]));
    $opt = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 30, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_USERAGENT => GBIF_UA];
    if (is_file('/etc/ssl/certs/ca-certificates.crt')) {
        $opt[CURLOPT_CAINFO] = '/etc/ssl/certs/ca-certificates.crt';
    }
    curl_setopt_array($ch, $opt);
    $json = json_decode((string)curl_exec($ch), true);
    if ((int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE) !== 200 || !is_array($json['results'] ?? null) || ($json['count'] ?? PHP_INT_MAX) > GBIF_PAGE) {
        fwrite(STDERR, "ABORT $species: HTTP error, unexpected answer or more than " . GBIF_PAGE . " records\n");
        exit(1); // nothing is written: a partial mirror would drop records from the map
    }
    $rows = array_values(array_filter(array_map(static fn($r) => gbif_occurrence_row($r, $species), $json['results'])));
    printf("%-26s %3d of %3d\n", $species, count($rows), $json['count']);
    $total += count($rows);
    if (!$rows) {
        continue;
    }
    $cols = array_keys($rows[0]);
    $selects = array_map(static fn(array $r): string => 'SELECT ' . implode(', ', array_map(static fn($c) => sql_literal($r[$c]) . " AS $c", $cols)), $rows);
    $sql .= 'INSERT INTO gbif_occurrences (taxon_id, ' . implode(', ', $cols) . ")\nSELECT t.id, v." . implode(', v.', $cols) . " FROM taxa t JOIN (\n"
          . implode("\nUNION ALL ", $selects) . "\n) v WHERE t.scientific_name = " . sql_literal($species) . ";\n";
}
file_put_contents($out, $sql . "COMMIT;\n");
echo "$total records -> $out\n";
