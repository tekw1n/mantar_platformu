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

// --- 3D morphology parameters (pure) ---
$mp = static fn(?string $cap = null, ?string $gill = null, ?string $stipe = null): array => taxon_morph_params(
    ['cap_features' => $cap, 'gill_pore_features' => $gill, 'stipe_volva_features' => $stipe]);
check('morph: missing data -> neutral flat defaults (flat keys kept)', array_intersect_key($mp(), array_flip(['capColor', 'capShape', 'hymenophoreType', 'stipeThickness', 'annulus', 'volva', 'hasData']))
    === ['capColor' => '#A89880', 'capShape' => 'convex', 'hymenophoreType' => 'unknown', 'stipeThickness' => 1.0, 'annulus' => false, 'volva' => false, 'hasData' => false]);
check('morph: whitespace-only counts as no data', $mp('  ', "\n", '')['hasData'] === false);
check('morph: any field -> hasData', $mp('Kırmızı şapka')['hasData'] === true);
check('morph: funnel', $mp('Turuncu, huni biçimli şapka')['capShape'] === 'funnel');
check('morph: umbonate', $mp('Şemsiye biçimli, ortada tümsek')['capShape'] === 'umbonate');
check('morph: honeycomb -> conical (beats "tümsekli")', $mp('Petek biçimli, çukurlu-tümsekli')['capShape'] === 'conical');
check('morph: flat', $mp('Beyaz, düz ya da hafif pullu şapka')['capShape'] === 'flat');
check('morph: unknown wording -> convex', $mp('Garip bir şapka')['capShape'] === 'convex');
check('morph: earliest colour wins', $mp('Parlak turuncu-kırmızı şapka')['capColor'] === '#D9822B' && $mp('Kırmızı, beyaz siğilli')['capColor'] === '#B03A2E');
check('morph: Turkish capital İ does not break matching', $mp(null, null, 'İnce sap')['stipeThickness'] === 0.6);
check('morph: gills', $mp(null, 'Lameller beyaz, serbest.')['hymenophoreType'] === 'gills');
check('morph: pores (negated gills ignored)', $mp(null, 'Altta lamel yok, gözenek var.')['hymenophoreType'] === 'pores');
check('morph: "lamel ve gözenek yok" -> unknown', $mp(null, 'Lamel ve gözenek yok; yüzey petek gibi.')['hymenophoreType'] === 'unknown');
check('morph: "gerçek lamel yok" -> unknown', $mp(null, 'Gerçek lamel yok; çatallı kıvrımlar.')['hymenophoreType'] === 'unknown');
check('morph: thick stem', $mp(null, null, 'Dolgun, fıçı biçimli sap')['stipeThickness'] === 1.4);
check('morph: thick volva does not thicken the stem', $mp(null, null, 'Sap sarı; dipte kalın volva.')['stipeThickness'] === 1.0);
check('morph: "ince damarlı" is not a thin stem', $mp(null, null, 'Sap ince damarlı')['stipeThickness'] === 1.0);
foreach (['Dolgun sap', 'İnce sap', 'kalın kalın dolgun ince', str_repeat('kalın ', 500), ''] as $txt) {
    $t = $mp(null, null, $txt)['stipeThickness'];
    check('morph: thickness within 0.4..1.6 for ' . mb_substr($txt, 0, 20), $t >= 0.4 && $t <= 1.6);
}
check('morph: annulus + volva', ($r = $mp(null, null, 'Sarkık beyaz halka; dipte torba biçimli volva.')) && $r['annulus'] && $r['volva']);
check('morph: "volva yok" -> no volva, annulus kept', ($r = $mp(null, null, 'Kısa beyaz sap, basit halka; volva yok.')) && $r['annulus'] && !$r['volva']);
check('morph: "halkasız" -> no annulus', !$mp(null, null, 'Halkasız sap')['annulus']);
check('morph: output uses a closed vocabulary only', (static function () use ($mp) {
    $r = $mp('<script>alert(1)</script> kırmızı', '"><img src=x>', "'; DROP TABLE taxa;--");
    return preg_match('/^#[0-9A-F]{6}$/', $r['capColor']) && in_array($r['capShape'], ['convex', 'flat', 'conical', 'funnel', 'umbonate'], true)
        && in_array($r['hymenophoreType'], ['gills', 'pores', 'unknown'], true);
})());
$gy = $mp('Beyin gibi kıvrımlı, kahve şapka', 'Lamel ve gözenek yok.', 'Kısa sap; şapka sapa serbest.');
check('morph: brain folds without gills or pores -> gyromitroid, pileus + stipe', $gy['fruitingBodyType'] === 'gyromitroid' && array_column($gy['parts'], 'id') === ['pileus', 'stipe']);
check('morph: folds WITH gills stay a gilled mushroom', $mp('Beyin gibi kıvrımlı şapka', 'Lameller beyaz.')['fruitingBodyType'] === 'agaricoid');
$te = $mp('Şapkasız, beyaz tek gövde', 'Lamel ve gözenek yok; beyaz sarkık dişler iner.', 'Belirgin sap yok, halka yok, volva yok.');
check('morph: hanging teeth without a cap -> hydnoid, body + spines, no cap or stalk', $te['fruitingBodyType'] === 'hydnoid' && array_column($te['parts'], 'id') === ['body', 'spines']
    && !$te['cap']['present'] && !$te['stipe']['present']);
