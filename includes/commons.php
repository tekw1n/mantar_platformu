<?php
declare(strict_types=1);
// Pure helpers for Wikimedia Commons image selection (no network). Used by scripts/download_taxa_images.php.

const COMMONS_MAX_BYTES  = 10 * 1024 * 1024;
const COMMONS_MAX_PIXELS = 25_000_000;
const COMMONS_BAD_TITLE  = '/\b(map|distribution|range|icon|logo|drawing|illustration|diagram|spore|spores|microscop\w*|plate|herbarium|stamp|painting|sketch|cartoon|svg)\b/i';

/** Open licences only: CC0, public domain, CC BY, CC BY-SA. NC/ND variants are rejected. */
function commons_license_ok(string $short): bool
{
    $s = trim($short);
    if (preg_match('/(^|[\s-])(NC|ND)([\s-]|$)/i', $s)) {
        return false;
    }
    return (bool)preg_match('/^(CC0|CC[- ]?Zero|Public domain|PD([- ]|$)|CC[- ]BY(-SA)?([- ]\d(\.\d)?)?( \w+)?$)/i', $s);
}

/** Commons "Artist" metadata is HTML: reduce to plain text, one line. */
function commons_clean_artist(string $html): string
{
    $t = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = trim(preg_replace('/\s+/u', ' ', $t) ?? '');
    if (preg_match('/created by user (.+?) at /iu', $t, $m)) {
        $t = $m[1]; // Mushroom Observer boilerplate
    }
    return $t === '' ? 'Bilinmeyen yazar' : mb_substr($t, 0, 100);
}

/** "Author — CC BY-SA 4.0 — Wikimedia Commons", cut to fit VARCHAR(255) by shortening the author only. */
function commons_credit(string $artist, string $license): string
{
    $tail = ' — ' . trim($license) . ' — Wikimedia Commons';
    $room = 255 - mb_strlen($tail);
    if (mb_strlen($artist) > $room) {
        $artist = rtrim(mb_substr($artist, 0, max(1, $room - 1))) . '…';
    }
    return mb_substr($artist . $tail, 0, 255);
}

/** Only HTTPS on upload.wikimedia.org is ever downloaded. */
function commons_url_ok(string $url): bool
{
    $p = parse_url($url);
    return is_array($p) && ($p['scheme'] ?? '') === 'https' && ($p['host'] ?? '') === 'upload.wikimedia.org' && !isset($p['user']);
}

/**
 * Best photo from a Commons query response (generator=search, prop=imageinfo with extmetadata, iiurlwidth).
 * Returns ['url', 'title', 'credit', 'license', 'source'] or null. The file must be tied to the species by
 * title or category, be a JPEG photo (PNG is mostly scanned plates and diagrams; not a map/drawing/etc.) and carry an open licence.
 */
function commons_pick(mixed $json, string $scientificName): ?array
{
    $pages = is_array($json) ? ($json['query']['pages'] ?? null) : null;
    if (!is_array($pages)) {
        return null;
    }
    $needle = mb_strtolower($scientificName);
    $best = null;
    $bestScore = 0;
    foreach ($pages as $pg) {
        $title = (string)($pg['title'] ?? '');
        $ii = $pg['imageinfo'][0] ?? null;
        if (!is_array($ii) || preg_match(COMMONS_BAD_TITLE, $title)) {
            continue;
        }
        $w = (int)($ii['width'] ?? 0);
        $h = (int)($ii['height'] ?? 0);
        if (($ii['mime'] ?? '') !== 'image/jpeg' || $w < 400 || $h < 300 || $w * $h > COMMONS_MAX_PIXELS || (int)($ii['size'] ?? 0) > COMMONS_MAX_BYTES) {
            continue;
        }
        $meta = $ii['extmetadata'] ?? [];
        $license = (string)($meta['LicenseShortName']['value'] ?? '');
        $url = (string)($ii['url'] ?? '');
        if (!commons_license_ok($license) || !commons_url_ok($url)) {
            continue;
        }
        $cats  = mb_strtolower((string)($meta['Categories']['value'] ?? ''));
        $score = (str_contains($cats, $needle) ? 3 : 0) + (str_contains(mb_strtolower($title), $needle) ? 2 : 0);
        if ($score === 0) {
            continue;
        }
        $score = $score * 1_000_000 + min((int)$ii['width'], 999_999);
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = [
                'url'     => $url,
                'title'   => $title,
                'license' => $license,
                'credit'  => commons_credit(commons_clean_artist((string)($meta['Artist']['value'] ?? '')), $license),
                'source'  => (string)($ii['descriptionurl'] ?? ''),
            ];
        }
    }
    return $best;
}
