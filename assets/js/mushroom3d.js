// Interactive mushroom anatomy explorer (taxon_detail.php only). Entry point: loads Three.js and the ./mushroom3d/* modules
// with dynamic import() so a CDN or network failure ends in the catch below and the Turkish fallback is shown.
// Lifecycle: built once, torn down on pagehide (everything disposed), rebuilt on pageshow when restored from the bfcache.
const stage = document.getElementById('morph3d');
const fallback = document.getElementById('morph3d-fallback');
let session = null;
let token = 0;

function showFallback(e) {
  console.error('morph3d:', e);
  if (stage) { stage.dataset.state = 'error'; stage.dataset.error = String((e && e.message) || e); stage.hidden = true; }
  if (fallback) fallback.hidden = false;
  document.querySelectorAll('.anatomy button, .morph3d__controls button').forEach((b) => { b.disabled = true; });
}

async function start() {
  const mine = ++token;
  const startedAt = performance.now();
  stage.dataset.state = 'loading';
  const v = new URL(import.meta.url).search; // ?v=<mtime>: one cache-busting key for every submodule
  const load = (n) => import(`./mushroom3d/${n}${v}`);
  const [core, materialsMod, morph, inter, cam, ui, noiseMod, quality] = await Promise.all(['core.js', 'materials.js', 'morphology.js', 'interaction.js', 'camera.js', 'ui.js', 'noise.js', 'quality.js'].map(load));
  const THREE = await import('three');
  if (mine !== token) return;

  const params = JSON.parse(stage.dataset.morph);
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const q = core.qualityFor(quality.pickTier({ compact: core.isCompact(), cores: navigator.hardwareConcurrency, memory: navigator.deviceMemory }));
  const controller = new AbortController();
  const { signal } = controller;

  const stats = {};
  const publish = (more) => { stage.dataset.stats = JSON.stringify(Object.assign(stats, more)); };
  const viewer = core.createViewer(stage, { // throws without WebGL
    reduced, q, governor: quality.createGovernor({ onWindow: (ms) => publish({ frameMs: +ms.toFixed(1) }) }), onSlow: () => publish({ pixelRatio: viewer.renderer.getPixelRatio() }),
    softShadow: Boolean(params.cap.build), // refined species only (MORPH_BUILDS)
  });
  const buildStart = performance.now();
  const rand = core.mulberry32(params.seed);
  const noise = noiseMod.createNoise(core.mulberry32(params.seed ^ 0x5f3759df)); // own stream: textures keep theirs
  const materials = materialsMod.createMaterials(rand, q, noise);
  const hymenium = core.mulberry32(params.seed ^ 0x2c1b3c6d); // own stream: blade / pore counts must not reshape ring and volva
  const ctx = { rand, hymenium, harmonics: core.harmonics, noise, q, materials };

  let built = null;
  if (params.glb) {
    try {
      const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');
      const { MeshoptDecoder } = await import('three/addons/libs/meshopt_decoder.module.js');
      const gltf = await new GLTFLoader().setMeshoptDecoder(MeshoptDecoder).loadAsync(stage.dataset.base + '/' + params.glb);
      built = { ...morph.adoptGlb(gltf.scene), glb: true };
    } catch (e) { /* fall back to the procedural anatomy */ }
  }
  if (!built) built = morph.buildMushroom(params, ctx);
  const credit = built.glb && document.getElementById('morph3d-credit');
  if (credit) { // the description above the stage talks about the procedural model
    credit.hidden = false;
    document.getElementById('morph3d-lede').hidden = true;
  }
  const geomMs = Math.round(performance.now() - buildStart); // materials + geometry (+ GLB load when there is one)
  viewer.scene.add(built.group);

  const framing = cam.createFraming(viewer.camera, viewer.controls, built.group);
  viewer.fitLights(framing.sphere);
  const ground = new THREE.Mesh(new THREE.CircleGeometry(framing.sphere.radius * 3, 48), new THREE.ShadowMaterial({ opacity: 0.2 }));
  ground.rotation.x = -Math.PI / 2;
  ground.position.y = framing.box.min.y - 0.002;
  ground.receiveShadow = true;
  viewer.scene.add(ground);

  // Soft contact shadow so the model sits on the ground; outside built.group, so framing and picking ignore it.
  const blot = document.createElement('canvas');
  blot.width = blot.height = 128;
  const bg = blot.getContext('2d');
  const fade = bg.createRadialGradient(64, 64, 0, 64, 64, 64);
  fade.addColorStop(0, 'rgba(40,30,15,0.6)');
  fade.addColorStop(0.45, 'rgba(40,30,15,0.28)');
  fade.addColorStop(1, 'rgba(40,30,15,0)');
  bg.fillStyle = fade;
  bg.fillRect(0, 0, 128, 128);
  const contact = new THREE.Mesh(new THREE.CircleGeometry(framing.sphere.radius * 0.55, 48),
    new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(blot), transparent: true, depthWrite: false }));
  contact.rotation.x = -Math.PI / 2;
  contact.position.y = framing.box.min.y;
  viewer.scene.add(contact);

  let panel = null;
  const procedural = !built.glb; // a GLB is not drawn from the record, so it has no assumed traits
  const interaction = inter.createInteraction({
    dom: viewer.renderer.domElement, camera: viewer.camera, parts: built.parts, requestRender: viewer.refreshShadow, signal,
    onSelect: (id) => panel && panel.setSelected(id),
    onHover: (id) => panel && panel.setHover(id),
  });
  panel = ui.bindUi({
    partsData: params.parts, procedural, signal,
    api: {
      select: interaction.select, getSelected: interaction.getSelected, hasPart: interaction.hasPart, size: interaction.size,
      setIsolate: interaction.setIsolate, setWireframe: interaction.setWireframe,
      resetView: () => { framing.resetView(); viewer.requestRender(); },
    },
  });

  const onResize = () => { viewer.resize(); framing.refit(); viewer.requestRender(); };
  const ro = new ResizeObserver(onResize);
  ro.observe(stage);
  onResize();

  viewer.refreshShadow();
  const frameStart = performance.now();
  viewer.renderer.render(viewer.scene, viewer.camera); // first frame: shader compile and texture upload
  const { info } = viewer.renderer;
  stage.dataset.state = 'ready';
  publish({
    ...morph.modelStats(built.group), ...framing.info(), tier: q.tier, pixelRatio: viewer.renderer.getPixelRatio(), geomMs, envMs: viewer.envMs,
    firstFrameMs: Math.round(performance.now() - frameStart), readyMs: Math.round(performance.now() - startedAt),
    geometries: info.memory.geometries, textures: info.memory.textures, programs: info.programs.length,
  });
  // Hook for tools/morph3d_shots.php (before/after captures).
  stage.dispatchEvent(new CustomEvent('morph3d:ready', { detail: { viewer, framing } }));
  session = {
    dispose() {
      controller.abort();
      ro.disconnect();
      interaction.dispose();
      materials.dispose();
      viewer.dispose(); // frees geometry, materials, textures, the renderer and its GL context
      delete stage.dataset.stats;
    },
  };
}

function stop() {
  token++;
  if (session) { session.dispose(); session = null; }
}

if (stage) {
  start().catch(showFallback);
  window.addEventListener('pagehide', stop);
  window.addEventListener('pageshow', (e) => { if (e.persisted && !session) start().catch(showFallback); });
}
