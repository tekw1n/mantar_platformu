<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

/**
 * Terms, in Turkish alphabetical order: id => [heading, match pattern, definition, plate part drawn with it].
 * SAFETY: written from general mycology; a mycologist should review the wording before production use.
 * Patterns use named-group-safe ids and may end in \p{L}* to take Turkish suffixes ("lameller", "volvayı").
 */
const GLOSSARY = [
    'annulus'     => ['Annulus (halka)', 'annulus\p{L}*|(?<!merkezli )halka\p{L}*', 'Genç mantarda lamelleri ya da gözenekleri örten zarın sapta kalan izi. Zamanla düşebilir.', 'ring'],
    'eslesme'     => ['Eşleşme', 'eşleşme\p{L}*', 'Uyumlu iki hifin birleşmesi. Şapkalı mantarların çoğunda meyve gövdesi ancak bundan sonra oluşur.', null],
    'evrensel'    => ['Evrensel örtü', 'evrensel\s+örtü\p{L}*', 'Genç meyve gövdesini tümüyle saran zar. Yırtılınca dipte volva, şapkada siğile benzer parçalar bırakabilir.', null],
    'gleba'       => ['Gleba', 'gleba\p{L}*', 'Toprak altı mantarlarında meyve gövdesinin içinde sporların oluştuğu doku.', null],
    'gozenek'     => ['Gözenek', 'gözene[kğ]\p{L}*', 'Şapkanın altındaki küçük borucukların ağzı. Sporlar borucukların iç yüzeyinde oluşur.', 'gills'],
    'hif'         => ['Hif', 'hif(?:ler\p{L}*)?(?!\p{L})', 'Mantarın gövdesini kuran ince, iplik gibi hücre dizisi.', null],
    'himenyum'    => ['Himenyum', '(?:himenyum|hymenium)\p{L}*', 'Sporların oluştuğu doku tabakası: lamellerin yüzü, borucukların içi gibi.', null],
    'konak'       => ['Konak', 'konak(?!\p{L})|konağ\p{L}*', 'Mantarın ilişki kurduğu ya da üzerinde beslendiği canlı, çoğu zaman bir ağaç.', null],
    'lamel'       => ['Lamel', 'lamel\p{L}*', 'Şapkanın altında saptan kenara doğru dizilen ince yapraklar. Sporlar yüzeylerinde oluşur.', 'gills'],
    'meyve'       => ['Meyve gövdesi', 'meyve\s+gövde\p{L}*', 'Miselyumun spor saçmak için oluşturduğu, gündelik dilde "mantar" denen yapı.', null],
    'mikoriza'    => ['Mikoriza', 'mikoriza\p{L}*', 'Mantar ile bitki kökünün karşılıklı yarar sağlayan ortaklığı.', null],
    'miselyum'    => ['Miselyum', 'miselyum\p{L}*', 'Hiflerin toprak ya da odun içinde oluşturduğu ağ. Mantarın asıl gövdesidir.', null],
    'peridium'    => ['Peridium', 'peridium\p{L}*', 'Toprak altı mantarları gibi kapalı meyve gövdelerini saran dış kabuk.', null],
    'pileus'      => ['Pileus (şapka)', 'pileus\p{L}*', 'Mantarın şapkası.', 'cap'],
    'primordium'  => ['Primordium', 'primordium\p{L}*', 'Meyve gövdesinin beliren ilk küçük taslağı.', null],
    'saprotrof'   => ['Saprotrof (çürükçül)', 'saprotrof\p{L}*|çürükçül\p{L}*', 'Ölü bitki ve diğer organik maddeleri parçalayarak beslenen canlı.', null],
    'spor'        => ['Spor', 'spor(?:lar\p{L}*)?(?!\p{L})', 'Mantarın çoğalıp yayılmasını sağlayan mikroskobik hücre.', null],
    'spor_izi'    => ['Spor izi (spor baskısı)', 'spor\s+(?:izi|baskısı)\p{L}*', 'Şapka bir kâğıdın üstünde bekletilince dökülen sporların bıraktığı renkli iz.', null],
    'stipe'       => ['Stipe (sap)', 'stipe(?!\p{L})', 'Mantarın sapı.', 'stipe'],
    'substrat'    => ['Substrat', 'substrat\p{L}*', 'Mantarın üzerinde büyüyüp beslendiği ortam: toprak, odun, saman gibi.', null],
    'volva'       => ['Volva (çanak)', 'volva\p{L}*', 'Evrensel örtünün sap dibinde kalan kese. Toprağa gömülü olabilir.', 'volva'],
    'yalanci'     => ['Yalancı lamel', 'yalancı\s+lamel\p{L}*', 'Ayrı yapraklar olmayan, şapka etinden ayrılmayan damar ya da kıvrımlar.', 'gills'],
];

