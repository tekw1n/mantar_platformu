<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/taxa.php';
require_once __DIR__ . '/includes/cultivation.php';

$self = BASE_URL . '/yetistirme.php';

// Catalogue rows by scientific name: ids differ between servers, and a row may be missing.
$st = db()->prepare('SELECT * FROM taxa WHERE scientific_name IN (' . implode(',', array_fill(0, count(CULT_SPECIES), '?')) . ')');
$st->execute(array_column(CULT_SPECIES, 'sci'));
$rows = array_column($st->fetchAll(), null, 'scientific_name');

$notForaging = '<div class="alert alert--error" role="note"><strong>Bu bilgi doğadan toplama için değildir.</strong> Yalnızca güvenilir satıcıdan alınan misel ya da kit için geçerlidir. "Benim kütüğümde çıktı" teşhis değildir: kütükte ve bahçede ölümcül yabani türler de çıkabilir. Emin olmadığın mantarı yeme, uzman mikologa danış.</div>';

if (isset($_GET['tur'])) {
    $slug = is_string($_GET['tur']) ? $_GET['tur'] : '';
    $s = CULT_SPECIES[$slug] ?? null;
    if ($s === null) {
        http_response_code(404);
        $pageTitle = 'Yetiştirme sayfası bulunamadı';
        require __DIR__ . '/includes/header.php';
        echo '<h1>Yetiştirme sayfası bulunamadı</h1><p><a href="' . e($self) . '">&larr; Yetiştirme bölümüne dön</a></p>';
        require __DIR__ . '/includes/footer.php';
        exit;
    }
    $taxon = $rows[$s['sci']] ?? null;
    $hasPressure = in_array(true, array_column($s['methods'], 'pressure'), true);
    $order = cult_sources_in([$s, CULT_PROBLEMS, $hasPressure ? ['nchfp', 'ifas2'] : []]);
    $doubles = $taxon ? lookalikes_section($taxon, lookalikes_of(db(), (int)$taxon['id'])) : '';
    [$fMin, $fMax] = cult_fruit_range($s);
    $fruitSrc = array_values(array_unique(array_merge(...array_map(static fn(array $m): array => $m['fruit'][2], $s['methods']))));

    $pageTitle = $s['name'] . ' yetiştirme';
    require __DIR__ . '/includes/header.php';
    ?>
<p><a href="<?= e($self) ?>">&larr; Yetiştirme bölümüne dön</a></p>
<div class="page-head"><h1><?= e($s['name']) ?> yetiştirme</h1><p class="lead"><span class="taxon-scientific-name"><?= e($s['sci']) ?></span> · <?= e($s['difficulty']) ?></p></div>
<?= $doubles !== '' ? $doubles : '<div class="alert alert--warning" role="note"><strong>Bu tür için gösterilecek benzer tür kaydı yok.</strong> Bu, karışabileceği zehirli tür olmadığı anlamına gelmez.</div>' ?>
<?= $notForaging ?>
<p class="lead"><?= e($s['intro']) ?><?= cult_cite($s['intro_src'], $order) ?></p>
<?php if ($taxon): ?><p><a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$taxon['id'] ?>">Katalogdaki tür sayfası &rarr;</a></p><?php endif; ?>

<section class="section" aria-labelledby="cond-h">
    <h2 id="cond-h">Koşullar</h2>
    <dl class="cult-conditions">
        <div><dt>Misel sarma</dt><dd><?= e($s['spawn'][0]) ?><?= cult_cite($s['spawn'][1], $order) ?></dd></div>
        <div><dt>Meyve verme sıcaklığı</dt><dd><?= $fMin ?>-<?= $fMax ?> °C<?= cult_cite($fruitSrc, $order) ?></dd></div>
        <div><dt>Meyve verirken nem</dt><dd><?= e($s['humidity'][0]) ?><?= cult_cite($s['humidity'][1], $order) ?></dd></div>
        <div><dt>Işık</dt><dd><?= e($s['light'][0]) ?><?= cult_cite($s['light'][1], $order) ?></dd></div>
        <div><dt>Havalandırma</dt><dd><?= e($s['air'][0]) ?><?= cult_cite($s['air'][1], $order) ?></dd></div>
    </dl>
</section>

<?php foreach ($s['methods'] as $i => $m): ?>
<section class="section" aria-labelledby="m<?= $i ?>-h">
    <span class="kicker"><?= (int)$m['level'] ?>. kademe: <?= e(CULT_LEVELS[$m['level']][0]) ?></span>
    <h2 id="m<?= $i ?>-h"><?= e($m['title']) ?></h2>
    <p><strong>Süre:</strong> <?= e($m['time'][0]) ?><?= cult_cite($m['time'][1], $order) ?><br>
       <strong>Meyve verme:</strong> <?= $m['fruit'][0] ?>-<?= $m['fruit'][1] ?> °C<?= cult_cite($m['fruit'][2], $order) ?><br>
       <strong>Yer:</strong> <?= e(implode(' / ', array_map(static fn(string $p): string => CULT_QUESTIONS['yer'][2][$p], $m['place']))) ?></p>
    <?php if ($m['pressure']): ?>
    <div class="alert alert--error" role="note"><strong>Basınçlı kap ciddi yanık ve patlama riski taşır.</strong> Sağlam, emniyet valfli bir kap kullan ve üreticinin yönergesine uy. Buhar deliği açıkken 10 dakika havasını al. Kabı soğuk suyla ya da buharını boşaltarak hızla soğutma. Basınç sıfıra inmeden kapağa dokunma. Sonra ağırlığı dikkatle çıkar ya da buhar vanasını aç, 10 dakika daha bekle ve kapağı yüzünden uzağa doğru kaldır.<?= cult_cite(['nchfp', 'ifas2'], $order) ?></div>
    <?php endif; ?>
    <ol class="cult-steps">
        <?php foreach ($m['steps'] as [$text, $src]): ?><li><?= e($text) ?><?= cult_cite($src, $order) ?></li><?php endforeach; ?>
    </ol>
</section>
<?php endforeach; ?>
<?php if (!in_array(3, array_column($s['methods'], 'level'), true)): ?>
<p class="section">Bu tür için evde misel üretimini anlatan bir kaynak bulamadık; bu yüzden 3. kademeyi yazmadık. Miseli satın al.</p>
<?php endif; ?>

<section class="section" aria-labelledby="prob-h">
    <h2 id="prob-h">Sık sorunlar</h2>
    <dl class="cult-conditions">
        <?php foreach (array_merge($s['problems'], CULT_PROBLEMS) as [$sign, $fix, $src]): ?>
        <div><dt><?= e($sign) ?></dt><dd><?= e($fix) ?><?= cult_cite($src, $order) ?></dd></div>
        <?php endforeach; ?>
    </dl>
</section>
<?= cult_source_list($order) ?>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$answers = cult_answers($_GET);
$match   = cult_match($answers);
$next    = array_key_first(array_diff_key(CULT_QUESTIONS, $answers));
$link    = static fn(array $a): string => $self . ($a ? '?' . http_build_query($a) : '') . '#key';
$order   = cult_sources_in([CULT_SPECIES, ['morel', 'truf']]);
$fit     = count($match['fit']);

// Growing in five pictures: [title, text, drawing (static SVG shapes, 120 x 90)].
$bag = '<path class="cult-bag" d="M38 24h44l6 54H32z"/><path class="cult-line" d="M38 24q22-14 44 0"/>';
$stages = [
    ['Malzemeyi hazırla', 'Saman, talaş ya da kütük mantarın besinidir. Islak olmalı ama su damlatmamalı.',
        '<path class="cult-line" d="M24 74l62-18M28 58l66 14M22 66h74M34 48l48 32M84 46L40 80"/><path class="cult-drop" d="M60 12q9 13 0 18q-9-5 0-18z"/>'],
    ['Isıyla temizle', 'Isı, miselin rakiplerini azaltır. Samana pastörizasyon yeter; kepekli talaş sterilizasyon ister.',
        '<path class="cult-pot" d="M30 40h60v36H30z"/><path class="cult-line" d="M24 40h72M46 30q-5-7 0-13M60 30q-5-7 0-13M74 30q-5-7 0-13"/>'],
    ['Miseli ekle', 'Soğumuş malzemeye temiz elle, satın alınan miseli karıştır. Buna aşılama denir.',
        $bag . '<g class="cult-spawn"><circle cx="48" cy="42" r="3"/><circle cx="64" cy="48" r="3"/><circle cx="54" cy="60" r="3"/><circle cx="72" cy="64" r="3"/><circle cx="44" cy="70" r="3"/></g>'],
    ['Sarmasını bekle', 'Misel, ılık ve loş yerde malzemeyi beyaz bir ağ gibi kaplar. Bu dönemde torbayı açma.',
        $bag . '<path class="cult-hypha" d="M40 74q8-30 20-22t22-20M36 58q16 8 26-6t18 2M46 34q8 22 30 40M42 46q18-4 40 20"/>'],
    ['Mantarı çıkar', 'Daha serin, nemli, ışıklı ve havadar ortam mantar oluşumunu başlatır.',
        $bag . '<path class="cult-stem" d="M80 48l12-8 4 6-14 10zM34 62l-10-6-3 6 12 8z"/><path class="cult-cap" d="M86 40q6-14 22-4-2 12-12 14zM26 54q-6-10-18-2 2 10 12 12z"/>'],
];

$pageTitle = 'Mantar yetiştirme';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><span class="kicker">İlk kez yetiştirecekler için</span><h1>Mantar yetiştirme</h1><p class="lead">Nasıl işlediğini gör, koşullarını söyle, sana uygun türü bul.</p></div>
<?= $notForaging ?>
<p>Hiç denemediysen <a href="<?= e($self) ?>?tur=istiridye">istiridye mantarı</a> ile başla. Koşulların belliyse doğrudan <a href="#key">tür seçiciye</a> geç.</p>

<section class="section" aria-labelledby="how-h">
    <h2 id="how-h">Yetiştirme nasıl işler?</h2>
    <ol class="cult-stages">
        <?php foreach ($stages as $i => [$title, $text, $svg]): ?>
        <li>
            <svg viewBox="0 0 120 90" aria-hidden="true" focusable="false"><?= $svg ?></svg>
            <h3><?= $i + 1 ?>. <?= e($title) ?></h3>
            <p><?= e($text) ?></p>
        </li>
        <?php endforeach; ?>
    </ol>
</section>

<section class="section" aria-labelledby="level-h">
    <h2 id="level-h">Üç başlangıç kademesi</h2>
    <dl class="cult-conditions">
        <?php foreach (CULT_LEVELS as $n => [$title, $text]): ?>
        <div><dt><?= $n ?>. <?= e($title) ?></dt><dd><?= e($text) ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <div class="alert alert--warning" role="note"><strong>Kapalı alanda sporlara dikkat.</strong> Özellikle istiridye çok spor bırakır ve solunum yollarını tahriş edebilir.<?= cult_cite(['attra'], $order) ?> Yatak odasında yetiştirme, odayı havalandır ve şapkalar düzleşmeden topla. Astımın ya da alerjin varsa önce hekimine danış. Küflü torbayı açmadan at.</div>
</section>

<p class="sr-only" id="key-status" role="status" aria-live="polite"></p>
<div id="key" class="section" data-status="<?= $fit ?> tür koşullarına uyuyor.">
    <?php if ($answers): ?>
    <ul class="key-answers" aria-label="Yanıtların">
        <?php foreach ($answers as $id => $v): ?>
            <li><span><?= e(CULT_QUESTIONS[$id][0]) ?></span> <strong><?= e($v === CULT_SKIP ? 'Bilmiyorum' : CULT_QUESTIONS[$id][2][$v]) ?></strong>
                <a data-key href="<?= e($link(array_diff_key($answers, [$id => 1]))) ?>">değiştir<span class="sr-only">: <?= e(CULT_QUESTIONS[$id][0]) ?></span></a></li>
        <?php endforeach; ?>
        <li><a data-key href="<?= e($link([])) ?>">Baştan başla</a></li>
    </ul>
    <?php endif; ?>

    <?php if ($next !== null): [$question, $how, $options] = CULT_QUESTIONS[$next]; ?>
    <section class="key-question" aria-labelledby="key-q">
        <span class="kicker">Hangi tür bana uygun? Soru <?= count($answers) + 1 ?> / <?= count(CULT_QUESTIONS) ?></span>
        <h2 id="key-q" tabindex="-1"><?= e($question) ?></h2>
        <p><?= e($how) ?></p>
        <ul class="key-options">
            <?php foreach ($options + [CULT_SKIP => 'Bilmiyorum'] as $value => $label): ?>
                <li><a data-key href="<?= e($link($answers + [$next => (string)$value])) ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <?php
    $entry = static function (string $slug, string $body) use ($rows, $self): string {
        $s = CULT_SPECIES[$slug];
        $img = taxon_image_path($rows[$s['sci']]['image_path'] ?? null);
        $credit = $img !== TAXON_PLACEHOLDER ? ($rows[$s['sci']]['image_credit'] ?? '') : '';
        return '<li class="entry"><img src="' . e(BASE_URL . '/' . $img) . '" alt="' . ($img === TAXON_PLACEHOLDER ? '' : e($s['sci'] . ' referans fotoğrafı')) . '" width="400" height="300" loading="lazy"><div>'
            . '<h3><a href="' . e($self . '?tur=' . $slug) . '">' . e($s['name']) . '</a></h3>'
            . '<p class="entry__sub"><span class="taxon-scientific-name">' . e($s['sci']) . '</span> · ' . e($s['difficulty']) . '</p>' . $body
            . ($credit ? '<span class="credit">Görsel: ' . e($credit) . '</span>' : '') . '</div></li>';
    };
    ?>
    <section aria-labelledby="cand-h">
        <h2 id="cand-h" tabindex="-1"><?= $answers ? $fit . ' tür koşullarına uyuyor' : 'Yetiştirebileceğin türler' ?></h2>
        <?php if (!$match['fit']): ?><p>Bütün yanıtlarına uyan yöntem yok. Aşağıda her tür için en yakın yöntem ve uymama nedeni yazıyor; bir yanıtı değiştirmeyi dene.</p><?php else: ?>
        <ul class="index">
            <?php foreach ($match['fit'] as $slug => $methods):
                $body = '<p class="entry__trait">Uygun yöntem: ' . e(implode(', ', array_map(static fn(array $m): string => $m['title'] . ' (' . $m['fruit'][0] . '-' . $m['fruit'][1] . ' °C)', $methods))) . '</p>';
                if (($answers['sure'] ?? CULT_SKIP) !== CULT_SKIP && in_array(null, array_column($methods, 'wait'), true)) {
                    $body .= '<p class="entry__trait">Kitin süresi kaynaklarda yok, bu yüzden elenmedi.</p>';
                }
                echo $entry($slug, $body);
            endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
    <?php if ($match['unfit']): ?>
    <section class="section" aria-labelledby="unfit-h">
        <h2 id="unfit-h">Koşullarına uymayanlar</h2>
        <ul class="index">
            <?php foreach ($match['unfit'] as $slug => $u) {
                echo $entry($slug, '<p class="entry__trait"><strong>' . e($u['method']['title']) . ':</strong> ' . e(implode(' ', $u['reasons'])) . '</p>');
            } ?>
        </ul>
    </section>
    <?php endif; ?>
</div>

<section class="section" aria-labelledby="cmp-h">
    <h2 id="cmp-h">Türlerin karşılaştırması</h2>
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="cmp-h">
        <table class="table">
            <thead><tr><th scope="col">Tür</th><th scope="col">Zorluk</th><th scope="col">Misel sarma</th><th scope="col">Meyve verme</th><th scope="col">Nem</th><th scope="col">Yöntemler</th></tr></thead>
            <tbody>
            <?php foreach (CULT_SPECIES as $slug => $s): [$fMin, $fMax] = cult_fruit_range($s); ?>
                <tr>
                    <th scope="row"><a href="<?= e($self) ?>?tur=<?= e($slug) ?>"><?= e($s['name']) ?></a></th>
                    <td><?= e($s['difficulty']) ?></td>
                    <td><?= e($s['spawn'][0]) ?></td>
                    <td><?= $fMin ?>-<?= $fMax ?>&nbsp;°C</td>
                    <td><?= e($s['humidity'][0]) ?></td>
                    <td><?= e(implode(', ', array_column($s['methods'], 'title'))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="section">Her değerin kaynağı türün kendi sayfasında yazıyor.</p>
</section>

<section class="section" aria-labelledby="no-h">
    <h2 id="no-h">Kuzugöbeği ve trüf neden listede yok?</h2>
    <p><strong>Kuzugöbeği:</strong> Açık alanda yetiştirilebiliyor ama sonuç güvenilmez. ABD'deki iki üniversitenin tarla denemelerinde parsellerin yalnızca %11 ve %30'unda ürün alındı.<?= cult_cite(['morel'], $order) ?></p>
    <p><strong>Trüf:</strong> Torbada ya da kütükte yetişmez; meşe gibi canlı bir ağacın köküyle ortak yaşar. Aşılı fidan, kireçli ve suyu süzen toprak ile uygun iklim ister. Kökler sağlıklı görünse bile hasat alınamayabilir.<?= cult_cite(['truf'], $order) ?></p>
</section>
<?= cult_source_list($order) ?>
<?php
$footExtra = '<script src="' . e(BASE_URL) . '/assets/js/key.js?v=' . (int)@filemtime(__DIR__ . '/assets/js/key.js') . '" defer></script>';
require __DIR__ . '/includes/footer.php';
?>