check('morph: a capped tooth fungus is not drawn as hydnoid', $mp('Krem, düzensiz şapka', 'Lamel ve gözenek yok; sarkık dişler iner.', 'Beyaz sap')['fruitingBodyType'] === 'agaricoid');
$os = $mp('Gri, istiridye biçimli şapka', 'Lameller sapa iner.', 'Sap kısa ve yanda.');
check('morph: oyster cap + side stalk (flat key stays "flat")', $os['cap']['shape'] === 'shell' && $os['capShape'] === 'flat' && $os['stipe']['position'] === 'lateral');
check('morph: stalk is central unless the text says otherwise', $mp(null, null, 'Sap dolgun, yandan bakınca düz')['stipe']['position'] === 'central' && $mp()['stipe']['position'] === 'central');
$defs = static fn(array $r): array => array_column($r['parts'], 'defaults', 'id');
check('morph: traits missing from the record are listed per part', $defs($mp('Şapka', 'Lameller.', 'Sap'))
    === ['pileus' => ['renk', 'biçim', 'kenar', 'yüzey'], 'lamellae' => ['renk', 'bağlanma'], 'stipe' => ['renk', 'biçim', 'kalınlık']]);
check('morph: recorded traits are not listed as assumed', $defs($mp('Kırmızı, kubbeli, pürüzsüz, dalgalı şapka', 'Lameller beyaz, serbest.', 'Beyaz, ince, silindirik sap'))
    === ['pileus' => [], 'lamellae' => [], 'stipe' => []]);

check('morph: a ring of unrecorded form is assumed, a recorded pendant ring is not', in_array('biçim', $defs($mp(null, null, 'Halkalı sap'))['annulus'], true)
    && !in_array('biçim', $defs($mp(null, null, 'Sarkık beyaz halka'))['annulus'], true));
check('morph: hostile input stays inside the closed vocabulary (type, shape, stalk, assumed traits)', (static function () use ($mp) {
    foreach (['<script>alert(1)</script> beyin istiridye yastık halka volva', "'; DROP TABLE taxa;-- lamel yok yanda"] as $x) {
        $r = $mp($x, $x, $x);
        if (!in_array($r['fruitingBodyType'], ['agaricoid', 'boletoid', 'chanterelloid', 'morchelloid', 'gyromitroid', 'hydnoid', 'hypogeous'], true)
            || !in_array($r['cap']['shape'], ['convex', 'flat', 'conical', 'funnel', 'umbonate', 'irregular', 'cushion', 'shell'], true)
            || !in_array($r['stipe']['position'], ['central', 'lateral'], true)
            || array_diff(array_merge(...array_column($r['parts'], 'defaults')), ['renk', 'biçim', 'kenar', 'yüzey', 'bağlanma', 'kalınlık'])) {
            return false;
        }
    }
    return true;
})());
// --- refined proportions (MORPH_BUILDS) ---
$full = ['cap_features' => 'Turuncu, çizgili şapka', 'gill_pore_features' => 'Lameller sarı, serbest.', 'stipe_volva_features' => 'Sap sarı, halkalı; dipte torba biçimli volva.'];
$built = static fn(array $p): array => array_keys(array_filter($p, static fn(mixed $v): bool => is_array($v) && isset($v['build'])));
check('build: a species with a row carries proportions on its parts', $built(taxon_morph_params(['scientific_name' => 'Amanita caesarea'] + $full)) === ['cap', 'hymenophore', 'stipe', 'annulusInfo', 'volvaInfo']);
check('build: any other species keeps the generic model', $built(taxon_morph_params(['scientific_name' => 'Fungus novus'] + $full)) === [] && $built(taxon_morph_params([])) === []);
check('build: proportions never add a part or a trait the record lacks', ($b = taxon_morph_params(['scientific_name' => 'Amanita caesarea'])) && $b['annulusInfo']['presence'] === 'unknown' && $b['volvaInfo']['presence'] === 'unknown');
check('build: a record edited to another body type drops the row', $built(taxon_morph_params(['scientific_name' => 'Morchella esculenta'] + $full)) === []
    && $built(taxon_morph_params(['scientific_name' => 'Morchella esculenta', 'cap_features' => 'Petek biçimli', 'stipe_volva_features' => 'Beyaz sap'])) === ['cap', 'stipe']);
$seed = (string)file_get_contents(__DIR__ . '/../database/seed.sql'); // a typo in a key would silently bring the generic model back
check('build: every row names a seeded species', array_filter(array_keys(MORPH_BUILDS), static fn(string $n): bool => !str_contains($seed, "'$n'")) === []);
check('build: girth points rise from 0 to 1 with positive radii', (static function (): bool {
    foreach (MORPH_BUILDS as $parts) {
        foreach (array_filter(array_column($parts, 'radii')) as $r) {
            $t = array_column($r, 0);
            $sorted = array_unique($t);
            sort($sorted);
            if ($t !== $sorted || (float)$t[0] !== 0.0 || (float)end($t) !== 1.0 || min(array_column($r, 1)) <= 0) {
                return false;
            }
        }
    }
    return true;
})());

