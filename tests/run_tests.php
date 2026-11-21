<?php
declare(strict_types=1);
// Run all tests: /opt/lampp/bin/php tests/run_tests.php

$failed = [];
$files  = glob(__DIR__ . '/*_test.php') ?: [];
sort($files);
foreach ($files as $f) {
    $name = basename($f);
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($f) . ' 2>&1', $out, $code);
    $pass = count(preg_grep('/^PASS /', $out));
    $fail = count(preg_grep('/^FAIL /', $out));
    printf("%-24s %s  (pass %d, fail %d)\n", $name, $code === 0 ? 'OK  ' : 'FAIL', $pass, $fail);
    if ($code !== 0) {
        $failed[] = $name;
        echo implode("\n", array_filter($out, static fn($l) => !str_starts_with($l, 'PASS '))) . "\n";
    }
    $out = [];
}
echo "\n" . (count($files) - count($failed)) . '/' . count($files) . " test files passed\n";
exit($failed ? 1 : 0);
