<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/glossary_test.php

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/glossary.php';
defined('BASE_URL') || define('BASE_URL', 'http://localhost/x');

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

/** ids linked in a text, in order of appearance */
$ids = static function (string $html): array {
    $seen = [];
    preg_match_all('/popovertarget="g-([a-z_]+)"/', glossary_link($html, $seen), $m);
    return $m[1];
};
$text = static fn(string $html): string => html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');

$seen = [];
$in = e('Lameller serbest; volvayı <script>alert("lamel")</script> kontrol et.');
$out = glossary_link($in, $seen);
check('escaped markup stays escaped', !str_contains($out, '<script') && str_contains($out, '&lt;script&gt;'));
check('visible text is unchanged', $text($out) === $text($in));
check('suffixed forms are found', $ids(e('Lameller var, volvayı ara.')) === ['lamel', 'volva']);
check('first mention only', $ids(e('lamel, lamel, Lamel')) === ['lamel']);

$seen = [];
glossary_link('volva', $seen);
check('first mention only across one page', !str_contains(glossary_link('volva', $seen), 'popovertarget'));

check('longest term wins', $ids('spor izi beyaz; sporlar') === ['spor_izi', 'spor']);
check('false gills are not gills', $ids('Yalancı lameller') === ['yalanci']);
check('concentric bands are not a ring', $ids('eş merkezli halkalı şapka') === []);
check('ring on the stem is', $ids('sarı halkalı sap') === ['annulus']);
check('no match inside a word', $ids('transport, sporcu, hifa, konaklama') === []);
check('tags and attributes are left alone', !str_contains(glossary_link('<p data-x="volva">a</p>', $seen), '<button'));
check('links and headings are left alone', $ids('<a href="#">volva</a><h2>lamel</h2> gleba') === ['gleba']);
check('invalid UTF-8 is returned as it was', glossary_link("volva \xff", $seen) === "volva \xff");

$seen = [];
glossary_link('volva', $seen);
$cards = glossary_cards($seen);
check('card for a marked term, with its drawing', str_contains($cards, 'id="g-volva" popover') && str_contains($cards, 'data-part="volva" class="is-on"'));
check('no terms, no cards', glossary_cards([]) === '');

$bad = [];
foreach (GLOSSARY as $id => [$heading, , , $part]) {
    if (!preg_match('/^[a-z_]+$/', $id) || $ids($heading === 'Pileus (şapka)' ? 'pileus' : mb_strtolower($heading)) === [] || ($part !== null && !str_contains(plate_svg($part), 'is-on'))) {
        $bad[] = $id;
    }
}
check('every term matches its own heading and draws a real part: ' . implode(',', $bad), $bad === []);
check('plate is well-formed XML', @simplexml_load_string(plate_svg()) !== false && @simplexml_load_string(plate_svg('cap')) !== false);

exit($fails ? 1 : 0);
