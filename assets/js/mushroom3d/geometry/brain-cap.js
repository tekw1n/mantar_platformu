// Gyromitra head: a broad, lobed body covered in winding brain-like folds, with a lower margin that hangs free of the
// stalk. Deliberately unlike the morel (tall, honeycomb pits, rim fused to the stalk): the two are a deadly lookalike pair.
import * as THREE from 'three';
import { fixSeams } from './cap.js';

export function buildBrainCap(spec, ctx) {
  const { noise, q, materials } = ctx;
  const nu = q.morelU, nv = q.morelV, cols = nu + 1;
  const base = new THREE.Color(spec.color);
  const pos = [], col = [], idx = [];
  const d = new THREE.Vector3(), tmp = new THREE.Color();
  for (let i = 0; i <= nv; i++) {
    const u = i / nv, phi = u * Math.PI * 0.8; // open below
    for (let j = 0; j <= nu; j++) {
      const th = (j / nu) * Math.PI * 2;
      d.setFromSphericalCoords(1, phi, th);
      const lobe = noise.fbm(d.x * 1.4 + 5, d.y * 1.4, d.z * 1.4, 2);
      const wx = noise.fbm(d.x * 2, d.y * 2 + 9, d.z * 2, 2), wz = noise.fbm(d.x * 2 + 17, d.y * 2, d.z * 2, 2);
      const f = noise.fbm(d.x * 2.8 + wx * 1.6, d.y * 2.8, d.z * 2.8 + wz * 1.6, 1);
      const ridge = Math.min(1, Math.abs(f) * 4.5); // 0 along the winding zero line: a furrow
      const r = (1 + 0.45 * lobe) * (1 - 0.13 * (1 - Math.sqrt(ridge))) * (1 - 0.22 * u * u * u); // margin tucks inwards
      pos.push(d.x * 0.76 * r, d.y * 0.48 * r, d.z * 0.76 * r);
      tmp.copy(base).multiplyScalar(0.45 + 0.6 * Math.sqrt(ridge));
      col.push(tmp.r, tmp.g, tmp.b);
    }
  }
  for (let i = 0; i < nv; i++) {
    for (let j = 0; j < nu; j++) {
      const a = i * cols + j, b = a + 1, c = a + cols, e = c + 1;
      idx.push(a, c, b, b, c, e);
    }
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('color', new THREE.Float32BufferAttribute(col, 3));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  fixSeams(geo, nu, nv, 0, [0, 1, 0]);
  const mesh = new THREE.Mesh(geo, materials.vertexColored(0.62));
  mesh.name = 'part:pileus';
  return { mesh };
}
