<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/guides.php';
require_once __DIR__ . '/includes/glossary.php';

$slug = trim((string)($_GET['slug'] ?? ''));

if ($slug !== '') {
    $st = db()->prepare('SELECT g.*, u.username FROM guides g LEFT JOIN users u ON u.id = g.author_id WHERE g.slug = ?');
    $st->execute([$slug]);
    $g = $st->fetch();
    if (!$g) {
        http_response_code(404);
        $pageTitle = 'Rehber bulunamadı';
        require __DIR__ . '/includes/header.php';
        echo '<h1>Rehber bulunamadı</h1><p><a href="' . e(BASE_URL) . '/guides.php">&larr; Bilgi arşivine dön</a></p>';
        require __DIR__ . '/includes/footer.php';
        exit;
    }
    $pageTitle = $g['title'];
    require __DIR__ . '/includes/header.php';
    ?>
<p><a href="<?= e(BASE_URL) ?>/guides.php">&larr; Bilgi arşivine dön</a></p>
<article class="guide">
    <p><span class="kicker">Saha el kitabı</span><span class="badge badge--role"><?= e(GUIDE_CATEGORIES[$g['category']]) ?></span></p>
    <h1><?= e($g['title']) ?></h1>
    <p class="guide__meta"><?= e($g['username'] ?? 'Bilinmiyor') ?> · <?= e(substr((string)$g['updated_at'], 0, 10)) ?></p>
    <?php if ($g['category'] === 'foraging_safety'): ?>
        <div class="alert alert--warning" role="note">Bu içerik genel bilgidir; yenilebilirlik kararı için mutlaka uzman mikolog onayı alın.</div>
    <?php endif; ?>
    <?php if ($g['category'] === 'cultivation'): ?>
        <div class="alert alert--info" role="note"><a href="<?= e(BASE_URL) ?>/yetistirme.php">Mantar yetiştirme bölümünde</a> adımları, koşulları ve kaynakları tür tür bulabilirsin.</div>
    <?php endif; ?>
    <?php $seenTerms = []; ?>
    <div class="guide__body"><?= glossary_link(guide_body_html($g['content']), $seenTerms) ?></div>
</article>
<?= glossary_cards($seenTerms) ?>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$q   = trim((string)($_GET['q'] ?? ''));
$cat = (string)($_GET['category'] ?? '');

$where  = [];
$params = [];
if ($q !== '') {
    // Escape LIKE wildcards so user input matches literally.
    $like     = '%' . addcslashes($q, '\\%_') . '%';
    $where[]  = '(title LIKE ? OR summary LIKE ? OR content LIKE ?)';
    array_push($params, $like, $like, $like);
}
if (array_key_exists($cat, GUIDE_CATEGORIES)) {
    $where[]  = 'category = ?';
    $params[] = $cat;
}
$st = db()->prepare('SELECT slug, title, category, summary, updated_at FROM guides'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY updated_at DESC');
$st->execute($params);
$guides = $st->fetchAll();

$pageTitle = 'Bilgi Arşivi';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><span class="kicker">Merak edenlere</span><h1>Bilgi Arşivi</h1><p class="lead">Mantarların dünyasına dair kısa rehberler: güvenlik, yetiştiricilik ve daha fazlası.</p></div>
<form class="filters" method="get" role="search">
    <div class="field">
        <label for="q">Anahtar kelime</label>
        <input id="q" name="q" type="search" value="<?= e($q) ?>">
    </div>
    <div class="field">
        <label for="category">Kategori</label>
        <select id="category" name="category">
            <option value="">Tümü</option>
            <?php foreach (GUIDE_CATEGORIES as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= $k === $cat ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field filters__actions">
        <button class="btn btn--primary" type="submit">Filtrele</button>
        <a class="btn btn--ghost" href="<?= e(BASE_URL) ?>/guides.php">Temizle</a>
    </div>
</form>
<?php if ($cat === 'cultivation'): ?>
    <div class="alert alert--info" role="note"><a href="<?= e(BASE_URL) ?>/yetistirme.php">Mantar yetiştirme bölümünde</a> adımları, koşulları ve kaynakları tür tür bulabilirsin.</div>
<?php endif; ?>
<?php if (!$guides): ?>
    <div class="alert alert--info" role="status">Eşleşen rehber yok.</div>
<?php else: ?>
<ul class="doors">
    <?php foreach ($guides as $g): ?>
        <li><a href="<?= e(BASE_URL) ?>/guides.php?slug=<?= e(rawurlencode($g['slug'])) ?>">
            <strong><?= e($g['title']) ?></strong>
            <span><span class="kicker"><?= e(GUIDE_CATEGORIES[$g['category']]) ?></span><?= e($g['summary'] ?? '') ?></span>
        </a></li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
