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
