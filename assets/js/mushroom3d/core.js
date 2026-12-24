// Renderer, scene, lights, controls and the on-demand render loop. No anatomy in here.
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

/** Deterministic PRNG: the same taxon always produces the same mushroom. */
export function mulberry32(seed) {
  let a = seed | 0;
  return function () {
    a = (a + 0x6D2B79F5) | 0;
    let t = Math.imul(a ^ (a >>> 15), 1 | a);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

/** Smooth periodic noise on a circle: a few low harmonics with random phase. Returns f(theta). */
export function harmonics(rand, count, maxK, amp) {
  const h = [];
  for (let i = 0; i < count; i++) {
    h.push({ k: 1 + Math.floor(rand() * maxK), a: amp * (0.4 + 0.6 * rand()) / Math.sqrt(i + 1), p: rand() * Math.PI * 2 });
  }
  return (th) => h.reduce((s, o) => s + o.a * Math.sin(o.k * th + o.p), 0);
}

export function isCompact() {
  return window.matchMedia('(pointer: coarse)').matches || window.innerWidth < 768;
}

/**
 * Geometry / texture budget per tier (see quality.js). Desktop stays under ~60k triangles, performance under ~25k.
 * Only two geometry sets exist: every diagnostic detail was checked on both, so balanced reuses the desktop one.
 */
export function qualityFor(tier) {
  const q = tier === 'performance'
    ? { low: true, capU: 40, capV: 14, gills: 80, gillSteps: 5, stipeU: 16, stipeV: 12, annU: 28, annV: 5, volU: 24, volV: 5, morelU: 88, morelV: 44, tuber: 10, tex: 256, shadow: 1024, ridges: 16, pixelRatio: 2 }
    : { low: false, capU: 72, capV: 24, gills: 180, gillSteps: 8, stipeU: 28, stipeV: 22, annU: 48, annV: 8, volU: 40, volV: 8, morelU: 96, morelV: 48, tuber: 22, tex: 512, shadow: 2048, ridges: 28, pixelRatio: 2 };
  return tier === 'balanced' ? { ...q, shadow: 1024, pixelRatio: 1.5, tier } : { ...q, tier };
}

/** Free geometry, materials and textures below a node. */
export function disposeObject(root) {
  root.traverse((o) => {
    if (o.geometry) o.geometry.dispose();
    if (o.material) [].concat(o.material).forEach((m) => {
      Object.values(m).forEach((v) => { if (v?.isTexture) v.dispose(); }); // GLB materials carry more map slots
      m.dispose();
    });
    if (o.dispose && o.isInstancedMesh) o.dispose();
  });
}

export function createViewer(stage, { reduced, q, governor, onSlow, softShadow = false }) {
  const renderer = new THREE.WebGLRenderer({ antialias: !q.low, alpha: true, powerPreference: 'high-performance' }); // throws without WebGL
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, q.pixelRatio));
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 0.86;
  renderer.localClippingEnabled = true; // used by the hypogeous cut-away window
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = softShadow ? THREE.VSMShadowMap : THREE.PCFSoftShadowMap;
  renderer.shadowMap.autoUpdate = false; // model and key light never move: draw the shadow only when refreshShadow() asks
  renderer.domElement.className = 'morph3d__canvas';
  stage.appendChild(renderer.domElement);

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(38, 1, 0.05, 50);

  // Image-based light from a procedural studio room (no file download); key gives shadows, rim separates the silhouette,
  // under fills the underside.
  const envStart = performance.now();
  let env;
  function buildEnvironment() {
    env?.dispose();
    const pmrem = new THREE.PMREMGenerator(renderer);
    const room = new RoomEnvironment(renderer);
    env = pmrem.fromScene(room, 0.04);
    room.dispose();
    pmrem.dispose();
    scene.environment = env.texture;
  }
  buildEnvironment();
  const envMs = Math.round(performance.now() - envStart);
  const key = new THREE.DirectionalLight(0xfff3e0, 2.2);
  key.position.set(3, 5, 4);
  key.castShadow = true;
  key.shadow.mapSize.set(q.shadow, q.shadow);
  key.shadow.bias = -0.0004;
  key.shadow.normalBias = 0.03;
  if (softShadow) { key.shadow.radius = q.shadow / 120; key.shadow.blurSamples = 16; } // same softness on both map sizes
  const rim = new THREE.DirectionalLight(0xffffff, 0.6);
  rim.position.set(-1, 3, -4);
  const under = new THREE.DirectionalLight(0xfff0dc, 1.0); // the room is dim from below: keep gills and pores readable
  under.position.set(0.5, -4, 1.5);
  scene.add(key, key.target, rim, under);

  const controls = new OrbitControls(camera, renderer.domElement);
  controls.enablePan = false;
  controls.enableDamping = !reduced;
  controls.autoRotate = !reduced;
  controls.autoRotateSpeed = 1.0;
  controls.addEventListener('start', () => { controls.autoRotate = false; });

  // Render on demand: the loop only runs while something moves and the stage is on screen.
  let raf = 0;
  let dirty = true;
  let visible = true;
  let disposed = false;
  let last = 0;
  function frame(now) {
    raf = 0;
    if (disposed || !visible) return;
    // automatic step-down while turntabling: pixel ratio only, never geometry, and never back up
    if (controls.autoRotate && last && governor(now - last) && renderer.getPixelRatio() > 1) {
      renderer.setPixelRatio(Math.max(1, renderer.getPixelRatio() - 0.5));
      resize();
      onSlow();
    }
    last = controls.autoRotate ? now : 0;
    const moved = controls.update();
    if (moved || dirty) {
      dirty = false;
      renderer.render(scene, camera);
    }
    if (controls.autoRotate || moved) schedule();
  }
  function schedule() {
    if (!raf && !disposed && visible) raf = requestAnimationFrame(frame);
  }
  function requestRender() {
    dirty = true;
    schedule();
  }
  controls.addEventListener('change', requestRender);
  /** For anything that changes what casts or how: the model being added, selection, isolate, wireframe. */
  function refreshShadow() {
    renderer.shadowMap.needsUpdate = true;
    requestRender();
  }
  // the environment and shadow maps are GPU-only results: a lost context takes them with it, so draw both again
  renderer.domElement.addEventListener('webglcontextrestored', () => { buildEnvironment(); refreshShadow(); });

  const io = new IntersectionObserver((entries) => {
    visible = entries[entries.length - 1].isIntersecting;
    if (visible) requestRender();
  });
  io.observe(stage);

  function resize() {
    const w = stage.clientWidth;
    const h = stage.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    requestRender();
  }

  /** Fit the key light's shadow box to the model. */
  function fitLights(sphere) {
    key.target.position.copy(sphere.center);
    const r = sphere.radius * 1.35;
    const c = key.shadow.camera;
    c.left = -r; c.right = r; c.top = r; c.bottom = -r; c.near = 0.1; c.far = sphere.radius * 14;
    c.updateProjectionMatrix();
    key.position.copy(sphere.center).add(new THREE.Vector3(0.6, 1, 0.8).normalize().multiplyScalar(sphere.radius * 6));
  }

  function dispose() {
    disposed = true;
    cancelAnimationFrame(raf);
    io.disconnect();
    controls.dispose();
    disposeObject(scene);
    env.dispose(); // scene.environment is not reached by the traversal
    renderer.dispose();
    renderer.forceContextLoss();
    renderer.domElement.remove();
  }

  return { renderer, scene, camera, controls, key, envMs, requestRender, refreshShadow, resize, fitLights, dispose };
}
