<?php
declare(strict_types=1);

const EDIBILITY = [
    'edible'    => 'Yenilebilir',
    'inedible'  => 'Yenmez',
    'poisonous' => 'Zehirli',
    'deadly'    => 'Ölümcül zehirli',
    'unknown'   => 'Bilinmiyor',
];
const EDIBILITY_BADGE = [
    'edible'    => 'badge--verified',
    'inedible'  => 'badge--role',
    'poisonous' => 'badge--unverified',
    'deadly'    => 'badge--danger',
    'unknown'   => 'badge--role',
];
// field-guide groups by spore-bearing surface: taxon_morph_params()['fruitingBodyType'] => [heading, how to recognise it]
const TAXON_GROUPS = [
    'agaricoid'     => ['Lamelliler', 'Şapkanın altında saptan kenara uzanan ince yapraklar (lameller) bulunur.'],
    'boletoid'      => ['Gözenekliler', 'Şapkanın altı yaprak değil, küçük deliklerden oluşan sünger gibi bir tabakadır.'],
    'chanterelloid' => ['Yalancı lamelliler', 'Alttaki damarlar ayrı yapraklar değildir; şapka etinin kıvrımlarıdır.'],
    'morchelloid'   => ['Kuzugöbekleri', 'Sporlar petek gibi çukurlardan oluşan dış yüzeyde oluşur.'],
    'gyromitroid'   => ['Beyin biçimliler', 'Şapka beyin gibi kıvrımlıdır; lamel ve gözenek yoktur.'],
    'hydnoid'       => ['Dişliler', 'Lamel ve gözenek yoktur; sporlar aşağı sarkan dişlerin yüzeyinde oluşur.'],
    'hypogeous'     => ['Toprak altı mantarları', 'Meyve gövdesi toprağın altında gelişir; sap ve şapka yoktur.'],
];

/** Catalogue rows by group, in TAXON_GROUPS order; empty groups are left out. */
function taxa_grouped(array $taxa): array
{
    $groups = array_fill_keys(array_keys(TAXON_GROUPS), []);
    foreach ($taxa as $t) {
        $groups[taxon_morph_params($t)['fruitingBodyType']][] = $t;
    }
    return array_filter($groups);
}

/** Edibility as words with a mark. Unknown keys read as "unknown", never as anything safer. */
function edibility_mark(string $key): string
{
    $key = isset(EDIBILITY[$key]) ? $key : 'unknown';
    return '<span class="edib edib--' . $key . '">' . htmlspecialchars(EDIBILITY[$key], ENT_QUOTES, 'UTF-8') . '</span>';
}

/**
 * Warning shown beside the 3D model and on cards: [css modifier, text]. $lookalikes are lookalikes_of() rows, most dangerous first.
 * There is no "safe" outcome: an edible species names its dangerous double or asks for an expert. Unknown keys read as "unknown".
 */
function taxon_danger_label(string $edibility, array $lookalikes): array
{
    if ($edibility === 'edible') {
        foreach (['deadly' => 'Ölümcül zehirli', 'poisonous' => 'Zehirli'] as $level => $word) {
            foreach ($lookalikes as $l) {
                if ($l['edibility'] === $level) {
                    return ['danger', "$word benzeri var: " . $l['scientific_name']];
                }
            }
        }
        return ['warning', 'Uzman onayı olmadan yemeyin'];
    }
    return match ($edibility) {
        'deadly'    => ['danger', 'ÖLÜMCÜL ZEHİRLİ: yemeyin'],
        'poisonous' => ['danger', 'ZEHİRLİ: yemeyin'],
        'inedible'  => ['warning', 'Yenmez'],
        default     => ['warning', 'Yenilebilirliği bilinmiyor: yemeyin'],
    };
}

const RISK_LEVELS = ['deadly' => 'Ölümcül', 'high' => 'Yüksek', 'moderate' => 'Orta', 'low' => 'Düşük'];
const SEASONS = ['spring' => 'İlkbahar', 'summer' => 'Yaz', 'autumn' => 'Sonbahar', 'winter' => 'Kış'];

/** "summer,autumn" (MySQL SET) -> "Yaz, Sonbahar". */
function seasons_label(string $set): string
{
    $out = [];
    foreach (explode(',', $set) as $s) {
        $out[] = SEASONS[$s] ?? $s;
    }
    return implode(', ', $out);
}

/**
 * Validate catalogue GET filters (trust boundary). Returns [where SQL ('' = none), params, active values for the form].
 * Malformed habitat_id / season / edibility are ignored. Only constant SQL fragments are emitted; every value is bound.
 */
function taxa_filters(array $get): array
{
    $s = static fn(string $k): string => is_string($get[$k] ?? null) ? trim($get[$k]) : '';
    $q    = $s('q');
    $edib = array_key_exists($s('edibility'), EDIBILITY) ? $s('edibility') : '';
    $fam  = $s('family');
    $hid  = filter_var($s('habitat_id'), FILTER_VALIDATE_INT);
    $hid  = ($hid !== false && $hid > 0) ? $hid : 0;
    $season = array_key_exists($s('season'), SEASONS) ? $s('season') : '';

    $where  = [];
    $params = [];
    if ($q !== '') {
        // Escape LIKE wildcards so user input matches literally.
        $like     = '%' . addcslashes($q, '\\%_') . '%';
        $where[]  = '(t.scientific_name LIKE ? OR t.common_name_tr LIKE ?)';
        array_push($params, $like, $like);
    }
    if ($edib !== '') {
        $where[]  = 't.edibility = ?';
        $params[] = $edib;
    }
    if ($fam !== '') {
        $where[]  = 't.family = ?';
        $params[] = $fam;
    }
    if ($hid !== 0 || $season !== '') {
        // One EXISTS on one species_habitats row: "habitat X in autumn" means autumn *in X*, and a taxon never repeats.
        $cond = ['sh.taxon_id = t.id'];
        if ($hid !== 0) {
            $cond[]   = 'sh.habitat_id = ?';
            $params[] = $hid;
        }
        if ($season !== '') {
            $cond[]   = 'FIND_IN_SET(?, sh.seasons) > 0';
            $params[] = $season;
        }
        $where[] = 'EXISTS (SELECT 1 FROM species_habitats sh WHERE ' . implode(' AND ', $cond) . ')';
    }
    return [implode(' AND ', $where), $params, ['q' => $q, 'edibility' => $edib, 'family' => $fam, 'habitat_id' => $hid, 'season' => $season]];
}

