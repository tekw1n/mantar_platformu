// node tests/quality_check.mjs
import assert from 'node:assert/strict';
import { pickTier, createGovernor } from '../assets/js/mushroom3d/quality.js';

assert.equal(pickTier({ compact: true, cores: 16, memory: 8 }), 'performance');
assert.equal(pickTier({ compact: false, cores: 12 }), 'high', 'unknown memory is not weak');
assert.equal(pickTier({ compact: false }), 'high', 'nothing known');
assert.equal(pickTier({ compact: false, cores: 4 }), 'balanced');
assert.equal(pickTier({ compact: false, cores: 12, memory: 4 }), 'balanced');

const drops = (frames) => { const g = createGovernor(); return frames.filter((dt) => g(dt)).length; };
assert.equal(drops(Array(600).fill(16)), 0, 'smooth');
assert.equal(drops(Array(600).fill(33.4)), 0, '30 Hz cap');
assert.equal(drops(Array(90).fill(40)), 1, 'slow: one step after warm-up plus one window');
assert.equal(drops([...Array(89).fill(16), 500, ...Array(100).fill(16)]), 0, 'a pause is not slowness');
assert.equal(drops(Array(89).fill(40)), 0, 'not enough frames yet');
assert.equal(drops([]), 0, 'reduced motion: no frames at all');
const medians = [];
const measured = createGovernor({ onWindow: (ms) => medians.push(ms) });
Array(150).fill(20).forEach((dt) => measured(dt));
assert.deepEqual(medians, [20, 20], 'one median per full window after warm-up');
console.log('quality OK');