$json = taxon_morph_json(['scientific_name' => '</script><b>', 'cap_features' => 'Kırmızı <b>&"\'', 'gill_pore_features' => null, 'stipe_volva_features' => null], sys_get_temp_dir());
check('morph json: valid JSON', is_array(json_decode($json, true)) && json_decode($json, true)['capColor'] === '#B03A2E');
check('morph json: no raw < > & or apostrophe', !preg_match("/[<>&']/", $json));
check('morph json: float printed cleanly', str_contains(taxon_morph_json(['stipe_volva_features' => 'Dolgun sap']), '"stipeThickness":1.4,'));
$mdir = sys_get_temp_dir() . '/mantar_models_' . getmypid();
mkdir($mdir);
check('glb: slug', taxon_slug('Amanita caesarea') === 'amanita-caesarea' && taxon_slug('../Evil X') === 'evil-x');
check('glb: missing file -> null (no speculative request)', taxon_glb_path('Amanita caesarea', $mdir) === null && json_decode(taxon_morph_json(['scientific_name' => 'Amanita caesarea'], $mdir), true)['glb'] === null);
// licence gate: a model file is served only with a complete manifest entry
$glb = "$mdir/amanita-caesarea.glb";
$entry = ['license' => 'CC-BY-4.0', 'author' => 'A', 'source' => 'https://example.org/m', 'verified_by' => 'M', 'date' => '2026-01-01'];
$manifest = static fn(array $e) => file_put_contents("$mdir/manifest.json", json_encode(['amanita-caesarea' => $e]));
touch($glb);
check('glb: a file without a manifest entry is not served', taxon_glb_path('Amanita caesarea', $mdir) === null);
$manifest($entry);
check('glb: licensed entry -> relative path', taxon_glb_path('Amanita caesarea', $mdir) === 'assets/models/amanita-caesarea.glb'
    && json_decode(taxon_morph_json(['scientific_name' => 'Amanita caesarea'], $mdir), true)['glb'] === 'assets/models/amanita-caesarea.glb');
foreach (['license' => ['CC-BY-NC-4.0', '', 'unknown'], 'author' => ['', '  ', ['x']], 'verified_by' => [''], 'source' => ['javascript:alert(1)', 'http://example.org/m', 'https://x/"><b>', '']] as $key => $bad) {
    foreach ($bad as $value) {
        $manifest([$key => $value] + $entry);
        check("glb: bad $key -> null (" . json_encode($value) . ')', taxon_glb_path('Amanita caesarea', $mdir) === null);
    }
}
$manifest($entry);
$f = fopen($glb, 'r+');
ftruncate($f, GLB_MAX_BYTES + 1);
fclose($f);
clearstatcache();
check('glb: oversize file -> null', taxon_glb_path('Amanita caesarea', $mdir) === null);
foreach (GLB_LICENSES as $licence => $deed) {
    $manifest(['license' => $licence] + $entry);
    file_put_contents($glb, 'x');
    clearstatcache();
    check("glb: $licence links its deed", (taxon_glb_info('Amanita caesarea', $mdir)['license_url'] ?? '') === $deed && str_starts_with($deed, 'https://creativecommons.org/'));
}
check('glb: empty name -> null', taxon_glb_path('', $mdir) === null);

// part labels of a binary glTF
$pack = static function (array $doc, int $version = 2): string {
    $j = str_pad((string)json_encode($doc), (int)ceil(strlen((string)json_encode($doc)) / 4) * 4);
    return 'glTF' . pack('VVV', $version, 20 + strlen($j), strlen($j)) . 'JSON' . $j;
};
$partsOf = static function (string $bytes) use ($glb): array {
    file_put_contents($glb, $bytes);
    clearstatcache();
    return glb_part_ids($glb);
};
$doc = ['nodes' => [['name' => 'part:pileus'], ['name' => 'part:stipe.001'], ['name' => 'Camera'], ['name' => ['x']]]];
check('glb parts: labelled nodes are read', $partsOf($pack($doc)) === ['pileus', 'stipe']);
check('glb parts: wrong version, magic, truncated or not JSON -> none', $partsOf($pack($doc, 1)) === [] && $partsOf('PK' . substr($pack($doc), 2)) === []
    && $partsOf(substr($pack($doc), 0, 40)) === [] && $partsOf('glTF' . pack('VVV', 2, 24, 4) . 'JSON{{{{') === [] && $partsOf('') === []);
unlink($glb);
unlink("$mdir/manifest.json");
rmdir($mdir);

// every model that ships must be licensed, unchanged since it was checked, and labelled
$mroot = __DIR__ . '/../assets/models';
$shipped = json_decode((string)file_get_contents("$mroot/manifest.json"), true);
$files = array_map(static fn(string $f): string => basename($f, '.glb'), glob("$mroot/*.glb") ?: []);
check('glb shipped: manifest and files match one to one', is_array($shipped) && array_diff($files, array_keys($shipped)) === [] && array_diff(array_keys($shipped), $files) === []);
foreach ($files as $slug) {
    $ids = glb_part_ids("$mroot/$slug.glb");
    check("glb shipped: $slug is licensed, unchanged and labelled", taxon_glb_info(str_replace('-', ' ', $slug), $mroot) !== null
        && hash_file('sha256', "$mroot/$slug.glb") === ($shipped[$slug]['sha256'] ?? null) && $ids !== [] && array_diff($ids, array_keys(MORPH_PARTS)) === []);
}

// --- danger label (pure): never reads as safe ---
$la = static fn(string ...$ed): array => array_map(static fn(string $x): array => ['edibility' => $x, 'scientific_name' => "Species $x"], $ed);
check('danger label: deadly and poisonous', taxon_danger_label('deadly', []) === ['danger', 'ÖLÜMCÜL ZEHİRLİ: yemeyin'] && taxon_danger_label('poisonous', []) === ['danger', 'ZEHİRLİ: yemeyin']);
check('danger label: edible names the deadly double even when a poisonous one is listed first', taxon_danger_label('edible', $la('poisonous', 'deadly')) === ['danger', 'Ölümcül zehirli benzeri var: Species deadly']);
check('danger label: edible with a poisonous double', taxon_danger_label('edible', $la('inedible', 'poisonous')) === ['danger', 'Zehirli benzeri var: Species poisonous']);
check('danger label: edible without a dangerous double still asks for an expert', taxon_danger_label('edible', []) === ['warning', 'Uzman onayı olmadan yemeyin'] && taxon_danger_label('edible', $la('inedible')) === taxon_danger_label('edible', []));
check('danger label: inedible', taxon_danger_label('inedible', []) === ['warning', 'Yenmez']);
foreach (['unknown', '', 'Edible', 'edible ', '"><script>'] as $bad) {
    check('danger label: ' . json_encode($bad) . ' reads as unknown', taxon_danger_label($bad, []) === ['warning', 'Yenilebilirliği bilinmiyor: yemeyin']);
}

