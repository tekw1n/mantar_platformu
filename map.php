<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/season.php';
require_once __DIR__ . '/includes/map.php';

$taxa = db()->query('SELECT id, scientific_name, common_name_tr FROM taxa ORDER BY scientific_name')->fetchAll();

$current  = season_of(new DateTimeImmutable('now'));
$selected = season_selected($_GET['season'] ?? null);
$rows     = season_calendar(db());
$counts   = array_count_values(array_merge([], ...array_column($rows, 'seasons')));
$unknown  = count(array_filter($rows, static fn(array $r): bool => $r['seasons'] === []));
$shown    = $selected === 'all' ? count($rows) : ($counts[$selected] ?? 0);
$url      = BASE_URL . '/map.php';

[$headExtra, $footExtra] = leaflet_assets(true);
$footExtra .= '<script src="' . e(BASE_URL) . '/assets/js/map.js?v=' . (int)@filemtime(__DIR__ . '/assets/js/map.js') . '"></script>'
    . '<script src="' . e(BASE_URL) . '/assets/js/season.js?v=' . (int)@filemtime(__DIR__ . '/assets/js/season.js') . '"></script>'; // after map.js: both listen to the form

$pageTitle = 'Harita ve mevsim';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <span class="kicker">Saha araştırma paneli</span>
    <h1>Harita ve mevsim</h1>
    <p class="lead">Kim, nerede, ne gördü? Yalnızca yeşil işaretçilerin türünü platform uzmanı doğruladı; diğer kayıtlara dayanarak mantar tüketmeyin. <a href="#takvim">Mevsim takvimi haritanın altında.</a></p>
