<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';

$stats = db()->query(
    "SELECT (SELECT COUNT(*) FROM taxa) AS taxa,
            (SELECT COUNT(*) FROM observations WHERE verification_status = 'verified') AS verified,
            (SELECT COUNT(*) FROM observations WHERE verification_status = 'unverified') AS pending"
)->fetch();

$recent = db()->query(
    "SELECT o.id, o.scientific_name AS proposed, o.locality_name, o.event_date, t.id AS taxon_id, t.scientific_name, t.common_name_tr
     FROM observations o LEFT JOIN taxa t ON t.id = o.taxon_id
     WHERE o.verification_status = 'verified'
     ORDER BY o.verified_at DESC, o.id DESC LIMIT 6"
)->fetchAll();

$pageTitle = 'Ana sayfa';
require __DIR__ . '/includes/header.php';
?>
<h1>Mantar Platformu</h1>
<p class="lead">Mantar gözlemleri, tür bilgileri ve uzman doğrulaması için topluluk platformu.</p>

<aside class="hero-warning" role="note">
    <h2>Hayati uyarı</h2>
    <p>Bazı ölümcül zehirli mantarlar yenilebilir türlere çok benzer. Fotoğraf veya çevrimiçi bilgiyle yenilebilirlik kararı vermeyin; yalnızca uzman mikolog onayı olan türleri dikkate alın ve her türün "tehlikeli benzerleri" bölümünü okuyun.</p>
</aside>

<div class="stats">
    <div class="card stat"><span class="stat__value"><?= (int)$stats['taxa'] ?></span><span class="stat__label">Tür</span></div>
    <div class="card stat"><span class="stat__value"><?= (int)$stats['verified'] ?></span><span class="stat__label">Onaylı gözlem</span></div>
    <div class="card stat"><span class="stat__value"><?= (int)$stats['pending'] ?></span><span class="stat__label">Bekleyen gözlem</span></div>
</div>

<ul class="quick-links">
    <li class="card"><h2><a href="<?= e(BASE_URL) ?>/taxa.php">Tür Kataloğu</a></h2><p>Türleri ada, familyaya ve yenilebilirliğe göre ara.</p></li>
    <li class="card"><h2><a href="<?= e(BASE_URL) ?>/map.php">Gözlem Haritası</a></h2><p>Gözlemleri harita üzerinde incele.</p></li>
    <li class="card"><h2><a href="<?= e(BASE_URL) ?>/observe.php">Gözlem Ekle</a></h2><p>Sahada gördüğün mantarı kaydet.</p></li>
    <li class="card"><h2><a href="<?= e(BASE_URL) ?>/guides.php">Bilgi Arşivi</a></h2><p>Yetiştiricilik, güvenlik ve taksonomi rehberleri.</p></li>
</ul>

<section>
    <h2>Son uzman onaylı gözlemler</h2>
    <?php if (!$recent): ?>
        <div class="alert alert--info" role="status">Henüz onaylı gözlem yok.</div>
    <?php else: ?>
    <ul class="taxon-grid">
        <?php foreach ($recent as $o): ?>
            <li class="card taxon-card">
                <h3 class="taxon-card__title">
                    <?php if ($o['taxon_id'] !== null): ?>
                        <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$o['taxon_id'] ?>"><em><?= e($o['scientific_name']) ?></em></a>
                    <?php else: ?>
                        <em><?= e($o['proposed'] ?? 'Bilinmiyor') ?></em>
                    <?php endif; ?>
                </h3>
                <p class="taxon-card__sub"><?= e($o['locality_name'] ?? '—') ?> · <?= e((string)$o['event_date']) ?></p>
                <p><span class="badge badge--verified">Uzman onaylı</span></p>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
