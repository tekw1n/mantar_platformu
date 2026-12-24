// Parametric pileus: outer skin + inner flesh surface + rim band, seeded asymmetry, five-plus form profiles, margin styles.
import * as THREE from 'three';
import { applyAO } from '../ao.js';
import { spline } from './stipe.js';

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

/**
 * Meridian of a refined cap (spec.build). Outside: a superellipse arc that runs past the widest point, so the edge rolls in
 * and the rows are evenly spaced along the skin. Flesh side: its own, flatter curve, which leaves real flesh at the centre.
 * Returns [radius, height]; on the flesh side the radius stays proportional to s, as gills and pores expect.
 */
function buildMeridian({ height, roll, fullness, hollow, profile, under }) {
  if (profile) { // funnels, umbos, shells: [radius, height] points from the centre to the edge, spaced by their real distance
    const at = [0];
    profile.slice(1).forEach(([r, y], i) => at.push(at[i] + Math.hypot(r - profile[i][0], y - profile[i][1])));
    const along = (k) => spline(profile.map((p, i) => [at[i] / at[at.length - 1], p[k]]));
    const rOut = along(0), yOut = along(1), yIn = spline(under); // under: height below the edge, by radius
    const [endR, endY] = profile[profile.length - 1];
    return (s, inner) => (inner ? [s * endR * 0.985, endY + yIn(s)] : [rOut(s), yOut(s)]);
  }
  const e = 2 / fullness;
  const arc = (s) => {
    const a = s * roll * Math.PI / 180, c = Math.cos(a);
    return [Math.pow(Math.sin(a), e), height * Math.sign(c) * Math.pow(Math.abs(c), e)];
  };
  const [rimR, rimY] = arc(1);
  return (s, inner) => (inner ? [s * rimR * 0.985, rimY + hollow * (1 - Math.pow(s, 2.2))] : arc(s));
}

