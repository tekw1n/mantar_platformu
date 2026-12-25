// Identification key: every answer is a plain GET link. This swaps the result in place; the server stays the only judge.
(() => {
  const root = document.getElementById('key');
  const status = document.getElementById('key-status');
  if (!root || !window.fetch) return;
  let latest = 0;
  const here = () => location.pathname + location.search;
  let shown = here();

  async function load(url, push) {
    const mine = ++latest;
    try {
      const res = await fetch(url);
      if (!res.ok) throw new Error(String(res.status));
      const next = new DOMParser().parseFromString(await res.text(), 'text/html').getElementById('key');
      if (!next) throw new Error('no key in page');
      if (mine !== latest) return; // a later answer overtook this one
      root.replaceChildren(...next.childNodes);
      if (push) {
        history.pushState(null, '', url);
        shown = here();
      }
      status.textContent = next.dataset.status;
      root.querySelector('#key-q, #cand-h')?.focus();
    } catch {
      if (push) location.assign(url);
      else location.reload(); // the URL is already current; assign() would only scroll to its #key
    }
  }

  root.addEventListener('click', (e) => {
    const link = e.target.closest('a[data-key]');
    if (!link || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    load(link.href, true);
  });
  // In-page links (#...) fire popstate too; they must not reload the answers or steal the focus.
  window.addEventListener('popstate', () => {
    if (here() === shown) return;
    shown = here(); // set now, not after the load: a quick Back + Forward must cancel the first load
    load(location.href, false);
  });
})();
