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
<div class="page-head page-head--map">
    <h1>Harita ve mevsim</h1>
    <p class="lead">Yalnızca yeşil işaretlerin türü uzman onaylıdır. Haritadaki hiçbir kayda dayanarak mantar tüketmeyin.</p>
</div>
<section class="map-panel" aria-label="Harita paneli">
<form class="filters" id="map-filters" aria-label="Harita filtreleri">
    <?php // Hidden: the month chart, the season links, the search and the side panel set these; map.js reads them like any other filter. ?>
    <select name="season" autocomplete="off" aria-label="Mevsim" hidden>
        <option value=""></option>
        <?php foreach (SEASONS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <select name="month" autocomplete="off" aria-label="Ay" hidden>
        <option value=""></option>
        <?php foreach (MONTHS as $m => $label): ?><option value="<?= (int)$m ?>"><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <select name="taxon_id" autocomplete="off" aria-label="Tür" hidden>
        <option value=""></option>
        <?php foreach ($taxa as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['scientific_name']) ?></option><?php endforeach; ?>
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
            <button class="btn btn--ghost" type="button" id="map-more" aria-expanded="false" aria-controls="map-more-fields">Filtreler</button>
        </div>
    </div>
    <div class="map-more" id="map-more-fields" hidden>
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
    </div>
</form>
<div class="map-bar">
    <p id="map-status" tabindex="-1" role="status" aria-live="polite"></p>
    <ul class="map-active" id="map-active" aria-label="Açık filtreler"></ul>
</div>
<?php // Hatch of the province areas; map.js points the shapes at it. ?>
<svg class="map-hatch" aria-hidden="true" focusable="false" width="0" height="0"><defs><pattern id="map-hatch" width="7" height="7" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><path d="M0 0V7"/></pattern></defs></svg>
<div class="map-layout">
<div id="map" class="map" role="application" aria-label="Gözlem haritası"
     data-api="<?= e(BASE_URL) ?>/api/observations_geojson.php"
     data-provinces="<?= e(BASE_URL) ?>/assets/data/tr-provinces.json?v=<?= (int)@filemtime(__DIR__ . '/assets/data/tr-provinces.json') ?>"
     data-edibility="<?= e(json_encode(EDIBILITY, JSON_UNESCAPED_UNICODE)) ?>"
     data-taxa="<?= e(json_encode(array_map(static fn(array $t) => ['id' => (int)$t['id'], 'sci' => $t['scientific_name'], 'tr' => $t['common_name_tr'] ?? ''], $taxa), JSON_UNESCAPED_UNICODE)) ?>"></div>
<section class="months" aria-labelledby="months-h">
    <h2 id="months-h">Hangi ayda kaç kayıt var?</h2>
    <div class="months__chart" id="map-months">
        <?php foreach (SEASONS as $key => $label): ?>
        <div class="months__season" data-season-group="<?= e($key) ?>">
            <?php foreach ([3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 1, 2] as $m): if (season_of_month($m) !== $key) continue; // from March, so winter stays in one piece ?>
            <button class="months__month" type="button" data-month="<?= $m ?>" aria-pressed="false">
                <span class="months__count"></span>
                <svg viewBox="0 0 10 100" preserveAspectRatio="none" aria-hidden="true"><rect x="0" y="100" width="10" height="0"/></svg>
                <abbr title="<?= e(MONTHS[$m]) ?>"><?= e(mb_substr(MONTHS[$m], 0, 3)) ?></abbr>
            </button>
            <?php endforeach; ?>
            <a class="months__name" href="<?= e("$url?season=$key") ?>" data-season="<?= e($key) ?>"<?= $key === $selected ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="months__note">Bir aya veya mevsime tıklayınca harita süzülür. Sayılar gözlemci yoğunluğunu da yansıtır; tarihi olmayan il kayıtları sayılmaz. <a href="#takvim">Türlerin mevsim takvimi</a></p>
</section>
<aside class="map-side" id="map-side" aria-label="Tür ve yer özeti"></aside>
</div>
<ul class="map-legend" aria-label="İşaretlerin anlamı">
    <li><span class="pin pin--verified" aria-hidden="true">✓</span> Uzman onaylı gözlem</li>
    <li><span class="map-legend__scale" aria-hidden="true"><span class="map-cell map-cell--1">1</span><span class="map-cell map-cell--2">2+</span><span class="map-cell map-cell--3">5+</span><span class="map-cell map-cell--4">20+</span></span> Karedeki onaylanmamış kayıt sayısı; yakınlaşınca tek tek görünür</li>
    <li><span class="pin pin--unverified" aria-hidden="true">?</span> Doğrulanmamış gözlem</li>
    <li><span class="pin pin--gbif" aria-hidden="true">G</span> <span><a href="https://www.gbif.org/">GBIF.org</a> kaydı; gözlemci ve lisans işaretin penceresinde</span></li>
    <li><svg class="map-legend__province" viewBox="0 0 28 28" aria-hidden="true"><rect x="1" y="1" width="26" height="26" fill="url(#map-hatch)"/></svg> Kaynağın türü bütün il için yazdığı yer</li>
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