/** Veil warts as real low lumps on the skin, so they show on the silhouette. at(s, th): point on the skin. */
function buildWarts(count, at, rand) {
  const spots = [];
  while (spots.length < count) { // the farthest of a few tries: spread out, but not in rings
    let best = null, far = -1;
    for (let k = 0; k < 6; k++) {
      const s = 0.9 * Math.pow(rand(), 0.62), th = rand() * 6.2832, x = s * Math.cos(th), y = s * Math.sin(th);
      const near = spots.reduce((m, o) => Math.min(m, Math.hypot(o.x - x, o.y - y)), 9);
      if (near > far) { far = near; best = { s, th, x, y }; }
    }
    spots.push(best);
  }
  const pos = [], idx = [], K = 9;
  const n = new THREE.Vector3(), t1 = new THREE.Vector3(), t2 = new THREE.Vector3(), v = new THREE.Vector3();
  for (const { s, th } of spots) {
    const p = at(s, th);
    t1.copy(at(Math.min(1, s + 0.02), th)).sub(p).normalize();
    n.crossVectors(at(s, th + 0.05 / Math.max(0.1, s)).sub(p), t1).normalize();
    if (n.x * Math.cos(th) * s + n.z * Math.sin(th) * s + n.y * (1 - s) < 0) n.negate(); // outwards, also where the edge rolls under
    t2.crossVectors(n, t1);
    const r = (0.014 + 0.042 * rand() * rand() + 0.008) * (1.25 - 0.6 * s), h = 0.014 + 0.018 * rand(), base = pos.length / 3;
    const jag = Array.from({ length: K }, () => 0.72 + 0.5 * rand());
    [[1.1, -0.006], [0.95, h * 0.6], [0.55, h]].forEach(([k, up]) => {
      for (let j = 0; j < K; j++) {
        const a = (j / K) * 6.2832, q2 = r * k * jag[j];
        v.copy(p).addScaledVector(t1, Math.cos(a) * q2).addScaledVector(t2, Math.sin(a) * q2).addScaledVector(n, up);
        pos.push(v.x, v.y, v.z);
      }
    });
    v.copy(p).addScaledVector(n, h * 1.05);
    pos.push(v.x, v.y, v.z);
    for (let j = 0; j < K; j++) {
      const j1 = (j + 1) % K;
      for (let ring = 0; ring < 2; ring++) {
        const a = base + ring * K + j, b = base + ring * K + j1;
        idx.push(a, b, a + K, b, b + K, a + K);
      }
      idx.push(base + 2 * K + j, base + 2 * K + j1, base + 3 * K);
    }
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  applyAO(geo, (k) => (k % (3 * K + 1) < K ? 0.7 : 1));
  return geo;
}

export function buildCap(spec, ctx) {
  const { rand, harmonics, noise, q, materials } = ctx;
  const { build } = spec;
  const nu = build ? q.capU * 2 : q.capU, nv = build ? q.capV * 2 : q.capV;
  const nvIn = q.capV; // rows of the flesh side
  const meridian = build && buildMeridian(build);
  const asym = harmonics(rand, 3, 3, 0.05);
  const lift = harmonics(rand, 2, 2, 0.06);
  const irr = spec.shape === 'irregular' ? harmonics(rand, 4, 5, 0.2) : () => 0;
  const kStri = Math.max(6, Math.floor(nu / 3));
  const kW = 5 + Math.floor(rand() * 4), pW = rand() * 6.2832;
  const wob = harmonics(rand, 3, 9, 0.05);
  const phReg = rand() * 6.2832;
  // oyster / fan outline: the stalk stays at s = 0, the blade of the cap reaches far to one side only
  const reach = spec.shape === 'shell' ? (th) => (build ? 0.34 : 0.22) + (build ? 1.08 : 1.2) * Math.pow((1 + Math.cos(th)) / 2, 0.8) : () => 1;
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
  const lump = build ? 0.1 : spec.shape === 'flat' || spec.shape === 'shell' ? 0.028 : 0.062; // flat caps are low: keep the profile readable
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
    if (build) {
      const [mr, my] = meridian(s, inner);
      const o = organic(s, th);
      const c = Math.cos(th), n = Math.sin(th);
      const sag = 0.1 * noise.fbm(c * 0.9, 37.1, n * 0.9, 2) * s * s; // one side hangs lower: no turned-on-a-lathe rim
      const rr = mr * (1 + 0.5 * asym(th) * s) * o.r;
      const [dr, dy] = wavyEdge ? margin(th) : [0, 0];
      const w = s * s * s, far = reach(th) * (1 + dr * w);
      return out.set(rr * far * c, my * (1 + lift(th) * 0.5 * s) + o.y + sag + dy * w, rr * far * n);
    }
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
  const total = per + (nvIn + 1) * cols;
  const pos = new Float32Array(total * 3);
  const uv = new Float32Array(total * 2);
  const p = new THREE.Vector3();
  for (let b = 0; b < 2; b++) {
    const rows = b ? nvIn : nv;
    for (let i = 0; i <= rows; i++) {
      for (let j = 0; j <= nu; j++) {
        const k = b * per + i * cols + j;
        const s = i / rows, th = (j / nu) * Math.PI * 2;
        surface(s, th, b === 1, p);
        pos.set([p.x, p.y, p.z], k * 3);
        // refined caps use a disc map (centre of the texture = centre of the cap): no pinched pole, no seam
        uv.set(build ? [0.5 + 0.5 * s * Math.cos(th), 0.5 + 0.5 * s * Math.sin(th)] : [j / nu, s], k * 2);
      }
    }
  }
  const outer = [], rest = [];
  for (let i = 0; i < nv; i++) {
    for (let j = 0; j < nu; j++) {
      const a = i * cols + j, b = a + 1, c = a + cols, d = c + 1;
      outer.push(a, b, c, b, d, c);
      if (i >= nvIn) continue;
      const A = per + a, B = per + b, C = per + c, D = per + d;
      rest.push(A, C, B, B, C, D);
    }
  }
  for (let j = 0; j < nu; j++) { // rim band, facing outwards
    const o0 = nv * cols + j, o1 = o0 + 1, n0 = per + nvIn * cols + j, n1 = n0 + 1;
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
  fixSeams(geo, nu, nvIn, per, [0, -1, 0]);

  // underside: darkest around the stalk, open at the rim
  applyAO(geo, (k) => (k < per ? 1 : (build ? 0.75 : 0.55) + (build ? 0.25 : 0.45) * Math.pow(Math.floor((k - per) / cols) / nvIn, 2)));

  const mesh = new THREE.Mesh(geo, materials.cap(spec.color, spec.surface, { pattern: spec.pattern, veil: spec.veil, toast: spec.shape === 'cushion', build: build && { ...build, surface: spec.surface, pattern: spec.pattern }, margin: spec.margin }));
  mesh.name = 'part:pileus';
  if (build?.warts && spec.veil) mesh.add(new THREE.Mesh(buildWarts(build.warts, (s, th) => surface(s, th, false), rand), materials.veil(spec.veil)));
  return {
    mesh,
    sampleInner: (s, th, out) => surface(s, th, true, out),
    /** World radius of s = 1 in direction th, for parts that start at a world distance from the stalk. */
    reach,
    steep: Boolean(build?.under),
    innerCenterY: surface(0, 0, true).y,
  };
}
