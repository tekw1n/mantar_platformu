// Parametric pileus: outer skin + inner flesh surface + rim band, seeded asymmetry, five-plus form profiles, margin styles.
import * as THREE from 'three';
import { applyAO } from '../ao.js';

const R = 1; // normalised cap radius (the model is schematic: no real sizes exist in the data)
const smooth = (a, b, x) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };

function heightProfile(shape, s, irr) {
  switch (shape) {
    case 'shell':
    case 'flat': return 0.17 * (1 - s * s) + 0.02;
    case 'conical': return 0.95 * Math.pow(1 - s, 1.25);
    case 'funnel': return 0.52 * Math.pow(s, 1.8) - 0.12;
    case 'cushion': return 0.62 * Math.pow(Math.max(0, 1 - Math.pow(s, 2.6)), 0.62);
    case 'umbonate': return 0.36 * Math.sqrt(Math.max(0, 1 - s * s)) + 0.2 * Math.exp(-Math.pow(s / 0.2, 2));
    case 'irregular': return 0.5 * Math.sqrt(Math.max(0, 1 - s * s)) * (1 + irr);
    default: return 0.55 * Math.sqrt(Math.max(0, 1 - s * s)); // convex
  }
}

/** Average the normals of the first and last column (the u seam) and pin the pole normals. */
export function fixSeams(geometry, cols, rows, base, poleNormal) {
  const n = geometry.attributes.normal;
  for (let i = 0; i <= rows; i++) {
    const a = base + i * (cols + 1);
    const b = a + cols;
    const x = n.getX(a) + n.getX(b), y = n.getY(a) + n.getY(b), z = n.getZ(a) + n.getZ(b);
    const l = Math.hypot(x, y, z) || 1;
    n.setXYZ(a, x / l, y / l, z / l);
    n.setXYZ(b, x / l, y / l, z / l);
  }
  if (poleNormal) for (let j = 0; j <= cols; j++) n.setXYZ(base + j, poleNormal[0], poleNormal[1], poleNormal[2]);
}

