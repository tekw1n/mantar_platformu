// Assembles an anatomy from the structured morphology (PHP taxon_morph_params) or adopts a labelled GLB.
// Every anatomical group carries userData.partId. parts: Map<partId, Object3D[]>.
import * as THREE from 'three';
import { buildCap } from './geometry/cap.js';
import { buildGills } from './geometry/gills.js';
import { buildPores } from './geometry/pores.js';
import { buildFalseGills } from './geometry/false-gills.js';
import { buildStipe } from './geometry/stipe.js';
import { buildAnnulus } from './geometry/annulus.js';
import { buildVolva } from './geometry/volva.js';
import { buildMorelCap } from './geometry/morel-cap.js';
import { buildHypogeous } from './geometry/hypogeous.js';
import { buildBrainCap } from './geometry/brain-cap.js';
import { buildSpines } from './geometry/spines.js';

export const PART_IDS = ['pileus', 'lamellae', 'pores', 'false_gills', 'stipe', 'annulus', 'volva', 'alveoli', 'peridium', 'gleba', 'body', 'spines'];

function tag(parts, id, obj) {
  obj.traverse((o) => {
    o.userData.partId = id;
    if (o.isMesh) o.castShadow = o.receiveShadow = true;
  });
  if (!parts.has(id)) parts.set(id, []);
  parts.get(id).push(obj);
}

export function buildMushroom(spec, ctx) {
  const group = new THREE.Group();
  const parts = new Map();
  const add = (id, obj, parent = group) => { tag(parts, id, obj); parent.add(obj); };
  const type = spec.fruitingBodyType;

  if (type === 'hypogeous') {
    const t = buildHypogeous(spec, ctx);
    add('peridium', t.peridium);
    add('gleba', t.gleba);
    return { group, parts };
  }

  if (type === 'hydnoid') {
    const h = buildSpines(spec, ctx);
    add('body', h.body);
    add('spines', h.spines);
    return { group, parts };
  }

  if (type === 'morchelloid') {
    const capBase = spec.stipe.build?.length ?? 0.9;
    const stipe = spec.stipe.present ? buildStipe({ ...spec.stipe, form: 'hollow' }, ctx, { length: capBase + (spec.stipe.build ? 0.02 : 0.05), topFlare: spec.stipe.build ? 0 : 0.1 }) : null;
    const morel = buildMorelCap(spec.cap, ctx, stipe ? stipe.radiusAt(1) : 0.12);
    const top = stipe ? stipe.centerAt(1) : new THREE.Vector3();
    morel.mesh.position.set(top.x, capBase, top.z);
    add('alveoli', morel.mesh);
    if (stipe) add('stipe', stipe.mesh);
    return { group, parts };
  }

  if (type === 'gyromitroid') {
    const headY = spec.stipe.build?.length ?? 0.95;
    const stipe = spec.stipe.present ? buildStipe(spec.stipe, ctx, { length: headY + 0.2, topFlare: 0.14 }) : null;
    const top = stipe ? stipe.centerAt(1) : new THREE.Vector3();
    const headPos = new THREE.Vector3(top.x, headY, top.z);
    const head = buildBrainCap(spec.cap, ctx, stipe, headPos);
    head.mesh.position.copy(headPos);
    add('pileus', head.mesh);
    if (stipe) add('stipe', stipe.mesh);
    return { group, parts };
  }

  // agaricoid / boletoid / chanterelloid share the cap + stalk skeleton
  const capBase = spec.stipe.build?.length ?? { agaricoid: 1.0, boletoid: 0.82, chanterelloid: 0.72 }[type] * ({ tapering: 1.12, stout: 0.92 }[spec.stipe.form] ?? 1)
    * (spec.stipe.position === 'lateral' ? 0.55 : 1); // side stalks are short
  const cap = buildCap(spec.cap, ctx);
  // steep undersides (funnels) leave the stalk above their lowest point: reach up to where flesh and stalk really meet
  const joint = spec.cap.build?.under && Math.max(...[0, 1, 2, 3, 4, 5].map((k) => cap.sampleInner(Math.min(0.9, spec.stipe.build.radii.at(-1)[1] / cap.reach(k)), k).y));
  const L = capBase + (joint ?? cap.innerCenterY) + 0.04;
  const stipe = spec.stipe.present ? buildStipe(spec.stipe, ctx, { length: L, topFlare: type === 'chanterelloid' ? (spec.stipe.build ? 0 : 0.7) : 0.14 }) : null;
  const top = stipe ? stipe.centerAt(1) : new THREE.Vector3();
  const capGroup = new THREE.Group();
  capGroup.position.set(top.x, capBase, top.z);
  group.add(capGroup);

  add('pileus', cap.mesh, capGroup);
  const h = spec.hymenophore;
  if (h.type === 'gills') add('lamellae', buildGills(h, ctx, cap, stipe, capGroup.position).mesh, capGroup);
  else if (h.type === 'pores') add('pores', buildPores(h, ctx, cap, stipe, capGroup.position).mesh, capGroup);
  else if (h.type === 'false_gills') add('false_gills', buildFalseGills(h, ctx, cap, stipe, capGroup.position).mesh, capGroup);
  // hymenophore 'unknown': nothing is drawn

  if (stipe) {
    add('stipe', stipe.mesh);
    if (spec.annulusInfo.presence === 'present') add('annulus', buildAnnulus(spec.annulusInfo, ctx, stipe, capBase * (spec.annulusInfo.build?.height ?? 0.74)).mesh);
    if (spec.volvaInfo.presence === 'present') add('volva', buildVolva(spec.volvaInfo, ctx, stipe).mesh);
  }
  return { group, parts };
}

/** GLB convention: nodes named "part:<id>" (".001" style suffixes allowed). No labels -> no parts, nothing selectable. */
export function adoptGlb(scene) {
  const box = new THREE.Box3().setFromObject(scene);
  const size = box.getSize(new THREE.Vector3());
  scene.scale.setScalar(1.6 / Math.max(size.y, 0.001));
  box.setFromObject(scene);
  scene.position.set(-(box.min.x + box.max.x) / 2, -box.min.y, -(box.min.z + box.max.z) / 2);
  const group = new THREE.Group();
  group.add(scene);
  const parts = new Map();
  scene.traverse((o) => {
    // same image-based light strength as the procedural skins: at 1 the stored colours wash out
    [].concat(o.material ?? []).forEach((m) => { m.envMapIntensity = 0.32; });
    // GLTFLoader sanitises node names (strips ':' and '.'); the authored name survives in userData.name
    const m = /^part:([a-z_]+)(?:\.\d+)?$/.exec(o.userData.name || o.name || '');
    if (m && PART_IDS.includes(m[1])) tag(parts, m[1], o);
    else if (o.isMesh) o.castShadow = o.receiveShadow = true;
  });
  return { group, parts };
}

/** Triangles and (approximate) draw calls of a built model, for diagnostics. */
export function modelStats(group) {
  let triangles = 0, drawCalls = 0;
  group.traverse((o) => {
    if (!o.isMesh) return;
    const g = o.geometry;
    triangles += ((g.index ? g.index.count : g.attributes.position.count) / 3) * (o.isInstancedMesh ? o.count : 1);
    drawCalls += 1;
  });
  return { triangles: Math.round(triangles), drawCalls };
}
