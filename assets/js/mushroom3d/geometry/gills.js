// True lamellae: thin blades radiating from the stipe to the rim, merged into ONE draw call.
// Long lamellae alternate with short ones (lamellulae); attachment type changes where and how deep they start.
import * as THREE from 'three';

const START = { free: 0.26, adnexed: 0.18, adnate: 0.1, decurrent: 0.08, unknown: 0.18 };

function depth(attachment, u) {
  if (attachment === 'decurrent') return 0.9 - 0.45 * u;
  if (attachment === 'free') return 0.3 + 0.7 * Math.sin(u * Math.PI * 0.85);
  return 0.25 + 0.75 * Math.sin(u * Math.PI * 0.9 + 0.1);
}

export function buildGills(spec, ctx, cap) {
  const { hymenium: rand, q, materials } = ctx;
  const N = q.gills, M = q.gillSteps;
  const s0 = START[spec.attachment] ?? START.unknown;
  const D = 0.13;
  const base = new THREE.Color(spec.color);
  const pos = [], col = [], idx = [];
  const T = new THREE.Vector3();
  const tint = new THREE.Color();

  for (let k = 0; k < N; k++) {
    const th = ((k + (rand() - 0.5) * 0.3) / N) * Math.PI * 2;
    const kind = [0, 2, 1, 2][k % 4]; // long, short, medium, short
    const sa = s0 + (0.97 - s0) * [0, 0.38, 0.62][kind];
    const sb = 0.97;
    const tx = -Math.sin(th), tz = Math.cos(th);
    const v = 0.94 + 0.1 * rand();
    const vb = pos.length / 3;
    for (let m = 0; m <= M; m++) {
      const u = m / M;
      cap.sampleInner(sa + (sb - sa) * u, th, T);
      const w = 0.0075, d = D * depth(spec.attachment, u) * (kind === 2 ? 0.85 : 1);
      T.y += 0.012; // sink the blade into the flesh: no gap
      const top = [T.x, T.y, T.z], bot = [T.x, T.y - d, T.z];
      pos.push(top[0] - tx * w, top[1], top[2] - tz * w, top[0] + tx * w, top[1], top[2] + tz * w,
        bot[0] - tx * w * 0.6, bot[1], bot[2] - tz * w * 0.6, bot[0] + tx * w * 0.6, bot[1], bot[2] + tz * w * 0.6);
      const open = (sa + (sb - sa) * u - 0.08) / 0.89; // 0 at the stalk, 1 at the rim
      tint.copy(base).multiplyScalar(0.6 + 0.15 * open); // blade root: deep in the crevice
      col.push(tint.r, tint.g, tint.b, tint.r, tint.g, tint.b);
      tint.copy(base).multiplyScalar(v * (0.75 + 0.25 * open));
      col.push(tint.r, tint.g, tint.b, tint.r, tint.g, tint.b);
    }
    for (let m = 0; m < M; m++) {
      const a = vb + m * 4, b = a + 4; // [TL, TR, BL, BR] per station
      idx.push(a, b, a + 2, a + 2, b, b + 2);            // left face
      idx.push(a + 1, a + 3, b + 1, a + 3, b + 3, b + 1); // right face
      idx.push(a + 2, b + 2, a + 3, a + 3, b + 2, b + 3); // bottom edge
    }
    const e = vb + M * 4;
    idx.push(e, e + 1, e + 2, e + 1, e + 3, e + 2);       // outer end
    idx.push(vb, vb + 2, vb + 1, vb + 1, vb + 2, vb + 3); // inner end
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('color', new THREE.Float32BufferAttribute(col, 3));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  const mesh = new THREE.Mesh(geo, materials.vertexColored(0.75));
  mesh.name = 'part:lamellae';
  return { mesh };
}
