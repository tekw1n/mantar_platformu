<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

/** Import map + module entry of the 3D viewer. Every JS file gets its own ?v=<mtime> URL. */
function morph3d_scripts(): string
{
    $root = dirname(__DIR__);
    $imports = [
        'three'          => 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js',
        'three/addons/'  => 'https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/',
    ];
    // Static imports between submodules carry no ?v=, so remap each file to its own versioned URL.
    $files = glob($root . '/assets/js/mushroom3d/{,geometry/}*.js', GLOB_BRACE) ?: [];
    foreach ($files as $f) {
        $url = BASE_URL . substr($f, strlen($root));
        $imports[$url] = $url . '?v=' . (int)@filemtime($f);
    }
    $v = max(array_map(static fn(string $f): int => (int)@filemtime($f), array_merge([$root . '/assets/js/mushroom3d.js'], $files)));
    return '<script type="importmap">' . json_encode(['imports' => $imports], JSON_UNESCAPED_SLASHES) . '</script>'
        . '<script type="module" src="' . e(BASE_URL) . '/assets/js/mushroom3d.js?v=' . $v . '"></script>';
}
