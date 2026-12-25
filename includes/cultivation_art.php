<?php
declare(strict_types=1);

/*
 * The five pictures of "Yetiştirme nasıl işler?": one straw bag of oyster mushrooms, from soaking to harvest.
 * Inline SVG, 480 x 360, decorative (the text next to each picture says the same). Colours are --art-* tokens in style.css.
 * Class pairs: art-f = fill, art-s = stroke, and art-c-<token> sets the colour of either one or of a gradient stop.
 * Straw, grain and hyphae come from a fixed seed, so every request draws the same picture.
 * SAFETY: caps stay grey-brown. An orange cap would look like the poisonous Omphalotus the site warns about.
 */

const CULT_ART_BAG = 'M186 98C168 105 159 124 157 150C153 200 152 250 159 291Q161 305 178 306L302 306Q319 305 321 291C328 250 327 200 323 150C321 124 312 105 294 98C272 90 252 88 250 78L230 78C228 88 208 90 186 98Z';

/** Slits in the bag [x, y]; the same places in every picture, because the mushrooms must come out of them. */
const CULT_ART_SLITS = [[172, 178], [268, 160], [222, 226], [306, 232], [184, 276], [270, 280]];

/** Next number in 0..1 from a small fixed-seed generator; leaves PHP's own random state alone. */
function cult_art_rand(int &$seed): float
{
    $seed = ($seed * 1103515245 + 12345) & 0x7fffffff;
    return ($seed >> 8) / 0x7fffff;
}

/** Loose cut straw in a box. Each layer is one path drawn dark, coloured, then as a thin light edge, so stalks look round. One seed per call: it names the paths. */
function cult_art_straw(int $seed, int $perLayer, float $x1, float $y1, float $x2, float $y2, float $spread = 1.35, float $width = 2.8): string
{
    $out = '';
    $name = "art-straw-$seed-";
    foreach (['straw-deep', 'straw-dark', 'straw', 'straw-light', 'straw', 'straw-light'] as $layer => $tone) {
        $d = '';
        $id = $name . $layer;
        for ($i = 0; $i < $perLayer; $i++) {
            $x = $x1 + cult_art_rand($seed) * ($x2 - $x1);
            $y = $y1 + cult_art_rand($seed) * ($y2 - $y1);
            $a = (cult_art_rand($seed) * 2 - 1) * $spread;
            $l = 34 + cult_art_rand($seed) * 40;
            $dx = cos($a) * $l;
            $dy = sin($a) * $l;
            $d .= sprintf('M%.0f %.0fl%.0f %.0f', $x - $dx / 2, $y - $dy / 2, $dx, $dy);
        }
        // The class sits on the group: a class on the path itself would win over the one on <use>.
        $out .= '<g class="art-s art-c-straw-deep" stroke-width="' . ($width + 1.1) . '"><path id="' . $id . '" d="' . $d . '"/></g>'
            . '<use href="#' . $id . '" class="art-s art-c-' . $tone . '" stroke-width="' . $width . '"/>'
            . '<use href="#' . $id . '" y="-0.6" class="art-s art-c-white" stroke-width="0.7" opacity="0.45"/>';
    }
    return $out;
}

/** Branching white threads that grow outwards from [x, y]. */
function cult_art_hyphae(int $seed, float $x, float $y, float $reach, int $arms = 11): string
{
    $thick = $thin = '';
    for ($i = 0; $i < $arms; $i++) {
        $a = ($i + cult_art_rand($seed) * 0.8) / $arms * 2 * M_PI;
        [$px, $py] = [$x, $y];
        $thick .= sprintf('M%.1f %.1f', $px, $py);
        for ($k = 0; $k < 5; $k++) {
            $a += (cult_art_rand($seed) - 0.5) * 0.9;
            $px += cos($a) * $reach / 5;
            $py += sin($a) * $reach / 5;
            $thick .= sprintf('L%.1f %.1f', $px, $py);
            foreach ([-1, 1] as $side) {
                $b = $a + $side * (0.5 + cult_art_rand($seed) * 0.6);
                $l = $reach * (0.12 + cult_art_rand($seed) * 0.2);
                $thin .= sprintf('M%.1f %.1fq%.1f %.1f %.1f %.1f', $px, $py, cos($a) * $l * 0.6, sin($a) * $l * 0.6, cos($b) * $l, sin($b) * $l);
            }
        }
    }
    return '<path class="art-s art-c-white" stroke-width="1.5" stroke-linejoin="round" opacity="0.9" d="' . $thick . '"/>'
        . '<path class="art-s art-c-white" stroke-width="0.8" opacity="0.8" d="' . $thin . '"/>';
}