// --- culinary card gate (pure) ---
$rt = static fn(array $o = []): array => $o + ['edibility' => 'edible', 'recipe_title' => 'Tava', 'recipe_notes' => 'Pişirin.'];
check('recipe: edible with both fields -> shown', taxon_can_show_recipe($rt()));
check('recipe: edible, title missing -> hidden', !taxon_can_show_recipe($rt(['recipe_title' => null])) && !taxon_can_show_recipe($rt(['recipe_title' => ''])));
check('recipe: edible, notes missing/blank -> hidden', !taxon_can_show_recipe($rt(['recipe_notes' => null])) && !taxon_can_show_recipe($rt(['recipe_notes' => " \n\t "])));
foreach (['inedible', 'poisonous', 'deadly', 'unknown', 'caution', null, ''] as $ed) {
    check('recipe: filled but edibility ' . json_encode($ed) . ' -> hidden', !taxon_can_show_recipe($rt(['edibility' => $ed])));
}
foreach (['Edible', 'EDIBLE', ' edible', 'edible ', "edible\n", 'edible\0'] as $ed) {
    check('recipe: edibility case/space manipulation ' . json_encode($ed) . ' -> hidden', !taxon_can_show_recipe($rt(['edibility' => $ed])));
}
check('recipe: missing edibility key -> hidden', !taxon_can_show_recipe(['recipe_title' => 'x', 'recipe_notes' => 'y']));
$evil = '<script>alert(1)</script><img src=x onerror=1>' . "\nsatır2 & \"q\"";
$html = nl2br(e($evil));
check('recipe: HTML in notes is escaped, newline kept as <br>', !str_contains($html, '<script') && !str_contains($html, '<img') && str_contains($html, '&lt;script&gt;') && str_contains($html, '<br'));
check('recipe: seed statements are guarded by edibility', (static function () {
    $sql = file_get_contents(__DIR__ . '/../database/seed.sql');
    preg_match_all("/^UPDATE taxa SET recipe_title.*?;\\n/ms", $sql, $m);
    return count($m[0]) >= 1 && array_reduce($m[0], static fn($c, $st) => $c && str_ends_with(rtrim($st), "AND edibility = 'edible';"), true);
})());
check('recipe: migration is idempotent-by-design (INFORMATION_SCHEMA + PREPARE)', (static function () {
    $sql = file_get_contents(__DIR__ . '/../database/migrations/20261125_add_taxa_recipe_fields.sql');
    return substr_count($sql, 'INFORMATION_SCHEMA.COLUMNS') === 2 && substr_count($sql, 'PREPARE stmt FROM') === 2;
})());

check('recipe photo: own file passes', recipe_image_path('assets/img/recipes/boletus-edulis.jpg') === 'assets/img/recipes/boletus-edulis.jpg');
foreach ([null, '', '../../etc/passwd', 'https://evil.example/x.jpg', 'assets/img/recipes/../x.jpg', 'assets/img/taxa/boletus-edulis.jpg', 'assets/img/recipes/a.php', "assets/img/recipes/a.jpg\n"] as $bad) {
    check('recipe photo: ' . json_encode($bad) . ' -> none', recipe_image_path($bad) === null);
}

check('recipe photo: a dish photo has only the credit', recipe_photo_caption(['recipe_image_subject' => null, 'recipe_image_credit' => 'A — CC0']) === 'Fotoğraf: A — CC0');
check('recipe photo: an ingredient photo is labelled', recipe_photo_caption(['recipe_image_subject' => 'Sultan mantarı', 'recipe_image_credit' => 'A — CC0']) === 'Malzeme: Sultan mantarı. Fotoğraf: A — CC0');

// --- look-alike section (pure): shared by the species and recipe pages ---
$lrow = ['id' => 9, 'scientific_name' => '<b>Evil</b>', 'common_name_tr' => '"x"', 'edibility' => 'deadly', 'risk_level' => 'deadly', 'distinguishing_features' => '<script>1</script>'];
check('look-alikes: an edible species without records still warns', str_contains(lookalikes_section(['id' => 1, 'edibility' => 'edible'], []), 'Kayıtlı benzer tür yok'));
check('look-alikes: a poisonous species without records needs no section', lookalikes_section(['id' => 1, 'edibility' => 'deadly'], []) === '');
$lhtml = lookalikes_section(['id' => 1, 'edibility' => 'edible'], [$lrow]);
check('look-alikes: deadly risk is an alert and links the comparison', str_contains($lhtml, 'role="alert"') && str_contains($lhtml, 'compare.php?a=1&amp;b=9') && !str_contains($lhtml, 'Kayıtlı benzer tür yok'));
check('look-alikes: record text is escaped', !str_contains($lhtml, '<script') && !str_contains($lhtml, '<b>'));

// --- structured anatomy (pure) ---
$an = static fn(?string $cap = null, ?string $gill = null, ?string $stipe = null, string $name = 'Test species'): array => taxon_morph_params(
    ['scientific_name' => $name, 'cap_features' => $cap, 'gill_pore_features' => $gill, 'stipe_volva_features' => $stipe]);
