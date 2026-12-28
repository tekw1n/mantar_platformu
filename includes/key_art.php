<?php
declare(strict_types=1);

/*
 * Pictures for the answers of the identification key. Inline SVG, 200 x 150, decorative: the text of each answer says the same.
 * Same method as cultivation_art.php: art-f = fill, art-s = stroke, art-c-<token> = colour from the --art-* tokens.
 * SAFETY: they show one feature each. All use the same grey-brown, so no picture looks like a species or hints that it can be eaten.
 */

/** Gradients the pictures share. Print once before them; must not be display:none. */
function key_art_defs(): string
{
    $stops = static function (array $stops): string {
        $out = '';
        foreach ($stops as [$at, $c, $o]) {
            $out .= '<stop class="art-c-' . $c . '" offset="' . $at . '" stop-opacity="' . $o . '"/>';
        }
        return $out;
    };
    return '<svg class="art-defs" width="0" height="0" aria-hidden="true" focusable="false"><defs>'
        . '<radialGradient id="key-cap" cx="0.4" cy="0.2" r="0.85">' . $stops([[0, 'cap-light', 1], [0.5, 'cap', 1], [1, 'cap-dark', 1]]) . '</radialGradient>'
        . '<radialGradient id="key-under" cx="0.5" cy="0.45" r="0.55">' . $stops([[0, 'gill-dark', 1], [0.35, 'gill', 1], [0.85, 'gill', 1], [1, 'gill-dark', 1]]) . '</radialGradient>'
        . '<linearGradient id="key-stem">' . $stops([[0, 'gill-dark', 1], [0.3, 'wall-light', 1], [0.6, 'gill', 1], [1, 'cap', 1]]) . '</linearGradient>'
        . '<linearGradient id="key-fall" x1="0" y1="0" x2="0" y2="1">' . $stops([[0, 'ink', 0.45], [1, 'ink', 0]]) . '</linearGradient>'
        . '<linearGradient id="key-soil" x1="0" y1="0" x2="0" y2="1">' . $stops([[0, 'wood-dark', 1], [1, 'straw-deep', 1]]) . '</linearGradient>'
        . '</defs></svg>';
}