/** White grains of spawn at the given places [x, y, angle]. */
function cult_art_grains(array $places): string
{
    $out = '';
    foreach ($places as [$x, $y, $a]) {
        $out .= sprintf('<use href="#art-grain" transform="translate(%.0f %.0f) rotate(%.0f)"/>', $x, $y, $a);
    }
    return $out;
}

/** One oyster mushroom: short stem and gills that run down it, below a shelf-shaped cap. The stem starts at [x, y]. */
function cult_art_cap(float $x, float $y, float $w, float $turn): string
{
    $h = $w * 0.62;
    $gills = '';
    for ($i = -6; $i <= 6; $i++) {
        $gills .= sprintf('M%.1f %.1fQ%.1f %.1f %.1f %.1f', $i / 6.6 * $w / 2, -$h * (1 - abs($i) * 0.012), $i / 6 * $w * 0.2, -$h * 0.55, $i / 6 * $w * 0.075, -$h * 0.12);
    }
    return sprintf('<g transform="translate(%.1f %.1f) rotate(%.0f)">', $x, $y, $turn)
        . sprintf('<path fill="url(#art-gill)" d="M%1$.1f %2$.1fC%3$.1f %4$.1f %5$.1f %6$.1f %10$.1f 1Q0 6 %11$.1f 1C%7$.1f %6$.1f %8$.1f %4$.1f %9$.1f %2$.1fZ"/>', -$w / 2, -$h, -$w * 0.34, -$h * 0.5, -$w * 0.1, -$h * 0.4, $w * 0.1, $w * 0.34, $w / 2, -$w * 0.06, $w * 0.06)
        . '<path class="art-s art-c-gill-dark" stroke-width="0.9" opacity="0.75" d="' . $gills . '"/>'
        . sprintf('<path fill="url(#art-cap)" d="M%1$.1f %2$.1fC%3$.1f %4$.1f %5$.1f %6$.1f 0 %6$.1fS%7$.1f %4$.1f %8$.1f %2$.1fC%9$.1f %10$.1f %11$.1f %12$.1f 0 %13$.1fS%14$.1f %10$.1f %1$.1f %2$.1fZ"/>',
            -$w * 0.51, -$h, -$w * 0.56, -$h * 1.42, -$w * 0.27, -$h * 1.72, $w * 0.56, $w * 0.51, $w * 0.47, -$h * 0.84, $w * 0.2, -$h * 0.83, -$h * 0.87, -$w * 0.46)
        . sprintf('<path class="art-s art-c-cap-light" stroke-width="1.4" opacity="0.9" d="M%.1f %.1fQ%.1f %.1f 0 %.1fT%.1f %.1f"/>', -$w * 0.47, -$h * 0.95, -$w * 0.24, -$h * 0.82, -$h * 0.88, $w * 0.47, -$h * 0.95)
        . sprintf('<ellipse class="art-f art-c-white" opacity="0.14" cx="%.1f" cy="%.1f" rx="%.1f" ry="%.1f" transform="rotate(-9 %1$.1f %2$.1f)"/></g>', -$w * 0.14, -$h * 1.45, $w * 0.2, $h * 0.1);
}

/** A cluster at a slit: caps overlap like shelves, the upper ones behind. $caps = [dx, dy, width, turn]. */
function cult_art_cluster(array $at, array $caps): string
{
    $out = sprintf('<ellipse fill="url(#art-shade)" cx="%d" cy="%d" rx="34" ry="24"/>', $at[0], $at[1] + 2);
    foreach ($caps as [$dx, $dy, $w, $turn]) {
        $out .= cult_art_cap($at[0] + $dx, $at[1] + $dy, $w, $turn);
    }
    return $out;
}

/** Wall, table and the soft light every picture shares. $wall = gradient id of the wall. */
function cult_art_room(string $wall): string
{
    return '<rect width="480" height="360" fill="url(#' . $wall . ')"/>'
        . '<rect y="282" width="480" height="78" fill="url(#art-table)"/>'
        . '<path class="art-s art-c-wood-dark" stroke-width="1" opacity="0.35" d="M0 300q120-5 240 1t240-3M0 322q90 6 210 0t270 4M0 345q150-7 300 0t180-2"/>'
        . '<path class="art-s art-c-wood-light" stroke-width="1.5" opacity="0.7" d="M0 283H480"/>';
}

