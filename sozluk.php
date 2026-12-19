<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/glossary.php';

$letters = [];
foreach (GLOSSARY as $id => $term) {
    $letters[mb_substr($term[0], 0, 1)][$id] = $term;
}

$pageTitle = 'Terimler sözlüğü';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><span class="kicker">Başvuru</span><h1>Terimler sözlüğü</h1><p class="lead">Tür sayfalarında ve rehberlerde geçen terimler. Metinde altı noktalı bir sözcüğe dokunursan tanımı orada açılır.</p></div>
<p class="alert alert--info" role="note">Tanımlar genel mikoloji bilgisine dayanır ve henüz uzman incelemesinden geçmemiştir. Teşhis için kullanılmaz.</p>
<ul class="guide-nav" aria-label="Harfler">
    <?php foreach (array_keys($letters) as $letter): ?>
        <li><a href="#harf-<?= e($letter) ?>"><?= e($letter) ?></a></li>
    <?php endforeach; ?>
</ul>
<?php foreach ($letters as $letter => $terms): ?>
<section class="group" id="harf-<?= e($letter) ?>" aria-label="<?= e($letter) ?> harfi">
    <h2><?= e($letter) ?></h2>
    <dl class="index gloss-list">
        <?php foreach ($terms as $id => [$heading, , $definition, $part]): ?>
            <div class="gloss-entry" id="<?= e($id) ?>">
                <?= $part !== null ? plate_svg($part) : '<span></span>' ?>
                <dt><?= e($heading) ?></dt>
                <dd><?= e($definition) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
</section>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
