// Schematic 3D mushroom morphology viewer (taxon_detail.php only).
// Three.js is loaded with dynamic import() through the page's import map, so a CDN failure lands in the
// catch below and the Turkish fallback message is shown instead of a broken page.
const stage = document.getElementById('morph3d');
const fallback = document.getElementById('morph3d-fallback');

function showFallback() {
  if (stage) stage.hidden = true;
  if (fallback) fallback.hidden = false;
  document.querySelectorAll('.morph3d__controls button').forEach((b) => { b.disabled = true; });
}

async function init() {
  const params = JSON.parse(stage.dataset.morph);
  const THREE = await import('three');
  const { OrbitControls } = await import('three/addons/controls/OrbitControls.js');

  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true }); // throws without WebGL
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.domElement.className = 'morph3d__canvas';
  stage.appendChild(renderer.domElement);

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(40, 1, 0.1, 50);
  camera.position.set(0, 0.35, 3.6); // slightly below the cap rim: shows gills/pores
  scene.add(new THREE.HemisphereLight(0xffffff, 0xb8b09a, 2.2));
  const sun = new THREE.DirectionalLight(0xffffff, 1.6);
  sun.position.set(2, 4, 3);
  scene.add(sun);

  const controls = new OrbitControls(camera, renderer.domElement);
  controls.target.set(0, 0.7, 0);
  controls.enablePan = false;
  controls.enableDamping = !reduced;
  controls.minDistance = 1.8;
  controls.maxDistance = 6;
  controls.autoRotate = !reduced;
  controls.autoRotateSpeed = 1.2;
  controls.update();
  controls.saveState();
  controls.addEventListener('start', () => { controls.autoRotate = false; });

  const model = new THREE.Group();
  scene.add(model);

  function mat(color, extra) {
    return new THREE.MeshStandardMaterial(Object.assign({ color, roughness: 0.8, side: THREE.DoubleSide }, extra));
  }

  function capProfile(shape) {
    const pts = [];
    const n = 28;
    for (let i = 0; i <= n; i++) {
      const x = i / n;
      let y;
      if (shape === 'flat') y = 0.2 * (1 - x * x) + 0.02;
      else if (shape === 'conical') y = 0.95 * Math.pow(1 - x, 1.3);
      else if (shape === 'funnel') y = 0.5 * Math.pow(x, 1.8) - 0.05;
      else if (shape === 'umbonate') y = 0.38 * Math.sqrt(Math.max(0, 1 - x * x)) + 0.2 * Math.exp(-Math.pow(x / 0.2, 2));
      else y = 0.55 * Math.sqrt(Math.max(0, 1 - x * x)); // convex
      pts.push(new THREE.Vector2(Math.max(x, 0.001), y));
    }
    return pts;
  }

  function buildProcedural() {
    const t = params.stipeThickness;
    const H = 1.2;
    const stipe = new THREE.Mesh(new THREE.CylinderGeometry(0.13 * t, 0.17 * t, H, 24), mat(0xe6dcc8));
    stipe.position.y = H / 2;
    model.add(stipe);

    const cap = new THREE.Group();
    cap.position.y = H - 0.05;
    const dome = new THREE.Mesh(new THREE.LatheGeometry(capProfile(params.capShape), 48), mat(params.capColor));
    cap.add(dome);

    const under = new THREE.Group();
    if (params.hymenophoreType === 'gills') {
      const gill = new THREE.PlaneGeometry(0.8, 0.14);
      const gills = new THREE.InstancedMesh(gill, mat(0xf0e6cf), 64);
      const m = new THREE.Matrix4();
      const q = new THREE.Quaternion();
      for (let i = 0; i < 64; i++) {
        q.setFromEuler(new THREE.Euler(0, (i / 64) * Math.PI * 2, 0));
        m.compose(new THREE.Vector3(0, 0.02, 0), q, new THREE.Vector3(1, 1, 1));
        const shift = new THREE.Matrix4().makeTranslation(0.5, 0, 0);
        gills.setMatrixAt(i, m.multiply(shift));
      }
      under.add(gills);
    } else if (params.hymenophoreType === 'pores') {
      const disc = new THREE.Mesh(new THREE.CircleGeometry(0.92, 48), mat(0xc9b27a));
      disc.rotation.x = Math.PI / 2;
      disc.position.y = 0.01;
      const dots = [];
      for (let i = 0; i < 700; i++) {
        const r = 0.9 * Math.sqrt(Math.random());
        const a = Math.random() * Math.PI * 2;
        dots.push(Math.cos(a) * r, 0.0, Math.sin(a) * r);
      }
      const g = new THREE.BufferGeometry();
      g.setAttribute('position', new THREE.Float32BufferAttribute(dots, 3));
      under.add(disc, new THREE.Points(g, new THREE.PointsMaterial({ color: 0x6b4e3d, size: 0.02 })));
    } else {
      const disc = new THREE.Mesh(new THREE.CircleGeometry(0.92, 48), mat(0xe6dcc8));
      disc.rotation.x = Math.PI / 2;
      disc.position.y = 0.01;
      under.add(disc);
    }
    cap.add(under);
    model.add(cap);

    if (params.annulus) {
      const ring = new THREE.Mesh(new THREE.TorusGeometry(0.2 * t + 0.03, 0.035, 10, 32), mat(0xf4efe2));
      ring.rotation.x = Math.PI / 2;
      ring.scale.z = 0.5;
      ring.position.y = H * 0.72;
      model.add(ring);
    }
    if (params.volva) {
      const volva = new THREE.Mesh(new THREE.SphereGeometry(0.27 * t + 0.05, 24, 16), mat(0xefe8d8));
      volva.scale.y = 0.7;
      volva.position.y = 0.1;
      model.add(volva);
    }
  }

  let glbOk = false;
  if (params.glb) {
    try {
      const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');
      const gltf = await new GLTFLoader().loadAsync(stage.dataset.base + '/' + params.glb);
      const box = new THREE.Box3().setFromObject(gltf.scene);
      const size = box.getSize(new THREE.Vector3());
      const k = 1.6 / Math.max(size.y, 0.001);
      gltf.scene.scale.setScalar(k);
      box.setFromObject(gltf.scene);
      gltf.scene.position.set(-(box.min.x + box.max.x) / 2, -box.min.y, -(box.min.z + box.max.z) / 2);
      model.add(gltf.scene);
      glbOk = true;
    } catch (e) { /* fall through to the procedural model */ }
  }
  if (!glbOk) buildProcedural();

  // Size + render loop
  function resize() {
    const w = stage.clientWidth;
    const h = stage.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderOnce();
  }
  function renderOnce() { renderer.render(scene, camera); }

  let raf = 0;
  function loop() {
    controls.update();
    renderOnce();
    raf = requestAnimationFrame(loop);
  }
  if (reduced) controls.addEventListener('change', renderOnce); else loop();

  const ro = new ResizeObserver(resize);
  ro.observe(stage);
  resize();

  // Controls
  const wireBtn = document.getElementById('morph3d-wire');
  const resetBtn = document.getElementById('morph3d-reset');
  wireBtn.addEventListener('click', () => {
    const on = wireBtn.getAttribute('aria-pressed') !== 'true';
    wireBtn.setAttribute('aria-pressed', String(on));
    model.traverse((o) => { if (o.isMesh) [].concat(o.material).forEach((m) => { m.wireframe = on; }); });
    renderOnce();
  });
  resetBtn.addEventListener('click', () => { controls.reset(); renderOnce(); });

  // Cleanup on leave
  window.addEventListener('pagehide', () => {
    cancelAnimationFrame(raf);
    ro.disconnect();
    controls.dispose();
    scene.traverse((o) => {
      if (o.geometry) o.geometry.dispose();
      if (o.material) [].concat(o.material).forEach((m) => { if (m.map) m.map.dispose(); m.dispose(); });
    });
    renderer.dispose();
  }, { once: true });
}

if (stage) init().catch(showFallback);
