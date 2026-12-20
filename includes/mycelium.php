<?php
declare(strict_types=1);

/**
 * Home page life-cycle plate. Server-rendered so it is complete without JS;
 * assets/js/mycelium.js only animates what carries data-from / data-to (in step units, 0..6).
 */

/** Deterministic branching network: the same seed always draws the same mycelium. */
function mycelium_branches(int $seed = 7): array
{
    mt_srand($seed);
    $rand = static fn(float $a, float $b): float => $a + ($b - $a) * mt_rand() / mt_getrandmax();
    $fold = static fn(float $y): float => $y < 366 ? min(590.0, 732 - $y) : ($y > 586 ? 1172 - $y : $y);
    $out = [];
    $grow = static function (float $x, float $y, float $angle, float $len, int $depth) use (&$grow, &$out, $rand, $fold): void {
        $nx = $x + cos($angle) * $len;
        $ny = $fold($y + sin($angle) * $len);
        $bend = $rand(-0.5, 0.5);
        $from = round(3 + $depth * 0.18 + $rand(0, 0.08), 3);
        $out[] = [
            'd' => sprintf(
                'M%.1f %.1f Q%.1f %.1f %.1f %.1f',
                $x, $y,
                $x + cos($angle + $bend) * $len * 0.55,
                $fold($y + sin($angle + $bend) * $len * 0.55),
                $nx, $ny
            ),
            'depth' => $depth,
            'from' => $from,
            'to' => round($from + 0.3, 3),
        ];
        if ($depth < 3) {
            foreach ([-1, 1] as $side) {
                $grow($nx, $ny, $angle + $side * $rand(0.25, 0.9), $len * $rand(0.68, 0.86), $depth + 1);
            }
        }
    };
    // Seed points sit on the germ hypha and the hub drawn in mycelium_art().
    foreach ([[300, 362, 0.1], [300, 362, 3.05], [300, 362, 1.1], [300, 362, 2.1],
              [232, 405, 2.7], [232, 405, 1.6], [185, 432, 3.9]] as [$x, $y, $angle]) {
        $grow((float)$x, (float)$y, $angle, $rand(62, 88), 0);
    }
    mt_srand();
    return $out;
}

/**
 * Turkish copy for the six steps: [title, text, scale].
 * SAFETY: general basidiomycete life cycle; a mycologist should review the wording before production use.
 */
const MYCELIUM_STEPS = [
    ['Spor', 'Mantarın tohumu sayılabilecek tek bir hücre, yani spor, uygun nem ve besin bulunca çimlenir.', '10 µm'],
    ['Hif', 'Spordan hif denen ince, iplik gibi bir hücre dizisi uzar.', '100 µm'],
    ['Eşleşme', 'Farklı sporlardan çıkan iki uyumlu hif buluşup birleşir; buna eşleşme denir. Şapkalı mantarların çoğu ancak bundan sonra mantar oluşturabilir.', '100 µm'],
    ['Miselyum ağı', 'Birleşen hifler dallanıp yayılır. Toprak ve odun içindeki bu ağa miselyum denir; mantarın asıl gövdesi odur.', '1 cm'],
    ['Primordium', 'Koşullar uygun olduğunda ağın bir noktasında primordium denen küçük bir taslak belirir.', '2 mm'],
    ['Meyve gövdesi ve yeni sporlar', 'Taslak sap ve şapkaya dönüşür. Lamellerden dökülen sporlar toprağa iner ve döngü yeniden başlar.', '5 cm'],
];

