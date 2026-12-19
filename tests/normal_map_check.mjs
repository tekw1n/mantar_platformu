// node tests/normal_map_check.mjs
import assert from 'node:assert/strict';
import { normalPixels } from '../assets/js/mushroom3d/normal-map.js';

const S = 32;
const make = (f) => {
  const d = new Uint8ClampedArray(S * S * 4);
  for (let y = 0; y < S; y++) for (let x = 0; x < S; x++) d[(y * S + x) * 4] = f(x, y);
  return d;
};
const at = (d, x, y) => [...d.slice((y * S + x) * 4, (y * S + x) * 4 + 3)];

assert.deepEqual(at(normalPixels(make(() => 90), S, 0.01), 5, 5), [128, 128, 255], 'flat');
assert.ok(at(normalPixels(make((x) => x * 4), S, 0.01), 5, 5)[0] < 128, 'rising to the right leans left');
assert.ok(at(normalPixels(make((x, y) => y * 4), S, 0.01), 5, 5)[1] > 128, 'rising down the canvas leans towards +v');
const ramp = make((x, y) => y * 4);
assert.ok(at(normalPixels(ramp, S, 0.01, { wrapV: true }), 5, 0)[1] < 128, 'wrapped v sees the opposite edge');
assert.ok(at(normalPixels(ramp, S, 0.01), 5, 0)[1] > 128, 'clamped v does not');
assert.deepEqual(at(normalPixels(ramp, S, 0.01, { flatBottom: true }), 5, S - 1), [128, 128, 255], 'cap centre stays flat');
assert.deepEqual(normalPixels(ramp, S, 0.01, { grain: 20 }), normalPixels(ramp, S, 0.01, { grain: 20 }), 'deterministic');
console.log('normal map OK');
