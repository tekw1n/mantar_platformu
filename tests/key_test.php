<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/key_test.php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/key.php';
require_once __DIR__ . '/../includes/key_art.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

$t = static fn(string $n, array $traits): array => ['scientific_name' => $n, 'traits' => $traits + ['yuzey' => [], 'halka' => [], 'volva' => [], 'spor' => [], 'ortam' => [], 'mevsim' => []]];
$taxa = [
    $t('A', ['yuzey' => ['lamel'], 'halka' => ['var'], 'volva' => ['var'], 'spor' => ['acik'], 'ortam' => ['4'], 'mevsim' => ['autumn']]),
    $t('B', ['yuzey' => ['gozenek'], 'halka' => ['yok'], 'volva' => ['yok'], 'spor' => ['kahve'], 'ortam' => ['3'], 'mevsim' => ['summer']]),
    $t('C', []),
];
$names = static fn(array $a) => implode('', array_column(key_candidates($taxa, $a), 'scientific_name'));
check('no answers keeps everything', $names([]) === 'ABC');
foreach (['yuzey' => 'lamel', 'halka' => 'var', 'volva' => 'var', 'spor' => 'acik', 'ortam' => '4', 'mevsim' => 'autumn'] as $id => $v) {
    check("filter $id; an empty record is never excluded", $names([$id => $v]) === 'AC');
}
check('skip filters nothing', $names(['yuzey' => KEY_SKIP, 'volva' => KEY_SKIP]) === 'ABC');
check('unrecorded traits are reported', key_candidates($taxa, ['halka' => 'var', 'volva' => KEY_SKIP])[1]['unrecorded'] === ['halka']);

$deadly = [$t('D', ['ortam' => ['4'], 'mevsim' => ['autumn'], 'volva' => ['var']]) + ['edibility' => 'deadly']];
check('habitat and season never drop a deadly taxon', count(key_candidates($deadly, ['ortam' => '3', 'mevsim' => 'spring'])) === 1
    && key_candidates($deadly, ['ortam' => '3'])[0]['kept'] === ['ortam']);
$ringed = $t('R', ['yuzey' => ['lamel'], 'halka' => ['var'], 'volva' => ['var']]);
foreach (['halka', 'volva'] as $id) {
    check("$id=yok keeps a deadly taxon that records one", (key_candidates([$ringed + ['edibility' => 'deadly']], [$id => 'yok'])[0]['kept'] ?? null) === [$id]);
    check("$id=yok still drops an edible one", key_candidates([$ringed + ['edibility' => 'edible']], [$id => 'yok']) === []);
}
check('seeing a ring stays hard', key_candidates([$t('N', ['halka' => ['yok']]) + ['edibility' => 'deadly']], ['halka' => 'var']) === []);
check('spore surface stays hard for a deadly taxon', key_candidates([$ringed + ['edibility' => 'deadly']], ['yuzey' => 'gozenek']) === []);

$hab = [3 => 'x', 4 => 'y'];
check('answers: known values pass', key_answers(['yuzey' => 'lamel', 'ortam' => '4', 'mevsim' => 'winter', 'volva' => KEY_SKIP], $hab)
    === ['yuzey' => 'lamel', 'volva' => KEY_SKIP, 'ortam' => '4', 'mevsim' => 'winter']);
check('answers: junk is dropped', key_answers(['yuzey' => 'x', 'halka' => ['var'], 'ortam' => '99', 'spor' => "acik' OR 1=1", 'hack' => '1'], $hab) === []);

check('spore families', key_spore_families('Beyaz-leylak grisi') === ['acik', 'leylak'] && key_spore_families('Zeytin kahverengi') === ['kahve']
    && key_spore_families('Krem-soluk sarı') === ['acik', 'sari'] && key_spore_families(null) === [] && key_spore_families('??') === []);

