<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';

$q    = trim((string)($_GET['q'] ?? ''));
$edib = (string)($_GET['edibility'] ?? '');
$fam  = trim((string)($_GET['family'] ?? ''));

$where  = [];
$params = [];
if ($q !== '') {
    // Escape LIKE wildcards so user input matches literally.
    $like     = '%' . addcslashes($q, '\\%_') . '%';
    $where[]  = '(t.scientific_name LIKE ? OR t.common_name_tr LIKE ?)';
    array_push($params, $like, $like);
}
if (array_key_exists($edib, EDIBILITY)) {
    $where[]  = 't.edibility = ?';
    $params[] = $edib;
}
if ($fam !== '') {
    $where[]  = 't.family = ?';
    $params[] = $fam;
}

$st = db()->prepare(
    'SELECT t.id, t.scientific_name, t.common_name_tr, t.family, t.edibility,
            EXISTS (SELECT 1 FROM lookalikes l WHERE l.taxon_id = t.id AND l.risk_level = \'deadly\') AS has_deadly
     FROM taxa t' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY t.scientific_name'
);
$st->execute($params);
$taxa = $st->fetchAll();

$families = db()->query('SELECT DISTINCT family FROM taxa WHERE family IS NOT NULL ORDER BY family')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Türler';
require __DIR__ . '/includes/header.php';
?>
<h1>Tür kataloğu</h1>
<form class="filters" method="get" role="search">
    <div class="field">
        <label for="q">Ara</label>
        <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Bilimsel veya Türkçe ad">
    </div>
    <div class="field">
        <label for="edibility">Yenilebilirlik</label>
        <select id="edibility" name="edibility">
            <option value="">Tümü</option>
            <?php foreach (EDIBILITY as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= $k === $edib ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="family">Familya</label>
        <select id="family" name="family">
            <option value="">Tümü</option>
            <?php foreach ($families as $f): ?>
                <option value="<?= e($f) ?>"<?= $f === $fam ? ' selected' : '' ?>><?= e($f) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field filters__actions">
        <button class="btn btn--primary" type="submit">Filtrele</button>
        <a class="btn btn--ghost" href="<?= e(BASE_URL) ?>/taxa.php">Temizle</a>
    </div>
</form>

<p class="field__help"><?= count($taxa) ?> tür listeleniyor.</p>
<?php if (!$taxa): ?>
    <div class="alert alert--info" role="status">Aramayla eşleşen tür yok.</div>
<?php else: ?>
<ul class="taxon-grid">
    <?php foreach ($taxa as $t): ?>
        <li class="card taxon-card">
            <h2 class="taxon-card__title">
                <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$t['id'] ?>"><em><?= e($t['scientific_name']) ?></em></a>
            </h2>
            <p class="taxon-card__sub"><?= e($t['common_name_tr'] ?? '—') ?> · <?= e($t['family'] ?? '—') ?></p>
            <p>
                <span class="badge <?= e(EDIBILITY_BADGE[$t['edibility']]) ?>"><?= e(EDIBILITY[$t['edibility']]) ?></span>
                <?php if ($t['has_deadly']): ?><span class="badge badge--danger">Ölümcül benzeri var</span><?php endif; ?>
            </p>
        </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