/** Closed bag: plastic, straw, whatever grows inside ($inside), slits, folds and tie. */
function cult_art_bag(string $inside): string
{
    $slits = '';
    foreach (CULT_ART_SLITS as [$x, $y]) {
        $slits .= sprintf('<path class="art-s art-c-ink" stroke-width="1.8" opacity="0.6" d="M%d %dl10-7"/><path class="art-s art-c-white" stroke-width="1" opacity="0.7" d="M%d %dl10-7"/>', $x - 5, $y + 3, $x - 4, $y + 5);
    }
    return '<ellipse fill="url(#art-shadow)" cx="252" cy="306" rx="124" ry="17"/>'
        . '<g clip-path="url(#art-bag-clip)"><use href="#art-bag-straw"/>' . $inside
        . '<path fill="url(#art-round)" d="' . CULT_ART_BAG . '"/>' . $slits
        . '<path class="art-s art-c-white" stroke-width="2" opacity="0.45" d="M236 88q-34 14-52 46M243 88q-6 22-14 34M246 88q30 14 46 42M250 88q34 10 58 30"/>'
        . '<path class="art-s art-c-ink" stroke-width="1.2" opacity="0.2" d="M233 88q-34 12-56 40M247 90q22 18 34 42M160 296q40-10 70-2t92-2"/>'
        . '<path class="art-f art-c-white" opacity="0.4" d="M174 136q-9 62-3 128q7 5 9-1q-6-66 4-124q-3-9-10-3z"/>'
        . '<path class="art-f art-c-white" opacity="0.25" d="M306 140q9 40 7 74q-5 4-7-1q2-36-5-68q0-7 5-5z"/></g>'
        . '<path class="art-s art-c-plastic" stroke-width="1.6" opacity="0.9" d="' . CULT_ART_BAG . '"/>'
        . '<path fill="url(#art-neck)" d="M231 76C226 60 213 49 205 40C216 43 224 36 231 43C238 35 246 36 250 43C258 36 266 42 276 40C266 51 254 61 249 76Z"/>'
        . '<path class="art-s art-c-plastic" stroke-width="1.2" opacity="0.8" d="M231 76C226 60 213 49 205 40C216 43 224 36 231 43C238 35 246 36 250 43C258 36 266 42 276 40C266 51 254 61 249 76M236 74q-2-16-8-28M240 74q1-18 0-30M245 74q4-16 12-28"/>'
        . '<rect class="art-f art-c-tie" x="227" y="73" width="26" height="8" rx="4"/><path class="art-s art-c-white" stroke-width="1.2" opacity="0.4" d="M230 75.500H250"/>';
}