$ids = static fn(array $p): array => array_column($p['parts'], 'id');

$d = $an();
check('anatomy: flat keys keep their types', is_string($d['capColor']) && is_string($d['capShape']) && is_float($d['stipeThickness']) && is_bool($d['annulus']) && is_bool($d['volva']) && is_bool($d['hasData']));
check('anatomy: no data -> unknown veils and hymenophore, no fake parts', $d['annulusInfo']['presence'] === 'unknown' && $d['volvaInfo']['presence'] === 'unknown'
    && $d['hymenophore']['type'] === 'unknown' && $ids($d) === ['pileus', 'stipe']);

$ag = $an('Kırmızı şapka, kenarı çizgili', 'Lameller beyaz, serbest.', 'Beyaz sap, sarkık halka; dipte torba biçimli beyaz volva.');
check('anatomy: agaricoid with gills, free attachment', $ag['fruitingBodyType'] === 'agaricoid' && $ag['hymenophore']['type'] === 'gills' && $ag['hymenophore']['attachment'] === 'free');
check('anatomy: annulus + volva present, saccate form, parts listed in order', $ag['annulusInfo']['presence'] === 'present' && $ag['volvaInfo']['presence'] === 'present'
    && $ag['volvaInfo']['form'] === 'saccate' && $ids($ag) === ['pileus', 'lamellae', 'stipe', 'annulus', 'volva']);
check('anatomy: cap margin / colour', $ag['cap']['margin'] === 'striate' && $ag['cap']['color'] === '#B03A2E');
$veil = static fn(string $s): array => taxon_morph_params(['scientific_name' => 'X y', 'stipe_volva_features' => $s]);
check('anatomy: double / weak / default ring forms', $veil('Sap; hareketli çift halka.')['annulusInfo']['form'] === 'double'
    && $veil('İnce sap; zayıf halka kalıntısı.')['annulusInfo']['form'] === 'zone' && $veil('İnce sap, zayıf halka.')['annulusInfo']['form'] === 'zone'
    && $veil('Sarkık beyaz halka.')['annulusInfo']['form'] === 'membranous');
check('anatomy: volva rings on a bulb -> ringed, a sac stays saccate', $veil('dipte şişkin soğan biçimli taban, volva halkaları.')['volvaInfo']['form'] === 'ringed'
    && $veil('dipte torba biçimli volva.')['volvaInfo']['form'] === 'saccate');
check('anatomy: veil clauses keep their own text and colour', $ag['parts'][3]['text'] === 'Beyaz sap, sarkık halka' && $ag['volvaInfo']['color'] === '#EDE9DF');

$bo = $an('Kahverengi, yastık biçimli, nemli şapka', 'Altta lamel yok, gözenek var.', 'Dolgun, fıçı biçimli sap; üstte beyaz ağsı desen.');
check('anatomy: boletoid with pores (no lamellae part)', $bo['fruitingBodyType'] === 'boletoid' && $bo['hymenophore']['type'] === 'pores' && $ids($bo) === ['pileus', 'pores', 'stipe']);
check('anatomy: cushion cap, moist skin, clavate stalk; veils unknown, not absent', $bo['cap']['shape'] === 'cushion' && $bo['cap']['surface'] === 'moist'
    && $bo['stipe']['form'] === 'clavate' && $bo['annulusInfo']['presence'] === 'unknown' && $bo['volvaInfo']['presence'] === 'unknown');

$ch = $an('Yumurta sarısı-turuncu, huni biçimli, dalgalı kenarlı şapka', 'Gerçek lamel yok; sapa inen, çatallı, künt kıvrımlar.', 'Şapkayla aynı renkte, dolgun sap');
check('anatomy: chanterelloid with false gills decurrent', $ch['fruitingBodyType'] === 'chanterelloid' && $ch['hymenophore']['type'] === 'false_gills'
    && $ch['hymenophore']['attachment'] === 'decurrent' && $ch['cap']['shape'] === 'funnel' && $ch['cap']['margin'] === 'wavy' && $ids($ch) === ['pileus', 'false_gills', 'stipe']);
check('anatomy: false gills / stalk follow the cap colour when no colour word is given', $ch['hymenophore']['color'] === $ch['cap']['color'] && $ch['stipe']['color'] === $ch['cap']['color']);

$mo = $an('Petek biçimli, çukurlu-tümsekli; sarımsı-kahve, içi tamamen boş.', 'Lamel ve gözenek yok; yüzey petek gibi.', 'Beyaz-krem, içi boş sap; şapka sapa kenardan tamamen yapışık.');
check('anatomy: morchelloid = alveoli + hollow stipe, no pileus/lamellae', $mo['fruitingBodyType'] === 'morchelloid' && $mo['hymenophore']['type'] === 'alveoli'
    && $mo['stipe']['form'] === 'hollow' && $ids($mo) === ['alveoli', 'stipe']);

$hy = $an('Toprak altı (hipojen) mantar; yuvarlak, yumru biçimli.', 'Lamel yok; içi etli, ince damarlı (gleba).', 'Sap yok.');
check('anatomy: hypogeous = peridium + gleba only, no standard cap / stalk', $hy['fruitingBodyType'] === 'hypogeous' && $hy['cap']['present'] === false
    && $hy['stipe']['present'] === false && $hy['hymenophore']['type'] === 'gleba' && $ids($hy) === ['peridium', 'gleba']);

$neg = $an('Beyaz şapka', 'Lameller beyaz', 'Kısa sap, halkasız; volva yok.');
check('anatomy: explicit absence -> absent, and absent never makes a part', $neg['annulusInfo']['presence'] === 'absent' && $neg['volvaInfo']['presence'] === 'absent'
    && !in_array('annulus', $ids($neg), true) && !in_array('volva', $ids($neg), true));
