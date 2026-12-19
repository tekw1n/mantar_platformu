// Tubular pore layer: hundreds of short hexagonal tubes with a dark floor, hanging from the flesh along its normal.
// One InstancedMesh (one draw call); the instance count drops on compact devices.
import * as THREE from 'three';

function tubeGeometry(length) {
  const pos = [], col = [], idx = [];
  const n = 6;
  const light = [1, 1, 1], deep = [0.55, 0.55, 0.55], dark = [0.22, 0.22, 0.22];
  for (let i = 0; i < n; i++) { // side wall: top ring (deep, y=0) and opening ring (y=-length)
    const a = (i / n) * Math.PI * 2;
    pos.push(Math.cos(a), 0, Math.sin(a), Math.cos(a), -length, Math.sin(a));
    col.push(...deep, ...light);
  }
  for (let i = 0; i < n; i++) {
    const a = i * 2, b = ((i + 1) % n) * 2;
    idx.push(a, a + 1, b, b, a + 1, b + 1);
  }
  const c0 = pos.length / 3; // dark floor just inside the tube
  pos.push(0, -0.01, 0);
  col.push(...dark);
  for (let i = 0; i < n; i++) {
    const a = (i / n) * Math.PI * 2;
    pos.push(Math.cos(a) * 0.86, -0.01, Math.sin(a) * 0.86);
    col.push(...dark);
  }
  for (let i = 0; i < n; i++) idx.push(c0, c0 + 1 + i, c0 + 1 + ((i + 1) % n));
  const g = new THREE.BufferGeometry();
  g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  g.setAttribute('color', new THREE.Float32BufferAttribute(col, 3));
  g.setIndex(idx);
  g.computeVertexNormals();
  return g;
}

export function buildPores(spec, ctx, cap) {
  const { hymenium: rand, q, materials } = ctx;
  const N = q.pores;
  const L = 0.1;
  const pr = 0.5 * Math.sqrt(3.4 / N); // tube radius so neighbours just touch
  const geo = tubeGeometry(L);
  const mesh = new THREE.InstancedMesh(geo, materials.vertexColored(0.8), N);
  mesh.name = 'part:pores';
  const base = new THREE.Color(spec.color);
  const P = new THREE.Vector3(), A = new THREE.Vector3(), B = new THREE.Vector3(), nrm = new THREE.Vector3();
  const q4 = new THREE.Quaternion(), m4 = new THREE.Matrix4(), sc = new THREE.Vector3(pr, 1, pr);
  const down = new THREE.Vector3(0, -1, 0), tint = new THREE.Color();
  for (let k = 0; k < N; k++) {
    const s = 0.12 + 0.84 * Math.sqrt((k + 0.5) / N);
    const th = k * 2.399963;
    cap.sampleInner(s, th, P);
    cap.sampleInner(s + 0.012, th, A).sub(P);
    cap.sampleInner(s, th + 0.02, B).sub(P);
    nrm.crossVectors(B, A).normalize();
    if (nrm.y > 0) nrm.negate();
    q4.setFromUnitVectors(down, nrm);
    P.addScaledVector(nrm, 0.004);
    m4.compose(P, q4, sc);
    mesh.setMatrixAt(k, m4);
    tint.copy(base).multiplyScalar(0.9 + 0.2 * rand());
    mesh.setColorAt(k, tint);
  }
  mesh.instanceMatrix.needsUpdate = true;
  mesh.instanceColor.needsUpdate = true;
  return { mesh };
}
