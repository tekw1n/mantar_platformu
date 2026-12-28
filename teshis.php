<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/key.php';
require_once __DIR__ . '/includes/key_art.php';

[$taxa, $habitats] = key_load(db());
$answers    = key_answers($_GET, $habitats);
$candidates = key_candidates($taxa, $answers);
$warnings   = $answers ? key_warning_groups(key_warnings(db(), array_map('intval', array_column($candidates, 'id')))) : [];
$options    = static fn(string $id): array => $id === 'ortam' ? $habitats : KEY_QUESTIONS[$id][2];
$link       = static fn(array $a): string => BASE_URL . '/teshis.php' . ($a ? '?' . http_build_query($a) : '');
$next       = array_key_first(array_diff_key(KEY_QUESTIONS, $answers));

/** An answer in words: the option's text and its hint. A habitat label is "place — what it grows on". */
$words = static function (string $id, string $v) use ($options): array {
    if ($v === KEY_SKIP) {
        return ['Bilmiyorum', 'Bu soru hiçbir türü elemez.'];
    }
    return $id === 'ortam' ? explode(' — ', $options($id)[$v], 2) + [1 => ''] : [$options($id)[$v], KEY_HINTS[$id][$v]];
};
$stepNames = static fn(array $ids): string => implode(', ', array_map(static fn(string $id): string => KEY_STEPS[$id], $ids));
// Danger first, the deadly before the poisonous; the rest keeps its alphabetical order.
$danger = array_filter($candidates, static fn(array $t): bool => $t['danger']);
usort($danger, static fn(array $a, array $b): int => $a['edibility'] <=> $b['edibility']); // 'deadly' < 'poisonous'
$groups = array_filter(['Zehirli ve ölümcül adaylar' => $danger, 'Diğer adaylar' => array_filter($candidates, static fn(array $t): bool => !$t['danger'])]);

$pageTitle = 'Teşhis anahtarı';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><span class="kicker">Adım adım</span><h1>Teşhis anahtarı</h1><p class="lead">Elindeki mantara bakarak soruları yanıtla; kayıtlara uymayan türler listeden düşer.</p></div>
<div class="alert alert--error key-banner" role="note"><strong>Bu bir teşhis değildir.</strong> Arşivde yalnızca <?= count($taxa) ?> tür var; elindeki mantar bunların hiçbiri olmayabilir. Yemeden önce mutlaka uzman mikologa danış.</div>
<p class="sr-only" id="key-status" role="status" aria-live="polite"></p>

