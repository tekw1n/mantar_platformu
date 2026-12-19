// Morel cap: an ovoid hollow body whose surface is a honeycomb of pits and ridges (alveoli).
// Cells come from seeded feature points (nearest / second-nearest distance), shown in displacement AND vertex colour.
import * as THREE from 'three';
import { fixSeams } from './cap.js';

const smooth = (a, b, x) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };

/** bottomRadius: the cap's lower rim is fused to the stalk. */
export function buildMorelCap(spec, ctx, bottomRadius) {
  const { rand, harmonics, noise, q, materials } = ctx;
  const nu = q.morelU, nv = q.morelV, cols = nu + 1;
  const Hc = 1.0, Rm = 0.5;
  const asym = harmonics(rand, 3, 3, 0.08);
  const radius = (t, th) => (bottomRadius * 1.03 * Math.pow(1 - t, 3) + Rm * Math.pow(Math.sin(Math.PI * Math.pow(t, 0.72)), 0.8)) * (1 + asym(th));
  const point = (t, th) => { const r = radius(t, th); return new THREE.Vector3(r * Math.cos(th), Hc * t, r * Math.sin(th)); };
  // normal from finite differences of the real surface (the analytic slope blows up at the pinched foot)
  const normal = (t, th) => {
    const c = Math.min(0.99, Math.max(0.01, t));
    const dt = point(c + 0.01, th).sub(point(c - 0.01, th));
    const dh = point(c, th + 0.02).sub(point(c, th - 0.02));
    const n = new THREE.Vector3().crossVectors(dh, dt).normalize();
    return n.dot(new THREE.Vector3(Math.cos(th), 0, Math.sin(th))) < 0 ? n.negate() : n;
  };

  const nCells = q.low ? 70 : 115;
  const cells = [];
  for (let k = 0; k < nCells; k++) {
    const t = 0.08 + 0.88 * ((k + 0.5) / nCells);
    const th = k * 2.399963 + (rand() - 0.5) * 0.95; // jitter near a cell width: no pinecone spirals
    cells.push(point(Math.min(0.97, Math.max(0.03, t + (rand() - 0.5) * 0.08)), th));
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
