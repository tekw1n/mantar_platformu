// Hypogeous fruiting body (truffle-like): a lumpy tuber with its outer skin (peridium), cut open on one side. The cut is
// a clipping plane on the skin plus a flat face in that plane: a thin skin rim around the veined inner tissue (gleba).
import * as THREE from 'three';
import { fixSeams } from './cap.js';
import { mergeVertices } from 'three/addons/utils/BufferGeometryUtils.js';

const R = 0.62, SQUASH = 0.8, CUT = 0.4, SKIN = 0.93; // CUT: z of the section; SKIN: inner / outer radius of the peridium

export function buildHypogeous(spec, ctx) {
  const { rand, noise, q, materials } = ctx;
  const waves = Array.from({ length: 7 }, (_, i) => ({
    d: new THREE.Vector3(rand() - 0.5, rand() - 0.5, rand() - 0.5).normalize(),
    f: 1.4 + rand() * (i < 3 ? 2.5 : 7),
    a: (i < 3 ? 0.07 : 0.025) * (0.5 + rand()),
    p: rand() * 6.2832,
  }));
  /** Radius (before the vertical squash) in unit direction v. */
  const radius = (v) => {
    let n = 0.07 * noise.fbm(v.x * 2.3, v.y * 2.3, v.z * 2.3, 2);
    for (const w of waves) n += w.a * Math.sin(w.f * v.dot(w.d) + w.p);
    return R * (1 + n);
  };

  // Smooth cut-away window: the skin is clipped by a plane (world space; the tuber group is not rotated).
  const window = new THREE.Plane(new THREE.Vector3(0, 0, -1), CUT);

  const { build } = spec.cap;

  function tuber() {
    if (build) { // a globe grid carries its own seam columns, so the skin texture closes without a smeared strip
      const nu = q.low ? 64 : 112, nv = q.low ? 40 : 70;
      const g = new THREE.SphereGeometry(1, nu, nv), p = g.attributes.position, v = new THREE.Vector3();
      for (let i = 0; i < p.count; i++) {
        v.fromBufferAttribute(p, i).normalize();
        const r = radius(v);
        p.setXYZ(i, v.x * r, v.y * r * SQUASH, v.z * r);
      }
      g.computeVertexNormals();
      fixSeams(g, nu, nv, 0, [0, 1, 0]);
      return g;
    }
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
      const r = radius(v);
      p.setXYZ(i, v.x * r, v.y * r * SQUASH, v.z * r);
    }
    g.setAttribute('uv', new THREE.BufferAttribute(uv, 2));
    g.computeVertexNormals();
    return g;
  }

  /** Distance from the axis to the body scaled by k, in the section plane, direction a. */
  const v = new THREE.Vector3();
  function outline(a, k) {
    let lo = 0, hi = 1;
    for (let i = 0; i < 18; i++) {
      const mid = (lo + hi) / 2;
      v.set(Math.cos(a) * mid, (Math.sin(a) * mid) / SQUASH, CUT);
      const len = v.length();
      if (len < k * radius(v.divideScalar(len))) lo = mid; else hi = mid;
    }
    return lo;
  }

  /** Flat polar strip in the section plane between two outlines (from null: the centre). */
  function section(from, to, rings) {
    const nu = q.capU, cols = nu + 1;
    const pos = [], uv = [], nor = [], idx = [];
    for (let i = 0; i <= rings; i++) {
      for (let j = 0; j <= nu; j++) {
        const a = ((j % nu) / nu) * Math.PI * 2;
        const near = from === null ? 0 : outline(a, from);
        const r = near + (outline(a, to) - near) * (i / rings);
        const x = Math.cos(a) * r, y = Math.sin(a) * r;
        pos.push(x, y, CUT - 0.002);
        nor.push(0, 0, 1);
        uv.push(x / (2 * R) + 0.5, y / (2 * R) + 0.5);
      }
    }
    for (let i = 0; i < rings; i++) {
      for (let j = 0; j < nu; j++) {
        const a = i * cols + j, b = a + 1, c = a + cols, d = c + 1;
        idx.push(a, c, b, b, c, d);
      }
    }
    const g = new THREE.BufferGeometry();
    g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
    g.setAttribute('normal', new THREE.Float32BufferAttribute(nor, 3));
    g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
    g.setIndex(idx);
    return g;
  }

  const skin = materials.peridium(spec.cap.color, spec.cap.surface, build);
  skin.clippingPlanes = [window];
  const rim = section(SKIN, 1, 1);
  const tone = new THREE.Color(build?.colors[0] ?? spec.cap.color).multiplyScalar(build ? 1 : 0.8);
  rim.setAttribute('color', new THREE.Float32BufferAttribute(Array.from({ length: rim.attributes.position.count }, () => [tone.r, tone.g, tone.b]).flat(), 3));
  const peridium = new THREE.Group();
  peridium.add(new THREE.Mesh(tuber(), skin), new THREE.Mesh(rim, materials.vertexColored(0.9)));
  peridium.name = 'part:peridium';
  const gleba = new THREE.Mesh(section(null, SKIN, 6), materials.gleba('#D9C3A0', 2 * R, build));
  gleba.name = 'part:gleba';
  peridium.position.y = gleba.position.y = R * SQUASH; // rests on the ground plane
  return { peridium, gleba };
}