check('anatomy: stalk-less taxon never gets annulus / volva parts', !array_intersect(['stipe', 'annulus', 'volva'], $ids($an('Toprak altı mantar', null, 'Sap yok; halkalı volva'))));
check('anatomy: warts / scales -> scaly skin; "no veil remnants" is not scaly', $an('Kırmızı şapka, beyaz siğil benzeri örtü kalıntıları')['cap']['surface'] === 'scaly'
    && $an('Pürüzsüz, beyaz örtü kalıntısı yok ya da az')['cap']['surface'] === 'smooth');
check('anatomy: irregular brain-like cap', $an('Beyin gibi kıvrımlı şapka')['cap']['shape'] === 'irregular');
check('anatomy: every part id is a standard id with a Turkish label', (static function () use ($ag, $bo, $ch, $mo, $hy) {
    foreach ([$ag, $bo, $ch, $mo, $hy] as $p) {
        foreach ($p['parts'] as $part) {
            if (!isset(MORPH_PARTS[$part['id']]) || $part['label'] !== MORPH_PARTS[$part['id']] || !preg_match('/^[a-z_]+$/', $part['id'])) {
                return false;
            }
        }
    }
    return true;
})());
check('anatomy: GLB naming contract is part:<id> for every standard id', array_reduce(array_keys(MORPH_PARTS), static fn($c, $id) => $c && preg_match('/^part:[a-z_]+$/', 'part:' . $id), true));
check('anatomy: seed is deterministic per scientific name', $an(null, null, null, 'Amanita caesarea')['seed'] === $an('x', 'y', 'z', 'Amanita caesarea')['seed']
    && $an(null, null, null, 'Amanita caesarea')['seed'] !== $an(null, null, null, 'Boletus edulis')['seed'] && $d['seed'] >= 0);
check('anatomy: closed vocabulary for structured enums', (static function () use ($an) {
    $p = $an('<script>x</script> huni tümsek', '"><b>', "'; DROP--");
    return in_array($p['cap']['shape'], ['convex', 'flat', 'conical', 'funnel', 'umbonate', 'cushion', 'irregular'], true)
        && in_array($p['cap']['surface'], ['smooth', 'scaly', 'fibrous', 'pruinose', 'moist'], true)
        && in_array($p['cap']['margin'], ['regular', 'smooth', 'striate', 'wavy', 'incurved', 'irregular'], true)
        && in_array($p['hymenophore']['type'], ['gills', 'pores', 'false_gills', 'alveoli', 'spines', 'gleba', 'unknown'], true)
        && in_array($p['hymenophore']['attachment'], ['free', 'adnexed', 'adnate', 'decurrent', 'unknown'], true)
        && in_array($p['stipe']['form'], ['cylindrical', 'clavate', 'fusiform', 'bulbous', 'tapering', 'stout', 'hollow'], true)
        && in_array($p['volvaInfo']['form'], ['saccate', 'cup-shaped', 'lobed', 'irregular', 'ringed'], true)
        && preg_match('/^#[0-9A-F]{6}$/', $p['stipe']['color'] . '') && in_array($p['fruitingBodyType'], ['agaricoid', 'boletoid', 'chanterelloid', 'morchelloid', 'hydnoid', 'hypogeous'], true);
})());
$aj = taxon_morph_json(['scientific_name' => 'X y', 'cap_features' => 'Şapka <script>alert(1)</script> & "q" \'a\'', 'gill_pore_features' => 'Lameller serbest', 'stipe_volva_features' => 'Sap'], sys_get_temp_dir());
$ad = json_decode($aj, true);
check('anatomy json: valid, nested, text kept verbatim', is_array($ad) && $ad['parts'][0]['text'] === 'Şapka <script>alert(1)</script> & "q" \'a\'' && $ad['hymenophore']['type'] === 'gills');
check('anatomy json: no raw < > & or apostrophe anywhere (safe in a data attribute)', !preg_match("/[<>&']/", $aj));

// --- Günün Mantarı ---
$list = [['id' => 1], ['id' => 2], ['id' => 3]];
$tz   = new DateTimeZone('Europe/Istanbul');
$types = static fn(array $rows): array => array_map(static fn(array $g): array => array_column($g, 'scientific_name'), taxa_grouped($rows));
$row = static fn(string $n, string $cap, string $gill): array => ['scientific_name' => $n, 'cap_features' => $cap, 'gill_pore_features' => $gill, 'stipe_volva_features' => ''];
check('groups: fixed order, empty groups left out', $types([$row('P', '', 'Gözenek var'), $row('G', '', 'Sık lamel')]) === ['agaricoid' => ['G'], 'boletoid' => ['P']]);
check('groups: every viewer type has a group', array_keys($types([$row('H', 'Toprak altı', ''), $row('M', 'Petek yüzey', '')])) === ['morchelloid', 'hypogeous']);
check('groups: nothing in, nothing out', taxa_grouped([]) === []);
check('edibility mark: known', edibility_mark('deadly') === '<span class="edib edib--deadly">Ölümcül zehirli</span>');
check('edibility mark: junk reads as unknown, never safer', edibility_mark('"><script>') === '<span class="edib edib--unknown">Bilinmiyor</span>');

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
// Visual fidelity: literal seed.sql strings, no DB.
$vf = static fn(string $cap, string $stipe = ''): array => taxon_morph_params(['cap_features' => $cap, 'stipe_volva_features' => $stipe]);
$gy = $vf('Beyin gibi kıvrımlı, kırmızımsı-kahve şapka.');
check('fidelity: "-ish" compound blends, flat capColor unchanged', $gy['cap']['color'] === '#8D4A33' && $gy['capColor'] === '#B03A2E' && $gy['cap']['pattern'] === 'brain');
check('fidelity: "X ile Y arası" blends', $vf('Zeytin yeşili ile sarımsı arası, ortası koyu.')['cap']['color'] === '#948E3F');
check('fidelity: bal-kahve and sarısı-kahve differ', $vf('Küçük, bal-kahve şapka.')['cap']['color'] !== $vf('Bal sarısı-kahve şapka.')['cap']['color']);
check('fidelity: no blend across clauses', morph_blend('gençken pembe, olgunken çikolata kahvesi', '#000000') === '#C99A8E');
check('fidelity: negated veil -> null, warts -> white', $vf('Genelde pürüzsüz, beyaz örtü kalıntısı yok ya da az.')['cap']['veil'] === null
    && $vf('Kırmızı şapka, üzerinde beyaz siğil benzeri örtü kalıntıları.')['cap']['veil'] === '#EDE9DF');
