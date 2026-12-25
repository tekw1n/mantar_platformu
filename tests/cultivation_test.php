<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/cultivation_test.php

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/cultivation.php';
require_once __DIR__ . '/../includes/cultivation_art.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

check('valid answers and skip are kept', cult_answers(['yer' => 'ev', 'sure' => CULT_SKIP]) === ['yer' => 'ev', 'sure' => CULT_SKIP]);
check('unknown questions, values and arrays are dropped', cult_answers(['x' => 'ev', 'yer' => '<b>', 'malzeme' => ['kit'], 'sure' => '0']) === []);

$fits = static fn(array $a): array => array_keys(cult_match($a)['fit']);
$all = array_keys(CULT_SPECIES);
check('no answer and all skipped keep every species', $fits([]) === $all && $fits(array_fill_keys(array_keys(CULT_QUESTIONS), CULT_SKIP)) === $all);
check('ranges that only touch do not match: enoki 7-15', !in_array('enoki', $fits(['sicaklik' => 'ilik']), true) && in_array('enoki', $fits(['sicaklik' => 'serin']), true));
check('below 10 °C leaves only enoki', $fits(['sicaklik' => 'cok-serin']) === ['enoki']);
check('above 25 °C leaves only shiitake logs (warm strains) and gives a reason for the rest', $fits(['sicaklik' => 'sicak']) === ['sitake']
    && count(array_filter(cult_match(['sicaklik' => 'sicak'])['unfit'], static fn(array $u): bool => isset($u['reasons']['sicaklik']))) === count($all) - 1);
check('one method must satisfy all answers: a log is never quick', $fits(['malzeme' => 'kutuk', 'sure' => 'mevsim']) === []);
check('a log fits with patience', $fits(['malzeme' => 'kutuk', 'sure' => 'yil']) === ['sitake', 'aslan-yelesi']);
check('a first try never gets a pressure vessel', array_filter(array_merge(...array_values(cult_match(['deneyim' => 'ilk'])['fit'])), static fn(array $m): bool => $m['pressure']) === []);
check('the closest method gives the reason', cult_match(['malzeme' => 'kompost', 'yer' => 'bahce'])['unfit']['kultur-mantari']['reasons'] === ['yer' => 'Uygun yer: Evin içi / Bodrum, kiler ya da garaj.']);
check('a kit without a sourced duration is not excluded by the wait', in_array('kavak-mantari', $fits(['malzeme' => 'kit', 'sure' => 'ay']), true));

$badKeys = $noSource = $badRange = $badEnum = $noWarning = [];
foreach (CULT_SPECIES as $slug => $s) {
    $cited = array_map(static fn(string $k): array => $s[$k], ['spawn', 'humidity', 'light', 'air']);
    $cited[] = [$s['intro'], $s['intro_src']];
    foreach ($s['problems'] as [, $fix, $src]) {
        $cited[] = [$fix, $src];
    }
    foreach ($s['methods'] as $m) {
        [$min, $max, $src] = $m['fruit'];
        if ($min >= $max) {
            $badRange[] = $slug;
        }
        array_push($cited, ["$min-$max", $src], $m['time'], ...$m['steps']);
        if (!isset(CULT_LEVELS[$m['level']], CULT_QUESTIONS['malzeme'][2][$m['material']], CULT_QUESTIONS['deneyim'][2][$m['needs']])
            || ($m['wait'] !== null && !isset(CULT_QUESTIONS['sure'][2][$m['wait']])) || array_diff($m['place'], array_keys(CULT_QUESTIONS['yer'][2]))) {
            $badEnum[] = $slug;
        }
        if (!$m['pressure'] && preg_match('/steril(ize|izasyon)|psi/u', implode(' ', array_column($m['steps'], 0)))) {
            $noWarning[] = "$slug: {$m['title']}";
        }
    }
    foreach ($cited as [$text, $src]) {
        if (array_diff($src, array_keys(CULT_SOURCES))) {
            $badKeys[] = "$slug: $text";
        }
        if (!$src && preg_match('/\d/', $text)) {
            $noSource[] = "$slug: $text";
        }
    }
}
check('every source key exists ' . implode(', ', $badKeys), $badKeys === []);
check('every number has a source ' . implode(', ', $noSource), $noSource === []);
check('min is below max', $badRange === []);
check('methods use known levels, places, materials and waits', $badEnum === []);
check('a sterilising method carries the pressure warning ' . implode(', ', $noWarning), $noWarning === []);
check('every source is used and has an https URL', cult_sources_in([CULT_SPECIES, CULT_PROBLEMS, ['nchfp', 'morel', 'truf']]) === array_keys(CULT_SOURCES)
    && array_filter(CULT_SOURCES, static fn(array $s): bool => !str_starts_with($s[1], 'https://')) === []);

// Step pictures: a broken tag, a doubled id or a colour class without a rule would only show as a wrong drawing.
$art = '<div>' . cult_art_defs() . implode('', array_map(cult_art(...), range(1, 5))) . '</div>';
$css = (string)file_get_contents(__DIR__ . '/../assets/css/style.css');
preg_match_all('/ id="([^"]+)"/', $art, $ids);
preg_match_all('/(?:href="|url\()#([^")]+)/', $art, $refs);
preg_match_all('/art-c-([a-z-]+)/', $art, $colours);
$noRule = array_filter(array_unique($colours[1]), static fn(string $c): bool => !str_contains($css, ".art-c-$c { --c: var(--art-$c); }") || !str_contains($css, "--art-$c: #"));
check('step pictures are well-formed', @simplexml_load_string($art) !== false);
check('step pictures: ids are unique and every reference exists', count($ids[1]) === count(array_unique($ids[1])) && array_diff($refs[1], $ids[1]) === []);
check('step pictures: every colour has a rule and a token ' . implode(', ', $noRule), $noRule === []);
check('step pictures are the same on every request', cult_art(3) === cult_art(3));

exit($fails ? 1 : 0);
