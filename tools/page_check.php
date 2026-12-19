<?php
declare(strict_types=1);
// Dev only: loads each real species page in an iframe and checks what captures cannot show (tools/page_check.js).
// URL: tools/page_check.php?ids=3,4&run=page
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
if (APP_ENV !== 'local' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}
$ids = array_values(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? ''))), static fn(int $i): bool => $i > 0));
$run = preg_match('/^[a-z0-9-]{1,30}$/', (string)($_GET['run'] ?? '')) ? $_GET['run'] : 'page';
?>
<!DOCTYPE html>
<html lang="tr">
<head><meta charset="utf-8"><title>morph3d page check</title></head>
<body data-base="<?= e(BASE_URL) ?>" data-check="<?= e((string)json_encode(['ids' => $ids, 'run' => $run])) ?>">
<iframe width="1000" height="1400"></iframe>
<script src="<?= e(BASE_URL) ?>/tools/page_check.js"></script>
</body>
</html>