<div id="key" data-status="<?= count($candidates) ?> aday tür kaldı.">
    <ol class="key-steps" aria-label="Adımlar">
        <?php foreach (KEY_STEPS as $id => $name): $v = $answers[$id] ?? null; ?>
            <li<?= $id === $next ? ' aria-current="step"' : '' ?>>
            <?php if ($v !== null): ?>
                <a data-key href="<?= e($link(array_diff_key($answers, [$id => 1]))) ?>"><span><?= e($name) ?></span> <strong><?= e($words($id, $v)[0]) ?></strong> <small>değiştir</small></a>
            <?php else: ?>
                <span><?= e($name) ?></span>
            <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php if ($answers): ?>
    <p class="key-count"><span><strong><?= count($candidates) ?></strong> aday tür · <a href="#cand-h">sonuçlara git</a></span> <a data-key href="<?= e($link([])) ?>">Baştan başla</a></p>
    <?php endif; ?>

    <?php if ($next !== null): [$question, $how] = KEY_QUESTIONS[$next]; ?>
    <section class="key-question" aria-labelledby="key-q">
        <span class="kicker">Adım <?= array_search($next, array_keys(KEY_QUESTIONS), true) + 1 ?> / <?= count(KEY_QUESTIONS) ?></span>
        <h2 id="key-q" tabindex="-1"><?= e($question) ?></h2>
        <p><?= e($how) ?></p>
        <?= key_art_defs() ?>
        <ul class="key-options key-options--cards">
            <?php foreach (array_keys($options($next) + [KEY_SKIP => '']) as $value): [$label, $hint] = $words($next, (string)$value); ?>
                <li><a data-key href="<?= e($link($answers + [$next => (string)$value])) ?>"><?= key_art($next, (string)$value) ?><span><strong><?= e($label) ?></strong> <small><?= e($hint) ?></small></span></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <?php if ($answers): /* the heading comes before the warnings: after the last answer the focus lands here */ ?>
    <section class="key-result" aria-labelledby="cand-h">
        <h2 id="cand-h" tabindex="-1"><?= count($candidates) ?> aday tür kaldı</h2>
        <?php if (!$candidates): ?>
            <p>Yanıtlarına uyan kayıt yok. Bu, mantarın güvenli olduğunu göstermez: arşivde olmayabilir ya da bir özellik farklı görünmüş olabilir.</p>
        <?php elseif (count($candidates) === 1): ?>
            <p class="alert alert--warning"><strong>Arşivde tek aday kaldı, bu teşhis değildir.</strong> <?= $next !== null
                ? 'Devam et: uymayan bir yanıt, mantarın arşivde olmadığını gösterebilir.'
                : 'Arşivde olmayan bir tür de aynı yanıtları verebilir.' ?></p>
        <?php endif; ?>

        <?php if ($warnings): ?>
        <div class="doubles">
            <h3>Önce bunları ele: tehlikeli benzerler</h3>
            <?php foreach ($warnings as $w): ?>
            <details class="double">
                <summary>
                    <img src="<?= e(BASE_URL . '/' . taxon_image_path($w['image_path'])) ?>" alt="" width="400" height="300" loading="lazy">
                    <span class="double__text">
                        <span><strong class="taxon-scientific-name"><?= e($w['scientific_name']) ?></strong><?= $w['common_name_tr'] !== null ? ' · ' . e($w['common_name_tr']) : '' ?> <span class="badge badge--danger">Risk: <?= e(RISK_LEVELS[$w['risk_level']]) ?></span></span>
                        <span>Şunlarla karışır: <?= e(implode(', ', array_map(static fn(array $p): string => $p['of_common'] ?? $p['of_name'], $w['pairs']))) ?></span>
                        <span class="double__more">Nasıl ayırt edilir?</span>
                    </span>
                </summary>
                <?php foreach ($w['pairs'] as $p): ?>
                    <p><strong><?= e($p['of_common'] ?? $p['of_name']) ?> ile farkı:</strong> <?= e($p['distinguishing_features']) ?>
                        <a href="<?= e(BASE_URL) ?>/compare.php?a=<?= (int)$p['of_id'] ?>&amp;b=<?= (int)$p['id'] ?>">Yan yana karşılaştır<span class="sr-only">: <?= e($p['of_name'] . ' ve ' . $p['scientific_name']) ?></span> &rarr;</a></p>
                <?php endforeach; ?>
                <p><a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$w['id'] ?>"><?= e($w['scientific_name']) ?> sayfasını aç &rarr;</a></p>
            </details>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php foreach ($groups as $heading => $members): ?>
        <h3><?= e($heading) ?> (<?= count($members) ?>)</h3>
        <?php if (!$members[array_key_first($members)]['danger']): ?><p class="key-note">Zehirli etiketi olmaması güvenli demek değildir.</p><?php endif; ?>
        <ul class="key-cards">
            <?php foreach ($members as $t): $img = taxon_image_path($t['image_path']); ?>
            <li<?= $t['danger'] ? ' class="is-danger"' : '' ?>>
                <img src="<?= e(BASE_URL . '/' . $img) ?>" alt="<?= $img === TAXON_PLACEHOLDER ? '' : e($t['scientific_name'] . ' referans fotoğrafı') ?>" width="400" height="300" loading="lazy">
                <h4><a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$t['id'] ?>"><span class="taxon-scientific-name"><?= e($t['scientific_name']) ?></span></a></h4>
                <?php if ($t['common_name_tr'] !== null): ?><p><?= e($t['common_name_tr']) ?></p><?php endif; ?>
                <?php if ($t['danger']): /* danger is said; nothing here ever says "safe" */ ?><?= edibility_mark($t['edibility']) ?><?php endif; ?>
                <?php if ($t['unrecorded']): ?><p>Kayıtta yok, bu yüzden elenmedi: <?= e($stepNames($t['unrecorded'])) ?></p><?php endif; ?>
                <?php if ($t['kept']): ?><p>Kayıt uymuyor ama tehlikeli olduğu için listede tutuldu: <?= e($stepNames($t['kept'])) ?></p><?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>
</div>
<?php
$footExtra = '<script src="' . e(BASE_URL) . '/assets/js/key.js?v=' . (int)@filemtime(__DIR__ . '/assets/js/key.js') . '" defer></script>';
require __DIR__ . '/includes/footer.php';
?>
