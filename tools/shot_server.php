<?php
declare(strict_types=1);
// Dev only receiver for morph3d_shots.js. Writes to tools/shots/ (git-ignored). Runs ONLY under the built-in server:
//   /opt/lampp/bin/php -S 127.0.0.1:8765 tools/shot_server.php

/** File name for a capture, or null. The name comes from the browser: closed pattern, no path characters. */
function shot_filename(string $name): ?string
{
    if (!preg_match('/^[a-z0-9-]{1,30}-\d{1,6}-(front|quarter|side|bottom|close|under|stats|error|done)$/D', $name, $m)) {
        return null;
    }
    return $name . (in_array($m[1], ['stats', 'error', 'done'], true) ? '.txt' : '.png');
}

if (PHP_SAPI !== 'cli-server') {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        exit;
    }
    return; // included by the test
}

$in   = json_decode((string)file_get_contents('php://input'), true);
$file = is_array($in) && is_string($in['name'] ?? null) && is_string($in['data'] ?? null) ? shot_filename($in['name']) : null;
if ($file === null) {
    http_response_code(400);
    exit;
}
$data = $in['data'];
if (str_ends_with($file, '.png')) {
    $data = base64_decode(substr($data, strlen('data:image/png;base64,')), true);
    if ($data === false || !str_starts_with($data, "\x89PNG")) {
        http_response_code(400);
        exit;
    }
}
is_dir(__DIR__ . '/shots') || mkdir(__DIR__ . '/shots', 0755);
file_put_contents(__DIR__ . "/shots/$file", $data);
