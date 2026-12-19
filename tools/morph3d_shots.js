// Dev only (see morph3d_shots.php). Classic script: it must listen before the viewer module runs.
(() => {
  const stage = document.getElementById('morph3d');
  const { ids, run } = JSON.parse(stage.dataset.shot);
  // [azimuth, polar] in degrees, distance factor
  const ANGLES = { front: [0, 82, 1], quarter: [35, 75, 1], side: [90, 85, 1], bottom: [35, 145, 1], close: [35, 60, 0.45], under: [35, 125, 0.5] };
  const send = (name, data) => fetch('http://127.0.0.1:8765/', { method: 'POST', mode: 'no-cors', body: JSON.stringify({ name, data }) });
  const next = async () => {
    const rest = ids.slice(1);
    if (rest.length) location.search = `?ids=${rest.join(',')}&run=${run}`;
    else await send(`${run}-0-done`, '');
  };
  // headless Firefox ignores --window-size, so force what core.isCompact() reads
  if (run.startsWith('compact')) Object.defineProperty(window, 'innerWidth', { value: 700 });
  // tier signals: a weak desktop for "bal" runs, a strong one otherwise, so every run proves which tier it drew
  Object.defineProperty(navigator, 'hardwareConcurrency', { value: run.startsWith('bal') ? 4 : 12 });
  if (run.startsWith('slow')) Object.defineProperty(window, 'devicePixelRatio', { value: 2 });
  if (run.startsWith('still')) { // reduced motion
    const real = window.matchMedia.bind(window);
    window.matchMedia = (mq) => (mq.includes('reduced-motion') ? { matches: true } : real(mq));
  }
  if (run.startsWith('nogl')) HTMLCanvasElement.prototype.getContext = ((real) => function (type, ...rest) { return /webgl/.test(type) ? null : real.call(this, type, ...rest); })(HTMLCanvasElement.prototype.getContext);
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  /** Extra fields for this taxon's stats file. */
  const addStats = (more) => { stage.dataset.stats = JSON.stringify({ ...JSON.parse(stage.dataset.stats), ...more }); };
  const t0 = performance.now();

  stage.addEventListener('morph3d:ready', async ({ detail: { viewer, framing } }) => {
    const buildMs = Math.round(performance.now() - t0);
    const { renderer, scene, camera, controls } = viewer;
    controls.autoRotate = false;
    controls.enableDamping = false;
    const target = framing.sphere.center;
    const dist = camera.position.distanceTo(target);
    if (run.startsWith('iso')) { // QA: second part selected and isolated (hover / ghost materials)
      document.querySelectorAll('.anatomy__btn')[1].click();
      document.getElementById('morph3d-isolate').click();
    }
    if (run.startsWith('pick')) { // QA: a click in the middle of the front view; which part gets selected?
      camera.position.set(0, Math.cos(1.43), Math.sin(1.43)).multiplyScalar(dist).add(target);
      camera.lookAt(target);
      renderer.render(scene, camera);
      const box = renderer.domElement.getBoundingClientRect();
      const at = { clientX: box.left + box.width / 2, clientY: box.top + box.height / 2, pointerId: 1, bubbles: true };
      renderer.domElement.dispatchEvent(new PointerEvent('pointerdown', at));
      renderer.domElement.dispatchEvent(new PointerEvent('pointerup', at));
      stage.dataset.stats = JSON.stringify({ ...JSON.parse(stage.dataset.stats), picked: document.querySelector('.anatomy__btn[aria-pressed="true"]')?.dataset.part ?? null });
    }
    if (run.startsWith('wire')) document.getElementById('morph3d-wire').click(); // QA: seams and spikes
    if (run.startsWith('still')) { // idle with reduced motion: nothing may be redrawn
      await sleep(500);
      let renders = 0;
      const real = renderer.render.bind(renderer);
      renderer.render = (...a) => { renders++; real(...a); };
      await sleep(1000);
      renderer.render = real;
      addStats({ idleRenders: renders });
    }
    if (run.startsWith('slow')) { // 45 ms of work per frame while the turntable runs: the viewer must step down to 1
      const before = renderer.getPixelRatio();
      controls.autoRotate = true;
      viewer.requestRender();
      for (let i = 0; i < 320; i++) {
        await new Promise((r) => requestAnimationFrame(r));
        const until = performance.now() + 45;
        while (performance.now() < until);
      }
      controls.autoRotate = false;
      addStats({ ratioBefore: before, ratioAfter: renderer.getPixelRatio() });
    }
    if (run.includes('bench')) { // median cost of one frame around the orbit; readPixels forces the work to finish
      const gl = renderer.getContext(), px = new Uint8Array(4), ms = [];
      for (let i = 0; i < 30; i++) {
        const a = (i / 30) * Math.PI * 2;
        camera.position.set(Math.sin(a), 0.25, Math.cos(a)).normalize().multiplyScalar(dist).add(target);
        camera.lookAt(target);
        const t = performance.now();
        renderer.render(scene, camera);
        gl.readPixels(0, 0, 1, 1, gl.RGBA, gl.UNSIGNED_BYTE, px);
        ms.push(performance.now() - t);
      }
      addStats({ renderMs: +ms.sort((x, y) => x - y)[15].toFixed(1) });
    }
    if (run.startsWith('lost')) { // lose and restore the GL context, then capture as usual
      const ext = renderer.getContext().getExtension('WEBGL_lose_context');
      ext.loseContext();
      await sleep(300);
      ext.restoreContext();
      await sleep(800);
    }
    const out = document.createElement('canvas');
    const g = out.getContext('2d');
    for (const [angle, [az, pol, k]] of Object.entries(ANGLES)) {
      const a = (az * Math.PI) / 180, p = (pol * Math.PI) / 180;
      camera.position.set(Math.sin(a) * Math.sin(p), Math.cos(p), Math.cos(a) * Math.sin(p)).multiplyScalar(dist * k).add(target);
      camera.lookAt(target);
      renderer.render(scene, camera); // toDataURL must follow in the same task
      out.width = renderer.domElement.width;
      out.height = renderer.domElement.height;
      g.fillStyle = getComputedStyle(stage).backgroundColor;
      g.fillRect(0, 0, out.width, out.height);
      g.drawImage(renderer.domElement, 0, 0);
      await send(`${run}-${ids[0]}-${angle}`, out.toDataURL('image/png'));
    }
    await send(`${run}-${ids[0]}-stats`, JSON.stringify({ ...JSON.parse(stage.dataset.stats), buildMs, credit: !document.getElementById('morph3d-credit').hidden,
      note: !!document.querySelector('.anatomy__note') }));
    await next();
  });

  // The viewer reports failures only through data-state.
  new MutationObserver(async () => {
    if (stage.dataset.state !== 'error') return;
    if (run.startsWith('nogl')) { // expected: visible fallback, every control disabled
      await sleep(0);
      const buttons = [...document.querySelectorAll('.anatomy button, .morph3d__controls button')];
      await send(`${run}-${ids[0]}-stats`, JSON.stringify({ fallback: !document.getElementById('morph3d-fallback').hidden, buttons: buttons.length, disabled: buttons.filter((b) => b.disabled).length }));
      await next();
      return;
    }
    await send(`${run}-${ids[0]}-error`, stage.dataset.error);
    await next();
  }).observe(stage, { attributes: true, attributeFilter: ['data-state'] });
})();
