// Volva: an open sac / cup hugging the stalk base with a ragged rim (outer wall + inner wall + rim band),
// or 'ringed': no free sac, only concentric warty bands on the bulb (Amanita muscaria type).
import * as THREE from 'three';
import { fixSeams } from './cap.js';
import { applyAO } from '../ao.js';

const FORMS = {
  saccate: { H: 0.36, bulge: 1.9, rim: 1.35, lobes: 0 },
  'cup-shaped': { H: 0.22, bulge: 1.8, rim: 2.1, lobes: 0 },
  lobed: { H: 0.32, bulge: 1.8, rim: 1.5, lobes: 4 },
  irregular: { H: 0.3, bulge: 1.85, rim: 1.5, lobes: 0 },
};

function buildBands(spec, ctx, stipe) {
  const { noise, q, materials } = ctx;
  const nu = q.volU, nv = 4, cols = nu + 1, per = (nv + 1) * cols, bands = 3;
  const c = stipe.centerAt(0);
  const pos = [], uv = [], idx = [];
  for (let b = 0; b < bands; b++) {
    for (let i = 0; i <= nv; i++) {
      const u = i / nv;
      for (let j = 0; j <= nu; j++) {
        const th = (j / nu) * Math.PI * 2;
        const cs = Math.cos(th), sn = Math.sin(th);
        const n = noise.fbm(cs * 3, 57 + b * 9, sn * 3, 2);
        const y = 0.035 + b * 0.06 + (u - 0.5) * 0.036 + 0.02 * n;
        const lift = Math.sin(u * Math.PI) * (0.032 - 0.006 * b) * (1 + 1.6 * noise.fbm(cs * 5, b * 3 + u, sn * 5, 1));
        const r = stipe.surfaceRadius(Math.max(0, y) / stipe.length, th) - 0.003 + Math.max(0, lift);
        pos.push(c.x + r * cs, y, c.z + r * sn);
        uv.push(j / nu, u);
      }
    }
    for (let i = 0; i < nv; i++) {
      for (let j = 0; j < nu; j++) {
        const a = b * per + i * cols + j, d = a + cols + 1;
        idx.push(a, a + cols, a + 1, a + 1, a + cols, d);
      }
    }
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  for (let b = 0; b < bands; b++) fixSeams(geo, nu, nv, b * per, null);
  applyAO(geo, (k) => 0.75 + 0.25 * (Math.floor((k % per) / cols) / nv)); // each band shades its own lower edge
  const mesh = new THREE.Mesh(geo, materials.volva(spec.color));
  mesh.name = 'part:volva';
  return { mesh };
}

export function buildVolva(spec, ctx, stipe) {
  if (spec.form === 'ringed') return buildBands(spec, ctx, stipe);
  const { rand, harmonics, noise, q, materials } = ctx;
  const f = FORMS[spec.form] ?? FORMS.irregular;
  const nu = q.volU, nv = q.volV, cols = nu + 1;
  const r0 = stipe.radiusAt(0);
  const lobePhase = rand() * 6.2832;
  const rim = f.lobes ? ((th) => 0.22 * Math.sin(f.lobes * th + lobePhase)) : harmonics(rand, 3, 6, spec.form === 'irregular' ? 0.2 : 0.05);
  const wob = harmonics(rand, 2, 3, 0.05);
  const outerR = (u) => r0 * (1.02 + (f.bulge - 1.02) * Math.sin(Math.min(1, u * 1.4) * Math.PI * 0.62) / Math.sin(Math.PI * 0.62) - (f.bulge - f.rim) * Math.max(0, u - 0.55) / 0.45);
  const c = stipe.centerAt(0);
  const pos = [], uv = [], idx = [];
  // t: 0..1 along the inner wall; it narrows from the rim down onto the stalk
  const ring = (th, u, inner, t) => {
    const H = f.H * (1 + rim(th) + 0.22 * noise.fbm(Math.cos(th) * 3, 63, Math.sin(th) * 3, 2)); // torn rim
    const rO = outerR(u) * (1 + wob(th)) * (stipe.surfaceRadius(0, th) / r0);
    const onStalk = stipe.surfaceRadius(Math.min(1, (H * u) / stipe.length), th) * 1.02;
    const r = inner ? (rO - 0.03 + 0.022 * u) * (1 - t) + onStalk * t : rO; // wall thins towards the rim
    return [c.x + r * Math.cos(th), H * u, c.z + r * Math.sin(th)];
  };
  for (let b = 0; b < 2; b++) {
    for (let i = 0; i <= nv; i++) {
      for (let j = 0; j <= nu; j++) {
        const th = (j / nu) * Math.PI * 2;
        // inner wall runs from the rim down to where it meets the stalk (35% of the height)
        const u = b === 0 ? i / nv : 1 - (i / nv) * 0.65;
        pos.push(...ring(th, u, b === 1, i / nv));
        uv.push(j / nu, i / nv);
      }
    }
  }
  const per = (nv + 1) * cols;
  for (let i = 0; i < nv; i++) {
    for (let j = 0; j < nu; j++) {
      const a = i * cols + j, b = a + 1, cc = a + cols, d = cc + 1;
      idx.push(a, cc, b, b, cc, d);
      idx.push(per + a, per + b, per + cc, per + b, per + d, per + cc);
    }
  }
  for (let j = 0; j < nu; j++) { // rim band joining outer rim (row nv) and inner rim (row 0)
    const o0 = nv * cols + j, o1 = o0 + 1, n0 = per + j, n1 = n0 + 1;
    idx.push(o0, n0, o1, o1, n0, n1);
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  fixSeams(geo, nu, nv, 0, null);
  fixSeams(geo, nu, nv, per, null);
  // outer wall: shaded at the ground; inner wall (second half): darker the deeper it goes
  applyAO(geo, (k) => {
    const v = Math.floor((k % per) / cols) / nv;
    return k < per ? 0.75 + 0.25 * v : 1 - 0.5 * v;
  });
  const mesh = new THREE.Mesh(geo, materials.volva(spec.color));
  mesh.name = 'part:volva';
  return { mesh };
}