$la = $vf('Turuncu, eş merkezli halkalı, huni biçimli şapka.', 'Kısa, içi boşalan, turuncu sap; üzerinde çukurcuklar.');
check('fidelity: zonate cap rings are not an annulus', $la['cap']['pattern'] === 'zonate' && $la['annulus'] === false && $la['stipe']['pattern'] === 'pitted');
check('fidelity: scale patterns', $vf('iri pullu')['cap']['pattern'] === 'coarse' && $vf('ortada koyu pullar')['cap']['pattern'] === 'central' && $vf('hafif pullu')['cap']['pattern'] === 'light' && $vf('pulsuz')['cap']['pattern'] === 'none');
check('fidelity: stalk patterns', $vf('', 'üstte beyaz ağsı desen')['stipe']['pattern'] === 'reticulate' && $vf('', 'Uzun, yılan derisi desenli sap')['stipe']['pattern'] === 'snakeskin');
check('fidelity: keyword traps', $vf('çanak biçimli')['cap']['shape'] !== 'conical' && $vf('çan şeklinde')['cap']['shape'] === 'conical'
    && $vf('pulsuz')['cap']['surface'] === 'smooth' && $vf('yapışık')['cap']['surface'] !== 'moist' && !$vf('', 'sap kesilince sararır')['volva']);
