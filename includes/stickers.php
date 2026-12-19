<?php
declare(strict_types=1);

/** Decorative inline SVG stickers. Colours come from .sk-* classes in style.css. */
const STICKERS = [
    // Generic silhouette on purpose: no species markings.
    'mushroom' => '<path class="sk-paper" d="M24 32h16l3 22c0 7-22 7-22 0z"/><path class="sk-blue" d="M6 33c0-16 12-27 26-27s26 11 26 27c-8 5-44 5-52 0z"/>',
    'magnifier' => '<path class="sk-violet" d="M40 36l6-6 14 16c4 5-3 12-8 8z"/><circle class="sk-sun" cx="26" cy="26" r="20"/><circle class="sk-paper" cx="26" cy="26" r="12"/>',
    'spore' => '<circle class="sk-lavender" cx="32" cy="32" r="26"/><circle class="sk-paper" cx="24" cy="23" r="6"/><circle class="sk-paper" cx="42" cy="34" r="4"/><circle class="sk-paper" cx="28" cy="44" r="3"/>',
    'pin' => '<path class="sk-ember" d="M32 60C18 44 12 34 12 25a20 20 0 0 1 40 0c0 9-6 19-20 35z"/><circle class="sk-paper" cx="32" cy="25" r="8"/>',
    'leaf' => '<path class="sk-mint" d="M8 56C6 28 26 8 58 8c0 30-20 50-50 48z"/><path class="sk-line" d="M10 54C22 40 34 30 46 20"/>',
];

function sticker(string $name): string
{
    return '<svg class="sticker sticker--' . $name . '" viewBox="0 0 64 64" aria-hidden="true" focusable="false">' . STICKERS[$name] . '</svg>';
}