/** Gradients and shapes that several pictures use. Print once, before the first picture; must not be display:none. */
function cult_art_defs(): string
{
    $stops = static function (array $stops): string {
        $out = '';
        foreach ($stops as [$at, $c, $o]) {
            $out .= '<stop class="art-c-' . $c . '" offset="' . $at . '" stop-opacity="' . $o . '"/>';
        }
        return $out;
    };
    $down  = static fn(string $id, array $s): string => '<linearGradient id="art-' . $id . '" x1="0" y1="0" x2="0" y2="1">' . $stops($s) . '</linearGradient>';
    $right = static fn(string $id, array $s): string => '<linearGradient id="art-' . $id . '">' . $stops($s) . '</linearGradient>';
    $spot  = static fn(string $id, array $s): string => '<radialGradient id="art-' . $id . '">' . $stops($s) . '</radialGradient>';

    return '<svg class="art-defs" width="0" height="0" aria-hidden="true" focusable="false"><defs>'
        . $down('wall', [[0, 'wall-light', 1], [1, 'wall', 1]])
        . $down('dim', [[0, 'dim', 1], [1, 'dim-light', 1]])
        . $down('table', [[0, 'wood-light', 1], [0.15, 'wood', 1], [1, 'wood-dark', 1]])
        . $right('round', [[0, 'ink', 0.5], [0.16, 'ink', 0.12], [0.36, 'white', 0.12], [0.62, 'ink', 0.03], [0.86, 'ink', 0.24], [1, 'ink', 0.55]])
        . $down('neck', [[0, 'white', 0.75], [1, 'plastic', 0.9]])
        . $right('steel', [[0, 'steel-dark', 1], [0.12, 'steel', 1], [0.26, 'white', 1], [0.42, 'steel', 1], [0.7, 'steel-dark', 1], [0.88, 'steel', 1], [1, 'steel-dark', 1]])
        . $right('tub', [[0, 'tub-dark', 1], [0.25, 'tub-light', 1], [0.55, 'tub', 1], [1, 'tub-dark', 1]])
        . $down('water', [[0, 'water-dark', 1], [1, 'water', 1]])
        . $down('gill', [[0, 'gill', 1], [0.7, 'white', 1], [1, 'gill', 1]])
        . '<radialGradient id="art-cap" cx="0.5" cy="0.25" r="0.75">' . $stops([[0, 'cap-dark', 1], [0.55, 'cap', 1], [1, 'cap-light', 1]]) . '</radialGradient>'
        . $spot('shadow', [[0, 'ink', 0.5], [0.6, 'ink', 0.25], [1, 'ink', 0]])
        . $spot('shade', [[0, 'ink', 0.32], [1, 'ink', 0]])
        . $spot('fuzz', [[0, 'white', 0.8], [0.5, 'white', 0.5], [1, 'white', 0]])
        . $spot('steam', [[0, 'white', 0.75], [1, 'white', 0]])
        . $spot('glow', [[0, 'sun', 0.9], [1, 'sun', 0]])
        . '<clipPath id="art-tub-clip"><path d="M88 0H352V178A132 30 0 0 1 88 178Z"/></clipPath>'
        . '<clipPath id="art-pot-clip"><path d="M118 0H342V132A112 25 0 0 1 118 132Z"/></clipPath>'
        . '<clipPath id="art-open-clip"><path d="M157 190Q240 160 323 190C326 220 327 255 321 291Q319 305 302 306H178Q161 305 159 291C152 255 153 220 157 190Z"/></clipPath>'
        . '<clipPath id="art-bag-clip"><path d="' . CULT_ART_BAG . '"/></clipPath>'
        . '<g id="art-grain"><ellipse class="art-f art-c-grain-dark" rx="5.4" ry="3.7" cy="0.7"/><ellipse class="art-f art-c-grain" rx="4.8" ry="3.1"/><ellipse class="art-f art-c-white" rx="2.4" ry="1.1" cx="-1" cy="-1"/></g>'
        . '<g id="art-bag-straw"><path class="art-f art-c-straw-dark" d="' . CULT_ART_BAG . '"/>' . cult_art_straw(7, 52, 150, 92, 330, 306) . '</g>'
        . '</defs></svg>';
}

