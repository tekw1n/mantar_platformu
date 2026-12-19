<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';
require_once __DIR__ . '/includes/map.php';

$taxa = db()->query('SELECT id, scientific_name FROM taxa ORDER BY scientific_name')->fetchAll();
[$headExtra, $footExtra] = leaflet_assets(true);
$footExtra .= '<script src="' . e(BASE_URL) . '/assets/js/map.js"></script>';

$pageTitle = 'Gözlem Haritası';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <span class="kicker">Saha araştırma paneli</span>
    <h1>Gözlem Haritası</h1>
    <p class="lead">Kim, nerede, ne gördü? Yeşil işaretçiler uzman onaylı, kehribar işaretçiler doğrulanmamış gözlemlerdir. Doğrulanmamış kayıtlara güvenmeyin.</p>
</div>
<section class="map-panel" aria-label="Harita paneli">
<form class="filters" id="map-filters" aria-label="Harita filtreleri">
    <div class="field">
        <label for="f-status">Durum</label>
        <select id="f-status" name="status">
            <option value="">Tümü</option>
            <option value="verified">Doğrulanmış</option>
            <option value="unverified">Doğrulanmamış</option>
        </select>
    </div>
    <div class="field">
        <label for="f-edibility">Yenilebilirlik (uzman onaylı türler)</label>
        <select id="f-edibility" name="edibility">
            <option value="">Tümü</option>
            <?php foreach (EDIBILITY as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="f-taxon">Tür</label>
        <select id="f-taxon" name="taxon_id">
            <option value="">Tümü</option>
            <?php foreach ($taxa as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['scientific_name']) ?></option><?php endforeach; ?>
        </select>
    </div>
</form>
<p class="field__help" id="map-status" role="status" aria-live="polite"></p>
<div id="map" class="map" role="application" aria-label="Gözlem haritası"
     data-api="<?= e(BASE_URL) ?>/api/observations_geojson.php"
     data-edibility="<?= e(json_encode(EDIBILITY, JSON_UNESCAPED_UNICODE)) ?>"></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
