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
    await send(`${run}-${ids[0]}-error`, stage.dataset.error);
    await next();
  }).observe(stage, { attributes: true, attributeFilter: ['data-state'] });
})();
