<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';
require_once __DIR__ . '/includes/morph3d.php';
require_once __DIR__ . '/includes/glossary.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$t  = null;
if ($id !== false && $id > 0) {
    $st = db()->prepare('SELECT * FROM taxa WHERE id = ?');
    $st->execute([$id]);
    $t = $st->fetch() ?: null;
}
if ($t === null) {
    http_response_code(404);
    $pageTitle = 'Tür bulunamadı';
    require __DIR__ . '/includes/header.php';
    echo '<h1>Tür bulunamadı</h1><p><a href="' . e(BASE_URL) . '/taxa.php">Kataloğa dön</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$lookalikes = lookalikes_of(db(), (int)$t['id']);

$st = db()->prepare(
    'SELECT h.ecosystem, h.substrate, h.description, sh.seasons
     FROM species_habitats sh JOIN habitats h ON h.id = sh.habitat_id
     WHERE sh.taxon_id = ? ORDER BY h.ecosystem'
);
$st->execute([$t['id']]);
$habitats = $st->fetchAll();

$features = [
    'Şapka'         => $t['cap_features'],
    'Lamel / gözenek' => $t['gill_pore_features'],
    'Sap / volva'   => $t['stipe_volva_features'],
    'Spor baskısı'  => $t['spore_print_color'],
];

$seenTerms = []; // glossary: each term is linked once per page
$pageTitle = $t['scientific_name'];
require __DIR__ . '/includes/header.php';
?>
<p><a class="back-link" href="<?= e(BASE_URL) ?>/taxa.php">&larr; Tür kataloğu</a></p>
<header class="monograph__head">
    <div>
        <span class="kicker">Tür monografisi · <?= e($t['family'] ?? '—') ?> · <a href="<?= e(BASE_URL) ?>/map.php?taxon_id=<?= (int)$t['id'] ?>">Haritada gör</a></span>
        <h1 class="taxon-scientific-name"><?= e($t['scientific_name']) ?></h1>
        <p class="monograph__sub lead">
            <?= e($t['common_name_tr'] ?? '—') ?>
            <?= edibility_mark($t['edibility']) ?>
        </p>
    </div>
    <?php $img = taxon_image_path($t['image_path'] ?? null); ?>
    <figure class="herbarium-frame">
        <img src="<?= e(BASE_URL . '/' . $img) ?>" alt="<?= $img === TAXON_PLACEHOLDER ? '' : e($t['scientific_name'] . ' referans fotoğrafı') ?>" width="800" height="600">
        <?php if ($img !== TAXON_PLACEHOLDER && !empty($t['image_credit'])): ?>
            <figcaption>Görsel kaynağı: <?= e($t['image_credit']) ?></figcaption>
        <?php endif; ?>
    </figure>
</header>

<?php $morph = taxon_morph_params($t); $glb = taxon_glb_info($t['scientific_name']); $showLookalikes = $lookalikes || $t['edibility'] === 'edible'; ?>
<nav class="chapters" aria-label="Bu sayfada">
    <ul>
        <?php foreach (array_filter([
            'uyari'     => $showLookalikes ? 'Tehlikeli benzerler' : null,
            'aciklama'  => $t['description'] ? 'Açıklama' : null,
            'morfoloji' => 'Morfoloji',
            'anatomi'   => $morph['hasData'] ? '3D anatomi' : null,
            'habitat'   => 'Habitat ve mevsim',
            'benzerler' => $lookalikes ? 'Karşılaştırma' : null,
        ]) as $anchor => $label): ?>
            <li><a href="#<?= e($anchor) ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>

<?php if ($showLookalikes): ?>
<section aria-labelledby="lookalike-h" class="lookalikes" id="uyari">
    <h2 id="lookalike-h">Tehlikeli benzer türler</h2>
    <?php if (!$lookalikes): ?>
        <div class="lookalike" role="alert">
            <h3>Kayıtlı benzer tür yok</h3>
            <p>Bu tür için kayıtlı benzer tür yok. Bu, karışabilecek zehirli tür olmadığı anlamına gelmez; kesin tanı için bir uzmana danışın.</p>
        </div>
    <?php endif; ?>
    <?php foreach ($lookalikes as $l): ?>
        <article class="lookalike" role="<?= $l['risk_level'] === 'deadly' ? 'alert' : 'note' ?>">
            <h3>
                <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$l['id'] ?>"><span class="taxon-scientific-name"><?= e($l['scientific_name']) ?></span></a>
                <?php if ($l['common_name_tr']): ?>(<?= e($l['common_name_tr']) ?>)<?php endif; ?>
            </h3>
            <p>
                <span class="badge badge--danger">Risk: <?= e(RISK_LEVELS[$l['risk_level']]) ?></span>
                <span class="badge badge--role"><?= e(EDIBILITY[$l['edibility']]) ?></span>
            </p>
            <p><strong>Ayırt edici özellikler:</strong> <?= e($l['distinguishing_features']) ?></p>
            <p><a href="<?= e(BASE_URL) ?>/compare.php?a=<?= (int)$t['id'] ?>&amp;b=<?= (int)$l['id'] ?>">Yan yana karşılaştır &rarr;</a></p>
        </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($t['description']): ?>
    <section class="monograph-section" id="aciklama"><h2>Açıklama</h2><p><?= glossary_link(nl2br(e($t['description'])), $seenTerms) ?></p></section>
<?php endif; ?>

<section class="monograph-section" id="morfoloji">
    <h2>Morfolojik özellikler</h2>
    <dl class="meta">
        <?php foreach ($features as $label => $val): if ($val === null) continue; ?>
            <dt><?= e($label) ?></dt><dd><?= glossary_link(e($val), $seenTerms) ?></dd>
        <?php endforeach; ?>
    </dl>
</section>

<?php if ($morph['hasData']): ?>
<section class="monograph-section morph3d" id="anatomi" aria-labelledby="morph3d-h">
    <h2 id="morph3d-h">İnteraktif Mantar Anatomisi</h2>
    <p id="morph3d-lede" class="field__help">Temsili 3D morfoloji görselleştirmesi: Kayıtlı morfolojik açıklamalara dayalı bir modeldir, tek başına teşhis aracı değildir. Boyutlar normalize edilmiştir; kayıtlarda bulunmayan ölçüler veya anatomik parçalar gösterilmez.</p>
    <?php if ($glb !== null): // shown by the viewer only once this model has really loaded ?>
    <p id="morph3d-credit" class="field__help" hidden>Hazır 3D model: <?= e($glb['author']) ?>, <a href="<?= e($glb['license_url']) ?>" rel="license noopener noreferrer" target="_blank"><?= e($glb['license']) ?></a> (<a href="<?= e($glb['source']) ?>" rel="noopener noreferrer" target="_blank">kaynak</a>). Türü kontrol eden: <?= e($glb['verified_by']) ?>. Model kayıtlı açıklamalardan üretilmemiştir ve tek başına teşhis aracı değildir.</p>
    <?php endif; ?>
    <p id="morph3d-fallback" class="alert alert--info" role="status" hidden>3D morfoloji görüntüleyici şu anda kullanılamıyor.</p>
    <div class="morph3d__layout">
        <div class="morph3d__main">
            <?php [$dangerMod, $dangerText] = taxon_danger_label($t['edibility'], $lookalikes); // outside the stage: it stays when 3D fails ?>
            <p class="danger-band danger-band--<?= e($dangerMod) ?>"><?= e($dangerText) ?></p>
            <div id="morph3d" class="morph3d__stage" role="img" aria-label="<?= e($t['scientific_name']) ?> için temsili 3D mantar modeli; fare veya dokunmatik ile döndürülebilir, anatomik parçalar seçilebilir"
                 data-base="<?= e(BASE_URL) ?>" data-morph="<?= e(taxon_morph_json($t)) ?>"></div>
            <noscript><p class="alert alert--info">3D morfoloji görüntüleyici için JavaScript gereklidir.</p></noscript>
            <div class="morph3d__controls">
                <button type="button" id="morph3d-reset" class="btn btn--ghost btn--sm">Görünümü Sıfırla</button>
                <button type="button" id="morph3d-wire" class="btn btn--ghost btn--sm" aria-pressed="false">Tel Kafes</button>
                <button type="button" id="morph3d-isolate" class="btn btn--ghost btn--sm" aria-pressed="false" disabled>Seçili Parçayı Ayır</button>
                <button type="button" id="morph3d-clear" class="btn btn--ghost btn--sm" disabled>Seçimi Temizle</button>
            </div>
        </div>
        <aside class="anatomy" aria-label="Anatomik inceleme paneli">
            <h3 class="anatomy__title">Anatomik parçalar</h3>
            <ul class="anatomy__list">
                <?php foreach ($morph['parts'] as $i => $part): ?>
                    <li><button type="button" class="anatomy__btn" data-part="<?= e($part['id']) ?>" aria-pressed="false"><?= sprintf('%02d', $i + 1) ?> — <?= e($part['label']) ?></button></li>
                <?php endforeach; ?>
            </ul>
            <div id="morph3d-info" class="anatomy__info" aria-live="polite"></div>
        </aside>
    </div>
</section>
<?php
$footExtra = morph3d_scripts();
?>
<?php endif; ?>

<section class="monograph-section" id="habitat">
    <h2>Habitat ve mevsim</h2>
    <?php if (!$habitats): ?>
        <p>Habitat bilgisi girilmemiş.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Ekosistem</th><th>Substrat / konak</th><th>Mevsim</th></tr></thead>
        <tbody>
        <?php foreach ($habitats as $h): ?>
            <tr>
                <td><?= e($h['ecosystem']) ?></td>
                <td><?= e($h['substrate']) ?></td>
                <td><?= e(seasons_label($h['seasons'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php if ($lookalikes): ?>
<?php
$cell  = static fn(?string $v): string => ($v === null || trim($v) === '') ? '—' : e($v);
$rows  = ['Şapka' => 'cap_features', 'Lamel / Por' => 'gill_pore_features', 'Sap / Volva' => 'stipe_volva_features', 'Spor İzi' => 'spore_print_color'];
?>
<section class="monograph-section" id="benzerler" aria-labelledby="compare-h">
    <h2 id="compare-h">Benzer türlerle karşılaştırma</h2>
    <p class="field__help">Karıştırılan türleri yan yana kıyaslayın. Tek bir özellik kesin tanı için yeterli değildir.</p>
    <div class="table-wrap" role="region" aria-labelledby="compare-h" tabindex="0">
    <table class="table compare">
        <caption class="sr-only"><?= e($t['scientific_name']) ?> ile benzer türlerin morfolojik karşılaştırması</caption>
        <thead>
            <tr>
                <th scope="col">Özellik</th>
                <th scope="col"><span class="taxon-scientific-name"><?= e($t['scientific_name']) ?></span><br><span class="compare__tag">İncelenen tür</span></th>
                <?php foreach ($lookalikes as $l): $deadly = $l['risk_level'] === 'deadly'; ?>
                    <th scope="col" class="compare__col<?= $deadly ? ' compare__col--deadly' : '' ?>">
                        <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$l['id'] ?>"><span class="taxon-scientific-name"><?= e($l['scientific_name']) ?></span></a><br>
                        <span class="compare__tag"><?= $deadly ? 'ÖLÜMCÜL BENZER' : 'Benzer tür' ?></span>
                    </th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $label => $col): ?>
                <tr>
                    <th scope="row"><?= e($label) ?></th>
                    <td><?= $cell($t[$col]) ?></td>
                    <?php foreach ($lookalikes as $l): ?><td class="<?= $l['risk_level'] === 'deadly' ? 'compare__col--deadly' : '' ?>"><?= $cell($l[$col]) ?></td><?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <tr>
                <th scope="row">Ayırt Edici Özellikler</th>
                <td>—</td>
                <?php foreach ($lookalikes as $l): ?><td class="<?= $l['risk_level'] === 'deadly' ? 'compare__col--deadly' : '' ?>"><?= $cell($l['distinguishing_features']) ?></td><?php endforeach; ?>
            </tr>
            <tr>
                <th scope="row">Risk Seviyesi</th>
                <td>—</td>
                <?php foreach ($lookalikes as $l): ?>
                    <td class="<?= $l['risk_level'] === 'deadly' ? 'compare__col--deadly' : '' ?>">
                        <span class="badge <?= in_array($l['risk_level'], ['deadly', 'high'], true) ? 'badge--danger' : 'badge--unverified' ?>">Risk: <?= e(RISK_LEVELS[$l['risk_level']]) ?></span>
                    </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>
    </div>
</section>
<?php endif; ?>

<?php if (taxon_can_show_recipe($t)): ?>
<section class="monograph-section recipe" aria-labelledby="recipe-h">
    <h2 id="recipe-h">Mutfak ve Hazırlama</h2>
    <div class="recipe__warn" role="note">
        <strong>UZMAN TEŞHİSİ GEREKLİDİR</strong>
        <p>Yabani mantarları yalnızca görseline veya bu sayfadaki bilgilere dayanarak tüketmeyin. Tüketmeden önce türü bir uzman mikologa doğrulatın; yenilebilir türlerin ölümcül zehirli benzerleri vardır. Bu tarif, türün doğru tanımlandığını varsayar.</p>
    </div>
    <h3><?= e($t['recipe_title']) ?></h3>
    <p class="recipe__body"><?= nl2br(e($t['recipe_notes'])) ?></p>
</section>
<?php endif; ?>
<?= glossary_cards($seenTerms) ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
