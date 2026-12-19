// Scroll-drawn mycelium on the home page. Pattern: scrolltide/ai-studio-skill (MIT), engine.md + drawn.md.
(() => {
  const stage = document.querySelector('.mycelium');
  if (!stage) return;

  const legs = [...stage.querySelectorAll('.mycelium__leg')];
  const steps = [...stage.querySelectorAll('.mycelium__step')];
  const rider = stage.querySelector('.mycelium__rider');
  const BEATS = [0.04, 0.92]; // leave a little scroll at each end to arrive and leave

  const clamp = (v) => Math.min(1, Math.max(0, v));
  const easeOutCubic = (t) => 1 - (1 - t) ** 3;

  // Without this class every path is fully drawn and every step is listed (no-JS fallback).
  stage.classList.add('mycelium--live');

  let last = -1;
  let current = -1;
  const frame = () => {
    requestAnimationFrame(frame);
    const rect = stage.getBoundingClientRect();
    const vh = window.innerHeight;
    if (rect.bottom < 0 || rect.top > vh) return;
    const p = clamp(-rect.top / Math.max(1, rect.height - vh));
    if (Math.abs(p - last) < 0.00005) return;
    last = p;

    const u = clamp((p - BEATS[0]) / (BEATS[1] - BEATS[0])) * legs.length;
    const active = Math.min(legs.length - 1, Math.floor(u));
    legs.forEach((path, i) => {
      const k = easeOutCubic(clamp(u - i));
      path.style.strokeDasharray = '1 1';
      path.style.strokeDashoffset = String(1 - k);
      // A zero-length dash with round caps would still paint a dot.
      path.style.visibility = k > 0 ? 'visible' : 'hidden';
      if (i === active) {
        const pt = path.getPointAtLength(path.getTotalLength() * k);
        rider.setAttribute('cx', String(pt.x));
        rider.setAttribute('cy', String(pt.y));
      }
    });

    if (active !== current) {
      current = active;
      steps.forEach((li, i) => li.classList.toggle('is-active', i === active));
    }
  };
  requestAnimationFrame(frame);
})();