export function buildCap(spec, ctx) {
  const { rand, harmonics, noise, q, materials } = ctx;
  const nu = q.capU, nv = q.capV;
  const asym = harmonics(rand, 3, 3, 0.05);
  const lift = harmonics(rand, 2, 2, 0.06);
  const irr = spec.shape === 'irregular' ? harmonics(rand, 4, 5, 0.2) : () => 0;
  const kStri = Math.max(6, Math.floor(nu / 3));
  const kW = 5 + Math.floor(rand() * 4), pW = rand() * 6.2832;
  const wob = harmonics(rand, 3, 9, 0.05);
  const phReg = rand() * 6.2832;
  // oyster / fan outline: the stalk stays at s = 0, the blade of the cap reaches far to one side only
  const reach = spec.shape === 'shell' ? (th) => 0.22 + 1.2 * Math.pow((1 + Math.cos(th)) / 2, 0.8) : () => 1;
  const margin = (th) => {
    switch (spec.margin) {
      case 'smooth': case 'incurved': return [0, 0];
      case 'striate': { // grooves drift and vary in depth
        const warp = noise.fbm(Math.cos(th) * 1.5, 3.1, Math.sin(th) * 1.5, 2) * 2;
        return [0, 0.012 * (1 + 0.6 * warp) * Math.cos(th * kStri + 1.5 * warp)];
      }
      case 'wavy': { // domain-warped wave: lobes of unequal width and height
        const warp = noise.fbm(Math.cos(th) * 1.5, 7.7, Math.sin(th) * 1.5, 2) * 2;
        const wave = Math.sin(th * kW + pW + 1.2 * warp) * (1 + 0.45 * warp);
        return [0.03 * wave, 0.09 * wave];
      }
      case 'irregular': return [wob(th), wob(th) * 1.6];
      default: return [0.012 * Math.sin(th * 3 + phReg), 0];
    }
  };

  // Lumps, a lopsided outline and a ragged edge. One value per (s, theta) for BOTH surfaces, so the thin flesh never
  // self-intersects and everything hung on sampleInner follows. Frequencies stay low: capU is only 40 on compact devices.
  const lump = spec.shape === 'flat' || spec.shape === 'shell' ? 0.028 : 0.062; // flat caps are low: keep the profile readable
  // a visibly wavy edge is a diagnostic trait: only species recorded as such get the full amount
  const wavyEdge = spec.margin === 'wavy' || spec.margin === 'irregular';
  const ragged = wavyEdge ? 0.04 : 0.01;
  const rimCalm = wavyEdge ? 0 : 0.8; // lumps die out towards an edge that is recorded as even
  function organic(s, th) {
    const c = Math.cos(th), n = Math.sin(th);
    const open = smooth(0.2, 0.55, s); // nothing around the stalk attachment
    return {
      r: 1 + 0.11 * noise.fbm(c * 1.3, 11.5, n * 1.3, 1) * s * s,
      y: lump * noise.fbm(s * c * 2.1, 0.4, s * n * 2.1, 2) * open * (1 - rimCalm * s * s * s * s) + ragged * noise.fbm(c * 2.2, 23.9, n * 2.2, 1) * s * s * s,
    };
  }

  /** Point on the outer (inner=false) or flesh-side (inner=true) surface. s in [0,1] centre -> rim. */
  function surface(s, th, inner, out = new THREE.Vector3()) {
    const [dr, dy] = margin(th);
    let r = R * s * (1 + asym(th) * s + dr * s * s * s);
    let y = heightProfile(spec.shape, s, irr(th)) * (1 + lift(th) * 0.5 * s) + dy * s * s * s;
    if (spec.margin === 'incurved') { r *= 1 - 0.07 * Math.pow(s, 6); y -= 0.06 * Math.pow(s, 6); }
    else if (spec.margin !== 'wavy' && spec.shape !== 'funnel') { r *= 1 - 0.04 * Math.pow(s, 6); y -= 0.045 * Math.pow(s, 6); } // fleshy rolled edge
    if (spec.pattern === 'brain' && !inner) { // folded lobes, fading out at the rim
      // low frequencies: finer folds alias into spikes at this mesh resolution
      const a = s * Math.cos(th), b = s * Math.sin(th);
      const fold = Math.abs(Math.sin(5 * a + 1.8 * Math.sin(5 * b)) * Math.sin(5 * b + 1.8 * Math.sin(4 * a)));
      y += 0.13 * Math.sqrt(fold) * (1 - Math.pow(s, 6));
    }
    const o = organic(s, th);
    r *= o.r * reach(th);
    y += o.y;
    if (inner) { y -= 0.11 - 0.075 * s; r *= 1 - 0.025 * Math.pow(s, 4); }
    return out.set(r * Math.cos(th), y, r * Math.sin(th));
  }

  const cols = nu + 1;
  const per = (nv + 1) * cols;
  const pos = new Float32Array(per * 2 * 3);
  const uv = new Float32Array(per * 2 * 2);
  const p = new THREE.Vector3();
  for (let b = 0; b < 2; b++) {
    for (let i = 0; i <= nv; i++) {
      for (let j = 0; j <= nu; j++) {
        const k = b * per + i * cols + j;
        surface(i / nv, (j / nu) * Math.PI * 2, b === 1, p);
        pos.set([p.x, p.y, p.z], k * 3);
        uv.set([j / nu, i / nv], k * 2);
      }
    }
  }
  const outer = [], rest = [];
  for (let i = 0; i < nv; i++) {
    for (let j = 0; j < nu; j++) {
      const a = i * cols + j, b = a + 1, c = a + cols, d = c + 1;
      outer.push(a, b, c, b, d, c);
      const A = per + a, B = per + b, C = per + c, D = per + d;
      rest.push(A, C, B, B, C, D);
    }
  }
  for (let j = 0; j < nu; j++) { // rim band, facing outwards
    const o0 = nv * cols + j, o1 = o0 + 1, n0 = per + o0, n1 = per + o1;
    rest.push(o0, o1, n0, o1, n1, n0);
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
  geo.setAttribute('uv', new THREE.BufferAttribute(uv, 2));
  geo.setIndex([...outer, ...rest]);
  geo.addGroup(0, outer.length, 0);
  geo.addGroup(outer.length, rest.length, 1);
  geo.computeVertexNormals();
  fixSeams(geo, nu, nv, 0, [0, 1, 0]);
  fixSeams(geo, nu, nv, per, [0, -1, 0]);

  // underside: darkest around the stalk, open at the rim
  applyAO(geo, (k) => (k < per ? 1 : 0.55 + 0.45 * Math.pow(Math.floor((k - per) / cols) / nv, 2)));

  const mesh = new THREE.Mesh(geo, materials.cap(spec.color, spec.surface, { pattern: spec.pattern, veil: spec.veil, toast: spec.shape === 'cushion' }));
  mesh.name = 'part:pileus';
  return {
    mesh,
    sampleInner: (s, th, out) => surface(s, th, true, out),
    /** World radius of s = 1 in direction th, for parts that start at a world distance from the stalk. */
    reach,
    innerCenterY: surface(0, 0, true).y,
  };
}
