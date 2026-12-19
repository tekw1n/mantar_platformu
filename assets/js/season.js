// Season calendar: the ring and chips are plain GET links; this filters the table in place instead of reloading.
(() => {
  const root = document.querySelector('.season');
  if (!root) return;
  const table = root.querySelector('.season-table');
  const rows = [...table.tBodies[0].rows];
  const links = [...root.querySelectorAll('a[data-season]')];
  const count = root.querySelector('.season__count strong');

  links.forEach((link) => link.addEventListener('click', (e) => {
    if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return; // open-in-new-tab keeps working
    e.preventDefault();
    const season = link.getAttribute('data-season');
    for (const row of rows) row.hidden = season !== 'all' && !row.dataset.seasons.split(' ').includes(season);
    table.dataset.season = season;
    links.forEach((a) => (a.getAttribute('data-season') === season ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')));
    count.textContent = String(rows.filter((row) => !row.hidden).length);
    history.replaceState(null, '', link.getAttribute('href'));
  }));
})();
