// Morel cap: an ovoid hollow body whose surface is a honeycomb of pits and ridges (alveoli).
// Cells come from seeded feature points (nearest / second-nearest distance), shown in displacement AND vertex colour.
import * as THREE from 'three';
import { fixSeams } from './cap.js';

const smooth = (a, b, x) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };

/** bottomRadius: the cap's lower rim is fused to the stalk. */
export function buildMorelCap(spec, ctx, bottomRadius) {
  const { rand, harmonics, noise, q, materials } = ctx;
  const { build } = spec;
  const nu = build ? (q.low ? 124 : 200) : q.morelU, nv = build ? (q.low ? 80 : 124) : q.morelV, cols = nu + 1;
  const Hc = build?.height ?? 1.0, Rm = build?.radius ?? 0.5;
  const asym = harmonics(rand, 3, 3, 0.08);
  // refined: blunt top, but the lower part tapers into the stalk; an overhang there would read as a free cap (Gyromitra)
  const blunt = (t) => (!build ? 0.8 : t < 0.42 ? 1.2 : 0.56); // 0.42: the belly, where the sine is 1 and both halves meet
  const radius = (t, th) => (bottomRadius * (build ? 0.86 : 1.03) * Math.pow(1 - t, 3) + Rm * Math.pow(Math.sin(Math.PI * Math.pow(t, build ? 0.8 : 0.72)), blunt(t))) * (1 + asym(th) * (build ? Math.min(1, t * 8) : 1)); // a refined rim starts inside the stalk: closed joint
  const point = (t, th) => { const r = radius(t, th); return new THREE.Vector3(r * Math.cos(th), Hc * t, r * Math.sin(th)); };
  // normal from finite differences of the real surface (the analytic slope blows up at the pinched foot)
  const normal = (t, th) => {
    const c = Math.min(0.99, Math.max(0.01, t));
    const dt = point(c + 0.01, th).sub(point(c - 0.01, th));
    const dh = point(c, th + 0.02).sub(point(c, th - 0.02));
    const n = new THREE.Vector3().crossVectors(dh, dt).normalize();
    return n.dot(new THREE.Vector3(Math.cos(th), 0, Math.sin(th))) < 0 ? n.negate() : n;
  };

  const nCells = build?.cells ?? (q.low ? 60 : 115);
  const cells = [];
  for (let k = 0; !build && k < nCells; k++) {
    const t = 0.08 + 0.88 * ((k + 0.5) / nCells);
    const th = k * 2.399963 + (rand() - 0.5) * 0.95; // jitter near a cell width: no pinecone spirals
    cells.push(point(Math.min(0.97, Math.max(0.03, t + (rand() - 0.5) * 0.08)), th));
  }

  // refined comb: pits longer than wide, meandering ridges, and low cross ribs (the second cell set) inside each pit
  const STRETCH = 0.6, UP = new THREE.Vector3(0, 1, 0);
  /** n well separated points: each is the farthest of a few random tries, so no two pits merge into a bald patch. */
  function scatter(n, tries) {
    const set = [];
    while (set.length < n) {
      let best = null, far = -1;
      for (let k = 0; k < tries; k++) {
        const t = 0.02 + 0.97 * rand(), c = point(t, rand() * 6.2832);
        const area = Math.hypot(c.x, c.z) * c.distanceTo(point(t + 0.01, 0).applyAxisAngle(UP, -Math.atan2(c.z, c.x))) / (0.01 * Hc * Rm);
        if (rand() * 1.6 > area + 0.12) continue; // equally dense per area everywhere, sloping parts included
        const near = set.reduce((m, o) => Math.min(m, (o.x - c.x) ** 2 + ((o.y - c.y) * STRETCH) ** 2 + (o.z - c.z) ** 2), 9);
        if (near > far) { far = near; best = c; }
      }
      if (best) set.push(best);
    }
    return set;
  }
  if (build) cells.push(...scatter(nCells, 14));
  const ribs = build ? scatter(nCells * 2, 8) : [];
  const edge = (set, x, y, z) => { // distance to the border between the two nearest cells
    let d1 = Infinity, d2 = Infinity;
    for (const c of set) {
      const dx = x - c.x, dy = (y - c.y) * STRETCH, dz = z - c.z, d = dx * dx + dy * dy + dz * dz;
      if (d < d1) { d2 = d1; d1 = d; } else if (d < d2) d2 = d;
    }
    return Math.sqrt(d2) - Math.sqrt(d1);
  };
  const [deepC, wallC, crestC] = (build?.colors ?? []).map((c) => new THREE.Color(c));
  /** Displacement of the refined comb at p; leaves the colour in tmp. */
  function comb(p, t) {
    const w = 0.04;
    const x = p.x + w * noise.noise(p.x * 6, p.y * 6, p.z * 6), y = p.y + w * noise.noise(p.x * 5 + 40, p.y * 5, p.z * 5), z = p.z + w * noise.noise(p.x * 5, p.y * 5 + 40, p.z * 5);
    const fade = 0.12 + 0.88 * smooth(0.03, 0.17, t); // shallow at the foot, or the stalk would stand out like a socket
    const thick = 0.009 + 0.007 * (0.5 + 0.5 * noise.noise(p.x * 4, p.y * 4 + 9, p.z * 4));
    const pit = smooth(thick, thick + 0.062, edge(cells, x, y, z));
    const rib = 1 - smooth(0.0, 0.035, edge(ribs, x, y, z));
    const down = pit * (1 - 0.3 * rib * pit);
    const grain = noise.fbm(p.x * 14, p.y * 14, p.z * 14, 2);
    tmp.copy(crestC).lerp(wallC, smooth(0.05, 0.5, down + 0.15 * grain)).lerp(deepC, smooth(0.45, 1, down + 0.12 * grain));
    return 0.012 * (1 - pit) * (1 + grain) - build.depth * down * fade;
  }

  const base = new THREE.Color(spec.color);
  const ridgeC = base.clone().lerp(new THREE.Color('#f1e3b8'), 0.25);
  const pitC = base.clone().multiplyScalar(0.5);
  const pos = [], col = [], idx = [];
  const tmp = new THREE.Color();
  for (let i = 0; i <= nv; i++) {
    const t = i / nv;
    for (let j = 0; j <= nu; j++) {
      const th = (j / nu) * Math.PI * 2;
      const p = point(t, th);
      if (build) {
        const n = normal(t, th).lerp(UP, smooth(0.95, 1, t)).normalize(); // one direction at the tip, or it splits
        p.addScaledVector(n, comb(p, t));
        pos.push(p.x, p.y, p.z);
        col.push(tmp.r, tmp.g, tmp.b);
        continue;
      }
      let d1 = Infinity, d2 = Infinity, near = 0;
      for (let k = 0; k < cells.length; k++) {
        const d = p.distanceTo(cells[k]);
        if (d < d1) { d2 = d1; d1 = d; near = k; } else if (d < d2) d2 = d;
      }
      // pits run right down to the junction: a smooth band below would read as a free cap underside (Gyromitra)
      const fade = smooth(0.015, 0.09, t) * (1 - smooth(0.9, 0.99, t));
      const wide = 0.07 * (1 + 0.9 * noise.fbm(p.x * 3, p.y * 3, p.z * 3, 2)); // ridge width varies
      const rf = 1 - smooth(0, Math.max(0.03, wide), d2 - d1); // 1 on the ridge between cells, 0 inside a pit
      const depth = 0.022 + 0.026 * ((near * 0.618034) % 1); // each pit its own depth
      const disp = (0.02 * rf - depth * (1 - rf)) * fade;
      const n = normal(t, th);
      pos.push(p.x + n.x * disp, p.y + n.y * disp, p.z + n.z * disp);
      tmp.copy(pitC).lerp(ridgeC, rf * fade + (1 - fade) * 0.7);
      col.push(tmp.r, tmp.g, tmp.b);
    }
  }
  for (let i = 0; i < nv; i++) {
    for (let j = 0; j < nu; j++) {
      const a = i * cols + j, b = a + 1, c = a + cols, d = c + 1;
      idx.push(a, c, b, b, c, d);
    }
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('color', new THREE.Float32BufferAttribute(col, 3));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  fixSeams(geo, nu, nv, 0, null);
  const mesh = new THREE.Mesh(geo, materials.vertexColored(0.78));
  mesh.name = 'part:alveoli';
  return { mesh };
}
