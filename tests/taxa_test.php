<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/taxa_test.php  (the last block needs the local DB; it rolls its writes back)

$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/taxa.php';
require_once __DIR__ . '/../includes/commons.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

$ok = ['scientific_name' => 'Boletus edulis', 'edibility' => 'edible', 'gbif_usage_key' => '2888', 'family' => ' '];
[$row, $err] = validate_taxon($ok);
check('taxon: valid input passes', $err === []);
check('taxon: blank optional -> null', $row['family'] === null);
check('taxon: gbif key cast to int', $row['gbif_usage_key'] === 2888);

foreach (['', 'boletus edulis', 'Boletus', "Boletus edulis'; DROP TABLE taxa;--", '<b>Amanita x</b>'] as $bad) {
    [, $err] = validate_taxon(['scientific_name' => $bad, 'edibility' => 'unknown'] );
    check('taxon: bad name rejected: ' . $bad, isset($err['scientific_name']));
}
[, $err] = validate_taxon(['scientific_name' => 'Boletus edulis', 'edibility' => 'tasty']);
check('taxon: unknown edibility rejected', isset($err['edibility']));
[, $err] = validate_taxon(['scientific_name' => 'Boletus edulis', 'edibility' => 'edible', 'gbif_usage_key' => '12x']);
check('taxon: non-numeric gbif key rejected', isset($err['gbif_usage_key']));

check('gbif: NONE match -> null', gbif_parse(['matchType' => 'NONE']) === null);
check('gbif: garbage -> null', gbif_parse('x') === null);
$g = gbif_parse(['usageKey' => 5240, 'canonicalName' => 'Boletus edulis', 'family' => 'Boletaceae', 'matchType' => 'EXACT', 'status' => 'ACCEPTED', 'edibility' => 'edible']);
check('gbif: parsed fields', $g['gbif_usage_key'] === 5240 && $g['family'] === 'Boletaceae');
check('gbif: never carries edibility', !array_key_exists('edibility', $g));
check('seasons label', seasons_label('summer,autumn') === 'Yaz, Sonbahar');

// --- taxon images (pure) ---
check('image: valid own path kept', taxon_image_path('assets/img/taxa/boletus-edulis.jpg') === 'assets/img/taxa/boletus-edulis.jpg');
foreach ([null, '', '../../etc/passwd', 'https://evil.example/x.jpg', 'assets/img/taxa/../x.jpg', 'assets/img/taxa/X.jpg', 'assets/img/taxa/a.php', "assets/img/taxa/a.jpg\n"] as $bad) {
    check('image: untrusted path -> placeholder: ' . json_encode($bad), taxon_image_path($bad) === TAXON_PLACEHOLDER);
}
check('image: placeholder file exists', is_file(__DIR__ . '/../' . TAXON_PLACEHOLDER));
check('credit: html in author is stripped', commons_clean_artist('<a href="x">Ali &amp; Veli</a><script>1</script>') === 'Ali & Veli1');
check('credit: empty author -> fallback', commons_clean_artist(' <b></b> ') === 'Bilinmeyen yazar');
check('credit: format', commons_credit('Ali', 'CC BY-SA 4.0') === 'Ali — CC BY-SA 4.0 — Wikimedia Commons');
check('credit: fits VARCHAR(255)', mb_strlen(commons_credit(str_repeat('ş', 400), 'CC BY 4.0')) <= 255);
foreach (['CC0', 'Public domain', 'CC BY 4.0', 'CC BY-SA 3.0', 'CC BY-SA 2.5'] as $okL) {
    check('license ok: ' . $okL, commons_license_ok($okL));
}
foreach (['CC BY-NC 4.0', 'CC BY-ND 2.0', 'CC BY-NC-SA 3.0', 'All rights reserved', 'GFDL', ''] as $badL) {
    check('license rejected: ' . $badL, !commons_license_ok($badL));
}
check('url: upload.wikimedia.org https ok', commons_url_ok('https://upload.wikimedia.org/wikipedia/commons/a/ab/X.jpg'));
foreach (['http://upload.wikimedia.org/x.jpg', 'https://evil.example/x.jpg', 'https://upload.wikimedia.org.evil.example/x.jpg', 'https://u@upload.wikimedia.org/x.jpg'] as $badU) {
    check('url rejected: ' . $badU, !commons_url_ok($badU));
}
$page = static fn(string $title, array $ii) => ['title' => $title, 'imageinfo' => [$ii]];
$ii = static fn(array $o = []) => $o + ['mime' => 'image/jpeg', 'width' => 1200, 'height' => 900, 'size' => 500000,
    'url' => 'https://upload.wikimedia.org/wikipedia/commons/a/ab/X.jpg', 'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:X.jpg',
    'extmetadata' => ['LicenseShortName' => ['value' => 'CC BY-SA 4.0'], 'Artist' => ['value' => '<b>Ali</b>'], 'Categories' => ['value' => 'Boletus edulis|Fungi']]];