check('fidelity: yüzük / etek / kese', $vf('', 'Sapta yüzük var')['annulus'] && $vf('', 'Sarkık etek')['annulus'] && $vf('', 'Dipte kese')['volva'] && !$vf('', 'yüzük yok')['annulus']);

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

    $rc = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taxa' AND COLUMN_NAME IN ('recipe_title', 'recipe_notes')")->fetchAll(PDO::FETCH_COLUMN);
    sort($rc);
    check('db: taxa has recipe_title and recipe_notes', $rc === ['recipe_notes', 'recipe_title']);
    $withRecipe = $pdo->query("SELECT edibility, recipe_title, recipe_notes FROM taxa WHERE recipe_title IS NOT NULL OR recipe_notes IS NOT NULL")->fetchAll();
    check('db: recipes exist and only on edible taxa', $withRecipe !== [] && array_reduce($withRecipe, static fn($c, $r) => $c && $r['edibility'] === 'edible', true));
    check('db: stored recipes are plain text (no HTML tags) and pass the gate', array_reduce($withRecipe, static fn($c, $r) => $c && $r['recipe_notes'] === strip_tags($r['recipe_notes'])
        && $r['recipe_title'] === strip_tags($r['recipe_title']) && taxon_can_show_recipe($r), true));
    check('db: no deadly/poisonous taxon carries recipe data', (int)$pdo->query("SELECT COUNT(*) FROM taxa WHERE edibility <> 'edible' AND (recipe_title IS NOT NULL OR recipe_notes IS NOT NULL)")->fetchColumn() === 0);
    $photos = $pdo->query('SELECT scientific_name, edibility, recipe_image_path, recipe_image_credit FROM taxa WHERE recipe_image_path IS NOT NULL')->fetchAll();
    check('db: every recipe photo is trusted, exists, is credited and belongs to an edible taxon', array_reduce($photos, static fn($c, $r) => $c && $r['edibility'] === 'edible'
        && recipe_image_path($r['recipe_image_path']) === 'assets/img/recipes/' . taxon_slug($r['scientific_name']) . '.jpg' && is_file(__DIR__ . '/../' . $r['recipe_image_path'])
        && str_ends_with((string)$r['recipe_image_credit'], ' — Wikimedia Commons'), true));
    // No open-licence photo of the cooked dish exists for these three, so an unlabelled photo would mislead.
    check('db: ingredient photos are labelled', (int)$pdo->query("SELECT COUNT(*) FROM taxa WHERE scientific_name IN ('Amanita caesarea', 'Agaricus campestris', 'Terfezia boudieri') AND recipe_image_path IS NOT NULL AND COALESCE(recipe_image_subject, '') = ''")->fetchColumn() === 0);
    check('db: the field mushroom recipe does not accept white gills', (int)$pdo->query("SELECT COUNT(*) FROM taxa WHERE scientific_name = 'Agaricus campestris' AND recipe_notes LIKE '%Yalnızca beyaz%'")->fetchColumn() === 0);
    check('db: raw-eating warning present for Morchella and Armillaria', (static function () use ($pdo) {
        $st = $pdo->query("SELECT recipe_notes FROM taxa WHERE scientific_name IN ('Morchella esculenta', 'Armillaria mellea')")->fetchAll(PDO::FETCH_COLUMN);
        return count($st) === 2 && array_reduce($st, static fn($c, $n) => $c && mb_stripos($n, 'çiğ') !== false && mb_stripos($n, 'pişir') !== false, true);
    })());

    $rowOf = static function (string $name) use ($pdo): array {
        $st = $pdo->prepare('SELECT * FROM taxa WHERE scientific_name = ?');
        $st->execute([$name]);
        return taxon_morph_params($st->fetch() ?: []);
    };
    $cc = $rowOf('Amanita caesarea');
    check('db anatomy: Amanita caesarea = agaricoid, free gills, annulus + saccate volva, orange cap', $cc['fruitingBodyType'] === 'agaricoid' && $cc['hymenophore']['attachment'] === 'free'
        && $cc['annulusInfo']['presence'] === 'present' && $cc['volvaInfo']['form'] === 'saccate' && $cc['cap']['color'] === '#D9822B'
        && array_column($cc['parts'], 'id') === ['pileus', 'lamellae', 'stipe', 'annulus', 'volva']);
    $be = $rowOf('Boletus edulis');
    check('db anatomy: Boletus edulis = boletoid with pores', $be['fruitingBodyType'] === 'boletoid' && $be['hymenophore']['type'] === 'pores' && !in_array('lamellae', array_column($be['parts'], 'id'), true));
    $ca = $rowOf('Cantharellus cibarius');
    check('db anatomy: Cantharellus cibarius = chanterelloid, false gills, funnel cap', $ca['fruitingBodyType'] === 'chanterelloid' && $ca['hymenophore']['type'] === 'false_gills' && $ca['cap']['shape'] === 'funnel');
    $mc = $rowOf('Morchella esculenta');
    check('db anatomy: Morchella esculenta = morchelloid, alveoli + hollow stipe', $mc['fruitingBodyType'] === 'morchelloid' && $mc['hymenophore']['type'] === 'alveoli'
        && $mc['stipe']['form'] === 'hollow' && array_column($mc['parts'], 'id') === ['alveoli', 'stipe']);
    $tb = $rowOf('Terfezia boudieri');
    check('db anatomy: Terfezia boudieri = hypogeous: no standard cap, stalk or lamellae', $tb['fruitingBodyType'] === 'hypogeous' && !$tb['cap']['present'] && !$tb['stipe']['present']
        && array_column($tb['parts'], 'id') === ['peridium', 'gleba']);
    $po = $rowOf('Pleurotus ostreatus');
    check('db anatomy: Pleurotus ostreatus = shell cap on a side stalk', $po['cap']['shape'] === 'shell' && $po['stipe']['position'] === 'lateral');
    $ge = $rowOf('Gyromitra esculenta');
    check('db anatomy: Gyromitra esculenta = gyromitroid, not a gilled mushroom or morel', $ge['fruitingBodyType'] === 'gyromitroid' && array_column($ge['parts'], 'id') === ['pileus', 'stipe']);
    $trait = static function (string $name) use ($rowOf): array {
        $p = $rowOf($name);
        return [$p['fruitingBodyType'], $p['hymenophore']['type'], $p['annulusInfo']['presence'], $p['volvaInfo']['presence'], isset($p['cap']['build'])];
    };
    foreach (['Agaricus bisporus' => ['agaricoid', 'gills', 'present'], 'Lentinula edodes' => ['agaricoid', 'gills', 'absent'], 'Hericium erinaceus' => ['hydnoid', 'spines', 'absent'],
        'Cyclocybe aegerita' => ['agaricoid', 'gills', 'present'], 'Flammulina filiformis' => ['agaricoid', 'gills', 'absent']] as $name => $want) {
        check("db anatomy: $name is read as recorded and has its own model", $trait($name) === [...$want, 'absent', true]);
    }
    $doubles = $pdo->query("SELECT CONCAT(a.scientific_name, ' > ', b.scientific_name) FROM lookalikes l JOIN taxa a ON a.id = l.taxon_id JOIN taxa b ON b.id = l.lookalike_taxon_id WHERE l.risk_level IN ('deadly', 'high')")->fetchAll(PDO::FETCH_COLUMN);
    check('db: cultivated species warn about their dangerous doubles', array_diff(['Agaricus bisporus > Amanita phalloides', 'Agaricus bisporus > Agaricus xanthodermus', 'Lentinula edodes > Galerina marginata',
        'Cyclocybe aegerita > Galerina marginata', 'Flammulina filiformis > Galerina marginata', 'Pleurotus ostreatus > Omphalotus olearius'], $doubles) === []);
    check('db anatomy: Terfezia skin colour comes from its cap text', $tb['cap']['color'] !== '#A89880');
    check('db anatomy: Terfezia surface is listed as assumed (no invented warts)', in_array('yüzey', array_column($tb['parts'], 'defaults', 'id')['peridium'], true));
    check('db anatomy: every real taxon yields only standard part ids and a valid type', (static function () use ($pdo) {
        foreach ($pdo->query('SELECT * FROM taxa')->fetchAll() as $t) {
            $p = taxon_morph_params($t);
            if (!$p['parts'] || array_diff(array_column($p['parts'], 'id'), array_keys(MORPH_PARTS))) {
                return false;
            }
        }
        return true;
    })());

    $pdo->rollBack();
    $left = $pdo->prepare('SELECT COUNT(*) FROM taxa WHERE scientific_name LIKE ?');
    $left->execute([$tag . '%']);
    check('db: taxa fixtures rolled back', (int)$left->fetchColumn() === 0);
}

exit($fails ? 1 : 0);
