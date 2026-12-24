// True lamellae: thin blades radiating from the stipe to the rim, merged into ONE draw call.
// Long lamellae alternate with short ones (lamellulae); attachment type changes where and how deep they start.
import * as THREE from 'three';

// Gap between the stalk surface and the first point of a long blade (negative: sunk into the stalk).
const GAP = { free: 0.06, adnexed: 0.012, adnate: -0.012, decurrent: -0.012, unknown: 0.012 };
const START = { free: 0.26, adnexed: 0.18, adnate: 0.1, decurrent: 0.08, unknown: 0.18 }; // only when there is no stalk
const W_ROOT = 0.0045, W_EDGE = 0.0018; // half thickness where the blade meets the flesh and at its free edge

function depth(attachment, u) {
  if (attachment === 'decurrent') return 0.9 - 0.45 * u;
  if (attachment === 'free') return 0.3 + 0.7 * Math.sin(u * Math.PI * 0.85);
  return 0.25 + 0.75 * Math.sin(u * Math.PI * 0.9 + 0.1);
}

/** Radius s at which the underside meets the stalk in direction th (a few steps: the height there sets the girth). */
export function jointAt(cap, stipe, capPos, th, gap) {
  const p = new THREE.Vector3();
  let s = 0.15;
  for (let i = 0; i < 4; i++) {
    const y = cap.sampleInner(Math.min(0.9, s), th, p).y + capPos.y;
    s = (stipe.surfaceRadius(Math.min(1, Math.max(0, y / stipe.length)), th) + gap) / cap.reach(th);
  }
  return s;
}

/** capPos: position of the cap group (blades are built in cap-local space). */
export function buildGills(spec, ctx, cap, stipe, capPos) {
  const { hymenium: rand, q, materials } = ctx;
  const N = spec.build ? Math.max(cap.reach(0) > 1.1 ? 230 : 144, q.gills) : q.gills, M = q.gillSteps;
  const { build } = spec;
  const D = build?.depth ?? 0.13;
  const base = new THREE.Color(build?.color ?? spec.color).multiplyScalar(build?.light ?? 1); // light: white gills must not read as grey from below
  const pos = [], col = [], idx = [];
  const T = new THREE.Vector3();
  const tint = new THREE.Color();

  /** Where a long blade starts (cap radius s) so that it meets the stalk the way the text says. */
  function startAt(th) {
    if (!stipe) return START[spec.attachment] ?? START.unknown;
    if (cap.steep) return jointAt(cap, stipe, capPos, th, GAP[spec.attachment] ?? GAP.unknown);
    const y = cap.sampleInner(0.15, th, T).y + capPos.y;
    return (stipe.surfaceRadius(Math.min(1, y / stipe.length), th) + (GAP[spec.attachment] ?? GAP.unknown)) / cap.reach(th);
  }
  // Long blades must not fuse around the stalk: with a thin stalk fewer of them reach it (more short tiers).
  const step = N / 4 > (2 * Math.PI * Math.max(0.05, startAt(0))) / (W_ROOT * 4) ? 8 : 4;
  const tiers = step === 8 ? [0, 0.78, 0.62, 0.78, 0.38, 0.78, 0.62, 0.78] : [0, 0.62, 0.38, 0.62];

  /** One blade: stations [{top, bot, open, tone}] from the stalk side to the rim. */
  function blade(stations, th) {
    const tx = -Math.sin(th), tz = Math.cos(th);
    const vb = pos.length / 3;
    for (const { top, bot, open, tone } of stations) {
      pos.push(top.x - tx * W_ROOT, top.y, top.z - tz * W_ROOT, top.x + tx * W_ROOT, top.y, top.z + tz * W_ROOT,
        bot.x - tx * W_EDGE, bot.y, bot.z - tz * W_EDGE, bot.x + tx * W_EDGE, bot.y, bot.z + tz * W_EDGE);
      tint.copy(base).multiplyScalar((build ? 0.72 : 0.6) + 0.15 * open); // blade root: deep in the crevice
      col.push(tint.r, tint.g, tint.b, tint.r, tint.g, tint.b);
      tint.copy(base).multiplyScalar(tone * (build ? 0.9 + 0.1 * open : 0.75 + 0.25 * open));
      col.push(tint.r, tint.g, tint.b, tint.r, tint.g, tint.b);
    }
    const n = stations.length - 1;
    for (let m = 0; m < n; m++) {
      const a = vb + m * 4, b = a + 4; // [TL, TR, BL, BR] per station
      idx.push(a, b, a + 2, a + 2, b, b + 2);            // left face
      idx.push(a + 1, a + 3, b + 1, a + 3, b + 3, b + 1); // right face
      idx.push(a + 2, b + 2, a + 3, a + 3, b + 2, b + 3); // bottom edge
    }
    const e = vb + n * 4;
    idx.push(e, e + 1, e + 2, e + 1, e + 3, e + 2);       // outer end
    idx.push(vb, vb + 2, vb + 1, vb + 1, vb + 2, vb + 3); // inner end
  }

  for (let k = 0; k < N; k++) {
    const th = ((k + (rand() - 0.5) * 0.3) / N) * Math.PI * 2;
    const s0 = startAt(th);
    const frac = tiers[k % step];
    const sa = s0 + (0.97 - s0) * frac;
    const sb = 0.97;
    const tone = 0.94 + 0.1 * rand();
    const stations = [];
    for (let m = 0; m <= M; m++) {
      const u = m / M;
      const s = sa + (sb - sa) * u;
      cap.sampleInner(s, th, T);
      T.y += 0.012; // sink the blade into the flesh: no gap
      const d = D * depth(spec.attachment, u) * (frac > 0.5 ? 0.85 : 1)
        * (build && spec.attachment === 'decurrent' && frac ? Math.min(1, 0.08 + 4 * u) : 1) // short blades rise out of the flesh, no blunt ends
        * (build ? 1 - 0.8 * Math.pow(Math.max(0, (s - 0.7) / 0.27), 2) : 1); // refined blades run out into the thin edge
      stations.push({ top: T.clone(), bot: new THREE.Vector3(T.x, T.y - d, T.z), open: Math.min(1, Math.max(0, (s - 0.08) / 0.89)), tone });
    }
    if (spec.attachment === 'decurrent' && stipe && frac === 0) { // long blades run down the stalk and fade out
      const first = stations[0];
      const y0 = first.top.y + capPos.y, d0 = first.top.y - first.bot.y;
      for (let m = 1; m <= 4; m++) {
        const u = m / 4, y = y0 - m * 0.05;
        const root = stipe.surfacePoint(y, th).p.sub(capPos);
        const edge = stipe.surfacePoint(y - d0 * (1 - u), th);
        stations.unshift({ top: root, bot: edge.p.sub(capPos).addScaledVector(edge.n, 0.035 * (1 - u)), open: 0, tone });
      }
    }
    blade(stations, th);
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