/** Catalogue SELECT for a WHERE from taxa_filters(). */
function taxa_sql(string $where): string
{
    return 'SELECT t.id, t.scientific_name, t.common_name_tr, t.family, t.edibility, t.image_path,
                   t.cap_features, t.gill_pore_features, t.stipe_volva_features,
                   EXISTS (SELECT 1 FROM lookalikes l WHERE l.taxon_id = t.id AND l.risk_level = \'deadly\') AS has_deadly
            FROM taxa t' . ($where !== '' ? ' WHERE ' . $where : '') . ' ORDER BY t.scientific_name';
}

/**
 * Look-alikes of a taxon (directional: taxon -> imposters), most dangerous first, with the morphology
 * columns needed to compare them side by side. Morphology fields may be NULL.
 */
function lookalikes_of(PDO $pdo, int $taxonId): array
{
    $st = $pdo->prepare(
        'SELECT x.id, x.scientific_name, x.common_name_tr, x.edibility, x.cap_features, x.gill_pore_features,
                x.stipe_volva_features, x.spore_print_color, l.distinguishing_features, l.risk_level
         FROM lookalikes l JOIN taxa x ON x.id = l.lookalike_taxon_id
         WHERE l.taxon_id = ?
         ORDER BY FIELD(l.risk_level, \'deadly\', \'high\', \'moderate\', \'low\'), x.scientific_name'
    );
    $st->execute([$taxonId]);
    return $st->fetchAll();
}

/**
 * "Tehlikeli benzer türler" section for the species and recipe pages (escaped HTML). An edible species always gets it, even
 * without records: silence would read as "nothing to confuse it with".
 */
function lookalikes_section(array $taxon, array $lookalikes): string
{
    if (!$lookalikes && $taxon['edibility'] !== 'edible') {
        return '';
    }
    ob_start();
    ?>
<section aria-labelledby="lookalike-h" class="lookalikes" id="uyari">
    <h2 id="lookalike-h">Tehlikeli benzer türler</h2>
    <?php if (!$lookalikes): ?>
        <div class="lookalike" role="alert">
            <h3>Kayıtlı benzer tür yok</h3>
            <p>Bu tür için kayıtlı benzer tür yok. Bu, karışabilecek zehirli tür olmadığı anlamına gelmez; kesin tanı için bir uzmana danışın.</p>
        </div>
    <?php endif; ?>
    <?php foreach ($lookalikes as $l): ?>
        <article class="lookalike" role="<?= $l['risk_level'] === 'deadly' ? 'alert' : 'note' ?>">
            <h3>
                <a href="<?= e(BASE_URL) ?>/taxon_detail.php?id=<?= (int)$l['id'] ?>"><span class="taxon-scientific-name"><?= e($l['scientific_name']) ?></span></a>
                <?php if ($l['common_name_tr']): ?>(<?= e($l['common_name_tr']) ?>)<?php endif; ?>
            </h3>
            <p>
                <span class="badge badge--danger">Risk: <?= e(RISK_LEVELS[$l['risk_level']]) ?></span>
                <span class="badge badge--role"><?= e(EDIBILITY[$l['edibility']]) ?></span>
            </p>
            <p><strong>Ayırt edici özellikler:</strong> <?= e($l['distinguishing_features']) ?></p>
            <p><a href="<?= e(BASE_URL) ?>/compare.php?a=<?= (int)$taxon['id'] ?>&amp;b=<?= (int)$l['id'] ?>">Yan yana karşılaştır &rarr;</a></p>
        </article>
    <?php endforeach; ?>
</section>
    <?php
    return (string)ob_get_clean();
}

/**
 * Validate taxon form input (trust boundary). Returns [clean row, field => message errors].
 * Empty optional fields become null. Edibility is never derived from GBIF or any other source.
 */
function validate_taxon(array $in): array
{
    $v   = static fn(string $k): string => trim((string)($in[$k] ?? ''));
    $err = [];
    $row = [];

    $row['scientific_name'] = $v('scientific_name');
    if (!preg_match('/^[A-Z][a-z-]+( [a-z×-]+){1,3}$/u', $row['scientific_name']) || strlen($row['scientific_name']) > 190) {
        $err['scientific_name'] = 'Bilimsel ad "Cins tür" biçiminde olmalı (ör. Boletus edulis).';
    }

    foreach (['common_name_tr' => 190, 'family' => 100, 'spore_print_color' => 100] as $k => $max) {
        $row[$k] = $v($k) === '' ? null : $v($k);
        if ($row[$k] !== null && mb_strlen($row[$k]) > $max) {
            $err[$k] = "En fazla $max karakter.";
        }
    }
    foreach (['cap_features', 'gill_pore_features', 'stipe_volva_features', 'description'] as $k) {
        $row[$k] = $v($k) === '' ? null : $v($k);
        if ($row[$k] !== null && mb_strlen($row[$k]) > 5000) {
            $err[$k] = 'En fazla 5000 karakter.';
        }
    }

    $row['edibility'] = $v('edibility');
    if (!array_key_exists($row['edibility'], EDIBILITY)) {
        $err['edibility'] = 'Geçersiz yenilebilirlik değeri.';
    }

    $key = $v('gbif_usage_key');
    if ($key === '') {
        $row['gbif_usage_key'] = null;
    } elseif (!ctype_digit($key) || strlen($key) > 18) {
        $err['gbif_usage_key'] = 'GBIF anahtarı sayı olmalı.';
    } else {
        $row['gbif_usage_key'] = (int)$key;
    }
    return [$row, $err];
}

/** Reduce a GBIF species/match JSON body to the fields we store; null if no usable match. */
function gbif_parse(mixed $j): ?array
{
    if (!is_array($j) || ($j['matchType'] ?? 'NONE') === 'NONE' || !isset($j['usageKey']) || !is_int($j['usageKey'])) {
        return null;
    }
    return [
        'gbif_usage_key'  => $j['usageKey'],
        'scientific_name' => is_string($j['canonicalName'] ?? null) ? $j['canonicalName'] : null,
        'family'          => is_string($j['family'] ?? null) ? $j['family'] : null,
        'match_type'      => (string)($j['matchType'] ?? ''),
        'status'          => (string)($j['status'] ?? ''),
    ];
}

/** Query GBIF species/match. Returns ['ok'=>bool, 'data'=>?array, 'error'=>?string]. Never throws. */
function gbif_match(string $name): array
{
    $url = 'https://api.gbif.org/v1/species/match?' . http_build_query(['name' => $name, 'kingdom' => 'Fungi']);
    $ch  = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($body === false || $code !== 200) {
        return ['ok' => false, 'data' => null, 'error' => 'GBIF erişilemedi. Alanları elle doldurabilirsin.'];
    }
    $data = gbif_parse(json_decode($body, true));
    return $data === null
        ? ['ok' => false, 'data' => null, 'error' => 'GBIF bu ad için eşleşme bulamadı. Alanları elle doldurabilirsin.']
        : ['ok' => true, 'data' => $data, 'error' => null];
}

const TAXON_PLACEHOLDER = 'assets/img/taxa/placeholder.svg';

/** Site-relative image path for a taxon: only our own assets/img/taxa/<slug>.jpg is trusted, anything else -> placeholder. */
function taxon_image_path(?string $path): string
{
    return ($path !== null && preg_match('#^assets/img/taxa/[a-z0-9-]+\.jpg\z#', $path)) ? $path : TAXON_PLACEHOLDER;
}

/** Site-relative dish photo: only our own assets/img/recipes/<slug>.jpg is trusted, anything else -> null (no photo is shown). */
function recipe_image_path(?string $path): ?string
{
    return ($path !== null && preg_match('#^assets/img/recipes/[a-z0-9-]+\.jpg\z#', $path)) ? $path : null;
}

/**
 * "Günün Mantarı": deterministic pick by day of year in Europe/Istanbul. $taxa must come in a stable order
 * (ORDER BY id). Empty list -> null. Leap-year day 366 wraps via modulo.
 */
function daily_taxon(array $taxa, DateTimeInterface $now): ?array
{
    if ($taxa === []) {
        return null;
    }
    $day = (int)DateTimeImmutable::createFromInterface($now)->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('z');
    return array_values($taxa)[$day % count($taxa)];
}

/** "Amanita caesarea" -> "amanita-caesarea" (file names under assets/img/taxa and assets/models). */
function taxon_slug(string $scientificName): string
{
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($scientificName)) ?? '', '-');
}

