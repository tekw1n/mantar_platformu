<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/season.php';

$now      = new DateTimeImmutable('now');
$current  = season_of($now);
$selected = season_selected($_GET['mevsim'] ?? null, $now);
$rows     = season_calendar(db());

$counts  = array_count_values(array_merge([], ...array_column($rows, 'seasons')));
$unknown = count(array_filter($rows, static fn(array $r): bool => $r['seasons'] === []));
$shown   = $selected === 'all' ? count($rows) : ($counts[$selected] ?? 0);
$url     = BASE_URL . '/mevsim.php';

$pageTitle = 'Mevsim takvimi';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><span class="kicker">Ne zaman?</span><h1>Mevsim takvimi</h1><p class="lead">Hangi tür hangi mevsimde kayıtlı? Halkadan ya da düğmelerden bir mevsim seç.</p></div>

<div class="season" data-current="<?= e($current) ?>">
    <div class="season__side">
        <?= season_ring($counts, $selected, $current, $url) ?>
        <ul class="season__chips" aria-label="Mevsim seç">
            <?php foreach (SEASONS + ['all' => 'Tümü'] as $key => $label): ?>
                <li><a href="<?= e("$url?mevsim=$key") ?>" data-season="<?= e($key) ?>"<?= $key === $selected ? ' aria-current="true"' : '' ?>><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <p class="field__help">İlkbahar mart–mayıs, yaz haziran–ağustos, sonbahar eylül–kasım, kış aralık–şubat sayıldı. Gerçek çıkış zamanı yükseltiye ve havaya göre kayar. Mevsim tek başına teşhis ölçütü değildir.</p>
    </div>

    <div>
        <p class="season__count" role="status"><strong><?= (int)$shown ?></strong> tür gösteriliyor.<?= $unknown ? ' ' . $unknown . ' türün mevsim kaydı yok; yalnız "Tümü" seçiliyken listelenir.' : '' ?></p>
        <div class="table-wrap">
        <table class="table season-table" data-season="<?= e($selected) ?>">
            <caption class="sr-only">Türlerin mevsimlere göre kaydı</caption>
            <thead>
                <tr>
                    <th scope="col">Tür</th>
                    <?php foreach (SEASONS as $key => $label): ?>
                        <th scope="col" class="s-<?= e($key) ?>"><?= e($label) ?><?= $key === $current ? '<span class="sr-only"> (şimdi)</span>' : '' ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                <tr data-seasons="<?= e(implode(' ', $r['seasons'])) ?>"<?= $selected !== 'all' && !in_array($selected, $r['seasons'], true) ? ' hidden' : '' ?>>
                    <th scope="row">
                        <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$r['id'] ?>"><span class="taxon-scientific-name"><?= e($r['scientific_name']) ?></span></a>
                        <?= edibility_mark($r['edibility']) ?>
                        <?php if ($r['has_deadly']): ?><span class="badge badge--danger">Ölümcül benzeri var</span><?php endif; ?>
                        <?php if (!$r['seasons']): ?><span class="season-table__none">Kayıtta mevsim yok</span><?php endif; ?>
                    </th>
                    <?php foreach (SEASONS as $key => $label): $has = in_array($key, $r['seasons'], true); ?>
                        <td class="s-<?= e($key) ?>"><span class="dot<?= $has ? ' dot--on' : '' ?>" aria-hidden="true"></span><span class="sr-only"><?= e($label) . ($has ? ': var' : ': yok') ?></span></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php
$footExtra = '<script src="' . e(BASE_URL) . '/assets/js/season.js?v=' . (int)@filemtime(__DIR__ . '/assets/js/season.js') . '" defer></script>';
require __DIR__ . '/includes/footer.php';
?>
