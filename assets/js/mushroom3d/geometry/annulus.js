// Membranous ring: a thin skirt attached to the stalk, drooping outwards with a wavy hem.
import * as THREE from 'three';
import { fixSeams } from './cap.js';
import { applyAO } from '../ao.js';

/** y: absolute height on the stalk where the ring attaches. */
export function buildAnnulus(spec, ctx, stipe, y) {
  const { rand, harmonics, q, materials } = ctx;
  const nu = q.annU, nv = q.annV, cols = nu + 1;
  const t0 = y / stipe.length;
  const c = stipe.centerAt(t0);
  const rs = stipe.radiusAt(t0) + 0.004;
  const Ro = 0.2 + rs * 0.7;
  const w = harmonics(rand, 3, 5, 0.12);
  const k = 5 + Math.floor(rand() * 4), ph = rand() * 6.2832;
  const pos = [], uv = [], idx = [];
  for (let i = 0; i <= nv; i++) {
    const u = i / nv;
    for (let j = 0; j <= nu; j++) {
      const th = (j / nu) * Math.PI * 2;
      const r = stipe.surfaceRadius(t0, th) + 0.004 + u * Ro * (1 + w(th) * u * u);
      const yy = y + 0.03 * Math.sin(u * Math.PI) - 0.2 * Math.pow(u, 1.7) + 0.022 * Math.sin(th * k + ph) * u * u;
      pos.push(c.x + r * Math.cos(th), yy, c.z + r * Math.sin(th));
      uv.push(j / nu, u);
    }
  }
  for (let i = 0; i < nv; i++) {
    for (let j = 0; j < nu; j++) {
      const a = i * cols + j, b = a + 1, cc = a + cols, d = cc + 1;
      idx.push(a, cc, b, b, cc, d);
    }
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  fixSeams(geo, nu, nv, 0, null);
  applyAO(geo, (k) => 0.7 + 0.3 * (Math.floor(k / cols) / nv)); // darker where it meets the stalk
  const mesh = new THREE.Mesh(geo, materials.veil(spec.color));
  mesh.name = 'part:annulus';
  return { mesh };
}