$resp = static fn(array $pages) => ['query' => ['pages' => $pages]];
$pk = commons_pick($resp([$page('File:Boletus edulis.jpg', $ii())]), 'Boletus edulis');
check('pick: good photo accepted with credit', $pk !== null && $pk['credit'] === 'Ali — CC BY-SA 4.0 — Wikimedia Commons');
check('pick: map/drawing title rejected', commons_pick($resp([$page('File:Boletus edulis distribution map.jpg', $ii())]), 'Boletus edulis') === null);
check('pick: png rejected', commons_pick($resp([$page('File:Boletus edulis.png', $ii(['mime' => 'image/png']))]), 'Boletus edulis') === null);
check('pick: NC licence rejected', commons_pick($resp([$page('File:Boletus edulis.jpg', $ii(['extmetadata' => ['LicenseShortName' => ['value' => 'CC BY-NC 4.0']]]))]), 'Boletus edulis') === null);
check('pick: foreign host rejected', commons_pick($resp([$page('File:Boletus edulis.jpg', $ii(['url' => 'https://evil.example/x.jpg']))]), 'Boletus edulis') === null);
check('pick: oversize bytes rejected', commons_pick($resp([$page('File:Boletus edulis.jpg', $ii(['size' => COMMONS_MAX_BYTES + 1]))]), 'Boletus edulis') === null);
check('pick: too many pixels rejected', commons_pick($resp([$page('File:Boletus edulis.jpg', $ii(['width' => 9000, 'height' => 9000]))]), 'Boletus edulis') === null);
check('pick: unrelated species rejected', commons_pick($resp([$page('File:Amanita muscaria.jpg', $ii(['extmetadata' => ['LicenseShortName' => ['value' => 'CC0']]]))]), 'Boletus edulis') === null);
check('pick: garbage response -> null', commons_pick('x', 'Boletus edulis') === null && commons_pick([], 'Boletus edulis') === null);

// --- Günün Mantarı ---
$list = [['id' => 1], ['id' => 2], ['id' => 3]];
$tz   = new DateTimeZone('Europe/Istanbul');
check('daily: empty list -> null', daily_taxon([], new DateTimeImmutable('2026-01-01', $tz)) === null);
check('daily: Jan 1 (day 0) -> first', daily_taxon($list, new DateTimeImmutable('2026-01-01 00:00', $tz))['id'] === 1);
check('daily: same day, other hour -> same pick', daily_taxon($list, new DateTimeImmutable('2026-03-10 00:01', $tz))['id'] === daily_taxon($list, new DateTimeImmutable('2026-03-10 23:59', $tz))['id']);
check('daily: next day -> next taxon', daily_taxon($list, new DateTimeImmutable('2026-01-02', $tz))['id'] === 2 && daily_taxon($list, new DateTimeImmutable('2026-01-04', $tz))['id'] === 1);
check('daily: leap year day 366 (Dec 31 2028) wraps', daily_taxon($list, new DateTimeImmutable('2028-12-31', $tz))['id'] === $list[365 % 3]['id']);
check('daily: UTC instant is read in Istanbul time', daily_taxon($list, new DateTimeImmutable('2026-01-01 22:30', new DateTimeZone('UTC')))['id'] === 2);