// Only these may be published; "unknown" or non-commercial licences are never shown.
// licence id => its deed, which the on-page credit must link to (CC BY 4.0 §3(a)(1)(C))
const GLB_LICENSES = ['CC0-1.0' => 'https://creativecommons.org/publicdomain/zero/1.0/', 'CC-BY-4.0' => 'https://creativecommons.org/licenses/by/4.0/'];
const GLB_MAX_BYTES = 8 * 1024 * 1024;

/**
 * Optional hand-made GLB model of a species: ['path', 'author', 'license', 'source', 'verified_by'], or null. A file is
 * served only when assets/models/manifest.json names its licence, author, https source and who checked the species.
 */
function taxon_glb_info(string $scientificName, ?string $dir = null): ?array
{
    $dir  ??= __DIR__ . '/../assets/models';
    $slug = taxon_slug($scientificName);
    if ($slug === '' || !is_file("$dir/$slug.glb") || filesize("$dir/$slug.glb") > GLB_MAX_BYTES) {
        return null;
    }
    $all = is_file("$dir/manifest.json") ? json_decode((string)file_get_contents("$dir/manifest.json"), true) : null;
    $m = is_array($all) && is_array($all[$slug] ?? null) ? $all[$slug] : [];
    $field = static fn(string $k): string => is_string($m[$k] ?? null) ? trim($m[$k]) : '';
    if (!isset(GLB_LICENSES[$field('license')]) || $field('author') === '' || $field('verified_by') === ''
        || !preg_match('#^https://[^\s"\'<>]+$#', $field('source'))) {
        return null;
    }
    return ['path' => "assets/models/$slug.glb", 'author' => $field('author'), 'license' => $field('license'),
            'license_url' => GLB_LICENSES[$field('license')], 'source' => $field('source'), 'verified_by' => $field('verified_by')];
}

/** Site-relative path of the model, or null (no speculative 404s). */
function taxon_glb_path(string $scientificName, ?string $dir = null): ?string
{
    return taxon_glb_info($scientificName, $dir)['path'] ?? null;
}

/** Ids of the "part:<id>" nodes in a binary glTF 2.0 file; empty for anything that is not one. */
function glb_part_ids(string $file): array
{
    $bin = is_file($file) && filesize($file) <= GLB_MAX_BYTES ? (string)file_get_contents($file) : '';
    if (strlen($bin) < 20 || substr($bin, 0, 4) !== 'glTF') {
        return [];
    }
    $h = unpack('Vversion/Vlength/Vjson/a4type', $bin, 4);
    if ($h['version'] !== 2 || $h['type'] !== 'JSON' || $h['json'] > strlen($bin) - 20) {
        return [];
    }
    $doc = json_decode(substr($bin, 20, $h['json']), true, 64);
    $ids = [];
    foreach (is_array($doc['nodes'] ?? null) ? $doc['nodes'] : [] as $node) {
        if (is_string($node['name'] ?? null) && preg_match('/^part:([a-z_]+)(?:\.\d+)?$/', $node['name'], $m)) {
            $ids[$m[1]] = true;
        }
    }
    return array_keys($ids);
}

const MORPH_COLORS = ['kırmızı' => '#B03A2E', 'turuncu' => '#D9822B', 'sarı' => '#E0B83A', 'zeytin' => '#7A8040', 'yeşil' => '#7A8040',
    'bal' => '#C89B4A', 'kahve' => '#7A5236', 'gri' => '#8C8A82', 'pembe' => '#C99A8E', 'beyaz' => '#EDE9DF', 'krem' => '#E6DCC8',
    'bej' => '#C9B08A', 'açık\s+kahve' => '#B08A62'];

/** Turkish-aware lower-casing: mb_strtolower('İ') would leave a combining dot inside the word. */
function morph_lc(mixed $v): string
{
    return mb_strtolower(strtr(trim((string)($v ?? '')), ['İ' => 'i', 'I' => 'ı']));
}

