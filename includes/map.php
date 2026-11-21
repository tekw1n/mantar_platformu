<?php
declare(strict_types=1);
// Leaflet CDN tags (pinned versions + SRI). Returns [head html, foot html].

function leaflet_assets(bool $cluster): array
{
    $u    = 'https://unpkg.com/';
    $link = static fn(string $p, string $h): string => '<link rel="stylesheet" href="' . $u . $p . '" integrity="sha384-' . $h . '" crossorigin="">';
    $js   = static fn(string $p, string $h): string => '<script src="' . $u . $p . '" integrity="sha384-' . $h . '" crossorigin=""></script>';

    $head = $link('leaflet@1.9.4/dist/leaflet.css', 'sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H');
    $foot = $js('leaflet@1.9.4/dist/leaflet.js', 'cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH');
    if ($cluster) {
        $head .= $link('leaflet.markercluster@1.5.3/dist/MarkerCluster.css', 'pmjIAcz2bAn0xukfxADbZIb3t8oRT9Sv0rvO+BR5Csr6Dhqq+nZs59P0pPKQJkEV')
               . $link('leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css', 'wgw+aLYNQ7dlhK47ZPK7FRACiq7ROZwgFNg0m04avm4CaXS+Z9Y7nMu8yNjBKYC+');
        $foot .= $js('leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js', 'eXVCORTRlv4FUUgS/xmOyr66XBVraen8ATNLMESp92FKXLAMiKkerixTiBvXriZr');
    }
    return [$head, $foot];
}