// --- catalogue filters (pure) ---
[$w, $p, $a] = taxa_filters([]);
check('filters: empty -> no WHERE', $w === '' && $p === [] && $a['habitat_id'] === 0 && $a['season'] === '');
[$w, $p, $a] = taxa_filters(['habitat_id' => '3', 'season' => 'autumn']);
check('filters: habitat + season share one EXISTS', substr_count($w, 'EXISTS') === 1 && str_contains($w, 'sh.habitat_id = ?')
    && str_contains($w, 'FIND_IN_SET(?, sh.seasons) > 0') && $p === [3, 'autumn'] && $a['habitat_id'] === 3 && $a['season'] === 'autumn');
foreach ([['season', 'monsoon'], ['season', "autumn') OR 1=1 --"], ['season', 'AUTUMN'], ['season', ['autumn']], ['habitat_id', 'abc'],
          ['habitat_id', '0'], ['habitat_id', '-2'], ['habitat_id', '1 OR 1'], ['habitat_id', ['1']], ['edibility', 'tasty']] as [$k, $v]) {
    [$w, $p, $a] = taxa_filters([$k => $v]);
    check('filters: ignores bad ' . $k . '=' . json_encode($v), $w === '' && $p === []);
}
[$w, $p] = taxa_filters(['q' => '100%_x', 'edibility' => 'edible', 'family' => 'Boletaceae', 'habitat_id' => '2', 'season' => 'winter']);
check('filters: all five combine, LIKE wildcards escaped', substr_count($w, '?') === count($p) && str_contains($w, 't.edibility = ? AND t.family = ? AND EXISTS') && $p === ['%100\\%\\_x%', '%100\\%\\_x%', 'edible', 'Boletaceae', 2, 'winter']);
check('filters: q array does not warn or filter', taxa_filters(['q' => ['x']])[0] === '');

