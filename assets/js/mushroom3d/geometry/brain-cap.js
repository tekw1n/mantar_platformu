// Gyromitra head: a broad, lobed body covered in winding brain-like folds, with a lower margin that hangs free of the
// stalk. Deliberately unlike the morel (tall, honeycomb pits, rim fused to the stalk): the two are a deadly lookalike pair.
import * as THREE from 'three';
import { fixSeams } from './cap.js';

/** headPos: where the head is placed; the lip is kept clear of the stalk, which is in scene space. */
export function buildBrainCap(spec, ctx, stipe, headPos) {
  const { noise, q, materials } = ctx;
  const { build } = spec;
  const nu = build ? (q.low ? 124 : 200) : q.morelU, nv = build ? (q.low ? 80 : 124) : q.morelV, cols = nu + 1;
  const base = new THREE.Color(spec.color);
  const [furrowC, foldC, crestC] = (build?.colors ?? []).map((c) => new THREE.Color(c));
  const pos = [], col = [], idx = [];
  const d = new THREE.Vector3(), tmp = new THREE.Color();
  for (let i = 0; i <= nv; i++) {
    const u = i / nv, phi = u * Math.PI * 0.8; // open below
    for (let j = 0; j <= nu; j++) {
      const th = (j / nu) * Math.PI * 2;
      d.setFromSphericalCoords(1, phi, th);
      const lobe = noise.fbm(d.x * 1.4 + 5, d.y * 1.4, d.z * 1.4, 2);
      const wx = noise.fbm(d.x * 2, d.y * 2 + 9, d.z * 2, 2), wz = noise.fbm(d.x * 2 + 17, d.y * 2, d.z * 2, 2);
      const f = noise.fbm(d.x * 2.8 + wx * (build ? 1.1 : 1.6), d.y * 2.8, d.z * 2.8 + wz * (build ? 1.1 : 1.6), 1);
      // refined: rounded winding tubes between neighbouring contour lines of the noise. Folds, never closed pits (Morchella)
      const ridge = build ? Math.abs(Math.sin(Math.PI * (f * 2.3 + 0.5))) : Math.min(1, Math.abs(f) * 4.5); // 0 along the winding zero line: a furrow
      const r = (1 + (build ? 0.5 : 0.45) * lobe) * (1 - (build ? 0.17 : 0.13) * (1 - Math.sqrt(ridge))) * (1 - 0.22 * u * u * u); // margin tucks inwards
      const [wide, tall] = build ? [build.radius, build.height] : [0.76, 0.48];
      let x = d.x * wide * r, z = d.z * wide * r;
      const y = d.y * tall * r;
      if (stipe && u > 0.7) { // the margin hangs free: never let it meet the stalk (a morel's margin is fused)
        const a = Math.atan2(d.z, d.x), s = stipe.surfacePoint(headPos.y + y, a).p;
        const min = Math.hypot(s.x - headPos.x, s.z - headPos.z) + 0.09, have = Math.hypot(x, z);
        if (have < min) { x = Math.cos(a) * min; z = Math.sin(a) * min; }
      }
      pos.push(x, y, z);
      if (build) tmp.copy(furrowC).lerp(foldC, Math.min(1, ridge * 1.7)).lerp(crestC, Math.max(0, ridge - 0.6) * (1.6 + 1.5 * lobe));
      else tmp.copy(base).multiplyScalar(0.45 + 0.6 * Math.sqrt(ridge));
      col.push(tmp.r, tmp.g, tmp.b);
    }
  }
  for (let i = 0; i < nv; i++) {
    for (let j = 0; j < nu; j++) {
      const a = i * cols + j, b = a + 1, c = a + cols, e = c + 1;
      idx.push(a, c, b, b, c, e);
    }
  }
  if (stipe) { // recessed floor from the lip up to the stalk: no empty dome below (that is the morel's hollow interior)
    const rim = nv * cols, first = pos.length / 3;
    if (build) tmp.copy(furrowC);
    else tmp.copy(base).multiplyScalar(0.4);
    for (let ring = 0; ring < 2; ring++) {
      for (let j = 0; j <= nu; j++) {
        const x = pos[(rim + j) * 3], y = pos[(rim + j) * 3 + 1], z = pos[(rim + j) * 3 + 2];
        if (ring === 0) pos.push(x, y, z);
        else {
          const s = stipe.surfacePoint(headPos.y + y + 0.12, Math.atan2(z, x)).p;
          pos.push(s.x - headPos.x, y + 0.12, s.z - headPos.z);
        }
        col.push(tmp.r, tmp.g, tmp.b);
      }
    }
    for (let j = 0; j < nu; j++) {
      const a = first + j, b = a + 1, c = a + cols, e = c + 1;
      idx.push(a, c, b, b, c, e);
    }
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('color', new THREE.Float32BufferAttribute(col, 3));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  fixSeams(geo, nu, nv, 0, [0, 1, 0]);
  const mesh = new THREE.Mesh(geo, materials.vertexColored(build ? 0.5 : 0.62));
  mesh.name = 'part:pileus';
  return { mesh };
}
