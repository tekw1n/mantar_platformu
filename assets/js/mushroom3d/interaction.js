// Pointer picking (Raycaster), hover / selection highlight with cloned materials, isolate mode, wireframe.
import * as THREE from 'three';

const HOVER = { color: 0x3a7d57, intensity: 0.22 };
const SELECT = { color: 0x3a7d57, intensity: 0.5 };
const TAP_PX = 5;

/** parts: Map<partId, Object3D[]>. Pointer movement under TAP_PX between down and up counts as a click (orbit drags do not). */
export function createInteraction({ dom, camera, parts, requestRender, onHover, onSelect, signal }) {
  const raycaster = new THREE.Raycaster();
  const ndc = new THREE.Vector2();
  const meshesByPart = new Map();
  const pickables = [];
  parts.forEach((objs, id) => {
    const list = [];
    objs.forEach((root) => root.traverse((o) => {
      if (!o.isMesh) return;
      o.userData.base = o.material;
      o.userData.variants = {};
      list.push(o);
      pickables.push(o);
    }));
    meshesByPart.set(id, list);
  });

  let hovered = null, selected = null, isolate = false, wire = false;

  function variant(mesh, kind) {
    const v = mesh.userData.variants;
    if (!v[kind]) {
      const make = (m) => {
        const c = m.clone();
        c.onBeforeCompile = m.onBeforeCompile; // clone() drops shader patches (wrap light)
        c.wireframe = wire;
        if (kind === 'hover' || kind === 'selected') {
          const o = kind === 'hover' ? HOVER : SELECT;
          c.emissive = new THREE.Color(o.color);
          c.emissiveIntensity = o.intensity;
        } else {
          c.transparent = true;
          c.opacity = 0.16;
          c.depthWrite = false;
        }
        return c;
      };
      v[kind] = Array.isArray(mesh.userData.base) ? mesh.userData.base.map(make) : make(mesh.userData.base);
    }
    return v[kind];
  }

  function apply() {
    meshesByPart.forEach((list, id) => {
      const kind = isolate && selected && id !== selected ? 'ghost' : id === selected ? 'selected' : id === hovered ? 'hover' : 'normal';
      list.forEach((m) => { m.material = kind === 'normal' ? m.userData.base : variant(m, kind); });
    });
    dom.style.cursor = hovered ? 'pointer' : '';
    requestRender();
  }

  function pick(clientX, clientY) {
    if (!pickables.length) return null;
    const r = dom.getBoundingClientRect();
    ndc.set(((clientX - r.left) / r.width) * 2 - 1, -((clientY - r.top) / r.height) * 2 + 1);
    raycaster.setFromCamera(ndc, camera);
    // the raycaster ignores clipping planes: skip hits on surface that is cut away and cannot be seen
    const clipped = (h) => [].concat(h.object.userData.base).some((m) => m.clippingPlanes?.some((p) => p.distanceToPoint(h.point) < 0));
    const hit = raycaster.intersectObjects(pickables, false).find((h) => !clipped(h));
    return hit ? hit.object.userData.partId ?? null : null;
  }

  const api = {
    hasPart: (id) => meshesByPart.has(id),
    get size() { return meshesByPart.size; },
    select(id) {
      selected = meshesByPart.has(id) ? id : null;
      apply();
      if (onSelect) onSelect(selected);
    },
    getSelected: () => selected,
    setIsolate(on) { isolate = !!on; apply(); },
    setWireframe(on) {
      wire = !!on;
      meshesByPart.forEach((list) => list.forEach((m) => {
        [m.userData.base, ...Object.values(m.userData.variants)].forEach((x) => [].concat(x).forEach((mat) => { mat.wireframe = wire; }));
      }));
      requestRender();
    },
    dispose() {
      meshesByPart.forEach((list) => list.forEach((m) => {
        m.material = m.userData.base;
        Object.values(m.userData.variants).forEach((x) => [].concat(x).forEach((mat) => mat.dispose()));
        m.userData.variants = {};
      }));
      dom.style.cursor = '';
    },
  };

  if (!pickables.length) return api;

  let down = null, moveRaf = 0, lastMove = null;
  dom.addEventListener('pointerdown', (e) => { down = { x: e.clientX, y: e.clientY, id: e.pointerId }; }, { signal });
  dom.addEventListener('pointercancel', () => { down = null; }, { signal });
  dom.addEventListener('pointerup', (e) => {
    if (down && down.id === e.pointerId && Math.hypot(e.clientX - down.x, e.clientY - down.y) < TAP_PX) {
      const id = pick(e.clientX, e.clientY);
      api.select(id === selected ? null : id);
    }
    down = null;
  }, { signal });
  dom.addEventListener('pointermove', (e) => {
    if (e.pointerType !== 'mouse' || e.buttons) return;
    lastMove = e;
    if (moveRaf) return;
    moveRaf = requestAnimationFrame(() => {
      moveRaf = 0;
      const id = pick(lastMove.clientX, lastMove.clientY);
      if (id !== hovered) { hovered = id; apply(); if (onHover) onHover(id); }
    });
  }, { signal });
  dom.addEventListener('pointerleave', () => {
    if (hovered !== null) { hovered = null; apply(); if (onHover) onHover(null); }
  }, { signal });
  signal.addEventListener('abort', () => cancelAnimationFrame(moveRaf));
  return api;
}
