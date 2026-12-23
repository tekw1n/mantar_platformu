// Scroll-drawn mycelium on the home page. Pattern: scrolltide/ai-studio-skill (MIT), engine.md + drawn.md.
(() => {
  const stage = document.querySelector('.mycelium');
  if (!stage) return;

  const svg = stage.querySelector('.myc');
  const steps = [...stage.querySelectorAll('.mycelium__step')];
  const BEATS = [0.04, 0.92]; // leave a little scroll at each end to arrive and leave
  // Camera [step position, x, y, size]: close on the spore, pull back over the network, dive to the knot, reveal.
  const CAMERA = [
    [0.4, 0, 300, 300], [1.6, 60, 250, 360], [2.7, 120, 200, 360],
    [3.7, 0, 110, 600], [4.7, 165, 215, 270], [5.6, 0, 0, 600],
  ];
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');

  const clamp = (v) => Math.min(1, Math.max(0, v));
  const easeOutCubic = (t) => 1 - (1 - t) ** 3;
  const smoothstep = (t) => t * t * (3 - 2 * t);
  const lerp = (a, b, t) => a + (b - a) * t;

  const items = [...svg.querySelectorAll('[data-from]')].map((el) => ({
    el,
    d: el.dataset,
    from: Number(el.dataset.from),
    to: Number(el.dataset.to),
    out: el.dataset.out ? Number(el.dataset.out) : null,
    last: null,
  }));

  const track = [...stage.querySelectorAll('.mycelium__track a')];
  const headings = [...stage.querySelectorAll('.mycelium__step h3 a')];

  // Progress p (0..1) through the section <-> scroll position.
  const progress = () => {
    const rect = stage.getBoundingClientRect();
    return -rect.top / Math.max(1, rect.height - window.innerHeight);
  };
  const topFor = (p) => {
    const rect = stage.getBoundingClientRect();
    return window.scrollY + rect.top + p * (rect.height - window.innerHeight);
  };
  // A step link scrolls to where that step's drawing is almost finished.
  const stepAt = (i) => BEATS[0] + ((i + 0.92) / steps.length) * (BEATS[1] - BEATS[0]);
  let goal = null; // step a smooth scroll is heading to, so quick repeated clicks add up
  const goTo = (i) => {
    stop();
    goal = i;
    window.scrollTo({ top: topFor(stepAt(i)), behavior: reduced.matches ? 'instant' : 'smooth' });
  };
  stage.addEventListener('click', (ev) => {
    const link = ev.target.closest('a[data-step]');
    if (!link || ev.button !== 0 || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.altKey) return;
    ev.preventDefault();
    goTo(Number(link.dataset.step));
  });

  // Player: "Oynat" scrolls the page at reading speed, so scrolling and playing stay one and the same animation.
  const STEP_MS = 4000;
  const playButton = stage.querySelector('[data-player="play"]');
  let playing = null; // { p: progress to show, y: scroll position we last set }
  const setPlaying = (state) => {
    playing = state;
    playButton.classList.toggle('is-playing', state !== null);
    playButton.textContent = state ? 'Duraklat' : 'Oynat';
  };
  const stop = () => {
    goal = null;
    if (playing) setPlaying(null);
  };
  const play = () => {
    const p = progress();
    goal = null;
    setPlaying({ p: p < BEATS[0] || p > stepAt(steps.length - 1) - 0.01 ? BEATS[0] : p, y: window.scrollY });
  };
  const advance = (dt) => {
    // Someone else moved the page (scrollbar, find in page, a link): their scroll wins.
    if (Math.abs(window.scrollY - playing.y) > 4) return stop();
    playing.p += (Math.min(dt, 100) / (STEP_MS * steps.length)) * (BEATS[1] - BEATS[0]);
    if (playing.p >= BEATS[1]) return stop();
    playing.y += (topFor(playing.p) - playing.y) * (1 - Math.exp(-Math.min(dt, 100) / 200)); // glide to the start instead of jumping
    window.scrollTo({ top: playing.y, behavior: 'instant' });
  };
  const nudge = (dir) => {
    const from = goal === null ? progress() : stepAt(goal);
    const ahead = steps.map((_, i) => i).filter((i) => (stepAt(i) - from) * dir > 0.005);
    if (ahead.length) goTo(dir > 0 ? ahead[0] : ahead[ahead.length - 1]);
  };
  stage.querySelector('.mycelium__player').addEventListener('click', (ev) => {
    const action = ev.target.closest('button')?.dataset.player;
    if (action === 'play') (playing ? stop : play)();
    else if (action) nudge(action === 'next' ? 1 : -1);
  });
  // The reader's own scrolling always takes over. Taps and Space on the buttons are clicks, not scrolling.
  window.addEventListener('wheel', stop, { passive: true });
  window.addEventListener('touchmove', (ev) => { if (!ev.target.closest?.('.mycelium__player')) stop(); }, { passive: true });
  window.addEventListener('keydown', (ev) => {
    if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End'].includes(ev.key) || (ev.key === ' ' && !ev.target.closest?.('button'))) stop();
  });
  document.addEventListener('click', (ev) => { if (ev.target.closest('a')) stop(); }, true);
  document.addEventListener('visibilitychange', stop);

  // Without this class the plate is fully drawn and every step is listed (no-JS fallback).
  stage.classList.add('mycelium--live');

  const paint = (item, u) => {
    const { el, d, from, to, out } = item;
    const k = clamp((u - from) / (to - from));
    const gone = out === null ? 0 : clamp((u - out) / 0.3);
    const key = `${k.toFixed(3)}/${gone.toFixed(3)}`;
    if (key === item.last) return;
    item.last = key;

    const e = easeOutCubic(k);
    // A zero-length dash with round caps would still paint a dot.
    el.style.visibility = k > 0 && gone < 1 ? 'visible' : 'hidden';
    if ('draw' in d) {
      el.style.strokeDasharray = '1 1';
      el.style.strokeDashoffset = String(1 - e);
    } else if ('grow' in d) {
      const sx = lerp(Number(d.sx), 1, e);
      const sy = lerp(Number(d.sy), 1, e);
      el.setAttribute('transform', `translate(${d.ox} ${d.oy}) scale(${sx} ${sy}) translate(${-d.ox} ${-d.oy})`);
    } else if ('fall' in d) {
      const sway = reduced.matches ? 0 : Math.sin(k * Math.PI * 3 + Number(d.sway)) * 12 * (1 - k);
      el.setAttribute('transform', `translate(${sway} ${Number(d.fall) * (1 - k)})`);
    } else if ('drift' in d) {
      el.setAttribute('transform', `translate(${Number(d.dx) * (1 - e)} ${Number(d.dy) * (1 - e)})`);
    }
    if ('fade' in d || out !== null) el.style.opacity = String(('fade' in d ? e : 1) * (1 - gone));
  };

  const camera = (u) => {
    // Zoom and pan are vestibular motion: reduced motion keeps the whole plate in view.
    if (reduced.matches) {
      svg.setAttribute('viewBox', '0 0 600 600');
      svg.style.setProperty('--k', '1');
      return;
    }
    let i = CAMERA.findIndex((c) => c[0] > u);
    if (i === -1) i = CAMERA.length;
    const a = CAMERA[Math.max(0, i - 1)];
    const b = CAMERA[Math.min(CAMERA.length - 1, i)];
    const t = a === b ? 0 : smoothstep(clamp((u - a[0]) / (b[0] - a[0])));
    const size = lerp(a[3], b[3], t);
    svg.setAttribute('viewBox', `${lerp(a[1], b[1], t)} ${lerp(a[2], b[2], t)} ${size} ${size}`);
    // Labels keep their on-screen size while the camera moves.
    svg.style.setProperty('--k', String(size / 600));
  };

  let shown = null;
  let painted = null;
  let current = -1;
  let then = 0;
  const frame = (now) => {
    requestAnimationFrame(frame);
    const dt = now - then;
    then = now;
    if (playing) advance(dt);
    const rect = stage.getBoundingClientRect();
    const vh = window.innerHeight;
    svg.classList.toggle('is-paused', rect.bottom < 0 || rect.top > vh);
    const target = clamp(-rect.top / Math.max(1, rect.height - vh));
    // Inertia between scroll ticks; off for reduced motion, and no catch-up animation on load.
    if (shown === null || reduced.matches || rect.bottom < 0 || rect.top > vh) shown = target;
    else shown += (target - shown) * (1 - Math.exp(-dt / 110));
    if (Math.abs(target - shown) < 0.0002) shown = target;
    if (goal !== null && Math.abs(target - stepAt(goal)) < 0.004) goal = null;
    if (shown === painted) return;
    painted = shown;

    const u = clamp((shown - BEATS[0]) / (BEATS[1] - BEATS[0])) * steps.length;
    items.forEach((item) => paint(item, u));
    camera(u);
    track.forEach((a, i) => a.style.setProperty('--fill', String(clamp(u - i))));

    const active = Math.min(steps.length - 1, Math.floor(u));
    if (active !== current) {
      current = active;
      steps.forEach((li, i) => {
        li.classList.toggle('is-active', i === active);
        li.classList.toggle('is-done', i < active);
      });
      [track, headings].forEach((links) => links.forEach((a, i) => (i === active ? a.setAttribute('aria-current', 'step') : a.removeAttribute('aria-current'))));
    }
  };
  requestAnimationFrame(frame);
})();
