<?php
declare(strict_types=1);
// Dev only: renders one taxon from fixed camera angles and sends PNGs to tools/shot_server.php.
// URL: tools/morph3d_shots.php?ids=3,4&run=before
require_once __DIR__ . '/../config/config.php';
if (APP_ENV !== 'local' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/taxa.php';
require_once __DIR__ . '/../includes/morph3d.php';

$ids = array_values(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? ''))), static fn(int $i): bool => $i > 0));
$run = preg_match('/^[a-z0-9-]{1,30}$/', (string)($_GET['run'] ?? '')) ? $_GET['run'] : 'before';
$st = db()->prepare('SELECT * FROM taxa WHERE id = ?');
$st->execute([$ids[0] ?? 0]);
$t = $st->fetch() ?: exit('no taxon');
$morph = json_decode(taxon_morph_json($t), true);
if (preg_match('/^[a-z0-9-]{1,30}$/', (string)($_GET['glb'] ?? ''))) { // QA: a throwaway model from the ignored shots folder
    $morph['glb'] = "tools/shots/{$_GET['glb']}.glb";
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<title>morph3d shots</title>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<div id="morph3d" class="morph3d__stage" data-base="<?= e(BASE_URL) ?>" data-morph="<?= e((string)json_encode($morph)) ?>"
     data-shot="<?= e((string)json_encode(['ids' => $ids, 'run' => $run])) ?>"></div>
<div class="anatomy" hidden>
    <div id="morph3d-info"></div>
    <p id="morph3d-lede"></p><p id="morph3d-credit" hidden></p><p id="morph3d-fallback" hidden></p>
    <?php foreach (taxon_morph_params($t)['parts'] as $part): ?><li><button class="anatomy__btn" data-part="<?= e($part['id']) ?>"></button></li><?php endforeach; ?>
    <!-- ui.js expects the viewer controls to exist -->
    <div class="morph3d__controls"><button id="morph3d-reset"></button><button id="morph3d-wire"></button><button id="morph3d-isolate"></button><button id="morph3d-clear"></button></div>
</div>
<script src="<?= e(BASE_URL) ?>/tools/morph3d_shots.js"></script>
<?= morph3d_scripts() ?>
</body>
</html>
