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
echo json_encode(geojson_collection($st->fetchAll(), BASE_URL), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
