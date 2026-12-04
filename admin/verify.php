<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/observations.php';

// Verification is a domain-expert decision: enforced on every request, GET and POST.
$user = require_role('mycologist', 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $oid = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    [$status, $taxonId, $error] = validate_review((string)($_POST['action'] ?? ''), $_POST['taxon_id'] ?? null);

    if ($error !== null || $oid === false || $oid < 1) {
        flash($error ?? 'Geçersiz gözlem.', 'error');
    } else {
        // Only still-pending rows change, so concurrent reviewers cannot overwrite each other.
        // user_id <> reviewer: nobody may review their own observation (enforced in SQL, not just UI).
        $st = db()->prepare(
            'UPDATE observations SET verification_status = ?, taxon_id = ?, verified_by = ?, verified_at = NOW()
             WHERE id = ? AND verification_status = \'unverified\' AND user_id <> ?'
        );
        try {
            $st->execute([$status, $taxonId, $user['id'], $oid, $user['id']]);
            $done = $st->rowCount() === 1;
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') { // FK: taxon deleted meanwhile
                throw $ex;
            }
            $done = false;
        }
        flash($done ? 'Gözlem güncellendi.' : 'Gözlem güncellenemedi (zaten işlenmiş, tür geçersiz veya kendi gözleminiz).', $done ? 'success' : 'error');
    }
    redirect('admin/verify.php');
}

$pendingSt = db()->prepare(
    'SELECT id, occurrence_id, recorded_by, scientific_name, decimal_latitude, decimal_longitude,
            locality_name, event_date, substrate_notes
     FROM observations WHERE verification_status = \'unverified\' AND user_id <> ? ORDER BY created_at, id'
);
$pendingSt->execute([$user['id']]); // own observations are not reviewable by their author
$pending = $pendingSt->fetchAll();

$photos = [];
if ($pending) {
    $ids = array_column($pending, 'id');
    $st  = db()->prepare('SELECT observation_id, angle, file_name FROM observation_photos WHERE observation_id IN ('
        . implode(',', array_fill(0, count($ids), '?')) . ')');
    $st->execute($ids);
    foreach ($st as $p) {
        $photos[$p['observation_id']][$p['angle']] = $p['file_name'];
    }
}
$taxa = db()->query('SELECT id, scientific_name, common_name_tr FROM taxa ORDER BY scientific_name')->fetchAll();

$pageTitle = 'Doğrulama kuyruğu';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <span class="kicker">Uzman inceleme masası</span>
    <h1>Doğrulama kuyruğu</h1>
    <p class="lead"><?= count($pending) ?> bekleyen gözlem. Yalnızca dört açıyı da inceledikten sonra tür seçip doğrulayın.</p>
</div>
<?php foreach ($pending as $o): $oid = (int)$o['id']; ?>
    <article class="card section">
        <h2>Gözlem #<?= $oid ?> <span class="badge badge--unverified">Doğrulanmamış</span></h2>
        <dl class="meta">
            <dt>Gözlemci</dt><dd><?= e($o['recorded_by']) ?></dd>
            <dt>Tarih</dt><dd class="mono"><?= e($o['event_date']) ?></dd>
            <dt>Konum</dt><dd><?= e($o['decimal_latitude']) ?>, <?= e($o['decimal_longitude']) ?><?= $o['locality_name'] ? ' — ' . e($o['locality_name']) : '' ?></dd>
            <dt>Gözlemci önerisi</dt><dd><?= e($o['scientific_name'] ?? '—') ?></dd>
            <dt>Substrat notları</dt><dd><?= e($o['substrate_notes'] ?? '—') ?></dd>
            <dt>occurrenceID</dt><dd class="mono"><?= e($o['occurrence_id']) ?></dd>
        </dl>
        <div class="photo-row">
            <?php foreach (ANGLES as $angle => $label): $f = $photos[$oid][$angle] ?? null; ?>
                <?php if ($f === null && $angle === 'habitat') { continue; } ?>
                <figure class="photo-row__item">
                    <?php if ($f !== null): ?>
                        <a href="<?= e(BASE_URL) ?>/uploads/<?= e($f) ?>" data-lightbox data-caption="<?= e($label . ' — Gözlem #' . $oid) ?>"><img src="<?= e(BASE_URL) ?>/uploads/<?= e($f) ?>" alt="<?= e($label) ?>" loading="lazy"></a>
                    <?php else: ?>
                        <p class="field__error">Eksik fotoğraf</p>
                    <?php endif; ?>
                    <figcaption><?= e($label) ?></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $oid ?>">
            <div class="field">
                <label for="taxon-<?= $oid ?>">Uzman tür seçimi</label>
                <select id="taxon-<?= $oid ?>" name="taxon_id">
                    <option value="">— seçin —</option>
                    <?php foreach ($taxa as $t): ?>
                        <option value="<?= (int)$t['id'] ?>"><?= e($t['scientific_name']) ?><?= $t['common_name_tr'] ? ' (' . e($t['common_name_tr']) . ')' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="btn-row">
                <button class="btn btn--primary" type="submit" name="action" value="verify">Doğrula</button>
                <button class="btn btn--danger" type="submit" name="action" value="dispute">İtiraz et (disputed)</button>
            </div>
        </form>
    </article>
<?php endforeach; ?>
<?php if (!$pending): ?><p>Bekleyen gözlem yok.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
