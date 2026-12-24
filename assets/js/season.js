// Season links (under the month chart and on the ring) are plain GET links; with JS they set the hidden season filter instead of
// reloading. map.js listens to the same form: it filters the markers and writes the address.
(() => {
  const form = document.getElementById('map-filters');
  const table = document.querySelector('.season-table');
  if (!form || !table) return;
  const select = form.elements.namedItem('season');
  const rows = [...table.tBodies[0].rows];
  const links = [...document.querySelectorAll('a[data-season]')];
  const count = document.querySelector('.season__count strong');

  links.forEach((link) => link.addEventListener('click', (e) => {
    if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return; // open-in-new-tab keeps working
    e.preventDefault();
    const season = link.getAttribute('data-season');
    select.value = season === 'all' ? '' : season;
    select.dispatchEvent(new Event('change', { bubbles: true }));
  }));

  form.addEventListener('change', () => {
    const season = select.value || 'all';
    for (const row of rows) row.hidden = season !== 'all' && !row.dataset.seasons.split(' ').includes(season);
    table.dataset.season = season;
    links.forEach((a) => (a.getAttribute('data-season') === season ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')));
    count.textContent = String(rows.filter((row) => !row.hidden).length);
  });
})();
