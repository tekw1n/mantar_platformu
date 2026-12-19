<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/mycelium_test.php

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mycelium.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

$b = mycelium_branches();
check('same seed gives same network', $b === mycelium_branches());
check('seven roots, four levels each', count($b) === 7 * 15);
check('windows stay inside the network step', min(array_column($b, 'from')) >= 2 && max(array_column($b, 'to')) <= 3);

preg_match_all('/-?\d+\.\d/', implode(' ', array_column($b, 'd')), $m);
$ys = array_values(array_filter($m[0], static fn($i) => $i % 2 === 1, ARRAY_FILTER_USE_KEY));
check('network stays under ground', min($ys) >= 362 && max($ys) <= 590);

$svg = mycelium_art();
check('art is well-formed XML', @simplexml_load_string($svg) !== false);
check('five steps', count(MYCELIUM_STEPS) === 5);

exit($fails ? 1 : 0);
