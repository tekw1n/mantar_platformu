<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/observations.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $id = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT);
    $error = ($id === false || $id < 1) ? 'Geçersiz gözlem.' : delete_own_observation(db(), $user['id'], $id, __DIR__ . '/uploads');
    flash($error ?? 'Gözlem silindi.', $error === null ? 'success' : 'error');
    redirect('my_observations.php');
}

$observations = user_observations(db(), $user['id']);

$pageTitle = 'Gözlemlerim';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <span class="kicker">Kişisel saha kayıtları arşivi</span>
    <h1>Gözlemlerim</h1>
    <p class="lead">Yalnızca doğrulanmamış gözlemlerini silebilirsin. Uzman incelemesi başlayan kayıtlar değiştirilemez.</p>
</div>
<?php foreach ($observations as $o): $oid = (int)$o['id']; [$label, $badge] = OBSERVATION_BADGES[$o['verification_status']]; ?>
    <article class="card section record">
        <div class="record__head">
            <h2>Gözlem #<?= $oid ?></h2>
            <span class="record__no">Kayıt no <?= str_pad((string)$oid, 5, '0', STR_PAD_LEFT) ?></span>
            <span class="badge badge--<?= e($badge) ?>"><?= e($label) ?></span>
        </div>
        <div class="record__body">
        <dl class="meta">
            <dt>Uzman tarafından atanan tür</dt>
            <dd>
                <?php if ($o['taxon_id'] !== null): ?>
                    <a class="taxon-scientific-name" href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$o['taxon_id'] ?>"><?= e($o['taxon_name']) ?></a><?= $o['common_name_tr'] ? ' (' . e($o['common_name_tr']) . ')' : '' ?>
                <?php else: ?>
                    Henüz bir uzman tarafından tür atanmadı.
                <?php endif; ?>
            </dd>
            <dt>Lokalite</dt><dd><?= e($o['locality_name'] ?? '—') ?></dd>
            <dt>Gözlem tarihi</dt><dd class="mono"><?= e($o['event_date']) ?></dd>
            <dt>occurrenceID</dt><dd class="mono"><?= e($o['occurrence_id']) ?></dd>
        </dl>
        <?php if ($o['photos']): ?>
            <div class="photo-row">
                <?php foreach (ANGLES as $angle => $angleLabel): if (!isset($o['photos'][$angle])) { continue; } $f = $o['photos'][$angle]; ?>
                    <figure class="photo-row__item">
                        <a href="<?= e(BASE_URL) ?>/uploads/<?= e($f) ?>" data-lightbox data-caption="<?= e($angleLabel . ' — Gözlem #' . $oid) ?>"><img src="<?= e(BASE_URL) ?>/uploads/<?= e($f) ?>" alt="<?= e($angleLabel) ?>" loading="lazy"></a>
                        <figcaption><?= e($angleLabel) ?></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($o['verification_status'] === 'unverified'): ?>
            <details class="confirm">
                <summary class="btn btn--ghost btn--sm">Sil</summary>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="delete_id" value="<?= $oid ?>">
                    <p>Bu gözlem ve fotoğrafları kalıcı olarak silinecek.</p>
                    <button class="btn btn--danger btn--sm" type="submit">Evet, kalıcı olarak sil</button>
                </form>
            </details>
        <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
<?php if (!$observations): ?>
    <p class="alert alert--info" role="status">Henüz gözlem eklemedin. <a href="<?= e(BASE_URL) ?>/observe.php">İlk gözlemini ekle</a>.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
