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