/** Earliest colour word of an (already lower-cased) text as hex ("turuncu-kırmızı" -> orange); $default when none. */
function morph_color(string $lc, string $default): string
{
    $hex = $default;
    $best = PHP_INT_MAX;
    foreach (MORPH_COLORS as $word => $h) {
        if (preg_match('/(?<!\p{L})' . $word . '/u', $lc, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $best) {
            $best = $m[0][1];
            $hex  = $h;
        }
    }
    return $hex;
}

/**
 * Display colour: mixes the two words of ONE compound ("kırmızımsı-kahve", "gri-kahve", "zeytin yeşili ile sarımsı arası");
 * otherwise the earliest colour word wins. Never mixes across clauses.
 */
function morph_blend(string $lc, string $default): string
{
    $clause = '';
    foreach (preg_split('/[;.,]/u', $lc) ?: [] as $part) { // the first part that names a colour at all
        if (morph_color($part, '') !== '') {
            $clause = $part;
            break;
        }
    }
    if (preg_match('/^(.*?)\s+ile\s+(.*?)\s+arası/u', $clause, $m)) {
        [$a, $b, $w] = [$m[1], $m[2], 0.25];
    } elseif (preg_match('/(\p{L}+)\s*-\s*(kahve|bej)/u', $clause, $m)) {
        [$a, $b, $w] = [$m[1], $m[2], preg_match('/(ms[ıi]|msu|msü)$/u', $m[1]) ? 0.65 : 0.5]; // "-ish" first word: the second dominates
    } else {
        return morph_color($lc, $default);
    }
    $x = morph_color($a, '');
    $y = morph_color($b, '');
    if ($x === '' || $y === '') {
        return morph_color($lc, $default);
    }
    $hex = '#';
    foreach ([1, 3, 5] as $i) {
        $hex .= sprintf('%02X', (int)round(hexdec(substr($x, $i, 2)) * (1 - $w) + hexdec(substr($y, $i, 2)) * $w));
    }
    return $hex;
}

/** First ';' / '.' separated clause of $text matching $re ('' when none). */
function morph_clause(string $text, string $re): string
{
    foreach (preg_split('/[;.]\s*/u', $text) ?: [] as $c) {
        if (preg_match($re, mb_strtolower(strtr($c, ['İ' => 'i', 'I' => 'ı'])))) {
            return trim($c);
        }
    }
    return '';
}

const MORPH_ANNULUS_RE = '/halka|yüzük|(?<!\p{L})etek/u';
const MORPH_NO_ANNULUS_RE = '/(halka(sı)?|yüzük|etek)\s+yok|halkasız/u';
const MORPH_VOLVA_RE = '/volva|torba biçimli|(?<!\p{L})(kese(?!il)|çanak)/u';

/** Standard anatomical part ids. GLB nodes are expected to be named "part:<id>" (suffixes like ".001" are ignored). */
const MORPH_PARTS = [
    'pileus' => 'Şapka (Pileus)', 'lamellae' => 'Lamel (Lamellae)', 'pores' => 'Por (Pores)', 'false_gills' => 'Yalancı lamel (False gills)',
    'stipe' => 'Sap (Stipe)', 'annulus' => 'Halka (Annulus)', 'volva' => 'Çanak (Volva)', 'alveoli' => 'Petek yüzey (Alveoli)',
    'peridium' => 'Dış kabuk (Peridium)', 'gleba' => 'İç doku (Gleba)', 'body' => 'Gövde (Basidiocarp)', 'spines' => 'Dişler (Spines)',
];

/**
 * Schematic 3D parameters read from the free-text morphology columns. Output is a closed vocabulary
 * (hex colour, enum shapes, bounded number, booleans), never raw text. Missing data -> neutral defaults, hasData=false.
 */
function taxon_morph_flat(array $taxon): array
{
    // Turkish casing first: mb_strtolower('İ') would leave a combining dot inside the word.
    $lc    = static fn(mixed $v): string => mb_strtolower(strtr(trim((string)($v ?? '')), ['İ' => 'i', 'I' => 'ı']));
    $cap   = $lc($taxon['cap_features'] ?? null);
    $gill  = $lc($taxon['gill_pore_features'] ?? null);
    $stipe = $lc($taxon['stipe_volva_features'] ?? null);

    // Earliest colour word wins ("turuncu-kırmızı" -> orange).
    $capColor = morph_color($cap, '#A89880');

    $capShape = 'convex';
    foreach (['funnel' => 'huni', 'conical' => 'konik|petek|(?<!\p{L})çan(?!ak)', 'umbonate' => 'tümsek', 'flat' => 'düz(?!gün)|yayvan|yelpaze|istiridye|yassı'] as $shape => $re) {
        if (preg_match("/($re)/u", $cap)) {
            $capShape = $shape;
            break;
        }
    }

    // Drop negations ("lamel yok", "lamel ve gözenek yok") before looking for the hymenophore.
    $pos = preg_replace('/(gerçek\s+)?(lamel(ler)?|gözenek(ler)?)(\s+ve\s+(lamel(ler)?|gözenek(ler)?))?\s+yok/u', '', $gill) ?? $gill;
    $hymenophore = str_contains($pos, 'gözenek') ? 'pores' : (str_contains($pos, 'lamel') ? 'gills' : 'unknown');

    // Thickness comes from the stem clause only ("...; dipte kalın volva" describes the volva).
    $stem  = explode(';', $stipe)[0];
    $thick = 1.0;
    if (preg_match('/(?<!\p{L})ince(?!\s+damar)/u', $stem)) {
        $thick = 0.6;
    } elseif (preg_match('/kalın|dolgun|fıçı|şişkin/u', $stem)) {
        $thick = 1.4;
    }

    return [
        'capColor'        => $capColor,
        'capShape'        => $capShape,
        'hymenophoreType' => $hymenophore,
        'stipeThickness'  => round(max(0.4, min(1.6, $thick)), 2),
        'annulus'         => (bool)preg_match(MORPH_ANNULUS_RE, $stipe) && !preg_match(MORPH_NO_ANNULUS_RE, $stipe),
        'volva'           => (bool)preg_match(MORPH_VOLVA_RE, $stipe) && !preg_match('/(volva|kese|çanak)\s+yok/u', $stipe),
        'hasData'         => $cap !== '' || $gill !== '' || $stipe !== '',
    ];
}

/**
 * Proportions of the refined 3D models, in cap radii (cap radius = 1; morel: free scale). Estimated by eye from the species
 * photos, the record and general knowledge of the species, because the record holds no measurements. They set size, finish and display colours (these replace the colours read
 * from the text, except the volva's, so they must agree with the record). Which parts exist and their type still come from the
 * stored text. A species without a row keeps the generic schematic model.
 * radii: [height 0..1, radius] control points from the ground up. profile: [radius, height] of the cap skin from the centre to
 * the edge (funnels, umbos); under: [radius, height below the edge] of its flesh side.
 */
const MORPH_BUILDS = [
    'Amanita caesarea' => [
        // roll: degrees the skin runs over the edge (90 = widest point); fullness 2 = ellipse; hollow: depth of the underside
        'cap'         => ['height' => 0.7, 'roll' => 100, 'fullness' => 2.0, 'hollow' => 0.42, 'colors' => ['#C23A12', '#D9541A', '#E8962A'], 'flesh' => '#FFE7A6'],
        'hymenophore' => ['depth' => 0.15, 'color' => '#FFD56A'],
        'stipe'       => ['length' => 1.75, 'radii' => [[0, 0.08], [0.05, 0.19], [0.2, 0.23], [0.55, 0.2], [1, 0.165]], 'color' => '#FFD26A', 'fibres' => 0.6],
        'annulus'     => ['reach' => 0.07, 'drop' => 0.34, 'height' => 0.86, 'color' => '#FFCF6A'],
        'volva'       => ['height' => 0.6, 'radii' => [[0, 0.01], [0.06, 0.22], [0.18, 0.33], [0.45, 0.36], [0.8, 0.315], [1, 0.345]], 'tears' => 3],
    ],
    'Boletus edulis' => [
        'cap'         => ['height' => 0.5, 'roll' => 112, 'fullness' => 2.0, 'hollow' => 0.04, 'colors' => ['#6E3D1C', '#8A5229', '#C29562'], 'flesh' => '#FFF4DE'],
        'hymenophore' => ['depth' => 0.16, 'color' => '#FFF2D6'],
        'stipe'       => ['length' => 1.35, 'radii' => [[0, 0.1], [0.03, 0.27], [0.1, 0.37], [0.3, 0.415], [0.65, 0.345], [1, 0.28]], 'color' => '#E2C7A0', 'fibres' => 0.6],
    ],
    'Morchella esculenta' => [
        'cap'         => ['height' => 1.12, 'radius' => 0.5, 'cells' => 125, 'depth' => 0.1, 'colors' => ['#3E2511', '#8A5C2E', '#C99B60']],
        'stipe'       => ['length' => 0.72, 'radii' => [[0, 0.33], [0.2, 0.285], [0.6, 0.235], [1, 0.25]], 'color' => '#F1E2C4', 'fibres' => 0.35],
    ],
    'Amanita phalloides' => [ // stalk, ring, gills and sac stay a neutral white: yellow there means Amanita caesarea
        'cap'         => ['height' => 0.68, 'roll' => 98, 'fullness' => 2.0, 'hollow' => 0.4, 'colors' => ['#56582C', '#87874A', '#BDBC88'], 'flesh' => '#F7F6EE'],
        'hymenophore' => ['depth' => 0.15, 'color' => '#FFFEF8', 'light' => 1.3],
        'stipe'       => ['length' => 1.75, 'radii' => [[0, 0.08], [0.05, 0.18], [0.18, 0.2], [0.5, 0.16], [1, 0.135]], 'color' => '#F6F5EF', 'shade' => '#CFCEC6', 'fibres' => 0.6, 'soil' => 0.2],
        'annulus'     => ['reach' => 0.09, 'drop' => 0.3, 'height' => 0.86, 'color' => '#F8F7F1'],
        'volva'       => ['height' => 0.55, 'radii' => [[0, 0.01], [0.06, 0.21], [0.18, 0.31], [0.45, 0.33], [0.8, 0.29], [1, 0.33]], 'tears' => 4, 'shade' => '#CFCDC4', 'soil' => 0.15],
    ],
    'Amanita muscaria' => [
        'cap'         => ['height' => 0.56, 'roll' => 99, 'fullness' => 2.0, 'hollow' => 0.3, 'colors' => ['#A8120F', '#C31C12', '#D9421A'], 'flesh' => '#F8F4EA', 'warts' => 150],
        'hymenophore' => ['depth' => 0.15, 'color' => '#FFFEF6', 'light' => 1.3],
        'stipe'       => ['length' => 1.55, 'radii' => [[0, 0.1], [0.03, 0.22], [0.11, 0.31], [0.24, 0.25], [0.5, 0.185], [1, 0.155]], 'color' => '#F5F2E8', 'shade' => '#CECABD', 'fibres' => 0.6, 'soil' => 0.25],
        'annulus'     => ['reach' => 0.11, 'drop' => 0.3, 'height' => 0.86, 'color' => '#F8F5EA'],
        'volva'       => ['from' => 0.2, 'step' => 0.08],
    ],
    'Cantharellus cibarius' => [
        'cap'         => ['profile' => [[0, -0.2], [0.2, -0.13], [0.5, 0.1], [0.8, 0.26], [0.95, 0.28], [1, 0.23], [0.985, 0.19]], 'under' => [[0, -0.66], [0.3, -0.52], [0.6, -0.25], [0.85, -0.07], [1, 0]],
                          'colors' => ['#D98E10', '#E8A11C', '#F0B537'], 'flesh' => '#EDAA2C', 'rough' => 165],
        'hymenophore' => ['color' => '#F2B338'],
        'stipe'       => ['length' => 1.0, 'radii' => [[0, 0.07], [0.05, 0.14], [0.2, 0.18], [0.6, 0.22], [1, 0.33]], 'color' => '#EDAF38', 'fibres' => 0.5, 'pale' => 0],
    ],
    'Omphalotus olearius' => [
        'cap'         => ['profile' => [[0, -0.24], [0.15, -0.19], [0.45, 0.04], [0.8, 0.22], [0.96, 0.25], [1, 0.2], [0.985, 0.16]], 'under' => [[0, -0.62], [0.2, -0.52], [0.5, -0.29], [0.8, -0.08], [1, 0]],
                          'colors' => ['#C2571A', '#DB721C', '#EC9230'], 'flesh' => '#F0A040'],
        'hymenophore' => ['depth' => 0.1, 'color' => '#F7A93E'],
        'stipe'       => ['length' => 1.3, 'radii' => [[0, 0.05], [0.05, 0.1], [0.3, 0.14], [1, 0.19]], 'color' => '#DD8B34', 'pale' => 0],
    ],
    'Agaricus campestris' => [
        'cap'         => ['height' => 0.34, 'roll' => 101, 'fullness' => 2.1, 'hollow' => 0.17, 'colors' => ['#EAE3D4', '#EEE9DE', '#EDE7DA'], 'flesh' => '#EBCDC3', 'scale' => '#A98F70', 'rough' => 185],
        'hymenophore' => ['depth' => 0.13, 'color' => '#EDB6AC'],
        'stipe'       => ['length' => 0.95, 'radii' => [[0, 0.09], [0.06, 0.17], [0.3, 0.185], [1, 0.165]], 'color' => '#F2EEE5', 'shade' => '#CFC8BA', 'fibres' => 0.6],
        'annulus'     => ['reach' => 0.055, 'drop' => 0.12, 'height' => 0.74, 'color' => '#F5F1E8'],
    ],
    'Agaricus xanthodermus' => [
        'cap'         => ['height' => 0.58, 'roll' => 101, 'fullness' => 2.45, 'hollow' => 0.34, 'colors' => ['#E3DED2', '#EEEBE2', '#ECE8DE'], 'flesh' => '#F1DDD3', 'rough' => 170],
        'hymenophore' => ['depth' => 0.13, 'color' => '#F0CBC0'],
        'stipe'       => ['length' => 1.45, 'radii' => [[0, 0.1], [0.05, 0.19], [0.14, 0.2], [0.35, 0.155], [1, 0.14]], 'color' => '#F0ECE1', 'shade' => '#CEC8B8', 'fibres' => 0.5],
    ],
    'Lactarius deliciosus' => [
        'cap'         => ['profile' => [[0, -0.1], [0.2, -0.07], [0.5, 0.06], [0.8, 0.19], [0.95, 0.22], [1, 0.17], [0.985, 0.12]], 'under' => [[0, -0.44], [0.25, -0.37], [0.6, -0.17], [1, 0]],
                          'colors' => ['#C4601F', '#DD8436', '#E5A25E'], 'flesh' => '#EFA456'],
        'hymenophore' => ['depth' => 0.1, 'color' => '#F09A48'],
        'stipe'       => ['length' => 0.9, 'radii' => [[0, 0.17], [0.12, 0.2], [0.6, 0.19], [1, 0.21]], 'color' => '#E9A05A', 'mark' => '#B9581E', 'fibres' => 0.4, 'pale' => 0],
    ],
    'Pleurotus ostreatus' => [
        'cap'         => ['profile' => [[0, 0.1], [0.3, 0.1], [0.65, 0.07], [0.92, -0.02], [1, -0.08], [0.99, -0.11]], 'under' => [[0, -0.16], [0.3, -0.1], [0.7, -0.01], [1, 0]],
                          'colors' => ['#5A4C42', '#75655A', '#978675'], 'flesh' => '#F8F2E6'],
        'hymenophore' => ['depth' => 0.12, 'color' => '#FBF6EA', 'light' => 1.25],
        'stipe'       => ['length' => 0.62, 'radii' => [[0, 0.08], [0.1, 0.14], [0.5, 0.16], [1, 0.21]], 'color' => '#EFE9DB', 'shade' => '#CBC2B0'],
    ],
    'Gyromitra esculenta' => [
        'cap'         => ['radius' => 0.7, 'height' => 0.56, 'colors' => ['#260D09', '#652A1C', '#8C4430']],
        'stipe'       => ['length' => 0.85, 'radii' => [[0, 0.12], [0.05, 0.22], [0.3, 0.23], [1, 0.2]], 'color' => '#E9DDCB', 'fibres' => 0.3],
    ],
    'Macrolepiota procera' => [
        'cap'         => ['profile' => [[0, 0.46], [0.1, 0.43], [0.2, 0.33], [0.45, 0.24], [0.75, 0.1], [0.94, -0.06], [1, -0.14], [0.985, -0.17]], 'under' => [[0, 0.28], [0.5, 0.23], [0.85, 0.08], [1, 0]],
                          'colors' => ['#CDB48C', '#DAC5A1', '#E6D6BA'], 'flesh' => '#F6EFE0', 'scale' => '#64401F', 'disc' => 0.15, 'rough' => 185],
        'hymenophore' => ['depth' => 0.15, 'color' => '#FFFCF1', 'light' => 1.3],
        'stipe'       => ['length' => 2.2, 'radii' => [[0, 0.05], [0.03, 0.14], [0.08, 0.165], [0.18, 0.1], [1, 0.08]], 'color' => '#EADCC2', 'mark' => '#805C3C', 'fibres' => 0.4],
        'annulus'     => ['height' => 0.8, 'color' => '#F1E8D6'],
    ],
    'Lepiota brunneoincarnata' => [
        'cap'         => ['height' => 0.42, 'roll' => 97, 'fullness' => 2.0, 'hollow' => 0.24, 'colors' => ['#744536', '#9C6A55', '#BC917A'], 'flesh' => '#F5EAE0', 'scale' => '#4E2A1F', 'disc' => 0.2, 'rough' => 180],
        'hymenophore' => ['depth' => 0.14, 'color' => '#FFFCF2', 'light' => 1.3],
        'stipe'       => ['length' => 1.4, 'radii' => [[0, 0.06], [0.04, 0.11], [0.3, 0.105], [1, 0.09]], 'color' => '#E6D3BF'],
        'annulus'     => ['height' => 0.6, 'color' => '#E9D9CC'],
    ],
    'Armillaria mellea' => [
        'cap'         => ['height' => 0.42, 'roll' => 101, 'fullness' => 2.0, 'hollow' => 0.24, 'colors' => ['#85551B', '#B47F32', '#CFA052'], 'flesh' => '#FFF6E4', 'groove' => '#EFD493', 'scale' => '#4A2F12'],
        'hymenophore' => ['depth' => 0.12, 'color' => '#FFF9EA', 'light' => 1.3],
        'stipe'       => ['length' => 1.8, 'radii' => [[0, 0.07], [0.04, 0.14], [0.2, 0.13], [0.6, 0.1], [1, 0.105]], 'color' => '#E2CFA8'],
        'annulus'     => ['reach' => 0.07, 'drop' => 0.13, 'height' => 0.84, 'color' => '#F3E9CF'],
    ],
    'Galerina marginata' => [
        'cap'         => ['height' => 0.42, 'roll' => 97, 'fullness' => 2.0, 'hollow' => 0.24, 'colors' => ['#844A1D', '#A3662B', '#BE8947'], 'flesh' => '#C59465', 'groove' => '#8F5522'],
        'hymenophore' => ['depth' => 0.14, 'color' => '#C08C5C'],
        'stipe'       => ['length' => 1.6, 'radii' => [[0, 0.05], [0.04, 0.09], [0.5, 0.075], [1, 0.075]], 'color' => '#CBB189', 'pale' => 0],
        'annulus'     => ['height' => 0.72, 'color' => '#D9C6A2'],
    ],
    'Terfezia boudieri' => [ // no species photo: estimated from the record's text only
        'cap'         => ['colors' => ['#96754F', '#BFA078'], 'gleba' => ['#E6D0B2', '#C9A488', '#F6EBDA']],
    ],
    'Agaricus bisporus' => [
        'cap'         => ['height' => 0.52, 'roll' => 108, 'fullness' => 2.2, 'hollow' => 0.24, 'colors' => ['#E6D8BE', '#EFE6D3', '#EDE3CF'], 'flesh' => '#E9D3C4', 'scale' => '#B49A74', 'rough' => 185],
        'hymenophore' => ['depth' => 0.14, 'color' => '#C79384'],
        'stipe'       => ['length' => 0.72, 'radii' => [[0, 0.12], [0.06, 0.23], [0.3, 0.23], [1, 0.21]], 'color' => '#F1EBDF', 'shade' => '#CFC6B4', 'fibres' => 0.6],
        'annulus'     => ['reach' => 0.05, 'drop' => 0.1, 'height' => 0.72, 'color' => '#F3EDE0'],
    ],
    'Lentinula edodes' => [
        'cap'         => ['height' => 0.36, 'roll' => 104, 'fullness' => 2.1, 'hollow' => 0.2, 'colors' => ['#6B4426', '#85583A', '#A87C57'], 'flesh' => '#F3E8D3', 'scale' => '#D9C2A0', 'rough' => 190],
        'hymenophore' => ['depth' => 0.13, 'color' => '#F2E7D2', 'light' => 1.2],
        'stipe'       => ['length' => 0.8, 'radii' => [[0, 0.09], [0.06, 0.13], [0.5, 0.125], [1, 0.14]], 'color' => '#DCC5A3', 'shade' => '#A98A64'],
    ],
    'Hericium erinaceus' => [
        // spine: longest tooth; radius / height: half axes of the body; colors: body, root and tip of a tooth
        'cap'         => ['radius' => 0.6, 'height' => 0.52, 'spine' => 0.62, 'colors' => ['#D8BF8C', '#B8955A', '#F3E0B4']],
    ],
    'Cyclocybe aegerita' => [
        'cap'         => ['height' => 0.38, 'roll' => 101, 'fullness' => 2.0, 'hollow' => 0.22, 'colors' => ['#6E4220', '#A8733C', '#D6AF76'], 'flesh' => '#F1E4CB'],
        'hymenophore' => ['depth' => 0.13, 'color' => '#C7A987'],
        'stipe'       => ['length' => 1.55, 'radii' => [[0, 0.07], [0.05, 0.13], [0.5, 0.13], [1, 0.14]], 'color' => '#EFE6D2', 'shade' => '#B99C74'],
        'annulus'     => ['reach' => 0.08, 'drop' => 0.15, 'height' => 0.8, 'color' => '#E4D2B2'],
    ],
    'Flammulina filiformis' => [
        'cap'         => ['height' => 0.3, 'roll' => 98, 'fullness' => 2.0, 'hollow' => 0.16, 'colors' => ['#A85F1C', '#CB852F', '#E3AF5C'], 'flesh' => '#F7EBCB'],
        'hymenophore' => ['depth' => 0.15, 'color' => '#F6EDD6', 'light' => 1.2],
        'stipe'       => ['length' => 1.7, 'radii' => [[0, 0.06], [0.05, 0.085], [0.5, 0.08], [1, 0.095]], 'color' => '#E2BC74', 'shade' => '#B98240', 'foot' => '#3E2212'],
    ],
];

/**
 * Full anatomy description for the 3D viewer: the flat keys of taxon_morph_flat() (kept for compatibility) plus
 * structured parts. The structured veil data lives in annulusInfo / volvaInfo because the flat boolean annulus / volva keys
 * must keep working. Presence is three-valued (present / absent / unknown); unknown never produces a part.
 * Nothing is invented: measurements do not exist in the data, shapes come from keywords in the stored text.
 * Only the proportions in MORPH_BUILDS (key 'build' of a part) and their display colours are estimated, from the species photos.
 */
function taxon_morph_params(array $taxon): array
{
    $flat = taxon_morph_flat($taxon);
    $raw  = ['cap' => trim((string)($taxon['cap_features'] ?? '')), 'gill' => trim((string)($taxon['gill_pore_features'] ?? '')),
             'stipe' => trim((string)($taxon['stipe_volva_features'] ?? ''))];
    $cap   = morph_lc($raw['cap']);
    $gill  = morph_lc($raw['gill']);
    $stipe = morph_lc($raw['stipe']);

    $hypogeous  = (bool)preg_match('/toprak altı|hipojen|yeraltı/u', $cap);
    $morel      = !$hypogeous && preg_match('/petek/u', $cap . ' ' . $gill);
    $falseGills = !$hypogeous && !$morel && preg_match('/gerçek\s+lamel(ler)?\s+yok/u', $gill) && preg_match('/kıvrım|sırt|çatal/u', $gill);
    // brain-like folds and neither gills nor pores (Gyromitra): an ascomycete, not a gilled mushroom
    $brain = !$hypogeous && !$morel && preg_match('/beyin/u', $cap) && preg_match('/(lamel|gözenek)[^;.]*yok/u', $gill);
    // hanging teeth on a body without a cap (Hericium). A capped tooth fungus (Hydnum) is not this shape
    $toothed = !$hypogeous && !$morel && !$brain && preg_match('/şapkasız|şapka\s+yok/u', $cap) && preg_match('/sarkık\s+diş/u', $gill);
    $type = $hypogeous ? 'hypogeous' : ($morel ? 'morchelloid' : ($brain ? 'gyromitroid' : ($toothed ? 'hydnoid' : ($falseGills ? 'chanterelloid' : ($flat['hymenophoreType'] === 'pores' ? 'boletoid' : 'agaricoid')))));

    // cap
    $shape = $flat['capShape'];
    if (preg_match('/beyin|düzensiz|kıvrımlı/u', $cap)) {
        $shape = 'irregular';
    } elseif (preg_match('/yastık/u', $cap)) {
        $shape = 'cushion';
    } elseif (preg_match('/istiridye|yelpaze/u', $cap)) {
        $shape = 'shell';
    }
    $surface = preg_match('/pul(?!suz)|siğil|benek/u', $cap) ? 'scaly' : (preg_match('/lif/u', $cap) ? 'fibrous' : (preg_match('/tozlu|kadife|pruina/u', $cap) ? 'pruinose'
        : (preg_match('/nemli|yapışkan|ıslak/u', $cap) ? 'moist' : 'smooth')));
    $margin  = preg_match('/içe\s+kıvrık/u', $cap) ? 'incurved' : (preg_match('/çizgili/u', $cap) ? 'striate' : (preg_match('/dalgalı/u', $cap) ? 'wavy'
        : (preg_match('/düzensiz/u', $cap) ? 'irregular' : 'regular')));

    // display colour and surface decorations, all read from the stored text
    $capHex = morph_blend($cap, $flat['capColor']);
    $veil = null;
    foreach (preg_split('/[;.,]/u', $cap) ?: [] as $c) {
        if (preg_match('/siğil|benek|örtü\s+kalıntı/u', $c) && !str_contains($c, 'yok')) {
            $veil = morph_color($c, '#EDE9DF');
            break;
        }
    }
    $capPattern = 'none';
    foreach (['brain' => 'beyin', 'zonate' => 'eş\s+merkezli', 'central' => 'ortada[^;.]*pul(?!suz)', 'coarse' => 'iri\s+pul',
        'light' => 'hafif\s+pul', 'scales' => 'pul(?!suz)'] as $name => $re) {
        if (preg_match("/$re/u", $cap)) {
            $capPattern = $name;
            break;
        }
    }
    $stipePattern = preg_match('/ağsı|ağ\s+desen|retik/u', $stipe) ? 'reticulate'
        : (preg_match('/yılan\s+derisi/u', $stipe) ? 'snakeskin' : (preg_match('/çukurcuk/u', $stipe) ? 'pitted' : 'none'));

    // hymenophore
    $hType = $hypogeous ? ($gill !== '' ? 'gleba' : 'unknown') : ($morel ? 'alveoli' : ($toothed ? 'spines' : ($falseGills ? 'false_gills' : $flat['hymenophoreType'])));
    $attach = 'unknown';
    if (in_array($hType, ['gills', 'false_gills'], true)) {
        $attach = preg_match('/serbest/u', $gill) ? 'free' : (preg_match('/iner|inen/u', $gill) ? 'decurrent'
            : (preg_match('/dar\s+yapışık|ince\s+bağlı/u', $gill) ? 'adnexed' : (preg_match('/yapışık/u', $gill) ? 'adnate' : 'unknown')));
    }

    // stipe
    $stipePresent = !$hypogeous && !preg_match('/sap\s+yok/u', $stipe);
    $form = preg_match('/içi\s+bo[şs]/u', $stipe) ? 'hollow' : (preg_match('/soğan|şişkin/u', $stipe) ? 'bulbous' : (preg_match('/fıçı/u', $stipe) ? 'clavate'
        : (preg_match('/kalın|dolgun/u', explode(';', $stipe)[0]) ? 'stout' : 'cylindrical')));
    $stipeColor = preg_match('/şapkayla\s+aynı\s+renk/u', $stipe) ? $capHex : morph_color(explode(';', $stipe)[0], '#E6DCC8');

    $position = preg_match('/sap[^;.]*(?<!\p{L})yanda(?!\p{L})|yan(al)?\s+sap/u', $stipe) ? 'lateral' : 'central';

    // veils: absent only when the text says so explicitly, unknown when it says nothing
    $annClause  = morph_lc(morph_clause($raw['stipe'], MORPH_ANNULUS_RE));
    $annAbsent  = (bool)preg_match(MORPH_NO_ANNULUS_RE, $stipe);
    $annPresence = $flat['annulus'] ? 'present' : ($annAbsent ? 'absent' : 'unknown');
    $volClauseRaw = morph_clause($raw['stipe'], MORPH_VOLVA_RE);
    $volClause  = morph_lc($volClauseRaw);
    $volAbsent  = (bool)preg_match('/(volva|kese|çanak)\s+yok/u', $stipe);
    $volPresence = $flat['volva'] ? 'present' : ($volAbsent ? 'absent' : 'unknown');
    $annForm = preg_match('/çift\s+halka/u', $stipe) ? 'double' : (preg_match('/halka\s+kalıntı|zayıf\s+halka/u', $stipe) ? 'zone' : 'membranous');
    $volForm = preg_match('/volva\s+halka/u', $stipe) ? 'ringed' : (preg_match('/torba|(?<!\p{L})kese(?!il)/u', $stipe) ? 'saccate' : (preg_match('/çanak|kupa|kase/u', $stipe) ? 'cup-shaped' : (preg_match('/lob/u', $stipe) ? 'lobed' : 'irregular')));

    // parts shown in the panel (and expected as "part:<id>" nodes in a GLB)
    $txt = static fn(string $t): ?string => $t === '' ? null : $t;
    $ids = [];
    if ($type === 'hypogeous') {
        $ids = ['peridium' => $raw['cap'], 'gleba' => $raw['gill']];
    } elseif ($type === 'morchelloid') {
        $ids = ['alveoli' => $raw['cap'], 'stipe' => $raw['stipe']];
    } elseif ($type === 'hydnoid') {
        $ids = ['body' => $raw['cap'], 'spines' => $raw['gill']];
    } else {
        $ids['pileus'] = $raw['cap'];
        $hId = ['gills' => 'lamellae', 'pores' => 'pores', 'false_gills' => 'false_gills'][$hType] ?? null;
        if ($hId !== null) {
            $ids[$hId] = $raw['gill'];
        }
        if ($stipePresent) {
            $ids['stipe'] = $raw['stipe'];
        }
        if ($stipePresent && $annPresence === 'present') {
            $ids['annulus'] = morph_clause($raw['stipe'], MORPH_ANNULUS_RE) ?: $raw['stipe'];
        }
        if ($stipePresent && $volPresence === 'present') {
            $ids['volva'] = $volClauseRaw ?: $raw['stipe'];
        }
    }
    // traits the record says nothing about: the viewer still has to draw something, and the panel must say so
    $noColor = static fn(string $t): bool => morph_color($t, '') === '';
    $stem = explode(';', $stipe)[0];
    $assumed = static fn(array $traits): array => array_keys(array_filter($traits));
    $hymen = ['renk' => $noColor($gill), 'bağlanma' => in_array($hType, ['gills', 'false_gills'], true) && $attach === 'unknown'];
    $defaults = [
        'pileus' => ['renk' => $noColor($cap)] + ($brain ? [] : [
            'biçim' => $shape === 'convex' && !preg_match('/kubbe|konveks|dışbükey/u', $cap),
            'kenar' => $margin === 'regular' && !preg_match('/düz(gün)?\s+kenar/u', $cap),
            'yüzey' => $surface === 'smooth' && !preg_match('/pürüzsüz/u', $cap),
        ]),
        'lamellae' => $hymen, 'pores' => $hymen, 'false_gills' => $hymen,
        'body' => ['renk' => $noColor($cap)], 'spines' => ['renk' => $noColor($gill)],
        'alveoli' => ['renk' => $noColor($cap)], 'peridium' => ['renk' => $noColor($cap), 'yüzey' => $surface === 'smooth' && !preg_match('/pürüzsüz/u', $cap)], 'gleba' => ['renk' => $noColor($gill)],
        'stipe' => [
            'renk' => !preg_match('/şapkayla\s+aynı\s+renk/u', $stipe) && $noColor($stem),
            'biçim' => $form === 'cylindrical' && !preg_match('/silindir/u', $stipe),
            'kalınlık' => !preg_match('/(?<!\p{L})ince(?!\s+damar)|kalın|dolgun|fıçı|şişkin/u', $stem),
        ],
        // a hanging skirt is an identification trait: say so when the text only says there is a ring
        'annulus' => ['renk' => $noColor($annClause), 'biçim' => $annForm === 'membranous' && !preg_match('/sarkık|etek/u', $annClause)],
        'volva' => ['renk' => $noColor($volClause), 'biçim' => $volForm === 'irregular'],
    ];
    $parts = [];
    foreach ($ids as $id => $text) {
        $parts[] = ['id' => $id, 'label' => MORPH_PARTS[$id], 'text' => $txt($text), 'defaults' => $assumed($defaults[$id])];
    }

    $params = $flat + [
        'fruitingBodyType' => $type,
        'cap'         => ['present' => !$hypogeous && !$toothed, 'shape' => $shape, 'color' => $capHex, 'surface' => $surface, 'margin' => $margin, 'pattern' => $capPattern, 'veil' => $veil],
        'hymenophore' => ['type' => $hType, 'attachment' => $attach, 'color' => morph_color($gill, $hType === 'false_gills' ? $capHex : '#E6DCC8')], // ridges are cap tissue: no colour word -> cap colour
        'stipe'       => ['present' => $stipePresent, 'position' => $position, 'form' => $form, 'thickness' => $flat['stipeThickness'],
                          'curvature' => preg_match('/eğri|bükülü|kıvrık\s+sap/u', $stipe) ? 0.12 : 0.0, 'color' => $stipeColor, 'pattern' => $stipePattern],
        'annulusInfo' => ['presence' => $annPresence, 'form' => $annForm, 'color' => morph_color($annClause, $stipeColor)],
        'volvaInfo'   => ['presence' => $volPresence, 'form' => $volForm, 'color' => morph_color($volClause, '#EFE8D8')],
        'parts'       => $parts,
        'seed'        => crc32((string)($taxon['scientific_name'] ?? '')) & 0x7fffffff,
    ];
    // an edited record can change the body type: a row made for another type has no values for it, so the generic model returns
    $row  = MORPH_BUILDS[$taxon['scientific_name'] ?? ''] ?? [];
    $need = ['morchelloid' => 'cells', 'gyromitroid' => 'radius', 'hydnoid' => 'spine', 'hypogeous' => 'gleba'][$type] ?? 'flesh';
    foreach (isset($row['cap'][$need]) ? $row : [] as $part => $build) {
        $params[['annulus' => 'annulusInfo', 'volva' => 'volvaInfo'][$part] ?? $part]['build'] = $build;
    }
    return $params;
}

/**
 * JSON for the viewer's data attribute (pass through e()). HEX_TAG/AMP/APOS keep it inert in HTML;
 * HEX_QUOT is left out on purpose: it would also rewrite the structural quotes and make the JSON unparseable.
 */
function taxon_morph_json(array $taxon, ?string $modelDir = null): string
{
    $p = taxon_morph_params($taxon) + ['glb' => taxon_glb_path((string)($taxon['scientific_name'] ?? ''), $modelDir)];
    $old = ini_set('serialize_precision', '-1'); // XAMPP's php.ini would print 1.4 as 1.3999999999999999
    $json = (string)json_encode($p, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES);
    ini_set('serialize_precision', (string)$old);
    return $json;
}

/** Photo line of a recipe. A photo of the ingredient says so, or it would pass for the dish. */
function recipe_photo_caption(array $taxon): string
{
    $subject = trim((string)($taxon['recipe_image_subject'] ?? ''));
    return ($subject !== '' ? "Malzeme: $subject. " : '') . 'Fotoğraf: ' . trim((string)($taxon['recipe_image_credit'] ?? ''));
}

/** Culinary card gate: strictly edible, with both recipe fields filled. Anything else renders no recipe data at all. */
function taxon_can_show_recipe(array $taxon): bool
{
    return ($taxon['edibility'] ?? null) === 'edible'
        && trim((string)($taxon['recipe_title'] ?? '')) !== ''
        && trim((string)($taxon['recipe_notes'] ?? '')) !== '';
}