// --- catalogue + comparison against the local DB (fixtures live in a transaction that is rolled back) ---
try {
    $pdo = db();
    $pdo->query('SELECT 1');
} catch (PDOException $ex) {
    $pdo = null;
}
check('db: reachable for taxa tests', $pdo !== null);
if ($pdo !== null) {
    $pdo->beginTransaction();
    $tag = 'Zzfix' . bin2hex(random_bytes(3));
    $mkTaxon = static function (string $suffix, string $edib, ?string $family, array $morph = []) use ($pdo, $tag): int {
        $pdo->prepare('INSERT INTO taxa (scientific_name, edibility, family, cap_features, gill_pore_features, stipe_volva_features, spore_print_color)
                       VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$tag . ' ' . $suffix, $edib, $family, $morph[0] ?? null, $morph[1] ?? null, $morph[2] ?? null, $morph[3] ?? null]);
        return (int)$pdo->lastInsertId();
    };
    $mkHabitat = static function (string $n) use ($pdo, $tag): int {
        $pdo->prepare('INSERT INTO habitats (ecosystem, substrate) VALUES (?, ?)')->execute([$tag . ' eco ' . $n, $tag . ' sub ' . $n]);
        return (int)$pdo->lastInsertId();
    };
    $link = static fn(int $t, int $h, string $seasons) => $pdo->prepare('INSERT INTO species_habitats (taxon_id, habitat_id, seasons) VALUES (?, ?, ?)')->execute([$t, $h, $seasons]);
    $names = static function (array $get) use ($pdo, $tag): array {
        [$w, $p] = taxa_filters(['q' => $tag] + $get); // q pins the result to our fixtures; the seed data stays out
        $st = $pdo->prepare(taxa_sql($w));
        $st->execute($p);
        return array_map(static fn(array $r): string => substr($r['scientific_name'], strlen($tag) + 1), $st->fetchAll());
    };

    $h1 = $mkHabitat('1');
    $h2 = $mkHabitat('2');
    $A = $mkTaxon('A', 'edible', 'Zzfam', ['Kırmızı şapka', null, 'Beyaz volva', 'Beyaz']);
    $B = $mkTaxon('B', 'inedible', 'Zzfam');
    $C = $mkTaxon('C', 'edible', null);
    $link($A, $h1, 'spring,autumn');
    $link($A, $h2, 'autumn'); // A in two habitats, both in autumn: must still list once
    $link($B, $h1, 'winter');

    check('catalogue: no extra filter lists all fixtures', $names([]) === ['A', 'B', 'C']);
    check('catalogue: habitat filter', $names(['habitat_id' => (string)$h1]) === ['A', 'B'] && $names(['habitat_id' => (string)$h2]) === ['A']);
    check('catalogue: season filter', $names(['season' => 'winter']) === ['B'] && $names(['season' => 'summer']) === []);
    check('catalogue: SET season matches inside a multi-season value', $names(['season' => 'spring']) === ['A']);
    check('catalogue: multi-habitat taxon is listed once', $names(['season' => 'autumn']) === ['A']);
    check('catalogue: habitat + season must hold on the same row', $names(['habitat_id' => (string)$h1, 'season' => 'spring']) === ['A']
        && $names(['habitat_id' => (string)$h2, 'season' => 'spring']) === []);
    check('catalogue: habitat + season + edibility + family', $names(['habitat_id' => (string)$h1, 'season' => 'winter', 'edibility' => 'inedible', 'family' => 'Zzfam']) === ['B']
        && $names(['habitat_id' => (string)$h1, 'edibility' => 'edible', 'family' => 'Zzfam']) === ['A']);
    check('catalogue: invalid season and habitat are ignored, not an error', $names(['season' => 'monsoon', 'habitat_id' => 'abc']) === ['A', 'B', 'C']);
    check('catalogue: unknown habitat id yields nothing', $names(['habitat_id' => '999999999']) === []);

    // comparison data
    $D = $mkTaxon('D deadly', 'deadly', 'Zzfam'); // NULL morphology
    $E = $mkTaxon('E mild', 'poisonous', 'Zzfam', ['Gri şapka', 'Beyaz lamel', null, null]);
    $ins = $pdo->prepare('INSERT INTO lookalikes (taxon_id, lookalike_taxon_id, distinguishing_features, risk_level) VALUES (?, ?, ?, ?)');
    $ins->execute([$A, $E, 'Volva yok', 'moderate']);
    $ins->execute([$A, $D, 'Halka var', 'deadly']);
    $la = lookalikes_of($pdo, $A);
    check('compare: returns both look-alikes', count($la) === 2);
    check('compare: most dangerous first with risk levels', array_column($la, 'risk_level') === ['deadly', 'moderate'] && $la[0]['id'] === $D);
    check('compare: NULL morphology comes back as null', $la[0]['cap_features'] === null && $la[0]['gill_pore_features'] === null
        && $la[0]['stipe_volva_features'] === null && $la[0]['spore_print_color'] === null);
    check('compare: filled morphology is kept', $la[1]['cap_features'] === 'Gri şapka' && $la[1]['gill_pore_features'] === 'Beyaz lamel');
    check('compare: carries distinguishing features and edibility', $la[0]['distinguishing_features'] === 'Halka var' && $la[0]['edibility'] === 'deadly');
    check('compare: taxon without look-alikes -> empty', lookalikes_of($pdo, $B) === [] && lookalikes_of($pdo, $D) === []);

    $col = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taxa' AND COLUMN_NAME IN ('image_path', 'image_credit')")->fetchAll(PDO::FETCH_COLUMN);
    sort($col);
    check('db: taxa has image_path and image_credit', $col === ['image_credit', 'image_path']);
    $files = $pdo->query("SELECT image_path FROM taxa WHERE image_path IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
    check('db: every stored image_path is trusted and the file exists', $files !== [] && array_reduce($files, static fn($c, $f) => $c && taxon_image_path($f) === $f && is_file(__DIR__ . '/../' . $f), true));

    $pdo->rollBack();
    $left = $pdo->prepare('SELECT COUNT(*) FROM taxa WHERE scientific_name LIKE ?');
    $left->execute([$tag . '%']);
    check('db: taxa fixtures rolled back', (int)$left->fetchColumn() === 0);
}

exit($fails ? 1 : 0);
