<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/geojson.php';

ini_set('serialize_precision', '-1'); // shortest round-trip floats (no 30.4600000000000008...)
header('Content-Type: application/geo+json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'GET only.']);
    exit;
}

[$where, $params, $error] = geojson_filters($_GET);
if ($error !== null) {
    http_response_code(400);
    echo json_encode(['error' => $error]);
    exit;
}

$st = db()->prepare(geojson_sql($where));
$st->execute($params);
$fc = geojson_collection($st->fetchAll(), BASE_URL);
foreach (geojson_external_queries($_GET) as [$sql, $params, $feature]) {
    $st = db()->prepare($sql);
    $st->execute($params);
    $fc['features'] = array_merge($fc['features'], array_map($feature, $st->fetchAll()));
}
echo json_encode($fc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
