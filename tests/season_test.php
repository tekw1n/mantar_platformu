<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/season_test.php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/season.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

$at = static fn(string $utc): DateTimeImmutable => new DateTimeImmutable($utc, new DateTimeZone('UTC'));
$expected = ['2026-01-15' => 'winter', '2026-02-28' => 'winter', '2026-03-01' => 'spring', '2026-05-31' => 'spring', '2026-06-01' => 'summer',
    '2026-08-31' => 'summer', '2026-09-01' => 'autumn', '2026-11-30' => 'autumn', '2026-12-01' => 'winter'];
$wrong = array_filter($expected, static fn(string $season, string $day): bool => season_of($at("$day 12:00")) !== $season, ARRAY_FILTER_USE_BOTH);
check('season boundaries', $wrong === []);
check('read in Istanbul time, not UTC', season_of($at('2026-02-28 22:00')) === 'spring');

$now = $at('2026-10-10 12:00');
check('selected: valid keys pass', season_selected('spring', $now) === 'spring' && season_selected('all', $now) === 'all');
foreach ([null, '', 'SPRING', 'monsoon', ['spring'], '"><script>'] as $bad) {
    check('selected: junk means current season ' . json_encode($bad), season_selected($bad, $now) === 'autumn');
}

check('set: merged, once, in order', season_set('autumn,summer,autumn,spring') === ['spring', 'summer', 'autumn']);
check('set: no record', season_set(null) === [] && season_set('') === []);

$ring = season_ring(['spring' => 2], 'spring', 'winter', 'http://x/mevsim.php?a="');
check('ring is well-formed XML with the url escaped', @simplexml_load_string($ring) !== false);
check('ring marks the selected quarter only', substr_count($ring, 'aria-current') === 1 && str_contains($ring, 'data-season="spring" aria-current="true"'));

$rows = season_calendar(db());
check('calendar: one row per taxon', count($rows) === (int)db()->query('SELECT COUNT(*) FROM taxa')->fetchColumn()
    && count($rows) === count(array_unique(array_column($rows, 'id'))));
$autumn = (int)db()->query("SELECT COUNT(DISTINCT taxon_id) FROM species_habitats WHERE FIND_IN_SET('autumn', seasons) > 0")->fetchColumn();
check('calendar: autumn count matches the records', count(array_filter($rows, static fn(array $r): bool => in_array('autumn', $r['seasons'], true))) === $autumn);

exit($fails ? 1 : 0);
