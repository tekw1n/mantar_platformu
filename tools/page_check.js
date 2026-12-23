// Dev only (see page_check.php): real taxon_detail.php in an iframe — load, panel note, credit, hover, back/forward rebuild.
(async () => {
  const { ids, run } = JSON.parse(document.body.dataset.check);
  const frame = document.querySelector('iframe');
  const send = (name, data) => fetch('http://127.0.0.1:8765/', { method: 'POST', mode: 'no-cors', body: JSON.stringify({ name, data }) });
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const until = async (test) => { for (let i = 0; i < 150; i++) { if (test()) return true; await sleep(100); } return false; };

  async function check(id) {
    const errors = [];
    frame.src = `${document.body.dataset.base}/taxon_detail.php?id=${id}`;
    // not onload: that waits for every image and map tile; the viewer's own state is what matters
    await until(() => frame.contentWindow.location.search === `?id=${id}` && frame.contentDocument.getElementById('morph3d'));
    const win = frame.contentWindow, doc = frame.contentDocument;
    win.addEventListener('error', (e) => errors.push(e.message));
    const real = win.console.error;
    win.console.error = (...a) => { errors.push(a.join(' ')); real(...a); };
    const stage = doc.getElementById('morph3d');
    const ready = () => stage.dataset.state === 'ready';
    await until(() => ready() || stage.dataset.state === 'error');
    const stats = () => { const s = JSON.parse(stage.dataset.stats || '{}'); return [s.triangles, s.geometries, s.textures].join('/'); };
    const out = { state: stage.dataset.state, tier: JSON.parse(stage.dataset.stats || '{}').tier };
    out.band = doc.querySelector('.morph3d .danger-band')?.textContent ?? null;
    if (ready()) {
      stage.scrollIntoView();
      const buttons = [...doc.querySelectorAll('.anatomy__btn')].filter((b) => !b.closest('li').hidden);
      out.parts = buttons.map((b) => b.dataset.part).join(',');
      out.notes = buttons.map((b) => { b.click(); return doc.querySelector('.anatomy__note') ? 1 : 0; }).join('');
      doc.getElementById('morph3d-clear').click();
      out.credit = !!doc.getElementById('morph3d-credit') && !doc.getElementById('morph3d-credit').hidden;
      // hover: a mouse move over the middle of the model must light up one button
      const canvas = stage.querySelector('canvas');
      const box = canvas.getBoundingClientRect();
      out.hover = false;
      for (const dy of [0.35, 0.45, 0.55, 0.65]) {
        canvas.dispatchEvent(new win.PointerEvent('pointermove', { pointerType: 'mouse', clientX: box.left + box.width / 2, clientY: box.top + box.height * dy, bubbles: true }));
        await sleep(150);
        if (doc.querySelector('.anatomy__btn.is-hover')) { out.hover = true; break; }
      }
      // leaving and coming back from the bfcache three times must rebuild the same scene, once
      const first = stats();
      out.rebuild = [first];
      for (let i = 0; i < 3; i++) {
        win.dispatchEvent(new win.PageTransitionEvent('pagehide', { persisted: true }));
        win.dispatchEvent(new win.PageTransitionEvent('pageshow', { persisted: true }));
        await sleep(100);
        await until(ready);
        out.rebuild.push(stats());
      }
      out.rebuildSame = out.rebuild.every((s) => s === first);
      out.canvases = stage.querySelectorAll('canvas').length;
    }
    out.errors = errors;
    return out;
  }

  for (const id of ids) {
    const out = await check(id).catch((e) => ({ crashed: `${e.message} @ ${e.stack}` }));
    await send(`${run}-${id}-stats`, JSON.stringify(out));
  }
})();
