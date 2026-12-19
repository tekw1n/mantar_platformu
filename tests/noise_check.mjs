// Run: node tests/noise_check.mjs
import assert from 'node:assert';
import { readFileSync } from 'node:fs';
// Loaded as a data URL: the repo has no package.json that marks .js files as ES modules.
const src = readFileSync(new URL('../assets/js/mushroom3d/noise.js', import.meta.url), 'utf8');
const { createNoise } = await import('data:text/javascript,' + encodeURIComponent(src));

const rng = (a) => () => (a = (a * 16807) % 2147483647) / 2147483647;
const a = createNoise(rng(1)), b = createNoise(rng(1)), c = createNoise(rng(2));
let differs = false;
for (let i = 0; i < 2000; i++) {
  const x = i * 0.137, y = i * 0.071, z = -i * 0.053;
  const v = a.fbm(x, y, z, 3);
  assert(v >= -1 && v <= 1, 'range');
  assert.strictEqual(v, b.fbm(x, y, z, 3), 'same seed, same value');
  if (v !== c.fbm(x, y, z, 3)) differs = true;
}
assert(differs, 'another seed gives another field');
console.log('noise OK');
