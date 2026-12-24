// False gills (Cantharellus): blunt, forked ridges that run down from the cap margin and continue onto the stalk.
// Merged into ONE geometry (one draw call), flat shaded.
import * as THREE from 'three';
import { jointAt } from './gills.js';

const smooth = (x) => x * x * (3 - 2 * x);

/** capPos: position of the cap group (ridge points are built in cap-local space). */
export function buildFalseGills(spec, ctx, cap, stipe, capPos) {
  const { rand, q, materials } = ctx;
  const { build } = spec;
  const N = build ? 34 : q.ridges;
  const hgt = build ? 0.03 : 0.045, wd = build ? 0.017 : 0.03;
  const delta = (0.7 * Math.PI) / N;
  const pos = [], col = [], idx = [];
  const base = new THREE.Color(build?.color ?? spec.color);
  const tint = new THREE.Color();
  const A = new THREE.Vector3(), B = new THREE.Vector3();

  function frame(s, th) {
    const p = cap.sampleInner(s, th, new THREE.Vector3());
    const a = cap.sampleInner(s + 0.012, th, A).sub(p);
    const b = cap.sampleInner(s, th + 0.02, B).sub(p);
    const n = new THREE.Vector3().crossVectors(b, a).normalize();
    if (n.y > 0) n.negate();
    return { p, n };
  }

  /** stations: [{p, n, k}] k = taper 0..1 */
  function strip(stations, v) {
    const vb = pos.length / 3;
    stations.forEach((st, i) => {
      const prev = stations[Math.max(0, i - 1)].p, next = stations[Math.min(stations.length - 1, i + 1)].p;
      const f = next.clone().sub(prev).normalize();
      const w = new THREE.Vector3().crossVectors(f, st.n).normalize();
      const L = st.p.clone().addScaledVector(w, -wd * st.k), R = st.p.clone().addScaledVector(w, wd * st.k);
      const T = st.p.clone().addScaledVector(st.n, hgt * st.k);
      pos.push(L.x, L.y, L.z, T.x, T.y, T.z, R.x, R.y, R.z);
      // L, crest, R: the flanks sit in the groove between ridges
      (build ? [0.82, 1, 0.82] : [0.68, 1, 0.68]).forEach((ao) => { tint.copy(base).multiplyScalar(v * ao); col.push(tint.r, tint.g, tint.b); });
    });
    for (let i = 0; i < stations.length - 1; i++) {
      const a = vb + i * 3, b = a + 3;
      idx.push(a, a + 1, b, b, a + 1, b + 1, a + 1, a + 2, b + 1, b + 1, a + 2, b + 2);
    }
  }

  /** Refined ridges: start on the stalk, wander, fork twice at uneven distances and sink into the edge. */
  function ridge(k) {
    const th0 = ((k + 0.5 * rand()) / N) * Math.PI * 2, v = 0.95 + 0.08 * rand();
    const s0 = stipe ? jointAt(cap, stipe, capPos, th0, -0.01) : 0.1;
    const fork1 = s0 + (0.96 - s0) * (0.12 + 0.3 * rand()), gap = Math.PI / N;
    const leg = (from, to, a, b, steps, k0, k1) => Array.from({ length: steps + 1 }, (_, i) => {
      const u = i / steps, s = from + (to - from) * u;
      return { ...frame(s, a + (b - a) * smooth(u) + 0.012 * Math.sin(s * 23 + k)), k: k0 + (k1 - k0) * u };
    });
    const trunk = leg(s0, fork1, th0, th0, 3, 1, 0.95);
    if (stipe) { // the same ridge goes on down the stalk and fades out
      const top = trunk[0].p.y + capPos.y, long = 0.05 + 0.05 * rand();
      for (let m = 1; m <= 5; m++) {
        const sp = stipe.surfacePoint(top - m * long, th0);
        trunk.unshift({ p: sp.p.sub(capPos), n: sp.n, k: 1 - m / 5.2 });
      }
    }
    strip(trunk, v);
    [-1, 1].forEach((side) => {
      const mid = th0 + side * gap * 0.5, fork2 = fork1 + (0.96 - fork1) * (0.3 + 0.35 * rand());
      strip(leg(fork1, fork2, th0, mid, 4, 0.95, 0.8), v);
      [-1, 1].forEach((s2) => strip(leg(fork2, 0.97, mid, mid + s2 * gap * 0.25, 4, 0.8, 0.2), v));
    });
  }

  for (let k = 0; k < N; k++) {
    if (build) { ridge(k); continue; }
    const th0 = (k / N) * Math.PI * 2 + (rand() - 0.5) * 0.04;
    const v = 0.93 + 0.12 * rand();
    const trunk = [];
    for (let i = 0; i <= 4; i++) trunk.push({ ...frame(0.1 + 0.45 * (i / 4), th0), k: 1 });
    strip(trunk, v);
    [1, -1].forEach((sign) => {
      const br = [trunk[4]];
      for (let i = 1; i <= 4; i++) {
        const u = i / 4;
        br.push({ ...frame(0.55 + 0.41 * u, th0 + sign * delta * smooth(u)), k: 1 - 0.25 * u });
      }
      strip(br, v);
    });
    if (stipe) { // decurrent run down the stalk, tapering out
      const yJ = trunk[0].p.y + capPos.y;
      const run = [];
      for (let m = 0; m <= 4; m++) {
        const sp = stipe.surfacePoint(yJ - m * 0.055, th0);
        run.push({ p: sp.p.sub(capPos), n: sp.n, k: 1 - m / 5 });
      }
      strip(run, v);
    }
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('color', new THREE.Float32BufferAttribute(col, 3));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  const mesh = new THREE.Mesh(geo, materials.vertexColored(0.8, !build));
  mesh.name = 'part:false_gills';
  return { mesh };
}
