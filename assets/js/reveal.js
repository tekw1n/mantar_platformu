// Scroll reveal and the "where am I" mark in the chapter index. Without JS, or with reduced motion, everything is simply there.
(() => {
  if (!('IntersectionObserver' in window)) return;

  const links = [...document.querySelectorAll('.chapters a[href^="#"]')];
  if (links.length) {
    const spy = new IntersectionObserver((entries) => {
      for (const { target, isIntersecting } of entries) {
        if (!isIntersecting) continue;
        links.forEach((a) => a.setAttribute('aria-current', String(a.hash === `#${target.id}`)));
      }
    }, { rootMargin: '-25% 0px -70% 0px' }); // a thin band near the top: one section at a time
    links.forEach((a) => { const t = document.getElementById(a.hash.slice(1)); if (t) spy.observe(t); });
  }

  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const items = document.querySelectorAll('.reveal');
  if (!items.length) return;
  const reveal = new IntersectionObserver((entries) => {
    for (const { target, isIntersecting } of entries) {
      if (!isIntersecting) continue;
      target.classList.add('is-in');
      reveal.unobserve(target);
    }
  }, { rootMargin: '0px 0px -8% 0px' });
  document.documentElement.classList.add('js-reveal');
  items.forEach((el) => reveal.observe(el));
})();
