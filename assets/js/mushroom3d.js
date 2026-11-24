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
  stage.dataset.state = 'loading';
  const v = new URL(import.meta.url).search; // ?v=<mtime>: one cache-busting key for every submodule
  const load = (n) => import(`./mushroom3d/${n}${v}`);
  const [core, materialsMod, morph, inter, cam, ui] = await Promise.all(['core.js', 'materials.js', 'morphology.js', 'interaction.js', 'camera.js', 'ui.js'].map(load));
  const THREE = await import('three');
  if (mine !== token) return;

  const params = JSON.parse(stage.dataset.morph);
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const q = core.qualityFor(core.isCompact());
  const controller = new AbortController();
  const { signal } = controller;

  const viewer = core.createViewer(stage, { reduced, q }); // throws without WebGL
  const rand = core.mulberry32(params.seed);
  const materials = materialsMod.createMaterials(rand, q);
  const ctx = { rand, harmonics: core.harmonics, q, materials };

  let built = null;
  if (params.glb) {
    try {
      const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');
      const gltf = await new GLTFLoader().loadAsync(stage.dataset.base + '/' + params.glb);
      built = morph.adoptGlb(gltf.scene);
    } catch (e) { /* fall back to the procedural anatomy */ }
  }
  if (!built) built = morph.buildMushroom(params, ctx);
  viewer.scene.add(built.group);

  const framing = cam.createFraming(viewer.camera, viewer.controls, built.group);
  viewer.fitLights(framing.sphere);
  const ground = new THREE.Mesh(new THREE.CircleGeometry(framing.sphere.radius * 3, 48), new THREE.ShadowMaterial({ opacity: 0.2 }));
  ground.rotation.x = -Math.PI / 2;
  ground.position.y = framing.box.min.y - 0.002;
  ground.receiveShadow = true;
  viewer.scene.add(ground);

  let panel = null;
  const interaction = inter.createInteraction({
    dom: viewer.renderer.domElement, camera: viewer.camera, parts: built.parts, requestRender: viewer.requestRender, signal,
    onSelect: (id) => panel && panel.setSelected(id),
    onHover: (id) => panel && panel.setHover(id),
  });
  panel = ui.bindUi({
    partsData: params.parts, signal,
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

  stage.dataset.state = 'ready';
  stage.dataset.stats = JSON.stringify({ ...morph.modelStats(built.group), ...framing.info() });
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
