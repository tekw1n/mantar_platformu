// Header marquee. Stays a static, wrapping list without JS or with reduced motion.
(() => {
  const strip = document.querySelector('.site-ref');
  const button = strip?.querySelector('.marquee__btn');
  if (!button || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  strip.classList.add('site-ref--live');
  button.hidden = false;
  button.addEventListener('click', () => {
    const paused = strip.classList.toggle('site-ref--paused');
    button.setAttribute('aria-pressed', String(paused));
  });
})();
