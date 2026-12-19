// node tests/ui_check.mjs: the "not in the record" line of the anatomy panel, against a stub DOM.
import assert from 'node:assert/strict';
import { bindUi } from '../assets/js/mushroom3d/ui.js';

const el = () => ({
  kids: [], dataset: {}, classList: { toggle() {} }, setAttribute() {}, getAttribute: () => 'false', addEventListener() {},
  appendChild(c) { this.kids.push(c); }, replaceChildren() { this.kids = []; }, closest: () => ({}),
});
const run = (procedural, defaults) => {
  const info = el();
  globalThis.document = { getElementById: (id) => (id === 'morph3d-info' ? info : el()), querySelector: el, querySelectorAll: () => [], createElement: el, addEventListener() {} };
  const panel = bindUi({ partsData: [{ id: 'pileus', label: 'Şapka', text: '<b>x</b>', defaults }], procedural, api: { size: 1 }, signal: null });
  panel.setSelected('pileus');
  return info.kids.map((k) => k.textContent);
};

assert.deepEqual(run(true, ['renk', 'kenar']), ['Şapka', '<b>x</b>', 'Kayıtta belirtilmemiş, temsili çizildi: renk, kenar.']);
assert.equal(run(true, []).length, 2, 'nothing assumed, no note');
assert.equal(run(false, ['renk']).length, 2, 'a GLB is not drawn from the record');
console.log('ui OK');