/**
 * The anatomy plate drawing. With $part it is a small decorative copy with that part filled; without, the labelled plate.
 */
function plate_svg(?string $part = null): string
{
    $paths = [
        'stipe' => 'M158 150 C160 220 150 280 146 336 L214 336 C210 280 200 220 202 150Z',
        'volva' => 'M140 300 C126 330 130 368 180 370 C230 368 234 330 220 300 C206 318 196 306 180 318 C164 306 154 318 140 300Z',
        'ring'  => 'M158 196 C146 214 132 224 126 232 C160 244 200 244 234 232 C228 224 214 214 202 196 C188 204 172 204 158 196Z',
        'gills' => 'M52 138 C110 118 250 118 308 138 C270 172 90 172 52 138Z',
        'cap'   => 'M52 138 C56 62 114 30 180 30 C246 30 304 62 308 138 C250 122 110 122 52 138Z',
    ];
    $svg = $part === null
        ? '<svg class="plate__art" viewBox="0 0 360 400" role="img" aria-label="Şapkalı bir mantar şeması: şapka, lamel, halka, sap ve volva.">'
        : '<svg class="plate__art plate__art--mini" viewBox="40 20 280 360" aria-hidden="true" focusable="false">';
    foreach ($paths as $name => $d) {
        $svg .= '<path data-part="' . $name . '"' . ($name === $part ? ' class="is-on"' : '') . ' d="' . $d . '"/>';
    }
    $svg .= '<path class="plate__lines" d="M170 160 L90 146 M172 164 L120 156 M174 166 L152 163 M186 166 L208 163 M188 164 L240 156 M190 160 L270 146"/>';
    if ($part === null) {
        $svg .= '<text x="14" y="24">şapka</text><text x="14" y="200">lamel</text><text x="262" y="236">halka</text><text x="262" y="284">sap</text><text x="262" y="356">volva</text>'
            . '<path class="plate__lines" d="M56 28 L100 54 M48 188 L88 150 M258 232 L232 230 M258 278 L208 270 M258 350 L224 344"/>';
    }
    return $svg . '</svg>';
}

/**
 * Make the first mention of each term open its card. Takes ALREADY ESCAPED HTML only and touches nothing but text:
 * tags stay as they are, and text inside links, buttons and headings is left alone.
 * $seen is shared by all calls on one page; pass it to glossary_cards() afterwards.
 */
function glossary_link(string $html, array &$seen): string
{
    static $re = null;
    if ($re === null) {
        $alt = [];
        foreach (array_reverse(GLOSSARY) as $id => $term) { // reversed: "spor izi" is tried before "spor"
            $alt[] = "(?<$id>$term[1])";
        }
        $re = '/(?<!\p{L})(?:' . implode('|', $alt) . ')/ui';
    }
    $parts = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    $skip  = 0;
    foreach ($parts as $i => $part) {
        if ($i % 2 === 1) { // a tag
            if (preg_match('/^<(\/?)(a|button|h[1-6])\b/i', $part, $m)) {
                $skip += $m[1] === '' ? 1 : -1;
            }
            continue;
        }
        if ($skip > 0) {
            continue;
        }
        $parts[$i] = preg_replace_callback($re, static function (array $m) use (&$seen): string {
            foreach (GLOSSARY as $id => [, , $definition]) {
                if (($m[$id] ?? '') !== '') {
                    if (isset($seen[$id])) {
                        break;
                    }
                    $seen[$id] = true;
                    return '<button type="button" class="term" popovertarget="g-' . $id . '" title="' . e($definition) . '">' . $m[0] . '</button>';
                }
            }
            return $m[0];
        }, $part) ?? $part; // invalid UTF-8: leave the text as it was
    }
    return implode('', $parts);
}

/** The cards for the terms glossary_link() marked (native popover: no script, Esc and outside click close it). */
function glossary_cards(array $seen): string
{
    $out = '';
    foreach (array_keys($seen) as $id) {
        [$heading, , $definition, $part] = GLOSSARY[$id];
        $out .= '<div class="gloss" id="g-' . $id . '" popover>' . ($part !== null ? plate_svg($part) : '')
            . '<p class="gloss__term">' . e($heading) . '</p><p>' . e($definition) . '</p>'
            . '<p><a href="' . e(BASE_URL) . '/sozluk.php#' . $id . '">Sözlükte aç</a></p>'
            . '<button type="button" class="btn btn--ghost btn--sm" popovertarget="g-' . $id . '" popovertargetaction="hide">Kapat</button></div>';
    }
    return $out;
}
