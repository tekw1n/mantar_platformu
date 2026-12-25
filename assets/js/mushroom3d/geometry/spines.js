// Hericium: one lumpy body without a cap or gills, covered in teeth that leave the surface outwards and then hang straight down.
import * as THREE from 'three';
import { fixSeams } from './cap.js';

const SIDES = 3; // thin teeth with smooth normals still read as round, and thousands of them must fit the triangle budget (core.js)

export function buildSpines(spec, ctx) {
  const { rand, noise, q, materials } = ctx;
  const { build } = spec.cap;
  const [wide, tall] = [build?.radius ?? 0.6, build?.height ?? 0.55];
  const longest = build?.spine ?? 0.6;
  const bodyC = new THREE.Color(build?.colors[0] ?? spec.cap.color);
  const rootC = new THREE.Color(build?.colors[1] ?? spec.hymenophore.color).multiplyScalar(build ? 1 : 0.75);
  const tipC = new THREE.Color(build?.colors[2] ?? spec.hymenophore.color);

  /** Body surface in direction d. The back (-z) runs out into the short, broad base that sits on the wood. */
  const surface = (d, out) => {
    const r = 1 + 0.32 * noise.fbm(d.x * 1.5 + 3, d.y * 1.5, d.z * 1.5, 2);
    const back = Math.max(0, -d.z) ** 6;
    return out.set(d.x * wide * r * (1 - 0.3 * back), d.y * tall * r * (1 - 0.3 * back), d.z * wide * r * (1 + 0.35 * back));
  };

  const nu = q.morelU, nv = q.morelV, cols = nu + 1;
  const d = new THREE.Vector3(), p = new THREE.Vector3(), c = new THREE.Color();
  let pos = [], col = [], idx = [];
  for (let i = 0; i <= nv; i++) {
    for (let j = 0; j <= nu; j++) {
      surface(d.setFromSphericalCoords(1, (i / nv) * Math.PI, (j / nu) * Math.PI * 2), p);
      pos.push(p.x, p.y, p.z);
      c.copy(bodyC).multiplyScalar(0.92 + 0.3 * noise.fbm(p.x * 9, p.y * 9, p.z * 9, 2));
      col.push(c.r, c.g, c.b);
    }
  }
  for (let i = 0; i < nv; i++) {
    for (let j = 0; j < nu; j++) {
      const a = i * cols + j, b = a + 1, e = a + cols;
      idx.push(a, e, b, b, e, e + 1);
    }
  }
  const make = (rough, name) => {
    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
    geo.setAttribute('color', new THREE.Float32BufferAttribute(col, 3));
    geo.setIndex(idx);
    geo.computeVertexNormals();
    const mesh = new THREE.Mesh(geo, materials.vertexColored(rough));
    mesh.name = name;
    return mesh;
  };
  const body = make(0.7, 'part:body');
  fixSeams(body.geometry, nu, nv, 0, [0, 1, 0]);

  pos = []; col = []; idx = [];
  const count = q.low ? 900 : 2200, RINGS = q.low ? 3 : 4;
  const at = new THREE.Vector3();
  let lowest = 0;
  for (let n = 0; n < count; n++) { // golden-angle spread, so no bald patches and no rows
    const y = 1 - (2 * (n + 0.5)) / count, a = n * 2.39996 + 0.5 * rand(), s = Math.sqrt(1 - y * y);
    d.set(Math.cos(a) * s, y, Math.sin(a) * s);
    if (d.z < -0.86) continue; // the base on the wood is bare
    surface(d, p).multiplyScalar(0.97);
    const fx = Math.cos(a), fz = Math.sin(a);
    const len = longest * (0.3 + 0.7 * Math.min(1, Math.max(0, (0.95 - y) / 1.2))) * (0.75 + 0.4 * rand());
    const girth = 0.017 * (0.85 + 0.4 * rand()) * (q.low ? 1.35 : 1), swing = rand() * 6.2832;
    // teeth near the crown first run along the surface, or they would grow back into the body
    const crown = Math.max(0, y), reach = Math.min(0.13, len * 0.4) + crown * len * 0.75, first = pos.length / 3;
    for (let k = 0; k <= RINGS; k++) {
      const t = k / RINGS, side = reach * (1 - (1 - t) ** 3), r = girth * (1 - t ** 2.2 * 0.92);
      at.set(p.x + fx * side, p.y + crown * 0.07 * Math.sin(Math.PI * t) - len * (1 - 0.72 * crown) * t ** 1.35, p.z + fz * side);
      at.x += 0.012 * Math.sin(swing + t * 3); at.z += 0.012 * Math.cos(swing + t * 3);
      lowest = Math.min(lowest, at.y);
      c.copy(rootC).lerp(tipC, Math.min(1, t * 1.6));
      for (let j = 0; j < SIDES; j++) {
        const th = (j / SIDES) * Math.PI * 2;
        pos.push(at.x + r * Math.cos(th), at.y, at.z + r * Math.sin(th));
        col.push(c.r, c.g, c.b);
        if (k < RINGS) {
          const v = first + k * SIDES + j, w = first + k * SIDES + ((j + 1) % SIDES);
          idx.push(v, w, v + SIDES, w, w + SIDES, v + SIDES);
        }
      }
    }
  }
  const spines = make(0.6, 'part:spines');
  body.position.y = spines.position.y = -lowest; // the longest teeth end at the ground line
  return { body, spines };
}
