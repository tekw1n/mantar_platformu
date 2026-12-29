<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';
require_once __DIR__ . '/includes/mycelium.php';
require_once __DIR__ . '/includes/glossary.php';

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

// The card opens the page, so only species with a photo take a turn.
$dailyTaxa = db()->query('SELECT id, scientific_name, common_name_tr, edibility, image_path, image_credit FROM taxa WHERE image_path IS NOT NULL ORDER BY id')->fetchAll();
$daily = daily_taxon($dailyTaxa, new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul')));

// Chapter 3 shows a real deadly pair from the records: an edible species and its most dangerous double.
$pair = null;
$pairId = db()->query(
    "SELECT t.id FROM lookalikes l JOIN taxa t ON t.id = l.taxon_id
     WHERE l.risk_level = 'deadly' AND t.edibility = 'edible' ORDER BY t.id LIMIT 1"
)->fetchColumn();
if ($pairId !== false) {
    $double = lookalikes_of(db(), (int)$pairId)[0];
    $st = db()->prepare('SELECT id, scientific_name, common_name_tr, edibility, image_path, image_credit FROM taxa WHERE id IN (?, ?)');
    $st->execute([(int)$pairId, (int)$double['id']]);
    $byId = array_column($st->fetchAll(), null, 'id');
    $pair = [$byId[(int)$pairId], $byId[(int)$double['id']]];
}

$seenTerms = []; // glossary: each term is linked once per page

$pageTitle = 'Ana sayfa';
require __DIR__ . '/includes/header.php';
?>
<header class="intro">
    <div>
        <h1>Mantarı tanımak, bakmayı öğrenmekle başlar</h1>
        <p class="lead">Türkiye'nin mantarlarını yakından incele: nasıl yaşarlar, hangi parçalarına bakılır, hangileri birbirine karışır. Gördüklerini kaydet; uzman mikologlar doğrulasın.</p>
        <p class="intro__facts">Arşivde <?= (int)$stats['taxa'] ?> tür, <?= (int)$stats['verified'] ?> onaylı ve <?= (int)$stats['pending'] ?> onay bekleyen gözlem var.</p>
    </div>
    <?php if ($daily !== null): $dImg = taxon_image_path($daily['image_path']); [$dMod, $dText] = taxon_danger_label($daily['edibility'], lookalikes_of(db(), (int)$daily['id'])); ?>
    <a class="daily" href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$daily['id'] ?>">
        <img src="<?= e(BASE_URL . '/' . $dImg) ?>" alt="" width="640" height="480">
        <span class="danger-band danger-band--<?= e($dMod) ?>"><?= e($dText) ?></span>
        <span class="daily__text">
            <span class="kicker">Günün mantarı</span>
            <span class="taxon-scientific-name"><?= e($daily['scientific_name']) ?></span>
            <span class="daily__sub"><?= e($daily['common_name_tr'] ?? '') ?> <?= edibility_mark($daily['edibility']) ?></span>
            <?php if ($dImg !== TAXON_PLACEHOLDER && !empty($daily['image_credit'])): ?><span class="credit">Görsel: <?= e($daily['image_credit']) ?></span><?php endif; ?>
        </span>
    </a>
    <?php endif; ?>
</header>

<nav class="chapters" aria-label="Bölümler">
    <ul>
        <li><a href="#yasam">1. Yaşam döngüsü</a></li>
        <li><a href="#anatomi">2. Anatomi</a></li>
        <?php if ($pair): ?><li><a href="#benzerler">3. Benzerler</a></li><?php endif; ?>
        <li><a href="#kesfet">4. Keşfet</a></li>
    </ul>
</nav>

<section class="chapter mycelium" id="yasam" aria-labelledby="mycelium-h">
    <div class="mycelium__pin">
        <header class="mycelium__head">
            <span class="chapter__num">Bölüm 1 · Yaşam döngüsü</span>
            <h2 id="mycelium-h">Yerin altından şapkaya</h2>
            <a class="mycelium__skip" href="#anatomi">Bölümü geç &darr;</a>
        </header>
        <ol class="mycelium__steps">
            <?php foreach (MYCELIUM_STEPS as $i => [$title, $body, $scale]): ?>
                <li class="mycelium__step" id="yasam-<?= $i + 1 ?>">
                    <h3><a href="#yasam-<?= $i + 1 ?>" data-step="<?= $i ?>"><?= e($title) ?></a></h3>
                    <p><?= glossary_link(e($body), $seenTerms) ?></p>
                    <span class="mycelium__scale">Ölçek ≈ <?= e($scale) ?></span>
                    <?php if ($i === count(MYCELIUM_STEPS) - 1): ?><a class="mycelium__again" href="#yasam" data-step="0">Baştan izle &uarr;</a><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
        <figure class="mycelium__plate">
            <?= mycelium_art() ?>
        </figure>
        <div class="mycelium__bar">
            <div class="mycelium__player" role="group" aria-label="Animasyon denetimi">
                <button type="button" class="btn btn--ghost" data-player="prev">&larr; Önceki</button>
                <button type="button" class="btn btn--primary mycelium__play" data-player="play">Oynat</button>
                <button type="button" class="btn btn--ghost" data-player="next">Sonraki &rarr;</button>
            </div>
            <nav class="mycelium__track" aria-label="Yaşam döngüsü aşamaları">
                <?php foreach (MYCELIUM_STEPS as $i => [$title]): ?>
                    <a href="#yasam-<?= $i + 1 ?>" data-step="<?= $i ?>"><span><?= $i + 1 ?><span class="mycelium__name">. <?= e($title) ?></span></span></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
</section>

<section class="chapter reveal" id="anatomi" aria-labelledby="anatomy-h">
    <span class="chapter__num">Bölüm 2 · Anatomi</span>
    <h2 id="anatomy-h">Bir mantarda nereye bakılır?</h2>
    <p>Teşhis tek bir özelliğe değil, parçaların birlikte okunmasına dayanır. Bir terimin üzerine gel ya da dokun; şemada yeri işaretlensin. Her mantarda bu parçaların tümü bulunmaz.</p>
    <div class="plate">
        <?= plate_svg() ?>
        <ul class="plate__terms">
            <li data-term="cap" tabindex="0"><h3>Şapka (pileus)</h3><p>Rengi, biçimi, yüzeyi ve kenarı not edilir. Yağmur ve yaş bunları değiştirebilir.</p></li>
            <li data-term="gills" tabindex="0"><h3>Lamel ya da gözenek</h3><p>Sporların oluştuğu yüzey. Sapa nasıl bağlandığı ve rengi ayırt edicidir.</p></li>
            <li data-term="ring" tabindex="0"><h3>Halka (annulus)</h3><p>Genç mantarda lamelleri örten zarın sapta kalan izi. Zamanla düşebilir.</p></li>
            <li data-term="stipe" tabindex="0"><h3>Sap (stipe)</h3><p>Deseni, kalınlığı ve içinin dolu ya da boş oluşu bakılır.</p></li>
            <li data-term="volva" tabindex="0"><h3>Volva (çanak)</h3><p>Sapın dibindeki kese. Toprakta kaldığı için mantarı dibinden çıkarmadan görülmez.</p></li>
        </ul>
    </div>
</section>

<?php if ($pair): ?>
<section class="chapter reveal" id="benzerler" aria-labelledby="pair-h">
    <span class="chapter__num">Bölüm 3 · Benzerler</span>
    <h2 id="pair-h">Benzerlik neden öldürebilir?</h2>
    <p>Bazı ölümcül zehirli mantarlar yenilebilir türlere çok benzer. Aşağıdaki çift arşivdeki kayıtlardan alınmıştır.</p>
    <div class="pair">
        <?php foreach ($pair as $i => $p): $img = taxon_image_path($p['image_path']); ?>
        <figure class="<?= $i ? 'pair__deadly' : '' ?>">
            <img src="<?= e(BASE_URL . '/' . $img) ?>" alt="<?= $img === TAXON_PLACEHOLDER ? '' : e($p['scientific_name'] . ' referans fotoğrafı') ?>" width="800" height="600" loading="lazy">
            <figcaption>
                <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$p['id'] ?>"><span class="taxon-scientific-name"><?= e($p['scientific_name']) ?></span></a>
                <?= e($p['common_name_tr'] ?? '') ?> · <?= edibility_mark($p['edibility']) ?>
                <?php if ($img !== TAXON_PLACEHOLDER && !empty($p['image_credit'])): ?><span class="credit">Görsel: <?= e($p['image_credit']) ?></span><?php endif; ?>
            </figcaption>
        </figure>
        <?php endforeach; ?>
    </div>
    <p class="pair__note"><strong>Ayırt edici özellikler:</strong> <?= e($double['distinguishing_features']) ?></p>
    <p><a href="<?= e(BASE_URL) ?>/compare.php?a=<?= (int)$pair[0]['id'] ?>&amp;b=<?= (int)$pair[1]['id'] ?>">İkisini yan yana karşılaştır &rarr;</a></p>
    <p>Fotoğrafla ya da tek bir özellikle yenilebilirlik kararı vermeyin; yalnızca uzman mikolog onayını dikkate alın.</p>
</section>
<?php endif; ?>

<section class="chapter reveal" id="kesfet" aria-labelledby="explore-h">
    <span class="chapter__num">Bölüm 4 · Keşfet</span>
    <h2 id="explore-h">Şimdi kendin incele</h2>
    <ul class="doors">
        <li><a href="<?= e(BASE_URL) ?>/taxa.php"><strong>Tür kataloğu</strong><span>Türleri lamelli, gözenekli ve diğer gruplarıyla incele; 3D modellerde parçaları tek tek seç.</span></a></li>
        <li><a href="<?= e(BASE_URL) ?>/teshis.php"><strong>Teşhis anahtarı</strong><span>Soruları yanıtla, aday türleri daralt. Kesin teşhis değildir.</span></a></li>
        <li><a href="<?= e(BASE_URL) ?>/compare.php"><strong>Tür karşılaştırma</strong><span>Birbirine benzeyen iki türün özelliklerini yan yana gör.</span></a></li>
        <li><a href="<?= e(BASE_URL) ?>/sozluk.php"><strong>Terimler sözlüğü</strong><span>Volva, annulus, lamel: tanımları ve şemadaki yerleri.</span></a></li>
        <li><a href="<?= e(BASE_URL) ?>/map.php"><strong>Harita ve mevsim</strong><span>Mantarlar nerede görülmüş, hangi tür hangi mevsimde çıkıyor?</span></a></li>
        <li><a href="<?= e(BASE_URL) ?>/yetistirme.php"><strong>Mantar yetiştirme</strong><span>İlk kez yetiştirecekler için: adımlar, koşullar ve sana uygun tür.</span></a></li>
        <li><a href="<?= e(BASE_URL) ?>/tarifler.php"><strong>Tarifler</strong><span>Yenilebilir türlerle yapılan yemekler; her birinin başında tehlikeli benzerleri.</span></a></li>
        <li><a href="<?= e(BASE_URL) ?>/guides.php"><strong>Bilgi arşivi</strong><span>Güvenlik, taksonomi ve yetiştiricilik rehberleri.</span></a></li>
        <li><a href="<?= e(BASE_URL) ?>/observe.php"><strong>Gözlem ekle</strong><span>Sahada gördüğün mantarı kaydet. Her kayıt doğrulanmamış başlar.</span></a></li>
    </ul>
</section>

<section class="chapter reveal" aria-labelledby="recent-h">
    <h2 id="recent-h">Son uzman onaylı gözlemler</h2>
    <?php if (!$recent): ?>
        <p>Henüz onaylı gözlem yok.</p>
    <?php else: ?>
    <ul class="log">
        <?php foreach ($recent as $o): ?>
            <li>
                <?php if ($o['taxon_id'] !== null): ?>
                    <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$o['taxon_id'] ?>"><span class="taxon-scientific-name"><?= e($o['scientific_name']) ?></span></a>
                <?php else: ?>
                    <span class="taxon-scientific-name"><?= e($o['proposed'] ?? 'Bilinmiyor') ?></span>
                <?php endif; ?>
                <span><?= e($o['locality_name'] ?? '—') ?> · <?= e((string)$o['event_date']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<?php if (is_file(__DIR__ . '/assets/docs/rapor.pdf')): /* git-ignored: it holds personal details, so a fresh clone has no report */ ?>
<section class="chapter reveal" id="rapor" aria-labelledby="report-h">
    <h2 id="report-h">Proje raporu</h2>
    <p>Sitenin amacı, bölümleri, kullanılan teknolojiler, güvenlik önlemleri ve veritabanı diyagramı.</p>
    <p class="btn-row"><a class="btn btn--primary" href="<?= e(BASE_URL) ?>/assets/docs/rapor.pdf">Raporu aç (PDF)</a></p>
</section>
<?php endif; ?>
<?= glossary_cards($seenTerms) ?>
<?php
$footExtra = '<script src="' . e(BASE_URL) . '/assets/js/mycelium.js?v=' . (int)@filemtime(__DIR__ . '/assets/js/mycelium.js') . '" defer></script>';
require __DIR__ . '/includes/footer.php';
?>
