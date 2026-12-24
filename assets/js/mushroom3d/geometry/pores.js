// Pore layer of boletes: ONE closed sheet (the tube layer) hanging under the flesh, with the pores themselves drawn by the
// material. Thinner towards the rim, sunk in a groove around the stalk; side bands show its thickness from outside.
import * as THREE from 'three';
import { fixSeams } from './cap.js';
import { applyAO } from '../ao.js';

const DEPTH = 0.09;
const UV_SCALE = 0.62; // texture repeats per unit of cap radius (sets the pore size)
const smooth = (a, b, x) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };

/** capPos: position of the cap group (the layer is built in cap-local space). */
export function buildPores(spec, ctx, cap, stipe, capPos) {
  const { q, materials } = ctx;
  const nu = q.capU, nv = q.capV, cols = nu + 1;
  const P = new THREE.Vector3(), A = new THREE.Vector3(), B = new THREE.Vector3(), n = new THREE.Vector3();

  const inner = (th) => {
    if (!stipe) return 0.1;
    const y = cap.sampleInner(0.15, th, P).y + capPos.y;
    return (stipe.surfaceRadius(Math.min(1, y / stipe.length), th) - 0.012) / cap.reach(th);
  };

  /** Point on the layer: s = cap radius, depth 0 (against the flesh) .. 1 (pore surface). */
  function point(s, s0, th, depth) {
    cap.sampleInner(s, th, P);
    cap.sampleInner(s + 0.012, th, A).sub(P);
    cap.sampleInner(s, th + 0.02, B).sub(P);
    n.crossVectors(B, A).normalize();
    if (n.y > 0) n.negate();
    const d = (spec.build?.depth ?? DEPTH) * (0.45 + 0.55 * smooth(s0, s0 + 0.2, s)) * (spec.build ? 1 - 0.95 * smooth(0.6, 0.97, s) : 1 - 0.65 * smooth(0.75, 0.97, s)); // refined: bulges, then curves up into the edge
    return P.addScaledVector(n, 0.004 + d * depth).clone();
  }

  const pos = [], uv = [], idx = [], ao = [];
  const push = (p, shade) => {
    pos.push(p.x, p.y, p.z);
    uv.push(p.x * UV_SCALE, p.z * UV_SCALE); // planar: no pinched cells at the centre, no seam
    ao.push(shade);
  };
  const starts = Array.from({ length: cols }, (_, j) => inner(((j % nu) / nu) * Math.PI * 2));
  const sheet = (rows, make, flip) => {
    const base = ao.length;
    for (let i = 0; i <= rows; i++) {
      for (let j = 0; j <= nu; j++) make(i / rows, j, ((j % nu) / nu) * Math.PI * 2);
    }
    for (let i = 0; i < rows; i++) {
      for (let j = 0; j < nu; j++) {
        const a = base + i * cols + j, b = a + 1, c = a + cols, d = c + 1;
        if (flip) idx.push(a, c, b, b, c, d);
        else idx.push(a, b, c, b, d, c);
      }
    }
    return base;
  };
  const surface = sheet(nv, (u, j, th) => { // pore surface
    const s0 = starts[j], s = s0 + (0.97 - s0) * u;
    push(point(s, s0, th, 1), 0.55 + 0.45 * smooth(s0, s0 + 0.28, s));
  }, false);
  sheet(1, (u, j, th) => push(point(0.97, starts[j], th, 1 - u), 0.95), false); // rim side
  sheet(1, (u, j, th) => push(point(starts[j], starts[j], th, 1 - u), 0.5), true); // groove wall at the stalk

  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  fixSeams(geo, nu, nv, surface, null);
  applyAO(geo, (k) => ao[k]);
  const mesh = new THREE.Mesh(geo, materials.pores(spec.build?.color ?? spec.color, Boolean(spec.build)));
  mesh.name = 'part:pores';
  return { mesh };
}
