<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/stickers_test.php

require_once __DIR__ . '/../includes/stickers.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

foreach (array_keys(STICKERS) as $name) {
    check("$name is well-formed XML", @simplexml_load_string(sticker($name)) !== false);
}

exit($fails ? 1 : 0);
