<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';

[$where, $params, $active] = taxa_filters($_GET);
$st = db()->prepare(taxa_sql($where));
$st->execute($params);
$taxa = $st->fetchAll();

$families = db()->query('SELECT DISTINCT family FROM taxa WHERE family IS NOT NULL ORDER BY family')->fetchAll(PDO::FETCH_COLUMN);
$habitats = db()->query('SELECT id, ecosystem, substrate FROM habitats ORDER BY ecosystem, substrate')->fetchAll();

$pageTitle = 'Türler';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><span class="kicker">Saha rehberi</span><h1>Tür kataloğu</h1><p class="lead">Türler, sporların oluştuğu yüzeye göre gruplandı. Teşhise de buradan başlanır: önce mantarın altına bak. <a href="<?= e(BASE_URL) ?>/compare.php">İki türü karşılaştır</a>.</p></div>
<form class="filters filters--taxa" method="get" role="search">
    <div class="field">
        <label for="q">Ara</label>
        <input id="q" name="q" type="search" value="<?= e($active['q']) ?>" placeholder="Bilimsel veya Türkçe ad">
    </div>
    <div class="field">
        <label for="edibility">Yenilebilirlik</label>
        <select id="edibility" name="edibility">
            <option value="">Tümü</option>
            <?php foreach (EDIBILITY as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= $k === $active['edibility'] ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="family">Familya</label>
        <select id="family" name="family">
            <option value="">Tümü</option>
            <?php foreach ($families as $f): ?>
                <option value="<?= e($f) ?>"<?= $f === $active['family'] ? ' selected' : '' ?>><?= e($f) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="habitat_id">Habitat</label>
        <select id="habitat_id" name="habitat_id">
            <option value="">Tümü</option>
            <?php foreach ($habitats as $h): ?>
                <option value="<?= (int)$h['id'] ?>"<?= (int)$h['id'] === $active['habitat_id'] ? ' selected' : '' ?>><?= e($h['ecosystem'] . ' — ' . $h['substrate']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="season">Mevsim</label>
        <select id="season" name="season">
            <option value="">Tümü</option>
            <?php foreach (SEASONS as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= $k === $active['season'] ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field filters__actions">
        <button class="btn btn--primary" type="submit">Filtrele</button>
        <a class="btn btn--ghost" href="<?= e(BASE_URL) ?>/taxa.php">Temizle</a>
    </div>
</form>

<p class="field__help"><span class="mono"><?= count($taxa) ?></span> tür listeleniyor.</p>
<?php if (!$taxa): ?>
    <div class="alert alert--info" role="status">Aramayla eşleşen tür yok.</div>
<?php else: ?>
<?php $groups = taxa_grouped($taxa); ?>
<ul class="guide-nav" aria-label="Gruplar">
    <?php foreach ($groups as $key => $rows): ?>
        <li><a href="#<?= e($key) ?>"><?= e(TAXON_GROUPS[$key][0]) ?> (<?= count($rows) ?>)</a></li>
    <?php endforeach; ?>
</ul>
<?php foreach ($groups as $key => $rows): [$heading, $how] = TAXON_GROUPS[$key]; ?>
<section class="group reveal" id="<?= e($key) ?>" aria-labelledby="<?= e($key) ?>-h">
    <h2 id="<?= e($key) ?>-h"><?= e($heading) ?></h2>
    <p><?= e($how) ?></p>
    <ul class="index">
        <?php foreach ($rows as $t): $img = taxon_image_path($t['image_path']); ?>
        <li class="entry">
            <img src="<?= e(BASE_URL . '/' . $img) ?>" alt="<?= $img === TAXON_PLACEHOLDER ? '' : e($t['scientific_name'] . ' referans fotoğrafı') ?>" width="400" height="300" loading="lazy">
            <div>
                <h3><a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$t['id'] ?>"><span class="taxon-scientific-name"><?= e($t['scientific_name']) ?></span></a></h3>
                <p class="entry__sub"><?= e($t['common_name_tr'] ?? '—') ?> · <?= e($t['family'] ?? '—') ?></p>
                <?php if ($t['cap_features']): ?><p class="entry__trait"><?= e($t['cap_features']) ?></p><?php endif; ?>
            </div>
            <div class="entry__status">
                <?= edibility_mark($t['edibility']) ?>
                <?php if ($t['has_deadly']): ?><span class="badge badge--danger">Ölümcül benzeri var</span><?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