[$real, $habitats] = key_load(db());
check('db: every taxon loads once', count($real) === (int)db()->query('SELECT COUNT(*) FROM taxa')->fetchColumn());
$ids = static fn(array $a): array => array_column(key_candidates($real, $a), 'scientific_name');
$found = $ids(['yuzey' => 'lamel', 'halka' => 'var', 'volva' => 'var', 'spor' => 'acik', 'mevsim' => 'autumn']);
check('db: the deadly pair stays together', in_array('Amanita caesarea', $found, true) && in_array('Amanita phalloides', $found, true));
$caesarea = (int)db()->query("SELECT id FROM taxa WHERE scientific_name = 'Amanita caesarea'")->fetchColumn();
check('db: hanging teeth lead to Hericium only', $ids(['yuzey' => 'dis']) === ['Hericium erinaceus']);
check('db: warnings name the deadly double even when only one side is a candidate', in_array('Amanita phalloides', array_column(key_warnings(db(), [$caesarea]), 'scientific_name'), true));
check('db: no candidates, no warnings', key_warnings(db(), []) === []);

check('every question has a short step name, in the same order', array_keys(KEY_STEPS) === array_keys(KEY_QUESTIONS));
foreach (KEY_QUESTIONS as $id => [, , $opts]) {
    check("$id: every fixed answer has a hint, and no hint is left over", array_keys(KEY_HINTS[$id] ?? []) === array_keys($opts));
    if (in_array($id, ['yuzey', 'halka', 'volva', 'spor'], true)) {
        $art = array_map(static fn(string $v): string => key_art($id, $v), array_map('strval', array_keys($opts)));
        check("$id: every answer has its own picture, all valid XML", !in_array('', $art, true) && count(array_unique($art)) === count($opts)
            && !in_array(false, array_map(static fn(string $svg): bool => simplexml_load_string($svg) !== false, $art), true));
    }
}
// A colour class without a rule or a reference without its gradient would only show as a wrong drawing.
$art = key_art_defs();
foreach (KEY_QUESTIONS as $id => [, , $opts]) {
    $art .= implode('', array_map(static fn(int|string $v): string => key_art($id, (string)$v), array_keys($opts)));
}
$css = (string)file_get_contents(__DIR__ . '/../assets/css/style.css');
preg_match_all('/ id="([^"]+)"/', $art, $artIds);
preg_match_all('/(?:href="|url\()#([^")]+)/', $art, $refs);
preg_match_all('/art-c-([a-z-]+)/', $art, $colours);
$noRule = array_filter(array_unique($colours[1]), static fn(string $c): bool => !str_contains($css, ".art-c-$c { --c: var(--art-$c); }") || !str_contains($css, "--art-$c: #"));
check('pictures: ids are unique and every reference exists', count($artIds[1]) === count(array_unique($artIds[1])) && array_diff($refs[1], $artIds[1]) === []);
check('pictures: every colour has a rule and a token ' . implode(', ', $noRule), $noRule === []);
check('no picture for an unknown answer', key_art('yuzey', KEY_SKIP) === '' && key_art('ortam', '4') === '');

$rows = key_warnings(db(), array_map('intval', array_column($real, 'id')));
$groups = key_warning_groups($rows);
$pairs = static fn(array $r): array => array_map(static fn(array $w): string => $w['of_id'] . '-' . $w['id'], $r);
$flat = $pairs(array_merge(...array_column($groups, 'pairs')));
$all = $pairs($rows);
sort($flat);
sort($all);
check('db: grouping keeps every pair', $flat === $all && count($all) > count($groups));
check('db: one group per dangerous taxon', count(array_unique(array_column($groups, 'id'))) === count($groups));
$risks = array_column($groups, 'risk_level');
check('db: deadly groups come first', $risks === array_merge(array_keys($risks, 'deadly') ? array_fill(0, count(array_keys($risks, 'deadly')), 'deadly') : [], array_fill(0, count(array_keys($risks, 'high')), 'high')));
$mixed = key_warning_groups([['id' => 1, 'of_id' => 5, 'risk_level' => 'deadly'], ['id' => 2, 'of_id' => 5, 'risk_level' => 'high'], ['id' => 1, 'of_id' => 6, 'risk_level' => 'high']]);
check('a taxon with two risks shows the worse one', array_column($mixed, 'risk_level', 'id') === [1 => 'deadly', 2 => 'high'] && count($mixed[0]['pairs']) === 2);

exit($fails ? 1 : 0);
