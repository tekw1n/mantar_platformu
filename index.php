<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';
require_once __DIR__ . '/includes/mycelium.php';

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

$dailyTaxa = db()->query('SELECT id, scientific_name, common_name_tr, edibility, image_path FROM taxa ORDER BY id')->fetchAll();
$daily = daily_taxon($dailyTaxa, new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul')));

$pageTitle = 'Ana sayfa';
require __DIR__ . '/includes/header.php';
?>
<section class="home-intro" aria-labelledby="home-h">
    <div>
        <span class="kicker">Saha atlası · Türkiye mikobiyotası</span>
        <h1 id="home-h">Mantar Platformu</h1>
        <p class="manifesto">Mantar gözlemleri, tür bilgileri ve uzman doğrulaması için topluluk platformu. Her kayıt doğrulanmamış başlar; yalnızca uzman mikologların onayladığı tayinler arşive onaylı olarak girer.</p>
        <div class="btn-row">
            <a class="btn btn--primary" href="<?= e(BASE_URL) ?>/observe.php">Gözlem Ekle</a>
            <a class="btn btn--ghost" href="<?= e(BASE_URL) ?>/taxa.php">Türleri Keşfet</a>
            <a class="btn btn--ghost" href="<?= e(BASE_URL) ?>/map.php">Gözlem Haritası</a>
        </div>
        <?php if ($daily !== null): $dImg = taxon_image_path($daily['image_path']); ?>
        <a class="daily" href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$daily['id'] ?>">
            <img class="daily__img" src="<?= e(BASE_URL . '/' . $dImg) ?>" alt="" width="96" height="72" loading="lazy">
            <span class="daily__text">
                <span class="kicker">Günün Mantarı</span>
                <span class="taxon-scientific-name"><?= e($daily['scientific_name']) ?></span>
                <span class="badge <?= e(EDIBILITY_BADGE[$daily['edibility']]) ?>"><?= e(EDIBILITY[$daily['edibility']]) ?></span>
            </span>
        </a>
        <?php endif; ?>
    </div>
    <div class="table-wrap">
        <table class="table inventory">
            <caption>Arşiv envanteri</caption>
            <tbody>
                <tr><th scope="row">Tür</th><td class="num"><?= (int)$stats['taxa'] ?></td></tr>
                <tr><th scope="row">Onaylı gözlem</th><td class="num"><?= (int)$stats['verified'] ?></td></tr>
                <tr><th scope="row">Bekleyen gözlem</th><td class="num"><?= (int)$stats['pending'] ?></td></tr>
            </tbody>
        </table>
    </div>
</section>

<aside class="protocol" role="note" aria-labelledby="protocol-h">
    <span class="kicker">Protokol · Madde 1</span>
    <h2 id="protocol-h">Saha Güvenlik Protokolü</h2>
    <p><strong>Hayati uyarı:</strong> Bazı ölümcül zehirli mantarlar yenilebilir türlere çok benzer. Fotoğraf veya çevrimiçi bilgiyle yenilebilirlik kararı vermeyin; yalnızca uzman mikolog onayı olan türleri dikkate alın ve her türün "tehlikeli benzerleri" bölümünü okuyun.</p>
</aside>

<section class="mycelium" aria-labelledby="mycelium-h">
    <div class="mycelium__pin">
        <header class="mycelium__head">
            <span class="kicker">Levha I · Yaşam döngüsü</span>
            <h2 id="mycelium-h">Yerin altından şapkaya</h2>
        </header>
        <ol class="mycelium__steps">
            <?php foreach (MYCELIUM_STEPS as [$title, $body, $scale]): ?>
                <li class="mycelium__step">
                    <h3><?= e($title) ?></h3>
                    <p><?= e($body) ?></p>
                    <span class="mycelium__scale">Ölçek ≈ <?= e($scale) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
        <figure class="mycelium__plate">
            <?= mycelium_art() ?>
        </figure>
    </div>
</section>

<ul class="quick-links">
    <li class="card"><h2><a href="<?= e(BASE_URL) ?>/taxa.php">Tür Kataloğu</a></h2><p>Türleri ada, familyaya ve yenilebilirliğe göre ara.</p></li>
    <li class="card"><h2><a href="<?= e(BASE_URL) ?>/map.php">Gözlem Haritası</a></h2><p>Gözlemleri harita üzerinde incele.</p></li>
    <li class="card"><h2><a href="<?= e(BASE_URL) ?>/observe.php">Gözlem Ekle</a></h2><p>Sahada gördüğün mantarı kaydet.</p></li>
    <li class="card"><h2><a href="<?= e(BASE_URL) ?>/guides.php">Bilgi Arşivi</a></h2><p>Yetiştiricilik, güvenlik ve taksonomi rehberleri.</p></li>
</ul>

<section>
    <h2 class="section-title">Son uzman onaylı gözlemler</h2>
    <?php if (!$recent): ?>
        <div class="alert alert--info" role="status">Henüz onaylı gözlem yok.</div>
    <?php else: ?>
    <ul class="taxon-grid">
        <?php foreach ($recent as $o): ?>
            <li class="card taxon-card">
                <h3 class="taxon-card__title">
                    <?php if ($o['taxon_id'] !== null): ?>
                        <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$o['taxon_id'] ?>"><span class="taxon-scientific-name"><?= e($o['scientific_name']) ?></span></a>
                    <?php else: ?>
                        <span class="taxon-scientific-name"><?= e($o['proposed'] ?? 'Bilinmiyor') ?></span>
                    <?php endif; ?>
                </h3>
                <p class="taxon-card__sub"><?= e($o['locality_name'] ?? '—') ?> · <?= e((string)$o['event_date']) ?></p>
                <p><span class="badge badge--verified">Uzman onaylı</span></p>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
<?php
$footExtra = '<script src="' . e(BASE_URL) . '/assets/js/mycelium.js?v=' . (int)@filemtime(__DIR__ . '/assets/js/mycelium.js') . '" defer></script>';
require __DIR__ . '/includes/footer.php';
?>
