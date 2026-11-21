<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/guides_test.php  (no DB needed)

$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guides.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

check('slug: turkish transliterated', guide_slug('Şiitake Yetiştiriciliği: İlk Adım') === 'siitake-yetistiriciligi-ilk-adim');
check('slug: symbols only is empty', guide_slug('!!!') === '');

[$r, $e] = validate_guide(['title' => 'A', 'category' => 'taxonomy', 'content' => 'x']);
check('valid guide', $e === [] && $r['summary'] === null);
foreach ([
    ['title' => '', 'category' => 'taxonomy', 'content' => 'x'],
    ['title' => '!!!', 'category' => 'taxonomy', 'content' => 'x'],
    ['title' => 'A', 'category' => 'bogus', 'content' => 'x'],
    ['title' => 'A', 'category' => 'taxonomy', 'content' => '  '],
    ['title' => 'A', 'category' => 'taxonomy', 'content' => 'x', 'summary' => str_repeat('a', 501)],
] as $bad) {
    check('rejects ' . json_encode($bad), validate_guide($bad)[1] !== []);
}

check('body escapes html', !str_contains(guide_body_html('<script>alert(1)</script>'), '<script>'));
check('body paragraphs', guide_body_html("a\n\nb") === '<p>a</p><p>b</p>');

exit($fails ? 1 : 0);
