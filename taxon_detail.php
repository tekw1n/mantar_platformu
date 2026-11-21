<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';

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

$st = db()->prepare(
    'SELECT x.id, x.scientific_name, x.common_name_tr, x.edibility, l.distinguishing_features, l.risk_level
     FROM lookalikes l JOIN taxa x ON x.id = l.lookalike_taxon_id
     WHERE l.taxon_id = ?
     ORDER BY FIELD(l.risk_level, \'deadly\', \'high\', \'moderate\', \'low\'), x.scientific_name'
);
$st->execute([$t['id']]);
$lookalikes = $st->fetchAll();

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

$pageTitle = $t['scientific_name'];
require __DIR__ . '/includes/header.php';
?>
<p><a href="<?= e(BASE_URL) ?>/taxa.php">&larr; Tür kataloğu</a></p>
<h1><em><?= e($t['scientific_name']) ?></em></h1>
<p class="lead">
    <?= e($t['common_name_tr'] ?? '—') ?> · <?= e($t['family'] ?? '—') ?>
    <span class="badge <?= e(EDIBILITY_BADGE[$t['edibility']]) ?>"><?= e(EDIBILITY[$t['edibility']]) ?></span>
</p>

<?php if ($lookalikes || $t['edibility'] === 'edible'): ?>
<section aria-labelledby="lookalike-h" class="lookalikes">
    <h2 id="lookalike-h">⚠ Tehlikeli benzer türler</h2>
    <?php if (!$lookalikes): ?>
        <div class="lookalike" role="alert">
            <p>Bu tür için kayıtlı benzer tür yok. Bu, karışabilecek zehirli tür olmadığı anlamına gelmez; kesin tanı için bir uzmana danışın.</p>
        </div>
    <?php endif; ?>
    <?php foreach ($lookalikes as $l): ?>
        <article class="lookalike" role="<?= $l['risk_level'] === 'deadly' ? 'alert' : 'note' ?>">
            <h3>
                <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$l['id'] ?>"><em><?= e($l['scientific_name']) ?></em></a>
                <?php if ($l['common_name_tr']): ?>(<?= e($l['common_name_tr']) ?>)<?php endif; ?>
            </h3>
            <p>
                <span class="badge badge--danger">Risk: <?= e(RISK_LEVELS[$l['risk_level']]) ?></span>
                <span class="badge badge--role"><?= e(EDIBILITY[$l['edibility']]) ?></span>
            </p>
            <p><strong>Ayırt edici özellikler:</strong> <?= e($l['distinguishing_features']) ?></p>
        </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($t['description']): ?>
    <section class="card section"><h2>Açıklama</h2><p><?= nl2br(e($t['description'])) ?></p></section>
<?php endif; ?>

<section class="card section">
    <h2>Morfolojik özellikler</h2>
    <dl class="meta">
        <?php foreach ($features as $label => $val): if ($val === null) continue; ?>
            <dt><?= e($label) ?></dt><dd><?= e($val) ?></dd>
        <?php endforeach; ?>
    </dl>
</section>

<section class="card section">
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
<?php require __DIR__ . '/includes/footer.php'; ?>
