// Hypogeous fruiting body (truffle-like): a lumpy tuber with a rough outer skin (peridium) and a cut-away window
// that shows the marbled inner tissue (gleba). No cap, no stalk. The window is a clipping plane (smooth edge), not removed faces.
import * as THREE from 'three';
import { mergeVertices } from 'three/addons/utils/BufferGeometryUtils.js';

export function buildHypogeous(spec, ctx) {
  const { rand, q, materials } = ctx;
  const waves = Array.from({ length: 7 }, (_, i) => ({
    d: new THREE.Vector3(rand() - 0.5, rand() - 0.5, rand() - 0.5).normalize(),
    f: 1.4 + rand() * (i < 3 ? 2.5 : 7),
    a: (i < 3 ? 0.07 : 0.025) * (0.5 + rand()),
    p: rand() * 6.2832,
  }));
  const R = 0.62;
  const displace = (v, k) => {
    let n = 0;
    for (const w of waves) n += w.a * Math.sin(w.f * v.dot(w.d) + w.p);
    const r = R * k * (1 + n);
    return v.clone().normalize().multiplyScalar(r).multiply(new THREE.Vector3(1, 0.8, 1));
  };

  // Smooth cut-away window: the skin is clipped by a plane (world space; the tuber group is not rotated).
  const window = new THREE.Plane(new THREE.Vector3(0, 0, -1), 0.4);

  function tuber(k) {
    let g = new THREE.IcosahedronGeometry(1, q.tuber);
    g.deleteAttribute('normal');
    g.deleteAttribute('uv');
    g = mergeVertices(g, 1e-4);
    const p = g.attributes.position;
    const uv = new Float32Array(p.count * 2);
    const v = new THREE.Vector3();
    for (let i = 0; i < p.count; i++) {
      v.fromBufferAttribute(p, i).normalize();
      uv[i * 2] = Math.atan2(v.z, v.x) / (Math.PI * 2) + 0.5;
      uv[i * 2 + 1] = Math.acos(v.y) / Math.PI;
      const d = displace(v, k);
      p.setXYZ(i, d.x, d.y, d.z);
    }
    g.setAttribute('uv', new THREE.BufferAttribute(uv, 2));
    g.computeVertexNormals();
    return g;
  }

  const skin = materials.peridium('#7A5236');
  skin.clippingPlanes = [window];
  const peridium = new THREE.Mesh(tuber(1), skin);
  peridium.name = 'part:peridium';
  const gleba = new THREE.Mesh(tuber(0.93), materials.gleba(spec.glebaColor || '#D9C3A0'));
  gleba.name = 'part:gleba';
  peridium.position.y = gleba.position.y = R * 0.8; // rests on the ground plane
  return { peridium, gleba };
}
