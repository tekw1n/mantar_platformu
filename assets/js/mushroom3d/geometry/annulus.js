// Ring on the stalk. 'membranous': pleated pendant skirt. 'double': thick movable ring with an upper and a lower flange.
// 'zone': only a ragged band (weak ring remnant). Every row follows the real stalk radius, so it cannot clip.
import * as THREE from 'three';
import { fixSeams } from './cap.js';
import { applyAO } from '../ao.js';

const FORMS = { // [reach outwards, drop downwards] per flange
  membranous: [[0.12, 0.21]],
  double: [[0.11, 0.065], [0.1, -0.05]],
  zone: [[0.012, 0.045]],
};

/** y: absolute height on the stalk where the ring attaches. */
export function buildAnnulus(spec, ctx, stipe, y) {
  const { rand, harmonics, noise, q, materials } = ctx;
  const { build } = spec;
  const nu = build ? q.annU * 2 : q.annU, nv = build ? q.annV * 2 : q.annV, cols = nu + 1, per = (nv + 1) * cols;
  const t0 = y / stipe.length;
  const c = stipe.centerAt(t0);
  const w = harmonics(rand, 3, 5, 0.12);
  const k = 5 + Math.floor(rand() * 4), ph = rand() * 6.2832;
  const hang = Boolean(build?.reach); // rings recorded as double or as a weak zone keep their own form
  const flanges = hang ? [[build.reach, build.drop]] : FORMS[spec.form] ?? FORMS.membranous;
  const pos = [], uv = [], idx = [];
  flanges.forEach(([reach, drop], f) => {
    for (let i = 0; i <= nv; i++) {
      const u = i / nv;
      for (let j = 0; j <= nu; j++) {
        const th = (j / nu) * Math.PI * 2;
        const cs = Math.cos(th), sn = Math.sin(th);
        const pleat = noise.fbm(cs * 3.5, 41 + f * 5, sn * 3.5, 2);
        const yy = y - drop * Math.pow(u, 1.2) * (hang ? 1 + 0.5 * noise.fbm(cs * 1.7, 71, sn * 1.7, 2) : 1) + 0.014 * Math.sin(th * k + ph) * u * u + (spec.form === 'zone' ? 0.03 * pleat * u : 0);
        // a refined skirt hangs down along the stalk instead of standing off like an awning
        const r = stipe.surfaceRadius(Math.max(0, yy) / stipe.length, th) + 0.004
          + reach * (hang ? 0.35 * Math.sin(Math.min(1, u * 5) * Math.PI / 2) + 0.65 * u * u : Math.sin((u * Math.PI) / 2)) * (hang ? 1 + 0.16 * Math.sin(th * 13 + 4 * pleat) * u : 1) * (1 + w(th) * u * 2) + 0.022 * pleat * u * Math.min(1, reach / 0.05);
        pos.push(c.x + r * cs, yy, c.z + r * sn);
        uv.push(j / nu, u);
      }
    }
    for (let i = 0; i < nv; i++) {
      for (let j = 0; j < nu; j++) {
        const a = f * per + i * cols + j, b = a + 1, cc = a + cols, d = cc + 1;
        idx.push(a, cc, b, b, cc, d);
      }
    }
  });
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  flanges.forEach((_, f) => fixSeams(geo, nu, nv, f * per, null));
  applyAO(geo, (n) => 0.7 + 0.3 * (Math.floor((n % per) / cols) / nv)); // darker where it meets the stalk
  const mesh = new THREE.Mesh(geo, materials.veil(build?.color ?? spec.color));
  mesh.name = 'part:annulus';
  return { mesh };
}
