<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';

const RECIPE_COLS = 'id, scientific_name, common_name_tr, edibility, recipe_title, recipe_notes, recipe_image_path, recipe_image_credit, recipe_image_subject';

if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    $st = db()->prepare('SELECT ' . RECIPE_COLS . ' FROM taxa WHERE id = ?');
    $st->execute([$id === false ? 0 : $id]);
    $t = $st->fetch();
    if (!$t || !taxon_can_show_recipe($t)) {
        http_response_code(404);
        $pageTitle = 'Tarif bulunamadı';
        require __DIR__ . '/includes/header.php';
        echo '<h1>Tarif bulunamadı</h1><p><a href="' . e(BASE_URL) . '/tarifler.php">&larr; Tariflere dön</a></p>';
        require __DIR__ . '/includes/footer.php';
        exit;
    }
    $img = recipe_image_path($t['recipe_image_path']);
    $pageTitle = $t['recipe_title'];
    require __DIR__ . '/includes/header.php';
    ?>
<p><a class="back-link" href="<?= e(BASE_URL) ?>/tarifler.php">&larr; Tarifler</a></p>
<article class="dish<?= $img !== null ? ' dish--photo' : '' ?>">
    <header class="dish__head">
        <h1><?= e($t['recipe_title']) ?></h1>
        <p class="lead"><a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$t['id'] ?>"><span class="taxon-scientific-name"><?= e($t['scientific_name']) ?></span></a> <?= e($t['common_name_tr'] ?? '') ?></p>
    </header>
    <div class="dish__safety">
        <?= lookalikes_section($t, lookalikes_of(db(), (int)$t['id'])) ?>
        <div class="recipe__warn" role="note">
            <strong>UZMAN TEŞHİSİ GEREKLİDİR</strong>
            <p>Yabani mantarları yalnızca görseline veya bu sayfadaki bilgilere dayanarak tüketmeyin. Tüketmeden önce türü bir uzman mikologa doğrulatın; yenilebilir türlerin ölümcül zehirli benzerleri vardır. Bu tarif, türün doğru tanımlandığını varsayar.</p>
        </div>
    </div>
    <?php if ($img !== null): ?>
    <figure class="dish__photo">
        <img src="<?= e(BASE_URL . '/' . $img . '?v=' . (int)@filemtime(__DIR__ . '/' . $img)) ?>" alt="<?= e($t['recipe_image_subject'] ?? $t['recipe_title']) ?>" width="800" height="600">
        <figcaption><?= e(recipe_photo_caption($t)) ?></figcaption>
    </figure>
    <?php endif; ?>
    <section class="dish__recipe" aria-labelledby="recipe-h">
        <h2 id="recipe-h">Tarif</h2>
        <p class="recipe__body"><?= nl2br(e($t['recipe_notes'])) ?></p>
    </section>
</article>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$recipes = array_filter(db()->query('SELECT ' . RECIPE_COLS . " FROM taxa WHERE edibility = 'edible' ORDER BY recipe_title")->fetchAll(), 'taxon_can_show_recipe');

$pageTitle = 'Tarifler';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><span class="kicker">Mutfak</span><h1>Tarifler</h1><p class="lead">Arşivdeki yenilebilir türlerle yapılan yemekler. Tarif, türü bir uzman mikolog doğruladıktan sonra başlar.</p></div>
<?php if (!$recipes): ?>
    <div class="alert alert--info" role="status">Henüz tarif yok.</div>
<?php else: ?>
<ul class="dishes">
    <?php foreach ($recipes as $t): $img = recipe_image_path($t['recipe_image_path']); [$mod, $text] = taxon_danger_label($t['edibility'], lookalikes_of(db(), (int)$t['id'])); ?>
    <li><a class="dish-card" href="<?= e(BASE_URL) ?>/tarifler.php?id=<?= (int)$t['id'] ?>">
        <?php if ($img !== null): ?><img src="<?= e(BASE_URL . '/' . $img . '?v=' . (int)@filemtime(__DIR__ . '/' . $img)) ?>" alt="" width="640" height="480" loading="lazy"><?php endif; ?>
        <span class="danger-band danger-band--<?= e($mod) ?>"><?= e($text) ?></span>
        <span class="dish-card__text">
            <strong><?= e($t['recipe_title']) ?></strong>
            <span><span class="taxon-scientific-name"><?= e($t['scientific_name']) ?></span> <?= e($t['common_name_tr'] ?? '') ?></span>
            <?php if ($img !== null): ?><span class="credit"><?= e(recipe_photo_caption($t)) ?></span><?php endif; ?>
        </span>
    </a></li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