</div>
<section class="map-panel" aria-label="Harita paneli">
<form class="filters" id="map-filters" aria-label="Harita filtreleri">
    <?php // Hidden: the season links and the ring set it (season.js); map.js reads it like any other filter. ?>
    <select name="season" autocomplete="off" hidden>
        <option value=""></option>
        <?php foreach (SEASONS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <div class="field map-search">
        <label for="f-search">Tür veya yer ara</label>
        <div class="map-search__row">
            <div class="map-search__field">
                <input type="search" id="f-search" role="combobox" aria-expanded="false" aria-controls="map-suggest" aria-autocomplete="list" placeholder="ör. Kuzugöbeği, Eskişehir" autocomplete="off" maxlength="100">
                <ul class="map-suggest" id="map-suggest" role="listbox" aria-label="Öneriler" hidden></ul>
            </div>
            <button class="btn btn--primary" type="submit">Ara</button>
            <button class="btn btn--ghost" type="button" id="map-locate">Konumuma git</button>
        </div>
    </div>
    <div class="field">
        <label for="f-status">Kayıt türü</label>
        <select id="f-status" name="status">
            <option value="">Tümü</option>
            <option value="verified">Uzman onaylı</option>
            <option value="unverified">Doğrulanmamış</option>
            <option value="gbif">GBIF kaydı</option>
            <option value="province">İl düzeyinde kayıt</option>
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
    <div class="field">
        <label for="f-month">Ay</label>
        <select id="f-month" name="month">
            <option value="">Tümü</option>
            <?php foreach (['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'] as $i => $label): ?><option value="<?= $i + 1 ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select>
    </div>
</form>
<ul class="season__chips" aria-label="Mevsim seç">
    <?php foreach (['all' => 'Tümü'] + SEASONS as $key => $label): ?>
        <li><a href="<?= e($key === 'all' ? $url : "$url?season=$key") ?>" data-season="<?= e($key) ?>"<?= $key === $selected ? ' aria-current="true"' : '' ?>><?= e($label) ?></a></li>
    <?php endforeach; ?>
</ul>
<p class="field__help" id="map-status" role="status" aria-live="polite"></p>
<div class="map-layout">
<div id="map" class="map" role="application" aria-label="Gözlem haritası"
     data-api="<?= e(BASE_URL) ?>/api/observations_geojson.php"
     data-edibility="<?= e(json_encode(EDIBILITY, JSON_UNESCAPED_UNICODE)) ?>"
     data-taxa="<?= e(json_encode(array_map(static fn(array $t) => ['id' => (int)$t['id'], 'sci' => $t['scientific_name'], 'tr' => $t['common_name_tr'] ?? ''], $taxa), JSON_UNESCAPED_UNICODE)) ?>"></div>
<aside class="map-side" id="map-side" aria-label="Tür ve yer özeti"></aside>
</div>
<ul class="map-legend" aria-label="İşaretlerin anlamı">
    <li><span class="pin pin--verified" aria-hidden="true">✓</span> Uzman onaylı gözlem</li>
    <li><span class="pin pin--unverified" aria-hidden="true">?</span> Doğrulanmamış gözlem</li>
    <li><span class="pin pin--gbif" aria-hidden="true">G</span> <span><a href="https://www.gbif.org/">GBIF.org</a> kaydı; gözlemci ve lisans işaretin penceresinde</span></li>
    <li><span class="pin pin--province" aria-hidden="true">İl</span> Türün o ilde bulunduğunu yazan kaynak; işaret il merkezinde</li>
</ul>
</section>

<section class="chapter" id="takvim" aria-labelledby="calendar-h">
<h2 id="calendar-h">Mevsim takvimi</h2>
<p class="field__help">Mevsim seçimi iki yeri birden süzer: haritada <strong>görüldüğü tarihe</strong> (il kayıtlarında kaynağın yazdığı mevsime), bu tabloda <strong>türün kayıtlı mevsimine</strong> bakılır. İkisi bu yüzden farklı türler gösterebilir.</p>
<div class="season">
    <div class="season__side">
        <?= season_ring($counts, $selected, $current, $url) ?>
        <p class="field__help">İlkbahar mart–mayıs, yaz haziran–ağustos, sonbahar eylül–kasım, kış aralık–şubat sayıldı. Gerçek çıkış zamanı yükseltiye ve havaya göre kayar. Mevsim tek başına teşhis ölçütü değildir.</p>
    </div>

    <div>
        <p class="season__count" role="status"><strong><?= (int)$shown ?></strong> tür gösteriliyor.<?= $unknown ? ' ' . $unknown . ' türün mevsim kaydı yok; yalnız "Tümü" seçiliyken listelenir.' : '' ?></p>
        <div class="table-wrap">
        <table class="table season-table" data-season="<?= e($selected) ?>">
            <caption class="sr-only">Türlerin mevsimlere göre kaydı</caption>
            <thead>
                <tr>
                    <th scope="col">Tür</th>
                    <?php foreach (SEASONS as $key => $label): ?>
                        <th scope="col" class="s-<?= e($key) ?>"><?= e($label) ?><?= $key === $current ? '<span class="sr-only"> (şimdi)</span>' : '' ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                <tr data-seasons="<?= e(implode(' ', $r['seasons'])) ?>"<?= $selected !== 'all' && !in_array($selected, $r['seasons'], true) ? ' hidden' : '' ?>>
                    <th scope="row">
                        <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$r['id'] ?>"><span class="taxon-scientific-name"><?= e($r['scientific_name']) ?></span></a>
                        <?= edibility_mark($r['edibility']) ?>
                        <?php if ($r['has_deadly']): ?><span class="badge badge--danger">Ölümcül benzeri var</span><?php endif; ?>
                        <?php if (!$r['seasons']): ?><span class="season-table__none">Kayıtta mevsim yok</span><?php endif; ?>
                    </th>
                    <?php foreach (SEASONS as $key => $label): $has = in_array($key, $r['seasons'], true); ?>
                        <td class="s-<?= e($key) ?>"><span class="dot<?= $has ? ' dot--on' : '' ?>" aria-hidden="true"></span><span class="sr-only"><?= e($label) . ($has ? ': var' : ': yok') ?></span></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
