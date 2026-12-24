// Organic stipe: variable radius along a gently bent centre line, seeded ripples, flare into the cap, optional hollow base.
import * as THREE from 'three';
import { fixSeams } from './cap.js';
import { applyAO } from '../ao.js';

const FORMS = {
  cylindrical: (t) => 1.0 + 0.1 * (1 - t),
  clavate: (t) => 0.75 + 0.8 * Math.pow(1 - t, 1.6),
  fusiform: (t) => 0.72 + 0.55 * Math.sin(Math.PI * (0.06 + 0.88 * t)),
  bulbous: (t) => 0.9 + 1.2 * Math.exp(-Math.pow(t / 0.11, 2)) + 0.1 * (1 - t),
  tapering: (t) => 1.25 - 0.6 * t,
  stout: (t) => 1.12 + 0.12 * (1 - t),
  hollow: (t) => 1.0 + 0.06 * (1 - t),
};
const smooth = (a, b, x) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };

/** Smooth curve through [x, y] control points with rising x (cubic Hermite, slopes from the neighbours). */
export function spline(pts) {
  const slope = pts.map((_, i) => {
    const a = pts[Math.max(0, i - 1)], b = pts[Math.min(pts.length - 1, i + 1)];
    return (b[1] - a[1]) / (b[0] - a[0]);
  });
  return (x) => {
    let i = 0;
    while (i < pts.length - 2 && x > pts[i + 1][0]) i++;
    const h = pts[i + 1][0] - pts[i][0], t = Math.min(1, Math.max(0, (x - pts[i][0]) / h)), t2 = t * t, t3 = t2 * t;
    return (2 * t3 - 3 * t2 + 1) * pts[i][1] + (t3 - 2 * t2 + t) * h * slope[i] + (3 * t2 - 2 * t3) * pts[i + 1][1] + (t3 - t2) * h * slope[i + 1];
  };
}

/** opts: { length, topFlare }. y runs 0 (ground) .. length (inside the cap flesh). */
export function buildStipe(spec, ctx, opts) {
  const { rand, harmonics, noise, q, materials } = ctx;
  const { build } = spec;
  const nu = build ? q.stipeU * 2 : q.stipeU, nv = build ? q.stipeV * 2 : q.stipeV, L = opts.length;
  const r0 = 0.12 * spec.thickness;
  const form = FORMS[spec.form] ?? FORMS.cylindrical;
  const ang = rand() * Math.PI * 2;
  const bend = (spec.curvature + 0.03 + 0.03 * rand()) * L * 0.35;
  const h = harmonics(rand, 3, 4, 0.04);
  const ph = rand() * 6.2832;

  const swell = ['bulbous', 'tapering', 'hollow'].includes(spec.form) ? 0 : 0.18; // natural thickening at the foot
  const girth = build && spline(build.radii);
  const radiusAt = (t) => (build ? girth(t) : r0 * form(t) * (1 + swell * Math.exp(-Math.pow(t / 0.16, 2)))) * (1 + opts.topFlare * Math.pow(smooth(0.8, 1, t), 2));
  const centerAt = (t, out = new THREE.Vector3()) => {
    const d = bend * Math.sin(Math.PI * 0.8 * t);
    return out.set(Math.cos(ang) * d, t * L, Math.sin(ang) * d);
  };
  // irregular girth, calmer under the cap so the junction stays closed
  const knobs = (th, t) => 0.13 * noise.fbm(Math.cos(th) * 1.2 + 31, t * L * 3.2, Math.sin(th) * 1.2, 2) * (1 - 0.7 * smooth(0.75, 1, t));
  const ripple = (th, t) => 1 + h(th) + knobs(th, t) + 0.012 * Math.sin(th * 11 + t * 5 + ph);
  const ringPoint = (t, th, rScale, out) => {
    centerAt(t, out);
    const r = radiusAt(t) * ripple(th, t) * rScale;
    out.x += r * Math.cos(th);
    out.z += r * Math.sin(th);
    return out;
  };

  const cols = nu + 1;
  const pos = [], uv = [], idx = [];
  const p = new THREE.Vector3();
  for (let i = 0; i <= nv; i++) {
    for (let j = 0; j <= nu; j++) {
      ringPoint(i / nv, (j / nu) * Math.PI * 2, 1, p);
      pos.push(p.x, p.y, p.z);
      uv.push(j / nu, i / nv);
    }
  }
  for (let i = 0; i < nv; i++) {
    for (let j = 0; j < nu; j++) {
      const a = i * cols + j, b = a + 1, c = a + cols, d = c + 1;
      idx.push(a, c, b, b, c, d);
    }
  }
  let nOuter = (nv + 1) * cols;
  const hollowTop = 0.2;
  const hv = 4;
  if (spec.form === 'hollow') { // visible dark interior at the base
    for (let i = 0; i <= hv; i++) {
      for (let j = 0; j <= nu; j++) {
        ringPoint((i / hv) * hollowTop, (j / nu) * Math.PI * 2, 0.62, p);
        pos.push(p.x, p.y, p.z);
        uv.push(j / nu, i / hv);
      }
    }
    for (let i = 0; i < hv; i++) {
      for (let j = 0; j < nu; j++) {
        const a = nOuter + i * cols + j, b = a + 1, c = a + cols, d = c + 1;
        idx.push(a, b, c, b, d, c);
      }
    }
    // thin lip joining the outer wall to the inner wall at the open base
    for (let j = 0; j < nu; j++) {
      const o0 = j, o1 = j + 1, n0 = nOuter + j, n1 = nOuter + j + 1;
      idx.push(o0, o1, n0, o1, n1, n0);
    }
  } else { // closed foot
    const c0 = pos.length / 3;
    centerAt(0, p);
    pos.push(p.x, p.y, p.z);
    uv.push(0.5, 0);
    for (let j = 0; j < nu; j++) idx.push(c0, j + 1, j);
  }

  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  fixSeams(geo, nu, nv, 0, null);

  // shaded under the cap and slightly at the ground contact
  applyAO(geo, (k) => {
    const t = geo.attributes.position.getY(k) / L;
    return (1 - 0.45 * smooth(0.7, 1, t)) * (0.8 + 0.2 * smooth(0, 0.12, t));
  });

  const mesh = new THREE.Mesh(geo, materials.stipe(spec.color, spec.pattern, build && { ...build, height: L }));
  mesh.name = 'part:stipe';
  return {
    mesh,
    length: L,
    radiusAt,
    centerAt,
    /** Real radius in direction th (radiusAt ignores ripple); attached parts must use this or they clip. */
    surfaceRadius: (t, th) => radiusAt(t) * ripple(th, t),
    /** Point and outward normal on the stalk surface at absolute height y. */
    surfacePoint(y, th) {
      const t = Math.min(1, Math.max(0, y / L));
      const c = centerAt(t), r = radiusAt(t) * ripple(th, t);
      return { p: new THREE.Vector3(c.x + r * Math.cos(th), y, c.z + r * Math.sin(th)), n: new THREE.Vector3(Math.cos(th), 0, Math.sin(th)) };
    },
  };
}
