<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/morph3d_shots_test.php

require_once __DIR__ . '/../tools/shot_server.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

check('image name', shot_filename('before-4-front') === 'before-4-front.png');
check('under angle', shot_filename('p3-base-2-under') === 'p3-base-2-under.png');
check('stats name', shot_filename('after-agx-17-stats') === 'after-agx-17-stats.txt');
foreach (['../x-1-front', 'before-1-front.php', 'before-1-front/..', "before-1-front\n", 'before-x-front', 'before-1-top', ''] as $bad) {
    check('rejects ' . json_encode($bad), shot_filename($bad) === null);
}

exit($fails ? 1 : 0);