/** Picture for one answer, or '' when it has none. */
function key_art(string $question, string $value): string
{
    $body = match ("$question.$value") {
        'yuzey.lamel'   => key_art_gills(),
        'yuzey.gozenek' => key_art_pores(),
        'yuzey.yalanci' => key_art_ridges(),
        'yuzey.petek'   => key_art_pits(),
        'yuzey.beyin'   => key_art_folds(),
        'yuzey.dis'     => key_art_teeth(),
        'yuzey.gleba'   => key_art_underground(),
        'halka.var'     => key_art_stem(true),
        'halka.yok'     => key_art_stem(false),
        'volva.var'     => key_art_base(true),
        'volva.yok'     => key_art_base(false),
        'spor.acik'     => key_art_print(['white', 'grain']),
        'spor.sari'     => key_art_print(['straw-light', 'straw-dark']),
        'spor.kahve'    => key_art_print(['spore-brown', 'ink']),
        'spor.leylak'   => key_art_print(['spore-lilac', 'steel-dark', 'spore-pink']),
        default         => '',
    };
    return $body === '' ? '' : '<svg class="art" viewBox="0 0 200 150" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/** A cap seen from below: the rim at the back, then the underside. */
function key_art_underside(): string
{
    return '<path fill="url(#key-cap)" d="M14 66C16 10 184 10 186 66C186 92 14 92 14 66Z"/>'
        . '<ellipse fill="url(#key-under)" cx="100" cy="66" rx="82" ry="33"/>';
}

/** The stem that comes out of the middle of key_art_underside(). */
function key_art_underside_stem(float $half): string
{
    $l = 100 - $half;
    $r = 100 + $half;
    $top = $half * 0.45; // the stem widens where it meets the cap
    return sprintf('<ellipse class="art-f art-c-ink" opacity="0.28" cx="100" cy="68" rx="%.1f" ry="%.1f"/>', $half * 1.7, $half * 0.62)
        . sprintf('<path fill="url(#key-stem)" d="M%1$.1f 66Q100 %2$.1f %3$.1f 66C%4$.1f 90 %5$.1f 125 %6$.1f 150H%7$.1fC%8$.1f 125 %9$.1f 90 %1$.1f 66Z"/>', $l - 3, 66 - $top, $r + 3, $r - 1, $r, $r + 4, $l - 4, $l, $l + 1)
        . sprintf('<path fill="url(#key-fall)" opacity="0.45" d="M%1$.1f 66Q100 %2$.1f %3$.1f 66L%4$.1f 96H%5$.1fZ"/>', $l - 3, 66 - $top, $r + 3, $r - 0.5, $l + 0.5);
}

function key_art_gills(): string
{
    $long = $short = '';
    for ($i = 0; $i < 72; $i++) {
        $a = $i / 72 * 2 * M_PI;
        $from = $i % 2 ? 0.55 : 0.1; // every other gill is a short one that starts near the rim
        $line = sprintf('M%.1f %.1fL%.1f %.1f', 100 + cos($a) * 82 * $from, 66 + sin($a) * 33 * $from, 100 + cos($a) * 81, 66 + sin($a) * 32.4);
        $i % 2 ? $short .= $line : $long .= $line;
    }
    return key_art_underside()
        . '<path class="art-s art-c-cap-dark" stroke-width="1.3" d="' . $long . '"/><path class="art-s art-c-cap-dark" stroke-width="0.8" d="' . $short . '"/>'
        . key_art_underside_stem(11);
}

function key_art_pores(): string
{
    $dots = '';
    for ($i = 6; $i < 330; $i++) { // sunflower spiral: even spacing without a grid
        $r = sqrt($i / 330) * 0.96;
        $dots .= sprintf('M%.1f %.1fh.1', 100 + cos($i * 2.39996) * 82 * $r, 66 + sin($i * 2.39996) * 33 * $r);
    }
    return key_art_underside() . '<path class="art-s art-c-cap-dark" stroke-width="2.5" d="' . $dots . '"/>' . key_art_underside_stem(18);
}

function key_art_ridges(): string
{
    $ridges = '';
    for ($i = -4; $i <= 4; $i++) { // each blunt ridge climbs from the stem and forks twice before the rim
        $x = 100 + $i * 3.2;
        $mx = 100 + $i * 8.5;
        $my = 88 - abs($i) * 4;
        $ridges .= sprintf('M%.1f 136Q%.1f 108 %.1f %.1f', $x, $x + $i * 0.6, $mx, $my);
        foreach ([-1, 1] as $side) {
            $fx = 100 + $i * 14.5 + $side * 4.6;
            $fy = 62 - abs($i) * 2.6;
            $ridges .= sprintf('M%.1f %.1fQ%.1f %.1f %.1f %.1f', $mx, $my, $mx + $i * 1.6 + $side * 1.5, $my - 10, $fx, $fy);
            $ridges .= sprintf('M%1$.1f %2$.1fL%3$.1f %4$.1fM%1$.1f %2$.1fL%5$.1f %4$.1f', $fx, $fy, $fx + $i * 1.9 - 2.2, 45 - abs($i) * 0.8, $fx + $i * 1.9 + 2.6);
        }
    }
    return '<path fill="url(#key-cap)" d="M16 38C34 14 60 27 84 19C112 11 134 25 154 20C174 17 188 28 184 40C150 54 50 54 16 38Z"/>'
        . '<path class="art-f art-c-gill" d="M16 38C46 47 60 41 84 45C112 50 146 43 184 40C162 68 122 88 117 150H84C80 88 40 68 16 38Z"/>'
        . '<path class="art-s art-c-cap-dark" stroke-width="3.6" d="' . $ridges . '"/><path class="art-s art-c-gill-dark" stroke-width="2" transform="translate(-0.5 -0.3)" d="' . $ridges . '"/>'
        . '<path class="art-s art-c-cap-dark" stroke-width="1.2" d="M16 38C40 68 80 88 84 150M184 40C162 68 122 88 117 150"/>';
}

function key_art_pits(): string
{
    $pits = '';
    for ($row = 0; $row < 6; $row++) {
        $y = 19 + $row * 16.4;
        $half = 43 * sqrt(max(0, 1 - (($y - 59) / 58) ** 2)); // width of the cap at this height
        for ($k = -2; $k <= 2; $k++) {
            $at = ($k + ($row % 2) / 2) / 2.35;
            if (abs($at) > 0.93) {
                continue;
            }
            $w = max(2, $half * 0.35 * sqrt(1 - $at * $at)); // pits get narrower towards the side, so the cap looks round
            $x = 100 + $at * $half * 0.98;
            $pits .= sprintf('M%.1f %.1fL%.1f %.1fL%.1f %.1fL%.1f %.1fL%.1f %.1fL%.1f %.1fZ', $x, $y - 8, $x + $w / 2, $y - 4, $x + $w / 2, $y + 4, $x, $y + 8, $x - $w / 2, $y + 4, $x - $w / 2, $y - 4);
        }
    }
    return '<path fill="url(#key-stem)" d="M84 104C88 120 82 136 80 150H121C118 136 112 120 116 104Z"/>'
        . '<path fill="url(#key-cap)" d="M100 2C128 2 146 34 146 64C146 96 126 118 100 118C74 118 54 96 54 64C54 34 72 2 100 2Z"/>'
        . '<path class="art-s art-c-cap-light" stroke-width="4" stroke-linejoin="round" d="' . $pits . '"/><path class="art-f art-c-ink" opacity="0.78" d="' . $pits . '"/>'
        . '<path class="art-s art-c-cap" stroke-width="1.6" stroke-linejoin="round" opacity="0.9" transform="translate(0 1.200)" d="' . $pits . '"/>';
}

function key_art_folds(): string
{
    $folds = 'M46 62C40 44 58 34 66 46S62 74 78 70S84 40 72 30M86 24C98 18 104 32 96 42S88 62 100 66S118 52 110 40S116 20 128 28'
        . 'M124 44C136 36 148 46 140 56S122 62 126 74S148 78 154 66M52 80C62 74 72 84 66 94M80 84C92 76 104 82 98 92S84 100 88 104M112 84C120 78 132 86 126 96S110 100 112 106M140 88C146 84 152 88 148 96';
    return '<path fill="url(#key-stem)" d="M82 96C86 116 78 136 76 150H126C122 136 114 116 118 96Z"/>'
        . '<path fill="url(#key-cap)" d="M40 84C24 70 32 42 50 38C52 18 80 8 94 16C110 4 138 14 142 32C164 34 174 62 160 78C164 98 140 112 124 104C112 116 90 114 82 106C64 114 40 104 40 84Z"/>'
        . '<path class="art-s art-c-ink" stroke-width="6" opacity="0.6" d="' . $folds . '"/><path class="art-s art-c-cap-light" stroke-width="2.4" opacity="0.8" transform="translate(-3.600 -2.600)" d="' . $folds . '"/>';
}

function key_art_teeth(): string
{
    $rows = '';
    foreach ([[34, 40, 15, 40], [48, 50, 18, 42], [62, 56, 20, 44], [76, 54, 19, 48], [88, 46, 16, 52]] as $r => [$y, $half, $n, $len]) {
        $body = $light = '';
        for ($i = 0; $i < $n; $i++) {
            $at = $i / ($n - 1) * 2 - 1;
            $x = 100 + $at * $half;
            $top = $y - (1 - $at * $at) * 6;
            $l = $len * (1 - abs($at) * 0.3) * (0.84 + ($i * 7 + $r * 3) % 5 * 0.05); // uneven lengths, same on every request
            $body .= sprintf('M%.1f %.1fC%.1f %.1f %.1f %.1f %.1f %.1fC%.1f %.1f %.1f %.1f %.1f %.1fZ', $x - 3.4, $top, $x - 2.8, $top + $l * 0.5, $x - 1.2 + $at, $top + $l * 0.85, $x + $at * 2, $top + $l, $x + 1.4 + $at, $top + $l * 0.85, $x + 2.8, $top + $l * 0.5, $x + 3.4, $top);
            $light .= sprintf('M%.1f %.1fL%.1f %.1f', $x - 1, $top + 6, $x - 0.4 + $at, $top + $l * 0.75);
        }
        $rows .= '<path class="art-f art-c-cap-dark" transform="translate(0.900 1.600)" d="' . $body . '"/><path class="art-f art-c-gill" d="' . $body . '"/><path class="art-s art-c-white" stroke-width="1.2" opacity="0.8" d="' . $light . '"/>';
    }
    return '<path fill="url(#key-soil)" d="M0 0H200V18C150 28 50 28 0 18Z"/><path class="art-s art-c-ink" stroke-width="1.5" opacity="0.3" d="M8 6H60M80 10H150M130 4H192M20 14H50"/>'
        . '<path class="art-f art-c-cap" d="M66 20C46 34 42 70 56 96H144C158 70 154 34 134 20Z"/>'
        . '<path class="art-f art-c-gill" d="M66 20C56 28 54 36 56 42C80 32 120 32 144 42C146 36 144 28 134 20C110 27 88 27 66 20Z"/>' . $rows;
}

function key_art_underground(): string
{
    return '<path class="art-f art-c-sky" d="M0 0H200V40H0Z"/><path fill="url(#key-soil)" d="M0 34C40 28 70 38 110 32S170 30 200 35V150H0Z"/>'
        . '<path class="art-s art-c-leaf" stroke-width="2" d="M18 33Q16 20 10 14M22 33Q24 18 30 12M58 34Q56 22 50 16M62 34Q66 22 70 18M140 32Q138 18 132 13M144 32Q148 20 154 14M182 34Q182 22 176 16"/>'
        . '<path class="art-s art-c-ink" stroke-width="2.500" opacity="0.3" d="M20 60h5M42 118h6M30 92h3M172 62h5M184 104h5M160 134h6M14 134h4M60 50h4"/>'
        . '<path class="art-f art-c-cap-dark" d="M100 50C132 46 152 68 150 94C148 122 126 138 98 136C68 136 50 116 52 90C54 66 72 52 100 50Z"/>'
        . '<path fill="url(#key-under)" d="M100 55C129 52 146 70 145 94C143 118 123 132 98 131C72 131 56 114 57 91C59 70 75 57 100 55Z"/>'
        . '<path class="art-s art-c-cap" stroke-width="2.200" opacity="0.8" d="M66 82Q80 72 84 84T104 84T120 72M64 100Q78 92 86 102T108 100T138 90M76 118Q88 108 98 116T122 114T134 106M92 64Q98 74 108 66T126 68"/>';
}

/** The upper stem under a cap, with a ring or bare. */
function key_art_stem(bool $ring): string
{
    return '<path fill="url(#key-stem)" d="M84 40C86 80 82 120 80 150H122C120 120 114 80 116 40Z"/>'
        . '<path fill="url(#key-cap)" d="M12 44C16 -14 184 -14 188 44C150 34 50 34 12 44Z"/>'
        . '<path fill="url(#key-under)" d="M12 44C50 34 150 34 188 44C150 60 50 60 12 44Z"/>'
        . '<path class="art-s art-c-cap-dark" stroke-width="0.9" d="M94 54L30 44M95 54L52 40M96 54L74 38M104 54L126 38M105 54L148 40M106 54L170 44M100 54V37M90 55L44 49M110 55L156 49"/>'
        . '<path fill="url(#key-stem)" d="M84 50C100 56 100 56 116 50L115 74H85Z"/><path fill="url(#key-fall)" opacity="0.6" d="M84 51C100 57 100 57 116 51L115 74H85Z"/>'
        . ($ring ? '<path fill="url(#key-fall)" d="M83 100H118V122H82Z"/>'
            . '<path class="art-f art-c-wall-light" d="M84 78C74 92 64 98 58 108Q64 106 68 111Q75 106 80 113Q88 108 94 114Q102 109 108 114Q115 108 121 113Q127 106 132 110Q138 105 143 107C136 97 126 92 116 78C108 83 92 83 84 78Z"/>'
            . '<path class="art-s art-c-cap-dark" stroke-width="1.300" d="M84 78C74 92 64 98 58 108Q64 106 68 111Q75 106 80 113Q88 108 94 114Q102 109 108 114Q115 108 121 113Q127 106 132 110Q138 105 143 107C136 97 126 92 116 78C108 83 92 83 84 78Z"/>'
            . '<path class="art-s art-c-cap" stroke-width="0.900" d="M86 84L72 104M92 86L86 107M100 87V109M108 86L114 107M114 84L128 104"/>' : '');
}

/** The foot of the stem in an opened hole in the soil, in a sac or bare. */
function key_art_base(bool $volva): string
{
    return '<path class="art-f art-c-wall" d="M0 0H200V150H0Z"/>'
        . '<path fill="url(#key-soil)" d="M0 52C20 46 34 54 46 52C48 92 58 134 100 136C142 134 152 92 154 52C168 55 182 47 200 52V150H0Z"/>'
        . '<path class="art-s art-c-leaf" stroke-width="2" d="M12 50Q10 38 4 32M16 50Q18 36 24 30M34 52Q32 42 28 36M168 52Q166 40 160 34M172 51Q176 38 182 32M190 50Q190 40 196 34"/>'
        . '<path class="art-s art-c-ink" stroke-width="2.500" opacity="0.3" d="M14 76h5M30 104h5M22 132h6M52 140h4M172 78h5M184 112h5M160 128h6M140 142h5"/>'
        . '<path fill="url(#key-stem)" d="M84 0C86 40 82 76 80 100C80 126 120 126 120 100C118 76 114 40 116 0Z"/>'
        . ($volva ? '<path class="art-f art-c-wall-light" d="M66 62C58 88 58 128 100 130C142 128 142 88 136 60C130 70 126 66 121 76C114 70 108 80 100 78C92 82 86 70 79 77C75 68 70 72 66 62Z"/>'
            . '<path class="art-s art-c-cap-dark" stroke-width="1.500" stroke-linejoin="round" d="M66 62C58 88 58 128 100 130C142 128 142 88 136 60C130 70 126 66 121 76C114 70 108 80 100 78C92 82 86 70 79 77C75 68 70 72 66 62Z"/>'
            . '<path class="art-s art-c-cap" stroke-width="1" d="M72 76C68 96 72 112 82 122M84 82C80 98 84 114 92 124M118 82C122 98 118 114 110 124M130 76C134 96 130 112 120 121"/>' : '');
}

/** Spore prints on a sheet that is half white, half dark, so every colour shows on one of them. */
function key_art_print(array $colours): string
{
    $out = '<path class="art-f art-c-white" d="M10 12H190V75H10Z"/><path class="art-f art-c-dim" d="M10 75H190V138H10Z"/>'
        . '<path class="art-s art-c-steel" stroke-width="1" d="M10 12H190V138H10Z"/>';
    $n = count($colours);
    $r = $n === 2 ? 38 : 27;
    foreach ($colours as $k => $c) {
        $x = 10 + 180 * ($k + 0.5) / $n;
        $d = '';
        for ($i = 0; $i < 44; $i++) {
            $a = $i / 44 * 2 * M_PI;
            $d .= sprintf('M%.1f %.1fL%.1f %.1f', $x + cos($a) * $r * 0.2, 75 + sin($a) * $r * 0.2, $x + cos($a) * $r, 75 + sin($a) * $r);
        }
        $out .= sprintf('<circle class="art-f art-c-%s" cx="%.1f" cy="75" r="%d" opacity="0.55"/>', $c, $x, $r)
            . '<path class="art-s art-c-' . $c . '" stroke-width="2.6" d="' . $d . '"/>'
            . sprintf('<circle class="art-s art-c-steel-dark" cx="%.1f" cy="75" r="%d" stroke-width="0.7" opacity="0.6"/>', $x, $r + 1);
    }
    return $out;
}
