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
        <span class="kicker">Yaşam döngüsü</span>
        <h2 id="mycelium-h">Yerin altından şapkaya</h2>
        <svg class="mycelium__art" viewBox="0 0 600 500" role="img" aria-label="Spordan hif ve miselyum ağına, oradan meyve gövdesine uzanan şema.">
            <g class="mycelium__ghost">
                <path d="M80 420 m-12 0 a12 12 0 1 0 24 0 a12 12 0 1 0 -24 0"/>
                <path d="M92 420 C 140 418, 160 390, 210 396 S 280 430, 300 400"/>
                <path d="M210 396 C 200 430, 160 440, 140 474 M210 396 C 230 360, 190 340, 160 338 M300 400 C 340 420, 350 460, 400 470 M300 400 C 370 390, 420 420, 500 406 S 560 440, 580 430 M400 470 C 430 450, 470 480, 520 468 M160 338 C 130 340, 110 320, 70 330"/>
                <path d="M300 400 C 270 390, 268 340, 300 334 C 332 340, 330 390, 300 400"/>
                <path d="M286 400 C 290 330, 280 270, 284 200 M314 400 C 310 330, 320 270, 316 200 M170 200 C 180 90, 420 90, 430 200 C 380 224, 220 224, 170 200 M230 209 L 284 196 M265 215 L 292 198 M335 215 L 308 198 M370 209 L 316 196"/>
            </g>
            <g>
                <path class="mycelium__leg mycelium__leg--spore" pathLength="1" d="M80 420 m-12 0 a12 12 0 1 0 24 0 a12 12 0 1 0 -24 0"/>
                <path class="mycelium__leg mycelium__leg--spore" pathLength="1" d="M92 420 C 140 418, 160 390, 210 396 S 280 430, 300 400"/>
                <path class="mycelium__leg mycelium__leg--spore" pathLength="1" d="M210 396 C 200 430, 160 440, 140 474 M210 396 C 230 360, 190 340, 160 338 M300 400 C 340 420, 350 460, 400 470 M300 400 C 370 390, 420 420, 500 406 S 560 440, 580 430 M400 470 C 430 450, 470 480, 520 468 M160 338 C 130 340, 110 320, 70 330"/>
                <path class="mycelium__leg mycelium__leg--forest" pathLength="1" d="M300 400 C 270 390, 268 340, 300 334 C 332 340, 330 390, 300 400"/>
                <path class="mycelium__leg mycelium__leg--forest" pathLength="1" d="M286 400 C 290 330, 280 270, 284 200 M314 400 C 310 330, 320 270, 316 200 M170 200 C 180 90, 420 90, 430 200 C 380 224, 220 224, 170 200 M230 209 L 284 196 M265 215 L 292 198 M335 215 L 308 198 M370 209 L 316 196"/>
            </g>
            <circle class="mycelium__rider" r="5" cx="80" cy="420"/>
        </svg>
        <ol class="mycelium__steps">
            <li class="mycelium__step"><h3>Spor</h3><p>Mantarın tohumu sayılabilecek tek bir hücre uygun nem ve besin bulunca çimlenir.</p></li>
            <li class="mycelium__step"><h3>Hif</h3><p>Spordan ince, iplik gibi bir hücre dizisi uzar.</p></li>
            <li class="mycelium__step"><h3>Miselyum ağı</h3><p>Hifler dallanıp birleşir. Mantarın asıl gövdesi toprak ve odun içindeki bu ağdır.</p></li>
            <li class="mycelium__step"><h3>Primordium</h3><p>Koşullar uygun olduğunda ağın bir noktasında küçük bir taslak belirir.</p></li>
            <li class="mycelium__step"><h3>Meyve gövdesi</h3><p>Taslak sap ve şapkaya dönüşür, yeni sporlar saçılır.</p></li>
        </ol>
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