/** Picture of step 1-5 (escaped, static SVG). */
function cult_art(int $step): string
{
    $body = match ($step) {
        1 => cult_art_soak(),
        2 => cult_art_heat(),
        3 => cult_art_spawn(),
        4 => cult_art_wait(),
        5 => cult_art_harvest(),
    };
    return '<svg class="art" viewBox="0 0 480 360" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/** Step 1: cut straw soaking in a tub, more of it ready on the table. */
function cult_art_soak(): string
{
    return cult_art_room('art-wall')
        . '<circle fill="url(#art-glow)" cx="60" cy="60" r="210" opacity="0.5"/>'
        . '<ellipse fill="url(#art-shadow)" cx="224" cy="310" rx="166" ry="20"/>'
        // tub: back rim, water, straw standing out of it, front wall
        . '<ellipse class="art-f art-c-tub-dark" cx="220" cy="178" rx="146" ry="36"/><ellipse fill="url(#art-water)" cx="220" cy="180" rx="132" ry="30"/>'
        . '<g clip-path="url(#art-tub-clip)">' . cult_art_straw(21, 30, 122, 152, 318, 192, 1.1) . '</g>'
        . '<path fill="url(#art-tub)" d="M74 178A146 36 0 0 0 366 178L340 292Q336 312 312 313H128Q104 312 100 292Z"/>'
        . '<path class="art-s art-c-tub-light" stroke-width="5" d="M74 178A146 36 0 0 0 366 178"/><path class="art-s art-c-tub-dark" stroke-width="1.5" opacity="0.6" d="M77 185A146 36 0 0 0 363 185M92 252Q220 286 348 252M95 262Q220 296 345 262"/>'
        . '<path class="art-f art-c-white" opacity="0.18" d="M112 208q16 7 30 10l8 88h-18q-10-2-11-12z"/>'
        . '<path class="art-s art-c-tub-dark" stroke-width="7" d="M76 196q-20 16-2 38M364 196q20 16 2 38"/>'
        // water on the rim
        . '<path class="art-f art-c-water" d="M176 214q7 12 0 17q-7-5 0-17zM262 214q6 10 0 15q-6-5 0-15z"/><path class="art-s art-c-white" stroke-width="1.4" opacity="0.8" d="M174 224v3M260 223v2"/>'
        // cut straw on the table
        . '<ellipse fill="url(#art-shadow)" cx="408" cy="322" rx="70" ry="13"/>' . cult_art_straw(5, 15, 388, 290, 432, 318, 0.4);
}

/** Step 2: straw in a hot water bath below boiling, with a probe thermometer. */
function cult_art_heat(): string
{
    $steam = '';
    foreach ([[170, 92, 34, 52], [206, 52, 38, 50], [252, 78, 36, 58], [292, 40, 40, 46], [226, 18, 46, 38]] as [$x, $y, $rx, $ry]) {
        $steam .= "<ellipse fill=\"url(#art-steam)\" cx=\"$x\" cy=\"$y\" rx=\"$rx\" ry=\"$ry\"/>";
    }
    return cult_art_room('art-wall')
        // tiles behind the cooker
        . '<path class="art-s art-c-white" stroke-width="2" opacity="0.6" d="M0 60H480M0 130H480M0 200H480M60 0V60M180 0V60M300 0V60M420 0V60M0 60V130M120 60V130M240 60V130M360 60V130M60 130V200M180 130V200M300 130V200M420 130V200M0 200V282M120 200V282M240 200V282M360 200V282"/>'
        // hot plate
        . '<ellipse fill="url(#art-shadow)" cx="232" cy="330" rx="180" ry="16"/><rect class="art-f art-c-ink" x="84" y="298" width="296" height="32" rx="7"/><rect class="art-f art-c-steel-dark" x="84" y="298" width="296" height="6" rx="3"/>'
        . '<circle class="art-f art-c-steel" cx="350" cy="317" r="8"/><path class="art-s art-c-ink" stroke-width="2" d="M350 317V310"/><circle class="art-f art-c-straw-light" cx="112" cy="317" r="3"/>'
        // pot: back rim, water, straw, front wall, handles
        . '<ellipse class="art-f art-c-steel-dark" cx="230" cy="132" rx="122" ry="30"/><ellipse fill="url(#art-water)" cx="230" cy="135" rx="112" ry="25"/>'
        . '<g clip-path="url(#art-pot-clip)">' . cult_art_straw(33, 26, 150, 118, 310, 146, 0.8) . '</g>'
        . '<path class="art-s art-c-steel-dark" stroke-width="9" d="M108 176H84Q76 176 76 186V198Q76 208 84 208H108M352 176H376Q384 176 384 186V198Q384 208 376 208H352"/>'
        . '<path fill="url(#art-steel)" d="M108 132A122 30 0 0 0 352 132V282Q352 299 330 300H130Q108 299 108 282Z"/>'
        . '<path class="art-s art-c-white" stroke-width="3.5" d="M108 132A122 30 0 0 0 352 132"/><path class="art-s art-c-steel-dark" stroke-width="1.5" opacity="0.7" d="M109 140A122 30 0 0 0 351 140M109 270A122 26 0 0 0 351 270"/>'
        // thermometer clipped to the rim
        . '<path class="art-s art-c-steel-dark" stroke-width="4" d="M306 96L292 142"/><circle class="art-f art-c-steel-dark" cx="314" cy="74" r="27"/><circle class="art-f art-c-white" cx="314" cy="74" r="22"/>'
        . '<path class="art-s art-c-ink" stroke-width="1.6" d="M298 82l4-2M296 71l5 1M301 61l3 3M314 55v5M327 61l-3 3M332 71l-5 1M330 82l-4-2"/><path class="art-s art-c-tie" stroke-width="3" d="M314 75l11-10"/><circle class="art-f art-c-ink" cx="314" cy="75" r="3"/>'
        . $steam;
}

/** Step 3: spawn poured from a jar onto the straw in the open bag. */
function cult_art_spawn(): string
{
    $seed = 91;
    $rand = static function (float $from, float $to) use (&$seed): float {
        return $from + cult_art_rand($seed) * ($to - $from);
    };
    $mixed = $falling = $jar = [];
    for ($i = 0; $i < 46; $i++) {
        $mixed[] = [$rand(168, 314), $rand(200, 296), $rand(0, 180)];
    }
    for ($i = 0; $i < 34; $i++) {
        $x = $rand(-1, 1);
        $mixed[] = [240 + $x * 52, 190 - (1 - $x * $x) * $rand(0, 20), $rand(0, 180)];
    }
    for ($i = 0; $i < 20; $i++) {
        $t = $i / 19;
        $falling[] = [284 - 36 * sqrt($t) + $rand(-6, 6), 98 + 76 * $t, $rand(0, 180)];
    }
    // The jar is drawn upright and turned later: its grain lies on the low side and reaches the mouth.
    for ($i = 0; $i < 330; $i++) {
        [$x, $y] = [$rand(-36, 36), $rand(-60, 62)];
        if (0.93 * $x + 0.37 * $y < 2 && ($y > -40 || abs($x) < 19)) {
            $jar[] = [$x, $y, $rand(0, 180)];
        }
    }
    $side = 'M150 128Q152 170 157 190C153 220 152 255 159 291Q161 305 178 306L302 306Q319 305 321 291C327 255 326 220 323 190Q328 170 330 128';
    return cult_art_room('art-wall')
        . '<circle fill="url(#art-glow)" cx="60" cy="60" r="210" opacity="0.5"/>'
        . '<ellipse fill="url(#art-shadow)" cx="252" cy="306" rx="124" ry="17"/>'
        // inside of the open bag, straw, grain
        . '<ellipse class="art-f art-c-plastic" opacity="0.75" cx="240" cy="128" rx="90" ry="20"/><path class="art-f art-c-plastic" opacity="0.45" d="' . $side . 'Z"/>'
        . '<g clip-path="url(#art-open-clip)"><use href="#art-bag-straw"/></g>' . cult_art_straw(13, 8, 188, 176, 294, 190, 0.35)
        . cult_art_grains($mixed) . cult_art_grains($falling)
        . '<path fill="url(#art-round)" opacity="0.8" d="' . $side . 'Z"/>'
        . '<path class="art-f art-c-white" opacity="0.4" d="M166 150q-2 70 3 134q7 5 9-1q-5-66-2-130q-4-8-10-3z"/>'
        . '<path class="art-s art-c-white" stroke-width="2" opacity="0.5" d="M190 150q-6 24-2 50M296 150q6 20 2 46M306 152q3 24 0 60"/>'
        . '<path class="art-s art-c-plastic" stroke-width="2" d="' . $side . '"/><path class="art-s art-c-white" stroke-width="4" d="M150 128A90 20 0 0 0 330 128"/><path class="art-s art-c-plastic" stroke-width="1.6" d="M150 128A90 20 0 0 1 330 128M150 131A90 20 0 0 0 330 131"/>'
        // jar, tilted so the grain runs out
        . '<g transform="translate(338 62) rotate(-112)"><path class="art-f art-c-white" opacity="0.55" d="M-24-62H24V-50Q42-44 42-28V58Q42 70 30 70H-30Q-42 70-42 58V-28Q-42-44-24-50Z"/>'
        . cult_art_grains($jar)
        . '<path class="art-s art-c-steel-dark" stroke-width="2" opacity="0.8" d="M-24-62V-50Q-42-44-42-28V58Q-42 70-30 70H30Q42 70 42 58V-28Q42-44 24-50V-62"/><ellipse class="art-s art-c-steel-dark" stroke-width="2.5" cy="-62" rx="24" ry="5"/>'
        . '<path class="art-f art-c-white" opacity="0.6" d="M29-24q6 0 6 8v62q0 7-6 7z"/></g>';
}

/** Step 4: the closed bag in a warm, dark place; white threads spread through the straw. */
function cult_art_wait(): string
{
    $fuzz = '';
    foreach ([[204, 140, 52], [284, 176, 56], [198, 222, 46], [262, 252, 44]] as [$x, $y, $r]) {
        $fuzz .= "<circle fill=\"url(#art-fuzz)\" cx=\"$x\" cy=\"$y\" r=\"$r\"/>";
    }
    return cult_art_room('art-dim')
        // drawn curtain with a thin line of light
        . '<rect class="art-f art-c-dim" x="20" y="22" width="118" height="176"/><path class="art-s art-c-dim-light" stroke-width="5" opacity="0.55" d="M32 28V194M50 28V196M68 28V194M92 28V196M110 28V194M128 28V196"/><path class="art-s art-c-sun" stroke-width="1.6" opacity="0.7" d="M80 30V196"/><rect class="art-f art-c-wood-dark" x="12" y="16" width="134" height="8" rx="4"/>'
        // room thermometer
        . '<rect class="art-f art-c-wood" x="392" y="70" width="36" height="116" rx="6"/><rect class="art-f art-c-white" opacity="0.9" x="406" y="80" width="8" height="80" rx="4"/><path class="art-s art-c-danger" stroke-width="4" d="M410 164V112"/><circle class="art-f art-c-danger" cx="410" cy="168" r="8"/><path class="art-s art-c-ink" stroke-width="1.4" d="M418 90h5M418 104h5M418 118h5M418 132h5M418 146h5"/>'
        . '<rect class="art-f art-c-dim" y="282" width="480" height="78" opacity="0.5"/>'
        . cult_art_bag($fuzz . cult_art_hyphae(3, 204, 140, 62) . cult_art_hyphae(8, 284, 176, 66) . cult_art_hyphae(17, 198, 222, 54) . cult_art_hyphae(29, 262, 252, 52))
        . '<path class="art-f art-c-dim" opacity="0.16" d="' . CULT_ART_BAG . '"/>';
}

/** Step 5: the same bag in a bright, airy place, with clusters coming out of the slits. */
function cult_art_harvest(): string
{
    $fuzz = '';
    foreach ([[200, 150, 80], [280, 150, 80], [185, 230, 75], [295, 235, 80], [235, 290, 80], [240, 110, 60]] as [$x, $y, $r]) {
        $fuzz .= "<circle fill=\"url(#art-fuzz)\" cx=\"$x\" cy=\"$y\" r=\"$r\"/>";
    }
    [$a, $b, $c, $d, , $f] = CULT_ART_SLITS;
    return cult_art_room('art-wall')
        // window with daylight
        . '<rect class="art-f art-c-white" x="26" y="24" width="112" height="150" rx="3"/><rect class="art-f art-c-sky" x="34" y="32" width="96" height="134"/>'
        . '<path class="art-f art-c-leaf" opacity="0.5" d="M34 166V128q16-20 32-8 14-26 34-8 16-10 30 8V166Z"/><path class="art-f art-c-leaf" opacity="0.55" d="M34 166V146q20-14 40 0 26-20 56 0V166Z"/>'
        . '<path class="art-s art-c-white" stroke-width="6" stroke-linecap="butt" d="M82 32V166M34 98H130"/><path class="art-f art-c-wood" d="M18 174H146V182H18Z"/>'
        . '<circle fill="url(#art-glow)" cx="82" cy="98" r="170" opacity="0.55"/>'
        . '<path class="art-f art-c-sun" opacity="0.2" d="M138 32L480 210V282H330L138 166Z"/>'
        . cult_art_bag($fuzz . cult_art_hyphae(3, 230, 190, 120, 13) . cult_art_hyphae(11, 280, 250, 70, 9))
        . cult_art_cluster($b, [[-6, -8, 42, -24], [22, -10, 46, 22], [8, -12, 54, 0], [-10, 4, 44, -20], [20, 5, 48, 16], [5, 9, 52, -2]])
        . cult_art_cluster($a, [[-14, -10, 44, -42], [2, -14, 48, -8], [-20, 2, 48, -52], [-6, 6, 56, -22]])
        . cult_art_cluster($d, [[14, -12, 46, 40], [0, -12, 46, 6], [20, 4, 50, 52], [6, 8, 58, 20]])
        . cult_art_cluster($c, [[-10, -4, 34, -20], [10, -4, 36, 18], [0, 5, 44, 0]])
        . cult_art_cluster($f, [[-8, 0, 24, -20], [8, 0, 26, 18], [0, 5, 30, 0]]);
}