function mycelium_art(): string
{
    ob_start();
    ?>
<svg class="myc" viewBox="0 0 600 600" role="img" aria-label="Toprak kesiti: iki spordan çıkan hifler birleşip miselyum ağı kurar, ağdan şapkalı bir mantar çıkar ve döktüğü sporlar döngüyü yeniden başlatır.">
    <rect class="myc__sky" x="-600" y="-600" width="1800" height="950"/>
    <path class="myc__soil" d="M-600 350 C-300 340 0 358 300 350 S900 342 1200 350 V1200 H-600Z"/>
    <path class="myc__soil-deep" d="M-600 476 C-300 452 0 496 300 478 S900 460 1200 476 V1200 H-600Z"/>
    <path class="myc__horizon" d="M-600 350 C-300 340 0 358 300 350 S900 342 1200 350"/>
    <g class="myc__pebbles">
        <ellipse cx="66" cy="404" rx="13" ry="8"/><ellipse cx="512" cy="390" rx="9" ry="6"/><ellipse cx="398" cy="540" rx="17" ry="11"/>
        <ellipse cx="96" cy="548" rx="8" ry="5"/><ellipse cx="560" cy="512" rx="12" ry="8"/><ellipse cx="260" cy="566" rx="7" ry="5"/>
    </g>
    <g class="myc__grains">
    <?php foreach ([[40, 372], [118, 500], [182, 392], [214, 522], [330, 448], [356, 404], [452, 556], [478, 424], [540, 446], [588, 398], [24, 522], [352, 582]] as [$x, $y]): ?>
        <circle cx="<?= $x ?>" cy="<?= $y ?>" r="3"/>
    <?php endforeach; ?>
    </g>
    <g class="myc__litter">
        <path class="myc__leaf" d="M62 348 q16 -14 36 -4 q-18 14 -36 4Z M196 350 q14 -12 30 -2 q-16 11 -30 2Z M404 346 q18 -13 38 -1 q-19 14 -38 1Z M516 349 q13 -11 29 -3 q-15 11 -29 3Z"/>
        <path class="myc__grass" d="M28 350 q-2 -20 -10 -30 M28 350 q1 -24 6 -34 M28 350 q6 -15 16 -22 M138 349 q-3 -17 -11 -24 M138 349 q2 -20 9 -28 M476 349 q-4 -21 -13 -29 M476 349 q0 -26 5 -36 M476 349 q7 -16 17 -21 M566 348 q-2 -18 -9 -26 M566 348 q5 -17 14 -23"/>
    </g>

    <g class="myc__net">
    <?php foreach (mycelium_branches() as $b): ?>
        <path class="myc__hypha myc__hypha--<?= (int)$b['depth'] ?>" pathLength="1" data-draw="" data-from="<?= (float)$b['from'] ?>" data-to="<?= (float)$b['to'] ?>" d="<?= e($b['d']) ?>"/>
    <?php endforeach; ?>
    </g>

    <path class="myc__hypha myc__hypha--main" pathLength="1" data-draw="" data-from="0.55" data-to="1.9" d="M150 450 C172 448 168 430 185 432 S214 420 232 405 S268 396 274 382 S290 364 300 362"/>
    <g data-grow="" data-ox="150" data-oy="450" data-sx="0" data-sy="0" data-from="0" data-to="0.45">
        <circle class="myc__halo" cx="150" cy="450" r="17"/>
        <ellipse class="myc__spore" cx="150" cy="450" rx="9" ry="7"/>
    </g>
    <path class="myc__hypha myc__hypha--main" pathLength="1" data-draw="" data-from="2.15" data-to="2.8" d="M450 450 C428 448 432 430 415 432 S386 420 368 405 S332 396 326 382 S310 364 300 362"/>
    <g class="myc__spore-b" data-grow="" data-ox="450" data-oy="450" data-sx="0" data-sy="0" data-from="2" data-to="2.2">
        <circle class="myc__halo" cx="450" cy="450" r="17"/>
        <ellipse class="myc__spore" cx="450" cy="450" rx="9" ry="7"/>
    </g>
    <g class="myc__flow" data-fade="" data-from="3.85" data-to="4">
        <path pathLength="1" d="M150 450 C172 448 168 430 185 432 S214 420 232 405 S268 396 274 382 S290 364 300 362"/>
        <path pathLength="1" d="M450 450 C428 448 432 430 415 432 S386 420 368 405 S332 396 326 382 S310 364 300 362"/>
    <?php foreach (mycelium_branches() as $b): if ($b['depth'] === 0): ?>
        <path pathLength="1" d="<?= e($b['d']) ?>"/>
    <?php endif; endforeach; ?>
    </g>
    <g class="myc__fusion" data-fade="" data-from="2.75" data-to="2.9" data-out="3.6">
        <circle cx="300" cy="362" r="13"/>
    </g>

    <g class="myc__knot" data-grow="" data-ox="300" data-oy="362" data-sx="0" data-sy="0" data-from="4.05" data-to="4.85" data-out="5.02">
        <path class="myc__stipe" d="M300 365 C268 364 270 322 300 318 C330 322 332 364 300 365Z"/>
    </g>

    <g data-grow="" data-ox="300" data-oy="355" data-sx="0.25" data-sy="0.12" data-from="5.15" data-to="5.6">
        <path class="myc__stipe" d="M270 356 C262 340 282 330 283 300 C286 262 285 220 287 188 L313 188 C315 220 314 262 317 300 C318 330 338 340 330 356 C312 364 288 364 270 356Z"/>
        <path class="myc__shade" d="M305 190 C308 250 304 310 318 358 C324 358 328 357 330 356 C338 340 318 330 317 300 C314 262 315 220 313 190Z"/>
        <path class="myc__ring" data-fade="" data-from="5.5" data-to="5.65" d="M285 250 C270 264 268 270 264 274 C288 284 314 284 336 274 C332 270 330 264 315 250 C305 256 295 256 285 250Z"/>
        <path class="myc__cap myc__cap--closed" data-fade="" data-from="5.15" data-to="5.2" data-out="5.45" d="M250 206 C244 140 270 112 300 112 C330 112 356 140 350 206 C326 220 274 220 250 206Z"/>
        <g data-grow="" data-ox="300" data-oy="190" data-sx="0.42" data-sy="1.25" data-from="5.3" data-to="5.7">
            <path class="myc__gillbed" d="M170 196 C230 172 370 172 430 196 C390 228 210 228 170 196Z"/>
            <g class="myc__gills" data-fade="" data-from="5.5" data-to="5.7">
                <path d="M287 190 Q225 196 184 201 M288 192 Q238 206 205 211 M290 193 Q258 212 235 217 M293 194 Q278 214 266 220 M298 195 L297 220 M302 195 L305 220 M307 194 Q322 214 334 220 M310 193 Q342 212 365 217 M312 192 Q362 206 395 211 M313 190 Q375 196 416 201"/>
            </g>
            <path class="myc__cap" d="M170 196 C174 120 236 82 300 82 C364 82 426 120 430 196 C396 184 350 180 300 180 C250 180 204 184 170 196Z"/>
            <path class="myc__shade" d="M300 82 C364 82 426 120 430 196 C410 189 388 186 368 184 C380 140 350 100 300 82Z"/>
            <path class="myc__gloss" d="M204 152 C216 122 244 102 276 96"/>
        </g>
    </g>

    <g class="myc__spores" data-fade="" data-from="5.62" data-to="5.72">
    <?php foreach ([[196, 268], [214, 322], [232, 244], [244, 300], [256, 344], [208, 232], [356, 250], [372, 312], [388, 270], [346, 338], [404, 236], [330, 292], [178, 296], [424, 318], [268, 262]] as $i => [$x, $y]): ?>
        <circle cx="<?= $x ?>" cy="<?= $y ?>" r="<?= 2 + $i % 3 ?>" data-fall="<?= 205 - $y ?>" data-sway="<?= $i ?>" data-from="<?= 5.65 + ($i % 5) * 0.02 ?>" data-to="5.9"/>
    <?php endforeach; ?>
    </g>

    <g class="myc__next" data-drift="" data-fade="" data-dx="90" data-dy="-230" data-from="5.7" data-to="5.9">
        <circle class="myc__halo" cx="112" cy="466" r="13"/>
        <ellipse class="myc__spore" cx="112" cy="466" rx="7" ry="5.5"/>
    </g>

    <g class="myc__label" data-fade="" data-from="0.3" data-to="0.55" data-out="0.85"><path d="M154 458 L178 482"/><text x="182" y="494">spor</text></g>
    <g class="myc__label" data-fade="" data-from="1.45" data-to="1.7" data-out="1.9"><path d="M214 419 L188 386"/><text x="186" y="378" text-anchor="end">hif</text></g>
    <g class="myc__label" data-fade="" data-from="2.8" data-to="2.95" data-out="3"><path d="M300 380 L300 442"/><text x="300" y="468" text-anchor="middle">eşleşme</text></g>
    <g class="myc__label" data-fade="" data-from="3.6" data-to="3.85" data-out="3.9"><path d="M392 428 L420 500"/><text x="424" y="520">miselyum</text></g>
    <g class="myc__label myc__label--ink" data-fade="" data-from="4.6" data-to="4.85" data-out="4.95"><path d="M318 326 L356 296"/><text x="360" y="292">primordium</text></g>
    <g class="myc__label myc__label--sky" data-fade="" data-from="5.75" data-to="5.92">
        <path d="M392 122 L448 90"/><text x="452" y="84">şapka</text>
        <path d="M392 208 L462 228"/><text x="466" y="236">lamel</text>
        <path d="M332 272 L440 300"/><text x="444" y="308">halka</text>
        <path d="M284 320 L148 300"/><text x="142" y="298" text-anchor="end">sap</text>
    </g>
</svg>
    <?php
    return (string)ob_get_clean();
}
