<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/key.php';

[$taxa, $habitats] = key_load(db());
$answers    = key_answers($_GET, $habitats);
$candidates = key_candidates($taxa, $answers);
$warnings   = key_warnings(db(), array_map('intval', array_column($candidates, 'id')));
$options    = static fn(string $id): array => $id === 'ortam' ? $habitats : KEY_QUESTIONS[$id][2];
$link       = static fn(array $a): string => BASE_URL . '/teshis.php' . ($a ? '?' . http_build_query($a) : '');
$next       = array_key_first(array_diff_key(KEY_QUESTIONS, $answers));

$pageTitle = 'Teşhis anahtarı';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><span class="kicker">Adım adım</span><h1>Teşhis anahtarı</h1><p class="lead">Elindeki mantara bakarak soruları yanıtla; kayıtlara uymayan türler listeden düşer.</p></div>
<div class="alert alert--error key-banner" role="note"><strong>Bu bir teşhis değildir.</strong> Arşivde yalnızca <?= count($taxa) ?> tür var; elindeki mantar bunların hiçbiri olmayabilir. Yemeden önce mutlaka uzman mikologa danış.</div>
<p class="sr-only" id="key-status" role="status" aria-live="polite"></p>

<div id="key" data-status="<?= count($candidates) ?> aday tür kaldı.">
    <?php if ($answers): ?>
    <ul class="key-answers" aria-label="Yanıtların">
        <?php foreach ($answers as $id => $v): ?>
            <li><span><?= e(KEY_QUESTIONS[$id][0]) ?></span> <strong><?= e($v === KEY_SKIP ? 'Bilmiyorum' : $options($id)[$v]) ?></strong>
                <a data-key href="<?= e($link(array_diff_key($answers, [$id => 1]))) ?>">değiştir<span class="sr-only">: <?= e(KEY_QUESTIONS[$id][0]) ?></span></a></li>
        <?php endforeach; ?>
        <li><a data-key href="<?= e($link([])) ?>">Baştan başla</a></li>
    </ul>
    <?php endif; ?>

    <p class="key-count"><strong><?= count($candidates) ?></strong> aday tür · <a href="#cand-h">listeye git</a></p>

    <?php if ($next !== null): [$question, $how] = KEY_QUESTIONS[$next]; ?>
    <section class="key-question" aria-labelledby="key-q">
        <span class="kicker">Soru <?= count($answers) + 1 ?> / <?= count(KEY_QUESTIONS) ?></span>
        <h2 id="key-q" tabindex="-1"><?= e($question) ?></h2>
        <p><?= e($how) ?></p>
        <ul class="key-options">
            <?php foreach ($options($next) + [KEY_SKIP => 'Bilmiyorum'] as $value => $label): ?>
                <li><a data-key href="<?= e($link($answers + [$next => (string)$value])) ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <?php if ($warnings): ?>
    <section class="lookalikes" aria-labelledby="warn-h">
        <h2 id="warn-h">Önce bunları ele: tehlikeli benzerler</h2>
        <?php foreach ($warnings as $w): ?>
        <article class="lookalike">
            <h3><a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$w['id'] ?>"><span class="taxon-scientific-name"><?= e($w['scientific_name']) ?></span></a> · Risk: <?= e(RISK_LEVELS[$w['risk_level']]) ?></h3>
            <p><span class="taxon-scientific-name"><?= e($w['of_name']) ?></span> ile karışır. <?= e($w['distinguishing_features']) ?></p>
            <p><a href="<?= e(BASE_URL) ?>/compare.php?a=<?= (int)$w['of_id'] ?>&amp;b=<?= (int)$w['id'] ?>">Yan yana karşılaştır &rarr;</a></p>
        </article>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section aria-labelledby="cand-h">
        <h2 id="cand-h" tabindex="-1"><?= count($candidates) ?> aday tür</h2>
        <?php if (!$candidates): ?>
            <p>Yanıtlarına uyan kayıt yok. Bu, mantarın güvenli olduğunu göstermez: arşivde olmayabilir ya da bir özellik farklı görünmüş olabilir.</p>
        <?php else: ?>
        <ul class="index">
            <?php foreach ($candidates as $t): $img = taxon_image_path($t['image_path']); ?>
            <li class="entry">
                <img src="<?= e(BASE_URL . '/' . $img) ?>" alt="<?= $img === TAXON_PLACEHOLDER ? '' : e($t['scientific_name'] . ' referans fotoğrafı') ?>" width="400" height="300" loading="lazy">
                <div>
                    <h3><a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$t['id'] ?>"><span class="taxon-scientific-name"><?= e($t['scientific_name']) ?></span></a></h3>
                    <p class="entry__sub"><?= e($t['common_name_tr'] ?? '—') ?></p>
                    <?php if ($t['unrecorded']): ?><p class="entry__trait">Kayıtta yok, bu yüzden elenmedi: <?= e(implode(' ', array_map(static fn(string $id): string => KEY_QUESTIONS[$id][0], $t['unrecorded']))) ?></p><?php endif; ?>
                    <?php if ($t['kept']): ?><p class="entry__trait">Kayıt uymuyor ama tehlikeli olduğu için listede tutuldu: <?= e(implode(' ', array_map(static fn(string $id): string => KEY_QUESTIONS[$id][0], $t['kept']))) ?></p><?php endif; ?>
                </div>
                <div class="entry__status">
                    <?php if (in_array($t['edibility'], ['poisonous', 'deadly'], true)): /* danger is said; nothing here ever says "safe" */ ?><?= edibility_mark($t['edibility']) ?><?php endif; ?>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
</div>
<?php
$footExtra = '<script src="' . e(BASE_URL) . '/assets/js/key.js?v=' . (int)@filemtime(__DIR__ . '/assets/js/key.js') . '" defer></script>';
require __DIR__ . '/includes/footer.php';
?>
