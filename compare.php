<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/compare.php';
require_once __DIR__ . '/includes/glossary.php';

[$idA, $idB] = compare_ids($_GET);
$a = $idA !== null ? compare_taxon(db(), $idA) : null;
$b = $idB !== null ? compare_taxon(db(), $idB) : null;
$problem = null;
if (isset($_GET['a']) || isset($_GET['b'])) {
    if ($a === null || $b === null) {
        $problem = 'Karşılaştırmak için listeden iki tür seç.';
    } elseif ($idA === $idB) {
        $problem = 'Aynı türü iki kez seçtin; iki farklı tür seç.';
    }
}
$pair = ($problem === null && $a !== null && $b !== null) ? [$a, $b] : null;

$options = db()->query('SELECT id, scientific_name, common_name_tr FROM taxa ORDER BY scientific_name')->fetchAll();
$known = db()->query(
    "SELECT a.id AS a, a.scientific_name AS a_name, b.id AS b, b.scientific_name AS b_name
     FROM lookalikes l JOIN taxa a ON a.id = l.taxon_id JOIN taxa b ON b.id = l.lookalike_taxon_id
     WHERE l.risk_level = 'deadly' ORDER BY a.scientific_name, b.scientific_name"
)->fetchAll();

$pageTitle = 'Tür karşılaştırma';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><span class="kicker">Yan yana</span><h1>Tür karşılaştırma</h1><p class="lead">İki türün kayıtlı özelliklerini karşılaştır. Benzer görünen mantarları ayıran ayrıntılara bak.</p></div>

<form class="filters" method="get">
    <?php foreach (['a' => ['Birinci tür', $idA], 'b' => ['İkinci tür', $idB]] as $name => [$label, $chosen]): ?>
    <div class="field">
        <label for="<?= $name ?>"><?= e($label) ?></label>
        <select id="<?= $name ?>" name="<?= $name ?>" required>
            <option value="">— seç —</option>
            <?php foreach ($options as $o): ?>
                <option value="<?= (int)$o['id'] ?>"<?= (int)$o['id'] === $chosen ? ' selected' : '' ?>><?= e($o['scientific_name'] . ($o['common_name_tr'] ? ' (' . $o['common_name_tr'] . ')' : '')) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endforeach; ?>
    <div class="field filters__actions"><button class="btn btn--primary" type="submit">Karşılaştır</button></div>
</form>

<?php if ($problem !== null): ?><div class="alert alert--warning" role="alert"><?= e($problem) ?></div><?php endif; ?>

<?php if ($pair === null): ?>
    <?php if ($known): ?>
    <section class="monograph-section" aria-labelledby="known-h">
        <h2 id="known-h">Ölümcül karışıklık kayıtları</h2>
        <ul class="log">
            <?php foreach ($known as $k): ?>
                <li><a href="<?= e(BASE_URL) ?>/compare.php?a=<?= (int)$k['a'] ?>&amp;b=<?= (int)$k['b'] ?>"><span class="taxon-scientific-name"><?= e($k['a_name']) ?></span> ile <span class="taxon-scientific-name"><?= e($k['b_name']) ?></span></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
<?php else:
    $link = compare_link($a, $b);
    $seenTerms = [];
?>
    <?php if ($link !== null): ?>
    <section class="lookalikes" aria-labelledby="link-h">
        <div class="lookalike" role="<?= $link['risk_level'] === 'deadly' ? 'alert' : 'note' ?>">
            <h2 id="link-h">Bu iki tür karıştırılıyor · Risk: <?= e(RISK_LEVELS[$link['risk_level']]) ?></h2>
            <p><strong>Ayırt edici özellikler:</strong> <?= e($link['distinguishing_features']) ?></p>
        </div>
    </section>
    <?php else: ?>
    <div class="alert alert--info" role="status">Bu iki tür için kayıtlı bir karışıklık notu yok. Bu, karıştırılamayacakları anlamına gelmez.</div>
    <?php endif; ?>

    <div class="versus">
        <?php foreach ($pair as $t):
            $img = taxon_image_path($t['image_path'] ?? null);
            $deadly = array_filter($t['lookalikes'], static fn(array $l): bool => $l['risk_level'] === 'deadly');
        ?>
        <figure>
            <img src="<?= e(BASE_URL . '/' . $img) ?>" alt="<?= $img === TAXON_PLACEHOLDER ? '' : e($t['scientific_name'] . ' referans fotoğrafı') ?>" width="800" height="600">
            <figcaption>
                <h2><a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$t['id'] ?>"><span class="taxon-scientific-name"><?= e($t['scientific_name']) ?></span></a></h2>
                <p><?= e($t['common_name_tr'] ?? '—') ?> · <?= edibility_mark($t['edibility']) ?></p>
                <?php if ($deadly): ?>
                <p class="versus__warn">Ölümcül benzeri:
                    <?php foreach ($deadly as $l): ?><a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$l['id'] ?>"><span class="taxon-scientific-name"><?= e($l['scientific_name']) ?></span></a> <?php endforeach; ?></p>
                <?php endif; ?>
                <?php if ($img !== TAXON_PLACEHOLDER && !empty($t['image_credit'])): ?><span class="credit">Görsel: <?= e($t['image_credit']) ?></span><?php endif; ?>
            </figcaption>
        </figure>
        <?php endforeach; ?>
    </div>

    <table class="table versus-table">
        <caption class="sr-only"><?= e($a['scientific_name']) ?> ile <?= e($b['scientific_name']) ?> karşılaştırması</caption>
        <thead><tr><th scope="col">Özellik</th><th scope="col"><span class="taxon-scientific-name"><?= e($a['scientific_name']) ?></span></th><th scope="col"><span class="taxon-scientific-name"><?= e($b['scientific_name']) ?></span></th></tr></thead>
        <tbody>
            <tr><th scope="colgroup" colspan="3" class="versus-table__group">Kısa bakış (kayıtlı metinden çıkarıldı)</th></tr>
            <?php foreach (compare_rows($a, $b) as $label => [$va, $vb, $differs]): ?>
            <tr<?= $differs ? ' class="is-diff"' : '' ?>>
                <th scope="row"><?= e($label) ?><?= $differs ? '<span class="versus-table__tag">farklı</span>' : '' ?></th>
                <td><?= e($va ?? 'kayıtta yok') ?></td>
                <td><?= e($vb ?? 'kayıtta yok') ?></td>
            </tr>
            <?php endforeach; ?>
            <tr><th scope="colgroup" colspan="3" class="versus-table__group">Kayıtlı açıklamalar</th></tr>
            <?php foreach (['Şapka' => 'cap_features', 'Lamel / gözenek' => 'gill_pore_features', 'Sap / volva' => 'stipe_volva_features'] as $label => $col): ?>
            <tr>
                <th scope="row"><?= e($label) ?></th>
                <?php foreach ($pair as $t): $v = trim((string)($t[$col] ?? '')); ?>
                    <td><?= $v === '' ? 'kayıtta yok' : glossary_link(e($v), $seenTerms) ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p class="field__help">Aynı görünen satırlar iki mantarın aynı olduğunu göstermez. Fotoğraf ya da bu tabloyla yenilebilirlik kararı vermeyin; uzman mikologa danışın.</p>
    <?= glossary_cards($seenTerms) ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
